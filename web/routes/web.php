<?php

use App\Http\Controllers\AttackController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentFileController;
use App\Http\Controllers\DocumentLeakTraceController;
use App\Http\Controllers\DocumentVerifyController;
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

/*
|--------------------------------------------------------------------------
| Studio dokumen
|--------------------------------------------------------------------------
| Watermark tak terlihat untuk PDF & DOCX: lindungi, verifikasi keaslian,
| dan lacak kebocoran lewat penanda teks zero-width.
*/
Route::prefix('dokumen')->name('dokumen.')->group(function (): void {
    Route::get('/', [DocumentController::class, 'index'])->name('lindungi');
    Route::post('/lindungi', [DocumentController::class, 'store'])->name('lindungi.store');

    Route::get('/verifikasi', [DocumentVerifyController::class, 'index'])->name('verifikasi');
    Route::post('/verifikasi', [DocumentVerifyController::class, 'store'])->name('verifikasi.store');

    Route::get('/lacak', [DocumentLeakTraceController::class, 'index'])->name('lacak');
    Route::post('/lacak', [DocumentLeakTraceController::class, 'store'])->name('lacak.store');

    Route::get('/berkas/{artifact}', [DocumentFileController::class, 'show'])
        ->where('artifact', '[A-Za-z0-9._-]+')
        ->name('file');
    Route::get('/berkas/{artifact}/unduh', [DocumentFileController::class, 'download'])
        ->where('artifact', '[A-Za-z0-9._-]+')
        ->name('file.download');

    Route::post('/reset', [DocumentController::class, 'reset'])->name('reset');
});
