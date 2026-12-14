@extends('layouts.app')

@section('title', 'Menunggu Persetujuan | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-4 text-center">
        <div class="text-xs font-mono uppercase tracking-widest text-amber-800 font-bold">Tahap 2 dari 2</div>
        <h1 class="font-serif text-3xl font-bold text-[#14181F]">Menunggu Persetujuan Admin</h1>
        <p class="text-sm text-slate-600">
            Data instansi Anda sudah diterima. Akun petugas/auditor perlu diverifikasi admin sebelum dapat mengakses sistem.
        </p>
        <p class="text-xs text-slate-500">Anda akan bisa masuk setelah admin menyetujui pendaftaran.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-sm font-semibold text-[#14181F] hover:border-[#0F2D52] cursor-pointer">
                Keluar
            </button>
        </form>
    </div>
</div>
@endsection
