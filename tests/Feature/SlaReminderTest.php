<?php

namespace Tests\Feature;

use App\Models\CitizenReport;
use App\Models\User;
use App\Notifications\SlaDeadlineNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SlaReminderTest extends TestCase
{
    use RefreshDatabase;

    private function createReport(User $owner, User $officer, string $status, Carbon $deadline, array $overrides = []): CitizenReport
    {
        return CitizenReport::create(array_merge([
            'ticket_code' => 'LP-REM-'.uniqid(),
            'user_id' => $owner->id,
            'assigned_officer_id' => $officer->id,
            'title' => 'Laporan uji pengingat SLA',
            'category' => 'Umum',
            'priority' => 'tinggi',
            'location' => 'Lokasi uji',
            'description' => 'Deskripsi laporan uji yang cukup panjang untuk validasi.',
            'status' => $status,
            'sla_hours' => 72,
            'sla_deadline' => $deadline,
            'upvotes_count' => 0,
        ], $overrides));
    }

    public function test_command_notifies_officers_for_warning_and_overdue_tickets_only(): void
    {
        Notification::fake();
        $now = Carbon::parse('2026-12-17 10:00:00', 'Asia/Jakarta');
        $this->travelTo($now);

        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create([
            'role' => 'petugas',
            'status' => 'active',
            'email' => 'petugas.sla@example.com',
        ]);

        $warning = $this->createReport($owner, $officer, 'diproses', $now->copy()->addHours(5));
        $overdue = $this->createReport($owner, $officer, 'revisi', $now->copy()->subHour());
        $onTrack = $this->createReport($owner, $officer, 'menunggu_verifikasi', $now->copy()->addDays(2));
        $done = $this->createReport($owner, $officer, 'selesai', $now->copy()->addHours(2), [
            'resolved_at' => $now->copy()->subHour(),
        ]);

        $this->artisan('sla:remind')->assertSuccessful();

        Notification::assertSentOnDemandTimes(SlaDeadlineNotification::class, 2);
        $this->assertNotNull($warning->fresh()->sla_reminded_at);
        $this->assertNotNull($overdue->fresh()->sla_reminded_at);
        $this->assertNull($onTrack->fresh()->sla_reminded_at);
        $this->assertNull($done->fresh()->sla_reminded_at);

        $this->artisan('sla:remind')->assertSuccessful();
        Notification::assertSentOnDemandTimes(SlaDeadlineNotification::class, 2);
    }

    public function test_dry_run_does_not_send_notifications(): void
    {
        Notification::fake();
        $now = Carbon::parse('2026-12-17 10:00:00', 'Asia/Jakarta');
        $this->travelTo($now);

        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create(['role' => 'petugas', 'status' => 'active']);
        $report = $this->createReport($owner, $officer, 'diproses', $now->copy()->addHours(3));

        $this->artisan('sla:remind', ['--dry-run' => true])->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertNull($report->fresh()->sla_reminded_at);
    }
}
