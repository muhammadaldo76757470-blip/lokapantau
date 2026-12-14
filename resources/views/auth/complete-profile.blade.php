@extends('layouts.app')

@section('title', 'Lengkapi Profil | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-5"
         x-data="{ role: '{{ old('role', 'warga') }}' }">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-[#0F2D52] font-semibold">Tahap 2 dari 2</span>
            <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-1">Lengkapi Profil</h1>
            <p class="text-sm text-slate-600 mt-1">Pilih peran Anda. Petugas dan auditor wajib mengisi data instansi.</p>
        </div>

        <form method="POST" action="{{ route('profile.complete.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1">Peran</label>
                <select name="role" x-model="role" required
                        class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                    <option value="warga">Warga Pelapor</option>
                    <option value="petugas">Petugas Instansi</option>
                    <option value="auditor">Auditor Inspektorat</option>
                </select>
            </div>

            <div x-show="role === 'warga'" x-cloak class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">Nomor KK</label>
                    <input type="text" name="kk" value="{{ old('kk') }}" inputmode="numeric" maxlength="16"
                           :required="role === 'warga'" :disabled="role !== 'warga'" placeholder="16 digit Nomor Kartu Keluarga"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm font-mono focus:outline-none focus:border-[#0F2D52]">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">NIK</label>
                    <input type="text" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16"
                           :required="role === 'warga'" :disabled="role !== 'warga'" placeholder="16 digit NIK"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm font-mono focus:outline-none focus:border-[#0F2D52]">
                </div>
                <p class="text-xs text-slate-600 bg-[#F8F7F4] border border-[#E2DFD7] rounded-lg p-3">
                    KK dan NIK diperlukan untuk verifikasi identitas warga. Data ditampilkan dalam bentuk tersamarkan.
                </p>
            </div>

            <div x-show="role !== 'warga'" x-cloak class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">Instansi</label>
                    <input type="text" name="agency_name" value="{{ old('agency_name') }}"
                           :required="role !== 'warga'" :disabled="role === 'warga'"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-[#14181F] mb-1">NIP</label>
                        <input type="text" name="nip" value="{{ old('nip') }}" inputmode="numeric"
                               :required="role !== 'warga'" :disabled="role === 'warga'"
                               class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm font-mono focus:outline-none focus:border-[#0F2D52]">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#14181F] mb-1">Unit Kerja</label>
                        <input type="text" name="unit_kerja" value="{{ old('unit_kerja') }}"
                               :required="role !== 'warga'" :disabled="role === 'warga'"
                               class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                    </div>
                </div>
                <p class="text-xs text-amber-800 bg-amber-50 border border-amber-300 rounded-lg p-3">
                    Akun petugas/auditor baru aktif setelah disetujui admin.
                </p>
            </div>

            <button type="submit" class="w-full py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Simpan Profil
            </button>
        </form>
    </div>
</div>
@endsection
