# Registrasi Akun Dua Tahap, Verifikasi Email & Approval Admin — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun registrasi dua tahap (identitas + GPS + verifikasi email, lalu data instansi sesuai role) dengan gerbang status akun dan panel approval admin.

**Architecture:** Perluas tabel `users` dengan `username`, `nip`, `unit_kerja`, koordinat, `status`, dan `profile_completed_at`; aktifkan `MustVerifyEmail`; gunakan satu middleware `account.active` untuk mengarahkan akun yang belum terverifikasi/belum lengkap/belum disetujui; admin mengelola pendaftar petugas & auditor lewat panel `/admin/pendaftar`.

**Tech Stack:** Laravel 12, Blade, Alpine.js, Tailwind CSS, MySQL (SQLite in-memory untuk test), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-10-registrasi-akun-verifikasi-approval-design.md`

## Global Constraints

- PHP `^8.2`, Laravel `^12.0`.
- Role valid: `warga`, `petugas`, `auditor`, `admin`. `admin` tidak boleh muncul di form registrasi.
- Username: lowercase, 3–30 karakter, regex `^[a-z0-9._-]+$`, unik.
- Password minimal 8 karakter dan `confirmed`.
- GPS wajib: `latitude` -90..90, `longitude` -180..180.
- Status akun: `pending`, `active`, `rejected`.
- Akun aktif = email terverifikasi **dan** `profile_completed_at` terisi **dan** `status = active`.
- Warga aktif otomatis setelah tahap 2; petugas/auditor menunggu admin.
- `MAIL_MAILER=log`; link verifikasi demo hanya tampil bila mailer `log` dan environment `local`/`testing`.
- Jangan menimpa perubahan working tree yang belum di-commit; `git add` hanya file milik task.
- Nama route, nama kolom, dan signature di plan ini tidak boleh diubah tanpa memperbarui task lain.

## Review Focus

- **GPS ditolak/0,0:** form harus menolak submit tanpa koordinat nyata, bukan diam-diam menyimpan `0,0`.
- **Email terverifikasi tapi profil kosong:** user diarahkan ke `/lengkapi-profil`, tidak boleh terjadi redirect loop ke dashboard.
- **Perubahan role saat tahap 2:** petugas/auditor yang diubah menjadi warga (atau sebaliknya) harus menghitung ulang status, bukan memakai status lama.
- **Username beda kapital:** `Budi` dan `budi` harus dianggap duplikat.
- **Akun seed/admin lama tanpa username/profil:** tidak boleh terkunci middleware setelah migration.

---

### Task 1: Skema `users`, model, factory, dan database test

**Files:**
- Create: `database/migrations/2026_12_10_000000_add_registration_fields_to_users_table.php`
- Modify: `app/Models/User.php`
- Modify: `database/factories/UserFactory.php`
- Modify: `phpunit.xml`
- Test: `tests/Feature/Auth/UserAccountTest.php`

**Interfaces:**
- Consumes: tabel `users` yang ada (`name`, `email`, `email_verified_at`, `password`, `nik`, `phone`, `role`, `agency_name`, `avatar_color`).
- Produces:
  - `User::isAdmin(): bool`
  - `User::isActiveAccount(): bool`
  - `User::hasCompletedProfile(): bool`
  - `User::roleLabel(): string` (menambahkan `admin` → `Administrator Sistem`)
  - `UserFactory::pendingApproval(): static`
  - `UserFactory::unverified(): static` (sudah ada)

- [ ] **Step 1: Aktifkan SQLite in-memory untuk test**

Di `phpunit.xml`, ganti baris yang dikomentari menjadi:

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

- [ ] **Step 2: Tulis test yang gagal**

Buat `tests/Feature/Auth/UserAccountTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_registration_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'username', 'nip', 'unit_kerja', 'latitude', 'longitude',
            'status', 'profile_completed_at', 'rejection_reason',
        ]));
    }

    public function test_factory_creates_active_verified_user(): void
    {
        $user = User::factory()->create();

        $this->assertNotEmpty($user->username);
        $this->assertTrue($user->isActiveAccount());
        $this->assertFalse($user->isAdmin());
    }

    public function test_admin_helper_and_label(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->assertTrue($admin->isAdmin());
        $this->assertSame('Administrator Sistem', $admin->roleLabel());
    }

    public function test_unverified_user_is_not_active(): void
    {
        $user = User::factory()->unverified()->create();

        $this->assertFalse($user->isActiveAccount());
    }

    public function test_pending_approval_state_is_not_active(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->assertSame('petugas', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertTrue($user->hasCompletedProfile());
        $this->assertFalse($user->isActiveAccount());
    }
}
```

- [ ] **Step 3: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=UserAccountTest`
Expected: FAIL karena kolom belum ada / method belum ada.

- [ ] **Step 4: Buat migration**

Buat `database/migrations/2026_12_10_000000_add_registration_fields_to_users_table.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->after('name');
            $table->string('nip', 32)->nullable()->after('nik');
            $table->string('unit_kerja', 120)->nullable()->after('agency_name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('status', ['pending', 'active', 'rejected'])->default('pending');
            $table->timestamp('profile_completed_at')->nullable();
            $table->text('rejection_reason')->nullable();
        });

        foreach (DB::table('users')->orderBy('id')->get() as $row) {
            $base = Str::slug(Str::before($row->email, '@'), '.') ?: 'user';
            $candidate = $base;
            $suffix = 1;
            while (DB::table('users')->where('username', $candidate)->exists()) {
                $candidate = $base . $suffix++;
            }

            DB::table('users')->where('id', $row->id)->update([
                'username' => $candidate,
                'status' => 'active',
                'email_verified_at' => $row->email_verified_at ?? now(),
                'profile_completed_at' => now(),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable(false)->change();
            $table->enum('role', ['warga', 'petugas', 'auditor', 'admin'])
                ->default('warga')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'admin')->update(['role' => 'warga']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['warga', 'petugas', 'auditor'])->default('warga')->change();
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username', 'nip', 'unit_kerja', 'latitude', 'longitude',
                'status', 'profile_completed_at', 'rejection_reason',
            ]);
        });
    }
};
```

Catatan: `change()` memakai native column modification Laravel 12. Bila SQLite gagal pada `change()`, jalankan test dengan MySQL test database dan catat penyimpangan di commit message.

- [ ] **Step 5: Perbarui model `User`**

Di `app/Models/User.php`:

```php
use Illuminate\Contracts\Auth\MustVerifyEmail;

class User extends Authenticatable implements MustVerifyEmail
```

Tambahkan ke `$fillable`:

```php
'username',
'nip',
'unit_kerja',
'latitude',
'longitude',
'status',
'profile_completed_at',
'rejection_reason',
```

Tambahkan ke `casts()`:

```php
'latitude' => 'decimal:7',
'longitude' => 'decimal:7',
'profile_completed_at' => 'datetime',
```

Tambahkan method:

```php
public function isAdmin(): bool
{
    return $this->role === 'admin';
}

public function hasCompletedProfile(): bool
{
    return $this->profile_completed_at !== null;
}

public function isActiveAccount(): bool
{
    return $this->email_verified_at !== null
        && $this->hasCompletedProfile()
        && $this->status === 'active';
}
```

Ubah `roleLabel()`:

```php
public function roleLabel(): string
{
    return match ($this->role) {
        'admin' => 'Administrator Sistem',
        'petugas' => 'Petugas Instansi',
        'auditor' => 'Auditor Inspektorat',
        default => 'Warga Pelapor',
    };
}
```

- [ ] **Step 6: Perbarui `UserFactory`**

Di `database/factories/UserFactory.php`, tambahkan ke `definition()`:

```php
'username' => Str::limit(Str::lower(Str::slug(fake()->unique()->userName(), '.')), 30, ''),
'role' => 'warga',
'status' => 'active',
'profile_completed_at' => now(),
```

Tambahkan state:

```php
public function pendingApproval(): static
{
    return $this->state(fn (array $attributes) => [
        'role' => 'petugas',
        'status' => 'pending',
        'profile_completed_at' => now(),
        'agency_name' => 'Dinas Pekerjaan Umum',
        'nip' => '198001012005011001',
        'unit_kerja' => 'Bidang Infrastruktur',
    ]);
}
```

- [ ] **Step 7: Jalankan test**

Run: `php artisan test --filter=UserAccountTest`
Expected: PASS (5 tests).

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_12_10_000000_add_registration_fields_to_users_table.php app/Models/User.php database/factories/UserFactory.php phpunit.xml tests/Feature/Auth/UserAccountTest.php
git commit -m "feat: add registration fields and account status to users"
```

---

### Task 2: Registrasi tahap 1 (username, email, password, GPS)

**Files:**
- Modify: `app/Http/Controllers/AuthController.php`
- Modify: `resources/views/auth/register.blade.php`
- Test: `tests/Feature/Auth/RegistrationStepOneTest.php`

**Interfaces:**
- Consumes: kolom Task 1, `User` model, `MustVerifyEmail`.
- Produces:
  - `AuthController::register(Request $request): RedirectResponse`
  - Route `register.submit` (`POST /daftar`) tetap ada.
  - Redirect sukses ke `route('verification.notice')`.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/Auth/RegistrationStepOneTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationStepOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_pending_user_with_gps(): void
    {
        Notification::fake();

        $response = $this->post('/daftar', [
            'username' => 'Budi.Warga',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.0500000',
            'longitude' => '110.4200000',
        ]);

        $response->assertRedirect('/verifikasi-email');

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame('budi.warga', $user->username);
        $this->assertSame('warga', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('-7.0500000', (string) $user->latitude);
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_duplicate_username_is_case_insensitive(): void
    {
        User::factory()->create(['username' => 'budi']);

        $this->post('/daftar', [
            'username' => 'BUDI',
            'email' => 'budi2@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.05',
            'longitude' => '110.42',
        ])->assertSessionHasErrors('username');
    }

    public function test_registration_requires_gps_and_password_confirmation(): void
    {
        $this->post('/daftar', [
            'username' => 'tanpagps',
            'email' => 'tanpagps@example.com',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors(['latitude', 'longitude', 'password']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'sama@example.com']);

        $this->post('/daftar', [
            'username' => 'uniklain',
            'email' => 'sama@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.05',
            'longitude' => '110.42',
        ])->assertSessionHasErrors('email');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=RegistrationStepOneTest`
Expected: FAIL karena validasi/redirect belum ada.

- [ ] **Step 3: Implementasikan `register()` di `AuthController`**

Ganti method `register()` dengan:

```php
public function register(Request $request): RedirectResponse
{
    $request->merge([
        'username' => Str::lower(trim((string) $request->input('username'))),
    ]);

    $validated = $request->validate([
        'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
        'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
        'latitude' => ['required', 'numeric', 'between:-90,90'],
        'longitude' => ['required', 'numeric', 'between:-180,180'],
    ]);

    $palette = ['#06b6d4', '#3b82f6', '#10b981', '#8b5cf6', '#f59e0b'];

    $user = User::create([
        'name' => $validated['username'],
        'username' => $validated['username'],
        'email' => $validated['email'],
        'password' => $validated['password'],
        'role' => 'warga',
        'status' => 'pending',
        'latitude' => $validated['latitude'],
        'longitude' => $validated['longitude'],
        'avatar_color' => $palette[array_rand($palette)],
    ]);

    $user->sendEmailVerificationNotification();

    Auth::login($user);
    $request->session()->regenerate();

    return redirect('/verifikasi-email')
        ->with('success', 'Akun berhasil dibuat. Verifikasi email Anda untuk melanjutkan.');
}
```

Catatan: Task 3 akan mengganti redirect ini menjadi `route('verification.notice')` setelah route tersebut dibuat.

Tambahkan `use Illuminate\Support\Str;` bila belum ada.

- [ ] **Step 4: Ganti form registrasi**

Ganti isi `resources/views/auth/register.blade.php` dengan form Alpine:

```blade
@extends('layouts.app')

@section('title', 'Daftar Akun | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-6"
         x-data="{
            lat: '{{ old('latitude') }}',
            lng: '{{ old('longitude') }}',
            locating: false,
            gpsError: '',
            locate() {
                this.locating = true;
                this.gpsError = '';
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.lat = pos.coords.latitude.toFixed(7);
                        this.lng = pos.coords.longitude.toFixed(7);
                        this.locating = false;
                    },
                    () => {
                        this.gpsError = 'Izin lokasi ditolak. Aktifkan GPS/izin lokasi browser lalu coba lagi.';
                        this.locating = false;
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            }
         }">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-[#0F2D52] font-semibold">Tahap 1 dari 2</span>
            <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-1">Daftar Akun</h1>
            <p class="text-sm text-slate-600 mt-1">Isi identitas dasar dan lokasi Anda. Verifikasi email diperlukan sebelum akun resmi aktif.</p>
        </div>

        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required minlength="3" maxlength="30"
                       placeholder="contoh: budi.santoso"
                       class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
            </div>
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">Kata Sandi</label>
                    <input type="password" name="password" required minlength="8"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">Ulangi Kata Sandi</label>
                    <input type="password" name="password_confirmation" required minlength="8"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                </div>
            </div>

            <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7] space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-[#14181F]">Lokasi / GPS</div>
                        <div class="text-xs text-slate-600">Diperlukan untuk verifikasi wilayah laporan.</div>
                    </div>
                    <button type="button" @click="locate()" :disabled="locating"
                            class="px-3 py-2 rounded-lg bg-[#0F2D52] text-white text-xs font-semibold hover:bg-[#163D6E] disabled:opacity-50 cursor-pointer">
                        <span x-text="locating ? 'Mendeteksi...' : 'Gunakan Lokasi Saya'"></span>
                    </button>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" name="latitude" x-model="lat" readonly required placeholder="Latitude"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-mono">
                    <input type="text" name="longitude" x-model="lng" readonly required placeholder="Longitude"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-xs font-mono">
                </div>
                <p x-show="gpsError" x-cloak class="text-xs text-rose-700" x-text="gpsError"></p>
            </div>

            <button type="submit" class="w-full py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Daftar &amp; Kirim Verifikasi Email
            </button>
        </form>

        <p class="text-xs text-slate-600 text-center">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-[#0F2D52] font-bold hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
```

- [ ] **Step 5: Jalankan test**

Run: `php artisan test --filter=RegistrationStepOneTest`
Expected: PASS (4 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/AuthController.php resources/views/auth/register.blade.php tests/Feature/Auth/RegistrationStepOneTest.php
git commit -m "feat: two-step registration stage one with GPS and email verification"
```

---

### Task 3: Verifikasi email, kirim ulang, dan link demo

**Files:**
- Modify: `app/Http/Controllers/AuthController.php`
- Modify: `routes/web.php`
- Create: `resources/views/auth/verify-email.blade.php`
- Test: `tests/Feature/Auth/EmailVerificationTest.php`

**Interfaces:**
- Consumes: `User` (Task 1), registrasi (Task 2).
- Produces:
  - `AuthController::showVerifyEmail(Request $request): View`
  - `AuthController::verifyEmail(EmailVerificationRequest $request): RedirectResponse`
  - `AuthController::resendVerification(Request $request): RedirectResponse`
  - Route names: `verification.notice`, `verification.verify`, `verification.send`
  - Redirect verifikasi sukses ke `route('profile.complete')`.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/Auth/EmailVerificationTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_link_verifies_email_and_redirects_to_profile(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('profile.complete'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_wrong_hash_is_forbidden(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1('email-lain@example.com'),
        ]);

        $this->actingAs($user)->get($url)->assertForbidden();
    }

    public function test_resend_sends_verification_notification(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'))->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_demo_link_is_shown_when_mailer_is_log(): void
    {
        config(['mail.default' => 'log']);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('/verifikasi-email/');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=EmailVerificationTest`
Expected: FAIL karena route/method belum ada.

- [ ] **Step 3: Tambahkan method di `AuthController`**

Tambahkan import:

```php
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
```

Tambahkan method:

```php
public function showVerifyEmail(Request $request): View|RedirectResponse
{
    $user = $request->user();

    if ($user->hasVerifiedEmail()) {
        return redirect()->route('dashboard');
    }

    $demoVerificationUrl = null;

    if (config('mail.default') === 'log' && app()->environment(['local', 'testing'])) {
        $demoVerificationUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
    }

    return view('auth.verify-email', [
        'demoVerificationUrl' => $demoVerificationUrl,
    ]);
}

public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
{
    $request->fulfill();

    return redirect()
        ->route('profile.complete')
        ->with('success', 'Email berhasil diverifikasi. Lengkapi profil sesuai role Anda.');
}

public function resendVerification(Request $request): RedirectResponse
{
    if ($request->user()->hasVerifiedEmail()) {
        return redirect()->route('dashboard');
    }

    $request->user()->sendEmailVerificationNotification();

    return back()->with('success', 'Link verifikasi baru telah dikirim ke email Anda.');
}
```

- [ ] **Step 4: Tambahkan route verifikasi**

Di `routes/web.php`, setelah route login/daftar:

```php
Route::middleware('auth')->group(function () {
    Route::get('/verifikasi-email', [AuthController::class, 'showVerifyEmail'])
        ->name('verification.notice');
    Route::get('/verifikasi-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/verifikasi-email/kirim-ulang', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});
```

Catatan: karena `showVerifyEmail` bisa mengembalikan redirect, signature-nya `View|RedirectResponse` (import `RedirectResponse` sudah ada). Redirect ke dashboard akan diteruskan middleware ke tahap 2 bila profil belum lengkap.

Penting: route `verification.notice` harus memakai nama tersebut karena middleware `verified` Laravel mengarah ke situ.

- [ ] **Step 5: Buat view verifikasi**

Buat `resources/views/auth/verify-email.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Verifikasi Email | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-5">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-[#0F2D52] font-semibold">Tahap 1 dari 2</span>
            <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-1">Verifikasi Email Anda</h1>
            <p class="text-sm text-slate-600 mt-1">
                Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>.
                Klik tautan tersebut agar akun tercatat resmi.
            </p>
        </div>

        @if ($demoVerificationUrl)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-300 text-sm text-amber-900 space-y-2">
                <div class="font-bold">Mode Demo (mailer: log)</div>
                <p class="text-xs">Email tidak benar-benar dikirim. Gunakan tautan ini untuk verifikasi:</p>
                <a href="{{ $demoVerificationUrl }}" class="block break-all font-mono text-xs text-[#0F2D52] underline">
                    {{ $demoVerificationUrl }}
                </a>
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Kirim Ulang Link Verifikasi
            </button>
        </form>

        <p class="text-xs text-slate-600 text-center">
            Sudah verifikasi? Tautan akan mengarahkan Anda ke tahap 2.
        </p>
    </div>
</div>
@endsection
```

- [ ] **Step 6: Jalankan test**

Run: `php artisan test --filter=EmailVerificationTest`
Expected: PASS (4 tests).

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/AuthController.php routes/web.php resources/views/auth/verify-email.blade.php tests/Feature/Auth/EmailVerificationTest.php
git commit -m "feat: email verification flow with resend and demo link"
```

---

### Task 4: Gerbang status akun, halaman status, dan tahap 2

**Files:**
- Create: `app/Http/Middleware/EnsureAccountIsActive.php`
- Create: `resources/views/auth/complete-profile.blade.php`
- Create: `resources/views/auth/pending-approval.blade.php`
- Create: `resources/views/auth/rejected.blade.php`
- Modify: `bootstrap/app.php`
- Modify: `app/Http/Controllers/AuthController.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Auth/AccountGateTest.php`
- Test: `tests/Feature/Auth/CompleteProfileTest.php`

**Interfaces:**
- Consumes: `User::isActiveAccount()`, `hasCompletedProfile()` (Task 1); route `verification.notice` (Task 3).
- Produces:
  - Middleware alias `account.active`
  - `AuthController::showCompleteProfile(Request $request): View`
  - `AuthController::completeProfile(Request $request): RedirectResponse`
  - `AuthController::showPending(): View`
  - `AuthController::showRejected(Request $request): View`
  - Route names: `profile.complete`, `profile.complete.submit`, `account.pending`, `account.rejected`

- [ ] **Step 1: Tulis test gerbang akun**

Buat `tests/Feature/Auth/AccountGateTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_user_is_redirected_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_without_profile_is_redirected_to_complete_profile(): void
    {
        $user = User::factory()->create(['profile_completed_at' => null]);

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('profile.complete'));
    }

    public function test_pending_officer_is_redirected_to_pending_page(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('account.pending'));
    }

    public function test_rejected_user_is_redirected_to_rejected_page(): void
    {
        $user = User::factory()->create([
            'status' => 'rejected',
            'rejection_reason' => 'NIP tidak valid',
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('account.rejected'));
    }

    public function test_active_user_can_open_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
```

- [ ] **Step 2: Tulis test tahap 2**

Buat `tests/Feature/Auth/CompleteProfileTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_completing_profile_becomes_active(): void
    {
        $user = User::factory()->create([
            'role' => 'warga',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'warga',
        ])->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertSame('warga', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertNotNull($user->profile_completed_at);
    }

    public function test_officer_profile_requires_agency_nip_and_unit(): void
    {
        $user = User::factory()->create([
            'role' => 'petugas',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'petugas',
        ])->assertSessionHasErrors(['agency_name', 'nip', 'unit_kerja']);
    }

    public function test_officer_completing_profile_stays_pending(): void
    {
        $user = User::factory()->create([
            'role' => 'petugas',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'petugas',
            'agency_name' => 'Dinas Pekerjaan Umum',
            'nip' => '198001012005011001',
            'unit_kerja' => 'Bidang Infrastruktur',
        ])->assertRedirect(route('account.pending'));

        $user->refresh();
        $this->assertSame('petugas', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertSame('Dinas Pekerjaan Umum', $user->agency_name);
        $this->assertSame('Bidang Infrastruktur', $user->unit_kerja);
        $this->assertNotNull($user->profile_completed_at);
    }

    public function test_completed_profile_cannot_be_resubmitted(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'warga',
        ])->assertRedirect(route('account.pending'));

        $user->refresh();
        $this->assertSame('petugas', $user->role);
        $this->assertSame('pending', $user->status);
    }

    public function test_switching_from_officer_to_warga_activates_account(): void
    {
        $user = User::factory()->create([
            'role' => 'petugas',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'warga',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('active', $user->fresh()->status);
        $this->assertNull($user->fresh()->agency_name);
        $this->assertNull($user->fresh()->nip);
        $this->assertNull($user->fresh()->unit_kerja);
    }
}
```

- [ ] **Step 3: Jalankan test, pastikan gagal**

Run: `php artisan test --filter="AccountGateTest|CompleteProfileTest"`
Expected: FAIL karena middleware/route/method belum ada.

- [ ] **Step 4: Buat middleware `EnsureAccountIsActive`**

Buat `app/Http/Middleware/EnsureAccountIsActive.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if (! $user->hasCompletedProfile()) {
            return redirect()->route('profile.complete');
        }

        if ($user->status === 'rejected') {
            return redirect()->route('account.rejected');
        }

        if ($user->status === 'pending') {
            return redirect()->route('account.pending');
        }

        return $next($request);
    }
}
```

- [ ] **Step 5: Daftarkan alias middleware**

Di `bootstrap/app.php`, ganti `//` di dalam `withMiddleware` dengan:

```php
$middleware->alias([
    'account.active' => \App\Http\Middleware\EnsureAccountIsActive::class,
]);
```

- [ ] **Step 6: Implementasikan method status & tahap 2 di `AuthController`**

Tambahkan import:

```php
use Illuminate\Validation\Rule;
```

Tambahkan method:

```php
public function showCompleteProfile(Request $request): View|RedirectResponse
{
    $user = $request->user();

    if ($user->hasCompletedProfile()) {
        return match ($user->status) {
            'active' => redirect()->route('dashboard'),
            'rejected' => redirect()->route('account.rejected'),
            default => redirect()->route('account.pending'),
        };
    }

    return view('auth.complete-profile');
}

public function completeProfile(Request $request): RedirectResponse
{
    $user = $request->user();

    if ($user->hasCompletedProfile()) {
        return match ($user->status) {
            'active' => redirect()->route('dashboard'),
            'rejected' => redirect()->route('account.rejected'),
            default => redirect()->route('account.pending'),
        };
    }

    $validated = $request->validate([
        'role' => ['required', Rule::in(['warga', 'petugas', 'auditor'])],
        'agency_name' => ['required_if:role,petugas,auditor', 'nullable', 'string', 'max:150'],
        'nip' => ['required_if:role,petugas,auditor', 'nullable', 'regex:/^\d{8,20}$/'],
        'unit_kerja' => ['required_if:role,petugas,auditor', 'nullable', 'string', 'max:120'],
    ]);

    $isStaff = in_array($validated['role'], ['petugas', 'auditor'], true);
    $status = $isStaff ? 'pending' : 'active';

    $request->user()->update([
        'role' => $validated['role'],
        'agency_name' => $isStaff ? $validated['agency_name'] : null,
        'nip' => $isStaff ? $validated['nip'] : null,
        'unit_kerja' => $isStaff ? $validated['unit_kerja'] : null,
        'status' => $status,
        'rejection_reason' => null,
        'profile_completed_at' => now(),
    ]);

    return $status === 'active'
        ? redirect()->route('dashboard')->with('success', 'Profil lengkap. Akun Anda sudah aktif.')
        : redirect()->route('account.pending')->with('success', 'Data instansi terkirim. Menunggu persetujuan admin.');
}

public function showPending(Request $request): View|RedirectResponse
{
    $user = $request->user();

    if (! $user->hasCompletedProfile()) {
        return redirect()->route('profile.complete');
    }

    if ($user->status === 'active') {
        return redirect()->route('dashboard');
    }

    if ($user->status === 'rejected') {
        return redirect()->route('account.rejected');
    }

    return view('auth.pending-approval');
}

public function showRejected(Request $request): View|RedirectResponse
{
    $user = $request->user();

    if (! $user->hasCompletedProfile()) {
        return redirect()->route('profile.complete');
    }

    if ($user->status !== 'rejected') {
        return redirect()->route('dashboard');
    }

    return view('auth.rejected', [
        'rejectionReason' => $user->rejection_reason,
    ]);
}
```

Catatan: `View|RedirectResponse` membutuhkan import `Illuminate\Http\RedirectResponse` (sudah ada di `AuthController`).

- [ ] **Step 7: Tambahkan route status & tahap 2**

Di `routes/web.php`:

```php
Route::middleware('auth')->group(function () {
    Route::get('/lengkapi-profil', [AuthController::class, 'showCompleteProfile'])
        ->middleware('verified')
        ->name('profile.complete');
    Route::post('/lengkapi-profil', [AuthController::class, 'completeProfile'])
        ->middleware('verified')
        ->name('profile.complete.submit');

    Route::get('/menunggu-persetujuan', [AuthController::class, 'showPending'])
        ->name('account.pending');
    Route::get('/akun-ditolak', [AuthController::class, 'showRejected'])
        ->name('account.rejected');
});
```

- [ ] **Step 8: Terapkan `account.active` pada route yang butuh akun aktif**

Di `routes/web.php`:

- `dashboard`: `->middleware(['auth', 'account.active'])`
- `laporan.create`, `laporan.store`, `laporan.upvote`, `laporan.officer-action`, `laporan.citizen-signoff`: tambahkan `account.active` ke middleware yang ada.
- `proyek.update-progres`: `->middleware(['auth', 'account.active'])`.

Biarkan route publik (`landing`, `proyek.index`, `proyek.show`, `laporan.index`, `laporan.show`, `audit.*`) tanpa middleware baru.

- [ ] **Step 9: Buat tiga view status**

`resources/views/auth/pending-approval.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Menunggu Persetujuan | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-4 text-center">
        <div class="text-xs font-mono uppercase tracking-widest text-amber-800 font-bold">Tahap 2 dari 2</div>
        <h1 class="font-serif text-3xl font-bold text-[#14181F]">Menunggu Persetujuan Admin</h1>
        <p class="text-sm text-slate-600">
            Data instansi Anda sudah diterima. Akun petugas/auditor perlu diverifikasi admin sebelum dapat mengakses sistem.
        </p>
        <p class="text-xs text-slate-500">Anda akan bisa masuk setelah admin menyetujui pendaftaran.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-sm font-semibold text-[#14181F] hover:border-[#0F2D52] cursor-pointer">
                Keluar
            </button>
        </form>
    </div>
</div>
@endsection
```

`resources/views/auth/rejected.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Pendaftaran Ditolak | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-4">
        <div class="text-xs font-mono uppercase tracking-widest text-rose-800 font-bold">Status Akun</div>
        <h1 class="font-serif text-3xl font-bold text-[#14181F]">Pendaftaran Ditolak</h1>
        <p class="text-sm text-slate-600">Admin menolak pendaftaran ini dengan alasan:</p>
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-sm text-rose-900">
            {{ $rejectionReason ?: 'Tidak ada alasan yang dicantumkan.' }}
        </div>
        <p class="text-xs text-slate-500">Hubungi admin instansi bila Anda merasa ini keliru.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-sm font-semibold text-[#14181F] hover:border-[#0F2D52] cursor-pointer">
                Keluar
            </button>
        </form>
    </div>
</div>
@endsection
```

`resources/views/auth/complete-profile.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Lengkapi Profil | LOKAPANTAU')

@section('content')
<div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="editorial-card p-6 sm:p-8 space-y-5"
         x-data="{ role: '{{ old('role', 'warga') }}' }">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-[#0F2D52] font-semibold">Tahap 2 dari 2</span>
            <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-1">Lengkapi Profil</h1>
            <p class="text-sm text-slate-600 mt-1">Pilih peran Anda. Petugas dan auditor wajib mengisi data instansi.</p>
        </div>

        <form method="POST" action="{{ route('profile.complete.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-[#14181F] mb-1">Peran</label>
                <select name="role" x-model="role" required
                        class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                    <option value="warga">Warga Pelapor</option>
                    <option value="petugas">Petugas Instansi</option>
                    <option value="auditor">Auditor Inspektorat</option>
                </select>
            </div>

            <div x-show="role !== 'warga'" x-cloak class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-[#14181F] mb-1">Instansi</label>
                    <input type="text" name="agency_name" value="{{ old('agency_name') }}"
                           :required="role !== 'warga'"
                           class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-[#14181F] mb-1">NIP</label>
                        <input type="text" name="nip" value="{{ old('nip') }}" inputmode="numeric"
                               :required="role !== 'warga'"
                               class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm font-mono focus:outline-none focus:border-[#0F2D52]">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-[#14181F] mb-1">Unit Kerja</label>
                        <input type="text" name="unit_kerja" value="{{ old('unit_kerja') }}"
                               :required="role !== 'warga'"
                               class="w-full px-4 py-2.5 rounded-lg bg-white border border-slate-300 text-sm focus:outline-none focus:border-[#0F2D52]">
                    </div>
                </div>
                <p class="text-xs text-amber-800 bg-amber-50 border border-amber-300 rounded-lg p-3">
                    Akun petugas/auditor baru aktif setelah disetujui admin.
                </p>
            </div>

            <button type="submit" class="w-full py-3 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E] transition cursor-pointer">
                Simpan Profil
            </button>
        </form>
    </div>
</div>
@endsection
```

- [ ] **Step 10: Jalankan test**

Run: `php artisan test --filter="AccountGateTest|CompleteProfileTest"`
Expected: PASS (9 tests).

- [ ] **Step 11: Commit**

```bash
git add app/Http/Middleware/EnsureAccountIsActive.php bootstrap/app.php app/Http/Controllers/AuthController.php routes/web.php resources/views/auth/complete-profile.blade.php resources/views/auth/pending-approval.blade.php resources/views/auth/rejected.blade.php tests/Feature/Auth/AccountGateTest.php tests/Feature/Auth/CompleteProfileTest.php
git commit -m "feat: account status gate and role-specific profile completion"
```

---

### Task 5: Login email/username, navigasi, dan dashboard admin

**Files:**
- Modify: `app/Http/Controllers/AuthController.php`
- Modify: `app/Http/Controllers/DashboardController.php`
- Modify: `resources/views/auth/login.blade.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `resources/views/dashboard/index.blade.php`
- Test: `tests/Feature/Auth/LoginTest.php`

**Interfaces:**
- Consumes: `User::isAdmin()` (Task 1), `account.active` (Task 4).
- Produces:
  - Login menerima field `login` berisi email **atau** username.
  - `DashboardController` mengirim variabel `$pendingApprovals` (int).
  - Layout menampilkan tautan `/admin/pendaftar` hanya untuk admin.

- [ ] **Step 1: Tulis test login**

Buat `tests/Feature/Auth/LoginTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_username(): void
    {
        $user = User::factory()->create([
            'username' => 'budi',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.submit'), [
            'login' => 'budi',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_email_still_works(): void
    {
        $user = User::factory()->create([
            'email' => 'siti@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.submit'), [
            'login' => 'siti@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_is_rejected(): void
    {
        $this->post(route('login.submit'), [
            'login' => 'tidakada',
            'password' => 'salah',
        ])->assertSessionHasErrors('login');
    }

    public function test_demo_login_still_works_for_active_seed_account(): void
    {
        $officer = User::factory()->create([
            'email' => 'petugas@lokapantau.id',
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $this->from(route('login'))
            ->post(route('demo-login', 'petugas'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($officer);
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=LoginTest`
Expected: FAIL karena field `login` belum didukung.

- [ ] **Step 3: Ubah `login()` di `AuthController`**

Ganti method `login()`:

```php
public function login(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'login' => ['required', 'string'],
        'password' => ['required', 'string'],
    ]);

    $user = User::query()
        ->where('email', $validated['login'])
        ->orWhere('username', strtolower($validated['login']))
        ->first();

    if ($user && Auth::attempt(
        ['email' => $user->email, 'password' => $validated['password']],
        $request->boolean('remember')
    )) {
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali di LOKAPANTAU.');
    }

    return back()
        ->withErrors(['login' => 'Email/username atau kata sandi tidak sesuai.'])
        ->onlyInput('login');
}
```

- [ ] **Step 4: Ubah form login**

Di `resources/views/auth/login.blade.php`:

- Ganti `name="email"` menjadi `name="login"`, label menjadi "Email atau Username", placeholder `nama@email.id atau username`.
- Ganti teks tautan bawah menjadi `Belum memiliki akun? Daftar di sini`.
- Pastikan `value="{{ old('login') }}"`.

- [ ] **Step 5: Tambahkan data dashboard admin**

Di `DashboardController::index()`, tambahkan sebelum `return view(...)`:

```php
$pendingApprovals = $user->isAdmin()
    ? \App\Models\User::query()
        ->whereIn('role', ['petugas', 'auditor'])
        ->where('status', 'pending')
        ->whereNotNull('profile_completed_at')
        ->count()
    : 0;
```

Tambahkan `'pendingApprovals' => $pendingApprovals,` ke array view.

- [ ] **Step 6: Tambahkan cabang admin di dashboard**

Di `resources/views/dashboard/index.blade.php`, tepat setelah div Role Header dan sebelum `@if ($user->isWarga())`, sisipkan:

```blade
@if ($user->isAdmin())
    <div class="editorial-card p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="text-xs font-mono uppercase text-[#0F2D52] font-bold">Panel Administrator</span>
                <h2 class="font-serif text-xl font-bold text-[#14181F]">Persetujuan Pendaftar Instansi</h2>
            </div>
            <a href="{{ route('admin.pendaftar.index') }}"
               class="px-4 py-2.5 rounded-lg bg-[#0F2D52] text-white font-semibold text-sm hover:bg-[#163D6E]">
                Buka Panel Admin
            </a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                <div class="text-xs text-slate-500">Menunggu Persetujuan</div>
                <div class="font-mono text-2xl font-bold text-amber-800 mt-1">{{ $pendingApprovals }}</div>
            </div>
            <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                <div class="text-xs text-slate-500">Total Pendaftar Petugas/Auditor</div>
                <div class="font-mono text-2xl font-bold text-[#14181F] mt-1">
                    {{ \App\Models\User::whereIn('role', ['petugas', 'auditor'])->count() }}
                </div>
            </div>
            <div class="p-4 rounded-xl bg-[#F8F7F4] border border-[#E2DFD7]">
                <div class="text-xs text-slate-500">Akun Aktif</div>
                <div class="font-mono text-2xl font-bold text-emerald-800 mt-1">
                    {{ \App\Models\User::where('status', 'active')->count() }}
                </div>
            </div>
        </div>
    </div>
@elseif ($user->isWarga())
```

Pastikan `@elseif ($user->isPetugas())` dan `@elseif ($user->isAuditor())` yang ada tetap menjadi rantai setelahnya.

- [ ] **Step 7: Tambahkan tautan admin di layout**

Di `resources/views/layouts/app.blade.php`, di blok `@auth` desktop (sekitar baris 92), tambahkan sebelum tombol profil:

```blade
@if (auth()->user()->isAdmin())
    <a href="{{ route('admin.pendaftar.index') }}"
       class="px-3 py-2 rounded-lg text-xs font-semibold bg-amber-50 text-amber-900 border border-amber-300 hover:bg-amber-100">
        Panel Admin
    </a>
@endif
```

Di menu mobile `@auth`, tambahkan:

```blade
@if (auth()->user()->isAdmin())
    <a href="{{ route('admin.pendaftar.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold text-amber-900 bg-amber-50">Panel Admin</a>
@endif
```

Tambahkan tautan "Daftar" untuk guest di desktop (dekat tombol Masuk):

```blade
<a href="{{ route('register') }}" class="px-4 py-2 rounded-lg text-sm font-semibold text-[#0F2D52] hover:bg-[#F6F5F0] transition">
    Daftar
</a>
```

- [ ] **Step 8: Jalankan test**

Run: `php artisan test --filter=LoginTest`
Expected: PASS (4 tests).

- [ ] **Step 9: Commit**

```bash
git add app/Http/Controllers/AuthController.php app/Http/Controllers/DashboardController.php resources/views/auth/login.blade.php resources/views/layouts/app.blade.php resources/views/dashboard/index.blade.php tests/Feature/Auth/LoginTest.php
git commit -m "feat: login with email or username and admin dashboard summary"
```

---

### Task 6: Panel admin, akun admin seed, dan dokumentasi

**Files:**
- Create: `app/Http/Middleware/EnsureUserIsAdmin.php`
- Create: `app/Http/Controllers/Admin/RegistrationApprovalController.php`
- Create: `resources/views/admin/pending.blade.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/web.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Modify: `README.md`
- Test: `tests/Feature/Admin/ApprovalFlowTest.php`

**Interfaces:**
- Consumes: `User` (Task 1), route names `admin.pendaftar.*`.
- Produces:
  - Middleware alias `admin`
  - `RegistrationApprovalController::index(): View`
  - `RegistrationApprovalController::approve(User $user): RedirectResponse`
  - `RegistrationApprovalController::reject(Request $request, User $user): RedirectResponse`
  - Akun seed `admin@lokapantau.id` / `password123`

**Catatan implementasi (hasil review desain):**
- `index()` juga mengirim `$rejectedUsers`; view menampilkan dua bagian:
  pending dan ditolak (dengan tombol setujui ulang).
- `approve()`/`reject()` menyuntikkan `AuditChainService` dan menulis
  `ACCOUNT_APPROVED` / `ACCOUNT_REJECTED` di dalam `DB::transaction`.
- `app/Models/AuditLog.php` ditambah label & badge untuk dua action tersebut.
- Akun admin juga disediakan lewat `database/seeders/AdminUserSeeder.php`
  (memakai `updateOrCreate`) agar bisa dijalankan tanpa `migrate:fresh`.

- [ ] **Step 1: Tulis test approval**

Buat `tests/Feature/Admin/ApprovalFlowTest.php`:

```php
<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_pending_officers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->get(route('admin.pendaftar.index'))
            ->assertOk()
            ->assertSee($pending->username);
    }

    public function test_non_admin_is_forbidden(): void
    {
        $warga = User::factory()->create();

        $this->actingAs($warga)
            ->get(route('admin.pendaftar.index'))
            ->assertForbidden();
    }

    public function test_admin_can_approve_pending_officer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.approve', $pending))
            ->assertRedirect(route('admin.pendaftar.index'));

        $this->assertSame('active', $pending->fresh()->status);
    }

    public function test_admin_can_reject_with_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.reject', $pending), [
                'rejection_reason' => 'NIP tidak terdaftar di instansi.',
            ])
            ->assertRedirect(route('admin.pendaftar.index'));

        $pending->refresh();
        $this->assertSame('rejected', $pending->status);
        $this->assertSame('NIP tidak terdaftar di instansi.', $pending->rejection_reason);
    }

    public function test_reject_requires_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.reject', $pending), [])
            ->assertSessionHasErrors('rejection_reason');
    }
}
```

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ApprovalFlowTest`
Expected: FAIL karena route/controller belum ada.

- [ ] **Step 3: Buat middleware admin**

Buat `app/Http/Middleware/EnsureUserIsAdmin.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, 'Hanya administrator yang dapat mengakses panel ini.');
        }

        return $next($request);
    }
}
```

Daftarkan di `bootstrap/app.php`:

```php
$middleware->alias([
    'account.active' => \App\Http\Middleware\EnsureAccountIsActive::class,
    'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
]);
```

- [ ] **Step 4: Buat controller admin**

Buat `app/Http/Controllers/Admin/RegistrationApprovalController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationApprovalController extends Controller
{
    public function index(): View
    {
        $pendingUsers = User::query()
            ->whereIn('role', ['petugas', 'auditor'])
            ->where('status', 'pending')
            ->whereNotNull('profile_completed_at')
            ->latest()
            ->get();

        return view('admin.pending', [
            'pendingUsers' => $pendingUsers,
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['petugas', 'auditor'], true), 422);

        $user->update([
            'status' => 'active',
            'rejection_reason' => null,
        ]);

        return redirect()
            ->route('admin.pendaftar.index')
            ->with('success', "Akun {$user->username} disetujui.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, ['petugas', 'auditor'], true), 422);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $user->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return redirect()
            ->route('admin.pendaftar.index')
            ->with('success', "Akun {$user->username} ditolak.");
    }
}
```

- [ ] **Step 5: Tambahkan route admin**

Di `routes/web.php`, tambahkan import:

```php
use App\Http\Controllers\Admin\RegistrationApprovalController;
```

Tambahkan group:

```php
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/pendaftar', [RegistrationApprovalController::class, 'index'])
            ->name('pendaftar.index');
        Route::post('/pendaftar/{user}/approve', [RegistrationApprovalController::class, 'approve'])
            ->name('pendaftar.approve');
        Route::post('/pendaftar/{user}/reject', [RegistrationApprovalController::class, 'reject'])
            ->name('pendaftar.reject');
    });
```

- [ ] **Step 6: Buat view panel admin**

Buat `resources/views/admin/pending.blade.php`:

```blade
@extends('layouts.app')

@section('title', 'Panel Admin | LOKAPANTAU')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <div class="editorial-card p-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="text-xs font-mono uppercase tracking-widest text-[#0F2D52] font-semibold">Administrator</span>
            <h1 class="font-serif text-3xl font-bold text-[#14181F] mt-1">Persetujuan Pendaftar Instansi</h1>
            <p class="text-sm text-slate-600 mt-1">Tinjau data petugas/auditor sebelum memberi akses sistem.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="px-4 py-2.5 rounded-lg bg-white border border-[#D6D3C9] text-sm font-semibold text-[#14181F] hover:border-[#0F2D52]">
            Kembali ke Dashboard
        </a>
    </div>

    <div class="editorial-card overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2DFD7] font-bold text-[#14181F]">
            Menunggu Persetujuan ({{ $pendingUsers->count() }})
        </div>

        @forelse ($pendingUsers as $candidate)
            <div class="p-6 border-b border-[#E2DFD7] last:border-b-0 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="font-bold text-[#14181F]">{{ $candidate->username }}</div>
                        <div class="text-sm text-slate-600">{{ $candidate->email }}</div>
                        <div class="text-xs mt-1">
                            <span class="px-2 py-0.5 rounded bg-[#F6F5F0] border border-[#D6D3C9] font-semibold text-[#0F2D52]">
                                {{ $candidate->roleLabel() }}
                            </span>
                            <span class="text-slate-500">Daftar {{ $candidate->created_at->format('d M Y H:i') }}</span>
                        </div>
                    </div>
                    @if ($candidate->latitude && $candidate->longitude)
                        <a href="https://www.openstreetmap.org/?mlat={{ $candidate->latitude }}&mlon={{ $candidate->longitude }}#map=16/{{ $candidate->latitude }}/{{ $candidate->longitude }}"
                           target="_blank" rel="noopener"
                           class="text-xs font-mono text-[#0F2D52] underline">
                            {{ $candidate->latitude }}, {{ $candidate->longitude }}
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                    <div><div class="text-xs text-slate-500">Instansi</div><div class="font-semibold">{{ $candidate->agency_name }}</div></div>
                    <div><div class="text-xs text-slate-500">NIP</div><div class="font-mono">{{ $candidate->nip }}</div></div>
                    <div><div class="text-xs text-slate-500">Unit Kerja</div><div class="font-semibold">{{ $candidate->unit_kerja }}</div></div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('admin.pendaftar.approve', $candidate) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 cursor-pointer">
                            Setujui Akun
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.pendaftar.reject', $candidate) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="text" name="rejection_reason" required placeholder="Alasan penolakan"
                               class="px-3 py-2 rounded-lg bg-white border border-slate-300 text-sm min-w-[220px]">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-700 text-white text-sm font-semibold hover:bg-rose-800 cursor-pointer">
                            Tolak
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-600">
                Tidak ada pendaftar yang menunggu persetujuan.
            </div>
        @endforelse
    </div>
</div>
@endsection
```

- [ ] **Step 7: Tambahkan akun admin & lengkapi seed**

Di `database/seeders/DatabaseSeeder.php`, setelah user `$auditor` dibuat (sekitar baris 54), tambahkan:

```php
$admin = User::create([
    'name' => 'Administrator LOKAPANTAU',
    'username' => 'admin',
    'email' => 'admin@lokapantau.id',
    'password' => Hash::make('password123'),
    'role' => 'admin',
    'status' => 'active',
    'email_verified_at' => $now,
    'profile_completed_at' => $now,
    'avatar_color' => '#7c3aed',
]);
```

Lalu lengkapi user seed yang sudah ada agar tidak terkunci gate:

- `$warga`: `'username' => 'warga'`, `'status' => 'active'`, `'email_verified_at' => $now`, `'profile_completed_at' => $now`.
- `$petugas`: `'username' => 'petugas'`, `'nip' => '197508172003121002'`, `'unit_kerja' => 'Bidang Bina Marga'`, `'status' => 'active'`, `'email_verified_at' => $now`, `'profile_completed_at' => $now`.
- `$auditor`: `'username' => 'auditor'`, `'nip' => '198203102008012005'`, `'unit_kerja' => 'Bidang Pengawasan Akuntabilitas'`, `'status' => 'active'`, `'email_verified_at' => $now`, `'profile_completed_at' => $now`.
- `$siti`: `'username' => 'siti.aminah'`, `'status' => 'active'`, `'email_verified_at' => $now`, `'profile_completed_at' => $now`.
- `$dimas`: `'username' => 'dimas.pratama'`, `'status' => 'active'`, `'email_verified_at' => $now`, `'profile_completed_at' => $now`.

- [ ] **Step 8: Perbarui README**

Di bagian akun demo, tambahkan:

```markdown
- **Administrator Sistem:** `admin@lokapantau.id` / `password123`
```

Tambahkan penjelasan singkat alur:

```markdown
### Alur Registrasi

1. `/daftar` — username, email, password, dan lokasi GPS.
2. Verifikasi email (mailer `log`; tautan demo tampil di halaman verifikasi).
3. `/lengkapi-profil` — pilih role; petugas/auditor wajib mengisi instansi, NIP, unit kerja.
4. Warga langsung aktif; petugas/auditor menunggu persetujuan admin di `/admin/pendaftar`.
```

- [ ] **Step 9: Jalankan seluruh test**

Run: `php artisan test`
Expected: PASS semua (termasuk `ExampleTest`).

- [ ] **Step 10: Commit**

```bash
git add app/Http/Middleware/EnsureUserIsAdmin.php app/Http/Controllers/Admin/RegistrationApprovalController.php resources/views/admin/pending.blade.php bootstrap/app.php routes/web.php database/seeders/DatabaseSeeder.php README.md tests/Feature/Admin/ApprovalFlowTest.php
git commit -m "feat: admin approval panel and admin seed account"
```

---

## Verifikasi Akhir

Setelah semua task:

- [ ] `php artisan migrate:fresh --seed` berjalan tanpa error (DB demo).
- [ ] `php artisan test` hijau.
- [ ] Manual: daftar warga → verifikasi lewat link demo → pilih warga → dashboard terbuka.
- [ ] Manual: daftar petugas → verifikasi → isi instansi/NIP/unit → muncul di `/admin/pendaftar` → approve → dashboard petugas terbuka.
- [ ] Manual: login `admin@lokapantau.id` / `password123` → panel admin terbuka.
- [ ] Manual: login memakai username `warga` berhasil.
- [ ] Pastikan `git status` tidak memasukkan perubahan working tree milik pengguna ke commit task.
