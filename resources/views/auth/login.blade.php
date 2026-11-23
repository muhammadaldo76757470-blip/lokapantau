@extends('layouts.app')

@section('title', 'Masuk — LOKAPANTAU')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Standard Login Form -->
        <div class="lg:col-span-6 glass-panel rounded-2xl p-6 sm:p-8 space-y-6">
            <div>
                <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Akses Terverifikasi</span>
                <h1 class="text-2xl font-extrabold text-white mt-1">Masuk ke LOKAPANTAU</h1>
                <p class="text-sm text-slate-400 mt-1">Gunakan akun terdaftar Anda atau pilih peran demo di samping untuk langsung mencoba seluruh alur.</p>
            </div>

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-200 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.id"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-200 mb-1.5">Kata Sandi</label>
                    <input type="password" name="password" required placeholder="••••••••"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="remember" class="rounded border-slate-600 bg-slate-900 text-cyan-500">
                    Ingat sesi saya di perangkat ini
                </label>
                <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 font-bold text-sm hover:from-cyan-400 hover:to-teal-400 transition cursor-pointer">
                    Masuk ke Dashboard
                </button>
            </form>

            <p class="text-xs text-slate-400 text-center">
                Belum memiliki akun warga? <a href="{{ route('register') }}" class="text-cyan-300 font-semibold hover:underline">Daftar Akun Warga</a>
            </p>
        </div>

        <!-- 1-Click Judge Demo Role Cards -->
        <div class="lg:col-span-6 space-y-4">
            <div class="glass-panel rounded-2xl p-6 space-y-4 border border-cyan-500/25">
                <div>
                    <span class="text-xs font-mono uppercase tracking-wider text-emerald-300">Akses Cepat Juri & Pengujian</span>
                    <h2 class="text-lg font-bold text-white mt-0.5">Login Instan 3 Peran Tata Kelola</h2>
                    <p class="text-xs text-slate-400 mt-1">Klik salah satu kartu untuk langsung masuk tanpa mengetik ulang sandi (<code class="text-cyan-300">password123</code>):</p>
                </div>

                <div class="space-y-3">
                    <form method="POST" action="{{ route('demo-login', 'warga') }}">
                        @csrf
                        <button type="submit" class="w-full text-left p-4 rounded-xl bg-slate-950/80 border border-cyan-500/25 hover:border-cyan-400 transition cursor-pointer">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-white text-sm">1. Warga Pelapor — Budi Santoso</span>
                                <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-[11px] font-mono">warga@lokapantau.id</span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">Kirim aduan ber-SLA, dukung laporan, & uji konfirmasi 2 arah (Citizen Sign-Off) pada tiket LP-2026-0102.</p>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('demo-login', 'petugas') }}">
                        @csrf
                        <button type="submit" class="w-full text-left p-4 rounded-xl bg-slate-950/80 border border-sky-500/25 hover:border-sky-400 transition cursor-pointer">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-white text-sm">2. Petugas Dinas PU — Ir. Hendra Wijaya</span>
                                <span class="px-2 py-0.5 rounded bg-sky-500/20 text-sky-300 text-[11px] font-mono">petugas@lokapantau.id</span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">Tindak lanjuti antrean tiket SLA, unggah bukti perbaikan, & perbarui progres fisik proyek publik.</p>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('demo-login', 'auditor') }}">
                        @csrf
                        <button type="submit" class="w-full text-left p-4 rounded-xl bg-slate-950/80 border border-emerald-500/25 hover:border-emerald-400 transition cursor-pointer">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-white text-sm">3. Auditor Inspektorat — Dra. Ratna Kusuma</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[11px] font-mono">auditor@lokapantau.id</span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">Pantau red-flag selisih serapan anggaran vs fisik, statistik SLA, & verifikasi integritas SHA-256.</p>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
