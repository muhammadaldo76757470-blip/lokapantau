@extends('layouts.app')

@section('title', 'Portal Proyek & Transparansi Anggaran — LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Transparansi Anggaran & Fisik</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">Portal Proyek Publik & Deteksi Anomali</h1>
            <p class="text-sm text-slate-400 mt-1 max-w-2xl">
                Telusuri pagu anggaran, realisasi keuangan, progres fisik lapangan, serta potensi deviasi serapan pada proyek daerah.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('proyek.index', ['anomaly' => 1]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-rose-200 text-xs font-semibold hover:bg-rose-500/25 transition">
                <span class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span>
                Filter Anomali Serapan ({{ $summary['anomaly_count'] }})
            </a>
            <a href="{{ route('laporan.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-cyan-500 text-slate-950 text-xs font-bold hover:bg-cyan-400 transition">
                + Laporkan Kendala Proyek
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-panel rounded-2xl p-4">
            <div class="text-xs text-slate-400">Total Pagu Diawasi</div>
            <div class="text-xl font-extrabold text-white mt-1">{{ $summary['total_allocated'] }}</div>
        </div>
        <div class="glass-panel rounded-2xl p-4">
            <div class="text-xs text-slate-400">Total Realisasi Keuangan</div>
            <div class="text-xl font-extrabold text-amber-300 mt-1">{{ $summary['total_realized'] }}</div>
        </div>
        <div class="glass-panel rounded-2xl p-4">
            <div class="text-xs text-slate-400">Rata-rata Progres Fisik</div>
            <div class="text-xl font-extrabold text-cyan-300 mt-1">{{ $summary['avg_physical'] }}%</div>
        </div>
        <div class="glass-panel rounded-2xl p-4">
            <div class="text-xs text-slate-400">Indikasi Deviasi &ge; 15%</div>
            <div class="text-xl font-extrabold text-rose-300 mt-1">{{ $summary['anomaly_count'] }} Proyek</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('proyek.index') }}" class="glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, kode, lokasi, dinas..."
               class="lg:col-span-2 px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-cyan-400">

        <select name="category" class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400">
            <option value="">Semua Sektor</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>

        <select name="status" class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400">
            <option value="">Semua Status</option>
            <option value="berjalan" @selected(request('status') === 'berjalan')>Sedang Berjalan</option>
            <option value="evaluasi" @selected(request('status') === 'evaluasi')>Evaluasi Teknis</option>
            <option value="bermasalah" @selected(request('status') === 'bermasalah')>Perlu Atensi</option>
            <option value="selesai" @selected(request('status') === 'selesai')>Selesai 100%</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold text-sm hover:bg-cyan-400 transition cursor-pointer">
                Terapkan
            </button>
            @if (request()->hasAny(['search', 'category', 'status', 'risk_level', 'anomaly']))
                <a href="{{ route('proyek.index') }}" class="px-3 py-2.5 rounded-xl bg-slate-800 text-slate-300 text-sm hover:text-white transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Projects Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($projects as $project)
            <div class="glass-panel glass-panel-hover rounded-2xl p-5 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono text-cyan-300">{{ $project->project_code }}</span>
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full border {{ $project->riskBadgeClass() }}">{{ $project->riskLabel() }}</span>
                            <span class="px-2 py-0.5 rounded-full border {{ $project->statusBadgeClass() }}">{{ $project->statusLabel() }}</span>
                        </div>
                    </div>

                    <a href="{{ route('proyek.show', $project->slug) }}" class="block font-bold text-white text-base hover:text-cyan-300 transition leading-snug">
                        {{ $project->title }}
                    </a>

                    <div class="text-xs text-slate-400 space-y-1">
                        <div>Sektor: <span class="text-slate-200">{{ $project->category }}</span></div>
                        <div>Lokasi: <span class="text-slate-200">{{ $project->location }}</span></div>
                        <div>Instansi: <span class="text-slate-200">{{ $project->responsible_agency }}</span></div>
                    </div>

                    @if ($project->hasBudgetAnomaly())
                        <div class="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-200">
                            <span class="font-bold">Peringatan Anomali:</span> Serapan keuangan ({{ $project->financial_progress }}%) mendahului progres fisik ({{ $project->physical_progress }}%) sebesar <strong>+{{ $project->budgetVarianceGap() }}%</strong>.
                        </div>
                    @endif
                </div>

                <div class="space-y-3 pt-3 border-t border-slate-800/80">
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-lg bg-slate-950/70 border border-slate-800">
                            <div class="text-slate-400">Pagu Anggaran</div>
                            <div class="font-bold text-white mt-0.5">{{ \App\Models\PublicProject::formatCompactRupiah($project->budget_allocated) }}</div>
                        </div>
                        <div class="p-2.5 rounded-lg bg-slate-950/70 border border-slate-800">
                            <div class="text-slate-400">Realisasi Dana</div>
                            <div class="font-bold text-amber-300 mt-0.5">{{ \App\Models\PublicProject::formatCompactRupiah($project->budget_realized) }}</div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-400">Fisik Lapangan</span>
                                <span class="font-semibold text-cyan-300">{{ $project->physical_progress }}%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-cyan-500 to-emerald-400" style="width: {{ $project->physical_progress }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-400">Serapan Keuangan</span>
                                <span class="font-semibold text-amber-300">{{ $project->financial_progress }}%</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                                <div class="h-full {{ $project->hasBudgetAnomaly() ? 'bg-rose-500' : 'bg-amber-400' }}" style="width: {{ $project->financial_progress }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2 text-xs">
                        <span class="text-slate-400">{{ $project->reports_count }} laporan warga terkait</span>
                        <a href="{{ route('proyek.show', $project->slug) }}" class="font-semibold text-cyan-300 hover:text-cyan-200">
                            Detail Dossier &rarr;
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3 glass-panel rounded-2xl p-10 text-center text-slate-400">
                Tidak ada proyek yang sesuai filter pencarian Anda.
            </div>
        @endforelse
    </div>
</div>
@endsection
