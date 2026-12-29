<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Generic dashboard entry point.
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return redirect()->route(
            $user->role->dashboardRouteName(),
        );
    })->name('dashboard');

    // Admin dashboard.
    Route::get('/admin/dashboard', DashboardController::class)
        ->middleware('role:admin')
        ->name('admin.dashboard');

    // Mahasiswa dashboard.
    Route::get('/mahasiswa/dashboard', function () {
        return Inertia::render('dashboard');
    })->middleware('role:mahasiswa')->name('mahasiswa.dashboard');

    // Dosen dashboard.
    Route::get('/dosen/dashboard', function () {
        return Inertia::render('dashboard');
    })->middleware('role:dosen')->name('dosen.dashboard');

    require __DIR__.'/settings.php';
});
