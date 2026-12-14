@extends('layouts.app')

@section('title', 'Pendaftaran Ditolak | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-4">
        <div class="text-xs font-mono uppercase tracking-widest text-rose-800 font-bold">Status Akun</div>
        <h1 class="font-serif text-3xl font-bold text-[#14181F]">Pendaftaran Ditolak</h1>
        <p class="text-sm text-slate-600">Admin menolak pendaftaran ini dengan alasan:</p>
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-sm text-rose-900">
            {{ $rejectionReason ?: 'Tidak ada alasan yang dicantumkan.' }}
        </div>
        <p class="text-xs text-slate-500">Hubungi admin instansi bila Anda merasa ini keliru.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-sm font-semibold text-[#14181F] hover:border-[#0F2D52] cursor-pointer">
                Keluar
            </button>
        </form>
    </div>
</div>
@endsection
