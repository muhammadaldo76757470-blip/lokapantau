@extends('layouts.app')

@section('title', 'Masuk | LOKAPANTAU')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Standard Login Form -->
        <div class="lg:col-span-6 editorial-card p-6 sm:p-8 space-y-6">
            <div>
                <h1 class="font-serif text-3xl font-bold text-[#14181F]">Masuk ke LOKAPANTAU</h1>
                <p class="text-sm text-slate-600 mt-1">
                    @if (config('app.demo_login'))
                        Gunakan akun terdaftar Anda atau pilih peran demo di samping untuk langsung mencoba seluruh alur.
                    @else
                        Gunakan akun terdaftar Anda untuk mengakses layanan LOKAPANTAU.
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Email atau Username</label>
                    <input type="text" name="login" value="{{ old('login') }}" required autofocus placeholder="nama@email.id atau username"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Kata Sandi</label>
                    <input type="password" name="password" required placeholder="Masukkan kata sandi"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-400 text-[#0F2D52]">
                    Ingat sesi saya di perangkat ini
                </label>
                <button type="submit" class="w-full py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                    Masuk ke Dashboard
                </button>
            </form>

            <p class="text-xs text-slate-600 text-center">
                Belum memiliki akun? <a href="{{ route('register') }}" class="text-[#0F2D52] font-bold hover:underline">Daftar di sini</a>
            </p>
        </div>

        <!-- 1-Click Judge Demo Role Cards -->
        @if (config('app.demo_login'))
        <div class="lg:col-span-6 space-y-4">
            <div class="editorial-card p-6 space-y-4 bg-[#FAF9F6]">
                <div>
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Login Instan 3 Peran Tata Kelola</h2>
                    <p class="text-xs text-slate-600 mt-1">Klik salah satu kartu untuk langsung masuk tanpa mengetik ulang sandi (<code class="font-mono text-[#0F2D52] font-semibold">password123</code>):</p>
                </div>

                <div class="space-y-3">
                    <form method="POST" action="{{ route('demo-login', 'warga') }}">
                        @csrf
                        <button type="submit" class="w-full text-left p-4 rounded-xl bg-white border border-[#E2DFD7] hover:border-[#0F2D52] transition cursor-pointer">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-[#14181F] text-sm">1. Warga Pelapor: Budi Santoso</span>
                                <span class="px-2 py-0.5 rounded bg-[#F6F5F0] border border-[#D6D3C9] text-[#0F2D52] text-[11px] font-mono">warga@lokapantau.id</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1">Kirim aduan ber-SLA, dukung laporan, &amp; uji konfirmasi 2 arah (Citizen Sign-Off) pada tiket LP-2026-0102.</p>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('demo-login', 'petugas') }}">
                        @csrf
                        <button type="submit" class="w-full text-left p-4 rounded-xl bg-white border border-[#E2DFD7] hover:border-[#0F2D52] transition cursor-pointer">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-[#14181F] text-sm">2. Petugas Dinas PU: Ir. Hendra Wijaya</span>
                                <span class="px-2 py-0.5 rounded bg-[#F6F5F0] border border-[#D6D3C9] text-[#0F2D52] text-[11px] font-mono">petugas@lokapantau.id</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1">Tindak lanjuti antrean tiket SLA, unggah bukti perbaikan, &amp; perbarui progres fisik proyek publik.</p>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('demo-login', 'auditor') }}">
                        @csrf
                        <button type="submit" class="w-full text-left p-4 rounded-xl bg-white border border-[#E2DFD7] hover:border-[#0F2D52] transition cursor-pointer">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-[#14181F] text-sm">3. Auditor Inspektorat: Dra. Ratna Kusuma</span>
                                <span class="px-2 py-0.5 rounded bg-[#F6F5F0] border border-[#D6D3C9] text-emerald-800 text-[11px] font-mono">auditor@lokapantau.id</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-1">Pantau red-flag selisih serapan anggaran vs fisik, statistik SLA, &amp; verifikasi integritas SHA-256.</p>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
