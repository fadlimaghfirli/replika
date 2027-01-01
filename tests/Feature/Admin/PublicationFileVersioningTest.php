<?php

use App\Actions\Publications\CorrectApprovedPublicationFile;
use App\Actions\Publications\ManagePublicationAuthors;
use App\Actions\Publications\ManagePublicationConsent;
use App\Actions\Publications\PublicationFileCleanup;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\PublicationActivityEvent;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationActivityLog;
use App\Models\PublicationFile;
use App\Models\PublicationFileVersion;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Storage::fake(UploadPublicationFile::DISK);
});

function publicationVersioningPdf(string $label = 'awal'): string
{
    $pdf = "%PDF-1.4\n";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << >> /Contents 4 0 R >>',
        "<< /Length 0 >>\nstream\nendstream",
    ];
    $offsets = [];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 5\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    return $pdf."trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n% ".$label."\n";
}

function publicationVersioningUpload(string $name = 'Naskah-Revisi.pdf', string $label = 'baru'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, publicationVersioningPdf($label));
}

/** @return array{User, User, User|null, Publication, PublicationFile, int} */
function publicationVersioningFixture(bool $published = false, bool $multipleAuthors = true): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $owner->studentProfile()->create([
        'nim' => str_pad((string) $owner->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
    ]);

    $coAuthor = null;
    $authors = [['user_id' => $owner->id, 'name' => $owner->name]];
    if ($multipleAuthors) {
        $coAuthor = User::factory()->withRole(UserRole::Dosen)->create();
        $coAuthor->lecturerProfile()->create(['nidn' => str_pad((string) $coAuthor->id, 10, '0', STR_PAD_LEFT)]);
        $authors[] = ['user_id' => $coAuthor->id, 'name' => $coAuthor->name];
    }

    $publication = Publication::factory()->for($admin, 'creator')->create(['type' => PublicationType::Article]);
    app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
        'submitted_for' => $owner->id,
        'authors' => $authors,
    ]);

    $file = app(UploadPublicationFile::class)->upload(
        $admin,
        $publication->id,
        PublicationFileCategory::Manuscript,
        UploadedFile::fake()->createWithContent('Naskah-Awal.pdf', publicationVersioningPdf()),
    );
    if ($multipleAuthors) {
        app(ManagePublicationConsent::class)->save($admin, $publication->id, true);
    }

    $publication->forceFill([
        'status' => PublicationStatus::Approved,
        'submitted_at' => now()->subDay(),
        'approved_at' => now()->subHour(),
        'published_at' => $published ? now()->subMinutes(30) : null,
        'published_by' => $published ? $admin->id : null,
    ])->save();

    $statusLog = new PublicationStatusLog;
    $statusLog->actor_id = $admin->id;
    $statusLog->from_status = PublicationStatus::UnderReview;
    $statusLog->to_status = PublicationStatus::Approved;
    $statusLog->note = 'Publikasi disetujui.';
    $publication->statusLogs()->save($statusLog);

    return [$admin, $owner, $coAuthor, $publication->refresh(), $file->refresh(), $statusLog->id];
}

function correctPublicationVersion(
    User $admin,
    Publication $publication,
    PublicationFile $file,
    int $statusLogId,
    UploadedFile $upload,
    bool $consent = true,
    ?int $activityLogId = null,
): PublicationFile {
    return app(CorrectApprovedPublicationFile::class)->handle(
        $admin,
        $publication->id,
        $file->id,
        $statusLogId,
        $activityLogId,
        $upload,
        'Penggantian dokumen berdasarkan naskah resmi terbaru.',
        $consent,
    );
}

it('mengarsipkan versi lama dan menjadikan dokumen baru sebagai versi aktif', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture();
    $oldPath = $file->path;
    $oldChecksum = $file->checksum;
    $approvedAt = $publication->approved_at?->toISOString();
    $statusHistory = $publication->statusLogs()->get()->map(fn ($log) => $log->getRawOriginal())->all();

    $updated = correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload());
    $archive = PublicationFileVersion::query()->sole();

    expect($updated->id)->toBe($file->id)
        ->and($updated->current_version)->toBe(2)
        ->and($updated->path)->not->toBe($oldPath)
        ->and($updated->uploaded_by)->toBe($file->uploaded_by)
        ->and($archive->version)->toBe(1)
        ->and($archive->path)->toBe($oldPath)
        ->and($archive->checksum)->toBe($oldChecksum)
        ->and($archive->uploaded_by)->toBe($admin->id)
        ->and($archive->replaced_by)->toBe($admin->id)
        ->and($archive->reason)->toBe('Penggantian dokumen berdasarkan naskah resmi terbaru.')
        ->and($publication->refresh()->status)->toBe(PublicationStatus::Approved)
        ->and($publication->refresh()->approved_at?->toISOString())->toBe($approvedAt)
        ->and($publication->statusLogs()->get()->map(fn ($log) => $log->getRawOriginal())->all())->toBe($statusHistory);

    Storage::disk(UploadPublicationFile::DISK)->assertExists([$oldPath, $updated->path]);
    expect(app(PublicationFileCleanup::class)->isReferenced($oldPath))->toBeTrue()
        ->and($publication->activityLogs()->sole()->event)->toBe(PublicationActivityEvent::Correction);
});

it('membuat nomor versi berurutan pada beberapa koreksi', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    $first = correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload('Versi-2.pdf', 'dua'), false);
    $latestActivityId = $publication->activityLogs()->reorder('id', 'desc')->value('id');
    $second = app(CorrectApprovedPublicationFile::class)->handle(
        $admin,
        $publication->id,
        $file->id,
        $statusLogId,
        $latestActivityId,
        publicationVersioningUpload('Versi-3.pdf', 'tiga'),
        'Koreksi lanjutan dokumen resmi.',
        false,
    );

    expect($first->current_version)->toBe(2)
        ->and($second->current_version)->toBe(3)
        ->and(PublicationFileVersion::query()->orderBy('version')->pluck('version')->all())->toBe([1, 2]);
    Storage::disk(UploadPublicationFile::DISK)->assertExists(PublicationFileVersion::query()->pluck('path')->all());
});

it('menyembunyikan katalog dan mencatat aktivitas unpublish secara terpisah', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(published: true, multipleAuthors: false);
    $result = correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false);
    $logs = $publication->activityLogs()->get();

    expect($result->refresh()->is_public)->toBeFalse()
        ->and($publication->refresh()->published_at)->toBeNull()
        ->and($publication->published_by)->toBeNull()
        ->and($logs->pluck('event')->all())->toBe([
            PublicationActivityEvent::Correction,
            PublicationActivityEvent::CatalogUnpublished,
        ])
        ->and($logs[1]->changes['before']['published_by'])->toBe($admin->id)
        ->and($logs[1]->changes['after'])->toBe(['published_at' => null, 'published_by' => null]);
});

it('meminta konfirmasi ulang co-author dan mempertahankan file lama jika belum dikonfirmasi', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture();
    $oldPath = $file->path;

    expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false))
        ->toThrow(ValidationException::class);

    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1)
        ->and($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($oldPath);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([$oldPath]);
});

it('mencatat ulang persetujuan untuk dokumen baru ketika terdapat beberapa penulis', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture();
    $updated = correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), true);

    expect($updated->refresh()->current_version)->toBe(2)
        ->and($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id)
        ->and($publication->author_consent_confirmed_at)->not->toBeNull();
});

it('mengizinkan koreksi dokumen penulis tunggal tanpa konfirmasi co-author', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    $updated = correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false);

    expect($updated->current_version)->toBe(2)
        ->and($publication->refresh()->author_consent_confirmed_at)->toBeNull()
        ->and($publication->author_consent_confirmed_by)->toBeNull();
});

it('menolak koreksi oleh pemilik dan co-author', function (string $actorKind) {
    [$admin, $owner, $coAuthor, $publication, $file, $statusLogId] = publicationVersioningFixture();
    assert($coAuthor instanceof User);
    $actor = $actorKind === 'pemilik' ? $owner : $coAuthor;

    expect(fn () => correctPublicationVersion($actor, $publication, $file, $statusLogId, publicationVersioningUpload()))
        ->toThrow(AuthorizationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1);
})->with(['pemilik', 'co-author']);

it('menolak admin yang tidak terverifikasi', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture();
    $admin->forceFill(['email_verified_at' => null])->save();

    expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload()))
        ->toThrow(AuthorizationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0);
});

it('menolak koreksi ketika publikasi tidak lagi approved', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture();
    $publication->forceFill(['status' => PublicationStatus::RevisionRequired])->save();

    expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload()))
        ->toThrow(AuthorizationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0);
});

it('menolak status log atau activity log yang sudah kedaluwarsa', function (string $kind) {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture();
    $expectedStatusLog = $kind === 'status' ? $statusLogId + 100 : $statusLogId;
    $expectedActivityLog = $kind === 'activity' ? 999 : null;

    expect(fn () => app(CorrectApprovedPublicationFile::class)->handle(
        $admin,
        $publication->id,
        $file->id,
        $expectedStatusLog,
        $expectedActivityLog,
        publicationVersioningUpload(),
        'Koreksi dokumen.',
        true,
    ))->toThrow(ValidationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1);
})->with(['status', 'activity']);

it('menolak dokumen aktif yang hilang atau checksum-nya berubah', function (string $scenario) {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    $disk = Storage::disk(UploadPublicationFile::DISK);
    if ($scenario === 'hilang') {
        $disk->delete($file->path);
    } else {
        $disk->put($file->path, 'isi dokumen yang dimodifikasi');
    }

    expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false))
        ->toThrow(ValidationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1);
})->with(['hilang', 'checksum']);

it('menolak unggahan pengganti yang tidak valid tanpa mengubah versi aktif', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    $invalid = UploadedFile::fake()->createWithContent('palsu.pdf', 'bukan dokumen PDF');

    expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, $invalid, false))
        ->toThrow(ValidationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($file->path);
});

it('menolak penggantian yang melampaui kapasitas total tanpa mengubah arsip', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    PublicationFile::factory()->for($publication)->create([
        'size' => UploadPublicationFile::MAX_TOTAL_BYTES - $file->size + 1,
    ]);

    expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false))
        ->toThrow(ValidationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($file->path);
});

it('menolak dokumen aktif dengan path yang tidak dikelola', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    $file->forceFill(['path' => 'manual/dokumen.pdf'])->save();

    expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false))
        ->toThrow(ValidationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1);
});

it('mencatat pengunggah versi aktif secara terpisah dari pengunggah awal', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    expect($file->current_version_uploaded_by)->toBe($admin->id)
        ->and($file->currentVersionUploader->is($admin))->toBeTrue();

    $updated = correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false);
    expect($updated->refresh()->current_version_uploaded_by)->toBe($admin->id)
        ->and($updated->currentVersionUploader->is($admin))->toBeTrue();
});

it('menolak alasan koreksi kosong atau terlalu panjang', function (string $note) {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    expect(fn () => app(CorrectApprovedPublicationFile::class)->handle(
        $admin,
        $publication->id,
        $file->id,
        $statusLogId,
        null,
        publicationVersioningUpload(),
        $note,
        false,
    ))->toThrow(ValidationException::class);
    expect(PublicationFileVersion::query()->count())->toBe(0);
})->with(['', '   ', str_repeat('a', 5001)]);

it('rollback arsip dan metadata jika pencatatan audit gagal serta membersihkan file baru', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    $oldPath = $file->path;
    Event::listen('eloquent.creating: '.PublicationActivityLog::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan audit dokumen');
    });

    try {
        expect(fn () => correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false))
            ->toThrow(RuntimeException::class, 'Simulasi kegagalan audit dokumen');
    } finally {
        Event::forget('eloquent.creating: '.PublicationActivityLog::class);
    }

    expect(PublicationFileVersion::query()->count())->toBe(0)
        ->and($publication->activityLogs()->count())->toBe(0)
        ->and($file->refresh()->current_version)->toBe(1)
        ->and($file->path)->toBe($oldPath);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($oldPath);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([$oldPath]);
});

it('melindungi arsip dari mekanisme pembersihan orphan', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false);
    $archive = PublicationFileVersion::query()->sole();

    expect(app(PublicationFileCleanup::class)->isReferenced($archive->path))->toBeTrue()
        ->and(app(PublicationFileCleanup::class)->removeIfUnreferenced($archive->path))->toBeFalse();
    Storage::disk(UploadPublicationFile::DISK)->assertExists($archive->path);
});

it('membatasi unduhan versi arsip hanya untuk admin terverifikasi', function (string $actorKind) {
    [$admin, $owner, $coAuthor, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: true);
    assert($coAuthor instanceof User);
    correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), true);
    $archive = PublicationFileVersion::query()->sole();
    $url = route('publications.files.versions.download', [
        'publication' => $publication->id,
        'file' => $file->id,
        'version' => $archive->id,
    ]);
    $actor = match ($actorKind) {
        'admin' => $admin,
        'pemilik' => $owner,
        default => $coAuthor,
    };

    $response = $this->actingAs($actor)->get($url);
    if ($actorKind === 'admin') {
        $response->assertOk()
            ->assertDownload('Naskah-Awal.pdf')
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertStreamedContent(publicationVersioningPdf());
        expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
    } else {
        $response->assertForbidden();
    }
})->with(['admin', 'pemilik', 'co-author']);

it('menolak unduhan arsip tanpa autentikasi', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false);
    $archive = PublicationFileVersion::query()->sole();

    $this->get(route('publications.files.versions.download', [
        'publication' => $publication->id,
        'file' => $file->id,
        'version' => $archive->id,
    ]))->assertRedirect(route('login'));
});

it('menolak pasangan publikasi, file, dan versi arsip yang tidak cocok', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false);
    $archive = PublicationFileVersion::query()->sole();
    $otherPublication = Publication::factory()->for($admin, 'creator')->create();

    $this->actingAs($admin)->get(route('publications.files.versions.download', [
        'publication' => $otherPublication->id,
        'file' => $file->id,
        'version' => $archive->id,
    ]))->assertNotFound();
});

it('mencegah perubahan atau penghapusan arsip versi melalui model', function () {
    [$admin,,, $publication, $file, $statusLogId] = publicationVersioningFixture(multipleAuthors: false);
    correctPublicationVersion($admin, $publication, $file, $statusLogId, publicationVersioningUpload(), false);
    $archive = PublicationFileVersion::query()->sole();
    $archive->reason = 'Manipulasi histori';

    expect(fn () => $archive->save())->toThrow(ValidationException::class)
        ->and(fn () => $archive->delete())->toThrow(ValidationException::class);
    expect($archive->fresh()->reason)->toBe('Penggantian dokumen berdasarkan naskah resmi terbaru.');
});
