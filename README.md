# LOKAPANTAU — Platform Transparansi Anggaran, Pengawasan Proyek Publik, dan Layanan Pengaduan Berbasis SLA & Audit SHA-256

Dikembangkan untuk **Web Application Competition TECHCOMFEST 2027** (UKM Polytechnic Computer Club, Politeknik Negeri Semarang) — **Sub-Tema 1: Smart Governance & Public Service** (*SDG 16: Peace, Justice, and Strong Institutions*).

## Fitur Utama (Closed-Loop Governance)
1. **Portal Transparansi Anggaran & Deteksi Anomali (`PublicProject` & `ProjectMilestone`):**
   - Membandingkan realisasi serapan keuangan terhadap progres fisik lapangan.
   - Menandai otomatis proyek berisiko tinggi apabila serapan dana mendahului progres fisik sebesar `>= 15%`.
2. **Pelacak Pengaduan Warga Berbasis SLA (`CitizenReport`):**
   - Perhitungan SLA otomatis: `Kritikal` (24 jam), `Tinggi` (72 jam), dan `Normal` (168 jam / 7 hari).
   - Indikator terbuka `On-Track`, `Mendekati Tenggat`, dan `Overdue`, serta dukungan warga (*upvote*).
3. **Verifikasi Partisipatif Dua Arah (*Citizen Sign-Off*):**
   - Petugas tidak dapat menutup tiket secara sepihak. Tiket berpindah ke status `Menunggu Konfirmasi Warga` agar pelapor memverifikasi hasil lapangan (`Sesuai — Tutup Tiket` atau `Belum Sesuai — Minta Revisi`).
4. **Tamper-Evident Audit Trail (Rantai Hash SHA-256 — `App\Services\AuditChainService`):**
   - Setiap aksi penting dirangkai dalam ledger `audit_logs` dengan `prev_hash` -> `current_hash` SHA-256.
   - Halaman `/audit-trail` menyediakan verifikasi kriptografis menyeluruh dari blok Genesis `#1` hingga blok terkini serta ekspor CSV.

## Tech Stack
- **Framework:** Laravel 12 (PHP 8.2+)
- **Database:** MySQL / MariaDB (XAMPP `127.0.0.1:3306`, database `lokapantau`)
- **Frontend:** Blade + Tailwind CSS v4 + Alpine.js + Chart.js (dibundel via Vite, 100% kustom tanpa template)

## Menjalankan Aplikasi di Lokal (XAMPP)
1. Pastikan modul **MySQL** di XAMPP Control Panel sedang berjalan (`127.0.0.1:3306`, user `root`, password kosong).
2. Database `lokapantau` sudah dibuat, dimigrasi, dan diisi data awal (*seeded*). Jika ingin mengulang data awal:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. Jalankan server melalui double-click `start-lokapantau.bat` atau jalankan perintah:
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```
4. Buka `http://127.0.0.1:8000` di browser.

## Akun Demo (Bisa Juga 1-Klik dari Bilah Atas)
- **Warga Pelapor:** `warga@lokapantau.id` / `password123`
- **Petugas Instansi (Dinas PU):** `petugas@lokapantau.id` / `password123`
- **Auditor Inspektorat:** `auditor@lokapantau.id` / `password123`
- **Administrator Sistem:** `admin@lokapantau.id` / `password123`

### Alur Registrasi
1. `/daftar` — username, email, password, dan lokasi GPS.
2. Verifikasi email (mailer `log`; tautan demo tampil di halaman verifikasi).
3. `/lengkapi-profil` — pilih role; warga wajib mengisi **KK dan NIK**, petugas/auditor wajib mengisi instansi, NIP, unit kerja.
4. Warga langsung aktif; petugas/auditor menunggu persetujuan admin di `/admin/pendaftar`.
