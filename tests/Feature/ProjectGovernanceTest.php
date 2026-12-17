<?php

namespace Tests\Feature;

use App\Models\PublicProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProjectGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(array $overrides = []): PublicProject
    {
        $title = 'Proyek Tata Kelola '.Str::random(5);

        return PublicProject::create(array_merge([
            'project_code' => 'PRJ-'.Str::upper(Str::random(6)),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'category' => 'Infrastruktur',
            'location' => 'Kota Semarang',
            'responsible_agency' => 'Dinas Pekerjaan Umum',
            'contractor_name' => 'PT Uji Bangun',
            'fiscal_year' => 2026,
            'budget_allocated' => 1_000_000_000,
            'budget_realized' => 300_000_000,
            'physical_progress' => 30,
            'financial_progress' => 30,
            'status' => 'berjalan',
            'risk_level' => 'rendah',
            'start_date' => '2026-01-01',
            'target_end_date' => '2026-12-31',
            'description' => 'Deskripsi proyek untuk pengujian dual control.',
        ], $overrides));
    }

    private function progressPayload(array $overrides = []): array
    {
        return array_merge([
            'physical_progress' => 50,
            'budget_realized' => 600_000_000,
            'status' => 'berjalan',
            'audit_note' => 'Progres fisik diverifikasi setelah pengecekan lapangan.',
        ], $overrides);
    }

    public function test_petugas_can_update_progress_and_result_requires_auditor_verification(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $project = $this->createProject();

        $this->actingAs($petugas)
            ->post(route('proyek.update-progres', $project), $this->progressPayload())
            ->assertRedirect(route('proyek.show', $project->slug));

        $fresh = $project->fresh();
        $this->assertSame(50, $fresh->physical_progress);
        $this->assertSame(60, $fresh->financial_progress);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'PROGRESS_UPDATED',
            'entity_code' => $project->project_code,
        ]);
    }

    public function test_auditor_cannot_update_progress_directly(): void
    {
        $auditor = User::factory()->create(['role' => 'auditor']);
        $project = $this->createProject();

        $this->actingAs($auditor)
            ->post(route('proyek.update-progres', $project), $this->progressPayload())
            ->assertForbidden();

        $this->assertSame(30, $project->fresh()->physical_progress);
    }

    public function test_auditor_can_endorse_project_progress(): void
    {
        $auditor = User::factory()->create(['role' => 'auditor']);
        $project = $this->createProject();

        $this->actingAs($auditor)
            ->post(route('proyek.verify', $project), [
                'verification_note' => 'Data serapan dan progres fisik sesuai hasil inspeksi lapangan.',
            ])
            ->assertRedirect(route('proyek.show', $project->slug));

        $fresh = $project->fresh();
        $this->assertSame($auditor->id, $fresh->verified_by);
        $this->assertNotNull($fresh->verified_at);
        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'PROJECT_VERIFIED',
            'entity_code' => $project->project_code,
        ]);
    }

    public function test_petugas_update_after_verification_resets_endorsement(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $auditor = User::factory()->create(['role' => 'auditor']);
        $project = $this->createProject([
            'verified_by' => $auditor->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($petugas)
            ->post(route('proyek.update-progres', $project), $this->progressPayload())
            ->assertRedirect(route('proyek.show', $project->slug));

        $fresh = $project->fresh();
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
    }

    public function test_warga_cannot_update_or_verify_project(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $project = $this->createProject();

        $this->actingAs($warga)
            ->post(route('proyek.update-progres', $project), $this->progressPayload())
            ->assertForbidden();

        $this->actingAs($warga)
            ->post(route('proyek.verify', $project), ['verification_note' => 'Mencoba mengesahkan.'])
            ->assertForbidden();
    }
}
