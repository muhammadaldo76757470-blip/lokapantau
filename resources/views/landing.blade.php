@extends('layouts.app')

@section('title', 'LOKAPANTAU | Portal Transparansi Anggaran, SLA Publik & Audit Terbuka')
@section('description', 'Pantau realisasi anggaran proyek publik, aduan warga berbasis SLA, verifikasi dua arah, dan catatan audit SHA-256 yang dapat diverifikasi publik.')

@section('content')
    <!-- Editorial Masthead Hero -->
    <section class="bg-white border-b border-[#E2DFD7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
                <!-- Left Editorial Column -->
                <div class="lg:col-span-7 space-y-6">
                    <h1 class="font-serif text-3xl sm:text-4xl lg:text-[44px] font-bold tracking-tight text-[#14181F] leading-[1.14]">
                        Pengawasan Anggaran Daerah, Aduan Ber-SLA, dan Konfirmasi Dua Arah Warga.
                    </h1>

                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                        LOKAPANTAU menghubungkan data realisasi keuangan proyek dengan progres fisik lapangan. Petugas tidak dapat menutup tiket aduan secara sepihak tanpa persetujuan pelapor, dan setiap perubahan data tercatat dalam rantai hash <span class="font-mono text-sm text-[#0F2D52] font-semibold">SHA-256</span>.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ route('proyek.index') }}"
                           class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-5 py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition">
                            Telusuri Proyek &amp; Peta
                        </a>
                        <a href="{{ route('laporan.create') }}"
                           class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-5 py-3 rounded-lg bg-white border border-[#D6D3C9] text-[#14181F] font-semibold text-sm hover:border-[#0F2D52] transition">
                            Kirim Aduan Lapangan
                        </a>
                        <a href="{{ route('audit.index') }}"
                           class="inline-flex min-h-11 items-center gap-1.5 whitespace-nowrap px-3 py-3 text-sm font-semibold text-[#0F2D52] hover:underline">
                            Verifikasi Ledger SHA-256
                        </a>
                    </div>

                    <!-- Inline Editorial Ledger Summary Strip -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-6 border-t border-[#E2DFD7]">
                        <div>
                            <div class="text-xs text-slate-500">Total Pagu Proyek</div>
                            <div class="font-mono text-xl font-bold text-[#14181F] mt-1 tabular-nums">{{ $stats['total_allocated_compact'] }}</div>
                            <div class="text-xs text-slate-600 mt-0.5">{{ $stats['total_projects'] }} proyek aktif</div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">Realisasi Dana</div>
                            <div class="font-mono text-xl font-bold text-amber-800 mt-1 tabular-nums">{{ $stats['total_realized_compact'] }}</div>
                            <div class="text-xs text-slate-600 mt-0.5">{{ $stats['absorption_percent'] }}% terserap</div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">Kepatuhan SLA</div>
                            <div class="font-mono text-xl font-bold text-emerald-800 mt-1 tabular-nums">{{ $stats['sla_compliance_rate'] }}%</div>
                            <div class="text-xs text-slate-600 mt-0.5">dari {{ $stats['total_reports'] }} tiket</div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500">Anomali Serapan</div>
                            <div class="font-mono text-xl font-bold text-rose-800 mt-1 tabular-nums">{{ $stats['anomaly_count'] }} Proyek</div>
                            <div class="text-xs text-slate-600 mt-0.5">selisih &ge; 15% vs fisik</div>
                        </div>
                    </div>
                </div>

                <!-- Right Data & Map Panel -->
                <div class="lg:col-span-5"
                     x-data="{
                        tab: 'chart',
                        switchTab(next) {
                            this.tab = next;
                            if (next === 'map') {
                                this.$nextTick(() => {
                                    window.dispatchEvent(new CustomEvent('loka-hero-map-visible'));
                                });
                            }
                        }
                     }">
                    <div class="bg-[#F8F7F4] border border-[#E2DFD7] rounded-xl p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[11px] font-mono text-slate-500">Pemantauan langsung</div>
                                <h2 class="text-sm sm:text-base font-bold leading-snug text-[#14181F]" x-text="tab === 'chart' ? 'Serapan Keuangan vs Progres Fisik' : 'Peta Lokasi Proyek Semarang'"></h2>
                            </div>
                            <div class="inline-flex shrink-0 rounded-lg bg-white border border-[#D6D3C9] p-0.5 text-xs">
                                <button type="button" @click="switchTab('chart')"
                                        class="inline-flex min-h-11 items-center whitespace-nowrap px-3 py-1 rounded-md font-semibold transition cursor-pointer"
                                        :class="tab === 'chart' ? 'bg-[#0F2D52] text-white' : 'text-slate-600 hover:text-[#14181F]'">
                                    Grafik
                                </button>
                                <button type="button" @click="switchTab('map')"
                                        class="inline-flex min-h-11 items-center whitespace-nowrap px-3 py-1 rounded-md font-semibold transition cursor-pointer"
                                        :class="tab === 'map' ? 'bg-[#0F2D52] text-white' : 'text-slate-600 hover:text-[#14181F]'">
                                    Peta
                                </button>
                            </div>
                        </div>

                        <div x-show="tab === 'chart'" class="h-60 bg-white rounded-lg border border-[#E2DFD7] p-3">
                            <canvas id="landingBudgetChart"></canvas>
                        </div>

                        <div x-show="tab === 'map'" x-cloak class="h-60 rounded-lg overflow-hidden border border-[#D6D3C9]">
                            <div id="landingRadarMap" class="w-full h-full"></div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div class="p-3 rounded-lg bg-white border border-[#E2DFD7]">
                                <div class="text-slate-500">Menunggu Sign-Off Warga</div>
                                <div class="font-mono text-base font-bold text-amber-800 mt-0.5">{{ $stats['awaiting_citizen_signoff'] }} Tiket</div>
                            </div>
                            <div class="p-3 rounded-lg bg-white border border-[#E2DFD7]">
                                <div class="text-slate-500">Integritas Rantai SHA-256</div>
                                <div class="font-mono text-base font-bold {{ $chainStatus['is_valid'] ? 'text-emerald-800' : 'text-rose-800' }} mt-0.5">
                                    {{ $chainStatus['verified_blocks'] }}/{{ $chainStatus['total_blocks'] }} Blok Valid
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Compact Closed-Loop Workflow Bar (Non-Cliché Horizontal Ledger) -->
    <section class="border-b border-[#E2DFD7] bg-[#EFECE4]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div class="flex items-start gap-3">
                    <span class="font-mono font-bold text-[#0F2D52] bg-white border border-[#D6D3C9] px-2 py-0.5 rounded">01</span>
                    <div>
                        <div class="font-bold text-[#14181F]">Pagu &amp; Anomali Otomatis</div>
                        <div class="text-slate-600 mt-0.5">Selisih serapan &ge;15% atas progres fisik langsung ditandai risiko tinggi.</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="font-mono font-bold text-[#0F2D52] bg-white border border-[#D6D3C9] px-2 py-0.5 rounded">02</span>
                    <div>
                        <div class="font-bold text-[#14181F]">Tiket Aduan Ber-SLA</div>
                        <div class="text-slate-600 mt-0.5">Batas waktu 24j (Kritikal), 72j (Tinggi), dan 7 hari (Normal) terbuka ke publik.</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="font-mono font-bold text-[#0F2D52] bg-white border border-[#D6D3C9] px-2 py-0.5 rounded">03</span>
                    <div>
                        <div class="font-bold text-[#14181F]">Konfirmasi Dua Arah Warga</div>
                        <div class="text-slate-600 mt-0.5">Tiket hanya ditutup setelah pelapor memverifikasi foto hasil perbaikan.</div>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="font-mono font-bold text-[#0F2D52] bg-white border border-[#D6D3C9] px-2 py-0.5 rounded">04</span>
                    <div>
                        <div class="font-bold text-[#14181F]">Segel Hash SHA-256</div>
                        <div class="text-slate-600 mt-0.5">Perubahan status &amp; anggaran terikat berantai untuk mendeteksi manipulasi data.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Public Projects & Operational Feeds -->
    <section class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <!-- Projects Highlight -->
            <div>
                <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                    <div>
                        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F]">Proyek Publik Dalam Pengawasan</h2>
                        <p class="text-sm text-slate-600 mt-1">Dokumentasi lapangan, serapan dana APBD, dan deviasi progres fisik.</p>
                    </div>
                    <a href="{{ route('proyek.index') }}" class="text-sm font-semibold text-[#0F2D52] hover:underline">
                        Lihat Seluruh Proyek &amp; Peta
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($projects as $project)
                        <a href="{{ route('proyek.show', $project->slug) }}" class="editorial-card editorial-card-hover overflow-hidden flex flex-col justify-between">
                            @if ($project->thumbnailUrl())
                                <div class="relative h-48 w-full bg-slate-200 overflow-hidden border-b border-[#E2DFD7]">
                                    <img src="{{ $project->thumbnailUrl() }}" alt="{{ $project->title }}" width="1376" height="768" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="px-2 py-0.5 rounded bg-white/95 border border-[#D6D3C9] font-mono font-semibold text-[#14181F]">{{ $project->project_code }}</span>
                                        <span class="px-2 py-0.5 rounded border font-semibold {{ $project->statusBadgeClass() }}">{{ $project->statusLabel() }}</span>
                                    </div>
                                </div>
                            @endif

                            <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                                <div class="space-y-2">
                                    <div class="text-xs font-medium text-slate-500">{{ $project->category }} | {{ $project->location }}</div>
                                    <h3 class="font-bold text-[#14181F] text-base leading-snug line-clamp-2">{{ $project->title }}</h3>
                                    <div class="text-xs text-slate-600">{{ $project->responsible_agency }}</div>

                                    @if ($project->hasBudgetAnomaly())
                                        <div class="px-3 py-2 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-900">
                                            <strong>Anomali Serapan:</strong> Keuangan {{ $project->financial_progress }}% vs Fisik {{ $project->physical_progress }}% (+{{ $project->budgetVarianceGap() }}%)
                                        </div>
                                    @endif
                                </div>

                                <div class="space-y-2.5 pt-3 border-t border-[#E2DFD7]">
                                    <div>
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="text-slate-600">Progres Fisik</span>
                                            <span class="font-mono font-bold text-[#0F2D52]">{{ $project->physical_progress }}%</span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                            <div class="h-full bg-[#0F2D52]" style="width: {{ $project->physical_progress }}%"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="text-slate-600">Serapan ({{ \App\Models\PublicProject::formatCompactRupiah($project->budget_realized) }})</span>
                                            <span class="font-mono font-bold {{ $project->hasBudgetAnomaly() ? 'text-rose-700' : 'text-amber-700' }}">{{ $project->financial_progress }}%</span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                            <div class="h-full {{ $project->hasBudgetAnomaly() ? 'bg-rose-600' : 'bg-amber-600' }}" style="width: {{ $project->financial_progress }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Two Column: Recent SLA Reports & Recent Audit Blocks -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 editorial-card p-6">
                    <div class="flex items-center justify-between gap-4 mb-5 pb-3 border-b border-[#E2DFD7]">
                        <div>
                            <h2 class="font-serif text-xl font-bold text-[#14181F]">Pelacak Aduan Warga &amp; SLA</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Tenggat penanganan dan konfirmasi warga terkini.</p>
                        </div>
                        <a href="{{ route('laporan.index') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-[#0F2D52] hover:underline">Semua Tiket</a>
                    </div>

                    <div class="divide-y divide-[#E2DFD7]">
                        @foreach ($recentReports as $report)
                            <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block py-3.5 first:pt-0 last:pb-0 hover:bg-[#FAF9F6] -mx-2 px-2 rounded-lg transition">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-bold text-[#0F2D52]">{{ $report->ticket_code }}</span>
                                        <span class="px-2 py-0.5 rounded border font-medium {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded border font-mono font-medium {{ $report->slaBadgeClass() }}">
                                        {{ $report->slaSummaryText() }}
                                    </span>
                                </div>
                                <div class="font-semibold text-sm text-[#14181F]">{{ $report->title }}</div>
                                <div class="text-xs text-slate-500 mt-1 flex flex-wrap items-center justify-between gap-2">
                                    <span>{{ $report->location }}</span>
                                    <span>{{ $report->upvotes_count }} dukungan warga</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-5 editorial-card p-6">
                    <div class="flex items-center justify-between gap-4 mb-5 pb-3 border-b border-[#E2DFD7]">
                        <div>
                            <h2 class="font-serif text-xl font-bold text-[#14181F]">Catatan Audit SHA-256</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Rekam jejak berantai yang tidak dapat diubah diam-diam.</p>
                        </div>
                        <a href="{{ route('audit.index') }}" class="shrink-0 whitespace-nowrap text-xs font-semibold text-[#0F2D52] hover:underline">Buka Ledger</a>
                    </div>

                    <div class="space-y-3">
                        @foreach ($recentAuditBlocks as $block)
                            <div class="p-3.5 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7] space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-mono font-bold text-[#0F2D52]">BLOK #{{ $block->sequence_number }}</span>
                                    <span class="px-2 py-0.5 rounded border font-medium {{ $block->actionBadgeClass() }}">{{ $block->actionLabel() }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500">Ringkasan rinci hanya tersedia untuk staf berwenang di halaman ledger.</p>
                                <div class="text-[11px] font-mono text-slate-500 flex items-center justify-between gap-2 pt-1">
                                    <span>{{ $block->entity_code }}</span>
                                    <span>{{ $block->shortHash() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('landingBudgetChart');
    if (canvas && typeof window.Chart !== 'undefined') {
        const projectData = @json($chartProjects);
        new window.Chart(canvas, {
            type: 'bar',
            data: {
                labels: projectData.map(p => p.code.replace('PRJ-SMG-2026-', '#')),
                datasets: [
                    {
                        label: 'Progres Fisik (%)',
                        data: projectData.map(p => p.physical),
                        backgroundColor: '#0F2D52',
                        borderRadius: 4,
                    },
                    {
                        label: 'Serapan Keuangan (%)',
                        data: projectData.map(p => p.financial),
                        backgroundColor: '#D97706',
                        borderRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: '#334155', font: { size: 11 } } },
                    tooltip: {
                        callbacks: {
                            title: (items) => projectData[items[0].dataIndex].short_title
                        }
                    }
                },
                scales: {
                    x: { ticks: { color: '#475569', font: { size: 11 } }, grid: { display: false } },
                    y: {
                        min: 0, max: 100,
                        ticks: { color: '#475569', callback: v => v + '%' },
                        grid: { color: '#E2DFD7' }
                    }
                }
            }
        });
    }

    let heroMap = null;
    const mapProjects = @json($mapProjects);

    function initHeroMap() {
        const el = document.getElementById('landingRadarMap');
        if (!el || typeof window.L === 'undefined') return;
        if (heroMap) {
            setTimeout(() => heroMap.invalidateSize(), 80);
            return;
        }

        heroMap = window.L.map(el, { zoomControl: true }).setView([-7.002, 110.442], 11);
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(heroMap);

        mapProjects.forEach(p => {
            const variant = p.has_anomaly ? 'anomaly' : (p.status === 'selesai' ? 'completed' : 'active');
            const marker = window.L.marker([p.lat, p.lng], {
                icon: window.createLokaMarkerIcon(variant)
            }).addTo(heroMap);

            marker.bindPopup(`
                <div class="space-y-1.5 min-w-[200px]">
                    <div class="text-[11px] font-mono text-[#0F2D52] font-semibold">${p.code} | ${p.status_label}</div>
                    <div class="font-bold text-[#14181F] text-xs">${p.title}</div>
                    <div class="text-[11px] text-slate-600">Fisik: <strong class="text-[#0F2D52]">${p.physical}%</strong> | Dana: <strong class="text-amber-800">${p.financial}%</strong></div>
                    <a href="${p.url}" class="inline-block text-[11px] font-semibold text-[#0F2D52] underline">Buka Dossier</a>
                </div>
            `);
        });

        setTimeout(() => heroMap.invalidateSize(), 120);
    }

    window.addEventListener('loka-hero-map-visible', initHeroMap);
});
</script>
@endpush
