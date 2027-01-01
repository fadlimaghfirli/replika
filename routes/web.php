<?php

use App\Http\Controllers\Academic\DashboardController as AcademicDashboardController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MasterDataController;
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

    Route::middleware('role:admin')
        ->prefix('admin/data-master')
        ->name('admin.master-data.')
        ->controller(MasterDataController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{group}', 'store')->name('store');
            Route::put('/{group}/{id}', 'update')->whereNumber('id')->name('update');
            Route::patch('/{group}/{id}/status', 'status')->whereNumber('id')->name('status');
            Route::delete('/{group}/{id}', 'destroy')->whereNumber('id')->name('destroy');
        });

    // Mahasiswa dashboard.
    Route::get('/mahasiswa/dashboard', AcademicDashboardController::class)
        ->middleware('role:mahasiswa')
        ->name('mahasiswa.dashboard');

    // Dosen dashboard.
    Route::get('/dosen/dashboard', AcademicDashboardController::class)
        ->middleware('role:dosen')
        ->name('dosen.dashboard');

    require __DIR__.'/settings.php';
});

require __DIR__.'/account.php';
require __DIR__.'/admin-users.php';
require __DIR__.'/publications.php';
