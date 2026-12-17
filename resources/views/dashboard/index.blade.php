@extends('layouts.app')

@section('title', 'Dashboard ' . $user->roleLabel() . ' | LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Role Header -->
    <div class="editorial-card p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F]">Halo, {{ $user->name }}</h1>
            <p class="text-sm text-slate-600">Pusat kendali {{ $user->roleLabel() }}.
                @if ($user->agency_name)
                    Instansi: <strong class="text-[#14181F]">{{ $user->agency_name }}</strong>
                @else
                    NIK Terverifikasi: <strong class="font-mono text-[#14181F]">{{ $user->maskedNik() }}</strong>
                @endif
                | Ledger Integritas:
                <strong class="{{ $chainVerification['is_valid'] ? 'text-emerald-800' : 'text-rose-800' }}">
                    {{ $chainVerification['verified_blocks'] }}/{{ $chainVerification['total_blocks'] }} Blok Valid
                </strong>
            </p>
        </div>

        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('laporan.create') }}" class="inline-flex min-h-10 items-center whitespace-nowrap px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-xs hover:bg-[#163D6E] transition">
                + Buat Laporan SLA
            </a>
            <a href="{{ route('proyek.index') }}" class="inline-flex min-h-10 items-center whitespace-nowrap px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-[#14181F] font-semibold text-xs hover:border-[#0F2D52] transition">
                Pantau Proyek Publik
            </a>
            @if ($user->canAccessAuditLedger())
                <a href="{{ route('audit.index') }}" class="inline-flex min-h-10 items-center whitespace-nowrap px-4 py-2.5 rounded-lg bg-[#EFECE4] border border-[#D6D3C9] text-[#0F2D52] font-semibold text-xs hover:border-[#0F2D52] transition">
                    Audit Trail SHA-256
                </a>
            @endif
        </div>
    </div>

    @if ($user->isAdmin())
        <div class="editorial-card p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-mono uppercase text-[#0F2D52] font-bold">Panel Administrator</span>
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Persetujuan Pendaftar Instansi</h2>
                </div>
                <a href="{{ route('admin.pendaftar.index') }}"
                   class="inline-flex min-h-10 items-center whitespace-nowrap px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E]">
                    Buka Panel Admin
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                    <div class="text-xs text-slate-500">Menunggu Persetujuan</div>
                    <div class="font-mono text-2xl font-bold text-amber-800 mt-1">{{ $pendingApprovals }}</div>
                </div>
                <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                    <div class="text-xs text-slate-500">Total Pendaftar Petugas/Auditor</div>
                    <div class="font-mono text-2xl font-bold text-[#14181F] mt-1">
                        {{ \App\Models\User::whereIn('role', ['petugas', 'auditor'])->count() }}
                    </div>
                </div>
                <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                    <div class="text-xs text-slate-500">Akun Aktif</div>
                    <div class="font-mono text-2xl font-bold text-emerald-800 mt-1">
                        {{ \App\Models\User::where('status', 'active')->count() }}
                    </div>
                </div>
            </div>
        </div>
    @elseif ($user->isWarga())
        <!-- WARGA VIEW -->
        @if ($awaitingMySignOff->isNotEmpty())
            <div class="editorial-card p-6 border-2 border-amber-300 bg-amber-50/60 space-y-4">
                <div>
                    <span class="text-xs font-mono uppercase text-amber-800 font-bold">Menunggu Tindakan Anda</span>
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Laporan Menunggu Konfirmasi Dua Arah ({{ $awaitingMySignOff->count() }})</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($awaitingMySignOff as $ticket)
                        <div class="p-4 rounded-xl bg-white border border-amber-300 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-[#0F2D52]">{{ $ticket->ticket_code }}</span>
                                <span class="text-amber-800 font-semibold">Menunggu Sign-Off Anda</span>
                            </div>
                            <div class="font-bold text-sm text-[#14181F]">{{ $ticket->title }}</div>
                            <p class="text-xs text-slate-600">{{ $ticket->resolution_note }}</p>
                            <div class="pt-1">
                                <a href="{{ route('laporan.show', $ticket->ticket_code) }}" class="inline-block px-4 py-2 rounded-lg bg-[#0F2D52] text-white font-semibold text-xs hover:bg-[#163D6E] transition">
                                    Verifikasi Hasil Sekarang
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="editorial-card p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-[#14181F]">Riwayat Laporan Saya ({{ $myReports->count() }})</h2>
            <div class="space-y-3">
                @forelse ($myReports as $report)
                    <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] hover:border-[#0F2D52] transition">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-bold text-[#0F2D52]">{{ $report->ticket_code }}</span>
                                <span class="px-2 py-0.5 rounded border font-medium {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded border font-mono font-medium {{ $report->slaBadgeClass() }}">{{ $report->slaSummaryText() }}</span>
                        </div>
                        <div class="font-semibold text-sm text-[#14181F]">{{ $report->title }}</div>
                        <div class="text-xs text-slate-500 mt-1">{{ $report->location }}</div>
                    </a>
                @empty
                    <p class="text-sm text-slate-600">Anda belum mengirim laporan. Klik "+ Buat Laporan SLA" untuk memulai.</p>
                @endforelse
            </div>
        </div>
    @elseif ($user->isPetugas())
        <!-- PETUGAS INSTANSI VIEW -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Antrean Tiket Aktif</div>
                <div class="font-mono text-2xl font-bold text-[#14181F] mt-1">{{ $priorityQueue->count() }} Tiket</div>
            </div>
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Melewati Tenggat SLA</div>
                <div class="font-mono text-2xl font-bold text-rose-800 mt-1">{{ $slaMetrics['overdue'] }} Tiket</div>
            </div>
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Mendekati SLA (&le;18j)</div>
                <div class="font-mono text-2xl font-bold text-amber-800 mt-1">{{ $slaMetrics['warning'] }} Tiket</div>
            </div>
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Diminta Revisi Warga</div>
                <div class="font-mono text-2xl font-bold text-[#0F2D52] mt-1">{{ $priorityQueue->where('status', 'revisi')->count() }} Tiket</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 editorial-card p-6 space-y-4">
                <h2 class="font-serif text-xl font-bold text-[#14181F]">Antrean Tindak Lanjut Prioritas SLA</h2>
                <div class="space-y-3">
                    @foreach ($priorityQueue as $ticket)
                        <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-[#0F2D52]">{{ $ticket->ticket_code }}</span>
                                    <span class="px-2 py-0.5 rounded border font-medium {{ $ticket->statusBadgeClass() }}">{{ $ticket->statusLabel() }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded border font-mono font-medium {{ $ticket->slaBadgeClass() }}">{{ $ticket->slaSummaryText() }}</span>
                            </div>
                            <div class="font-bold text-sm text-[#14181F]">{{ $ticket->title }}</div>
                            <div class="flex items-center justify-between text-xs text-slate-600">
                                <span>{{ $ticket->location }}</span>
                                <a href="{{ route('laporan.show', $ticket->ticket_code) }}" class="text-[#0F2D52] font-bold hover:underline">Tindak Lanjuti</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 editorial-card p-6 space-y-4">
                <h2 class="font-serif text-xl font-bold text-[#14181F]">Proyek Yang Perlu Update Progres</h2>
                <div class="space-y-3">
                    @foreach ($projects as $p)
                        <a href="{{ route('proyek.show', $p->slug) }}" class="block p-3.5 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] hover:border-[#0F2D52] transition">
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-mono font-bold text-[#0F2D52]">{{ $p->project_code }}</span>
                                <span class="px-2 py-0.5 rounded border font-medium {{ $p->riskBadgeClass() }}">{{ $p->riskLabel() }}</span>
                            </div>
                            <div class="font-semibold text-xs text-[#14181F]">{{ $p->title }}</div>
                            <div class="text-[11px] font-mono text-slate-600 mt-1">Fisik: {{ $p->physical_progress }}% | Keuangan: {{ $p->financial_progress }}%</div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <!-- AUDITOR INSPEKTORAT VIEW -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Red Flag Deviasi Anggaran</div>
                <div class="font-mono text-2xl font-bold text-rose-800 mt-1">{{ $anomalyProjects->count() }} Proyek</div>
            </div>
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Tiket SLA On-Track</div>
                <div class="font-mono text-2xl font-bold text-emerald-800 mt-1">{{ $slaMetrics['on_track'] }} Tiket</div>
            </div>
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Tiket Overdue</div>
                <div class="font-mono text-2xl font-bold text-rose-800 mt-1">{{ $slaMetrics['overdue'] }} Tiket</div>
            </div>
            <div class="editorial-card p-4">
                <div class="text-xs text-slate-500">Integritas Rantai SHA-256</div>
                <div class="font-mono text-2xl font-bold {{ $chainVerification['is_valid'] ? 'text-emerald-800' : 'text-rose-800' }} mt-1">
                    {{ $chainVerification['is_valid'] ? 'UTUH 100%' : 'RUSAK' }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 editorial-card p-6 space-y-4">
                <h2 class="font-serif text-xl font-bold text-[#14181F]">Daftar Proyek Berisiko Tinggi / Anomali Serapan</h2>
                <div class="space-y-3">
                    @foreach ($anomalyProjects as $ap)
                        <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-rose-900">{{ $ap->project_code }}</span>
                                <span class="px-2 py-0.5 rounded bg-rose-100 border border-rose-200 text-rose-900 font-mono font-bold">Gap +{{ $ap->budgetVarianceGap() }}%</span>
                            </div>
                            <div class="font-bold text-sm text-[#14181F]">{{ $ap->title }}</div>
                            <div class="text-xs text-slate-700">
                                Keuangan: <strong class="font-mono text-amber-800">{{ $ap->financial_progress }}%</strong> ({{ \App\Models\PublicProject::formatCompactRupiah($ap->budget_realized) }})
                                vs Fisik: <strong class="font-mono text-[#0F2D52]">{{ $ap->physical_progress }}%</strong>
                            </div>
                            <a href="{{ route('proyek.show', $ap->slug) }}" class="inline-block text-xs font-bold text-[#0F2D52] hover:underline">Buka Dossier Audit</a>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 editorial-card p-6 space-y-4">
                <h2 class="font-serif text-xl font-bold text-[#14181F]">Distribusi Kepatuhan SLA</h2>
                <div class="h-56">
                    <canvas id="auditorSlaChart"></canvas>
                </div>
                <div class="pt-2 flex flex-wrap justify-between gap-2 text-xs border-t border-[#E2DFD7]">
                    <a href="{{ route('audit.export-csv') }}" class="text-[#0F2D52] hover:underline font-semibold">Unduh CSV Audit</a>
                    <a href="{{ route('audit.print') }}" target="_blank" class="text-amber-800 hover:underline font-semibold">Cetak Laporan Resmi</a>
                    <a href="{{ route('audit.index') }}" class="text-emerald-800 hover:underline font-semibold">Verifikasi Ledger</a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@if ($user->isAuditor())
<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('auditorSlaChart');
    if (!canvas || typeof window.Chart === 'undefined') return;

    new window.Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: ['On-Track', 'Warning (≤18j)', 'Overdue'],
            datasets: [{
                data: [{{ $slaMetrics['on_track'] }}, {{ $slaMetrics['warning'] }}, {{ $slaMetrics['overdue'] }}],
                backgroundColor: ['#15803d', '#d97706', '#be123c'],
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { color: '#334155', font: { size: 11 } } }
            }
        }
    });
});
</script>
@endif
@endpush
