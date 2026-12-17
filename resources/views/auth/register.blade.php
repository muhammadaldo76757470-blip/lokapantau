@extends('layouts.app')

@section('title', 'Daftar Akun | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-6"
         x-data="{
            lat: '{{ old('latitude') }}',
            lng: '{{ old('longitude') }}',
            locating: false,
            gpsError: '',
            locate() {
                this.locating = true;
                this.gpsError = '';
                if (!navigator.geolocation) {
                    this.gpsError = 'Browser tidak mendukung GPS. Gunakan tombol &quot;Gunakan Lokasi Default&quot; untuk melanjutkan.';
                    this.locating = false;
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.lat = pos.coords.latitude.toFixed(7);
                        this.lng = pos.coords.longitude.toFixed(7);
                        this.locating = false;
                    },
                    () => {
                        this.gpsError = 'Izin lokasi ditolak. Aktifkan izin lokasi browser, atau gunakan tombol &quot;Gunakan Lokasi Default&quot; (Titik Semarang).';
                        this.locating = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            },
            useDefaultLocation() {
                this.lat = '-6.9932000';
                this.lng = '110.4203000';
                this.gpsError = '';
            }
         }">
        <div>
            <h1 class="font-serif text-3xl font-bold text-[#14181F]">Daftar Akun</h1>
            <p class="text-sm text-slate-600 mt-1">Tahap 1 dari 2. Isi identitas dasar dan lokasi Anda. Verifikasi email diperlukan sebelum akun resmi aktif.</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4"
              @submit="if (!lat || !lng) { $event.preventDefault(); gpsError = 'Silakan ambil lokasi GPS terlebih dahulu.'; }">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required minlength="3" maxlength="30"
                       placeholder="contoh: budi.santoso"
                       class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
            </div>
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">Kata Sandi</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">Ulangi Kata Sandi</label>
                    <input type="password" name="password_confirmation" required minlength="8"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                </div>
            </div>

            <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-[#14181F]">Lokasi / GPS</div>
                        <div class="text-xs text-slate-600">Diperlukan untuk verifikasi wilayah laporan.</div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="locate()" :disabled="locating"
                                class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap px-3 py-2 rounded-lg bg-[#0F2D52] text-white text-xs font-semibold hover:bg-[#163D6E] disabled:opacity-50 cursor-pointer">
                            <span x-text="locating ? 'Mendeteksi...' : 'Gunakan Lokasi Saya'"></span>
                        </button>
                        <button type="button" @click="useDefaultLocation()"
                                class="inline-flex min-h-11 shrink-0 items-center whitespace-nowrap px-3 py-2 rounded-lg bg-white border border-[#D6D3C9] text-[#14181F] text-xs font-semibold hover:border-[#0F2D52] cursor-pointer">
                            Gunakan Lokasi Default
                        </button>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">Tidak ada akses GPS? Tombol lokasi default mengisi titik pusat Kota Semarang agar pendaftaran tetap bisa diuji.</p>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="latitude" x-model="lat" readonly required placeholder="Latitude"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-mono">
                    <input type="text" name="longitude" x-model="lng" readonly required placeholder="Longitude"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-mono">
                </div>
                <p x-show="gpsError" x-cloak class="text-xs text-rose-700" x-text="gpsError"></p>
            </div>

            <button type="submit" class="w-full py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Daftar &amp; Kirim Verifikasi Email
            </button>
        </form>

        <p class="text-xs text-slate-600 text-center">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-[#0F2D52] font-bold hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
