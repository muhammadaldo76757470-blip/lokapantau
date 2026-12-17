# LOKAPANTAU — Platform Transparansi Anggaran, Pengawasan Proyek Publik, dan Layanan Pengaduan Berbasis SLA & Audit SHA-256

Dikembangkan untuk **Web Application Competition TECHCOMFEST 2027** (UKM Polytechnic Computer Club, Politeknik Negeri Semarang) — **Sub-Tema 1: Smart Governance & Public Service** (*SDG 16: Peace, Justice, and Strong Institutions*).

Framing proyek: **Pilot Semarang, arsitektur siap direplikasi nasional.** Data pada pilot ini merupakan data simulasi untuk demonstrasi alur dan evaluasi teknis.

## Fitur Utama (Closed-Loop Governance)
1. **Portal Transparansi Anggaran & Deteksi Anomali (`PublicProject` & `ProjectMilestone`):**
   - Membandingkan realisasi serapan keuangan terhadap progres fisik lapangan.
   - Menandai otomatis proyek berisiko tinggi apabila serapan dana mendahului progres fisik sebesar `>= 15%`.
2. **Pelacak Pengaduan Warga Berbasis SLA (`CitizenReport`):**
   - Perhitungan SLA otomatis: `Kritikal` (24 jam), `Tinggi` (72 jam), dan `Normal` (168 jam / 7 hari).
   - Indikator terbuka `On-Track`, `Mendekati Tenggat`, dan `Overdue`, serta dukungan warga (*upvote*) dengan perlindungan dari dukungan ganda/upvote diri sendiri.
3. **Verifikasi Partisipatif Dua Arah (*Citizen Sign-Off*):**
   - Petugas tidak dapat menutup tiket secara sepihak. Tiket berpindah ke status `Menunggu Konfirmasi Warga` agar pelapor memverifikasi hasil lapangan (`Sesuai — Tutup Tiket` atau `Belum Sesuai — Minta Revisi`).
4. **Tamper-Evident Audit Trail v2 (Rantai Hash SHA-256 — `App\Services\AuditChainService`):**
   - Setiap aksi penting (termasuk login dan registrasi) dirangkai dalam ledger `audit_logs` dengan `prev_hash` -> `current_hash` SHA-256 (hash v2 mencakup aktor dan ringkasan; blok v1 lama tetap terverifikasi).
   - Halaman `/audit-trail` menyediakan verifikasi kriptografis menyeluruh dari blok Genesis `#1` hingga blok terkini, ekspor CSV, cetak laporan resmi, serta **jangkar eksternal** (`storage/app/private/audit-anchors/head.json`) untuk mendeteksi pemotongan blok terakhir.
5. **Pemisahan Tugas & Verifikasi Dua Tahap Proyek:**
   - **Petugas Instansi** memperbarui progres fisik dan serapan anggaran; setiap pembaruan mereset pengesahan sebelumnya.
   - **Auditor Inspektorat** memverifikasi/mengesahkan progres proyek; kedua aksi tercatat di rantai audit.
6. **Pengingat SLA Otomatis (`php artisan sla:remind`):**
   - Mengirim notifikasi email ke petugas untuk tiket yang mendekati tenggat (`<= 18 jam`) atau sudah terlambat, tanpa mengirim ulang untuk tiket yang sama.
   - Dijadwalkan otomatis tiap jam melalui scheduler Laravel (`php artisan schedule:work` saat lokal). Gunakan `--dry-run` untuk simulasi.
7. **API Publik Read-Only (throttle 60/menit):**
   - `GET /api/proyek` — daftar proyek beserta metrik anomali (`budget_variance_gap`, `has_anomaly`).
   - `GET /api/proyek/{slug}` — detail proyek dan milestone.
   - `GET /api/laporan` — laporan warga dengan field publik yang aman (tanpa email, NIK, atau data pribadi lain).
8. **Halaman Dampak & Studi Kasus (`/dampak`):**
   - Menjelaskan masalah, solusi teknis, metrik dampak langsung dari basis data, studi kasus proyek, keterkaitan SDG 16, dan peta jalan nasional.
9. **Keamanan & Kepatuhan Privasi:**
   - NIK, KK, dan NIP dienkripsi di database; unggahan gambar melalui sanitasi re-encode JPEG (strip EXIF/GPS, resize maks 2000px).
   - Proteksi route audit trail, throttle login/registrasi/aksi laporan, guard login demo via `APP_DEMO_LOGIN`, state machine transisi status tiket, dan header keamanan dasar.
   - Pesan validasi, autentikasi, dan pagination berbahasa Indonesia (`lang/id`).

## Tech Stack
- **Framework:** Laravel 12 (PHP 8.2+)
- **Database:** MySQL / MariaDB (XAMPP `127.0.0.1:3306`, database `lokapantau`)
- **Frontend:** Blade + Tailwind CSS v4 + Alpine.js + Chart.js + Leaflet (dibundel via Vite, 100% kustom tanpa template)

## Menjalankan Aplikasi di Lokal (XAMPP)
1. Pastikan modul **MySQL** di XAMPP Control Panel sedang berjalan (`127.0.0.1:3306`, user `root`, password kosong).
2. Siapkan dependensi dan berkas lingkungan:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Buat database `lokapantau`, lalu isi data awal:
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan audit:anchor
   ```
4. Bangun aset frontend (wajib setelah mengubah CSS/JS/Blade):
   ```bash
   npm ci
   npm run build
   ```
5. Jalankan server melalui double-click `start-lokapantau.bat` atau:
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```
6. Buka `http://127.0.0.1:8000` di browser. Untuk menjalankan pengingat SLA otomatis saat lokal: `php artisan schedule:work`.

## Akun Demo (Bisa Juga 1-Klik dari Bilah Atas)
- **Warga Pelapor:** `warga@lokapantau.id` / `password123`
- **Petugas Instansi (Dinas PU):** `petugas@lokapantau.id` / `password123`
- **Auditor Inspektorat:** `auditor@lokapantau.id` / `password123`
- **Administrator Sistem:** `admin@lokapantau.id` / `password123`

Tombol login demo 1-klik aktif bila `APP_DEMO_LOGIN=true` (default lokal aktif; **wajib diset `true` di hosting** agar juri dapat mencoba seluruh peran).

### Alur Registrasi
1. `/daftar` — username, email, password, dan lokasi GPS (tersedia tombol **Gunakan Lokasi Default** bila izin lokasi tidak tersedia).
2. Verifikasi email (mailer `log`; tautan demo tampil di halaman verifikasi).
3. `/lengkapi-profil` — pilih role; warga wajib mengisi **KK dan NIK**, petugas/auditor wajib mengisi instansi, NIP, unit kerja.
4. Warga langsung aktif; petugas/auditor menunggu persetujuan admin di `/admin/pendaftar`.

## Contoh Pemakaian API Publik
```bash
curl http://127.0.0.1:8000/api/proyek
curl http://127.0.0.1:8000/api/proyek/{slug}
curl http://127.0.0.1:8000/api/laporan
```

## Kualitas & Pengujian
```bash
composer test          # php artisan test --compact
composer analyse       # PHPStan/Larastan level 5
composer format:test   # Laravel Pint --test
composer format        # rapikan kode dengan Pint
```
CI GitHub Actions (`.github/workflows/tests.yml`) menjalankan test suite, Pint, dan PHPStan pada setiap push/PR ke `main`.

## Dokumentasi
- **[docs/PANDUAN-JURI.md](docs/PANDUAN-JURI.md)** — panduan singkat untuk dewan juri: akun demo, alur uji 5 menit, bukti teknis, dan FAQ.
- **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** — checklist hosting produksi (env, build aset, migrasi, storage, cron scheduler, smoke test).
- **[docs/DEPLOY-HOSTING-MURAH.md](docs/DEPLOY-HOSTING-MURAH.md)** — panduan khusus hosting murah tanpa SSH/Composer/Cron (AnymHost Elite 3 GB): unggah paket siap pakai, impor database, cron SLA eksternal, dan reset data.
- **[docs/SKRIP-DEMO-VIDEO.md](docs/SKRIP-DEMO-VIDEO.md)** — struktur dan naskah video demo 4–5 menit sesuai kriteria penilaian.

## Catatan
- Semua data proyek dan laporan pada pilot ini adalah data simulasi Kota Semarang.
- Jika situs demo dibuka publik dengan `APP_DEMO_LOGIN=true`, siapa pun dapat masuk sebagai akun demo. Jalankan `php artisan migrate:fresh --seed --force` sebelum sesi penilaian untuk mengembalikan data bersih.
