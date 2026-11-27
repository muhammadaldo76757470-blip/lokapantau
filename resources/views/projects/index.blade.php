@extends('layouts.app')

@section('title', 'Portal Proyek & Transparansi Anggaran — LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Transparansi Anggaran & Geospasial</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">Portal Proyek Publik & Deteksi Anomali</h1>
            <p class="text-sm text-slate-400 mt-1 max-w-2xl">
                Telusuri pagu anggaran, realisasi keuangan, progres fisik lapangan, serta koordinat titik proyek di Kota Semarang.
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

    <!-- Interactive Geospatial Radar Map -->
    <div id="radarMapSection" x-data="{ darkMap: true }" class="glass-panel rounded-2xl p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="text-xs font-mono uppercase tracking-wider text-cyan-300">Peta Pengawasan Geospasial Semarang</div>
                <h2 class="text-lg font-bold text-white">Sebaran Titik Proyek & Radar Anomali ({{ $mapProjects->count() }} Titik)</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="inline-flex items-center gap-1.5 text-rose-300">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                    Anomali Serapan (&ge;15%)
                </span>
                <span class="inline-flex items-center gap-1.5 text-cyan-300">
                    <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                    Berjalan Normal
                </span>
                <span class="inline-flex items-center gap-1.5 text-emerald-300">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                    Selesai 100%
                </span>
                <button type="button" @click="darkMap = !darkMap"
                        class="px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 hover:border-cyan-400 text-slate-200 font-semibold transition cursor-pointer"
                        x-text="darkMap ? 'Mode Peta Terang' : 'Mode Peta Gelap'">
                </button>
            </div>
        </div>

        <div id="projectsRadarMap" :class="{ 'loka-dark-map': darkMap }" class="w-full h-[360px] rounded-xl overflow-hidden border border-cyan-500/25 loka-dark-map"></div>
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
            <div class="glass-panel glass-panel-hover rounded-2xl overflow-hidden flex flex-col justify-between">
                @if ($project->thumbnailUrl())
                    <div class="relative h-44 w-full overflow-hidden bg-slate-950">
                        <img src="{{ $project->thumbnailUrl() }}" alt="{{ $project->title }}" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/30 to-transparent"></div>
                        <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2 text-[11px]">
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-950/85 border border-cyan-500/35 font-mono text-cyan-300">{{ $project->project_code }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-950/85 border {{ $project->riskBadgeClass() }}">{{ $project->riskLabel() }}</span>
                        </div>
                        <div class="absolute bottom-3 left-3 right-3 flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-slate-200 font-medium">{{ $project->category }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-950/85 border {{ $project->statusBadgeClass() }}">{{ $project->statusLabel() }}</span>
                        </div>
                    </div>
                @endif

                <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <a href="{{ route('proyek.show', $project->slug) }}" class="block font-bold text-white text-base hover:text-cyan-300 transition leading-snug">
                            {{ $project->title }}
                        </a>

                        <div class="text-xs text-slate-400 space-y-1">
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

                        <div class="flex items-center justify-between pt-2 text-xs gap-2">
                            @if ($project->latitude && $project->longitude)
                                <button type="button"
                                        onclick="window.focusProjectOnMap('{{ $project->project_code }}')"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-900 border border-slate-700 hover:border-cyan-400 text-slate-300 hover:text-cyan-300 font-medium transition cursor-pointer">
                                    Fokus di Peta
                                </button>
                            @else
                                <span class="text-slate-400">{{ $project->reports_count }} laporan</span>
                            @endif
                            <a href="{{ route('proyek.show', $project->slug) }}" class="font-semibold text-cyan-300 hover:text-cyan-200">
                                Detail Dossier ({{ $project->reports_count }}) &rarr;
                            </a>
                        </div>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('projectsRadarMap');
    if (!mapEl || typeof window.L === 'undefined') return;

    const projects = @json($mapProjects);
    const map = window.L.map(mapEl).setView([-7.002, 110.442], 12);

    window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    const markersByCode = {};
    const bounds = [];

    projects.forEach(p => {
        const variant = p.has_anomaly ? 'anomaly' : (p.status === 'selesai' ? 'completed' : 'active');
        const marker = window.L.marker([p.lat, p.lng], {
            icon: window.createLokaMarkerIcon(variant)
        }).addTo(map);

        const anomalyTag = p.has_anomaly
            ? `<div class="px-2 py-1 rounded bg-rose-500/20 border border-rose-500/40 text-rose-300 text-[11px] font-semibold">Anomali Serapan +${p.variance_gap}%</div>`
            : '';

        marker.bindPopup(`
            <div class="space-y-2 min-w-[230px]">
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="font-mono text-cyan-300 font-semibold">${p.code}</span>
                    <span class="text-slate-300">${p.status_label}</span>
                </div>
                <div class="font-bold text-white text-xs leading-snug">${p.title}</div>
                <div class="text-[11px] text-slate-400">${p.location}</div>
                ${anomalyTag}
                <div class="grid grid-cols-2 gap-2 text-[11px] pt-1 border-t border-slate-700/70">
                    <div>Fisik: <strong class="text-cyan-300">${p.physical}%</strong></div>
                    <div>Dana: <strong class="text-amber-300">${p.financial}%</strong></div>
                </div>
                <a href="${p.url}" class="inline-block text-xs font-bold text-cyan-300 hover:underline">Buka Dossier Proyek &rarr;</a>
            </div>
        `);

        markersByCode[p.code] = { marker, lat: p.lat, lng: p.lng };
        bounds.push([p.lat, p.lng]);
    });

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [36, 36] });
    } else if (bounds.length === 1) {
        map.setView(bounds[0], 14);
    }

    window.focusProjectOnMap = function (code) {
        const target = markersByCode[code];
        if (!target) return;
        document.getElementById('radarMapSection')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => {
            map.flyTo([target.lat, target.lng], 14, { duration: 0.8 });
            target.marker.openPopup();
        }, 350);
    };
});
</script>
@endpush
