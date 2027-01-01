<?php

use App\Actions\Publications\ManagePublicationAuthors;
use App\Actions\Publications\ManagePublicationConsent;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\AccountStatus;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Storage::fake(UploadPublicationFile::DISK);
    Storage::fake('public');
});

/** @return array{User, User, User, Publication} */
function publicationUploadFixture(PublicationType $type = PublicationType::Article): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $student->studentProfile()->create([
        'nim' => str_pad((string) $student->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
    ]);
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $lecturer->lecturerProfile()->create(['nidn' => str_pad((string) $lecturer->id, 10, '0', STR_PAD_LEFT)]);
    $publication = Publication::factory()->for($admin, 'creator')->create(['type' => $type]);
    $publication = app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
        'submitted_for' => $student->id,
        'authors' => [
            ['user_id' => $student->id, 'name' => $student->name],
            ['user_id' => $lecturer->id, 'name' => $lecturer->name],
        ],
    ]);

    return [$admin, $student, $lecturer, $publication];
}

/** Small PDF with an actual page and xref table, not a fake MIME declaration. */
function publicationUploadPdf(): string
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

    return $pdf."trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
}

function publicationUploadImage(string $format): string
{
    $encoded = match ($format) {
        'png' => 'iVBORw0KGgoAAAANSUhEUgAAAAQAAAAECAIAAAAmkwkpAAAAFElEQVR4nGOs6NnCAANMDEgANwcAVrgBwBSIqKYAAAAASUVORK5CYII=',
        'jpg' => '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpLDAxNDQ0Hyc5PTgyPC4zNDL/2wBDAQkJCQwLDBgNDRgyIRwhMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjL/wAARCAAEAAQDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEAPwC3RRRXqHGf/9k=',
    };

    return base64_decode($encoded, true) ?: throw new RuntimeException('Fixture gambar tidak valid.');
}

function publicationUploadFile(string $name = 'Naskah Uji.pdf', ?string $contents = null): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents ?? publicationUploadPdf());
}

it('menyimpan dokumen aktual pada disk privat dan mencatat metadata server', function (PublicationType $type, PublicationFileCategory $category, string $format, string $mime) {
    [$admin, , , $publication] = publicationUploadFixture($type);
    $bytes = $format === 'pdf' ? publicationUploadPdf() : publicationUploadImage($format);
    $file = publicationUploadFile('Dokumen Uji.'.$format, $bytes);
    $record = app(UploadPublicationFile::class)->upload($admin, $publication->id, $category, $file);
    $record->refresh();
    $disk = Storage::disk(UploadPublicationFile::DISK);

    expect($record->publication_id)->toBe($publication->id)
        ->and($record->uploaded_by)->toBe($admin->id)
        ->and($record->category)->toBe($category)
        ->and($record->mime_type)->toBe($mime)
        ->and($record->size)->toBe(strlen($bytes))
        ->and($record->checksum)->toBe(hash('sha256', $bytes))
        ->and($record->original_name)->toBe('Dokumen Uji.'.$format)
        ->and($record->is_public)->toBeFalse()
        ->and($record->disk)->toBe(UploadPublicationFile::DISK)
        ->and($record->path)->toMatch('#^'.$publication->id.'/'.$category->value.'/[a-f0-9-]{36}\\.'.$format.'$#')
        ->and($disk->get($record->path))->toBe($bytes)
        ->and($record->toArray())->not->toHaveKey('path')
        ->and($publication->refresh()->status)->toBe(PublicationStatus::Draft);
    $disk->assertExists($record->path);
    Storage::disk('public')->assertMissing($record->path);
})->with([
    'artikel PDF' => [PublicationType::Article, PublicationFileCategory::Manuscript, 'pdf', 'application/pdf'],
    'buku PNG' => [PublicationType::Book, PublicationFileCategory::BookCover, 'png', 'image/png'],
    'hki JPEG' => [PublicationType::Hki, PublicationFileCategory::Certificate, 'jpg', 'image/jpeg'],
]);

it('menerima unggahan pemilik saat revisi dan membatalkan konfirmasi co-author', function () {
    [$admin, $owner, , $publication] = publicationUploadFixture();
    app(ManagePublicationConsent::class)->save($admin, $publication->id, true);
    $publication->refresh()->forceFill(['status' => PublicationStatus::RevisionRequired, 'submitted_at' => now()])->save();

    $file = app(UploadPublicationFile::class)->upload($owner, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile());
    expect($file->uploaded_by)->toBe($owner->id)
        ->and($publication->refresh()->author_consent_confirmed_at)->toBeNull()
        ->and($publication->author_consent_confirmed_by)->toBeNull()
        ->and($publication->status)->toBe(PublicationStatus::RevisionRequired);
});

it('menghasilkan lokasi berbeda untuk dua dokumen bernama sama', function () {
    [$admin, , , $publication] = publicationUploadFixture();
    $action = app(UploadPublicationFile::class);
    $first = $action->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile());
    $second = $action->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile());
    expect($first->path)->not->toBe($second->path)
        ->and($publication->files()->count())->toBe(2);
    Storage::disk(UploadPublicationFile::DISK)->assertExists([$first->path, $second->path]);
});

it('menolak kategori yang tidak sesuai jenis publikasi', function () {
    [$admin, , , $publication] = publicationUploadFixture(PublicationType::Hki);
    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile()))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_files', 0);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([]);
});

it('menolak isi atau ekstensi dokumen yang tidak sesuai tanpa mereset persetujuan', function (string $scenario) {
    [$admin, , , $publication] = publicationUploadFixture();
    app(ManagePublicationConsent::class)->save($admin, $publication->id, true);
    [$name, $bytes, $category] = match ($scenario) {
        'teks palsu' => ['palsu.pdf', 'Ini bukan PDF.', PublicationFileCategory::Manuscript],
        'ekstensi salah' => ['gambar.pdf', publicationUploadImage('png'), PublicationFileCategory::SupportingDocument],
        'gambar naskah' => ['gambar.png', publicationUploadImage('png'), PublicationFileCategory::Manuscript],
        'kosong' => ['kosong.pdf', '', PublicationFileCategory::Manuscript],
        'svg' => ['gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>', PublicationFileCategory::SupportingDocument],
    };
    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, $category, publicationUploadFile($name, $bytes)))->toThrow(ValidationException::class);
    expect($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id)
        ->and(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([]);
    $this->assertDatabaseCount('publication_files', 0);
})->with(['teks palsu', 'ekstensi salah', 'gambar naskah', 'kosong', 'svg']);

it('menolak unggahan yang gagal pada lapisan PHP', function () {
    [$admin, , , $publication] = publicationUploadFixture();
    $valid = publicationUploadFile();
    $failed = new UploadedFile($valid->getPathname(), 'gagal.pdf', 'application/pdf', UPLOAD_ERR_PARTIAL, true);
    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, $failed))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_files', 0);
});

it('mengabaikan MIME yang diklaim klien dan membaca isi berkas', function () {
    [$admin, , , $publication] = publicationUploadFixture();
    $actual = publicationUploadFile();
    $file = new UploadedFile($actual->getPathname(), 'Naskah.PDF', 'application/octet-stream', UPLOAD_ERR_OK, true);
    $record = app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, $file);
    expect($record->mime_type)->toBe('application/pdf');
});

it('memeriksa ukuran aktual meskipun ukuran yang dilaporkan fixture lebih kecil', function (string $format, int $limit) {
    [$admin, , , $publication] = publicationUploadFixture();
    $contents = $format === 'pdf' ? publicationUploadPdf() : publicationUploadImage($format);
    // Padding intentionally exercises the size limit; these are not production documents.
    $bytes = str_pad($contents, $limit * 1024 * 1024 + 1, ' ');
    $file = publicationUploadFile('besar.'.$format, $bytes)->size(1);
    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::SupportingDocument, $file))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_files', 0);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([]);
})->with([['pdf', 20], ['png', 5], ['jpg', 5]]);

it('membatasi jumlah dokumen tanpa menulis berkas baru', function () {
    [$admin, , , $publication] = publicationUploadFixture();
    PublicationFile::factory()->count(UploadPublicationFile::MAX_FILES)->for($publication)->create();
    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile()))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_files', UploadPublicationFile::MAX_FILES);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([]);
});

it('membatasi ukuran gabungan seluruh kategori dokumen', function () {
    [$admin, , , $publication] = publicationUploadFixture();
    PublicationFile::factory()->count(5)->for($publication)->create(['size' => 20 * 1024 * 1024]);
    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::SupportingDocument, publicationUploadFile()))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_files', 5);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([]);
});

it('menolak perubahan pada status yang terkunci', function (PublicationStatus $status) {
    [$admin, , , $publication] = publicationUploadFixture();
    $publication->forceFill(['status' => $status, 'submitted_at' => now()])->save();
    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile()))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_files', 0);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([]);
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('menolak co-author lain dan akun yang tidak berwenang', function (string $who) {
    [, $owner, $coAuthor, $publication] = publicationUploadFixture();
    $actor = match ($who) {
        'co-author' => $coAuthor,
        'pengguna lain' => User::factory()->create(),
        'nonaktif' => $owner,
    };
    if ($who === 'nonaktif') {
        User::query()->whereKey($owner->id)->update(['account_status' => AccountStatus::Inactive->value]);
    }
    expect(fn () => app(UploadPublicationFile::class)->upload($actor, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile()))->toThrow(HttpException::class);
    $this->assertDatabaseCount('publication_files', 0);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([]);
})->with(['co-author', 'pengguna lain', 'nonaktif']);

it('menghapus file baru jika insert metadata gagal dan menjaga file lama', function () {
    [$admin, , , $publication] = publicationUploadFixture();
    $action = app(UploadPublicationFile::class);
    $existing = $action->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile());
    app(ManagePublicationConsent::class)->save($admin, $publication->id, true);

    $event = 'eloquent.created: '.PublicationFile::class;
    Event::listen($event, function (): void {
        throw new RuntimeException('Simulasi kegagalan setelah insert metadata');
    });
    try {
        expect(fn () => $action->upload($admin, $publication->id, PublicationFileCategory::SupportingDocument, publicationUploadFile()))->toThrow(RuntimeException::class, 'Simulasi kegagalan setelah insert metadata');
    } finally {
        Event::forget($event);
    }
    $this->assertDatabaseCount('publication_files', 1);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([$existing->path])
        ->and($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
});

it('membersihkan hasil tulis parsial jika filesystem gagal', function () {
    [$admin, , , $publication] = publicationUploadFixture();
    app(ManagePublicationConsent::class)->save($admin, $publication->id, true);
    $realDisk = Storage::disk(UploadPublicationFile::DISK);
    $failingDisk = Mockery::mock(FilesystemAdapter::class);
    $failingDisk->shouldReceive('exists')->once()->andReturnFalse();
    $failingDisk->shouldReceive('put')->once()->andReturnUsing(function (string $path) use ($realDisk): bool {
        $realDisk->put($path, 'partial');

        return false;
    });
    $failingDisk->shouldReceive('delete')->once()->andReturnUsing(fn (string $path): bool => $realDisk->delete($path));
    Storage::partialMock()->shouldReceive('disk')->with(UploadPublicationFile::DISK)->andReturn($failingDisk);

    expect(fn () => app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationUploadFile()))->toThrow(RuntimeException::class, 'Penyimpanan dokumen publikasi gagal.');
    $this->assertDatabaseCount('publication_files', 0);
    expect($realDisk->allFiles())->toBe([])
        ->and($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
});
