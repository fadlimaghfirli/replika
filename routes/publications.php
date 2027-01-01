<?php

use App\Http\Controllers\Academic\PublicationController as AcademicPublicationController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Publications\PublicationFileDownloadController;
use App\Http\Controllers\Publications\PublicationFilePreviewController;
use App\Http\Controllers\Publications\PublicationFileVersionDownloadController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/publications/{publication}/files/{file}/preview', PublicationFilePreviewController::class)
        ->whereNumber(['publication', 'file'])
        ->name('publications.files.preview');

    Route::get('/publications/{publication}/files/{file}/download', PublicationFileDownloadController::class)
        ->whereNumber(['publication', 'file'])
        ->name('publications.files.download');

    Route::get('/publications/{publication}/files/{file}/versions/{version}/download', PublicationFileVersionDownloadController::class)
        ->whereNumber(['publication', 'file', 'version'])
        ->name('publications.files.versions.download');

});

foreach (['mahasiswa', 'dosen'] as $academicRole) {
    Route::middleware(['auth', 'verified', 'role:'.$academicRole])
        ->prefix($academicRole.'/publikasi/{kind}')
        ->where(['kind' => 'artikel|buku|hki'])
        ->name($academicRole.'.publications.')
        ->controller(AcademicPublicationController::class)
        ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/daftar', 'submitted')->name('submitted');
            Route::get('/baru', 'create')->name('create');
            Route::post('/baru', 'store')->name('store');
            Route::get('/{publication}', 'show')->whereNumber('publication')->name('show');
            Route::delete('/{publication}/draft', 'destroy')->whereNumber('publication')->name('destroy');

            Route::get('/{publication}/wizard', 'wizard')->whereNumber('publication')->name('wizard');
            Route::patch('/{publication}/wizard/informasi', 'saveInformation')->whereNumber('publication')->name('wizard.information');
            Route::get('/{publication}/wizard/metadata', 'metadata')->whereNumber('publication')->name('wizard.metadata');
            Route::patch('/{publication}/wizard/metadata', 'saveMetadata')->whereNumber('publication')->name('wizard.metadata.save');
            Route::get('/{publication}/wizard/penulis', 'authors')->whereNumber('publication')->name('wizard.authors');
            Route::patch('/{publication}/wizard/penulis', 'saveAuthors')->whereNumber('publication')->name('wizard.authors.save');
            Route::get('/{publication}/wizard/dokumen', 'files')->whereNumber('publication')->name('wizard.files');
            Route::post('/{publication}/wizard/dokumen', 'uploadFile')->whereNumber('publication')->name('wizard.files.upload');
            Route::post('/{publication}/wizard/dokumen/{file}/ganti', 'replaceFile')->whereNumber(['publication', 'file'])->name('wizard.files.replace');
            Route::delete('/{publication}/wizard/dokumen/{file}', 'deleteFile')->whereNumber(['publication', 'file'])->name('wizard.files.delete');
            Route::patch('/{publication}/wizard/dokumen/lanjut', 'advanceFiles')->whereNumber('publication')->name('wizard.files.advance');
            Route::get('/{publication}/wizard/review', 'review')->whereNumber('publication')->name('wizard.review');
            Route::patch('/{publication}/wizard/review', 'saveReview')->whereNumber('publication')->name('wizard.review.save');
            Route::post('/{publication}/submit', 'submit')->whereNumber('publication')->name('submit');
        });
}

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin/{kind}')
    ->where(['kind' => 'artikel|buku|hki'])
    ->name('admin.publications.')
    ->controller(PublicationController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/baru', 'create')->name('create');
        Route::post('/baru', 'store')->name('store');
        Route::get('/daftar', 'submitted')->name('submitted');
        Route::delete('/{publication}/draft', 'destroy')->whereNumber('publication')->name('destroy');
        Route::post('/{publication}/submit', 'submit')->whereNumber('publication')->name('submit');
        Route::patch('/{publication}/validasi', 'validateStatus')->whereNumber('publication')->name('validate');
        Route::post('/{publication}/katalog', 'publishCatalog')->whereNumber('publication')->name('catalog.publish');
        Route::delete('/{publication}/katalog', 'unpublishCatalog')->whereNumber('publication')->name('catalog.unpublish');
        Route::get('/{publication}/koreksi', 'correction')->whereNumber('publication')->name('correction');
        Route::patch('/{publication}/koreksi', 'correct')->whereNumber('publication')->name('correct');
        Route::post('/{publication}/berkas/{file}/koreksi', 'correctFile')->whereNumber(['publication', 'file'])->name('files.correct');
        Route::get('/{publication}/wizard', 'wizard')->whereNumber('publication')->name('wizard');
        Route::patch('/{publication}/wizard/informasi', 'saveInformation')->whereNumber('publication')->name('wizard.information');
        Route::get('/{publication}/wizard/metadata', 'metadata')->whereNumber('publication')->name('wizard.metadata');
        Route::patch('/{publication}/wizard/metadata', 'saveMetadata')->whereNumber('publication')->name('wizard.metadata.save');
        Route::get('/{publication}/wizard/penulis', 'authors')->whereNumber('publication')->name('wizard.authors');
        Route::patch('/{publication}/wizard/penulis', 'saveAuthors')->whereNumber('publication')->name('wizard.authors.save');
        Route::get('/{publication}/wizard/dokumen', 'files')->whereNumber('publication')->name('wizard.files');
        Route::post('/{publication}/wizard/dokumen', 'uploadFile')->whereNumber('publication')->name('wizard.files.upload');
        Route::post('/{publication}/wizard/dokumen/{file}/ganti', 'replaceFile')->whereNumber(['publication', 'file'])->name('wizard.files.replace');
        Route::delete('/{publication}/wizard/dokumen/{file}', 'deleteFile')->whereNumber(['publication', 'file'])->name('wizard.files.delete');
        Route::patch('/{publication}/wizard/dokumen/lanjut', 'advanceFiles')->whereNumber('publication')->name('wizard.files.advance');
        Route::get('/{publication}/wizard/review', 'review')->whereNumber('publication')->name('wizard.review');
        Route::patch('/{publication}/wizard/review', 'saveReview')->whereNumber('publication')->name('wizard.review.save');
        Route::get('/{publication}', 'show')->whereNumber('publication')->name('show');
    });
