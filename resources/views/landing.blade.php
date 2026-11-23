@extends('layouts.app')

@section('title', 'LOKAPANTAU — Transparansi Anggaran, SLA Publik & Audit SHA-256')

@section('content')
    <!-- Hero Section -->
    <section class="relative overflow-hidden pt-10 pb-14 lg:pt-14 lg:pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex flex-wrap items-center gap-2 px-3 py-1.5 rounded-full bg-cyan-500/10 border border-cyan-500/30 text-xs font-semibold text-cyan-300">
                        <span class="px-2 py-0.5 rounded-full bg-cyan-400 text-slate-950 font-bold">SDG 16</span>
                        <span>Tata Kelola Terbuka • Verifikasi Dua Arah • Hash-Chain Audit</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white leading-[1.15]">
                        Menyelami Inti Transparansi:
                        <span class="bg-gradient-to-r from-cyan-300 via-teal-300 to-emerald-300 bg-clip-text text-transparent">
                            Anggaran Terbuka, Aduan Ber-SLA, Audit Anti-Manipulasi
                        </span>
                    </h1>

                    <p class="text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
                        <strong class="text-white">LOKAPANTAU</strong> menutup celah antara data anggaran publik, pengerjaan proyek lapangan, dan laporan warga. Petugas tidak bisa menutup aduan secara sepihak tanpa <span class="text-cyan-300 font-medium">konfirmasi warga</span>, dan setiap perubahan data terkunci dalam rantai <span class="font-mono text-emerald-300">SHA-256</span>.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ route('proyek.index') }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 font-bold text-sm hover:from-cyan-400 hover:to-teal-400 shadow-lg shadow-cyan-500/25 transition">
                            Jelajahi Proyek Publik
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                            </svg>
                        </a>
                        <a href="{{ route('laporan.create') }}"
                           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl glass-panel text-slate-100 font-semibold text-sm hover:border-cyan-400/50 transition">
                            Kirim Laporan Ber-SLA
                        </a>
                        <a href="{{ route('audit.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-3 rounded-xl text-emerald-300 hover:bg-emerald-500/10 text-sm font-semibold transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
                            </svg>
                            Uji Integritas Ledger
                        </a>
                    </div>
                </div>

                <!-- Hero Interactive Live Ledger & Chart Card -->
                <div class="lg:col-span-5">
                    <div class="glass-panel rounded-2xl p-5 sm:p-6 space-y-5 relative overflow-hidden">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-mono uppercase tracking-wider text-cyan-300">Radar Tata Kelola Live</div>
                                <h2 class="text-lg font-bold text-white mt-0.5">Serapan Keuangan vs Progres Fisik</h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-mono {{ $chainStatus['is_valid'] ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border border-rose-500/30' }}">
                                {{ $chainStatus['is_valid'] ? 'CHAIN VALID' : 'ANOMALY' }} #{{ $chainStatus['total_blocks'] }}
                            </span>
                        </div>

                        <div class="h-56">
                            <canvas id="landingBudgetChart"></canvas>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-800/80 text-xs">
                            <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                                <div class="text-slate-400">Deteksi Anomali Serapan</div>
                                <div class="text-lg font-extrabold text-rose-300 mt-0.5">{{ $stats['anomaly_count'] }} Proyek</div>
                                <div class="text-[11px] text-slate-400">Selisih serapan &ge; 15% vs fisik</div>
                            </div>
                            <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                                <div class="text-slate-400">Menunggu Konfirmasi Warga</div>
                                <div class="text-lg font-extrabold text-amber-300 mt-0.5">{{ $stats['awaiting_citizen_signoff'] }} Tiket</div>
                                <div class="text-[11px] text-slate-400">Anti-klaim selesai sepihak</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 KPI Metrics Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-10">
                <div class="glass-panel rounded-2xl p-5">
                    <div class="text-xs font-medium text-slate-400">Total Pagu Proyek Diawasi</div>
                    <div class="text-2xl font-extrabold text-white mt-1">{{ $stats['total_allocated_compact'] }}</div>
                    <div class="text-xs text-cyan-300 mt-2">Realisasi: {{ $stats['total_realized_compact'] }} ({{ $stats['absorption_percent'] }}%)</div>
                </div>
                <div class="glass-panel rounded-2xl p-5">
                    <div class="text-xs font-medium text-slate-400">Proyek Publik Aktif</div>
                    <div class="text-2xl font-extrabold text-white mt-1">{{ $stats['total_projects'] }} Proyek</div>
                    <div class="text-xs text-slate-400 mt-2">Dilengkapi milestone & bukti lapangan</div>
                </div>
                <div class="glass-panel rounded-2xl p-5">
                    <div class="text-xs font-medium text-slate-400">Kepatuhan SLA Aduan</div>
                    <div class="text-2xl font-extrabold text-emerald-300 mt-1">{{ $stats['sla_compliance_rate'] }}%</div>
                    <div class="text-xs text-slate-400 mt-2">Dari {{ $stats['total_reports'] }} laporan masuk</div>
                </div>
                <div class="glass-panel rounded-2xl p-5">
                    <div class="text-xs font-medium text-slate-400">Integritas Ledger SHA-256</div>
                    <div class="text-2xl font-extrabold {{ $chainStatus['is_valid'] ? 'text-emerald-300' : 'text-rose-300' }} mt-1">
                        {{ $chainStatus['verified_blocks'] }}/{{ $chainStatus['total_blocks'] }} Blok
                    </div>
                    <div class="text-[11px] font-mono text-slate-400 mt-2 truncate">Hash: {{ substr($chainStatus['last_hash'], 0, 16) }}…</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Closed-Loop 4-Pillar Architecture Section -->
    <section class="py-10 border-y border-slate-800/70 bg-slate-950/45">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div>
                    <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Arsitektur Closed-Loop Governance</span>
                    <h2 class="text-2xl sm:text-3xl font-bold text-white mt-1">Mengapa LOKAPANTAU Berbeda dari Portal Aduan Biasa?</h2>
                </div>
                <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-cyan-300 hover:text-cyan-200">
                    Coba Simulasi Dashboard Multi-Peran &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="glass-panel rounded-2xl p-5 space-y-2.5">
                    <div class="w-9 h-9 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 font-mono font-bold flex items-center justify-center">01</div>
                    <h3 class="font-bold text-white">Deteksi Anomali Anggaran</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">Membandingkan persentase serapan keuangan terhadap progres fisik. Selisih &ge; 15% otomatis ditandai risiko tinggi.</p>
                </div>
                <div class="glass-panel rounded-2xl p-5 space-y-2.5">
                    <div class="w-9 h-9 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-300 font-mono font-bold flex items-center justify-center">02</div>
                    <h3 class="font-bold text-white">SLA Terhitung Otomatis</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">Tiket Kritikal (24 jam), Tinggi (72 jam), dan Normal (7 hari) dipantau publik dengan indikator keterlambatan terbuka.</p>
                </div>
                <div class="glass-panel rounded-2xl p-5 space-y-2.5">
                    <div class="w-9 h-9 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-mono font-bold flex items-center justify-center">03</div>
                    <h3 class="font-bold text-white">Citizen Sign-Off 2 Arah</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">Petugas wajib melampirkan bukti penyelesaian; tiket hanya ditutup jika warga pelapor mengonfirmasi "Sesuai".</p>
                </div>
                <div class="glass-panel rounded-2xl p-5 space-y-2.5">
                    <div class="w-9 h-9 rounded-lg bg-sky-500/15 border border-sky-500/30 text-sky-300 font-mono font-bold flex items-center justify-center">04</div>
                    <h3 class="font-bold text-white">Audit Chain SHA-256</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">Setiap pembaruan anggaran dan status aduan diikat dengan hash kriptografis berantai agar manipulasi database langsung terdeteksi.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Public Projects & Recent SLA Tickets -->
    <section class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <!-- Projects Highlight -->
            <div>
                <div class="flex items-center justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-white">Proyek Publik Dalam Pengawasan</h2>
                        <p class="text-sm text-slate-400 mt-0.5">Pantau realisasi anggaran dan kesesuaian progres fisik di lapangan.</p>
                    </div>
                    <a href="{{ route('proyek.index') }}" class="text-sm font-semibold text-cyan-300 hover:text-cyan-200">Lihat Semua &rarr;</a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ($projects as $project)
                        <a href="{{ route('proyek.show', $project->slug) }}" class="glass-panel glass-panel-hover rounded-2xl p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-mono text-cyan-300">{{ $project->project_code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full border {{ $project->statusBadgeClass() }}">{{ $project->statusLabel() }}</span>
                                </div>
                                <h3 class="font-bold text-white text-base leading-snug line-clamp-2">{{ $project->title }}</h3>
                                <p class="text-xs text-slate-400">{{ $project->location }} • {{ $project->responsible_agency }}</p>

                                @if ($project->hasBudgetAnomaly())
                                    <div class="px-3 py-2 rounded-lg bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300">
                                        Anomali Serapan: Keuangan {{ $project->financial_progress }}% vs Fisik {{ $project->physical_progress }}% (+{{ $project->budgetVarianceGap() }}%)
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-2.5 pt-3 border-t border-slate-800/80">
                                <div>
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="text-slate-400">Progres Fisik</span>
                                        <span class="font-semibold text-cyan-300">{{ $project->physical_progress }}%</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                                        <div class="h-full bg-gradient-to-r from-cyan-500 to-emerald-400" style="width: {{ $project->physical_progress }}%"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="text-slate-400">Serapan Anggaran ({{ \App\Models\PublicProject::formatCompactRupiah($project->budget_realized) }})</span>
                                        <span class="font-semibold text-amber-300">{{ $project->financial_progress }}%</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                                        <div class="h-full {{ $project->hasBudgetAnomaly() ? 'bg-rose-500' : 'bg-amber-400' }}" style="width: {{ $project->financial_progress }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Two Column: Recent SLA Reports & Recent Audit Blocks -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 glass-panel rounded-2xl p-6">
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <div>
                            <h2 class="text-xl font-bold text-white">Pelacak Aduan Warga & SLA</h2>
                            <p class="text-xs text-slate-400 mt-0.5">Status waktu penyelesaian terbuka untuk setiap tiket.</p>
                        </div>
                        <a href="{{ route('laporan.index') }}" class="text-xs font-semibold text-cyan-300 hover:text-cyan-200">Semua Tiket &rarr;</a>
                    </div>

                    <div class="space-y-3">
                        @foreach ($recentReports as $report)
                            <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block p-4 rounded-xl bg-slate-950/60 border border-slate-800 hover:border-cyan-500/35 transition">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono font-semibold text-cyan-300">{{ $report->ticket_code }}</span>
                                        <span class="px-2 py-0.5 rounded-md border {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md border font-mono {{ $report->slaBadgeClass() }}">
                                        {{ $report->slaSummaryText() }}
                                    </span>
                                </div>
                                <div class="font-semibold text-sm text-white">{{ $report->title }}</div>
                                <div class="text-xs text-slate-400 mt-1 flex flex-wrap items-center justify-between gap-2">
                                    <span>{{ $report->location }}</span>
                                    <span>{{ $report->upvotes_count }} dukungan warga</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="lg:col-span-5 glass-panel rounded-2xl p-6">
                    <div class="flex items-center justify-between gap-4 mb-5">
                        <div>
                            <h2 class="text-xl font-bold text-white">Blok Audit Terbaru</h2>
                            <p class="text-xs text-slate-400 mt-0.5">Rantai hash SHA-256 tidak dapat diubah sepihak.</p>
                        </div>
                        <a href="{{ route('audit.index') }}" class="text-xs font-semibold text-emerald-300 hover:text-emerald-200">Buka Ledger &rarr;</a>
                    </div>

                    <div class="space-y-3">
                        @foreach ($recentAuditBlocks as $block)
                            <div class="p-3.5 rounded-xl bg-slate-950/75 border border-slate-800 space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-mono font-bold text-emerald-300">BLOK #{{ $block->sequence_number }}</span>
                                    <span class="px-2 py-0.5 rounded border {{ $block->actionBadgeClass() }}">{{ $block->actionLabel() }}</span>
                                </div>
                                <p class="text-xs text-slate-200 leading-relaxed">{{ $block->summary }}</p>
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
    if (!canvas || typeof window.Chart === 'undefined') return;

    const projectData = @json($chartProjects);
    new window.Chart(canvas, {
        type: 'bar',
        data: {
            labels: projectData.map(p => p.code.replace('PRJ-SMG-2026-', '#')),
            datasets: [
                {
                    label: 'Progres Fisik (%)',
                    data: projectData.map(p => p.physical),
                    backgroundColor: 'rgba(34, 211, 238, 0.78)',
                    borderRadius: 6,
                },
                {
                    label: 'Serapan Keuangan (%)',
                    data: projectData.map(p => p.financial),
                    backgroundColor: 'rgba(245, 158, 11, 0.78)',
                    borderRadius: 6,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: '#cbd5e1', font: { size: 11 } }
                },
                tooltip: {
                    callbacks: {
                        title: (items) => {
                            const idx = items[0].dataIndex;
                            return projectData[idx].short_title;
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color: '#94a3b8', font: { size: 11 } },
                    grid: { display: false }
                },
                y: {
                    min: 0,
                    max: 100,
                    ticks: { color: '#94a3b8', callback: v => v + '%' },
                    grid: { color: 'rgba(148, 163, 184, 0.12)' }
                }
            }
        }
    });
});
</script>
@endpush
