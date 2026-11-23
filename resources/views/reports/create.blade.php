@extends('layouts.app')

@section('title', 'Buat Laporan Ber-SLA — LOKAPANTAU')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div>
        <a href="{{ route('laporan.index') }}" class="text-xs text-cyan-300 hover:underline">&larr; Kembali ke Pelacak SLA</a>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white mt-2">Buat Laporan Pengawasan & Pengaduan Publik</h1>
        <p class="text-sm text-slate-400 mt-1">
            Tiket yang Anda kirim otomatis dikunci ke rantai audit SHA-256 dan mendapat batas waktu SLA sesuai tingkat urgensi.
        </p>
    </div>

    <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="glass-panel rounded-2xl p-6 space-y-5">
        @csrf

        <div>
            <label class="block text-sm font-semibold text-slate-200 mb-1.5">Judul Laporan / Temuan Lapangan</label>
            <input type="text" name="title" value="{{ old('title') }}" required
                   placeholder="Contoh: Lampu PJU di Jalan Kaligawe Mati Total Sepanjang 400 Meter"
                   class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-slate-200 mb-1.5">Kategori Layanan / Infrastruktur</label>
                <select name="category" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                    @foreach (['Infrastruktur Jalan', 'Drainase & Banjir', 'Penerangan & Energi', 'Fasilitas Kesehatan', 'Pendidikan & Sekolah', 'Pelayanan Publik Digital'] as $cat)
                        <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-200 mb-1.5">Prioritas & Target SLA</label>
                <select name="priority" required class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                    <option value="normal" @selected(old('priority') === 'normal')>Normal — Target SLA 168 Jam (7 Hari)</option>
                    <option value="tinggi" @selected(old('priority') === 'tinggi')>Tinggi — Target SLA 72 Jam (3 Hari)</option>
                    <option value="kritikal" @selected(old('priority') === 'kritikal')>Kritikal — Target SLA 24 Jam (Darurat)</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-200 mb-1.5">Kaitkan dengan Proyek Publik (Opsional)</label>
            <select name="public_project_id" class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
                <option value="">-- Laporan Layanan Umum (Tidak Terikat Proyek Tertentu) --</option>
                @foreach ($projects as $p)
                    <option value="{{ $p->id }}" @selected((string) old('public_project_id', $selectedProjectId) === (string) $p->id)>
                        [{{ $p->project_code }}] {{ $p->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-200 mb-1.5">Lokasi Detail</label>
            <input type="text" name="location" value="{{ old('location') }}" required
                   placeholder="Contoh: Jl. Prof. Soedarto No. 12, Kec. Tembalang, Kota Semarang"
                   class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-200 mb-1.5">Kronologi & Kondisi Lapangan</label>
            <textarea name="description" rows="4" required placeholder="Jelaskan kondisi yang ditemukan, dampak ke warga, dan sejak kapan terjadi..."
                      class="w-full px-4 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white focus:outline-none focus:border-cyan-400">{{ old('description') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
            <div>
                <label class="block text-sm font-semibold text-slate-200 mb-1.5">Foto Bukti Lapangan (Opsional, Maks 3MB)</label>
                <input type="file" name="evidence_image" accept="image/*"
                       class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-cyan-500/20 file:text-cyan-300 hover:file:bg-cyan-500/30">
            </div>

            <label class="flex items-start gap-2.5 p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 cursor-pointer">
                <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="mt-1 rounded border-slate-600 bg-slate-900 text-cyan-500">
                <span class="text-xs text-slate-300 leading-relaxed">
                    <strong class="block text-white">Sembunyikan Identitas ke Publik (Anonim)</strong>
                    Nama Anda tetap terverifikasi di sistem, namun tampil sebagai "Warga Anonim".
                </span>
            </label>
        </div>

        <div class="pt-2 flex justify-end gap-3">
            <a href="{{ route('laporan.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-800 text-slate-300 text-sm font-semibold hover:text-white transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-cyan-500 to-teal-500 text-slate-950 font-bold text-sm hover:from-cyan-400 hover:to-teal-400 shadow-lg shadow-cyan-500/20 transition cursor-pointer">
                Kirim Laporan & Kunci SLA
            </button>
        </div>
    </form>
</div>
@endsection
