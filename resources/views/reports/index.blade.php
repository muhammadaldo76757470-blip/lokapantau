@extends('layouts.app')

@section('title', 'Pelacak Laporan Warga & SLA — LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Akuntabilitas Pelayanan Publik</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">Pelacak Aduan Warga Berbasis SLA & Verifikasi 2 Arah</h1>
            <p class="text-sm text-slate-400 mt-1 max-w-2xl">
                Setiap aduan memiliki tenggat SLA terbuka. Petugas wajib menyertakan bukti penyelesaian sebelum warga mengonfirmasi penutupan tiket.
            </p>
        </div>
        <a href="{{ route('laporan.create') }}"
           class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 font-bold text-sm hover:from-cyan-400 hover:to-teal-400 shadow-lg shadow-cyan-500/20 transition">
            + Buat Laporan Baru
        </a>
    </div>

    <!-- SLA Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <a href="{{ route('laporan.index') }}" class="glass-panel rounded-2xl p-4 hover:border-cyan-500/40 transition">
            <div class="text-xs text-slate-400">Total Laporan</div>
            <div class="text-xl font-extrabold text-white mt-1">{{ $summary['total'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['sla' => 'on_track']) }}" class="glass-panel rounded-2xl p-4 hover:border-emerald-500/40 transition">
            <div class="text-xs text-slate-400">SLA On-Track</div>
            <div class="text-xl font-extrabold text-emerald-300 mt-1">{{ $summary['on_track'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['sla' => 'warning']) }}" class="glass-panel rounded-2xl p-4 hover:border-amber-500/40 transition">
            <div class="text-xs text-slate-400">Mendekati Tenggat</div>
            <div class="text-xl font-extrabold text-amber-300 mt-1">{{ $summary['warning'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['sla' => 'overdue']) }}" class="glass-panel rounded-2xl p-4 hover:border-rose-500/40 transition">
            <div class="text-xs text-slate-400">Melewati SLA</div>
            <div class="text-xl font-extrabold text-rose-300 mt-1">{{ $summary['overdue'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['status' => 'menunggu_konfirmasi_warga']) }}" class="col-span-2 lg:col-span-1 glass-panel rounded-2xl p-4 hover:border-amber-500/40 transition">
            <div class="text-xs text-slate-400">Butuh Sign-Off Warga</div>
            <div class="text-xl font-extrabold text-amber-300 mt-1">{{ $summary['awaiting_signoff'] }} Tiket</div>
        </a>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('laporan.index') }}" class="glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode tiket (LP-2026-...), judul, lokasi..."
               class="lg:col-span-2 px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-cyan-400">

        <select name="status" class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400">
            <option value="">Semua Status</option>
            <option value="menunggu_verifikasi" @selected(request('status') === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
            <option value="diproses" @selected(request('status') === 'diproses')>Sedang Ditangani</option>
            <option value="menunggu_konfirmasi_warga" @selected(request('status') === 'menunggu_konfirmasi_warga')>Menunggu Konfirmasi Warga</option>
            <option value="revisi" @selected(request('status') === 'revisi')>Diminta Revisi</option>
            <option value="selesai" @selected(request('status') === 'selesai')>Selesai & Terkonfirmasi</option>
        </select>

        <select name="sla" class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400">
            <option value="">Semua Status SLA</option>
            <option value="on_track" @selected(request('sla') === 'on_track')>On-Track</option>
            <option value="warning" @selected(request('sla') === 'warning')>Mendekati Tenggat (&le;18j)</option>
            <option value="overdue" @selected(request('sla') === 'overdue')>Melewati SLA (Overdue)</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold text-sm hover:bg-cyan-400 transition cursor-pointer">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status', 'priority', 'sla']))
                <a href="{{ route('laporan.index') }}" class="px-3 py-2.5 rounded-xl bg-slate-800 text-slate-300 text-sm hover:text-white transition">Reset</a>
            @endif
        </div>
    </form>

    <!-- Reports List -->
    <div class="space-y-4">
        @forelse ($reports as $report)
            <div class="glass-panel glass-panel-hover rounded-2xl p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2 flex-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-mono font-bold text-cyan-300">{{ $report->ticket_code }}</span>
                        <span class="px-2.5 py-0.5 rounded-full border {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                        <span class="px-2.5 py-0.5 rounded-full border {{ $report->priorityBadgeClass() }}">{{ $report->priorityLabel() }}</span>
                        <span class="px-2.5 py-0.5 rounded-full border font-mono {{ $report->slaBadgeClass() }}">{{ $report->slaSummaryText() }}</span>
                    </div>

                    <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block text-lg font-bold text-white hover:text-cyan-300 transition">
                        {{ $report->title }}
                    </a>

                    <p class="text-sm text-slate-300 line-clamp-2">{{ $report->description }}</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400 pt-1">
                        <span>Lokasi: <strong class="text-slate-200">{{ $report->location }}</strong></span>
                        <span>Pelapor: <strong class="text-slate-200">{{ $report->reporterDisplayName() }}</strong></span>
                        @if ($report->project)
                            <span>Proyek: <a href="{{ route('proyek.show', $report->project->slug) }}" class="text-cyan-300 hover:underline">{{ $report->project->project_code }}</a></span>
                        @endif
                    </div>
                </div>

                <div class="flex lg:flex-col items-center lg:items-end justify-between gap-3 shrink-0 border-t lg:border-t-0 lg:border-l border-slate-800 pt-3 lg:pt-0 lg:pl-5">
                    <div class="text-xs text-slate-400 lg:text-right">
                        <div>Dukungan Warga</div>
                        <div class="text-lg font-extrabold text-white">{{ $report->upvotes_count }}</div>
                    </div>
                    <a href="{{ route('laporan.show', $report->ticket_code) }}"
                       class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-cyan-500 hover:text-slate-950 text-cyan-300 text-xs font-bold transition">
                        Buka Tiket &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="glass-panel rounded-2xl p-10 text-center text-slate-400">
                Belum ada laporan yang sesuai kriteria pencarian.
            </div>
        @endforelse
    </div>
</div>
@endsection
