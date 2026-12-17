@extends('layouts.app')

@section('title', 'Ledger Audit Trail SHA-256 | LOKAPANTAU')

@section('content')
<div x-data="{ selectedPayload: null, selectedTitle: '' }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-6 border-b border-[#E2DFD7]">
        <div>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-[#14181F]">Eksplorer Rantai Audit SHA-256</h1>
            <p class="text-sm text-slate-600 mt-1.5 max-w-2xl">
                Setiap transaksi progres anggaran, perubahan status tiket, dan konfirmasi warga diikat secara berantai (<code class="font-mono text-xs text-[#0F2D52]">prev_hash ke current_hash</code>) untuk membuktikan keutuhan data dari manipulasi.
            </p>
        </div>

        <div class="flex flex-wrap gap-2.5">
            <form method="POST" action="{{ route('audit.verify') }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-xs hover:bg-[#163D6E] transition cursor-pointer">
                    Jalankan Verifikasi Integritas
                </button>
            </form>
            <a href="{{ route('audit.export-csv') }}" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-[#14181F] font-semibold text-xs hover:border-[#0F2D52] transition">
                Ekspor Ledger (.CSV)
            </a>
            <a href="{{ route('audit.print') }}" target="_blank" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-4 py-2.5 rounded-lg bg-[#EFECE4] border border-[#D6D3C9] text-[#0F2D52] font-semibold text-xs hover:border-[#0F2D52] transition">
                Cetak Laporan Resmi
            </a>
            <form method="POST" action="{{ route('audit.anchor') }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-[#0F2D52] font-semibold text-xs hover:border-[#0F2D52] transition cursor-pointer">
                    Simpan Jangkar Eksternal
                </button>
            </form>
        </div>
    </div>

    <!-- Verification Status Certificate Banner -->
    <div class="editorial-card p-6 border-2 {{ $verification['is_valid'] ? 'border-emerald-300 bg-emerald-50/60' : 'border-rose-300 bg-rose-50/70' }}">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
            <div class="md:col-span-2 space-y-1">
                <div class="text-sm font-extrabold {{ $verification['is_valid'] ? 'text-emerald-900' : 'text-rose-900' }}">
                    {{ $verification['is_valid'] ? 'Integritas rantai terverifikasi utuh (100%)' : 'Peringatan: terdeteksi manipulasi data pada ledger' }}
                </div>
                <p class="text-xs text-slate-700">
                    Diperiksa otomatis pada <span class="font-mono font-semibold text-[#14181F]">{{ $verification['checked_at'] }}</span>.
                    Setiap blok dihitung ulang menggunakan <span class="font-mono text-[#0F2D52]">SHA-256(seq | timestamp | role | aktor | action | entity | prev_hash | ringkasan | payload)</span>.
                    @if (! empty($verification['anchor']))
                        <br>Jangkar eksternal: blok #{{ $verification['anchor']['sequence_number'] }} ({{ \Illuminate\Support\Str::limit($verification['anchor']['hash'], 16) }}…).
                    @endif
                </p>
            </div>
            <div class="min-w-0 overflow-hidden p-3 rounded-lg bg-white border border-[#E2DFD7]">
                <div class="text-[11px] text-slate-500">Blok Terverifikasi</div>
                <div class="font-mono text-lg font-bold text-[#14181F]">{{ $verification['verified_blocks'] }} / {{ $verification['total_blocks'] }}</div>
            </div>
            <div class="min-w-0 overflow-hidden p-3 rounded-lg bg-white border border-[#E2DFD7]">
                <div class="text-[11px] text-slate-500">Head Hash Terkini</div>
                <div class="text-xs font-mono font-semibold text-[#0F2D52] break-all mt-1">{{ $verification['last_hash'] }}</div>
            </div>
        </div>

        @if (!empty($verification['anomalies']))
            <div class="mt-4 pt-4 border-t border-rose-300 space-y-2">
                @foreach ($verification['anomalies'] as $anom)
                    <div class="p-3 rounded-lg bg-white border border-rose-300 text-xs text-rose-900">
                        <strong>Blok #{{ $anom['sequence_number'] }} ({{ $anom['entity_code'] }}):</strong>
                        {{ implode(' ', $anom['reasons']) }}
                        <div class="font-mono text-[11px] mt-1">Tersimpan: {{ $anom['stored_hash'] }} | Seharusnya: {{ $anom['expected_hash'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('audit.index') }}" class="editorial-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode proyek/tiket, aktor, atau hash..."
               class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] placeholder-slate-400 focus:outline-none focus:border-[#0F2D52]">

        <select name="action_type" class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
            <option value="">Semua Jenis Aksi</option>
            @foreach ($actionTypes as $type)
                <option value="{{ $type }}" @selected(request('action_type') === $type)>{{ $type }}</option>
            @endforeach
        </select>

        <select name="entity_type" class="px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
            <option value="">Semua Entitas</option>
            <option value="PublicProject" @selected(request('entity_type') === 'PublicProject')>PublicProject (Proyek)</option>
            <option value="CitizenReport" @selected(request('entity_type') === 'CitizenReport')>CitizenReport (Laporan)</option>
            <option value="SystemLedger" @selected(request('entity_type') === 'SystemLedger')>SystemLedger (Genesis)</option>
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Cari Blok
            </button>
            @if (request()->hasAny(['search', 'action_type', 'entity_type']))
                <a href="{{ route('audit.index') }}" class="inline-flex min-h-11 items-center px-3 py-2.5 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-slate-700 text-sm font-medium hover:text-[#14181F] transition">Reset</a>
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
            <div class="editorial-card p-5 {{ $isBroken ? 'border-rose-400 bg-rose-50/40' : '' }}">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-2 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded bg-[#F6F5F0] border border-[#D6D3C9] font-mono font-bold text-[#0F2D52]">
                                BLOK #{{ $log->sequence_number }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded border font-medium {{ $log->actionBadgeClass() }}">{{ $log->actionLabel() }}</span>
                            <span class="font-mono font-semibold text-[#14181F]">{{ $log->entity_code }}</span>
                            <span class="text-slate-500">| {{ $log->recorded_at->format('d M Y, H:i:s') }} WIB</span>
                        </div>

                        <p class="text-sm font-medium text-[#14181F]">{{ $log->summary }}</p>

                        <div class="text-xs text-slate-600">
                            Aktor: <strong class="text-[#14181F]">{{ $log->actor_name }}</strong>
                            <span class="uppercase font-mono text-[11px] text-[#0F2D52]">({{ $log->actor_role }})</span>
                        </div>
                    </div>

                    <div class="lg:w-[420px] shrink-0 p-3.5 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7] font-mono text-[11px] space-y-1.5">
                        <div class="flex min-w-0 items-center justify-between gap-2 text-slate-500">
                            <span class="shrink-0">PREV HASH:</span>
                            <span class="min-w-0 truncate text-slate-700">{{ $log->shortPrevHash() }}</span>
                        </div>
                        <div class="flex min-w-0 items-center justify-between gap-2 text-emerald-800 font-semibold">
                            <span class="shrink-0">CURR HASH:</span>
                            <span class="min-w-0 truncate">{{ $log->shortHash() }}</span>
                        </div>
                        <div class="pt-1 flex justify-end">
                            <button type="button"
                                @click="selectedTitle = 'Payload Blok #{{ $log->sequence_number }} ({{ $log->entity_code }})'; selectedPayload = {{ \Illuminate\Support\Js::from(json_encode($log->payload_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) }}"
                                class="inline-flex min-h-11 items-center text-[11px] text-[#0F2D52] font-semibold hover:underline cursor-pointer">
                                Inspeksi Payload JSON
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($logs->hasPages())
        <div class="pt-2">
            {{ $logs->links() }}
        </div>
    @endif

    <!-- JSON Payload Inspector Modal -->
    <div x-show="selectedPayload !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div @click.outside="selectedPayload = null" class="bg-white rounded-xl max-w-xl w-full p-6 space-y-4 border border-[#D6D3C9] shadow-2xl">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-bold text-[#14181F] text-base" x-text="selectedTitle"></h3>
                <button @click="selectedPayload = null" class="text-slate-500 hover:text-[#14181F] text-xl leading-none cursor-pointer">&times;</button>
            </div>
            <pre class="p-4 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7] text-xs font-mono text-[#14181F] overflow-x-auto max-h-80" x-text="selectedPayload"></pre>
        </div>
    </div>
</div>
@endsection
