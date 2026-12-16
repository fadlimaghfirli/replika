<?php

use App\Http\Controllers\Admin\DataMasterController;
use App\Http\Controllers\Admin\PublikasiController as AdminPublikasiController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ValidasiPublikasiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenPublikasiController;
use App\Http\Controllers\Dosen\PublikasiController as DosenPublikasiController;
use App\Http\Controllers\KlaimPublikasiController;
use App\Http\Controllers\Mahasiswa\PublikasiController as MahasiswaPublikasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicRepositoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicRepositoryController::class, 'home'])->name('home');
Route::get('/katalog', [PublicRepositoryController::class, 'index'])->name('katalog.index');
Route::get('/katalog/{publikasi}', [PublicRepositoryController::class, 'show'])->name('katalog.show');
Route::get('/tentang', [PublicRepositoryController::class, 'tentang'])->name('public.tentang');
Route::get('/panduan', [PublicRepositoryController::class, 'panduan'])->name('public.panduan');
Route::get('/search/quick', [PublicRepositoryController::class, 'searchQuick'])->name('search.quick');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::match(['patch', 'post'], '/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/publikasi', [AdminPublikasiController::class, 'index'])->name('publikasi.index');
    Route::get('/publikasi/{publikasi}/edit', [AdminPublikasiController::class, 'edit'])->name('publikasi.edit');
    Route::put('/publikasi/{publikasi}', [AdminPublikasiController::class, 'update'])->name('publikasi.update');
    Route::delete('/publikasi/{publikasi}', [AdminPublikasiController::class, 'destroy'])->name('publikasi.destroy');
    Route::get('/validasi', [ValidasiPublikasiController::class, 'index'])->name('validasi.index');
    Route::get('/validasi/{publikasi}', [ValidasiPublikasiController::class, 'show'])->name('validasi.show');
    Route::patch('/validasi/{publikasi}', [ValidasiPublikasiController::class, 'update'])->name('validasi.update');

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

Route::middleware(['auth', 'role:mahasiswa,dosen'])->group(function () {
    Route::get('/klaim', [KlaimPublikasiController::class, 'index'])->name('klaim.index');
    Route::get('/klaim/{author}', [KlaimPublikasiController::class, 'show'])->name('klaim.show');
    Route::patch('/klaim/{author}', [KlaimPublikasiController::class, 'update'])->name('klaim.update');
});

Route::middleware(['auth', 'role:dosen'])
    ->prefix('dosen')
    ->name('dosen.')
    ->group(function () {
        Route::get('/publikasi', [DosenPublikasiController::class, 'index'])->name('publikasi.index');
        Route::get('/publikasi/{publikasi}', [DosenPublikasiController::class, 'show'])->name('publikasi.show');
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
