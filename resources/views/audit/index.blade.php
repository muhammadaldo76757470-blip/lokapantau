@extends('layouts.app')

@section('title', 'Ledger Audit Trail SHA-256 — LOKAPANTAU')

@section('content')
<div x-data="{ selectedPayload: null, selectedTitle: '' }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-emerald-400">Tamper-Evident Cryptographic Ledger</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">Eksplorer Rantai Audit SHA-256</h1>
            <p class="text-sm text-slate-400 mt-1 max-w-2xl">
                Setiap transaksi progres anggaran, perubahan status tiket, dan konfirmasi warga diikat secara berantai (<code class="text-cyan-300">prev_hash &rarr; current_hash</code>) untuk membuktikan keutuhan data dari manipulasi.
            </p>
        </div>

        <div class="flex flex-wrap gap-2.5">
            <form method="POST" action="{{ route('audit.verify') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-400 text-slate-950 font-bold text-xs hover:opacity-95 transition shadow-lg shadow-emerald-500/20 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
                    </svg>
                    Jalankan Verifikasi Integritas
                </button>
            </form>
            <a href="{{ route('audit.export-csv') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl glass-panel text-slate-200 font-semibold text-xs hover:border-cyan-400 transition">
                Ekspor Ledger (.CSV)
            </a>
            <a href="{{ route('audit.print') }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-cyan-300 font-semibold text-xs hover:border-cyan-400 transition">
                Cetak Laporan Audit Resmi
            </a>
        </div>
    </div>

    <!-- Verification Status Banner -->
    <div class="glass-panel rounded-2xl p-6 border {{ $verification['is_valid'] ? 'border-emerald-500/35 bg-emerald-500/5' : 'border-rose-500/45 bg-rose-500/10' }}">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
            <div class="md:col-span-2 space-y-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full {{ $verification['is_valid'] ? 'bg-emerald-400 animate-pulse' : 'bg-rose-400 animate-ping' }}"></span>
                    <span class="text-sm font-extrabold {{ $verification['is_valid'] ? 'text-emerald-300' : 'text-rose-300' }}">
                        {{ $verification['is_valid'] ? 'INTEGRITAS RANTAI TERVERIFIKASI UTUH (100%)' : 'PERINGATAN: TERDETEKSI MANIPULASI DATA PADA LEDGER!' }}
                    </span>
                </div>
                <p class="text-xs text-slate-300">
                    Diperiksa otomatis pada <span class="font-mono text-white">{{ $verification['checked_at'] }}</span>.
                    Setiap blok dihitung ulang menggunakan <span class="font-mono text-cyan-300">SHA-256(seq | timestamp | role | action | entity | prev_hash | payload)</span>.
                </p>
            </div>
            <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                <div class="text-[11px] text-slate-400">Blok Terverifikasi</div>
                <div class="text-lg font-extrabold text-white">{{ $verification['verified_blocks'] }} / {{ $verification['total_blocks'] }}</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                <div class="text-[11px] text-slate-400">Head Hash Terkini</div>
                <div class="text-xs font-mono text-emerald-300 truncate mt-1">{{ $verification['last_hash'] }}</div>
            </div>
        </div>

        @if (!empty($verification['anomalies']))
            <div class="mt-4 pt-4 border-t border-rose-500/30 space-y-2">
                @foreach ($verification['anomalies'] as $anom)
                    <div class="p-3 rounded-xl bg-rose-950/50 border border-rose-500/40 text-xs text-rose-200">
                        <strong>Blok #{{ $anom['sequence_number'] }} ({{ $anom['entity_code'] }}):</strong>
                        {{ implode(' ', $anom['reasons']) }}
                        <div class="font-mono text-[11px] mt-1">Tersimpan: {{ $anom['stored_hash'] }} | Seharusnya: {{ $anom['expected_hash'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('audit.index') }}" class="glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode proyek/tiket, aktor, atau hash..."
               class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-cyan-400">

        <select name="action_type" class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400">
            <option value="">Semua Jenis Aksi</option>
            @foreach ($actionTypes as $type)
                <option value="{{ $type }}" @selected(request('action_type') === $type)>{{ $type }}</option>
            @endforeach
        </select>

        <select name="entity_type" class="px-3.5 py-2.5 rounded-xl bg-slate-950/80 border border-slate-700 text-sm text-slate-200 focus:outline-none focus:border-cyan-400">
            <option value="">Semua Entitas</option>
            <option value="PublicProject" @selected(request('entity_type') === 'PublicProject')>PublicProject (Proyek)</option>
            <option value="CitizenReport" @selected(request('entity_type') === 'CitizenReport')>CitizenReport (Laporan)</option>
            <option value="SystemLedger" @selected(request('entity_type') === 'SystemLedger')>SystemLedger (Genesis)</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold text-sm hover:bg-cyan-400 transition cursor-pointer">
                Cari Blok
            </button>
            @if (request()->hasAny(['search', 'action_type', 'entity_type']))
                <a href="{{ route('audit.index') }}" class="px-3 py-2.5 rounded-xl bg-slate-800 text-slate-300 text-sm hover:text-white transition">Reset</a>
            @endif
        </div>
    </form>

    <!-- Hash Chain Blocks Timeline -->
    <div class="space-y-3">
        @foreach ($logs as $log)
            @php
                $anomalySeqs = collect($verification['anomalies'])->pluck('sequence_number')->all();
                $isBroken = in_array($log->sequence_number, $anomalySeqs, true);
            @endphp
            <div class="glass-panel rounded-2xl p-5 border {{ $isBroken ? 'border-rose-500/60 bg-rose-500/10' : 'border-slate-800/90' }}">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-2 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-700 font-mono font-bold text-emerald-300">
                                BLOK #{{ $log->sequence_number }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full border {{ $log->actionBadgeClass() }}">{{ $log->actionLabel() }}</span>
                            <span class="font-mono text-cyan-300">{{ $log->entity_code }}</span>
                            <span class="text-slate-400">• {{ $log->recorded_at->format('d M Y, H:i:s') }} WIB</span>
                        </div>

                        <p class="text-sm font-medium text-white">{{ $log->summary }}</p>

                        <div class="text-xs text-slate-400">
                            Aktor: <strong class="text-slate-200">{{ $log->actor_name }}</strong>
                            <span class="uppercase font-mono text-[11px] text-cyan-300">({{ $log->actor_role }})</span>
                        </div>
                    </div>

                    <div class="lg:w-[420px] shrink-0 p-3 rounded-xl bg-slate-950/90 border border-slate-800 font-mono text-[11px] space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-slate-400">
                            <span>PREV HASH:</span>
                            <span class="text-slate-300 truncate">{{ $log->shortPrevHash() }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 text-emerald-300">
                            <span>CURR HASH:</span>
                            <span class="truncate">{{ $log->shortHash() }}</span>
                        </div>
                        <div class="pt-1 flex justify-end">
                            <button type="button"
                                @click="selectedTitle = 'Payload Blok #{{ $log->sequence_number }} ({{ $log->entity_code }})'; selectedPayload = {{ \Illuminate\Support\Js::from(json_encode($log->payload_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}"
                                class="text-[11px] text-cyan-300 hover:text-cyan-200 underline cursor-pointer">
                                Inspeksi Payload JSON
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- JSON Payload Inspector Modal -->
    <div x-show="selectedPayload !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div @click.outside="selectedPayload = null" class="glass-panel rounded-2xl max-w-xl w-full p-6 space-y-4 border border-cyan-500/40">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-bold text-white text-base" x-text="selectedTitle"></h3>
                <button @click="selectedPayload = null" class="text-slate-400 hover:text-white text-xl leading-none cursor-pointer">&times;</button>
            </div>
            <pre class="p-4 rounded-xl bg-slate-950 border border-slate-800 text-xs font-mono text-emerald-300 overflow-x-auto max-h-80" x-text="selectedPayload"></pre>
        </div>
    </div>
</div>
@endsection
