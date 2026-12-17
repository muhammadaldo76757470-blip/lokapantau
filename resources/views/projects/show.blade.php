@extends('layouts.app')

@section('title', $project->title . ' | LOKAPANTAU')
@section('description', \Illuminate\Support\Str::limit(strip_tags($project->description), 155))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
        <div class="flex items-center gap-2">
            <a href="{{ route('proyek.index') }}" class="hover:text-[#0F2D52] font-medium">Proyek &amp; Anggaran</a>
            <span>/</span>
            <span class="font-mono font-bold text-[#0F2D52]">{{ $project->project_code }}</span>
        </div>
        <a href="{{ route('laporan.create', ['proyek' => $project->id]) }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#0F2D52] text-white font-semibold hover:bg-[#163D6E] transition">
            + Laporkan Kendala Proyek Ini
        </a>
    </div>

    <!-- Header Dossier with Field Photo Banner -->
    <div class="editorial-card overflow-hidden">
        @if ($project->thumbnailUrl())
            <div class="relative h-56 sm:h-64 w-full bg-slate-200 border-b border-[#E2DFD7]">
                <img src="{{ $project->thumbnailUrl() }}" alt="{{ $project->title }}" width="1376" height="768" decoding="async" class="w-full h-full object-cover">
                <div class="absolute bottom-4 left-6 right-6 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded bg-white/95 border border-[#D6D3C9] font-mono font-bold text-[#14181F]">{{ $project->project_code }}</span>
                        <span class="px-2.5 py-1 rounded border font-semibold bg-white/95 {{ $project->statusBadgeClass() }}">{{ $project->statusLabel() }}</span>
                        <span class="px-2.5 py-1 rounded border font-semibold bg-white/95 {{ $project->riskBadgeClass() }}">{{ $project->riskLabel() }}</span>
                        <span class="px-2.5 py-1 rounded bg-white/95 border border-[#D6D3C9] font-medium text-[#14181F]">{{ $project->category }}</span>
                    </div>
                </div>
            </div>
        @endif

        <div class="p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-6">
                <div class="space-y-2 max-w-3xl">
                    <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F]">{{ $project->title }}</h1>
                    <p class="text-sm text-slate-600 leading-relaxed">{{ $project->description }}</p>
                </div>

                <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] min-w-[250px] space-y-2 text-xs">
                    <div class="text-slate-500">Instansi Penanggung Jawab</div>
                    <div class="font-bold text-[#14181F]">{{ $project->responsible_agency }}</div>
                    <div class="text-slate-500 pt-1">Pelaksana / Kontraktor</div>
                    <div class="font-semibold text-[#0F2D52]">{{ $project->contractor_name }}</div>
                    <div class="text-slate-500 pt-1">Periode Kontrak</div>
                    <div class="font-mono font-medium text-[#14181F]">{{ $project->start_date->format('d M Y') }} s.d. {{ $project->target_end_date->format('d M Y') }}</div>
                </div>
            </div>

            @if ($project->hasBudgetAnomaly())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 flex items-start gap-3 text-sm text-rose-900">
                    <span class="px-2 py-0.5 rounded bg-rose-700 text-white text-[11px] font-mono font-bold shrink-0 mt-0.5">ANOMALI</span>
                    <div>
                        <div class="font-bold text-rose-900">Deteksi Anomali Deviasi Anggaran (+{{ $project->budgetVarianceGap() }}%)</div>
                        <p class="text-xs text-rose-800 mt-0.5">
                            Realisasi pencairan anggaran mencapai <strong>{{ $project->financial_progress }}%</strong>, sedangkan progres fisik terverifikasi di lapangan baru <strong>{{ $project->physical_progress }}%</strong>. Direkomendasikan audit lapangan Inspektorat.
                        </p>
                    </div>
                </div>
            @endif

            <!-- Budget & Progress Strip -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                    <div class="text-xs text-slate-500">Pagu Anggaran (TA {{ $project->fiscal_year }})</div>
                    <div class="font-mono text-xl font-bold text-[#14181F] mt-1">{{ \App\Models\PublicProject::formatRupiah($project->budget_allocated) }}</div>
                    <div class="text-xs text-slate-600 mt-1">Lokasi: {{ $project->location }}</div>
                </div>
                <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-500">Realisasi Keuangan</span>
                        <span class="font-mono font-bold {{ $project->hasBudgetAnomaly() ? 'text-rose-700' : 'text-amber-800' }}">{{ $project->financial_progress }}%</span>
                    </div>
                    <div class="font-mono text-xl font-bold text-amber-800">{{ \App\Models\PublicProject::formatRupiah($project->budget_realized) }}</div>
                    <div class="w-full h-2 rounded-full bg-slate-200 mt-2.5 overflow-hidden">
                        <div class="h-full {{ $project->hasBudgetAnomaly() ? 'bg-rose-600' : 'bg-amber-600' }}" style="width: {{ $project->financial_progress }}%"></div>
                    </div>
                </div>
                <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="text-slate-500">Progres Fisik Terverifikasi</span>
                        <span class="font-mono font-bold text-[#0F2D52]">{{ $project->physical_progress }}%</span>
                    </div>
                    <div class="font-mono text-xl font-bold text-[#0F2D52]">{{ $project->physical_progress }}% Selesai</div>
                    <div class="w-full h-2 rounded-full bg-slate-200 mt-2.5 overflow-hidden">
                        <div class="h-full bg-[#0F2D52]" style="width: {{ $project->physical_progress }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Milestones & Linked Citizen Reports -->
        <div class="lg:col-span-7 space-y-6">
            <div class="editorial-card p-6">
                <h2 class="font-serif text-xl font-bold text-[#14181F] mb-4">Tahapan Milestone &amp; Serapan Termin</h2>
                <div class="space-y-3">
                    @foreach ($project->milestones as $milestone)
                        <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-bold text-sm text-[#14181F]">
                                    Tahap {{ $milestone->stage_number }}: {{ $milestone->title }}
                                </div>
                                <span class="px-2.5 py-0.5 rounded text-xs font-semibold border {{ $milestone->statusBadgeClass() }}">
                                    {{ $milestone->statusLabel() }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600">{{ $milestone->evidence_note ?? 'Belum ada catatan lapangan.' }}</p>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 pt-1">
                                <span>Target Kumulatif: <strong class="font-mono text-[#14181F]">{{ $milestone->target_percentage }}%</strong> | Aktual: <strong class="font-mono text-[#0F2D52]">{{ $milestone->actual_percentage }}%</strong></span>
                                <span>Dana Termin: <strong class="font-mono text-amber-800">{{ \App\Models\PublicProject::formatRupiah($milestone->budget_used) }}</strong></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="editorial-card p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Laporan Warga Terkait Proyek ({{ $project->reports->count() }})</h2>
                    <a href="{{ route('laporan.create', ['proyek' => $project->id]) }}" class="text-xs font-bold text-[#0F2D52] hover:underline">+ Tambah Aduan</a>
                </div>
                @forelse ($project->reports as $report)
                    <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] hover:border-[#0F2D52] transition mb-3 last:mb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                            <span class="font-mono font-bold text-[#0F2D52]">{{ $report->ticket_code }}</span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded border font-medium {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                                <span class="px-2 py-0.5 rounded border font-mono font-medium {{ $report->slaBadgeClass() }}">{{ $report->slaSummaryText() }}</span>
                            </div>
                        </div>
                        <div class="font-semibold text-sm text-[#14181F]">{{ $report->title }}</div>
                        <div class="text-xs text-slate-500 mt-1">Pelapor: {{ $report->reporterDisplayName() }} | {{ $report->upvotes_count }} dukungan</div>
                    </a>
                @empty
                    <p class="text-sm text-slate-600">Belum ada laporan warga pada proyek ini.</p>
                @endforelse
            </div>
        </div>

        <!-- Right: Location Map, Officer Update Form & SHA-256 Audit History -->
        <div class="lg:col-span-5 space-y-6">
            @if ($project->latitude && $project->longitude)
                <div class="editorial-card p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-mono uppercase text-slate-500">Lokasi Geografis Proyek</div>
                            <h2 class="text-base font-bold text-[#14181F]">{{ $project->location }}</h2>
                        </div>
                        <span class="text-[11px] font-mono text-slate-600">
                            {{ number_format($project->latitude, 4) }}, {{ number_format($project->longitude, 4) }}
                        </span>
                    </div>
                    <div id="singleProjectMap" class="w-full h-64 rounded-xl overflow-hidden border border-[#D6D3C9]"></div>
                </div>
            @endif

            @if (auth()->check() && auth()->user()->isPetugas())
                <div class="editorial-card p-6 border-2 border-[#0F2D52]/25">
                    <div class="text-xs font-mono uppercase tracking-wider text-[#0F2D52] font-bold">Panel Kendali {{ auth()->user()->roleLabel() }}</div>
                    <h2 class="font-serif text-xl font-bold text-[#14181F] mt-1 mb-4">Perbarui Progres &amp; Realisasi</h2>

                    <form method="POST" action="{{ route('proyek.update-progres', $project->id) }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Progres Fisik (%)</label>
                                <input type="number" name="physical_progress" min="0" max="100" value="{{ old('physical_progress', $project->physical_progress) }}" required
                                       class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Proyek</label>
                                <select name="status" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
                                    @foreach (['perencanaan' => 'Perencanaan', 'berjalan' => 'Sedang Berjalan', 'evaluasi' => 'Evaluasi Teknis', 'bermasalah' => 'Perlu Atensi', 'selesai' => 'Selesai 100%'] as $k => $v)
                                        <option value="{{ $k }}" @selected($project->status === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Realisasi Anggaran (IDR, Maks {{ number_format($project->budget_allocated, 0, ',', '.') }})</label>
                            <input type="number" name="budget_realized" min="0" max="{{ $project->budget_allocated }}" value="{{ old('budget_realized', $project->budget_realized) }}" required
                                   class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] font-mono focus:outline-none focus:border-[#0F2D52]">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Update Milestone (Opsional)</label>
                                <select name="milestone_id" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs text-[#14181F]">
                                    <option value="">-- Tidak ubah --</option>
                                    @foreach ($project->milestones as $m)
                                        <option value="{{ $m->id }}">Tahap {{ $m->stage_number }}: {{ mb_strimwidth($m->title, 0, 22, '…') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Milestone</label>
                                <select name="milestone_status" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs text-[#14181F]">
                                    <option value="berjalan">Dalam Pengerjaan</option>
                                    <option value="terverifikasi">Terverifikasi</option>
                                    <option value="tertunda">Tertunda</option>
                                    <option value="terjadwal">Terjadwal</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Audit SHA-256 (Wajib)</label>
                            <textarea name="audit_note" rows="2" required placeholder="Contoh: Verifikasi progres fisik tahap 3 setelah inspeksi lapangan..."
                                      class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">{{ old('audit_note') }}</textarea>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                            Simpan &amp; Kunci ke Rantai Audit
                        </button>
                    </form>
                </div>
            @endif

            @if (auth()->check() && auth()->user()->isAuditor())
                <div class="editorial-card p-6 border-2 border-[#0F2D52]/25 space-y-3">
                    <div class="text-xs font-mono uppercase tracking-wider text-[#0F2D52] font-bold">Panel Verifikasi {{ auth()->user()->roleLabel() }}</div>
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Pengesahan Progres Proyek</h2>

                    @if ($project->isVerified())
                        <div class="p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                            Terverifikasi oleh <strong>{{ $project->verifier?->name ?? 'Auditor' }}</strong>
                            pada {{ $project->verified_at?->format('d M Y H:i') }} WIB.
                        </div>
                    @else
                        <p class="text-xs text-slate-600">Progres dan realisasi proyek ini belum diverifikasi auditor. Setiap pembaruan oleh petugas akan mereset pengesahan sebelumnya.</p>
                    @endif

                    <form method="POST" action="{{ route('proyek.verify', $project->id) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikasi Auditor (Wajib)</label>
                            <textarea name="verification_note" rows="3" required placeholder="Contoh: Hasil inspeksi lapangan dan rekonsiliasi serapan sesuai dengan progres fisik."
                                      class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">{{ old('verification_note') }}</textarea>
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-700 text-white font-semibold text-sm hover:bg-emerald-800 transition cursor-pointer">
                            Sahkan Progres &amp; Kunci ke Rantai Audit
                        </button>
                    </form>
                </div>
            @endif

            <div class="editorial-card p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Jejak Audit Proyek (SHA-256)</h2>
                    @if (auth()->check() && auth()->user()->canAccessAuditLedger())
                        <a href="{{ route('audit.index', ['search' => $project->project_code]) }}" class="text-xs font-semibold text-[#0F2D52] hover:underline">Lihat Penuh</a>
                    @endif
                </div>
                <div class="space-y-3">
                    @foreach ($auditLogs as $log)
                        <div class="p-3.5 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7] space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-[#0F2D52]">BLOK #{{ $log->sequence_number }}</span>
                                <span class="text-slate-500">{{ $log->recorded_at->format('d M Y H:i') }} WIB</span>
                            </div>
                            <div class="text-xs font-bold text-[#14181F]">{{ $log->actionLabel() }}</div>
                            <p class="text-xs text-slate-600">{{ $log->summary }}</p>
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
        color: hasAnomaly ? '#be123c' : '#0f2d52',
        fillColor: hasAnomaly ? '#be123c' : '#0f2d52',
        fillOpacity: 0.12,
        weight: 1.5
    }).addTo(map);

    window.L.marker([lat, lng], {
        icon: window.createLokaMarkerIcon(variant)
    }).addTo(map).bindPopup(`
        <div class="text-xs space-y-1">
            <div class="font-mono text-[#0F2D52] font-bold">{{ $project->project_code }}</div>
            <div class="font-bold text-[#14181F]">{{ addslashes($project->title) }}</div>
            <div class="text-slate-600">Zona pengawasan radius 350 m</div>
        </div>
    `).openPopup();
});
</script>
@endif
@endpush
