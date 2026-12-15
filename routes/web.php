<?php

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
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
