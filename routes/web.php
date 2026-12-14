<?php

use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\RegistrationApprovalController;
use App\Http\Controllers\CitizenReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProjectTransparencyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

// Transparansi Anggaran & Pengawasan Proyek Publik
Route::get('/proyek', [ProjectTransparencyController::class, 'index'])->name('proyek.index');
Route::get('/proyek/{slug}', [ProjectTransparencyController::class, 'show'])->name('proyek.show');
Route::post('/proyek/{project}/update-progres', [ProjectTransparencyController::class, 'updateProgress'])
    ->middleware(['auth', 'account.active'])
    ->name('proyek.update-progres');

// Layanan Pengaduan SLA & Verifikasi Dua Arah Warga
Route::get('/laporan', [CitizenReportController::class, 'index'])->name('laporan.index');
Route::get('/laporan/buat', [CitizenReportController::class, 'create'])
    ->middleware(['auth', 'account.active'])
    ->name('laporan.create');
Route::post('/laporan', [CitizenReportController::class, 'store'])
    ->middleware(['auth', 'account.active'])
    ->name('laporan.store');
Route::get('/laporan/{ticketCode}', [CitizenReportController::class, 'show'])->name('laporan.show');
Route::post('/laporan/{report}/dukungan', [CitizenReportController::class, 'upvote'])
    ->middleware(['auth', 'account.active'])
    ->name('laporan.upvote');
Route::post('/laporan/{report}/tindak-lanjut', [CitizenReportController::class, 'officerAction'])
    ->middleware(['auth', 'account.active'])
    ->name('laporan.officer-action');
Route::post('/laporan/{report}/konfirmasi-warga', [CitizenReportController::class, 'citizenSignOff'])
    ->middleware(['auth', 'account.active'])
    ->name('laporan.citizen-signoff');

// Tamper-Evident SHA-256 Audit Trail
Route::get('/audit-trail', [AuditTrailController::class, 'index'])->name('audit.index');
Route::post('/audit-trail/verify', [AuditTrailController::class, 'verify'])->name('audit.verify');
Route::get('/audit-trail/ekspor-csv', [AuditTrailController::class, 'exportCsv'])->name('audit.export-csv');
Route::get('/audit-trail/cetak', [AuditTrailController::class, 'printReport'])->name('audit.print');

// Dashboard Multi-Role
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'account.active'])
    ->name('dashboard');

// Autentikasi & Quick Demo Role Switcher
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.submit');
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
