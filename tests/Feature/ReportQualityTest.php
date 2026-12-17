<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\ReportUpvote;
use App\Models\User;
use App\Services\AuditChainService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportQualityTest extends TestCase
{
    use RefreshDatabase;

    private function reportPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Lampu penerangan jalan mati di gang warga',
            'category' => 'Penerangan',
            'priority' => 'normal',
            'location' => 'Jl. Melati Gang 3',
            'description' => 'Lampu penerangan jalan sudah mati lebih dari dua minggu.',
        ], $overrides);
    }

    private function createReport(User $owner, string $status, Carbon $deadline, array $overrides = []): CitizenReport
    {
        return CitizenReport::create(array_merge([
            'ticket_code' => 'LP-TEST-'.uniqid(),
            'user_id' => $owner->id,
            'title' => 'Laporan uji kualitas data',
            'category' => 'Umum',
            'priority' => 'normal',
            'location' => 'Lokasi uji',
            'description' => 'Deskripsi laporan uji yang cukup panjang untuk validasi.',
            'status' => $status,
            'sla_hours' => 24,
            'sla_deadline' => $deadline,
            'upvotes_count' => 0,
        ], $overrides));
    }

    public function test_new_report_is_unassigned_and_uses_id_based_ticket_code(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        User::factory()->create(['role' => 'petugas']);

        $this->actingAs($warga)
            ->post(route('laporan.store'), $this->reportPayload())
            ->assertRedirect();

        $report = CitizenReport::query()->firstOrFail();
        $expectedCode = 'LP-'.now('Asia/Jakarta')->year.'-'.str_pad((string) ($report->id + 100), 4, '0', STR_PAD_LEFT);

        $this->assertNull($report->assigned_officer_id);
        $this->assertSame($expectedCode, $report->ticket_code);
        $this->assertSame(0, $report->upvotes_count);
        $this->assertSame(0, ReportUpvote::query()->count());
    }

    public function test_ticket_code_skips_number_that_already_exists(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $year = now('Asia/Jakarta')->year;

        $this->actingAs($warga)->post(route('laporan.store'), $this->reportPayload())->assertRedirect();
        $first = CitizenReport::query()->firstOrFail();

        $collisionCode = 'LP-'.$year.'-'.str_pad((string) ($first->id + 101), 4, '0', STR_PAD_LEFT);
        $first->update(['ticket_code' => $collisionCode]);

        $this->actingAs($warga)->post(route('laporan.store'), $this->reportPayload())->assertRedirect();
        $second = CitizenReport::query()->orderByDesc('id')->firstOrFail();

        $this->assertNotSame($collisionCode, $second->ticket_code);
        $expected = 'LP-'.$year.'-'.str_pad((string) ($second->id + 101), 4, '0', STR_PAD_LEFT);
        $this->assertSame($expected, $second->ticket_code);
    }

    public function test_reporter_cannot_upvote_own_report_and_other_citizen_can_toggle(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $other = User::factory()->create(['role' => 'warga']);
        $report = $this->createReport($owner, 'menunggu_verifikasi', Carbon::now('Asia/Jakarta')->addDays(2));

        $this->actingAs($owner)
            ->post(route('laporan.upvote', $report))
            ->assertSessionHas('error');
        $this->assertSame(0, $report->fresh()->upvotes_count);

        $this->actingAs($other)
            ->post(route('laporan.upvote', $report))
            ->assertRedirect();
        $this->assertSame(1, $report->fresh()->upvotes_count);

        $this->actingAs($other)
            ->post(route('laporan.upvote', $report))
            ->assertRedirect();
        $this->assertSame(0, $report->fresh()->upvotes_count);
    }

    public function test_summary_metrics_match_sla_states(): void
    {
        $now = Carbon::parse('2026-12-17 10:00:00', 'Asia/Jakarta');
        $this->travelTo($now);

        $warga = User::factory()->create(['role' => 'warga']);

        $this->createReport($warga, 'menunggu_verifikasi', $now->copy()->addHours(30));
        $this->createReport($warga, 'diproses', $now->copy()->addHours(5));
        $this->createReport($warga, 'revisi', $now->copy()->subHour());
        $this->createReport($warga, 'selesai', $now->copy()->subHours(2), [
            'resolved_at' => $now->copy()->subHour(),
            'closed_at' => $now->copy()->subMinutes(30),
        ]);
        $this->createReport($warga, 'selesai', $now->copy()->subHours(4), [
            'resolved_at' => $now->copy()->subHours(5),
            'closed_at' => $now->copy()->subHours(4),
        ]);
        $this->createReport($warga, 'menunggu_konfirmasi_warga', $now->copy()->addHours(40), [
            'resolved_at' => $now->copy()->subHour(),
        ]);

        $metrics = CitizenReport::summaryMetrics($now);

        $this->assertSame(6, $metrics['total']);
        $this->assertSame(3, $metrics['on_track']);
        $this->assertSame(1, $metrics['warning']);
        $this->assertSame(2, $metrics['overdue']);
        $this->assertSame(1, $metrics['awaiting_signoff']);
    }

    public function test_audit_ledger_index_is_paginated(): void
    {
        $auditor = User::factory()->create(['role' => 'auditor']);

        for ($i = 1; $i <= 55; $i++) {
            DB::table('audit_logs')->insert([
                'sequence_number' => $i,
                'hash_version' => 2,
                'actor_id' => null,
                'actor_name' => 'Sistem',
                'actor_role' => 'system',
                'action_type' => 'GENESIS_INIT',
                'entity_type' => 'SystemLedger',
                'entity_code' => 'GENESIS',
                'summary' => "Blok uji #{$i}",
                'payload_snapshot' => '{}',
                'prev_hash' => str_repeat('0', 64),
                'current_hash' => hash('sha256', (string) $i),
                'recorded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($auditor)->get(route('audit.index'));

        $response->assertOk();
        $paginator = $response->viewData('logs');
        $this->assertSame(55, $paginator->total());
        $this->assertSame(50, $paginator->perPage());
        $this->assertCount(50, $paginator->items());
    }

    public function test_recording_new_block_flushes_cached_verification(): void
    {
        $service = app(AuditChainService::class);
        $user = User::factory()->create(['role' => 'auditor']);

        $first = $service->record($user, 'PROGRESS_UPDATED', 'PublicProject', 'PRJ-1', 'Blok pertama.', ['x' => 1]);
        $this->assertTrue($service->cachedVerification()['is_valid']);

        $service->record($user, 'PROGRESS_UPDATED', 'PublicProject', 'PRJ-1', 'Blok kedua.', ['x' => 2]);
        AuditLog::query()->whereKey($first->id)->update(['summary' => 'Diubah diam-diam.']);

        $this->assertFalse($service->cachedVerification()['is_valid']);
    }
}
