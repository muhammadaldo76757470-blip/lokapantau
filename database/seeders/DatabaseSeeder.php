<?php

namespace Database\Seeders;

use App\Models\CitizenReport;
use App\Models\ProjectMilestone;
use App\Models\PublicProject;
use App\Models\ReportUpvote;
use App\Models\User;
use App\Services\AuditChainService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $auditService = app(AuditChainService::class);
        $now = Carbon::now('Asia/Jakarta');

        // 1. Seed Users (3 Primary Demo Roles + 2 Additional Citizens)
        $warga = User::create([
            'name' => 'Budi Santoso',
            'username' => 'warga',
            'email' => 'warga@lokapantau.id',
            'password' => Hash::make('password123'),
            'nik' => '3374061504980002',
            'kk' => '3374061201100001',
            'phone' => '081228114401',
            'role' => 'warga',
            'status' => 'active',
            'email_verified_at' => $now,
            'profile_completed_at' => $now,
            'avatar_color' => '#06b6d4',
        ]);

        $petugas = User::create([
            'name' => 'Ir. Hendra Wijaya, M.T.',
            'username' => 'petugas',
            'email' => 'petugas@lokapantau.id',
            'password' => Hash::make('password123'),
            'nik' => '3374010903820004',
            'phone' => '08112700412',
            'role' => 'petugas',
            'agency_name' => 'Dinas Pekerjaan Umum & Tata Ruang Kota Semarang',
            'nip' => '197508172003121002',
            'unit_kerja' => 'Bidang Bina Marga',
            'status' => 'active',
            'email_verified_at' => $now,
            'profile_completed_at' => $now,
            'avatar_color' => '#3b82f6',
        ]);

        $auditor = User::create([
            'name' => 'Dra. Ratna Kusuma, Ak., CA.',
            'username' => 'auditor',
            'email' => 'auditor@lokapantau.id',
            'password' => Hash::make('password123'),
            'nik' => '3374022207790001',
            'phone' => '08112988310',
            'role' => 'auditor',
            'agency_name' => 'Inspektorat Daerah Kota Semarang',
            'nip' => '198203102008012005',
            'unit_kerja' => 'Bidang Pengawasan Akuntabilitas',
            'status' => 'active',
            'email_verified_at' => $now,
            'profile_completed_at' => $now,
            'avatar_color' => '#10b981',
        ]);

        $admin = User::create([
            'name' => 'Administrator LOKAPANTAU',
            'username' => 'admin',
            'email' => 'admin@lokapantau.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => $now,
            'profile_completed_at' => $now,
            'avatar_color' => '#7c3aed',
        ]);

        $siti = User::create([
            'name' => 'Siti Aminah',
            'username' => 'siti.aminah',
            'email' => 'siti.aminah@warga.id',
            'password' => Hash::make('password123'),
            'nik' => '3374054809950007',
            'kk' => '3374051201150002',
            'phone' => '085641239800',
            'role' => 'warga',
            'status' => 'active',
            'email_verified_at' => $now,
            'profile_completed_at' => $now,
            'avatar_color' => '#8b5cf6',
        ]);

        $dimas = User::create([
            'name' => 'Dimas Pratama',
            'username' => 'dimas.pratama',
            'email' => 'dimas.pratama@warga.id',
            'password' => Hash::make('password123'),
            'nik' => '3374081201010003',
            'kk' => '3374081201010004',
            'phone' => '082138451120',
            'role' => 'warga',
            'status' => 'active',
            'email_verified_at' => $now,
            'profile_completed_at' => $now,
            'avatar_color' => '#f59e0b',
        ]);

        // Genesis Audit Block (#1)
        $auditService->record(
            null,
            'GENESIS_INIT',
            'SystemLedger',
            'LOKAPANTAU-2027',
            'Inisialisasi rantai audit kriptografis SHA-256 LOKAPANTAU Tahun Anggaran 2026.',
            [
                'platform' => 'LOKAPANTAU',
                'sdg_alignment' => 'SDG 16 - Peace, Justice, and Strong Institutions',
                'hash_algorithm' => 'SHA-256',
            ],
            $now->copy()->subDays(20)
        );

        // 2. Seed 6 Public Projects in Semarang
        $projectsData = [
            [
                'project_code' => 'PRJ-SMG-2026-001',
                'title' => 'Revitalisasi Drainase & Rumah Pompa Banjir Kawasan Kaligawe',
                'slug' => 'revitalisasi-drainase-pompa-banjir-kaligawe',
                'category' => 'Drainase & Banjir',
                'location' => 'Kec. Gayamsari & Genuk, Kota Semarang',
                'latitude' => -6.9598120,
                'longitude' => 110.4534210,
                'responsible_agency' => 'Dinas Pekerjaan Umum & Tata Ruang',
                'contractor_name' => 'PT Karya Tirta Nusantara',
                'fiscal_year' => 2026,
                'budget_allocated' => 4_850_000_000,
                'budget_realized' => 4_122_500_000,
                'physical_progress' => 58,
                'financial_progress' => 85,
                'status' => 'bermasalah',
                'risk_level' => 'tinggi',
                'start_date' => '2026-06-15',
                'target_end_date' => '2026-12-15',
                'description' => 'Normalisasi saluran primer sepanjang 2,4 km serta pemasangan 2 unit pompa banjir berkapasitas 1.500 liter/detik untuk mengatasi genangan rob dan hujan ekstrem di koridor Kaligawe.',
                'thumbnail_image' => 'images/projects/kaligawe-drainase.webp',
                'milestones' => [
                    ['1', 'Pembebasan Lahan & Pengukuran Hidrologi', 20, 20, 970_000_000, 'terverifikasi', 'Berita acara survei dan pematokan koordinat selesai 100%.'],
                    ['2', 'Pemasangan Box Culvert Sektor A (1,2 km)', 50, 50, 1_455_000_000, 'terverifikasi', 'Uji tekan beton K-350 lulus verifikasi pengawas teknis.'],
                    ['3', 'Instalasi Panel & Rumah Pompa Sektor B', 80, 58, 1_697_500_000, 'tertunda', 'Pencairan termin ke-3 telah masuk, namun pengadaan impeller pompa cadangan terlambat 14 hari.'],
                    ['4', 'Uji Beban Banjir & Serah Terima Operasional', 100, 0, 0, 'terjadwal', 'Menunggu penyelesaian instalasi rumah pompa Sektor B.'],
                ],
            ],
            [
                'project_code' => 'PRJ-SMG-2026-002',
                'title' => 'Perbaikan Jalan & Trotoar Ramah Difabel Koridor Tembalang - Banyumanik',
                'slug' => 'perbaikan-jalan-trotoar-difabel-tembalang-banyumanik',
                'category' => 'Infrastruktur Jalan',
                'location' => 'Jl. Prof. Soedarto - Ngesrep, Kec. Tembalang',
                'latitude' => -7.0521450,
                'longitude' => 110.4368120,
                'responsible_agency' => 'Dinas Pekerjaan Umum & Tata Ruang',
                'contractor_name' => 'CV Bangun Marga Utama',
                'fiscal_year' => 2026,
                'budget_allocated' => 3_200_000_000,
                'budget_realized' => 2_368_000_000,
                'physical_progress' => 72,
                'financial_progress' => 74,
                'status' => 'berjalan',
                'risk_level' => 'rendah',
                'start_date' => '2026-07-01',
                'target_end_date' => '2026-12-20',
                'description' => 'Pelapisan aspal AC-WC sepanjang 3,1 km dilengkapi jalur pemandu difabel (guiding block), grill penutup saluran baja, dan ramp akses halte BRT.',
                'thumbnail_image' => 'images/projects/tembalang-trotoar.webp',
                'milestones' => [
                    ['1', 'Rekayasa Lalu Lintas & Pengupasan Aspal Lama', 25, 25, 640_000_000, 'terverifikasi', 'Seluruh segmen pengupasan rampung tepat jadwal.'],
                    ['2', 'Pemasangan Kanstin, Guiding Block & Saluran Tepi', 55, 55, 960_000_000, 'terverifikasi', 'Jalur difabel terpasang pada kedua sisi koridor kampus.'],
                    ['3', 'Pengaspalan Lapis Aus & Pemasangan Grill Drainase', 85, 72, 768_000_000, 'berjalan', 'Pekerjaan aspal 2,3 km selesai, tersisa penyempurnaan grill dan marka.'],
                    ['4', 'Pengecatan Marka Termoplastik & Audit Kelaikan', 100, 0, 0, 'terjadwal', 'Dijadwalkan pekan kedua Desember 2026.'],
                ],
            ],
            [
                'project_code' => 'PRJ-SMG-2026-003',
                'title' => 'Rehabilitasi Puskesmas Pembantu & Digitalisasi Antrean Bulusan',
                'slug' => 'rehabilitasi-puskesmas-digitalisasi-antrean-bulusan',
                'category' => 'Fasilitas Kesehatan',
                'location' => 'Kel. Bulusan, Kec. Tembalang, Kota Semarang',
                'latitude' => -7.0588210,
                'longitude' => 110.4481120,
                'responsible_agency' => 'Dinas Kesehatan Kota Semarang',
                'contractor_name' => 'PT Medika Sarana Mandiri',
                'fiscal_year' => 2026,
                'budget_allocated' => 1_750_000_000,
                'budget_realized' => 1_750_000_000,
                'physical_progress' => 100,
                'financial_progress' => 100,
                'status' => 'selesai',
                'risk_level' => 'rendah',
                'start_date' => '2026-04-10',
                'target_end_date' => '2026-10-30',
                'description' => 'Renovasi ruang tunggu berstandar ventilasi sehat, ruang laktasi, dan implementasi sistem antrean digital terintegrasi BPJS Kesehatan.',
                'thumbnail_image' => 'images/projects/bulusan-puskesmas.webp',
                'milestones' => [
                    ['1', 'Renovasi Struktur Atap & Ruang Pelayanan Umum', 35, 35, 612_500_000, 'terverifikasi', 'Struktur baja ringan & plafon anti-jamur terpasang.'],
                    ['2', 'Instalasi Ruang Tunggu Ramah Lansia & Disabilitas', 70, 70, 612_500_000, 'terverifikasi', 'Akses kursi roda dan toilet khusus lolos uji.'],
                    ['3', 'Integrasi Kiosk Antrean & Rekam Medis Elektronik', 90, 90, 350_000_000, 'terverifikasi', 'Uji sinkronisasi antrean berjalan tanpa kendala.'],
                    ['4', 'Serah Terima Final & Evaluasi Kepuasan Pasien', 100, 100, 175_000_000, 'terverifikasi', 'Sudah beroperasi melayani 140+ pasien per hari.'],
                ],
            ],
            [
                'project_code' => 'PRJ-SMG-2026-004',
                'title' => 'Pemasangan PJU Surya Cerdas Jalur Lingkar Utara & Tambaklorok',
                'slug' => 'pemasangan-pju-surya-cerdas-lingkar-utara-tambaklorok',
                'category' => 'Penerangan & Energi',
                'location' => 'Kec. Semarang Utara, Kota Semarang',
                'latitude' => -6.9472310,
                'longitude' => 110.4310450,
                'responsible_agency' => 'Dinas Perhubungan Kota Semarang',
                'contractor_name' => 'PT Surya Lentera Bahari',
                'fiscal_year' => 2026,
                'budget_allocated' => 2_400_000_000,
                'budget_realized' => 1_920_000_000,
                'physical_progress' => 52,
                'financial_progress' => 80,
                'status' => 'evaluasi',
                'risk_level' => 'tinggi',
                'start_date' => '2026-06-20',
                'target_end_date' => '2026-12-10',
                'description' => 'Pengadaan dan pemasangan 120 tiang Penerangan Jalan Umum tenaga surya ber-sensor IoT untuk keamanan jalur nelayan dan kawasan pesisir Tambaklorok.',
                'thumbnail_image' => 'images/projects/tambaklorok-pju.webp',
                'milestones' => [
                    ['1', 'Pengecoran Pondasi Tiang 120 Titik', 30, 30, 600_000_000, 'terverifikasi', 'Pondasi beton seluruh titik telah mengeras sesuai spesifikasi.'],
                    ['2', 'Pengadaan Unit Baterai LiFePO4 & Panel Surya', 60, 52, 1_320_000_000, 'tertunda', 'Pembayaran termin peralatan mencapai 80%, namun 12 unit baterai gagal lolos uji ketahanan salt-spray.'],
                    ['3', 'Kalibrasi Sensor Cahaya & Telemetry Dashboard', 85, 0, 0, 'terjadwal', 'Menunggu penggantian unit baterai oleh vendor.'],
                    ['4', 'Uji Nyala Malam Hari 7x24 Jam', 100, 0, 0, 'terjadwal', 'Akan diaudit bersama Inspektorat dan warga setempat.'],
                ],
            ],
            [
                'project_code' => 'PRJ-SMG-2026-005',
                'title' => 'Renovasi Ruang Kelas & Laboratorium SMP Negeri Kawasan Semarang Timur',
                'slug' => 'renovasi-ruang-kelas-laboratorium-smpn-semarang-timur',
                'category' => 'Pendidikan & Sekolah',
                'location' => 'Kec. Semarang Timur, Kota Semarang',
                'latitude' => -6.9821040,
                'longitude' => 110.4398120,
                'responsible_agency' => 'Dinas Pendidikan Kota Semarang',
                'contractor_name' => 'PT Cendekia Bangun Persada',
                'fiscal_year' => 2026,
                'budget_allocated' => 2_950_000_000,
                'budget_realized' => 1_888_000_000,
                'physical_progress' => 61,
                'financial_progress' => 64,
                'status' => 'berjalan',
                'risk_level' => 'sedang',
                'start_date' => '2026-07-15',
                'target_end_date' => '2026-12-28',
                'description' => 'Rehabilitasi 8 ruang kelas tahan gempa, pembaruan instalasi kelistrikan laboratorium komputer, dan penataan area drop-off siswa agar tidak menimbulkan kemacetan.',
                'thumbnail_image' => 'images/projects/semarang-timur-sekolah.webp',
                'milestones' => [
                    ['1', 'Pembongkaran Plafon Lapuk & Perkuatan Kolom', 25, 25, 737_500_000, 'terverifikasi', 'Struktur kolom tambahan selesai diverifikasi konsultan.'],
                    ['2', 'Pemasangan Rangka Atap & Instalasi Listrik Lab', 60, 61, 1_150_500_000, 'berjalan', 'Jaringan kelistrikan lab selesai 100%, pengerjaan keramik kelas berjalan.'],
                    ['3', 'Pengecatan Ramah Anak & Furnitur Ergonomis', 85, 0, 0, 'terjadwal', 'Pengiriman meja-kursi dijadwalkan awal Desember.'],
                    ['4', 'Penataan Zona Aman Sekolah & Serah Terima', 100, 0, 0, 'terjadwal', 'Target selesai akhir tahun anggaran 2026.'],
                ],
            ],
            [
                'project_code' => 'PRJ-SMG-2026-006',
                'title' => 'Pengembangan Sentra Kuliner & Sanitasi IPAL Pasar Tradisional Pedurungan',
                'slug' => 'pengembangan-sentra-kuliner-ipal-pasar-pedurungan',
                'category' => 'Pelayanan Publik Digital',
                'location' => 'Pasar Pedurungan, Kec. Pedurungan',
                'latitude' => -7.0049100,
                'longitude' => 110.4669050,
                'responsible_agency' => 'Dinas Perdagangan Kota Semarang',
                'contractor_name' => 'CV Tirta Niaga Sejahtera',
                'fiscal_year' => 2026,
                'budget_allocated' => 1_900_000_000,
                'budget_realized' => 1_140_000_000,
                'physical_progress' => 57,
                'financial_progress' => 60,
                'status' => 'berjalan',
                'risk_level' => 'rendah',
                'start_date' => '2026-08-01',
                'target_end_date' => '2026-12-24',
                'description' => 'Revitalisasi 48 lapak kuliner higienis lengkap dengan Instalasi Pengolahan Air Limbah (IPAL) terpadu dan papan informasi retribusi pasar transparan berbasis QR.',
                'thumbnail_image' => 'images/projects/pedurungan-pasar.webp',
                'milestones' => [
                    ['1', 'Pembangunan Bak Penampungan IPAL Blok A-C', 30, 30, 570_000_000, 'terverifikasi', 'Uji kedap air kolam IPAL dinyatakan lulus.'],
                    ['2', 'Konstruksi Atap Canopy & Meja Keramik Lapak', 60, 57, 570_000_000, 'berjalan', '40 dari 48 lapak telah terpasang keramik dan keran air bersih.'],
                    ['3', 'Pemasangan Papan Retribusi Digital & QR Kios', 85, 0, 0, 'terjadwal', 'Integrasi data pedagang bersama pengelola pasar.'],
                    ['4', 'Uji Aliran IPAL & Penyerahan Kunci Pedagang', 100, 0, 0, 'terjadwal', 'Direncanakan minggu ketiga Desember 2026.'],
                ],
            ],
        ];

        $projects = [];
        foreach ($projectsData as $idx => $pData) {
            $milestones = $pData['milestones'];
            unset($pData['milestones']);
            $pData['last_updated_by'] = $petugas->id;

            $project = PublicProject::create($pData);
            $projects[$project->project_code] = $project;

            foreach ($milestones as $m) {
                ProjectMilestone::create([
                    'public_project_id' => $project->id,
                    'stage_number' => (int) $m[0],
                    'title' => $m[1],
                    'target_percentage' => $m[2],
                    'actual_percentage' => $m[3],
                    'budget_used' => $m[4],
                    'status' => $m[5],
                    'evidence_note' => $m[6],
                    'completed_at' => $m[5] === 'terverifikasi' ? $now->copy()->subDays(12 - $idx) : null,
                ]);
            }

            $auditService->record(
                $petugas,
                'PROJECT_CREATED',
                'PublicProject',
                $project->project_code,
                "Registrasi proyek {$project->project_code}: {$project->title}",
                [
                    'project_code' => $project->project_code,
                    'budget_allocated' => $project->budget_allocated,
                    'responsible_agency' => $project->responsible_agency,
                ],
                $now->copy()->subDays(19 - $idx)
            );
        }

        // Record 2 historical progress audit blocks highlighting anomalies on Kaligawe & Tambaklorok
        $auditService->record(
            $petugas,
            'PROGRESS_UPDATED',
            'PublicProject',
            'PRJ-SMG-2026-001',
            'Pembaruan termin ke-3 proyek Kaligawe: serapan keuangan 85%, progres fisik lapangan 58% (deviasi +27%).',
            [
                'project_code' => 'PRJ-SMG-2026-001',
                'physical_progress' => 58,
                'financial_progress' => 85,
                'risk_level' => 'tinggi',
            ],
            $now->copy()->subDays(6)
        );

        $auditService->record(
            $auditor,
            'PROGRESS_UPDATED',
            'PublicProject',
            'PRJ-SMG-2026-004',
            'Inspektorat menandai status Evaluasi Teknis pada PJU Surya Tambaklorok akibat selisih serapan 80% vs fisik 52%.',
            [
                'project_code' => 'PRJ-SMG-2026-004',
                'physical_progress' => 52,
                'financial_progress' => 80,
                'risk_level' => 'tinggi',
            ],
            $now->copy()->subDays(4)
        );

        // 3. Seed 6 Citizen Reports across all lifecycle & SLA states
        $reportsData = [
            [
                'ticket_code' => 'LP-2026-0101',
                'user' => $warga,
                'project' => $projects['PRJ-SMG-2026-001'],
                'officer' => $petugas,
                'title' => 'Pompa Drainase Kaligawe Sektor B Mati Saat Hujan Deras Sore Hari',
                'category' => 'Drainase & Banjir',
                'priority' => 'kritikal',
                'location' => 'Jl. Kaligawe Raya KM 4 (Dekat Jembatan Tol)',
                'description' => 'Air menggenang setinggi 35 cm sejak pukul 16.30 WIB karena dua pompa portabel di Sektor B tidak menyala dan panel kontrol terlihat ditutup terpal.',
                'evidence_image' => 'reports/evidence/lp-0101-kaligawe.png',
                'status' => 'diproses',
                'sla_hours' => 24,
                'created_at' => $now->copy()->subHours(38),
                'sla_deadline' => $now->copy()->subHours(14), // OVERDUE by 14h
                'responded_at' => $now->copy()->subHours(20),
                'resolution_note' => 'Tim teknis sedang memeriksa modul inverter panel pompa Sektor B dan mendatangkan pompa mobile cadangan.',
                'upvotes' => [$warga, $siti, $dimas],
            ],
            [
                'ticket_code' => 'LP-2026-0102',
                'user' => $warga,
                'project' => $projects['PRJ-SMG-2026-002'],
                'officer' => $petugas,
                'title' => 'Penutup Grill Saluran Trotoar Jl. Prof. Soedarto Terbuka & Membahayakan',
                'category' => 'Infrastruktur Jalan',
                'priority' => 'tinggi',
                'location' => 'Trotoar Depan Gerbang Timur Undip, Tembalang',
                'description' => 'Dua lempeng besi grill saluran drainase trotoar baru terlepas sehingga meninggalkan lubang selebar 40 cm di jalur pejalan kaki dan guiding block difabel.',
                'evidence_image' => 'reports/evidence/lp-0102-before.png',
                'resolution_image' => 'reports/resolution/lp-0102-after.png',
                'status' => 'menunggu_konfirmasi_warga',
                'sla_hours' => 72,
                'created_at' => $now->copy()->subHours(46),
                'sla_deadline' => $now->copy()->addHours(26), // ON TRACK
                'responded_at' => $now->copy()->subHours(30),
                'resolved_at' => $now->copy()->subHours(3),
                'resolution_note' => 'Grill saluran baja baru tipe engsel anti-lepas telah dipasang ulang dan dilas pengunci pada kedua titik. Silakan pelapor memverifikasi kondisi lapangan.',
                'upvotes' => [$warga, $dimas],
            ],
            [
                'ticket_code' => 'LP-2026-0103',
                'user' => $siti,
                'project' => $projects['PRJ-SMG-2026-004'],
                'officer' => $petugas,
                'title' => '12 Titik Lampu PJU Surya di Ruas Tambaklorok Padam Total Setelah Pemasangan',
                'category' => 'Penerangan & Energi',
                'priority' => 'tinggi',
                'location' => 'Jl. Tambak Mulyo - Kampung Nelayan Tambaklorok',
                'description' => 'Lampu hanya menyala selama 2 hari pertama lalu mati total sejak malam ketiga. Warga khawatir keselamatan nelayan dan pengendara saat dini hari.',
                'evidence_image' => 'reports/evidence/lp-0103-tambaklorok.png',
                'status' => 'revisi',
                'sla_hours' => 72,
                'created_at' => $now->copy()->subHours(62),
                'sla_deadline' => $now->copy()->addHours(10), // WARNING (<= 18h)
                'responded_at' => $now->copy()->subHours(45),
                'resolved_at' => $now->copy()->subHours(16),
                'resolution_note' => 'Vendor sempat melakukan reset kontroler, namun 5 titik kembali meredup setelah pukul 23.00 WIB.',
                'citizen_feedback' => 'Setelah dicek warga pukul 23.30 WIB, lampu nomor 4 sampai 9 masih redup lalu mati. Mohon ganti baterai sesuai kontrak, bukan sekadar reset.',
                'upvotes' => [$siti, $warga, $dimas],
            ],
            [
                'ticket_code' => 'LP-2026-0104',
                'user' => $warga,
                'project' => $projects['PRJ-SMG-2026-003'],
                'officer' => $petugas,
                'title' => 'Tombol Audio Antrean Khusus Lansia di Puskesmas Bulusan Belum Aktif',
                'category' => 'Fasilitas Kesehatan',
                'priority' => 'normal',
                'location' => 'Puskesmas Pembantu Kel. Bulusan, Tembalang',
                'description' => 'Layar monitor antrean digital sudah menyala, namun panggilan suara loket prioritas lansia masih terlalu pelan terdengar dari area ruang tunggu luar.',
                'evidence_image' => 'reports/evidence/lp-0104-bulusan.png',
                'resolution_image' => 'reports/resolution/lp-0104-resolved.png',
                'status' => 'selesai',
                'sla_hours' => 168,
                'created_at' => $now->copy()->subDays(9),
                'sla_deadline' => $now->copy()->subDays(2),
                'responded_at' => $now->copy()->subDays(8),
                'resolved_at' => $now->copy()->subDays(4),
                'closed_at' => $now->copy()->subDays(3),
                'resolution_note' => 'Speaker tambahan 20W telah dipasang di koridor tunggu luar dan kalibrasi audio loket lansia selesai diuji.',
                'citizen_feedback' => 'Sudah dicek saat mengantar orang tua berobat pagi ini, suara antrean sangat jelas dan petugas sigap.',
                'citizen_rating' => 5,
                'upvotes' => [$warga, $siti],
            ],
            [
                'ticket_code' => 'LP-2026-0105',
                'user' => $dimas,
                'project' => $projects['PRJ-SMG-2026-005'],
                'officer' => $petugas,
                'title' => 'Tumpukan Material Pasir & Bekisting Proyek Sekolah Menutup Sebagian Bahu Jalan',
                'category' => 'Pendidikan & Sekolah',
                'priority' => 'normal',
                'location' => 'Jl. Dr. Cipto Depan SMP Negeri Kawasan Semarang Timur',
                'description' => 'Material proyek diletakkan tanpa pembatas safety cone sehingga menyempitkan jalan saat jam kepulangan siswa pukul 13.00 WIB.',
                'evidence_image' => 'reports/evidence/lp-0105-sekolah.png',
                'status' => 'menunggu_verifikasi',
                'sla_hours' => 168,
                'created_at' => $now->copy()->subHours(24),
                'sla_deadline' => $now->copy()->addHours(144), // ON TRACK
                'upvotes' => [$dimas, $warga],
            ],
            [
                'ticket_code' => 'LP-2026-0106',
                'user' => $siti,
                'project' => $projects['PRJ-SMG-2026-006'],
                'officer' => $petugas,
                'title' => 'Saluran IPAL Sementara Blok C Pasar Pedurungan Menimbulkan Bau Menyengat',
                'category' => 'Pelayanan Publik Digital',
                'priority' => 'tinggi',
                'location' => 'Blok C Los Kuliner Pasar Pedurungan',
                'description' => 'Pipa penyambung sementara ke bak IPAL tampak bocor di sambungan elbow sehingga air limbah menggenang di dekat lapak pedagang.',
                'evidence_image' => 'reports/evidence/lp-0106-pasar.png',
                'status' => 'diproses',
                'sla_hours' => 72,
                'created_at' => $now->copy()->subHours(60),
                'sla_deadline' => $now->copy()->addHours(12), // WARNING
                'responded_at' => $now->copy()->subHours(36),
                'resolution_note' => 'Pengelola pasar dan kontraktor sedang mengganti sambungan pipa PVC ke tipe high-density ber-seal karet.',
                'is_anonymous' => true,
                'upvotes' => [$siti, $warga],
            ],
        ];

        foreach ($reportsData as $rData) {
            $upvoters = collect($rData['upvotes'])->reject(fn ($u) => $u->id === $rData['user']->id)->values();
            $reporter = $rData['user'];
            $project = $rData['project'];
            $officer = $rData['officer'];

            $report = CitizenReport::create([
                'ticket_code' => $rData['ticket_code'],
                'user_id' => $reporter->id,
                'public_project_id' => $project->id,
                'assigned_officer_id' => $officer->id,
                'title' => $rData['title'],
                'category' => $rData['category'],
                'priority' => $rData['priority'],
                'location' => $rData['location'],
                'description' => $rData['description'],
                'evidence_image' => $rData['evidence_image'] ?? null,
                'resolution_image' => $rData['resolution_image'] ?? null,
                'resolution_note' => $rData['resolution_note'] ?? null,
                'citizen_feedback' => $rData['citizen_feedback'] ?? null,
                'citizen_rating' => $rData['citizen_rating'] ?? null,
                'status' => $rData['status'],
                'sla_hours' => $rData['sla_hours'],
                'sla_deadline' => $rData['sla_deadline'],
                'responded_at' => $rData['responded_at'] ?? null,
                'resolved_at' => $rData['resolved_at'] ?? null,
                'closed_at' => $rData['closed_at'] ?? null,
                'upvotes_count' => count($upvoters),
                'is_anonymous' => $rData['is_anonymous'] ?? false,
                'created_at' => $rData['created_at'],
                'updated_at' => $rData['resolved_at'] ?? $rData['responded_at'] ?? $rData['created_at'],
            ]);

            foreach ($upvoters as $upvoter) {
                ReportUpvote::create([
                    'citizen_report_id' => $report->id,
                    'user_id' => $upvoter->id,
                ]);
            }

            $auditService->record(
                $reporter,
                'REPORT_SUBMITTED',
                'CitizenReport',
                $report->ticket_code,
                "Laporan warga [{$report->ticket_code}] dengan target SLA {$report->sla_hours} jam.",
                [
                    'ticket_code' => $report->ticket_code,
                    'priority' => $report->priority,
                    'sla_hours' => $report->sla_hours,
                    'project_code' => $project->project_code,
                ],
                $rData['created_at']
            );
        }

        // Additional Audit Chain Events for Two-Way Sign-Off & Resolution
        $auditService->record(
            $petugas,
            'REPORT_STATUS_CHANGED',
            'CitizenReport',
            'LP-2026-0102',
            'Petugas menyelesaikan perbaikan grill trotoar Jl. Prof. Soedarto; tiket menunggu konfirmasi dua arah dari warga.',
            [
                'ticket_code' => 'LP-2026-0102',
                'status_before' => 'diproses',
                'status_after' => 'menunggu_konfirmasi_warga',
            ],
            $now->copy()->subHours(3)
        );

        $auditService->record(
            $warga,
            'CITIZEN_SIGN_OFF',
            'CitizenReport',
            'LP-2026-0104',
            'Warga menyetujui penyelesaian audio antrean Puskesmas Bulusan (Rating 5/5). Tiket resmi ditutup.',
            [
                'ticket_code' => 'LP-2026-0104',
                'status_before' => 'menunggu_konfirmasi_warga',
                'status_after' => 'selesai',
                'citizen_rating' => 5,
            ],
            $now->copy()->subDays(3)
        );

        // Pastikan jangkar eksternal tersedia sejak data awal dibuat.
        $auditService->anchorChain();
    }
}
