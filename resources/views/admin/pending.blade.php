@extends('layouts.app')

@section('title', 'Panel Admin | LOKAPANTAU')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="editorial-card p-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-[#0F2D52] font-semibold">Administrator</span>
            <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-1">Persetujuan Pendaftar Instansi</h1>
            <p class="text-sm text-slate-600 mt-1">Tinjau data petugas/auditor sebelum memberi akses sistem.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-sm font-semibold text-[#14181F] hover:border-[#0F2D52]">
            Kembali ke Dashboard
        </a>
    </div>

    @foreach ([
        ['title' => 'Menunggu Persetujuan', 'users' => $pendingUsers, 'can_reject' => true, 'tone' => 'text-amber-800'],
        ['title' => 'Ditolak (dapat disetujui ulang)', 'users' => $rejectedUsers, 'can_reject' => false, 'tone' => 'text-rose-800'],
    ] as $section)
        <div class="editorial-card overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E2DFD7] font-bold {{ $section['tone'] }}">
                {{ $section['title'] }} ({{ $section['users']->count() }})
            </div>

            @forelse ($section['users'] as $candidate)
                <div class="p-6 border-b border-[#E2DFD7] last:border-b-0 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="font-bold text-[#14181F]">{{ $candidate->username }}</div>
                            <div class="text-sm text-slate-600">{{ $candidate->email }}</div>
                            <div class="text-xs mt-1 flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-[#F6F5F0] border border-[#D6D3C9] font-semibold text-[#0F2D52]">
                                    {{ $candidate->roleLabel() }}
                                </span>
                                @if ($candidate->status === 'rejected')
                                    <span class="px-2 py-0.5 rounded bg-rose-50 border border-rose-300 text-rose-800 font-semibold">
                                        Ditolak
                                    </span>
                                @endif
                                <span class="text-slate-500">Daftar {{ $candidate->created_at->format('d M Y H:i') }}</span>
                            </div>
                        </div>
                        @if ($candidate->latitude && $candidate->longitude)
                            <a href="https://www.openstreetmap.org/?mlat={{ $candidate->latitude }}&mlon={{ $candidate->longitude }}#map=16/{{ $candidate->latitude }}/{{ $candidate->longitude }}"
                               target="_blank" rel="noopener"
                               class="text-xs font-mono text-[#0F2D52] underline">
                                {{ $candidate->latitude }}, {{ $candidate->longitude }}
                            </a>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                        <div><div class="text-xs text-slate-500">Instansi</div><div class="font-semibold">{{ $candidate->agency_name }}</div></div>
                        <div><div class="text-xs text-slate-500">NIP</div><div class="font-mono">{{ $candidate->nip }}</div></div>
                        <div><div class="text-xs text-slate-500">Unit Kerja</div><div class="font-semibold">{{ $candidate->unit_kerja }}</div></div>
                    </div>

                    @if ($candidate->rejection_reason)
                        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-900">
                            <strong>Alasan penolakan:</strong> {{ $candidate->rejection_reason }}
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('admin.pendaftar.approve', $candidate) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 cursor-pointer">
                                {{ $candidate->status === 'rejected' ? 'Setujui Ulang' : 'Setujui Akun' }}
                            </button>
                        </form>
                        @if ($section['can_reject'])
                            <form method="POST" action="{{ route('admin.pendaftar.reject', $candidate) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input type="text" name="rejection_reason" required placeholder="Alasan penolakan"
                                       class="px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm min-w-[220px]">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 cursor-pointer">
                                    Tolak
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-600">
                    Tidak ada data pada bagian ini.
                </div>
            @endforelse
        </div>
    @endforeach
</div>
@endsection
