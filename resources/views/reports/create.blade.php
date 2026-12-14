@extends('layouts.app')

@section('title', 'Buat Laporan Ber-SLA | LOKAPANTAU')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="pb-4 border-b border-[#E2DFD7]">
        <a href="{{ route('laporan.index') }}" class="text-xs font-semibold text-[#0F2D52] hover:underline">Kembali ke Pelacak SLA</a>
        <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-2">Buat Laporan Pengawasan &amp; Pengaduan Publik</h1>
        <p class="text-sm text-slate-600 mt-1">
            Tiket yang Anda kirim otomatis dikunci ke rantai audit SHA-256 dan mendapat batas waktu SLA sesuai tingkat urgensi.
        </p>
    </div>

    <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="editorial-card p-6 space-y-5">
        @csrf

        <div>
            <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Judul Laporan / Temuan Lapangan</label>
            <input type="text" name="title" value="{{ old('title') }}" required
                   placeholder="Contoh: Lampu PJU di Jalan Kaligawe Mati Total Sepanjang 400 Meter"
                   class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Kategori Layanan / Infrastruktur</label>
                <select name="category" required class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
                    @foreach (['Infrastruktur Jalan', 'Drainase & Banjir', 'Penerangan & Energi', 'Fasilitas Kesehatan', 'Pendidikan & Sekolah', 'Pelayanan Publik Digital'] as $cat)
                        <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Prioritas &amp; Target SLA</label>
                <select name="priority" required class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
                    <option value="normal" @selected(old('priority') === 'normal')>Normal (Target SLA 168 Jam / 7 Hari)</option>
                    <option value="tinggi" @selected(old('priority') === 'tinggi')>Tinggi (Target SLA 72 Jam / 3 Hari)</option>
                    <option value="kritikal" @selected(old('priority') === 'kritikal')>Kritikal (Target SLA 24 Jam / Darurat)</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Kaitkan dengan Proyek Publik (Opsional)</label>
            <select name="public_project_id" class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
                <option value="">-- Laporan Layanan Umum (Tidak Terikat Proyek Tertentu) --</option>
                @foreach ($projects as $p)
                    <option value="{{ $p->id }}" @selected((string) old('public_project_id', $selectedProjectId) === (string) $p->id)>
                        [{{ $p->project_code }}] {{ $p->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Lokasi Detail</label>
            <input type="text" name="location" value="{{ old('location') }}" required
                   placeholder="Contoh: Jl. Prof. Soedarto No. 12, Kec. Tembalang, Kota Semarang"
                   class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">
        </div>

        <div>
            <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Kronologi &amp; Kondisi Lapangan</label>
            <textarea name="description" rows="4" required placeholder="Jelaskan kondisi yang ditemukan, dampak ke warga, dan sejak kapan terjadi..."
                      class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F] focus:outline-none focus:border-[#0F2D52]">{{ old('description') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1.5">Foto Bukti Lapangan (Opsional, Maks 3MB)</label>
                <input type="file" name="evidence_image" accept="image/*"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-[#D6D3C9] file:text-xs file:font-semibold file:bg-[#F6F5F0] file:text-[#0F2D52] hover:file:bg-[#EAE7DE]">
            </div>

            <label class="flex items-start gap-2.5 p-3.5 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7] cursor-pointer">
                <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous')) class="mt-1 rounded border-slate-400 text-[#0F2D52]">
                <span class="text-xs text-slate-600 leading-relaxed">
                    <strong class="block text-[#14181F]">Sembunyikan Identitas ke Publik (Anonim)</strong>
                    Nama Anda tetap terverifikasi di sistem, namun tampil sebagai "Warga Anonim".
                </span>
            </label>
        </div>

        <div class="pt-2 flex justify-end gap-3">
            <a href="{{ route('laporan.index') }}" class="px-5 py-2.5 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-slate-700 text-sm font-semibold hover:text-[#14181F] transition">Batal</a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Kirim Laporan &amp; Kunci SLA
            </button>
        </div>
    </form>
</div>
@endsection
