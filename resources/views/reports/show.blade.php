@extends('layouts.app')

@section('title', $report->ticket_code . ' | Detail Laporan SLA LOKAPANTAU')

@section('content')
<div x-data="{ lightboxSrc: null, lightboxTitle: '' }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
        <div class="flex items-center gap-2">
            <a href="{{ route('laporan.index') }}" class="hover:text-[#0F2D52] font-medium">Laporan SLA</a>
            <span>/</span>
            <span class="font-mono font-bold text-[#0F2D52]">{{ $report->ticket_code }}</span>
        </div>
        @if ($report->project)
            <a href="{{ route('proyek.show', $report->project->slug) }}" class="font-semibold text-[#0F2D52] hover:underline">
                Lihat Proyek: {{ $report->project->project_code }}
            </a>
        @endif
    </div>

    <!-- Header Ticket Card -->
    <div class="editorial-card p-6 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="space-y-3 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded bg-[#F6F5F0] border border-[#D6D3C9] font-mono font-bold text-[#0F2D52]">{{ $report->ticket_code }}</span>
                    <span class="px-2.5 py-1 rounded border font-medium {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                    <span class="px-2.5 py-1 rounded border font-medium {{ $report->priorityBadgeClass() }}">{{ $report->priorityLabel() }}</span>
                    <span class="px-2.5 py-1 rounded border font-mono font-medium {{ $report->slaBadgeClass() }}">
                        {{ $report->slaSummaryText() }}
                    </span>
                </div>

                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F]">{{ $report->title }}</h1>
                <p class="text-sm text-slate-600 leading-relaxed">{{ $report->description }}</p>
            </div>

            <div class="flex lg:flex-col items-center lg:items-end gap-3 shrink-0">
                @auth
                    <form method="POST" action="{{ route('laporan.upvote', $report->id) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border text-sm font-bold transition cursor-pointer {{ $hasUpvoted ? 'bg-[#0F2D52] border-[#0F2D52] text-white' : 'bg-white border-[#D6D3C9] text-[#14181F] hover:border-[#0F2D52]' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5 12 3m0 0 7.5 7.5M12 3v18"/>
                            </svg>
                            Dukung ({{ $report->upvotes_count }})
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2.5 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-xs font-semibold text-[#14181F] hover:border-[#0F2D52]">
                        Dukungan Warga: {{ $report->upvotes_count }}
                    </a>
                @endauth
                <div class="text-xs text-slate-500 lg:text-right">
                    <div>Pelapor: <strong class="text-[#14181F]">{{ $report->reporterDisplayName() }}</strong></div>
                    <div>Tenggat SLA: <strong class="font-mono text-[#14181F]">{{ $report->sla_deadline->format('d M Y H:i') }} WIB</strong></div>
                </div>
            </div>
        </div>

        <!-- 3-Stage Closed-Loop Progress Bar -->
        @php
            $step1Done = true;
            $step2Done = in_array($report->status, ['menunggu_konfirmasi_warga', 'selesai', 'revisi'], true);
            $step3Done = $report->status === 'selesai';
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-[#E2DFD7] text-xs">
            <div class="p-3.5 rounded-lg border {{ $step1Done ? 'bg-blue-50/70 border-blue-200' : 'bg-[#F8F7F4] border-[#E2DFD7]' }}">
                <div class="font-mono text-[#0F2D52] font-bold">TAHAP 1: LAPORAN &amp; SLA</div>
                <div class="text-slate-700 mt-1">Masuk: {{ $report->created_at->format('d M Y H:i') }} WIB</div>
            </div>
            <div class="p-3.5 rounded-lg border {{ $step2Done ? 'bg-amber-50/70 border-amber-200' : 'bg-[#F8F7F4] border-[#E2DFD7]' }}">
                <div class="font-mono {{ $step2Done ? 'text-amber-800' : 'text-slate-500' }} font-bold">TAHAP 2: PENANGANAN INSTANSI</div>
                <div class="text-slate-700 mt-1">
                    {{ $report->resolved_at ? 'Selesai dikerjakan: ' . $report->resolved_at->format('d M Y H:i') . ' WIB' : ($report->responded_at ? 'Ditangani sejak ' . $report->responded_at->format('d M H:i') : 'Menunggu tindak lanjut petugas') }}
                </div>
            </div>
            <div class="p-3.5 rounded-lg border {{ $step3Done ? 'bg-emerald-50/70 border-emerald-200' : 'bg-[#F8F7F4] border-[#E2DFD7]' }}">
                <div class="font-mono {{ $step3Done ? 'text-emerald-800' : 'text-slate-500' }} font-bold">TAHAP 3: KONFIRMASI DUA ARAH WARGA</div>
                <div class="text-slate-700 mt-1">
                    @if ($step3Done)
                        Disetujui warga (Rating {{ $report->citizen_rating }}/5)
                    @elseif ($report->status === 'revisi')
                        Warga meminta perbaikan ulang!
                    @elseif ($report->status === 'menunggu_konfirmasi_warga')
                        Menunggu keputusan warga pelapor
                    @else
                        Belum memasuki tahap konfirmasi
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Evidence, Resolution & Interactive Role Action Panels -->
        <div class="lg:col-span-7 space-y-6">
            @if ($report->status === 'menunggu_konfirmasi_warga')
                <div class="editorial-card p-6 border-2 border-amber-300 bg-amber-50/60 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-xs font-mono uppercase tracking-wider text-amber-800 font-bold">Verifikasi Partisipatif Dua Arah</span>
                            <h2 class="font-serif text-xl font-bold text-[#14181F] mt-0.5">Konfirmasi Penyelesaian Warga</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded bg-amber-100 border border-amber-300 text-xs text-amber-900 font-semibold">Wajib Konfirmasi Pelapor</span>
                    </div>

                    @if (auth()->check() && auth()->id() === $report->user_id)
                        <p class="text-sm text-slate-700">
                            Petugas menyatakan laporan ini telah selesai ditangani. Bandingkan foto <strong>Before &amp; After</strong> di bawah, lalu pilih apakah kondisi sudah sesuai atau perlu revisi ulang:
                        </p>
                        <form method="POST" action="{{ route('laporan.citizen-signoff', $report->id) }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="p-3.5 rounded-lg bg-white border border-emerald-300 cursor-pointer flex items-start gap-2.5">
                                    <input type="radio" name="decision" value="setuju" checked class="mt-1 text-emerald-700">
                                    <span class="text-xs">
                                        <strong class="block text-emerald-800 text-sm">Sesuai, Tutup Tiket</strong>
                                        <span class="text-slate-600">Perbaikan benar-benar selesai di lapangan.</span>
                                    </span>
                                </label>
                                <label class="p-3.5 rounded-lg bg-white border border-rose-300 cursor-pointer flex items-start gap-2.5">
                                    <input type="radio" name="decision" value="revisi" class="mt-1 text-rose-700">
                                    <span class="text-xs">
                                        <strong class="block text-rose-800 text-sm">Belum Sesuai, Minta Revisi</strong>
                                        <span class="text-slate-600">Tolak penutupan sepihak &amp; kembalikan ke instansi.</span>
                                    </span>
                                </label>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Rating Layanan (1-5)</label>
                                    <select name="citizen_rating" class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F]">
                                        <option value="5">5 - Sangat Memuaskan</option>
                                        <option value="4">4 - Baik</option>
                                        <option value="3">3 - Cukup</option>
                                        <option value="2">2 - Kurang</option>
                                        <option value="1">1 - Buruk</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Verifikasi Warga</label>
                                    <input type="text" name="citizen_feedback" required placeholder="Contoh: Sudah dicek di lokasi, grill saluran kembali aman terpasang."
                                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F]">
                                </div>
                            </div>

                            <button type="submit" class="w-full py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                                Kirim Keputusan Warga &amp; Catat ke Audit Trail
                            </button>
                        </form>
                    @else
                        <div class="p-4 rounded-lg bg-white border border-[#E2DFD7] text-xs text-slate-700">
                            Konfirmasi penutupan tiket ini hanya dapat dilakukan oleh akun warga pelapor (<strong>{{ $report->reporterDisplayName() }}</strong>).
                            @if (!auth()->check() || auth()->user()->role !== 'warga')
                                Gunakan tombol <strong>"Ganti Peran Demo: Warga"</strong> di bilah paling atas untuk langsung menguji fitur Citizen Sign-Off.
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            @if (auth()->check() && auth()->user()->canManageGovernance() && $report->awaitingOfficerAction())
                <div class="editorial-card p-6 border-2 border-[#0F2D52]/25 space-y-4">
                    <div>
                        <span class="text-xs font-mono uppercase tracking-wider text-[#0F2D52] font-bold">Tindak Lanjut {{ auth()->user()->roleLabel() }}</span>
                        <h2 class="font-serif text-xl font-bold text-[#14181F] mt-0.5">Perbarui Status Penanganan Tiket</h2>
                    </div>
                    <form method="POST" action="{{ route('laporan.officer-action', $report->id) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Aksi Penanganan</label>
                            <select name="action" class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F]">
                                @if ($report->status === 'menunggu_verifikasi')
                                    <option value="proses" selected>Mulai Penanganan (Status: Sedang Ditangani)</option>
                                @elseif (in_array($report->status, ['diproses', 'revisi'], true))
                                    <option value="diproses" disabled>Sudah Dalam Penanganan (Status: Sedang Ditangani)</option>
                                    <option value="selesaikan_untuk_konfirmasi" selected>Tandai Selesai &amp; Minta Konfirmasi Warga</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Teknis / Bukti Penanganan</label>
                            <textarea name="resolution_note" rows="3" required placeholder="Jelaskan tindakan teknis yang sudah dikerjakan di lapangan..."
                                      class="w-full px-3.5 py-2.5 rounded-lg bg-white border border-slate-300 text-sm text-[#14181F]">{{ old('resolution_note', $report->resolution_note) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Foto Bukti Penyelesaian (Opsional)</label>
                            <input type="file" name="resolution_image" accept="image/*"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border file:border-[#D6D3C9] file:text-xs file:font-semibold file:bg-[#F6F5F0] file:text-[#0F2D52]">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                            Simpan Tindak Lanjut &amp; Catat Audit SHA-256
                        </button>
                    </form>
                </div>
            @endif

            <!-- Evidence & Notes Display with Lightbox -->
            <div class="editorial-card p-6 space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Dokumentasi Lapangan (Before &amp; After)</h2>
                    <span class="text-[11px] text-slate-500">Klik foto untuk memperbesar</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] space-y-2.5">
                        <div class="text-xs font-mono text-amber-800 font-bold">BUKTI LAPORAN AWAL (BEFORE)</div>
                        @if ($report->evidence_image)
                            <button type="button"
                                    @click="lightboxSrc = '{{ asset('storage/' . $report->evidence_image) }}'; lightboxTitle = 'Bukti Laporan Awal ({{ $report->ticket_code }})'"
                                    class="block w-full overflow-hidden rounded-lg border border-[#D6D3C9] hover:border-[#0F2D52] transition cursor-zoom-in">
                                <img src="{{ asset('storage/' . $report->evidence_image) }}" alt="Bukti awal" class="w-full h-44 object-cover">
                            </button>
                        @else
                            <div class="h-36 rounded-lg bg-white border border-dashed border-slate-300 flex items-center justify-center text-xs text-slate-500 text-center px-4">
                                Foto laporan warga tersimpan pada arsip lokasi: {{ $report->location }}
                            </div>
                        @endif
                    </div>

                    <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] space-y-2.5">
                        <div class="text-xs font-mono text-emerald-800 font-bold">BUKTI PENYELESAIAN (AFTER)</div>
                        @if ($report->resolution_image)
                            <button type="button"
                                    @click="lightboxSrc = '{{ asset('storage/' . $report->resolution_image) }}'; lightboxTitle = 'Bukti Penyelesaian Petugas ({{ $report->ticket_code }})'"
                                    class="block w-full overflow-hidden rounded-lg border border-[#D6D3C9] hover:border-[#0F2D52] transition cursor-zoom-in">
                                <img src="{{ asset('storage/' . $report->resolution_image) }}" alt="Bukti penyelesaian" class="w-full h-44 object-cover">
                            </button>
                        @else
                            <div class="h-36 rounded-lg bg-white border border-dashed border-slate-300 flex items-center justify-center text-xs text-slate-500 text-center px-4">
                                {{ $report->resolution_note ? 'Dalam proses pengerjaan lapangan; foto hasil akan diunggah saat penyelesaian.' : 'Menunggu unggahan bukti penyelesaian petugas.' }}
                            </div>
                        @endif
                    </div>
                </div>

                @if ($report->resolution_note)
                    <div class="p-4 rounded-xl bg-blue-50/60 border border-blue-200">
                        <div class="text-xs font-bold text-[#0F2D52] mb-1">
                            Respon Instansi ({{ $report->assignedOfficer?->name ?? 'Petugas Dinas' }})
                        </div>
                        <p class="text-sm text-[#14181F]">{{ $report->resolution_note }}</p>
                    </div>
                @endif

                @if ($report->citizen_feedback)
                    <div class="p-4 rounded-xl {{ $report->status === 'selesai' ? 'bg-emerald-50 border-emerald-200' : 'bg-rose-50 border-rose-200' }} border">
                        <div class="text-xs font-bold {{ $report->status === 'selesai' ? 'text-emerald-800' : 'text-rose-800' }} mb-1">
                            Feedback Verifikasi Warga @if($report->citizen_rating) (Rating {{ $report->citizen_rating }}/5) @endif
                        </div>
                        <p class="text-sm text-[#14181F]">{{ $report->citizen_feedback }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right: SHA-256 Audit History for This Ticket -->
        <div class="lg:col-span-5">
            <div class="editorial-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-xl font-bold text-[#14181F]">Rantai Audit Tiket (SHA-256)</h2>
                    @if (auth()->check() && auth()->user()->canAccessAuditLedger())
                        <a href="{{ route('audit.index', ['search' => $report->ticket_code]) }}" class="text-xs font-semibold text-[#0F2D52] hover:underline">Lihat Ledger</a>
                    @endif
                </div>
                <div class="space-y-3">
                    @foreach ($auditLogs as $log)
                        <div class="p-3.5 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7] space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-[#0F2D52]">BLOK #{{ $log->sequence_number }}</span>
                                <span class="text-slate-500">{{ $log->recorded_at->format('d M Y H:i') }} WIB</span>
                            </div>
                            <div class="text-xs font-bold text-[#14181F]">{{ $log->actionLabel() }} oleh {{ $log->actor_name }}</div>
                            <p class="text-xs text-slate-600">{{ $log->summary }}</p>
                            <div class="text-[11px] font-mono text-slate-500 truncate">Hash: {{ $log->current_hash }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Image Lightbox Modal -->
    <div x-show="lightboxSrc !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm">
        <div @click.outside="lightboxSrc = null" class="bg-white rounded-xl max-w-4xl w-full p-4 space-y-3 border border-[#D6D3C9] shadow-2xl">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-[#14181F]" x-text="lightboxTitle"></h3>
                <button @click="lightboxSrc = null" class="px-2.5 py-1 rounded-lg bg-[#F6F5F0] border border-[#D6D3C9] text-slate-700 hover:text-[#14181F] text-sm font-semibold cursor-pointer">Tutup &times;</button>
            </div>
            <img :src="lightboxSrc" :alt="lightboxTitle" class="w-full max-h-[75vh] object-contain rounded-lg bg-[#F8F7F4]">
        </div>
    </div>
</div>
@endsection
