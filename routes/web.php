<?php

use App\Http\Controllers\Admin\DataMasterController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenPublikasiController;
use App\Http\Controllers\Mahasiswa\PublikasiController as MahasiswaPublikasiController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::match(['patch', 'post'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/data-master', [DataMasterController::class, 'index'])->name('data-master.index');
    Route::post('/data-master/bidang-ilmu', [DataMasterController::class, 'storeBidangIlmu'])->name('bidang-ilmu.store');
    Route::patch('/data-master/bidang-ilmu/{bidangIlmu}', [DataMasterController::class, 'updateBidangIlmu'])->name('bidang-ilmu.update');
    Route::delete('/data-master/bidang-ilmu/{bidangIlmu}', [DataMasterController::class, 'destroyBidangIlmu'])->name('bidang-ilmu.destroy');
    Route::post('/data-master/jenis-publikasi', [DataMasterController::class, 'storeJenisPublikasi'])->name('jenis-publikasi.store');
    Route::patch('/data-master/jenis-publikasi/{jenisPublikasi}', [DataMasterController::class, 'updateJenisPublikasi'])->name('jenis-publikasi.update');
    Route::delete('/data-master/jenis-publikasi/{jenisPublikasi}', [DataMasterController::class, 'destroyJenisPublikasi'])->name('jenis-publikasi.destroy');
    Route::post('/data-master/penerbit-jurnal', [DataMasterController::class, 'storePenerbitJurnal'])->name('penerbit-jurnal.store');
    Route::patch('/data-master/penerbit-jurnal/{penerbitJurnal}', [DataMasterController::class, 'updatePenerbitJurnal'])->name('penerbit-jurnal.update');
    Route::delete('/data-master/penerbit-jurnal/{penerbitJurnal}', [DataMasterController::class, 'destroyPenerbitJurnal'])->name('penerbit-jurnal.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

Route::middleware(['auth', 'role:mahasiswa'])
    ->prefix('mahasiswa')
    ->name('mahasiswa.')
    ->group(function () {
        Route::get('/publikasi', [MahasiswaPublikasiController::class, 'index'])->name('publikasi.index');
        Route::get('/publikasi/create', [MahasiswaPublikasiController::class, 'create'])->name('publikasi.create');
        Route::post('/publikasi', [MahasiswaPublikasiController::class, 'store'])->name('publikasi.store');
        Route::get('/publikasi/{publikasi}', [MahasiswaPublikasiController::class, 'show'])->name('publikasi.show');
        Route::get('/publikasi/{publikasi}/edit', [MahasiswaPublikasiController::class, 'edit'])->name('publikasi.edit');
        Route::put('/publikasi/{publikasi}', [MahasiswaPublikasiController::class, 'update'])->name('publikasi.update');
        Route::delete('/publikasi/{publikasi}', [MahasiswaPublikasiController::class, 'destroy'])->name('publikasi.destroy');
    });

Route::get('/dokumen/{dokumen}/download', [DokumenPublikasiController::class, 'download'])
    ->name('dokumen.download');
Route::get('/dokumen/{dokumen}/preview', [DokumenPublikasiController::class, 'preview'])
    ->name('dokumen.preview');

require __DIR__.'/auth.php';
