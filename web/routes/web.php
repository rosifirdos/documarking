<?php

use App\Http\Controllers\AttackController;
use App\Http\Controllers\EmbedController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Landing page
|--------------------------------------------------------------------------
| Halaman publik yang menjelaskan produk dan mengarahkan pengunjung ke
| studio watermarking pada origin yang sama.
*/
Route::get('/', [LandingController::class, 'index'])->name('landing');

/*
|--------------------------------------------------------------------------
| Studio watermarking
|--------------------------------------------------------------------------
| Alur tiga langkah: sisipkan watermark → simulasikan serangan →
| periksa keaslian. Seluruh artefak disimpan per sesi pengguna.
*/
Route::prefix('studio')->name('studio.')->group(function (): void {
    Route::get('/', [EmbedController::class, 'index'])->name('embed');
    Route::post('/sisipkan', [EmbedController::class, 'store'])->name('embed.store');

    Route::get('/serangan', [AttackController::class, 'index'])->name('attack');
    Route::post('/serangan', [AttackController::class, 'store'])->name('attack.store');

    Route::get('/verifikasi', [VerifyController::class, 'index'])->name('verify');
    Route::post('/verifikasi', [VerifyController::class, 'store'])->name('verify.store');

    Route::get('/berkas/{artifact}', [FileController::class, 'show'])
        ->where('artifact', '[A-Za-z0-9._-]+')
        ->name('file');
    Route::get('/berkas/{artifact}/unduh', [FileController::class, 'download'])
        ->where('artifact', '[A-Za-z0-9._-]+')
        ->name('file.download');

    Route::post('/reset', [StudioController::class, 'reset'])->name('reset');
});
