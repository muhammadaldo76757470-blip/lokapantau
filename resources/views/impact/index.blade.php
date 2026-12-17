@extends('layouts.app')

@section('title', 'Dampak & Studi Kasus | LOKAPANTAU')
@section('description', 'Bagaimana LOKAPANTAU menghubungkan transparansi anggaran, aduan warga berbasis SLA, dan audit SHA-256 untuk mewujudkan tata kelola publik yang akuntabel.')

@section('content')
    <!-- Hero -->
    <section class="bg-white border-b border-[#E2DFD7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-14">
            <div class="max-w-3xl space-y-5">
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono">
                    <span class="px-2.5 py-1 rounded bg-[#0F2D52] text-white font-semibold">Dampak &amp; Studi Kasus</span>
                    <span class="px-2.5 py-1 rounded bg-amber-50 text-amber-900 border border-amber-300 font-semibold">SDG 16</span>
                    <span class="px-2.5 py-1 rounded bg-[#EFECE4] text-[#0F2D52] border border-[#D6D3C9] font-semibold">Pilot Semarang</span>
                </div>

                <h1 class="font-serif text-3xl sm:text-4xl lg:text-[44px] font-bold tracking-tight text-[#14181F] leading-[1.14]">
                    Pengawasan publik yang bisa dibuktikan, bukan sekadar janji transparansi.
                </h1>

                <p class="text-base sm:text-lg text-slate-600 leading-relaxed">
                    Anggaran daerah sering dipublikasikan sebagai dokumen yang sulit dibandingkan dengan kondisi lapangan. LOKAPANTAU menyatukannya dalam satu alur kerja: data proyek, aduan warga dengan tenggat SLA, konfirmasi hasil oleh pelapor, dan catatan audit SHA-256 yang setiap orang dapat verifikasi.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('proyek.index') }}"
                       class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-5 py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition">
                        Lihat Proyek yang Dipantau
                    </a>
                    <a href="{{ route('laporan.index') }}"
                       class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap px-5 py-3 rounded-lg bg-white border border-[#D6D3C9] text-[#14181F] font-semibold text-sm hover:border-[#0F2D52] transition">
                        Telusuri Laporan Warga
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Ringkasan Dampak Terukur -->
    <section class="border-b border-[#E2DFD7] bg-[#F6F5F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
                <div>
                    <div class="text-[11px] font-mono uppercase text-[#0F2D52] font-semibold">Ringkasan dampak terukur</div>
                    <h2 class="font-serif text-2xl font-bold text-[#14181F] mt-1">Angka yang berasal langsung dari basis data aplikasi</h2>
                </div>
                <div class="text-xs text-slate-600">Diperbarui otomatis dari data proyek, laporan, dan ledger audit.</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="editorial-card p-5">
                    <div class="text-xs text-slate-500">Proyek Dipantau</div>
                    <div class="font-mono text-2xl font-bold text-[#14181F] mt-1 tabular-nums">{{ $metrics['total_projects'] }} Proyek</div>
                    <div class="text-xs text-slate-600 mt-1">{{ $metrics['verified_projects'] }} sudah disahkan Auditor Inspektorat</div>
                </div>
                <div class="editorial-card p-5">
                    <div class="text-xs text-slate-500">Pagu &amp; Realisasi</div>
                    <div class="font-mono text-2xl font-bold text-[#14181F] mt-1 tabular-nums">{{ $metrics['total_allocated_compact'] }}</div>
                    <div class="text-xs text-slate-600 mt-1">{{ $metrics['total_realized_compact'] }} terserap ({{ $metrics['absorption_percent'] }}%)</div>
                </div>
                <div class="editorial-card p-5">
                    <div class="text-xs text-slate-500">Potensi Anomali Terdeteksi</div>
                    <div class="font-mono text-2xl font-bold text-rose-800 mt-1 tabular-nums">{{ $metrics['anomaly_count'] }} Proyek</div>
                    <div class="text-xs text-slate-600 mt-1">Serapan keuangan mendahului progres fisik &ge; 15%</div>
                </div>
                <div class="editorial-card p-5">
                    <div class="text-xs text-slate-500">Laporan Warga</div>
                    <div class="font-mono text-2xl font-bold text-[#14181F] mt-1 tabular-nums">{{ $metrics['total_reports'] }} Tiket</div>
                    <div class="text-xs text-slate-600 mt-1">{{ $metrics['resolved_reports'] }} selesai terkonfirmasi pelapor</div>
                </div>
                <div class="editorial-card p-5">
                    <div class="text-xs text-slate-500">Kepatuhan SLA</div>
                    <div class="font-mono text-2xl font-bold text-emerald-800 mt-1 tabular-nums">{{ $metrics['sla_compliance_rate'] }}%</div>
                    <div class="text-xs text-slate-600 mt-1">Tiket yang belum melewati tenggat</div>
                </div>
                <div class="editorial-card p-5">
                    <div class="text-xs text-slate-500">Integritas Ledger Audit</div>
                    <div class="font-mono text-2xl font-bold {{ $metrics['audit_valid'] ? 'text-emerald-800' : 'text-amber-800' }} mt-1 tabular-nums">
                        {{ $metrics['audit_verified_blocks'] }}/{{ $metrics['audit_blocks'] }}
                    </div>
                    <div class="text-xs text-slate-600 mt-1">Blok valid dalam rantai SHA-256</div>
                </div>
                <div class="editorial-card p-5">
                    <div class="text-xs text-slate-500">Jangkar Eksternal</div>
                    <div class="font-mono text-2xl font-bold {{ $metrics['has_anchor'] ? 'text-emerald-800' : 'text-amber-800' }} mt-1">
                        {{ $metrics['has_anchor'] ? 'Aktif' : 'Belum' }}
                    </div>
                    <div class="text-xs text-slate-600 mt-1">Mendeteksi pemotongan blok terakhir</div>
                </div>
                <div class="editorial-card p-5 bg-[#0F2D52] text-white border-[#0F2D52]">
                    <div class="text-xs text-slate-200">Model Pengawasan</div>
                    <div class="font-serif text-xl font-bold mt-1">Closed-loop governance</div>
                    <div class="text-xs text-slate-200 mt-1">Data, aduan, verifikasi warga, dan audit saling mengunci.</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Masalah yang Diselesaikan -->
    <section class="bg-white border-b border-[#E2DFD7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="max-w-2xl mb-8">
                <div class="text-[11px] font-mono uppercase text-[#0F2D52] font-semibold">Masalah nyata</div>
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F] mt-1">Tiga celah yang membuat pengawasan publik lemah</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <article class="editorial-card p-6 space-y-2">
                    <div class="font-mono text-xs font-bold text-rose-800">01 / Informasi terfragmentasi</div>
                    <h3 class="font-serif text-lg font-bold text-[#14181F]">Anggaran dan kondisi lapangan tidak terhubung</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Laporan keuangan mencatat serapan dana, sementara kondisi fisik proyek hanya diketahui warga di lapangan. Tanpa perbandingan langsung, deviasi antara uang yang terserap dan pekerjaan yang selesai sulit terlihat.
                    </p>
                </article>
                <article class="editorial-card p-6 space-y-2">
                    <div class="font-mono text-xs font-bold text-amber-800">02 / Aduan tanpa tenggat</div>
                    <h3 class="font-serif text-lg font-bold text-[#14181F]">Warga tidak tahu kapan aduannya ditindaklanjuti</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Pengaduan sering berhenti di kotak surat instansi. Tanpa target waktu yang jelas dan tanpa konfirmasi dari pelapor, tiket dapat ditutup sepihak meskipun masalah di lapangan belum selesai.
                    </p>
                </article>
                <article class="editorial-card p-6 space-y-2">
                    <div class="font-mono text-xs font-bold text-[#0F2D52]">03 / Jejak audit rapuh</div>
                    <h3 class="font-serif text-lg font-bold text-[#14181F]">Riwayat perubahan mudah diubah atau dihapus</h3>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Log aktivitas biasa dapat disunting oleh administrator basis data. Tanpa rantai hash dan jangkar di luar basis data, penghapusan blok terakhir tidak akan pernah ketahuan.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <!-- Solusi -->
    <section class="border-b border-[#E2DFD7] bg-[#F6F5F0]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="max-w-2xl mb-8">
                <div class="text-[11px] font-mono uppercase text-[#0F2D52] font-semibold">Solusi LOKAPANTAU</div>
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F] mt-1">Empat mekanisme yang saling mengunci</h2>
                <p class="text-sm text-slate-600 mt-2">Setiap peran memiliki kewenangan terbatas, dan setiap perubahan meninggalkan bukti yang dapat diverifikasi.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <article class="editorial-card p-6 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#EFECE4] text-[#0F2D52]">01</span>
                        <h3 class="font-bold text-[#14181F]">Deteksi anomali serapan otomatis</h3>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Satu halaman membandingkan persentase serapan keuangan dengan progres fisik. Proyek ditandai <span class="font-semibold text-rose-800">Perlu Atensi</span> bila selisihnya mencapai 15% atau lebih, sehingga prioritas pemeriksaan lapangan lebih terarah.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-1 list-disc list-inside">
                        <li>Ringkasan pagu, realisasi, dan deviasi per proyek</li>
                        <li>Peta lokasi dan milestone tahapan pekerjaan</li>
                        <li>API publik read-only untuk integrasi pihak ketiga</li>
                    </ul>
                </article>

                <article class="editorial-card p-6 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#EFECE4] text-[#0F2D52]">02</span>
                        <h3 class="font-bold text-[#14181F]">Aduan warga dengan SLA yang mengikat</h3>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Setiap tiket memperoleh tenggat otomatis: <span class="font-semibold">Kritikal 24 jam</span>, <span class="font-semibold">Tinggi 72 jam</span>, dan <span class="font-semibold">Normal 7 hari</span>. Status <em>On-Track</em>, <em>Mendekati Tenggat</em>, dan <em>Overdue</em> terlihat transparan oleh warga maupun pengawas.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-1 list-disc list-inside">
                        <li>Pengingat otomatis ke petugas sebelum tenggat terlewati</li>
                        <li>State machine mencegah transisi status ilegal</li>
                        <li>Foto bukti disanitasi (EXIF/GPS dihapus, ukuran dibatasi)</li>
                    </ul>
                </article>

                <article class="editorial-card p-6 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#EFECE4] text-[#0F2D52]">03</span>
                        <h3 class="font-bold text-[#14181F]">Verifikasi dua arah: petugas, auditor, dan warga</h3>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Petugas instansi memperbarui progres dan serapan dana; Auditor Inspektorat mengesahkan hasilnya; setiap pembaruan petugas mereset pengesahan sebelumnya. Tiket aduan hanya ditutup setelah pelapor mengonfirmasi hasil di lapangan.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-1 list-disc list-inside">
                        <li>Dual control mencegah laporan progres dimanipulasi satu pihak</li>
                        <li>Citizen sign-off menutup celah “tiket ditutup sepihak”</li>
                        <li>Duplikasi dukungan warga dan upvote diri sendiri dicegah</li>
                    </ul>
                </article>

                <article class="editorial-card p-6 space-y-3">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#EFECE4] text-[#0F2D52]">04</span>
                        <h3 class="font-bold text-[#14181F]">Ledger audit SHA-256 yang tamper-evident</h3>
                    </div>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Setiap aksi penting—termasuk login, registrasi, verifikasi proyek, dan keputusan warga—dirangkai ke blok sebelumnya dengan hash SHA-256. Jangkar eksternal (<span class="font-mono text-xs">head.json</span>) di luar basis data mendeteksi penghapusan blok terakhir.
                    </p>
                    <ul class="text-xs text-slate-600 space-y-1 list-disc list-inside">
                        <li>Verifikasi ulang seluruh rantai dari blok Genesis #1</li>
                        <li>Ekspor CSV dan laporan cetak resmi</li>
                        <li>Data pribadi warga (NIK, KK, NIP) dienkripsi di basis data</li>
                    </ul>
                </article>
            </div>
        </div>
    </section>

    <!-- Studi Kasus -->
    <section class="bg-white border-b border-[#E2DFD7]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-5 space-y-4">
                    <div class="text-[11px] font-mono uppercase text-[#0F2D52] font-semibold">Studi kasus</div>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F]">Dari laporan warga menjadi bukti audit yang utuh</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Ketika warga melaporkan saluran drainase yang tersumbat atau jalan yang rusak, LOKAPANTAU mengikat aduan itu ke proyek terkait, menghitung tenggat SLA, dan mencatat setiap tindak lanjut petugas ke dalam rantai audit. Pelapor lalu memverifikasi apakah hasil di lapangan benar-benar sesuai sebelum tiket dinyatakan selesai.
                    </p>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Catatan: data pada pilot Semarang ini merupakan data simulasi untuk demonstrasi alur dan evaluasi teknis, bukan laporan resmi instansi.
                    </p>
                </div>

                <div class="lg:col-span-7">
                    @if ($caseStudy)
                        <div class="editorial-card overflow-hidden">
                            @if ($caseStudy->thumbnailUrl())
                                <div class="h-44 w-full bg-slate-200 overflow-hidden border-b border-[#E2DFD7]">
                                    <img src="{{ $caseStudy->thumbnailUrl() }}" alt="{{ $caseStudy->title }}"
                                         width="1376" height="768" loading="lazy" decoding="async"
                                         class="w-full h-full object-cover">
                                </div>
                            @endif
                            <div class="p-6 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded bg-white border border-[#D6D3C9] font-mono text-[11px] font-semibold text-[#14181F]">{{ $caseStudy->project_code }}</span>
                                    <span class="px-2 py-0.5 rounded border text-[11px] font-semibold {{ $caseStudy->statusBadgeClass() }}">{{ $caseStudy->statusLabel() }}</span>
                                </div>
                                <div>
                                    <h3 class="font-serif text-xl font-bold text-[#14181F]">{{ $caseStudy->title }}</h3>
                                    <p class="text-xs text-slate-500 mt-1">{{ $caseStudy->location }} &middot; {{ $caseStudy->responsible_agency }}</p>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                                    <div class="p-3 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7]">
                                        <div class="text-slate-500">Progres Fisik</div>
                                        <div class="font-mono text-base font-bold text-[#0F2D52] mt-0.5">{{ $caseStudy->physical_progress }}%</div>
                                    </div>
                                    <div class="p-3 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7]">
                                        <div class="text-slate-500">Serapan Dana</div>
                                        <div class="font-mono text-base font-bold text-amber-800 mt-0.5">{{ $caseStudy->financial_progress }}%</div>
                                    </div>
                                    <div class="p-3 rounded-lg bg-[#F8F7F4] border border-[#E2DFD7]">
                                        <div class="text-slate-500">Aduan Terkait</div>
                                        <div class="font-mono text-base font-bold text-[#14181F] mt-0.5">{{ $caseStudy->reports_count }} tiket</div>
                                    </div>
                                </div>

                                @if ($caseStudy->hasBudgetAnomaly())
                                    <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-900">
                                        <strong>Deviasi terdeteksi:</strong> serapan keuangan {{ $caseStudy->financial_progress }}% mendahului progres fisik {{ $caseStudy->physical_progress }}% sebesar {{ $caseStudy->budgetVarianceGap() }} poin—memicu pemeriksaan prioritas.
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <a href="{{ route('proyek.show', $caseStudy->slug) }}"
                                       class="inline-flex min-h-10 items-center px-4 py-2 rounded-lg bg-[#0F2D52] text-white text-xs font-semibold hover:bg-[#163D6E] transition">
                                        Buka Detail Proyek
                                    </a>
                                    <a href="{{ route('laporan.index') }}"
                                       class="inline-flex min-h-10 items-center px-4 py-2 rounded-lg bg-white border border-[#D6D3C9] text-[#14181F] text-xs font-semibold hover:border-[#0F2D52] transition">
                                        Lihat Tiket Warga
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="editorial-card p-6 space-y-3">
                            <h3 class="font-serif text-lg font-bold text-[#14181F]">Alur studi kasus</h3>
                            <ol class="text-sm text-slate-600 space-y-2 list-decimal list-inside">
                                <li>Warga mengirim laporan dengan bukti foto dan lokasi.</li>
                                <li>Tiket mendapat kode unik dan target SLA otomatis.</li>
                                <li>Petugas menindaklanjuti; warga mengonfirmasi hasil.</li>
                                <li>Seluruh keputusan tercatat dalam rantai audit SHA-256.</li>
                            </ol>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <!-- SDG 16 & Roadmap -->
    <section class="border-b border-[#E2DFD7] bg-[#EFECE4]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <div class="lg:col-span-5 space-y-4">
                    <div class="text-[11px] font-mono uppercase text-[#0F2D52] font-semibold">Kesesuaian SDG 16</div>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#14181F]">Kelembagaan yang efektif, akuntabel, dan terbuka</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        Sub-Tema 1 — Smart Governance &amp; Public Service menekankan transparansi, akuntabilitas, dan efisiensi pelayanan publik. LOKAPANTAU menerjemahkannya menjadi mekanisme teknis yang dapat diuji, bukan sekadar pernyataan.
                    </p>
                    <div class="p-4 rounded-xl bg-white border border-[#E2DFD7] text-xs text-slate-600 leading-relaxed">
                        <strong class="text-[#14181F]">Framing yang jujur:</strong> Pilot Semarang, arsitektur siap direplikasi nasional. Kami tidak mengklaim cakupan nasional sebelum ada integrasi data daerah.
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-4 rounded-xl bg-white border border-[#E2DFD7]">
                            <div class="font-mono text-[11px] font-bold text-[#0F2D52]">SDG 16.6</div>
                            <div class="text-sm font-semibold text-[#14181F] mt-1">Institusi yang akuntabel</div>
                            <p class="text-xs text-slate-600 mt-1">Dual control petugas–auditor dan jejak audit yang tidak dapat disunting diam-diam.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-[#E2DFD7]">
                            <div class="font-mono text-[11px] font-bold text-[#0F2D52]">SDG 16.10</div>
                            <div class="text-sm font-semibold text-[#14181F] mt-1">Akses informasi publik</div>
                            <p class="text-xs text-slate-600 mt-1">Data proyek, laporan, dan API publik tanpa data pribadi yang sensitif.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-[#E2DFD7]">
                            <div class="font-mono text-[11px] font-bold text-[#0F2D52]">SDG 16.7</div>
                            <div class="text-sm font-semibold text-[#14181F] mt-1">Partisipasi warga</div>
                            <p class="text-xs text-slate-600 mt-1">Pelapor menentukan sendiri apakah perbaikan di lapangan sudah sesuai.</p>
                        </div>
                    </div>

                    <div class="editorial-card p-5 space-y-3">
                        <div class="font-bold text-[#14181F]">Peta jalan: dari pilot daerah menuju layanan nasional</div>
                        <ol class="space-y-3 text-sm text-slate-600">
                            <li class="flex gap-3">
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#0F2D52] text-white h-fit">Tahap 1</span>
                                <span><strong class="text-[#14181F]">Pilot Semarang.</strong> Validasi alur proyek, aduan SLA, dual control, dan audit rantai hash pada satu wilayah.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#0F2D52] text-white h-fit">Tahap 2</span>
                                <span><strong class="text-[#14181F]">Replikasi daerah.</strong> Entitas wilayah dan instansi, admin daerah dengan data scoping, serta verifikasi akun berjenjang.</span>
                            </li>
                            <li class="flex gap-3">
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-[#0F2D52] text-white h-fit">Tahap 3</span>
                                <span><strong class="text-[#14181F]">Koordinasi pusat.</strong> Admin pusat memantau agregat nasional, eskalasi SLA lintas wilayah, integrasi open API dan pengadaan publik.</span>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="p-6 sm:p-8 rounded-2xl bg-[#0F2D52] text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-2xl space-y-2">
                    <div class="text-[11px] font-mono text-amber-200 font-semibold">Coba sendiri alurnya</div>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold leading-tight">Masuk sebagai warga, petugas, auditor, atau admin.</h2>
                    <p class="text-sm text-slate-200 leading-relaxed">
                        Ikuti satu aduan dari dikirim warga sampai ditutup dengan konfirmasi pelapor, lalu verifikasi rantai audit SHA-256 di halaman Audit Trail.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('proyek.index') }}"
                       class="inline-flex min-h-11 items-center whitespace-nowrap px-5 py-3 rounded-lg bg-white text-[#0F2D52] font-semibold text-sm hover:bg-slate-100 transition">
                        Mulai dari Proyek
                    </a>
                    <a href="{{ route('laporan.create') }}"
                       class="inline-flex min-h-11 items-center whitespace-nowrap px-5 py-3 rounded-lg bg-[#173B68] border border-white/20 text-white font-semibold text-sm hover:bg-[#1E4A80] transition">
                        Kirim Aduan
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
