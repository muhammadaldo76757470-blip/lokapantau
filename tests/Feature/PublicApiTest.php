<?php

namespace Tests\Feature;

use App\Models\CitizenReport;
use App\Models\PublicProject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(): PublicProject
    {
        $title = 'Proyek API '.Str::random(5);

        return PublicProject::create([
            'project_code' => 'PRJ-API-'.Str::upper(Str::random(4)),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'category' => 'Infrastruktur',
            'location' => 'Kota Semarang',
            'responsible_agency' => 'Dinas Pekerjaan Umum',
            'contractor_name' => 'PT Uji Bangun',
            'fiscal_year' => 2026,
            'budget_allocated' => 1_000_000_000,
            'budget_realized' => 700_000_000,
            'physical_progress' => 30,
            'financial_progress' => 70,
            'status' => 'berjalan',
            'risk_level' => 'tinggi',
            'start_date' => '2026-01-01',
            'target_end_date' => '2026-12-31',
            'description' => 'Deskripsi proyek untuk pengujian API publik.',
        ]);
    }

    public function test_projects_index_and_detail_endpoints(): void
    {
        $project = $this->createProject();

        $this->getJson('/api/proyek')
            ->assertOk()
            ->assertJsonPath('data.0.code', $project->project_code)
            ->assertJsonPath('data.0.has_anomaly', true)
            ->assertJsonPath('data.0.budget_variance_gap', 40);

        $this->getJson('/api/proyek/'.$project->slug)
            ->assertOk()
            ->assertJsonPath('data.slug', $project->slug)
            ->assertJsonPath('data.code', $project->project_code);

        $this->getJson('/api/proyek/tidak-ada-slug-ini')->assertNotFound();
    }

    public function test_reports_endpoint_exposes_only_public_fields(): void
    {
        $owner = User::factory()->create([
            'role' => 'warga',
            'name' => 'Pelapor Uji',
            'email' => 'pelapor.rahasia@example.com',
            'nik' => '3374061504980002',
        ]);

        CitizenReport::create([
            'ticket_code' => 'LP-2026-API1',
            'user_id' => $owner->id,
            'title' => 'Laporan uji API publik',
            'category' => 'Umum',
            'priority' => 'normal',
            'location' => 'Lokasi uji',
            'description' => 'Deskripsi laporan uji yang cukup panjang untuk validasi.',
            'status' => 'diproses',
            'sla_hours' => 168,
            'sla_deadline' => Carbon::now('Asia/Jakarta')->addDays(2),
            'upvotes_count' => 0,
        ]);

        $response = $this->getJson('/api/laporan')->assertOk();
        $item = $response->json('data.0');

        $this->assertSame('LP-2026-API1', $item['ticket_code']);
        $this->assertArrayHasKey('sla_state', $item);
        $this->assertArrayHasKey('reporter', $item);
        $this->assertArrayNotHasKey('user', $item);
        $this->assertArrayNotHasKey('user_id', $item);
        $this->assertArrayNotHasKey('nik', $item);
        $this->assertStringNotContainsString('pelapor.rahasia@example.com', $response->getContent());
        $this->assertStringNotContainsString('3374061504980002', $response->getContent());
    }
}
