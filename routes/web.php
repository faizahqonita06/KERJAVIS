<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\CatatanSorotanController;
use App\Http\Controllers\ImporDataController;
use App\Http\Controllers\RingkasanController;
use App\Http\Controllers\TabelStatistikController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes SiKerja Palembang
|--------------------------------------------------------------------------
*/

// Rute Publik (Tanpa Login)
// Halaman utama / landing page publik
Route::get('/', [BerandaController::class, 'index'])->name('beranda');

// Halaman Dashboard Interaktif Ringkasan
Route::get('/ringkasan', [RingkasanController::class, 'index'])->name('ringkasan');

// Halaman Tabel Statistik
Route::get('/tabel-statistik', [TabelStatistikController::class, 'index'])->name('tabel-statistik');

// Autentikasi
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Rute Pegawai BPS & Admin (Memerlukan Login & Peran pegawai / admin)
Route::middleware(['auth', 'role:pegawai,admin'])->group(function () {
    // Catatan Sorotan
    Route::post('/sorotan', [CatatanSorotanController::class, 'store'])->name('sorotan.store');
    Route::post('/sorotan/reset', [CatatanSorotanController::class, 'reset'])->name('sorotan.reset');

    // Impor Data & Validasi
    Route::get('/impor-data', [ImporDataController::class, 'index'])->name('impor-data');
    Route::get('/impor-data/template', [ImporDataController::class, 'downloadTemplate'])->name('impor.template');
    Route::post('/impor-data/upload', [ImporDataController::class, 'upload'])->name('impor.upload');
    Route::get('/impor-data/konfirmasi', [ImporDataController::class, 'showConfirm'])->name('impor.konfirmasi.show');
    Route::post('/impor-data/konfirmasi', [ImporDataController::class, 'confirmOverwrite'])->name('impor.konfirmasi');
    Route::post('/impor-data/batal-konfirmasi', [ImporDataController::class, 'cancelOverwrite'])->name('impor.batal');
    Route::post('/impor-data/tinjauan/{temuan}', [ImporDataController::class, 'updateTinjauan'])->name('impor.tinjauan');
});

// Rute Khusus Administrator
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna');
    Route::post('/pengguna', [UserController::class, 'store'])->name('pengguna.store');
    Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('pengguna.update');
    Route::post('/pengguna/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('pengguna.toggle-status');
    Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('pengguna.destroy');
});
