<?php

use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\UserSpreadsheetController;
use App\Http\Controllers\Admin\UserSpreadsheetImportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin/pengguna')
    ->name('admin.users.')
    ->controller(UserManagementController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/template/{role}', [UserSpreadsheetController::class, 'template'])
            ->whereIn('role', ['mahasiswa', 'dosen'])->name('template');
        Route::get('/ekspor', [UserSpreadsheetController::class, 'export'])->name('export');
        Route::post('/impor/pratinjau', [UserSpreadsheetImportController::class, 'preview'])->middleware('throttle:10,1')->name('import.preview');
        Route::get('/impor/pratinjau/{preview}', [UserSpreadsheetImportController::class, 'show'])->whereUuid('preview')->name('import.show');
        Route::delete('/impor/pratinjau/{preview}', [UserSpreadsheetImportController::class, 'discard'])->whereUuid('preview')->name('import.discard');
        Route::post('/impor/pratinjau/{preview}/konfirmasi', [UserSpreadsheetImportController::class, 'confirm'])->whereUuid('preview')->middleware('throttle:10,1')->name('import.confirm');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::patch('/{id}/status', 'status')->whereNumber('id')->name('status');
    });
