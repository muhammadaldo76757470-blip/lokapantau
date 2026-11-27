@extends('layouts.app')

@section('title', $report->ticket_code . ' — Detail Laporan SLA LOKAPANTAU')

@section('content')
<div x-data="{ lightboxSrc: null, lightboxTitle: '' }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
        <div class="flex items-center gap-2">
            <a href="{{ route('laporan.index') }}" class="hover:text-cyan-300">Laporan SLA</a>
            <span>/</span>
            <span class="font-mono text-cyan-300">{{ $report->ticket_code }}</span>
        </div>
        @if ($report->project)
            <a href="{{ route('proyek.show', $report->project->slug) }}" class="text-cyan-300 hover:underline">
                Terkait Proyek: {{ $report->project->project_code }} &rarr;
            </a>
        @endif
    </div>

    <!-- Header Ticket Card -->
    <div class="glass-panel rounded-2xl p-6 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="space-y-3 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-md bg-slate-800 font-mono font-bold text-cyan-300">{{ $report->ticket_code }}</span>
                    <span class="px-2.5 py-1 rounded-md border {{ $report->statusBadgeClass() }}">{{ $report->statusLabel() }}</span>
                    <span class="px-2.5 py-1 rounded-md border {{ $report->priorityBadgeClass() }}">{{ $report->priorityLabel() }}</span>
                    <span class="px-2.5 py-1 rounded-md border font-mono inline-flex items-center gap-1.5 {{ $report->slaBadgeClass() }}">
                        @if ($report->slaState() === 'overdue')
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400 animate-ping"></span>
                        @elseif ($report->slaState() === 'warning')
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                        @endif
                        {{ $report->slaSummaryText() }}
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-white">{{ $report->title }}</h1>
                <p class="text-sm text-slate-300 leading-relaxed">{{ $report->description }}</p>
            </div>

            <div class="flex lg:flex-col items-center lg:items-end gap-3 shrink-0">
                @auth
                    <form method="POST" action="{{ route('laporan.upvote', $report->id) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-bold transition cursor-pointer {{ $hasUpvoted ? 'bg-cyan-500/20 border-cyan-400 text-cyan-200' : 'bg-slate-900 border-slate-700 text-slate-200 hover:border-cyan-400' }}">
                            <svg class="w-4 h-4" fill="{{ $hasUpvoted ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5 12 3m0 0 7.5 7.5M12 3v18"/>
                            </svg>
                            Dukung ({{ $report->upvotes_count }})
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-xs font-semibold text-slate-300 hover:border-cyan-400">
                        Dukungan Warga: {{ $report->upvotes_count }}
                    </a>
                @endauth
                <div class="text-xs text-slate-400 lg:text-right">
                    <div>Pelapor: <strong class="text-slate-200">{{ $report->reporterDisplayName() }}</strong></div>
                    <div>Tenggat SLA: <strong class="font-mono text-slate-200">{{ $report->sla_deadline->format('d M Y H:i') }} WIB</strong></div>
                </div>
            </div>
        </div>

        <!-- 3-Stage Closed-Loop Progress Bar -->
        @php
            $step1Done = true;
            $step2Done = in_array($report->status, ['menunggu_konfirmasi_warga', 'selesai', 'revisi'], true);
            $step3Done = $report->status === 'selesai';
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-800/80 text-xs">
            <div class="p-3.5 rounded-xl border {{ $step1Done ? 'bg-cyan-500/10 border-cyan-500/35' : 'bg-slate-950/60 border-slate-800' }}">
                <div class="font-mono text-cyan-300 font-bold">TAHAP 1 • LAPORAN & SLA</div>
                <div class="text-slate-200 mt-1">Masuk: {{ $report->created_at->format('d M Y H:i') }} WIB</div>
            </div>
            <div class="p-3.5 rounded-xl border {{ $step2Done ? 'bg-amber-500/10 border-amber-500/35' : 'bg-slate-950/60 border-slate-800' }}">
                <div class="font-mono {{ $step2Done ? 'text-amber-300' : 'text-slate-400' }} font-bold">TAHAP 2 • PENANGANAN INSTANSI</div>
                <div class="text-slate-200 mt-1">
                    {{ $report->resolved_at ? 'Selesai dikerjakan: ' . $report->resolved_at->format('d M Y H:i') . ' WIB' : ($report->responded_at ? 'Ditangani sejak ' . $report->responded_at->format('d M H:i') : 'Menunggu tindak lanjut petugas') }}
                </div>
            </div>
            <div class="p-3.5 rounded-xl border {{ $step3Done ? 'bg-emerald-500/10 border-emerald-500/35' : 'bg-slate-950/60 border-slate-800' }}">
                <div class="font-mono {{ $step3Done ? 'text-emerald-300' : 'text-slate-400' }} font-bold">TAHAP 3 • KONFIRMASI DUA ARAH WARGA</div>
                <div class="text-slate-200 mt-1">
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
                <div class="glass-panel rounded-2xl p-6 border border-amber-400/40 bg-amber-500/5 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-xs font-mono uppercase tracking-wider text-amber-300">Verifikasi Partisipatif Dua Arah</span>
                            <h2 class="text-lg font-bold text-white mt-0.5">Konfirmasi Penyelesaian Warga</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/35 text-xs text-amber-200 font-semibold">Wajib Konfirmasi Pelapor</span>
                    </div>

                    @if (auth()->check() && auth()->id() === $report->user_id)
                        <p class="text-sm text-slate-300">
                            Petugas menyatakan laporan ini telah selesai ditangani. Bandingkan foto <strong>Before &amp; After</strong> di bawah, lalu pilih apakah kondisi sudah sesuai atau perlu revisi ulang:
                        </p>
                        <form method="POST" action="{{ route('laporan.citizen-signoff', $report->id) }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <label class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 cursor-pointer flex items-start gap-2.5">
                                    <input type="radio" name="decision" value="setuju" checked class="mt-1 text-emerald-500">
                                    <span class="text-xs">
                                        <strong class="block text-emerald-300 text-sm">Sesuai — Tutup Tiket</strong>
                                        Perbaikan benar-benar selesai di lapangan.
                                    </span>
                                </label>
                                <label class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 cursor-pointer flex items-start gap-2.5">
                                    <input type="radio" name="decision" value="revisi" class="mt-1 text-rose-500">
                                    <span class="text-xs">
                                        <strong class="block text-rose-300 text-sm">Belum Sesuai — Revisi</strong>
                                        Tolak penutupan sepihak & kembalikan ke instansi.
                                    </span>
                                </label>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Rating Layanan (1–5)</label>
                                    <select name="citizen_rating" class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white">
                                        <option value="5">5 - Sangat Memuaskan</option>
                                        <option value="4">4 - Baik</option>
                                        <option value="3">3 - Cukup</option>
                                        <option value="2">2 - Kurang</option>
                                        <option value="1">1 - Buruk</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Verifikasi Warga</label>
                                    <input type="text" name="citizen_feedback" required placeholder="Contoh: Sudah dicek di lokasi, grill saluran kembali aman terpasang."
                                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white">
                                </div>
                            </div>

                            <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-r from-amber-400 to-emerald-400 text-slate-950 font-bold text-sm hover:opacity-95 transition cursor-pointer">
                                Kirim Keputusan Warga & Catat ke Audit Trail
                            </button>
                        </form>
                    @else
                        <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 text-xs text-slate-300">
                            Konfirmasi penutupan tiket ini hanya dapat dilakukan oleh akun warga pelapor (<strong>{{ $report->user->name }}</strong>).
                            @if (!auth()->check() || auth()->user()->role !== 'warga')
                                Gunakan tombol <strong>"Uji Peran Instan: Warga"</strong> di bilah paling atas untuk langsung menguji fitur Citizen Sign-Off!
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            @if (auth()->check() && auth()->user()->canManageGovernance() && $report->status !== 'selesai')
                <div class="glass-panel rounded-2xl p-6 border border-cyan-500/35 space-y-4">
                    <div>
                        <span class="text-xs font-mono uppercase tracking-wider text-cyan-300">Tindak Lanjut {{ auth()->user()->roleLabel() }}</span>
                        <h2 class="text-lg font-bold text-white mt-0.5">Perbarui Status Penanganan Tiket</h2>
                    </div>
                    <form method="POST" action="{{ route('laporan.officer-action', $report->id) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Aksi Penanganan</label>
                            <select name="action" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white">
                                <option value="proses" @selected($report->status === 'menunggu_verifikasi')>Mulai / Lanjutkan Penanganan (Status: Sedang Ditangani)</option>
                                <option value="selesaikan_untuk_konfirmasi" @selected(in_array($report->status, ['diproses', 'revisi']))>Tandai Selesai & Minta Konfirmasi Warga</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Teknis / Bukti Penanganan</label>
                            <textarea name="resolution_note" rows="3" required placeholder="Jelaskan tindakan teknis yang sudah dikerjakan di lapangan..."
                                      class="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-700 text-sm text-white">{{ old('resolution_note', $report->resolution_note) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Foto Bukti Penyelesaian (Opsional)</label>
                            <input type="file" name="resolution_image" accept="image/*"
                                   class="w-full text-xs text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-cyan-500/20 file:text-cyan-300">
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-cyan-500 text-slate-950 font-bold text-sm hover:bg-cyan-400 transition cursor-pointer">
                            Simpan Tindak Lanjut & Catat Audit SHA-256
                        </button>
                    </form>
                </div>
            @endif

            <!-- Evidence & Notes Display with Lightbox -->
            <div class="glass-panel rounded-2xl p-6 space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-white">Dokumentasi Lapangan (Before &amp; After)</h2>
                    <span class="text-[11px] text-slate-400">Klik foto untuk memperbesar</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-mono text-amber-300 font-bold">BUKTI LAPORAN AWAL (BEFORE)</span>
                        </div>
                        @if ($report->evidence_image)
                            <button type="button"
                                    @click="lightboxSrc = '{{ asset('storage/' . $report->evidence_image) }}'; lightboxTitle = 'Bukti Laporan Awal — {{ $report->ticket_code }}'"
                                    class="block w-full overflow-hidden rounded-lg border border-slate-800 hover:border-amber-400/60 transition cursor-zoom-in">
                                <img src="{{ asset('storage/' . $report->evidence_image) }}" alt="Bukti awal" class="w-full h-44 object-cover">
                            </button>
                        @else
                            <div class="h-36 rounded-lg bg-slate-900 border border-dashed border-slate-700 flex items-center justify-center text-xs text-slate-500 text-center px-4">
                                Foto laporan warga tersimpan pada arsip lokasi: {{ $report->location }}
                            </div>
                        @endif
                    </div>

                    <div class="p-4 rounded-xl bg-slate-950/70 border border-slate-800 space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-mono text-emerald-300 font-bold">BUKTI PENYELESAIAN (AFTER)</span>
                        </div>
                        @if ($report->resolution_image)
                            <button type="button"
                                    @click="lightboxSrc = '{{ asset('storage/' . $report->resolution_image) }}'; lightboxTitle = 'Bukti Penyelesaian Petugas — {{ $report->ticket_code }}'"
                                    class="block w-full overflow-hidden rounded-lg border border-slate-800 hover:border-emerald-400/60 transition cursor-zoom-in">
                                <img src="{{ asset('storage/' . $report->resolution_image) }}" alt="Bukti penyelesaian" class="w-full h-44 object-cover">
                            </button>
                        @else
                            <div class="h-36 rounded-lg bg-slate-900 border border-dashed border-slate-700 flex items-center justify-center text-xs text-slate-500 text-center px-4">
                                {{ $report->resolution_note ? 'Dalam proses pengerjaan lapangan; foto hasil akan diunggah saat penyelesaian.' : 'Menunggu unggahan bukti penyelesaian petugas.' }}
                            </div>
                        @endif
                    </div>
                </div>

                @if ($report->resolution_note)
                    <div class="p-4 rounded-xl bg-cyan-500/5 border border-cyan-500/20">
                        <div class="text-xs font-semibold text-cyan-300 mb-1">
                            Respon Instansi ({{ $report->assignedOfficer?->name ?? 'Petugas Dinas' }})
                        </div>
                        <p class="text-sm text-slate-200">{{ $report->resolution_note }}</p>
                    </div>
                @endif

                @if ($report->citizen_feedback)
                    <div class="p-4 rounded-xl {{ $report->status === 'selesai' ? 'bg-emerald-500/10 border-emerald-500/25' : 'bg-rose-500/10 border-rose-500/25' }} border">
                        <div class="text-xs font-semibold {{ $report->status === 'selesai' ? 'text-emerald-300' : 'text-rose-300' }} mb-1">
                            Feedback Verifikasi Warga @if($report->citizen_rating) (Rating {{ $report->citizen_rating }}/5) @endif
                        </div>
                        <p class="text-sm text-slate-200">{{ $report->citizen_feedback }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right: SHA-256 Audit History for This Ticket -->
        <div class="lg:col-span-5">
            <div class="glass-panel rounded-2xl p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-white">Rantai Audit Tiket (SHA-256)</h2>
                    <a href="{{ route('audit.index', ['search' => $report->ticket_code]) }}" class="text-xs text-emerald-300 hover:underline">Lihat Ledger</a>
                </div>
                <div class="space-y-3">
                    @foreach ($auditLogs as $log)
                        <div class="p-3.5 rounded-xl bg-slate-950/75 border border-slate-800 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-bold text-emerald-300">BLOK #{{ $log->sequence_number }}</span>
                                <span class="text-slate-400">{{ $log->recorded_at->format('d M Y H:i') }} WIB</span>
                            </div>
                            <div class="text-xs font-semibold text-white">{{ $log->actionLabel() }} — {{ $log->actor_name }}</div>
                            <p class="text-xs text-slate-300">{{ $log->summary }}</p>
                            <div class="text-[11px] font-mono text-slate-500 truncate">Hash: {{ $log->current_hash }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Image Lightbox Modal -->
    <div x-show="lightboxSrc !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/90 backdrop-blur-md">
        <div @click.outside="lightboxSrc = null" class="glass-panel rounded-2xl max-w-4xl w-full p-4 space-y-3 border border-cyan-500/40">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-white" x-text="lightboxTitle"></h3>
                <button @click="lightboxSrc = null" class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 hover:text-white text-sm cursor-pointer">Tutup &times;</button>
            </div>
            <img :src="lightboxSrc" :alt="lightboxTitle" class="w-full max-h-[75vh] object-contain rounded-xl bg-slate-950">
        </div>
    </div>
</div>
@endsection
