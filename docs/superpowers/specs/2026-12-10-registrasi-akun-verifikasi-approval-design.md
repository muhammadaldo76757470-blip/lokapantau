# Desain: Registrasi Akun Dua Tahap, Verifikasi Email & Persetujuan Admin

Tanggal: 2026-12-10
Status: Menunggu persetujuan
Pendekatan terpilih: **A — perluas tabel `users` + status akun + middleware**

## 1. Tujuan & Alasan

Pendaftaran saat ini hanya untuk warga dan role di-hardcode. Petugas/auditor
hanya bisa masuk lewat akun seed dan tombol demo. Yang dibutuhkan:

- Pendaftaran mandiri untuk **warga, petugas, dan auditor**.
- Tahap 1: email, username, password, lokasi GPS, lalu verifikasi email.
- Tahap 2 (wajib sebelum mengakses sistem): pilih role, dan untuk
  petugas/auditor isi **instansi, NIP, unit kerja**.
- Akun petugas/auditor baru aktif setelah **disetujui admin**.
- Warga aktif otomatis setelah email terverifikasi + tahap 2 selesai.
- Akun admin khusus: `admin@lokapantau.id` / `password123`.

## 2. Goals / Non-Goals / Anti-Goals

**Goals**
- Satu alur registrasi dengan dua tahap yang jelas dan tidak bisa dilewati.
- Verifikasi email benar-benar menggerbangi akses (bukan sekadar kolom kosong).
- Admin bisa melihat data pendaftar petugas/auditor dan approve/reject.
- Akun seed & demo login tetap berfungsi.
- Login bisa memakai email **atau** username.

**Non-goals**
- Reset password, 2FA, OAuth, dan manajemen profil lengkap.
- Reverse geocoding alamat dari koordinat (hanya simpan lat/lng).
- CRUD penuh semua user oleh admin (cukup daftar pending + approve/reject).
- Pengiriman email produksi (SMTP tetap di luar cakupan; default `log`).

**Anti-goals**
- Jangan sampai akun seed/demo terblokir middleware baru.
- Jangan mewajibkan approval admin untuk warga.
- Jangan membocorkan link verifikasi di produksi.
- Jangan menimpa perubahan lokal yang belum di-commit di working tree.

## 3. Constraints

- Laravel 12, Blade + Alpine.js + Tailwind, MySQL.
- `MAIL_MAILER=log`; link verifikasi harus tetap bisa dipakai saat demo.
- Tabel `users` sudah punya `nik`, `phone`, `role` enum, `agency_name`,
  `avatar_color`, `email_verified_at`.
- Banyak file sedang berstatus modified (belum di-commit). Implementasi harus
  menambah file baru dan mengedit secara targeted, bukan menimpa file utuh.
- Route publik (`/`, `/proyek`, `/laporan`, `/audit-trail`) tetap publik.
- Middleware auth yang ada hanya `auth`; belum ada otorisasi role.

## 4. Pendekatan yang Dipertimbangkan

### A. Perluas `users` + `status` + middleware — **dipilih**
Satu tabel, satu sumber kebenaran. Semua pengecekan role & dashboard yang ada
langsung bisa dipakai ulang. Paling sedikit file dan risiko regresi.

### B. Tabel `officer_profiles` terpisah
Normalisasi lebih rapi, tapi menambah join, relasi, dan validasi ganda untuk
data yang ujungnya tetap 1:1 dengan user. Berlebihan untuk skala demo ini.

### C. Tabel `registrations` sementara
Status pending paling bersih, tetapi menduplikasi identitas, menyulitkan login
sebelum verifikasi, dan menambah sinkronisasi. Tidak sepadan.

Alasan memilih A: kebutuhan produk menuntut alur, bukan model data kompleks.
A menyelesaikan seluruh alur dengan perubahan yang bisa ditelusuri.

## 5. Model Data

### 5.1 Kolom baru pada `users`

| Kolom | Tipe | Null | Default | Catatan |
|---|---|---|---|---|
| `username` | string(30) unique | tidak | — | huruf kecil, `[a-z0-9._-]`, 3–30 karakter |
| `nip` | string(32) | ya | null | wajib untuk petugas/auditor |
| `kk` | string(32) | ya | null | wajib untuk warga (16 digit) |
| `unit_kerja` | string(120) | ya | null | wajib untuk petugas/auditor |
| `latitude` | decimal(10,7) | ya | null | dari browser geolocation |
| `longitude` | decimal(10,7) | ya | null | dari browser geolocation |
| `status` | enum(`pending`,`active`,`rejected`) | tidak | `pending` | status akun |
| `profile_completed_at` | timestamp | ya | null | penanda tahap 2 selesai |
| `rejection_reason` | text | ya | null | diisi admin saat reject |

`agency_name` yang sudah ada dipakai sebagai **instansi**.
`email_verified_at` yang sudah ada dipakai untuk verifikasi email.
`name` diisi dari `username` saat tahap 1; tidak ada field nama terpisah di
tahap 1. (Builder boleh menambahkan field "Nama Lengkap" opsional di tahap 2
bila tidak mengubah alur.)

### 5.2 Role

Tambah nilai `admin` ke enum `role`. Migration memakai
`$table->enum('role', ['warga','petugas','auditor','admin'])->default('warga')->change()`
(Laravel 12 native column change). Bila driver tidak mendukung, fallback
`ALTER TABLE` per driver. Role `admin` **tidak** muncul sebagai pilihan
registrasi.

### 5.3 Aturan status

Akun dianggap **aktif mengakses sistem** bila seluruhnya benar:

1. `email_verified_at` tidak null, dan
2. `profile_completed_at` tidak null, dan
3. `status === 'active'`.

Transisi:

```
daftar tahap 1        -> status=pending, email_verified_at=null
klik link verifikasi  -> email_verified_at=now()
isi tahap 2 (warga)   -> profile_completed_at=now(), status=active
isi tahap 2 (petugas/auditor) -> profile_completed_at=now(), status=pending
admin approve         -> status=active
admin reject          -> status=rejected + rejection_reason
```

## 6. Alur Pengguna

### 6.1 Tahap 1 — `/daftar`
Field: **Username, Email, Password, Konfirmasi Password, Lokasi GPS**.
GPS diambil lewat tombol "Gunakan Lokasi Saya" (`navigator.geolocation`),
lalu `latitude`/`longitude` dikirim di hidden input. Lokasi wajib; bila izin
ditolak, tampilkan pesan yang menjelaskan cara mengizinkan lokasi.

Validasi:
- `username`: required, 3–30, regex `^[a-z0-9._-]+$`, unique, disimpan lowercase.
- `email`: required, email, max 150, unique.
- `password`: required, min 8, confirmed.
- `latitude`: required numeric antara -90..90.
- `longitude`: required numeric antara -180..180.

Setelah dibuat:
- `name = username`, `role = warga` (sementara), `status = pending`,
  `avatar_color` acak dari palet yang ada.
- Kirim `EmailVerificationNotification` (Laravel `MustVerifyEmail`).
- Login otomatis, redirect ke `/verifikasi-email`.

### 6.2 Halaman `/verifikasi-email`
- Menjelaskan bahwa link dikirim ke email.
- Tombol "Kirim Ulang Link".
- **Mode demo:** bila `config('mail.default') === 'log'` **dan**
  `app()->environment(['local','testing'])`, tampilkan signed verification URL
  di halaman agar bisa diklik tanpa SMTP.
- Link verifikasi memakai route signed Laravel standar
  (`verification.verify`), lalu set `email_verified_at` dan redirect ke
  `/lengkapi-profil`.

### 6.3 Tahap 2 — `/lengkapi-profil`
Hanya untuk user login yang **sudah verifikasi email**. Field:
- **Role**: radio/select `warga`, `petugas`, `auditor` (default `warga`).
- Bila `petugas`/`auditor`, wajib muncul dan wajib diisi:
  - Instansi (`agency_name`)
  - NIP (`nip`, 8–20 digit angka)
  - Unit Kerja (`unit_kerja`)
- Warga: wajib mengisi **KK** dan **NIK** (masing-masing 16 digit angka);
  tidak perlu field instansi/NIP/unit.

**Tahap 2 hanya sekali.** Setelah `profile_completed_at` terisi, halaman ini
tidak boleh dibuka atau di-POST lagi. Ini menutup celah akun `pending` maupun
`rejected` mengubah dirinya menjadi warga dan langsung aktif tanpa approval.
Perubahan role setelah tahap 2 hanya lewat admin (di luar cakupan UI ini).

Setelah submit:
- update `role`, data instansi bila ada, `profile_completed_at = now()`.
- warga → `status = active`, redirect dashboard.
- petugas/auditor → `status = pending`, redirect `/menunggu-persetujuan`.

### 6.4 Halaman status
- `/menunggu-persetujuan`: status pending; jelaskan sedang ditinjau admin.
- `/akun-ditolak`: tampilkan `rejection_reason`; tidak ada akses sistem.

### 6.5 Login
- Form login menerima satu field **"Email atau Username"**.
- Query: `where('email', $login)->orWhere('username', $login)` lalu
  `Auth::attempt` dengan kredensial tersebut.
- Setelah login sukses, middleware status menentukan redirect.

## 7. Middleware & Matriks Akses

### 7.1 `EnsureAccountIsActive` (alias `account.active`)
Urutan cek untuk user login:
1. `email_verified_at === null` → redirect `/verifikasi-email`.
2. `profile_completed_at === null` → redirect `/lengkapi-profil`.
3. `status === 'rejected'` → redirect `/akun-ditolak`.
4. `status === 'pending'` → redirect `/menunggu-persetujuan`.
5. Lolos.

Diterapkan pada: `/dashboard`, `/laporan/buat`, `POST /laporan`, upvote,
tindak lanjut, konfirmasi warga, `POST /proyek/{project}/update-progres`,
semua route `/admin/*`.

Tidak diterapkan pada: halaman publik, `/verifikasi-email*`,
`/lengkapi-profil`, `/menunggu-persetujuan`, `/akun-ditolak`, logout.

### 7.2 `EnsureUserIsAdmin` (alias `admin`)
- `auth()->user()->role === 'admin'`, jika tidak → 403.
- Diterapkan pada seluruh `/admin/*`.

### 7.3 Matriks

| Area | Guest | Warga pending | Petugas pending | Auditor pending | Warga active | Petugas active | Auditor active | Admin |
|---|---|---|---|---|---|---|---|---|
| Halaman publik | ya | ya | ya | ya | ya | ya | ya | ya |
| Dashboard | tidak | tidak | tidak | tidak | ya | ya | ya | ya |
| Buat laporan | tidak | tidak | tidak | tidak | ya | ya | ya | ya |
| Tindak lanjut tiket | tidak | tidak | tidak | tidak | tidak | ya | ya | tidak* |
| Update progres proyek | tidak | tidak | tidak | tidak | tidak | ya | ya | tidak* |
| `/admin/*` | tidak | tidak | tidak | tidak | tidak | tidak | tidak | ya |

\* Admin tidak diberi akses tata kelola proyek/tiket; admin hanya mengelola
pendaftar. Bila builder menemukan kebutuhan lain, admin cukup diarahkan ke
panel admin.

## 8. Panel Admin

Route:
- `GET /admin/pendaftar` — daftar akun `pending` **dan** `rejected` dengan
  role petugas/auditor, urut pembaruan terbaru. Dua bagian: "Menunggu
  Persetujuan" dan "Ditolak (dapat disetujui ulang)".
- `GET /admin/pendaftar/{user}` — detail pendaftar (opsional, boleh modal).
- `POST /admin/pendaftar/{user}/approve` — set `status=active`,
  `rejection_reason=null`. Bisa dipakai untuk akun pending maupun rejected
  (setujui ulang).
- `POST /admin/pendaftar/{user}/reject` — validasi `rejection_reason`
  required, set `status=rejected`.

Setiap approve/reject menulis blok audit SHA-256 lewat `AuditChainService`
dengan `action_type` `ACCOUNT_APPROVED` / `ACCOUNT_REJECTED`,
`entity_type` `User`, dan `entity_code` username. Ini menjaga riwayat
keputusan admin tetap tamper-evident.

Tampilan memuat: username, email, role, instansi, NIP, unit kerja, koordinat
GPS (link ke OpenStreetMap), tanggal daftar, status email. Aksi approve/reject
memakai konfirmasi. Setelah aksi, redirect kembali dengan flash message.

Dashboard admin: cukup satu kartu ringkas (jumlah pending, tautan panel) di
`dashboard/index.blade.php`, atau redirect `/dashboard` admin ke
`/admin/pendaftar`. Pilihan builder: tampilkan ringkasan di dashboard.

## 9. Akun Admin & Seed/Demo

- Tambah user seed:
  - `name`: `Administrator LOKAPANTAU`
  - `username`: `admin`
  - `email`: `admin@lokapantau.id`
  - `password`: `password123`
  - `role`: `admin`, `status`: `active`, `email_verified_at`: now,
    `profile_completed_at`: now.
- Semua user seed yang sudah ada diberi `username`, `status=active`,
  `email_verified_at=now()`, `profile_completed_at=now()` agar demo login tidak
  terblokir.
- `petugas`/`auditor` seed diberi `nip` & `unit_kerja` contoh.
- `UserFactory`: default `username` unik, `status=active`,
  `profile_completed_at=now()`; state `unverified()` tetap mengosongkan
  `email_verified_at`; tambah state `pendingApproval()`.
- `quickDemoLogin` tidak diubah; akun demo sudah aktif.
- README diperbarui: kredensial admin + alur 2 tahap.

## 10. Email & Mode Demo

- `User implements MustVerifyEmail`.
- Notification default Laravel (`VerifyEmail`); tidak perlu view email kustom
  untuk cakupan ini, tetapi bila ingin konsisten boleh publish view.
- Karena `MAIL_MAILER=log`, link masuk ke `storage/logs/laravel.log`.
- Halaman `/verifikasi-email` menampilkan link yang sudah di-generate **hanya**
  bila mailer `log` dan environment local/testing. Di produksi tidak pernah
  ditampilkan.
- Resend dibatasi throttle standar Laravel (mis. 60 detik) untuk mencegah spam.

## 11. File yang Disentuh

**Baru**
- `database/migrations/2026_12_10_000000_add_registration_fields_to_users_table.php`
- `app/Http/Middleware/EnsureAccountIsActive.php`
- `app/Http/Middleware/EnsureUserIsAdmin.php`
- `app/Http/Controllers/Admin/RegistrationApprovalController.php`
- `database/seeders/AdminUserSeeder.php`
- `resources/views/auth/verify-email.blade.php`
- `resources/views/auth/complete-profile.blade.php`
- `resources/views/auth/pending-approval.blade.php`
- `resources/views/auth/rejected.blade.php`
- `resources/views/admin/pending.blade.php`
- `tests/Feature/Auth/RegistrationFlowTest.php`
- `tests/Feature/Admin/ApprovalFlowTest.php`

**Diubah (targeted)**
- `app/Models/User.php` — `MustVerifyEmail`, fillable, casts, `isAdmin()`,
  `roleLabel()`, helper `hasCompletedProfile()`, `isActiveAccount()`.
- `app/Http/Controllers/AuthController.php` — tahap 1, login email/username,
  verifikasi, resend, tahap 2, halaman status.
- `bootstrap/app.php` — alias middleware.
- `routes/web.php` — route baru + middleware.
- `resources/views/auth/register.blade.php` — form tahap 1.
- `resources/views/auth/login.blade.php` — field login + teks daftar.
- `resources/views/layouts/app.blade.php` — tautan admin & daftar.
- `resources/views/dashboard/index.blade.php` — cabang admin.
- `database/seeders/DatabaseSeeder.php` — akun admin + data seed.
- `database/factories/UserFactory.php` — username/status.
- `README.md` — dokumentasi.

## 12. Edge Cases & Keputusan

- **Email sudah terverifikasi tapi profile belum** → diarahkan ke tahap 2,
  bukan dashboard.
- **User mengganti role di tahap 2 dari warga ke petugas** → status kembali
  `pending` dan wajib approval.
- **Admin menolak** → status `rejected` + alasan. User tidak bisa mengubah
  status sendiri; hanya admin yang bisa approve. Admin dapat menyetujui ulang
  akun rejected dari panel (status kembali `active`, alasan dibersihkan).
- **GPS ditolak** → form tidak bisa submit; tampil instruksi izin lokasi.
  Tidak ada fallback alamat manual (non-goal).
- **Akun lama tanpa username** → migration mengisi username dari slug email,
  lalu membuat kolom unique. Migration juga menandai baris existing sebagai
  `active`, email terverifikasi, dan profil lengkap agar tidak terkunci
  middleware baru.
- **Username mengandung huruf besar** → dinormalisasi lowercase sebelum
  validasi unik.
- **Akun lama tanpa username** (jika ada data produksi) → migration mengisi
  username dari slug email, lalu membuat kolom unique. Untuk DB demo saat ini
  aman karena data di-seed ulang; builder wajib memastikan migration tidak
  gagal pada baris existing.
- **Admin membuka dashboard** → melihat ringkasan + tautan panel, bukan
  tampilan warga/petugas/auditor.
- **`role` enum & SQLite test** → gunakan `change()` native; bila test DB
  SQLite bermasalah, jalankan feature test dengan MySQL test database atau
  sesuaikan migration. Ini keputusan builder saat implementasi.
- **Route publik tetap publik**; middleware hanya pada aksi yang butuh akun
  aktif.

## 13. Testing yang Diharapkan

Feature test minimal:
1. Registrasi tahap 1 menyimpan user `pending`, password ter-hash, GPS,
   dan mengirim notifikasi verifikasi.
2. Username/email duplikat ditolak.
3. GPS tidak dikirim → validasi gagal.
4. User belum verifikasi tidak bisa membuka dashboard → redirect
   `/verifikasi-email`.
5. Link verifikasi menandai `email_verified_at` dan redirect ke tahap 2.
6. Tahap 2 warga → `active`, bisa dashboard.
7. Tahap 2 warga tanpa KK/NIK → validasi gagal.
8. Tahap 2 petugas tanpa NIP/instansi/unit → validasi gagal.
8. Tahap 2 petugas lengkap → `pending`, dashboard tetap terblokir.
9. Admin approve → petugas bisa dashboard.
10. Admin reject + alasan → user melihat halaman ditolak.
11. Non-admin membuka `/admin/pendaftar` → 403.
12. Login memakai username berhasil.
13. Demo login akun seed tetap berhasil.

## 14. Yang Diserahkan ke Builder

- Susunan visual persis halaman (mengikuti gaya editorial yang ada).
- Apakah detail pendaftar memakai halaman terpisah atau modal.
- Palet `avatar_color` acak.
- Cara menampilkan link verifikasi demo (blok info/alert).
- Penanganan migration untuk DB existing (backfill username).
- Pemilihan DB test (MySQL vs SQLite) selama semua test hijau.
