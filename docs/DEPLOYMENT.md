# Checklist Deployment LOKAPANTAU

Panduan ini merangkum langkah minimum agar LOKAPANTAU berjalan stabil di hosting publik (shared hosting cPanel, VPS, maupun PaaS seperti Railway/Render).

## 1. Prasyarat Server
- PHP **8.2+** dengan ekstensi: `pdo_mysql`/`pdo_sqlite`, `mbstring`, `openssl`, `xml`, `curl`, `zip`, `gd`, `exif`, `fileinfo`.
- MySQL 8 / MariaDB (atau SQLite bila hosting tidak menyediakan MySQL).
- Node.js 20+ **hanya saat build aset** (di lokal/CI), tidak perlu di server produksi bila `public/build` ikut diunggah.
- Document root web diarahkan ke folder **`public/`** proyek.

## 2. Environment Produksi (`.env`)
Salin `.env.example`, lalu sesuaikan nilai berikut:

```dotenv
APP_NAME="LOKAPANTAU"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...            # php artisan key:generate
APP_URL=https://domain-anda
APP_TIMEZONE="Asia/Jakarta"
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

# Wajib true agar tombol login demo 1-klik tampil untuk juri
APP_DEMO_LOGIN=true

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=*

MAIL_MAILER=log               # atau SMTP bila ingin email SLA benar-benar terkirim
QUEUE_CONNECTION=sync         # notifikasi SLA dikirim langsung; tidak wajib queue worker
```

> Jika hosting berada di balik Cloudflare/reverse proxy, `TRUSTED_PROXIES=*` memastikan URL aset dan cookie memakai HTTPS. Bila server menerima trafik langsung tanpa proxy, isi dengan IP proxy saja atau `127.0.0.1`.

## 3. Build Aset Frontend
`public/build` di-*gitignore*. Sebelum mengunggah atau saat build di server:

```bash
npm ci
npm run build
```

Pastikan folder `public/build` berisi `manifest.json` dan aset terbaru.

## 4. Instalasi & Migrasi
```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan audit:anchor
```

Catatan:
- `storage:link` opsional: disk `public` sudah menulis langsung ke `public/storage` bila symlink belum dibuat. Pada hosting tanpa SSH, cukup unggah foto bukti bawaan ke `public/storage/`.
- `db:seed` mengisi 6 proyek, 6 laporan, akun demo, dan ledger audit awal beserta jangkar eksternal.
- Jangan menjalankan `db:seed` dua kali pada database yang sama (seeder tidak idempoten); gunakan `php artisan migrate:fresh --seed --force` untuk mengulang dari nol.
- `php artisan audit:anchor` membuat/memperbarui `storage/app/private/audit-anchors/head.json`.

## 5. Optimasi Produksi
```bash
php artisan optimize
```
Perintah ini melakukan `config:cache`, `route:cache`, dan `view:cache`. Setelah mengubah `.env` atau view di server, jalankan ulang `php artisan optimize` (atau `php artisan optimize:clear` lebih dulu).

## 6. Izin & Penyimpanan Persisten
Pastikan dapat ditulis oleh user web server:
- `storage/` (termasuk `storage/app/public` dan `storage/app/private/audit-anchors`)
- `bootstrap/cache/`

Penyimpanan harus **persisten** antar-deploy (bukan filesystem sementara). Jika `storage/app/private/audit-anchors` hilang saat redeploy, fitur jangkar eksternal tidak tersedia sampai `php artisan audit:anchor` dijalankan lagi. Jika database di-reset tetapi jangkar lama tertinggal, verifikasi rantai akan melaporkan anomali—hapus file `head.json` lama atau jalankan `php artisan audit:anchor` setelah seed.

## 7. Scheduler (Cron)
Tambahkan satu cron job agar pengingat SLA (`sla:remind`) berjalan tiap jam:

```cron
* * * * * cd /path/ke/lokapantau && php artisan schedule:run >> /dev/null 2>&1
```

Pada shared hosting cPanel, tambahkan melalui menu **Cron Jobs**.

Jika paket hosting **tidak menyediakan Cron Jobs/SSH** (mis. Hosting Murah AnymHost Elite 3 GB), gunakan endpoint token `GET https://domain-anda/cron/sla-remind/{SCHEDULER_TOKEN}` dari layanan cron eksternal (cron-job.org) tiap jam. Isi `SCHEDULER_TOKEN` acak panjang di `.env`. Panduan lengkap: **[docs/DEPLOY-HOSTING-MURAH.md](DEPLOY-HOSTING-MURAH.md)**.

## 8. Smoke Test Setelah Deploy
Lakukan pengecekan berikut dari browser/terminal:

```bash
curl -I https://domain-anda/up                      # harus 200
curl -I https://domain-anda/                         # harus 200, header keamanan ada
curl https://domain-anda/api/proyek                  # JSON data proyek
curl https://domain-anda/api/laporan                 # JSON tanpa data pribadi
```

Checklist manual:
1. Beranda menampilkan statistik, grafik, dan peta; gambar proyek termuat.
2. `/dampak` terbuka dan metrik tampil.
3. Tombol **Ganti Peran Demo** muncul di bilah atas; login 1-klik sebagai warga, petugas, auditor.
4. Warga mengirim aduan dengan foto → tiket muncul dengan kode `LP-...`.
5. Petugas menindaklanjuti → status `Menunggu Konfirmasi Warga`; warga menutup tiket.
6. Auditor memverifikasi progres proyek; petugas memperbarui progres (pengesahan ter-reset).
7. `/audit-trail` menampilkan rantai valid dan tombol verifikasi/jangkar berfungsi.
8. `php artisan sla:remind --dry-run` berjalan tanpa error.
9. Halaman 404 kustom tampil untuk URL acak.

## 9. Reset Data Sebelum Penilaian
Jika situs demo sempat diubah publik:

```bash
php artisan migrate:fresh --seed --force
php artisan audit:anchor
php artisan optimize:clear
```

Untuk produksi sungguhan (bukan demo lomba), set `APP_DEMO_LOGIN=false` dan ganti seluruh kata sandi akun demo.

## 10. Troubleshooting Cepat
- **500 / halaman putih:** periksa `storage/logs/laravel.log`, pastikan `APP_KEY` terisi dan folder `storage` writable.
- **Aset/CSS tidak termuat:** pastikan `public/build` ada dan `APP_URL` sesuai domain HTTPS; cek `public/storage` symlink.
- **Mixed content / redirect loop:** periksa `APP_URL`, `TRUSTED_PROXIES`, dan `SESSION_SECURE_COOKIE`.
- **419 saat submit form:** sesi kedaluwarsa; muat ulang halaman.
- **429 saat login:** throttle login 5 percobaan/menit; tunggu satu menit.
- **Gambar bukti gagal diunggah:** pastikan ekstensi PHP `gd` aktif dan `storage/app/public` writable.
