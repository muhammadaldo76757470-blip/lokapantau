# Panduan Singkat Dewan Juri — LOKAPANTAU

**Sub-Tema 1: Smart Governance & Public Service** · *SDG 16: Peace, Justice, and Strong Institutions*
**Tautan aplikasi:** `https://<URL-HOSTING-ANDA>` · **Repositori:** `https://github.com/<akun>/<repo>`

LOKAPANTAU menghubungkan transparansi anggaran proyek publik, pengaduan warga berbasis SLA, verifikasi dua arah warga, dan catatan audit SHA-256 dalam satu alur kerja. Data yang tampil adalah **data simulasi Pilot Semarang** untuk demonstrasi alur dan evaluasi teknis.

---

## 1. Akun Demo
Jika `APP_DEMO_LOGIN=true` aktif di hosting, gunakan tombol **Ganti Peran Demo** di bilah paling atas untuk berpindah peran dalam satu klik. Kata sandi semua akun demo: `password123`.

| Peran | Email | Kewenangan utama |
|---|---|---|
| Warga | `warga@lokapantau.id` | Membuat laporan, mendukung laporan lain (kecuali milik sendiri), konfirmasi hasil perbaikan |
| Petugas Instansi (Dinas PU) | `petugas@lokapantau.id` | Menindaklanjuti tiket aduan, memperbarui progres fisik & serapan anggaran proyek |
| Auditor Inspektorat | `auditor@lokapantau.id` | Mengesahkan/memverifikasi progres proyek, mengakses ledger audit |
| Administrator | `admin@lokapantau.id` | Menyetujui/menolak pendaftaran akun petugas & auditor |

---

## 2. Alur Uji Cepat (5 Menit)

| # | Peran | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| 1 | Publik | Buka beranda `/` lalu menu **Dampak** | Statistik proyek, grafik serapan vs fisik, peta, dan metrik dampak dari basis data tampil |
| 2 | Publik | Buka `/proyek` → pilih proyek Kaligawe | Terlihat deviasi serapan keuangan vs progres fisik (`Anomali Serapan`) dan milestone |
| 3 | Warga | **+ Kirim Aduan** → isi laporan + unggah foto → kirim | Mendapat kode tiket `LP-2026-...`, tenggat SLA otomatis, tiket masuk audit trail |
| 4 | Petugas | Buka tiket → **Tindak Lanjut** → kirim ke status *Menunggu Konfirmasi Warga* | Tiket berpindah status; petugas tidak bisa langsung menutup tiket |
| 5 | Warga (pelapor) | Buka tiket → **Sesuai — Tutup Tiket** | Tiket berstatus `Selesai & Terkonfirmasi`, event `CITIZEN_SIGN_OFF` tercatat |
| 6 | Petugas → Auditor | Di detail proyek: petugas perbarui progres, lalu auditor verifikasi | Pengesahan auditor ter-reset saat petugas update; auditor mengesahkan ulang; keduanya tercatat di audit |
| 7 | Auditor/Petugas/Admin | Buka `/audit-trail` → **Verifikasi Rantai** | Seluruh blok dari Genesis `#1` valid; tombol jangkar eksternal dan ekspor CSV tersedia |
| 8 | Publik | Buka `/api/proyek` dan `/api/laporan` | JSON read-only tanpa email, NIK, atau data pribadi warga |

Contoh tiket awal yang bisa dipakai:
- `LP-2026-0101` — status `diproses` (siap ditindaklanjuti petugas).
- `LP-2026-0102` — status `menunggu_konfirmasi_warga` (siap dikonfirmasi warga).
- `LP-2026-0104` — status `selesai` (contoh tiket tertutup dengan rating 5/5).

---

## 3. Fitur yang Dapat Diverifikasi

- **Deteksi anomali anggaran:** proyek ditandai bila `financial_progress - physical_progress >= 15%`.
- **SLA pengaduan:** Kritikal 24 jam, Tinggi 72 jam, Normal 168 jam; indikator *On-Track*, *Mendekati Tenggat*, *Overdue*.
- **State machine tiket:** transisi status ilegal ditolak; penutupan hanya oleh pelapor.
- **Pengingat SLA otomatis:** `php artisan sla:remind` (uji `--dry-run`), dijadwalkan tiap jam; tidak mengirim ulang untuk tiket yang sama.
- **Dual control proyek:** pemisahan kewenangan petugas (update progres) dan auditor (pengesahan).
- **Audit trail v2:** hash SHA-256 merangkai aktor, aksi, ringkasan, dan waktu; jangkar `head.json` di luar database mendeteksi pemotongan blok terakhir.
- **Privasi:** NIK/KK/NIP terenkripsi di database; laporan anonim tidak pernah menampilkan nama pelapor; gambar sanitasi ulang (EXIF/GPS hilang, maks 2000px); API publik hanya mengekspos field aman.
- **Keamanan aplikasi:** proteksi route audit, throttle login/registrasi/aksi laporan, header keamanan dasar, guard login demo via env.
- **Akuntabilitas akun:** registrasi warga/instansi dengan verifikasi email dan persetujuan admin untuk petugas/auditor, semuanya tercatat di ledger.

---

## 4. Bukti Teknis untuk Juri

Repositori GitHub memuat kode lengkap dan `.github/workflows/tests.yml` yang menjalankan:

```bash
composer test          # php artisan test --compact
composer analyse       # PHPStan/Larastan level 5
composer format:test   # Laravel Pint
```

Cakupan pengujian otomatis mencakup: integritas rantai audit & jangkar eksternal, state machine & lifecycle laporan, persetujuan akun, verifikasi email, throttle login, guard demo login, enkripsi PII, sanitasi unggahan, governance proyek, pengingat SLA, API publik, dan query portabel MySQL/SQLite.

Contoh pemeriksaan API:

```bash
curl https://<URL-HOSTING-ANDA>/api/proyek
curl https://<URL-HOSTING-ANDA>/api/proyek/revitalisasi-drainase-pompa-banjir-kaligawe
curl https://<URL-HOSTING-ANDA>/api/laporan
```

---

## 5. Peta Halaman
- `/` — ringkasan nasional pilot, statistik, grafik, peta, dan tiket terbaru.
- `/dampak` — dampak & studi kasus, keterkaitan SDG 16, dan peta jalan nasional.
- `/proyek` & `/proyek/{slug}` — daftar/detail proyek, anomali, milestone, panel update petugas dan verifikasi auditor.
- `/laporan`, `/laporan/buat`, `/laporan/{kode}` — daftar, formulir, dan pelacakan tiket SLA.
- `/audit-trail` — verifikasi SHA-256, jangkar eksternal, ekspor CSV, dan cetak laporan (staf tata kelola).
- `/dashboard` — pusat kendali sesuai peran.
- `/admin/pendaftar` — persetujuan akun petugas/auditor (admin).
- `/up` — health check.

---

## 6. Catatan Jujur & Keterbatasan
- **Cakupan:** saat ini masih pilot satu wilayah (Kota Semarang) dengan data simulasi. Arsitektur dirancang siap direplikasi nasional melalui penambahan entitas wilayah/instansi dan admin berjenjang (lihat `/dampak`).
- **Email:** mailer lokal memakai `log`; pada hosting dapat diatur SMTP agar notifikasi SLA terkirim nyata.
- **Login demo:** saat `APP_DEMO_LOGIN=true`, akun demo terbuka untuk siapa pun. Ini disengaja untuk penilaian; data dapat direset oleh pengelola.
- **GPS pendaftaran:** bila izin lokasi browser ditolak, tersedia tombol **Gunakan Lokasi Default** agar pendaftaran tetap dapat diuji.

---

## 7. FAQ Singkat
**Mengapa petugas tidak bisa menutup tiket sendiri?**
Karena tiket harus dikonfirmasi pelapor (*citizen sign-off*) agar tidak ada penutupan sepihak.

**Bagaimana auditor tahu progres proyek tidak dicatat satu pihak?**
Petugas hanya memperbarui progres; auditor mengesahkan. Setiap pembaruan petugas mereset pengesahan sebelumnya dan semuanya masuk rantai audit.

**Apa yang terjadi jika blok audit dihapus dari database?**
Verifikasi akan gagal atau mendeteksi rantai lebih pendek dari jangkar eksternal `head.json`.

**Apakah data pribadi warga terlihat publik?**
Tidak. NIK/KK/NIP dienkripsi, laporan anonim menyembunyikan nama, dan API publik tidak mengembalikan field pribadi.
