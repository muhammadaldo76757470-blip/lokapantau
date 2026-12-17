<?php

namespace Tests\Feature;

use App\Models\CitizenReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CitizenReportLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function createReport(User $owner, string $status = 'menunggu_verifikasi', array $overrides = []): CitizenReport
    {
        return CitizenReport::create(array_merge([
            'ticket_code' => 'LP-2026-'.Str::upper(Str::random(6)),
            'user_id' => $owner->id,
            'title' => 'Jalan berlubang di depan sekolah',
            'category' => 'Infrastruktur',
            'priority' => 'normal',
            'location' => 'Jl. Merdeka No. 1',
            'description' => 'Lubang cukup dalam dan membahayakan pengendara.',
            'status' => $status,
            'sla_hours' => 168,
            'sla_deadline' => Carbon::now('Asia/Jakarta')->addDays(7),
            'upvotes_count' => 1,
        ], $overrides));
    }

    public function test_officer_cannot_reopen_completed_ticket(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $report = $this->createReport($owner, 'selesai', [
            'resolved_at' => now(),
            'closed_at' => now(),
        ]);

        $this->actingAs($officer)
            ->post(route('laporan.officer-action', $report), [
                'action' => 'selesaikan_untuk_konfirmasi',
                'resolution_note' => 'Mencoba membuka ulang tiket selesai.',
            ])
            ->assertSessionHasErrors('action');

        $this->assertSame('selesai', $report->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['action_type' => 'REPORT_STATUS_CHANGED']);
    }

    public function test_officer_cannot_skip_directly_to_waiting_confirmation(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $report = $this->createReport($owner, 'menunggu_verifikasi');

        $this->actingAs($officer)
            ->post(route('laporan.officer-action', $report), [
                'action' => 'selesaikan_untuk_konfirmasi',
                'resolution_note' => 'Mencoba melompati tahap penanganan.',
            ])
            ->assertSessionHasErrors('action');

        $this->assertSame('menunggu_verifikasi', $report->fresh()->status);
    }

    public function test_officer_cannot_act_while_waiting_citizen_confirmation(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $report = $this->createReport($owner, 'menunggu_konfirmasi_warga');

        $this->actingAs($officer)
            ->post(route('laporan.officer-action', $report), [
                'action' => 'proses',
                'resolution_note' => 'Mengubah status saat menunggu warga.',
            ])
            ->assertSessionHasErrors('action');

        $this->assertSame('menunggu_konfirmasi_warga', $report->fresh()->status);
    }

    public function test_officer_can_process_then_request_citizen_confirmation(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $report = $this->createReport($owner, 'menunggu_verifikasi');

        $this->actingAs($officer)
            ->post(route('laporan.officer-action', $report), [
                'action' => 'proses',
                'resolution_note' => 'Tim mulai melakukan pengecekan lapangan.',
            ])
            ->assertRedirect(route('laporan.show', $report->ticket_code));

        $this->assertSame('diproses', $report->fresh()->status);
        $this->assertNotNull($report->fresh()->responded_at);

        $this->actingAs($officer)
            ->post(route('laporan.officer-action', $report), [
                'action' => 'selesaikan_untuk_konfirmasi',
                'resolution_note' => 'Lubang sudah ditambal dan diaspal ulang.',
            ])
            ->assertRedirect(route('laporan.show', $report->ticket_code));

        $fresh = $report->fresh();
        $this->assertSame('menunggu_konfirmasi_warga', $fresh->status);
        $this->assertNotNull($fresh->resolved_at);
        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'REPORT_STATUS_CHANGED',
            'entity_code' => $report->ticket_code,
        ]);
    }

    public function test_only_owner_can_sign_off_report(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $other = User::factory()->create(['role' => 'warga']);
        $report = $this->createReport($owner, 'menunggu_konfirmasi_warga', [
            'resolved_at' => now(),
        ]);

        $this->actingAs($other)
            ->post(route('laporan.citizen-signoff', $report), [
                'decision' => 'setuju',
                'citizen_rating' => 5,
                'citizen_feedback' => 'Saya bukan pemilik tiket ini.',
            ])
            ->assertForbidden();

        $this->assertSame('menunggu_konfirmasi_warga', $report->fresh()->status);
    }

    public function test_owner_sign_off_approves_and_closes_report(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $report = $this->createReport($owner, 'menunggu_konfirmasi_warga', [
            'resolved_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post(route('laporan.citizen-signoff', $report), [
                'decision' => 'setuju',
                'citizen_rating' => 5,
                'citizen_feedback' => 'Perbaikan sudah sesuai di lapangan.',
            ])
            ->assertRedirect(route('laporan.show', $report->ticket_code));

        $fresh = $report->fresh();
        $this->assertSame('selesai', $fresh->status);
        $this->assertNotNull($fresh->closed_at);
        $this->assertSame(5, $fresh->citizen_rating);
        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'CITIZEN_SIGN_OFF',
            'entity_code' => $report->ticket_code,
        ]);
    }

    public function test_owner_can_request_revision_and_officer_can_finish_again(): void
    {
        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $report = $this->createReport($owner, 'menunggu_konfirmasi_warga', [
            'resolved_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post(route('laporan.citizen-signoff', $report), [
                'decision' => 'revisi',
                'citizen_feedback' => 'Tambalan masih retak dan perlu diulang.',
            ])
            ->assertRedirect(route('laporan.show', $report->ticket_code));

        $this->assertSame('revisi', $report->fresh()->status);

        $this->actingAs($officer)
            ->post(route('laporan.officer-action', $report), [
                'action' => 'selesaikan_untuk_konfirmasi',
                'resolution_note' => 'Tambalan ulang selesai dan sudah diuji.',
            ])
            ->assertRedirect(route('laporan.show', $report->ticket_code));

        $this->assertSame('menunggu_konfirmasi_warga', $report->fresh()->status);
    }

    public function test_admin_cannot_approve_account_that_is_already_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeStaff = User::factory()->create(['role' => 'petugas', 'status' => 'active']);

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.approve', $activeStaff))
            ->assertStatus(422);

        $this->assertSame('active', $activeStaff->fresh()->status);
    }

    public function test_admin_cannot_reject_account_that_is_already_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeStaff = User::factory()->create(['role' => 'petugas', 'status' => 'active']);

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.reject', $activeStaff), [
                'rejection_reason' => 'Tidak boleh menolak akun aktif.',
            ])
            ->assertStatus(422);

        $this->assertSame('active', $activeStaff->fresh()->status);
    }
}
