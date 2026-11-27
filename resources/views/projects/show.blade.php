@extends('layouts.app')

@section('title', $project->title . ' — LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
        <div class="flex items-center gap-2">
            <a href="{{ route('proyek.index') }}" class="hover:text-cyan-300 transition">Proyek & Anggaran</a>
            <span>/</span>
            <span class="font-mono text-cyan-300">{{ $project->project_code }}</span>
        </div>
        <a href="{{ route('laporan.create', ['proyek' => $project->id]) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-cyan-500 text-slate-950 font-bold hover:bg-cyan-400 transition">
            + Laporkan Kendala Proyek Ini
        </a>
    </div>

    <!-- Header Dossier with Field Photo Banner -->
    <div class="glass-panel rounded-2xl overflow-hidden">
        @if ($project->thumbnailUrl())
            <div class="relative h-56 sm:h-64 w-full bg-slate-950">
                <img src="{{ $project->thumbnailUrl() }}" alt="{{ $project->title }}" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-[#091528] via-[#091528]/55 to-transparent"></div>
                <div class="absolute bottom-4 left-6 right-6 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-md bg-slate-950/90 border border-cyan-500/35 font-mono text-cyan-300">{{ $project->project_code }}</span>
                        <span class="px-2.5 py-1 rounded-md bg-slate-950/90 border {{ $project->statusBadgeClass() }}">{{ $project->statusLabel() }}</span>
                        <span class="px-2.5 py-1 rounded-md bg-slate-950/90 border {{ $project->riskBadgeClass() }}">{{ $project->riskLabel() }}</span>
                        <span class="px-2.5 py-1 rounded-md bg-slate-950/90 border border-slate-700 text-slate-200">{{ $project->category }}</span>
                    </div>
                    <span class="text-[11px] font-mono px-2.5 py-1 rounded-md bg-slate-950/85 border border-slate-700 text-slate-300">
                        Dokumentasi Lapangan Terverifikasi
                    </span>
                </div>
            </div>
        @endif

        <div class="p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-2 max-w-3xl">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white">{{ $project->title }}</h1>
                    <p class="text-sm text-slate-300 leading-relaxed">{{ $project->description }}</p>
                </div>

                <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 min-w-[240px] space-y-2 text-xs">
                    <div class="text-slate-400">Instansi Penanggung Jawab</div>
                    <div class="font-semibold text-white">{{ $project->responsible_agency }}</div>
                    <div class="text-slate-400 pt-1">Pelaksana / Kontraktor</div>
                    <div class="font-semibold text-cyan-300">{{ $project->contractor_name }}</div>
                    <div class="text-slate-400 pt-1">Periode Kontrak</div>
                    <div class="font-mono text-slate-200">{{ $project->start_date->format('d M Y') }} – {{ $project->target_end_date->format('d M Y') }}</div>
                </div>
            </div>

            @if ($project->hasBudgetAnomaly())
                <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/35 flex items-start gap-3 text-sm text-rose-200">
                    <svg class="w-5 h-5 text-rose-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>
                    </svg>
                    <div>
                        <div class="font-bold text-rose-300">Deteksi Anomali Deviasi Anggaran (+{{ $project->budgetVarianceGap() }}%)</div>
                        <p class="text-xs text-rose-200/90 mt-0.5">
                            Realisasi pencairan anggaran mencapai <strong>{{ $project->financial_progress }}%</strong>, sedangkan progres fisik terverifikasi di lapangan baru <strong>{{ $project->physical_progress }}%</strong>. Direkomendasikan audit lapangan Inspektorat.
                        </p>
                    </div>
                </div>
            @endif

            <!-- Budget & Progress Strip -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                    <div class="text-xs text-slate-400">Pagu Anggaran (TA {{ $project->fiscal_year }})</div>
                    <div class="text-xl font-extrabold text-white mt-1">{{ \App\Models\PublicProject::formatRupiah($project->budget_allocated) }}</div>
                    <div class="text-xs text-slate-400 mt-1">Lokasi: {{ $project->location }}</div>
                </div>
                <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-400">Realisasi Keuangan</span>
                        <span class="font-bold text-amber-300">{{ $project->financial_progress }}%</span>
                    </div>
                    <div class="text-xl font-extrabold text-amber-300">{{ \App\Models\PublicProject::formatRupiah($project->budget_realized) }}</div>
                    <div class="w-full h-2 rounded-full bg-slate-800 mt-2.5 overflow-hidden">
                        <div class="h-full {{ $project->hasBudgetAnomaly() ? 'bg-rose-500' : 'bg-amber-400' }}" style="width: {{ $project->financial_progress }}%"></div>
                    </div>
                </div>
                <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-400">Progres Fisik Terverifikasi</span>
                        <span class="font-bold text-cyan-300">{{ $project->physical_progress }}%</span>
                    </div>
                    <div class="text-xl font-extrabold text-cyan-300">{{ $project->physical_progress }}% Selesai</div>
                    <div class="w-full h-2 rounded-full bg-slate-800 mt-2.5 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-cyan-500 to-emerald-400" style="width: {{ $project->physical_progress }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Milestones & Linked Citizen Reports -->
        <div class="lg:col-span-7 space-y-6">
            <div class="glass-panel rounded-2xl p-6">
                <h2 class="text-lg font-bold text-white mb-4">Tahapan Milestone & Serapan Termin</h2>
                <div class="space-y-4">
                    @foreach ($project->milestones as $milestone)
                        <div class="p-4 rounded-xl bg-slate-950/65 border border-slate-800 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-semibold text-sm text-white">
                                    Tahap {{ $milestone->stage_number }}: {{ $milestone->title }}
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-xs border {{ $milestone->statusBadgeClass() }}">
                                    {{ $milestone->statusLabel() }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-300">{{ $milestone->evidence_note ?? 'Belum ada catatan lapangan.' }}</p>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400 pt-1">
                                <span>Target Kumulatif: <strong class="text-slate-200">{{ $milestone->target_percentage }}%</strong> • Aktual: <strong class="text-cyan-300">{{ $milestone->actual_percentage }}%</strong></span>
                                <span>Dana Termin: <strong class="text-amber-300">{{ \App\Models\PublicProject::formatRupiah($milestone->budget_used) }}</strong></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="glass-panel rounded-2xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-lg font-bold text-white">Laporan Warga Terkait Proyek ({{ $project->reports->count() }})</h2>
                    <a href="{{ route('laporan.create', ['proyek' => $project->id]) }}" class="text-xs font-semibold text-cyan-300 hover:text-cyan-200">+ Tambah Aduan</a>
                </div>
                @forelse ($project->reports as $report)
                    <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block p-4 rounded-xl bg-slate-950/65 border border-slate-800 hover:border-cyan-500/40 transition mb-3 last:mb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                            <span class="font-mono text-cyan-300">{{ $report->ticket_code }}</span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded border {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                                <span class="px-2 py-0.5 rounded border font-mono {{ $report->slaBadgeClass() }}">{{ $report->slaSummaryText() }}</span>
                            </div>
                        </div>
                        <div class="font-semibold text-sm text-white">{{ $report->title }}</div>
                        <div class="text-xs text-slate-400 mt-1">Pelapor: {{ $report->reporterDisplayName() }} • {{ $report->upvotes_count }} dukungan</div>
                    </a>
                @empty
                    <p class="text-sm text-slate-400">Belum ada laporan warga pada proyek ini.</p>
                @endforelse
            </div>
        </div>

        <!-- Right: Location Map, Officer Update Form & SHA-256 Audit History -->
        <div class="lg:col-span-5 space-y-6">
            @if ($project->latitude && $project->longitude)
                <div class="glass-panel rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-mono uppercase text-cyan-300">Lokasi Geografis Proyek</div>
                            <h2 class="text-base font-bold text-white">{{ $project->location }}</h2>
                        </div>
                        <span class="text-[11px] font-mono text-slate-400">
                            {{ number_format($project->latitude, 4) }}, {{ number_format($project->longitude, 4) }}
                        </span>
                    </div>
                    <div id="singleProjectMap" class="w-full h-64 rounded-xl overflow-hidden border border-cyan-500/25 loka-dark-map"></div>
                </div>
            @endif

            @if (auth()->check() && auth()->user()->canManageGovernance())
                <div class="glass-panel rounded-2xl p-6 border border-cyan-500/30">
                    <div class="text-xs font-mono uppercase tracking-wider text-cyan-300">Panel Kendali {{ auth()->user()->roleLabel() }}</div>
                    <h2 class="text-lg font-bold text-white mt-1 mb-4">Perbarui Progres & Realisasi</h2>

                    <form method="POST" action="{{ route('proyek.update-progres', $project->id) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Progres Fisik (%)</label>
                                <input type="number" name="physical_progress" min="0" max="100" value="{{ old('physical_progress', $project->physical_progress) }}" required
                                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Status Proyek</label>
                                <select name="status" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white">
                                    @foreach (['perencanaan' => 'Perencanaan', 'berjalan' => 'Sedang Berjalan', 'evaluasi' => 'Evaluasi Teknis', 'bermasalah' => 'Perlu Atensi', 'selesai' => 'Selesai 100%'] as $k => $v)
                                        <option value="{{ $k }}" @selected($project->status === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Realisasi Anggaran (IDR, Maks {{ number_format($project->budget_allocated, 0, ',', '.') }})</label>
                            <input type="number" name="budget_realized" min="0" max="{{ $project->budget_allocated }}" value="{{ old('budget_realized', $project->budget_realized) }}" required
                                   class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white font-mono">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Update Milestone (Opsional)</label>
                                <select name="milestone_id" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                                    <option value="">-- Tidak ubah --</option>
                                    @foreach ($project->milestones as $m)
                                        <option value="{{ $m->id }}">Tahap {{ $m->stage_number }}: {{ mb_strimwidth($m->title, 0, 22, '…') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Status Milestone</label>
                                <select name="milestone_status" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-xs text-white">
                                    <option value="berjalan">Dalam Pengerjaan</option>
                                    <option value="terverifikasi">Terverifikasi</option>
                                    <option value="tertunda">Tertunda</option>
                                    <option value="terjadwal">Terjadwal</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Audit SHA-256 (Wajib)</label>
                            <textarea name="audit_note" rows="2" required placeholder="Contoh: Verifikasi progres fisik tahap 3 setelah inspeksi lapangan..."
                                      class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white">{{ old('audit_note') }}</textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 font-bold text-sm hover:from-cyan-400 hover:to-teal-400 transition cursor-pointer">
                            Simpan & Kunci ke Rantai Audit
                        </button>
                    </form>
                </div>
            @endif

            <div class="glass-panel rounded-2xl p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-lg font-bold text-white">Jejak Audit Proyek (SHA-256)</h2>
                    <a href="{{ route('audit.index', ['search' => $project->project_code]) }}" class="text-xs text-emerald-300 hover:underline">Lihat Penuh</a>
                </div>
                <div class="space-y-3">
                    @foreach ($auditLogs as $log)
                        <div class="p-3.5 rounded-xl bg-slate-950/75 border border-slate-800 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-emerald-300">BLOK #{{ $log->sequence_number }}</span>
                                <span class="text-slate-400">{{ $log->recorded_at->format('d M Y H:i') }} WIB</span>
                            </div>
                            <div class="text-xs font-semibold text-white">{{ $log->actionLabel() }}</div>
                            <p class="text-xs text-slate-300">{{ $log->summary }}</p>
                            <div class="text-[11px] font-mono text-slate-500 truncate">Hash: {{ $log->current_hash }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if ($project->latitude && $project->longitude)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('singleProjectMap');
    if (!mapEl || typeof window.L === 'undefined') return;

    const lat = {{ $project->latitude }};
    const lng = {{ $project->longitude }};
    const hasAnomaly = {{ $project->hasBudgetAnomaly() ? 'true' : 'false' }};
    const variant = hasAnomaly ? 'anomaly' : ('{{ $project->status }}' === 'selesai' ? 'completed' : 'active');

    const map = window.L.map(mapEl).setView([lat, lng], 14);
    window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    window.L.circle([lat, lng], {
        radius: 350,
        color: hasAnomaly ? '#f43f5e' : '#06b6d4',
        fillColor: hasAnomaly ? '#f43f5e' : '#06b6d4',
        fillOpacity: 0.14,
        weight: 1.5
    }).addTo(map);

    window.L.marker([lat, lng], {
        icon: window.createLokaMarkerIcon(variant)
    }).addTo(map).bindPopup(`
        <div class="text-xs space-y-1">
            <div class="font-mono text-cyan-300 font-semibold">{{ $project->project_code }}</div>
            <div class="font-bold text-white">{{ addslashes($project->title) }}</div>
            <div class="text-slate-300">Zona pengawasan radius 350 m</div>
        </div>
    `).openPopup();
});
</script>
@endif
@endpush
