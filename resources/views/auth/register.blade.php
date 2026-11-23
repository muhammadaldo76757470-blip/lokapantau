@extends('layouts.app')

@section('title', 'Daftar Akun Warga — LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="glass-panel rounded-2xl p-6 sm:p-8 space-y-6">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-cyan-400">Partisipasi Publik</span>
            <h1 class="text-2xl font-extrabold text-white mt-1">Daftar Akun Warga</h1>
            <p class="text-sm text-slate-400 mt-1">Bergabung untuk mengirim laporan infrastruktur ber-SLA dan memverifikasi hasil penyelesaian.</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-200 mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-200 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-200 mb-1">NIK (Opsional)</label>
                    <input type="text" name="nik" value="{{ old('nik') }}" placeholder="16 digit NIK"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-200 mb-1">No. WhatsApp (Opsional)</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="08..."
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-slate-200 mb-1">Kata Sandi</label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-200 mb-1">Ulangi Kata Sandi</label>
                    <input type="password" name="password_confirmation" required
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                </div>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 font-bold text-sm hover:from-cyan-400 hover:to-teal-400 transition cursor-pointer">
                Buat Akun Warga
            </button>
        </form>

        <p class="text-xs text-slate-400 text-center">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-cyan-300 font-semibold hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
