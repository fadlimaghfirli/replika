<?php

use App\Http\Controllers\Admin\DataMasterController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use App\Models\Mahasiswa;
use App\Models\Publikasi;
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

Route::get('/dashboard', function () {
    $currentYearStart = now()->startOfYear();
    $currentYearEnd = now()->endOfYear();
    $monthlyPublications = array_fill(1, 12, 0);

    Publikasi::query()
        ->whereBetween('created_at', [$currentYearStart, $currentYearEnd])
        ->get(['created_at'])
        ->each(function (Publikasi $publikasi) use (&$monthlyPublications): void {
            $month = (int) $publikasi->created_at->format('n');
            $monthlyPublications[$month]++;
        });

    return Inertia::render('Dashboard', [
        'totalPublikasi' => Publikasi::query()->count(),
        'menungguValidasi' => Publikasi::query()->where('status_validasi', 'pending')->count(),
        'totalMahasiswa' => Mahasiswa::query()->count(),
        'monthlyPublications' => array_values($monthlyPublications),
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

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

require __DIR__.'/auth.php';
