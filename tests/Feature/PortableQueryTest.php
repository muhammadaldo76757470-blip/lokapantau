<?php

namespace Tests\Feature;

use App\Models\CitizenReport;
use App\Models\PublicProject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortableQueryTest extends TestCase
{
    use RefreshDatabase;

    private function createProject(array $overrides = []): PublicProject
    {
        $title = $overrides['title'] ?? 'Proyek Uji '.Str::random(5);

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
            'description' => 'Deskripsi proyek pengujian query portabel.',
        ], $overrides));
    }

    public function test_project_index_filters_anomaly_and_orders_risk_levels(): void
    {
        $this->createProject([
            'title' => 'Proyek Risiko Tinggi',
            'risk_level' => 'tinggi',
            'financial_progress' => 60,
            'physical_progress' => 20,
        ]);
        $this->createProject([
            'title' => 'Proyek Risiko Sedang',
            'risk_level' => 'sedang',
            'financial_progress' => 40,
            'physical_progress' => 30,
        ]);
        $this->createProject([
            'title' => 'Proyek Risiko Rendah',
            'risk_level' => 'rendah',
            'financial_progress' => 30,
            'physical_progress' => 30,
        ]);

        $this->get(route('proyek.index'))
            ->assertOk()
            ->assertSeeInOrder(['Proyek Risiko Tinggi', 'Proyek Risiko Sedang', 'Proyek Risiko Rendah']);

        $this->get(route('proyek.index', ['anomaly' => 1]))
            ->assertOk()
            ->assertSee('Proyek Risiko Tinggi')
            ->assertDontSee('Proyek Risiko Rendah');
    }

    public function test_report_index_orders_by_status_priority_without_mysql_functions(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        foreach ([
            ['LP-2026-0901', 'selesai'],
            ['LP-2026-0902', 'diproses'],
            ['LP-2026-0903', 'revisi'],
        ] as [$code, $status]) {
            CitizenReport::create([
                'ticket_code' => $code,
                'user_id' => $warga->id,
                'title' => 'Laporan urutan '.$status,
                'category' => 'Umum',
                'priority' => 'normal',
                'location' => 'Lokasi uji',
                'description' => 'Deskripsi laporan uji yang cukup panjang untuk validasi.',
                'status' => $status,
                'sla_hours' => 168,
                'sla_deadline' => Carbon::now('Asia/Jakarta')->addDays(2),
                'upvotes_count' => 0,
            ]);
        }

        $this->get(route('laporan.index'))
            ->assertOk()
            ->assertSeeInOrder(['LP-2026-0903', 'LP-2026-0902', 'LP-2026-0901']);
    }
}
