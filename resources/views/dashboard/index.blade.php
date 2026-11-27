@extends('layouts.app')

@section('title', 'Dashboard ' . $user->roleLabel() . ' — LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Role Header -->
    <div class="glass-panel rounded-2xl p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="inline-flex items-center gap-2 text-xs font-mono uppercase tracking-wider text-cyan-300">
                <span class="w-2 h-2 rounded-full" style="background-color: {{ $user->avatar_color ?? '#06b6d4' }}"></span>
                Command Center • {{ $user->roleLabel() }}
            </div>
            <h1 class="text-2xl font-extrabold text-white">Halo, {{ $user->name }}</h1>
            <p class="text-xs text-slate-400">
                @if ($user->agency_name)
                    Instansi: <strong class="text-slate-200">{{ $user->agency_name }}</strong>
                @else
                    NIK Terverifikasi: <strong class="font-mono text-slate-200">{{ $user->maskedNik() }}</strong>
                @endif
                • Ledger Integritas:
                <strong class="{{ $chainVerification['is_valid'] ? 'text-emerald-300' : 'text-rose-300' }}">
                    {{ $chainVerification['verified_blocks'] }}/{{ $chainVerification['total_blocks'] }} Blok Valid
                </strong>
            </p>
        </div>

        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('laporan.create') }}" class="px-4 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold text-xs hover:bg-cyan-400 transition">
                + Buat Laporan SLA
            </a>
            <a href="{{ route('proyek.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-800 text-slate-200 font-semibold text-xs hover:bg-slate-700 transition">
                Pantau Proyek Publik
            </a>
            <a href="{{ route('audit.index') }}" class="px-4 py-2.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-semibold text-xs hover:bg-emerald-500/25 transition">
                Audit Trail SHA-256
            </a>
        </div>
    </div>

    @if ($user->isWarga())
        <!-- WARGA VIEW -->
        @if ($awaitingMySignOff->isNotEmpty())
            <div class="glass-panel rounded-2xl p-6 border border-amber-400/45 bg-amber-500/5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-mono uppercase text-amber-300">Menunggu Tindakan Anda</span>
                        <h2 class="text-lg font-bold text-white">Laporan Menunggu Konfirmasi Dua Arah ({{ $awaitingMySignOff->count() }})</h2>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($awaitingMySignOff as $ticket)
                        <div class="p-4 rounded-xl bg-slate-950/75 border border-amber-500/30 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-cyan-300">{{ $ticket->ticket_code }}</span>
                                <span class="text-amber-300 font-semibold">Menunggu Sign-Off Anda</span>
                            </div>
                            <div class="font-bold text-sm text-white">{{ $ticket->title }}</div>
                            <p class="text-xs text-slate-300">{{ $ticket->resolution_note }}</p>
                            <div class="pt-1">
                                <a href="{{ route('laporan.show', $ticket->ticket_code) }}" class="inline-block px-4 py-2 rounded-lg bg-amber-400 text-slate-950 font-bold text-xs hover:bg-amber-300 transition">
                                    Verifikasi Hasil Sekarang &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="glass-panel rounded-2xl p-6 space-y-4">
            <h2 class="text-lg font-bold text-white">Riwayat Laporan Saya ({{ $myReports->count() }})</h2>
            <div class="space-y-3">
                @forelse ($myReports as $report)
                    <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block p-4 rounded-xl bg-slate-950/65 border border-slate-800 hover:border-cyan-500/40 transition">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-cyan-300">{{ $report->ticket_code }}</span>
                                <span class="px-2 py-0.5 rounded border {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded border font-mono {{ $report->slaBadgeClass() }}">{{ $report->slaSummaryText() }}</span>
                        </div>
                        <div class="font-semibold text-sm text-white">{{ $report->title }}</div>
                        <div class="text-xs text-slate-400 mt-1">{{ $report->location }}</div>
                    </a>
                @empty
                    <p class="text-sm text-slate-400">Anda belum mengirim laporan. Klik "+ Buat Laporan SLA" untuk memulai.</p>
                @endforelse
            </div>
        </div>
    @elseif ($user->isPetugas())
        <!-- PETUGAS INSTANSI VIEW -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Antrean Tiket Aktif</div>
                <div class="text-2xl font-extrabold text-white mt-1">{{ $priorityQueue->count() }} Tiket</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Melewati Tenggat SLA</div>
                <div class="text-2xl font-extrabold text-rose-300 mt-1">{{ $slaMetrics['overdue'] }} Tiket</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Mendekati SLA (&le;18j)</div>
                <div class="text-2xl font-extrabold text-amber-300 mt-1">{{ $slaMetrics['warning'] }} Tiket</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Diminta Revisi Warga</div>
                <div class="text-2xl font-extrabold text-cyan-300 mt-1">{{ $priorityQueue->where('status', 'revisi')->count() }} Tiket</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 glass-panel rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white">Antrean Tindak Lanjut Prioritas SLA</h2>
                <div class="space-y-3">
                    @foreach ($priorityQueue as $ticket)
                        <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-cyan-300">{{ $ticket->ticket_code }}</span>
                                    <span class="px-2 py-0.5 rounded border {{ $ticket->statusBadgeClass() }}">{{ $ticket->statusLabel() }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded border font-mono {{ $ticket->slaBadgeClass() }}">{{ $ticket->slaSummaryText() }}</span>
                            </div>
                            <div class="font-bold text-sm text-white">{{ $ticket->title }}</div>
                            <div class="flex items-center justify-between text-xs text-slate-400">
                                <span>{{ $ticket->location }}</span>
                                <a href="{{ route('laporan.show', $ticket->ticket_code) }}" class="text-cyan-300 font-semibold hover:underline">Tindak Lanjuti &rarr;</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 glass-panel rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white">Proyek Yang Perlu Update Progres</h2>
                <div class="space-y-3">
                    @foreach ($projects as $p)
                        <a href="{{ route('proyek.show', $p->slug) }}" class="block p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 hover:border-cyan-500/40 transition">
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-mono text-cyan-300">{{ $p->project_code }}</span>
                                <span class="px-2 py-0.5 rounded border {{ $p->riskBadgeClass() }}">{{ $p->riskLabel() }}</span>
                            </div>
                            <div class="font-semibold text-xs text-white">{{ $p->title }}</div>
                            <div class="text-[11px] text-slate-400 mt-1">Fisik: {{ $p->physical_progress }}% • Keuangan: {{ $p->financial_progress }}%</div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <!-- AUDITOR INSPEKTORAT VIEW -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Red Flag Deviasi Anggaran</div>
                <div class="text-2xl font-extrabold text-rose-300 mt-1">{{ $anomalyProjects->count() }} Proyek</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Tiket SLA On-Track</div>
                <div class="text-2xl font-extrabold text-emerald-300 mt-1">{{ $slaMetrics['on_track'] }} Tiket</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Tiket Overdue</div>
                <div class="text-2xl font-extrabold text-rose-300 mt-1">{{ $slaMetrics['overdue'] }} Tiket</div>
            </div>
            <div class="glass-panel rounded-2xl p-4">
                <div class="text-xs text-slate-400">Integritas Rantai SHA-256</div>
                <div class="text-2xl font-extrabold {{ $chainVerification['is_valid'] ? 'text-emerald-300' : 'text-rose-300' }} mt-1">
                    {{ $chainVerification['is_valid'] ? 'UTUH 100%' : 'RUSAK' }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 glass-panel rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white">Daftar Proyek Berisiko Tinggi / Anomali Serapan</h2>
                <div class="space-y-3">
                    @foreach ($anomalyProjects as $ap)
                        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-rose-300">{{ $ap->project_code }}</span>
                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-200 font-semibold">Gap +{{ $ap->budgetVarianceGap() }}%</span>
                            </div>
                            <div class="font-bold text-sm text-white">{{ $ap->title }}</div>
                            <div class="text-xs text-slate-300">
                                Keuangan: <strong class="text-amber-300">{{ $ap->financial_progress }}%</strong> ({{ \App\Models\PublicProject::formatCompactRupiah($ap->budget_realized) }})
                                vs Fisik: <strong class="text-cyan-300">{{ $ap->physical_progress }}%</strong>
                            </div>
                            <a href="{{ route('proyek.show', $ap->slug) }}" class="inline-block text-xs font-semibold text-cyan-300 hover:underline">Buka Dossier Audit &rarr;</a>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 glass-panel rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-bold text-white">Distribusi Kepatuhan SLA</h2>
                <div class="h-56">
                    <canvas id="auditorSlaChart"></canvas>
                </div>
                <div class="pt-2 flex flex-wrap justify-between gap-2 text-xs">
                    <a href="{{ route('audit.export-csv') }}" class="text-cyan-300 hover:underline font-semibold">Unduh CSV Audit &rarr;</a>
                    <a href="{{ route('audit.print') }}" target="_blank" class="text-amber-300 hover:underline font-semibold">Cetak Laporan Resmi &rarr;</a>
                    <a href="{{ route('audit.index') }}" class="text-emerald-300 hover:underline font-semibold">Verifikasi Ledger &rarr;</a>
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
                backgroundColor: ['rgba(16, 185, 129, 0.85)', 'rgba(245, 158, 11, 0.85)', 'rgba(244, 63, 94, 0.85)'],
                borderColor: '#040b16',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { color: '#cbd5e1', font: { size: 11 } } }
            }
        }
    });
});
</script>
@endif
@endpush
