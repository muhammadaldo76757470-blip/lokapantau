@extends('layouts.app')

@section('title', 'Pelacak Laporan Warga & SLA | LOKAPANTAU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-6 border-b border-[#E2DFD7]">
        <div>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-[#14181F]">Pelacak Aduan Warga Berbasis SLA &amp; Verifikasi 2 Arah</h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-2xl">
                Setiap aduan memiliki tenggat SLA terbuka. Petugas wajib menyertakan bukti penyelesaian sebelum warga mengonfirmasi penutupan tiket.
            </p>
        </div>
        <a href="{{ route('laporan.create') }}"
           class="inline-flex min-h-11 shrink-0 items-center gap-2 whitespace-nowrap px-5 py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition">
            + Buat Laporan Baru
        </a>
    </div>

    <!-- SLA Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <a href="{{ route('laporan.index') }}" class="editorial-card editorial-card-hover p-4">
            <div class="text-xs text-slate-500">Total Laporan</div>
            <div class="font-mono text-xl font-bold text-[#14181F] mt-1">{{ $summary['total'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['sla' => 'on_track']) }}" class="editorial-card editorial-card-hover p-4">
            <div class="text-xs text-slate-500">SLA On-Track</div>
            <div class="font-mono text-xl font-bold text-emerald-800 mt-1">{{ $summary['on_track'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['sla' => 'warning']) }}" class="editorial-card editorial-card-hover p-4">
            <div class="text-xs text-slate-500">Mendekati Tenggat</div>
            <div class="font-mono text-xl font-bold text-amber-800 mt-1">{{ $summary['warning'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['sla' => 'overdue']) }}" class="editorial-card editorial-card-hover p-4">
            <div class="text-xs text-slate-500">Melewati SLA</div>
            <div class="font-mono text-xl font-bold text-rose-800 mt-1">{{ $summary['overdue'] }} Tiket</div>
        </a>
        <a href="{{ route('laporan.index', ['status' => 'menunggu_konfirmasi_warga']) }}" class="col-span-2 lg:col-span-1 editorial-card editorial-card-hover p-4">
            <div class="text-xs text-slate-500">Butuh Sign-Off Warga</div>
            <div class="font-mono text-xl font-bold text-amber-800 mt-1">{{ $summary['awaiting_signoff'] }} Tiket</div>
        </a>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('laporan.index') }}" class="editorial-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode tiket (LP-2026-...), judul, lokasi..."
               class="lg:col-span-2 px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] placeholder-slate-400 focus:outline-none focus:border-[#0F2D52]">

        <select name="status" class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
            <option value="">Semua Status</option>
            <option value="menunggu_verifikasi" @selected(request('status') === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
            <option value="diproses" @selected(request('status') === 'diproses')>Sedang Ditangani</option>
            <option value="menunggu_konfirmasi_warga" @selected(request('status') === 'menunggu_konfirmasi_warga')>Menunggu Konfirmasi Warga</option>
            <option value="revisi" @selected(request('status') === 'revisi')>Diminta Revisi</option>
            <option value="selesai" @selected(request('status') === 'selesai')>Selesai &amp; Terkonfirmasi</option>
        </select>

        <select name="sla" class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
            <option value="">Semua Status SLA</option>
            <option value="on_track" @selected(request('sla') === 'on_track')>On-Track</option>
            <option value="warning" @selected(request('sla') === 'warning')>Mendekati Tenggat (&le;18j)</option>
            <option value="overdue" @selected(request('sla') === 'overdue')>Melewati SLA (Overdue)</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 min-h-11 px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Filter
            </button>
            @if (request()->hasAny(['search', 'status', 'priority', 'sla']))
                <a href="{{ route('laporan.index') }}" class="inline-flex min-h-11 items-center px-3 py-2.5 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-slate-700 text-sm font-medium hover:text-[#14181F] transition">Reset</a>
            @endif
        </div>
    </form>

    <!-- Reports List -->
    <div class="space-y-4">
        @forelse ($reports as $report)
            <div class="editorial-card editorial-card-hover p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2 flex-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-mono font-bold text-[#0F2D52]">{{ $report->ticket_code }}</span>
                        <span class="px-2.5 py-0.5 rounded border font-medium {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                        <span class="px-2.5 py-0.5 rounded border font-medium {{ $report->priorityBadgeClass() }}">{{ $report->priorityLabel() }}</span>
                        <span class="px-2.5 py-0.5 rounded border font-mono font-medium {{ $report->slaBadgeClass() }}">{{ $report->slaSummaryText() }}</span>
                    </div>

                    <a href="{{ route('laporan.show', $report->ticket_code) }}" class="block break-words text-pretty text-base sm:text-lg font-bold leading-snug text-[#14181F] hover:text-[#0F2D52] transition">
                        {{ $report->title }}
                    </a>

                    <p class="text-sm text-slate-600 line-clamp-2">{{ $report->description }}</p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 pt-1">
                        <span>Lokasi: <strong class="text-[#14181F]">{{ $report->location }}</strong></span>
                        <span>Pelapor: <strong class="text-[#14181F]">{{ $report->reporterDisplayName() }}</strong></span>
                        @if ($report->project)
                            <span>Proyek: <a href="{{ route('proyek.show', $report->project->slug) }}" class="font-mono font-semibold text-[#0F2D52] hover:underline">{{ $report->project->project_code }}</a></span>
                        @endif
                    </div>
                </div>

                <div class="flex lg:flex-col items-center lg:items-end justify-between gap-3 shrink-0 border-t lg:border-t-0 lg:border-l border-[#E2DFD7] pt-3 lg:pt-0 lg:pl-5">
                    <div class="text-xs text-slate-500 lg:text-right">
                        <div>Dukungan Warga</div>
                        <div class="font-mono text-lg font-bold text-[#14181F]">{{ $report->upvotes_count }}</div>
                    </div>
                    <a href="{{ route('laporan.show', $report->ticket_code) }}"
                       class="inline-flex min-h-10 items-center whitespace-nowrap px-4 py-2 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] hover:border-[#0F2D52] text-[#0F2D52] text-xs font-bold transition">
                        Buka Tiket
                    </a>
                </div>
            </div>
        @empty
            <div class="editorial-card p-10 text-center text-slate-600">
                Belum ada laporan yang sesuai kriteria pencarian.
            </div>
        @endforelse
    </div>
</div>
@endsection
