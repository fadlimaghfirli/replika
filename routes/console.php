<?php

use App\Actions\Admin\UserImportPreviewStore;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('replika:purge-user-imports', function () {
    app(UserImportPreviewStore::class)->purgeExpired();
})->purpose('Menghapus pratinjau impor pengguna yang kedaluwarsa');

Schedule::command('replika:purge-user-imports')->everyFiveMinutes()->withoutOverlapping();
