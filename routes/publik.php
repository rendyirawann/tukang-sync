<?php

use App\Http\Controllers\Publik\DemoController;
use App\Http\Controllers\Publik\PendaftaranController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik SaaS
|--------------------------------------------------------------------------
|   /         beranda: paket & tombol daftar
|   /daftar   formulir pendaftaran tim -> dialihkan ke /{kode}/status
*/

Route::get('/', [PendaftaranController::class, 'beranda'])->name('beranda');
Route::get('/daftar', [PendaftaranController::class, 'create'])->name('daftar');
Route::post('/daftar', [PendaftaranController::class, 'store'])
    ->middleware('throttle:daftar')
    ->name('daftar.store');

// Tim demo sekali pakai (1x per IP per minggu, dihapus otomatis 24 jam).
Route::get('/demo', [DemoController::class, 'show'])->name('demo');
Route::post('/demo', [DemoController::class, 'store'])
    ->middleware('throttle:daftar')
    ->name('demo.store');
Route::get('/demo/akun.txt', [DemoController::class, 'unduh'])->name('demo.unduh');
