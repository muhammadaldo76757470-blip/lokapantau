@extends('layouts.app')

@section('title', 'Verifikasi Email | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-5">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-[#0F2D52] font-semibold">Tahap 1 dari 2</span>
            <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-1">Verifikasi Email Anda</h1>
            <p class="text-sm text-slate-600 mt-1">
                Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>.
                Klik tautan tersebut agar akun tercatat resmi.
            </p>
        </div>

        @if ($demoVerificationUrl)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-sm text-amber-900 space-y-2">
                <div class="font-bold">Mode Demo (mailer: log)</div>
                <p class="text-xs">Email tidak benar-benar dikirim. Gunakan tautan ini untuk verifikasi:</p>
                <a href="{{ $demoVerificationUrl }}" class="block break-all font-mono text-xs text-[#0F2D52] underline">
                    {{ $demoVerificationUrl }}
                </a>
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Kirim Ulang Link Verifikasi
            </button>
        </form>

        <p class="text-xs text-slate-600 text-center">
            Sudah verifikasi? Tautan akan mengarahkan Anda ke tahap 2.
        </p>
    </div>
</div>
@endsection
