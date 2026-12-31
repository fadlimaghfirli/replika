<?php

use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use App\Http\Controllers\Settings\RecoveryEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin', 'throttle:10,1'])
    ->post('/admin/pengguna/{id}/aktivasi', [ActivationController::class, 'send'])
    ->whereNumber('id')->name('admin.users.activation');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordRecoveryController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordRecoveryController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.email');

    Route::middleware(['signed:relative', 'throttle:20,1'])->group(function () {
        Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'edit'])->name('password.reset');
        Route::post('/reset-password/{token}', [PasswordRecoveryController::class, 'update'])->name('password.update');
        Route::get('/aktivasi/{link}', [ActivationController::class, 'show'])->name('activation.show');
        Route::post('/aktivasi/{link}', [ActivationController::class, 'activate'])->name('activation.store');
    });
});

Route::middleware('auth')->prefix('settings/recovery-email')->name('recovery.')->group(function () {
    Route::post('/', [RecoveryEmailController::class, 'store'])->middleware(['verified', 'throttle:5,1'])->name('store');
    Route::delete('/', [RecoveryEmailController::class, 'destroy'])->middleware(['verified', 'throttle:5,1'])->name('destroy');
    Route::middleware(['signed:relative', 'throttle:20,1'])->group(function () {
        Route::get('/{link}', [RecoveryEmailController::class, 'show'])->name('verify');
        Route::post('/{link}', [RecoveryEmailController::class, 'verify'])->name('confirm');
    });
});
