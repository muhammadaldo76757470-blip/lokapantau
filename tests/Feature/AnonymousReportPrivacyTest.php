<?php

namespace Tests\Feature;

use App\Models\CitizenReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnonymousReportPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_report_never_exposes_reporter_name_to_visitors(): void
    {
        $owner = User::factory()->create([
            'role' => 'warga',
            'name' => 'Nama Asli Rahasia',
            'email' => 'anonim@example.com',
        ]);

        $report = CitizenReport::create([
            'ticket_code' => 'LP-2026-ANON',
            'user_id' => $owner->id,
            'title' => 'Laporan anonim warga',
            'category' => 'Lingkungan',
            'priority' => 'normal',
            'location' => 'Kelurahan Uji',
            'description' => 'Deskripsi laporan anonim yang cukup panjang untuk diuji.',
            'status' => 'menunggu_konfirmasi_warga',
            'is_anonymous' => true,
            'sla_hours' => 168,
            'sla_deadline' => Carbon::now('Asia/Jakarta')->addDays(2),
            'upvotes_count' => 0,
        ]);

        $this->get(route('laporan.show', $report->ticket_code))
            ->assertOk()
            ->assertSee('Warga Anonim (Terverifikasi)')
            ->assertDontSee('Nama Asli Rahasia');
    }
}
