@extends('layouts.app')

@section('title', 'Portal Proyek & Transparansi Anggaran | LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-6 border-b border-[#E2DFD7]">
        <div>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-[#14181F]">Portal Proyek Publik &amp; Deteksi Anomali</h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-2xl">
                Telusuri pagu anggaran, realisasi keuangan, progres fisik lapangan, serta koordinat titik proyek di Kota Semarang.
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('proyek.index', ['anomaly' => 1]) }}"
               class="inline-flex min-h-10 items-center gap-2 whitespace-nowrap px-4 py-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold hover:bg-rose-100 transition">
                Filter Anomali Serapan ({{ $summary['anomaly_count'] }})
            </a>
            <a href="{{ route('laporan.create') }}"
               class="inline-flex min-h-10 items-center gap-2 whitespace-nowrap px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white text-xs font-bold hover:bg-[#163D6E] transition">
                + Laporkan Kendala Proyek
            </a>
        </div>
    </div>

    <!-- Summary Ledger Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="editorial-card p-4">
            <div class="text-xs text-slate-500">Total Pagu Diawasi</div>
            <div class="font-mono text-xl font-bold text-[#14181F] mt-1">{{ $summary['total_allocated'] }}</div>
        </div>
        <div class="editorial-card p-4">
            <div class="text-xs text-slate-500">Total Realisasi Keuangan</div>
            <div class="font-mono text-xl font-bold text-amber-800 mt-1">{{ $summary['total_realized'] }}</div>
        </div>
        <div class="editorial-card p-4">
            <div class="text-xs text-slate-500">Rata-rata Progres Fisik</div>
            <div class="font-mono text-xl font-bold text-[#0F2D52] mt-1">{{ $summary['avg_physical'] }}%</div>
        </div>
        <div class="editorial-card p-4">
            <div class="text-xs text-slate-500">Indikasi Deviasi &ge; 15%</div>
            <div class="font-mono text-xl font-bold text-rose-800 mt-1">{{ $summary['anomaly_count'] }} Proyek</div>
        </div>
    </div>

    <!-- Interactive Geospatial Map (Daylight OpenStreetMap Default + Optional Dark Toggle) -->
    <div id="radarMapSection" x-data="{ darkMap: false }" class="editorial-card p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-serif text-xl font-bold text-[#14181F]">Sebaran Titik Proyek &amp; Radar Anomali ({{ $mapProjects->count() }} Titik)</h2>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="inline-flex items-center gap-1.5 text-rose-800 font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#be123c]"></span>
                    Anomali (&ge;15%)
                </span>
                <span class="inline-flex items-center gap-1.5 text-[#0F2D52] font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0f2d52]"></span>
                    Berjalan Normal
                </span>
                <span class="inline-flex items-center gap-1.5 text-emerald-800 font-medium">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#15803d]"></span>
                    Selesai 100%
                </span>
                <button type="button" @click="darkMap = !darkMap"
                        class="inline-flex min-h-11 items-center whitespace-nowrap px-3 py-1.5 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] hover:border-[#0F2D52] text-[#14181F] font-semibold transition cursor-pointer"
                        x-text="darkMap ? 'Peta Standar' : 'Peta Gelap'">
                </button>
            </div>
        </div>

        <div id="projectsRadarMap" :class="{ 'loka-dark-map': darkMap }" class="w-full h-[360px] rounded-xl overflow-hidden border border-[#D6D3C9]"></div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('proyek.index') }}" class="editorial-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, kode, lokasi, dinas..."
               class="lg:col-span-2 px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] placeholder-slate-400 focus:outline-none focus:border-[#0F2D52]">

        <select name="category" class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
            <option value="">Semua Sektor</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
            @endforeach
        </select>

        <select name="status" class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
            <option value="">Semua Status</option>
            <option value="berjalan" @selected(request('status') === 'berjalan')>Sedang Berjalan</option>
            <option value="evaluasi" @selected(request('status') === 'evaluasi')>Evaluasi Teknis</option>
            <option value="bermasalah" @selected(request('status') === 'bermasalah')>Perlu Atensi</option>
            <option value="selesai" @selected(request('status') === 'selesai')>Selesai 100%</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Terapkan
            </button>
            @if (request()->hasAny(['search', 'category', 'status', 'risk_level', 'anomaly']))
                <a href="{{ route('proyek.index') }}" class="inline-flex min-h-11 items-center px-3 py-2.5 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-slate-700 text-sm font-medium hover:text-[#14181F] transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Projects Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($projects as $project)
            <div class="editorial-card editorial-card-hover overflow-hidden flex flex-col justify-between">
                @if ($project->thumbnailUrl())
                    <div class="relative h-44 w-full bg-slate-200 border-b border-[#E2DFD7]">
                        <img src="{{ $project->thumbnailUrl() }}" alt="{{ $project->title }}" width="1376" height="768" loading="lazy" decoding="async" class="w-full h-full object-cover">
                        <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2 text-[11px]">
                            <span class="px-2 py-0.5 rounded bg-white/95 border border-[#D6D3C9] font-mono font-semibold text-[#14181F]">{{ $project->project_code }}</span>
                            <span class="px-2 py-0.5 rounded border font-semibold {{ $project->riskBadgeClass() }}">{{ $project->riskLabel() }}</span>
                        </div>
                        <div class="absolute bottom-3 right-3">
                            <span class="px-2 py-0.5 rounded border text-[11px] font-semibold bg-white/95 {{ $project->statusBadgeClass() }}">{{ $project->statusLabel() }}</span>
                        </div>
                    </div>
                @endif

                <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="text-xs font-medium text-slate-500">{{ $project->category }}</div>
                        <a href="{{ route('proyek.show', $project->slug) }}" class="block font-bold text-[#14181F] text-base hover:text-[#0F2D52] transition leading-snug">
                            {{ $project->title }}
                        </a>

                        <div class="text-xs text-slate-600 space-y-0.5">
                            <div>Lokasi: <span class="font-medium text-[#14181F]">{{ $project->location }}</span></div>
                            <div>Instansi: <span class="font-medium text-[#14181F]">{{ $project->responsible_agency }}</span></div>
                        </div>

                        @if ($project->hasBudgetAnomaly())
                            <div class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-900">
                                <strong>Peringatan Anomali:</strong> Serapan keuangan ({{ $project->financial_progress }}%) mendahului progres fisik ({{ $project->physical_progress }}%) sebesar <strong>+{{ $project->budgetVarianceGap() }}%</strong>.
                            </div>
                        @endif
                    </div>

                    <div class="space-y-3 pt-3 border-t border-[#E2DFD7]">
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="p-2.5 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7]">
                                <div class="text-slate-500">Pagu Anggaran</div>
                                <div class="font-mono font-bold text-[#14181F] mt-0.5">{{ \App\Models\PublicProject::formatCompactRupiah($project->budget_allocated) }}</div>
                            </div>
                            <div class="p-2.5 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7]">
                                <div class="text-slate-500">Realisasi Dana</div>
                                <div class="font-mono font-bold text-amber-800 mt-0.5">{{ \App\Models\PublicProject::formatCompactRupiah($project->budget_realized) }}</div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-slate-600">Fisik Lapangan</span>
                                    <span class="font-mono font-bold text-[#0F2D52]">{{ $project->physical_progress }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full bg-[#0F2D52]" style="width: {{ $project->physical_progress }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-slate-600">Serapan Keuangan</span>
                                    <span class="font-mono font-bold {{ $project->hasBudgetAnomaly() ? 'text-rose-700' : 'text-amber-800' }}">{{ $project->financial_progress }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div class="h-full {{ $project->hasBudgetAnomaly() ? 'bg-rose-600' : 'bg-amber-600' }}" style="width: {{ $project->financial_progress }}%"></div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between pt-2 text-xs gap-2">
                            @if ($project->latitude && $project->longitude)
                                <button type="button"
                                        onclick="window.focusProjectOnMap('{{ $project->project_code }}')"
                                        class="inline-flex min-h-11 items-center whitespace-nowrap px-3 py-1.5 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] hover:border-[#0F2D52] text-[#14181F] font-semibold transition cursor-pointer">
                                    Fokus di Peta
                                </button>
                            @else
                                <span class="text-slate-500">{{ $project->reports_count }} laporan</span>
                            @endif
                            <a href="{{ route('proyek.show', $project->slug) }}" class="font-bold text-[#0F2D52] hover:underline">
                                Detail Dossier ({{ $project->reports_count }})
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 lg:col-span-3 editorial-card p-10 text-center text-slate-600">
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
            ? `<div class="px-2 py-1 rounded bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold">Anomali Serapan +${p.variance_gap}%</div>`
            : '';

        marker.bindPopup(`
            <div class="space-y-2 min-w-[230px]">
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="font-mono text-[#0F2D52] font-bold">${p.code}</span>
                    <span class="text-slate-600 font-medium">${p.status_label}</span>
                </div>
                <div class="font-bold text-[#14181F] text-xs leading-snug">${p.title}</div>
                <div class="text-[11px] text-slate-600">${p.location}</div>
                ${anomalyTag}
                <div class="grid grid-cols-2 gap-2 text-[11px] pt-1 border-t border-[#E2DFD7]">
                    <div>Fisik: <strong class="text-[#0F2D52]">${p.physical}%</strong></div>
                    <div>Dana: <strong class="text-amber-800">${p.financial}%</strong></div>
                </div>
                <a href="${p.url}" class="inline-block text-xs font-bold text-[#0F2D52] underline">Buka Dossier Proyek</a>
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
