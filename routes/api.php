<?php

use App\Http\Controllers\Api\PublicApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/proyek', [PublicApiController::class, 'projects'])->name('api.proyek.index');
    Route::get('/proyek/{slug}', [PublicApiController::class, 'project'])->name('api.proyek.show');
    Route::get('/laporan', [PublicApiController::class, 'reports'])->name('api.laporan.index');
});
