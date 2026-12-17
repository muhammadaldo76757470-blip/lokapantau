# Deploy LOKAPANTAU ke Hosting Murah Tanpa SSH (AnymHost Elite 3 GB)

Panduan ini untuk paket **Hosting Murah** AnymHost dengan spesifikasi **1 Domain, 3 GB NVMe Storage, Unlimited Bandwidth/Subdomain/Email** (paket *Elite*, ±Rp10.000/bulan; promo 3 bulan). Paket ini **tidak memiliki SSH, Composer, Git, Node.js, maupun Cron Jobs** (sesuai FAQ AnymHost), tetapi LOKAPANTAU tetap bisa berjalan penuh dengan penyesuaian berikut:

- **Tanpa `storage:link`** — disk `public` kini menyimpan unggahan langsung ke `public/storage` (otomatis ada di semua hosting). Bukti laporan bawaan sudah disertakan di folder tersebut.
- **Tanpa cron cPanel** — pengingat SLA dipicu lewat endpoint ber-token `/cron/sla-remind/{token}` dari cron eksternal gratis (mis. cron-job.org) tiap jam.
- **Tanpa `audit:anchor`** — jangkar `storage/app/private/audit-anchors/head.json` otomatis diperbarui setiap ada aktivitas audit baru. File jangkar awal ikut disertakan di paket.
- **Tanpa `composer install`/`npm run build` di server** — semua dependensi produksi (`vendor/`) dan aset (`public/build/`) sudah dibundel dari komputer lokal.

> Jika Anda memakai **Developer Hosting** (SSH + Cron), ikuti `docs/DEPLOYMENT.md` seperti biasa.

## 1. Berkas Paket yang Disiapkan dari Lokal

Jalankan dari komputer pengembang (PowerShell, di root proyek):

```powershell
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Lalu siapkan folder unggah yang berisi:
- seluruh kode proyek + `vendor/` produksi + `public/build/`
- **tanpa** `.env`, `.git/`, `node_modules/`, `tests/`
- salinan isi `storage/app/public/*` ke `public/storage/*` (foto bukti bawaan; di lokal `public/storage` adalah junction, di hosting harus berupa folder biasa)
- `storage/app/private/audit-anchors/head.json` hasil `php artisan audit:anchor` (jadikan juga salinan cadangan `head.seed.json`)
- file `.htaccess` di root proyek (lihat langkah 3)
- dump database ke `lokapantau-database.sql`:

```powershell
& 'C:\xampp\mysql\bin\mysqldump.exe' -h 127.0.0.1 -u root --default-character-set=utf8mb4 --add-drop-table --skip-add-locks lokapantau > lokapantau-database.sql
```

Jika tersedia, paket siap unggah sudah dibuat di folder `deploy/` (tidak di-commit ke Git):
- `deploy/lokapantau-hosting.zip`
- `deploy/lokapantau-database.sql`
- `deploy/anchor-head.json` (jangkar awal untuk reset data)
- `deploy/env-hosting.example`

## 2. Buat Database di cPanel
1. Masuk cPanel → **MySQL® Databases**.
2. Buat database (mis. `user_lokapantau`) dan user database + kata sandi kuat.
3. Tambahkan user ke database dengan **ALL PRIVILEGES**.
4. Catat: nama database, nama user, dan kata sandi untuk `.env`.

## 3. Unggah dan Ekstrak Berkas
1. cPanel → **File Manager** → buka `public_html` (aktifkan *Show Hidden Files* di Settings).
2. Hapus `index.html`/`default.php` bawaan bila ada.
3. Unggah `lokapantau-hosting.zip` lalu klik kanan → **Extract** ke `public_html`.
4. Pastikan file **`.htaccess`** ada di `public_html` (root). Isinya mengarahkan semua permintaan ke folder `public/`:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

> Jika cPanel Anda mengizinkan document root domain diubah ke `public/` (menu **Domains**), itu lebih aman; file `.htaccess` root boleh diabaikan.

5. Pastikan folder berikut dapat ditulis (File Manager → Permissions): `storage` (755/775), `bootstrap/cache` (755/775).

## 4. Buat `.env`
1. Di `public_html`, salin `env-hosting.example` dari paket menjadi `.env` (File Manager → aktifkan *Show Hidden Files*).
2. `env-hosting.example` sudah berisi `APP_KEY` dan `SCHEDULER_TOKEN` unik untuk paket ini. Anda cukup mengubah `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (dan `MAIL_FROM_ADDRESS` bila mau). Nilai lengkapnya seperti berikut:

```dotenv
APP_NAME="LOKAPANTAU"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...            # hasil `php artisan key:generate --show` di lokal
APP_URL=https://domain-anda
APP_TIMEZONE="Asia/Jakarta"
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_DEMO_LOGIN=true
TRUSTED_PROXIES=*

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=user_lokapantau
DB_USERNAME=user_lokapantau
DB_PASSWORD=kata-sandi-db-anda

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log               # opsional: isi SMTP bila ingin email SLA benar-benar terkirim

SCHEDULER_TOKEN=isidenganstringacakpanjangminimal40karakter
```

- `APP_KEY` harus dibuat di lokal: `php artisan key:generate --show` (salin seluruh baris `base64:...`).
- `SCHEDULER_TOKEN`: buat string acak panjang, mis. `php -r "echo bin2hex(random_bytes(24));"`. Jangan dibagikan.
- Jika hosting tidak memakai Cloudflare/proxy, `TRUSTED_PROXIES=*` tetap aman untuk HTTPS cookie di shared hosting.

## 5. Impor Database
1. cPanel → **phpMyAdmin** → pilih database yang dibuat pada langkah 2.
2. Tab **Import** → pilih `lokapantau-database.sql` → **Go**.
3. Pastikan muncul pesan sukses dan tabel `public_projects`, `citizen_reports`, `audit_logs`, `users` berisi data (6 proyek, 6 laporan, akun demo).
4. SQL sudah memuat `DROP TABLE IF EXISTS`, sehingga bisa diimpor ulang untuk reset data kapan saja.

## 6. Atur Cron Eksternal untuk Pengingat SLA
Fitur `sla:remind` tetap berfungsi tanpa cron cPanel:
1. Daftar layanan cron gratis seperti **cron-job.org** (atau pakai Cron Jobs cPanel bila ternyata tersedia).
2. Buat job baru:
   - **URL:** `https://domain-anda/cron/sla-remind/SCHEDULER_TOKEN`
   - **Jadwal:** tiap 1 jam (atau tiap 30 menit)
   - Method: `GET`
3. Uji dulu di browser: URL di atas harus menampilkan teks seperti `Tidak ada tiket yang perlu diingatkan.` atau `Pengingat SLA terkirim ...`.
4. Jangan pernah membagikan URL ber-token ini; bila bocor, ganti `SCHEDULER_TOKEN` di `.env` dan URL cron.

## 7. Smoke Test
Buka di browser:
1. `https://domain-anda/up` → 200 (aplikasi hidup).
2. `https://domain-anda/` → beranda tampil lengkap dengan gambar proyek (WebP), grafik, dan peta.
3. `https://domain-anda/dampak` → halaman Dampak & Studi Kasus.
4. `https://domain-anda/masuk` → tombol **Ganti Peran Demo** tampil; coba login warga/petugas/auditor.
5. Warga: buat laporan baru **dengan foto** → foto harus tampil setelah tiket terkirim (bukti disk `public` sudah tanpa symlink).
6. `/audit-trail` (sebagai auditor/admin) → klik **Verifikasi Rantai** → seluruh blok valid dan jangkar eksternal aktif.
7. `https://domain-anda/api/proyek` dan `/api/laporan` → JSON tanpa data pribadi.
8. Buka URL acak → halaman 404 kustom.
9. Uji URL cron SLA di browser (langkah 6).

## 8. Reset Data Bersih Sebelum Penilaian
Karena tidak ada SSH/Artisan di hosting murah:
1. Impor ulang `lokapantau-database.sql` melalui phpMyAdmin (database kembali ke kondisi awal: 6 proyek, 6 laporan, audit #1–#17).
2. Ganti `storage/app/private/audit-anchors/head.json` dengan `anchor-head.json` dari paket (seq #17) — caranya unggah file lalu timpa via File Manager. Jika tidak, jangkar dari aktivitas sebelumnya (mis. seq #23) akan membuat verifikasi mendeteksi rantai lebih pendek.
3. Hapus file sesi lama bila perlu (opsional): kosongkan `storage/framework/sessions/*` dan `storage/framework/views/*`.
4. Sebaiknya lakukan reset beberapa jam sebelum penilaian, lalu hindari login/aksi uji yang tidak perlu setelahnya.

## 9. Keterbatasan yang Perlu Diketahui (Jujur)
- Tidak ada SSH/Artisan: perubahan konfigurasi/view dilakukan dengan mengunggah ulang file; cache config/route tidak diperlukan.
- `MAIL_MAILER=log`: notifikasi SLA "terkirim" ke log, bukan ke kotak surat. Untuk email sungguhan, isi kredensial SMTP di `.env`.
- Scheduler hanya berjalan bila cron eksternal aktif; tanpa itu pengingat email tidak terkirim, tetapi indikator SLA di halaman tiket tetap berfungsi penuh (dihitung real-time dari database).
- Tidak ada queue worker; aplikasi memakai `QUEUE_CONNECTION=sync` sehingga semua proses berjalan langsung.

## 10. Troubleshooting Cepat
- **403/500 setelah ekstrak:** pastikan `storage/` dan `bootstrap/cache/` writable, `.env` ada di root, dan `.htaccess` root tidak hilang.
- **Aset/CSS tidak tampil:** pastikan folder `public/build/` hasil ekstrak lengkap dan `APP_URL` sudah `https://domain-anda`.
- **Gambar bukti tidak muncul:** pastikan folder `public/storage/reports/...` ikut terunggah dan dapat dibaca (655/755).
- **Error database:** periksa `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan pastikan user sudah diberi ALL PRIVILEGES.
- **403/daftar file muncul saat buka `/`:** pastikan `.htaccess` root berisi aturan rewrite ke `public/` dan tidak ada `index.html` bawaan hosting yang menimpa direktori. Entry point Laravel ada di `public/index.php`.
- **Reset membuat audit error:** lakukan langkah 8 nomor 2 (timpa `head.json` dengan anchor awal).
