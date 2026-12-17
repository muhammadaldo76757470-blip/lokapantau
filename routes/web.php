<?php

use App\Http\Controllers\Admin\RegistrationApprovalController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitizenReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImpactController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProjectTransparencyController;
use App\Http\Controllers\SchedulerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/dampak', [ImpactController::class, 'index'])->name('dampak');

// Pemicu pengingat SLA untuk cron eksternal (hosting tanpa SSH/Cron Jobs).
Route::get('/cron/sla-remind/{token}', [SchedulerController::class, 'slaRemind'])
    ->middleware('throttle:10,1')
    ->name('cron.sla-remind');

// Transparansi Anggaran & Pengawasan Proyek Publik
Route::get('/proyek', [ProjectTransparencyController::class, 'index'])->name('proyek.index');
Route::get('/proyek/{slug}', [ProjectTransparencyController::class, 'show'])->name('proyek.show');
Route::post('/proyek/{project}/update-progres', [ProjectTransparencyController::class, 'updateProgress'])
    ->middleware(['auth', 'account.active'])
    ->name('proyek.update-progres');
Route::post('/proyek/{project}/verifikasi', [ProjectTransparencyController::class, 'verify'])
    ->middleware(['auth', 'account.active'])
    ->name('proyek.verify');

// Layanan Pengaduan SLA & Verifikasi Dua Arah Warga
Route::get('/laporan', [CitizenReportController::class, 'index'])->name('laporan.index');
Route::get('/laporan/buat', [CitizenReportController::class, 'create'])
    ->middleware(['auth', 'account.active'])
    ->name('laporan.create');
Route::post('/laporan', [CitizenReportController::class, 'store'])
    ->middleware(['auth', 'account.active', 'throttle:10,1'])
    ->name('laporan.store');
Route::get('/laporan/{ticketCode}', [CitizenReportController::class, 'show'])->name('laporan.show');
Route::post('/laporan/{report}/dukungan', [CitizenReportController::class, 'upvote'])
    ->middleware(['auth', 'account.active', 'throttle:30,1'])
    ->name('laporan.upvote');
Route::post('/laporan/{report}/tindak-lanjut', [CitizenReportController::class, 'officerAction'])
    ->middleware(['auth', 'account.active', 'throttle:30,1'])
    ->name('laporan.officer-action');
Route::post('/laporan/{report}/konfirmasi-warga', [CitizenReportController::class, 'citizenSignOff'])
    ->middleware(['auth', 'account.active', 'throttle:30,1'])
    ->name('laporan.citizen-signoff');

// Tamper-Evident SHA-256 Audit Trail (hanya staf tata kelola terautentikasi)
Route::middleware(['auth', 'account.active', 'audit.access'])
    ->prefix('audit-trail')
    ->name('audit.')
    ->group(function () {
        Route::get('/', [AuditTrailController::class, 'index'])
            ->middleware('throttle:60,1')
            ->name('index');
        Route::post('/verify', [AuditTrailController::class, 'verify'])
            ->middleware('throttle:10,1')
            ->name('verify');
        Route::get('/ekspor-csv', [AuditTrailController::class, 'exportCsv'])
            ->middleware('throttle:10,1')
            ->name('export-csv');
        Route::get('/cetak', [AuditTrailController::class, 'printReport'])
            ->middleware('throttle:10,1')
            ->name('print');
        Route::post('/jangkar', [AuditTrailController::class, 'anchor'])
            ->middleware('throttle:6,1')
            ->name('anchor');
    });

// Dashboard Multi-Role
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'account.active'])
    ->name('dashboard');

// Autentikasi & Quick Demo Role Switcher
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.submit');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/verifikasi-email', [AuthController::class, 'showVerifyEmail'])
        ->name('verification.notice');
    Route::get('/verifikasi-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/verifikasi-email/kirim-ulang', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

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

Route::post('/keluar', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::post('/demo-login/{role}', [AuthController::class, 'quickDemoLogin'])
    ->middleware('throttle:10,1')
    ->name('demo-login');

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
