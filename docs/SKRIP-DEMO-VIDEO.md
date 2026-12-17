# Skrip Video Demo LOKAPANTAU (4–5 Menit)

Target durasi: **4 menit 45 detik**. Format 16:9, resolusi minimal 1280×720 (disarankan 1080p), narasi bahasa Indonesia, sertakan subtitle/caption bila memungkinkan.

## Persiapan Sebelum Merekam
1. Reset data bersih: `php artisan migrate:fresh --seed --force` lalu `php artisan audit:anchor`.
2. Bangun aset terbaru: `npm run build`; pastikan `APP_DEMO_LOGIN=true` di `.env` dan `APP_URL` benar.
3. Buka browser mode incognito, zoom 100–110%, tutup tab/notifikasi lain, jangan menampilkan file `.env` atau terminal berisi kredensial.
4. Siapkan dua jendela: aplikasi di hosting (atau `php artisan serve`) dan editor kode untuk cuplikan singkat `AuditChainService` / `CitizenReport`.
5. Rekam dalam satu atau beberapa take; gunakan kursor yang jelas dan jeda singkat di setiap klik.

---

## 0:00–0:30 — Masalah & Relevansi SDG 16
**Visual:** Beranda LOKAPANTAU bagian hero, perlahan scroll ke statistik pagu, anomali, kepatuhan SLA, dan grafik serapan vs progres fisik.

**Narasi:**
> "Publik sering hanya menerima dokumen anggaran yang sulit dibandingkan dengan kondisi lapangan. Warga tidak tahu kapan aduannya ditindaklanjuti, sementara catatan audit mudah diubah tanpa jejak. LOKAPANTAU menjawab masalah ini untuk mendukung SDG 16: tata kelola yang transparan, akuntabel, dan partisipatif. Ini pilot Kota Semarang, dengan arsitektur yang siap direplikasi nasional."

**On-screen text:** `LOKAPANTAU · Smart Governance & Public Service · SDG 16`

---

## 0:30–0:55 — Solusi & Arsitektur
**Visual:** Buka `/dampak`, tunjukkan bagian "Empat mekanisme yang saling mengunci" dan kartu metrik. Sesaat tampilkan diagram/editor komponen utama (Laravel 12, Blade + Tailwind, MySQL, SHA-256).

**Narasi:**
> "LOKAPANTAU adalah aplikasi Laravel 12 dengan tiga pilar. Pertama, transparansi anggaran dan deteksi anomali serapan. Kedua, pengaduan warga berbasis SLA dengan verifikasi dua arah. Ketiga, ledger audit SHA-256 yang dapat diverifikasi siapa saja. Semua peran memiliki kewenangan terbatas dan setiap perubahan meninggalkan jejak."

---

## 0:55–1:45 — Demo Warga: Lapor & Pantau SLA
**Visual:**
1. Buka `/proyek/revitalisasi-drainase-pompa-banjir-kaligawe`, sorot panel **Anomali Serapan** (keuangan mendahului fisik).
2. Klik **+ Kirim Aduan**, isi formulir singkat, unggah foto, kirim.
3. Tampilkan halaman tiket baru: kode `LP-...`, tenggat SLA, status *On-Track*.

**Narasi:**
> "Di halaman proyek, LOKAPANTAU membandingkan serapan dana dengan progres fisik. Kalau selisihnya lima belas poin atau lebih, proyek otomatis ditandai perlu atensi. Sekarang saya masuk sebagai warga dan mengirim aduan. Warga cukup mengisi judul, lokasi, deskripsi, dan bukti foto. Sistem membuat kode tiket, menghitung tenggat SLA sesuai prioritas—24 jam, 72 jam, atau 7 hari—dan mencatatnya di rantai audit."

---

## 1:45–2:30 — Demo Petugas: Tindak Lanjut
**Visual:**
1. Gunakan tombol **Ganti Peran Demo: Petugas PU** di bilah atas.
2. Buka `/dashboard`, tampilkan tiket `LP-2026-0101` atau tiket baru, klik **Tindak Lanjut**.
3. Pilih aksi kirim ke **Menunggu Konfirmasi Warga** (bukan langsung selesai), isi catatan, kirim.
4. Tampilkan status baru dan pesan bahwa tiket menunggu konfirmasi pelapor.

**Narasi:**
> "Petugas Dinas PU melihat antrean tiket sesuai SLA. Saat menindaklanjuti, petugas tidak bisa menutup tiket sepihak. Sistem memindahkan tiket ke status Menunggu Konfirmasi Warga dan meminta bukti penyelesaian. Transisi status ilegal ditolak oleh state machine, sehingga alur kerja tetap konsisten."

---

## 2:30–2:55 — Demo Warga: Konfirmasi Dua Arah
**Visual:** Ganti peran ke **Warga**, buka tiket `LP-2026-0102` (atau tiket yang baru ditindaklanjuti), isi rating dan catatan, klik **Sesuai — Tutup Tiket**. Tampilkan status `Selesai & Terkonfirmasi`.

**Narasi:**
> "Di sini letak pembedanya: hanya pelapor yang dapat menutup tiket. Setelah memeriksa kondisi lapangan, warga menyatakan sesuai atau meminta revisi. Keputusan warga ikut tercatat dalam ledger audit, lengkap dengan rating dan catatannya."

---

## 2:55–3:30 — Demo Petugas & Auditor: Dual Control Proyek
**Visual:**
1. Sebagai **Petugas PU**, buka detail proyek, perbarui progres fisik/serapan, simpan. Sorot bahwa status pengesahan auditor ter-reset.
2. Ganti ke **Auditor**, buka detail proyek yang sama, klik **Verifikasi / Sahkan Progres**. Tampilkan badge pengesahan dan nama auditor.

**Narasi:**
> "Untuk proyek, ada pemisahan tugas. Petugas memperbarui progres dan serapan anggaran, tetapi setiap pembaruan mereset pengesahan sebelumnya. Auditor Inspektorat yang berwenang mengesahkan. Dua tindakan berbeda, dua jejak audit berbeda, sehingga laporan progres sulit dimanipulasi satu pihak."

---

## 3:30–4:10 — Audit Trail SHA-256, API & Keamanan
**Visual:**
1. Buka `/audit-trail`, tunjukkan blok-blok terbaru yang memuat aksi tadi.
2. Klik **Verifikasi Rantai**, tampilkan hasil seluruh blok valid, info jangkar eksternal, dan tombol ekspor CSV/cetak.
3. Buka tab baru `/api/proyek` dan `/api/laporan` (JSON), sorot bahwa tidak ada email/NIK.
4. Cuplikan singkat kode `computeHash` atau `CitizenReport::TRANSITIONS` di editor.

**Narasi:**
> "Setiap aksi penting—termasuk login, verifikasi proyek, dan keputusan warga—dirangkai dengan hash SHA-256. Verifikasi berjalan dari blok Genesis sampai blok terakhir. Ada juga jangkar eksternal di file head.json di luar database; kalau blok terakhir dihapus, rantai akan terdeteksi lebih pendek dari jangkar. Data pribadi seperti NIK dan KK dienkripsi, foto bukti disanitasi dari EXIF/GPS, dan API publik hanya mengeluarkan field aman."

---

## 4:10–4:45 — Dampak & Penutup
**Visual:** Kembali ke `/dampak` bagian metrik, SDG 16, dan peta jalan. Akhiri dengan tampilan beranda dan logo LOKAPANTAU.

**Narasi:**
> "Dampaknya bukan hanya tampilan dashboard: ada alur yang memaksa transparansi terjadi, bukan sekadar dijanjikan. Petugas tidak bisa menutup aduan sepihak, auditor mengesahkan progres, warga ikut menentukan, dan publik bisa memverifikasi catatan audit. Rencana berikutnya adalah replikasi ke daerah lain dengan admin wilayah dan koordinasi pusat. LOKAPANTAU: pilot Semarang, arsitektur siap direplikasi nasional. Terima kasih."

**On-screen text:** `Proyek Publik · SLA Publik · Audit Terbuka`

---

## Checklist Akhir Sebelum Upload
- [ ] Durasi 4–5 menit, audio jelas, tidak ada data sensitif/notifikasi pribadi.
- [ ] Video menampilkan tautan hosting di awal atau deskripsi.
- [ ] Alur warga → petugas → warga → auditor → audit trail ditunjukkan utuh.
- [ ] Unggah ke Google Drive dengan akses **"Siapa saja yang memiliki link" (viewer)**.
- [ ] Tautan video, GitHub, dan hosting diisi di website Techcomfest sebelum **18 Desember 2026, 23.59 WIB**.
