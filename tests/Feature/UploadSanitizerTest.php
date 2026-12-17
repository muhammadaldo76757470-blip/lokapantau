<?php

namespace Tests\Feature;

use App\Models\CitizenReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadSanitizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_evidence_is_reencoded_to_sanitized_jpeg(): void
    {
        Storage::fake('public');
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)
            ->post(route('laporan.store'), [
                'title' => 'Penerangan jalan mati di gang warga',
                'category' => 'Penerangan',
                'priority' => 'normal',
                'location' => 'Jl. Melati Gang 3',
                'description' => 'Lampu penerangan jalan sudah mati lebih dari dua minggu.',
                'evidence_image' => UploadedFile::fake()->image('bukti.png', 320, 240),
            ])
            ->assertRedirect();

        $report = CitizenReport::query()->firstOrFail();
        $this->assertNotNull($report->evidence_image);
        $this->assertStringEndsWith('.jpg', $report->evidence_image);
        Storage::disk('public')->assertExists($report->evidence_image);
    }

    public function test_non_image_evidence_is_rejected(): void
    {
        Storage::fake('public');
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)
            ->post(route('laporan.store'), [
                'title' => 'Penerangan jalan mati di gang warga',
                'category' => 'Penerangan',
                'priority' => 'normal',
                'location' => 'Jl. Melati Gang 3',
                'description' => 'Lampu penerangan jalan sudah mati lebih dari dua minggu.',
                'evidence_image' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('evidence_image');

        $this->assertSame(0, CitizenReport::query()->count());
    }

    public function test_officer_resolution_image_is_sanitized(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'warga']);
        $officer = User::factory()->create(['role' => 'petugas']);
        $report = CitizenReport::create([
            'ticket_code' => 'LP-2026-UPLOAD',
            'user_id' => $owner->id,
            'title' => 'Lampu jalan mati di tikungan',
            'category' => 'Penerangan',
            'priority' => 'normal',
            'location' => 'Jl. Melati Gang 3',
            'description' => 'Lampu penerangan jalan sudah mati lebih dari dua minggu.',
            'status' => 'diproses',
            'sla_hours' => 168,
            'sla_deadline' => Carbon::now('Asia/Jakarta')->addDays(7),
            'upvotes_count' => 0,
        ]);

        $this->actingAs($officer)
            ->post(route('laporan.officer-action', $report), [
                'action' => 'selesaikan_untuk_konfirmasi',
                'resolution_note' => 'Lampu sudah diganti dengan unit baru.',
                'resolution_image' => UploadedFile::fake()->image('hasil.png', 320, 240),
            ])
            ->assertRedirect(route('laporan.show', $report->ticket_code));

        $fresh = $report->fresh();
        $this->assertStringEndsWith('.jpg', $fresh->resolution_image);
        Storage::disk('public')->assertExists($fresh->resolution_image);
    }
}
