<?php

use App\Actions\Publications\DeletePublicationFile;
use App\Actions\Publications\ManagePublicationAuthors;
use App\Actions\Publications\ManagePublicationConsent;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Storage::fake(UploadPublicationFile::DISK);
});

/** @return array{User, User, User, Publication} */
function publicationMutationFixture(PublicationType $type = PublicationType::Article): array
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
function publicationMutationPdf(): string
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

function publicationMutationFile(string $name = 'Naskah Uji.pdf', ?string $contents = null): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents ?? publicationMutationPdf());
}

/** @return array{User, User, User, Publication, PublicationFile} */
function publicationMutationWithDocument(): array
{
    [$admin, $owner, $coAuthor, $publication] = publicationMutationFixture();
    $file = app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, publicationMutationFile());
    app(ManagePublicationConsent::class)->save($admin, $publication->id, true);

    return [$admin, $owner, $coAuthor, $publication, $file];
}

it('mengganti dokumen dengan record baru dan kategori yang sama serta mereset persetujuan', function () {
    [, $owner, , $publication, $old] = publicationMutationWithDocument();
    $new = app(UploadPublicationFile::class)->replace($owner, $publication->id, $old->id, publicationMutationFile('Revisi.pdf'));
    expect($new->id)->not->toBe($old->id)
        ->and($new->path)->not->toBe($old->path)
        ->and($new->category)->toBe($old->category)
        ->and($new->uploaded_by)->toBe($owner->id)
        ->and($new->is_public)->toBeFalse()
        ->and($publication->refresh()->author_consent_confirmed_by)->toBeNull()
        ->and($publication->author_consent_confirmed_at)->toBeNull();
    $this->assertDatabaseMissing('publication_files', ['id' => $old->id]);
    $this->assertDatabaseCount('publication_files', 1);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($new->path);
    Storage::disk(UploadPublicationFile::DISK)->assertMissing($old->path);
});

it('mengizinkan penggantian ketika batas jumlah dokumen sudah tercapai', function () {
    [$admin, , , $publication, $old] = publicationMutationWithDocument();
    PublicationFile::factory()->count(UploadPublicationFile::MAX_FILES - 1)->for($publication)->create();
    $new = app(UploadPublicationFile::class)->replace($admin, $publication->id, $old->id, publicationMutationFile());
    $this->assertDatabaseCount('publication_files', UploadPublicationFile::MAX_FILES);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($new->path);
});

it('menghitung kapasitas penggantian tanpa menghitung berkas lama dua kali', function () {
    [$admin, , , $publication, $old] = publicationMutationWithDocument();
    PublicationFile::factory()->for($publication)->create(['size' => UploadPublicationFile::MAX_TOTAL_BYTES - $old->size]);
    $new = app(UploadPublicationFile::class)->replace($admin, $publication->id, $old->id, publicationMutationFile());
    expect($new->size)->toBe($old->size)
        ->and((int) $publication->files()->sum('size'))->toBe(UploadPublicationFile::MAX_TOTAL_BYTES);
});

it('menolak penggantian yang melampaui kapasitas tanpa menghilangkan file lama', function () {
    [$admin, , , $publication, $old] = publicationMutationWithDocument();
    PublicationFile::factory()->for($publication)->create(['size' => UploadPublicationFile::MAX_TOTAL_BYTES - $old->size]);
    expect(fn () => app(UploadPublicationFile::class)->replace($admin, $publication->id, $old->id, publicationMutationFile('besar.pdf', publicationMutationPdf()."\n")))->toThrow(ValidationException::class);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($old->path);
    expect($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
});

it('mempertahankan dokumen lama jika berkas pengganti tidak valid', function () {
    [$admin, , , $publication, $old] = publicationMutationWithDocument();
    expect(fn () => app(UploadPublicationFile::class)->replace($admin, $publication->id, $old->id, publicationMutationFile('palsu.pdf', 'bukan PDF')))->toThrow(ValidationException::class);
    $this->assertDatabaseHas('publication_files', ['id' => $old->id]);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([$old->path])
        ->and($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
});

it('rollback penggantian dan membersihkan file baru jika penghapusan metadata lama gagal', function () {
    [$admin, , , $publication, $old] = publicationMutationWithDocument();
    $event = 'eloquent.deleted: '.PublicationFile::class;
    Event::listen($event, function (): void {
        throw new RuntimeException('Simulasi gagal hapus');
    });
    try {
        expect(fn () => app(UploadPublicationFile::class)->replace($admin, $publication->id, $old->id, publicationMutationFile()))->toThrow(RuntimeException::class, 'Simulasi gagal hapus');
    } finally {
        Event::forget($event);
    }
    $this->assertDatabaseHas('publication_files', ['id' => $old->id]);
    $this->assertDatabaseCount('publication_files', 1);
    expect(Storage::disk(UploadPublicationFile::DISK)->allFiles())->toBe([$old->path])
        ->and($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
});

it('menghapus dokumen editable dan membatalkan persetujuan', function (PublicationStatus $status) {
    [$admin, $owner, , $publication, $old] = publicationMutationWithDocument();
    if ($status === PublicationStatus::RevisionRequired) {
        $publication->forceFill(['status' => $status, 'submitted_at' => now()])->save();
    }
    app(DeletePublicationFile::class)->delete($owner, $publication->id, $old->id);
    $this->assertDatabaseCount('publication_files', 0);
    Storage::disk(UploadPublicationFile::DISK)->assertMissing($old->path);
    expect($publication->refresh()->author_consent_confirmed_by)->toBeNull()
        ->and($publication->author_consent_confirmed_at)->toBeNull();
})->with([PublicationStatus::Draft, PublicationStatus::RevisionRequired]);

it('mempertahankan file dan konfirmasi jika transaksi penghapusan gagal', function () {
    [$admin, , , $publication, $old] = publicationMutationWithDocument();
    $event = 'eloquent.updated: '.Publication::class;
    Event::listen($event, function (): void {
        throw new RuntimeException('Simulasi gagal simpan');
    });
    try {
        expect(fn () => app(DeletePublicationFile::class)->delete($admin, $publication->id, $old->id))->toThrow(RuntimeException::class, 'Simulasi gagal simpan');
    } finally {
        Event::forget($event);
    }
    $this->assertDatabaseHas('publication_files', ['id' => $old->id]);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($old->path);
    expect($publication->refresh()->author_consent_confirmed_by)->toBe($admin->id);
});

it('menolak penggantian dan penghapusan pada status terkunci', function (PublicationStatus $status) {
    [$admin, , , $publication, $old] = publicationMutationWithDocument();
    $publication->forceFill(['status' => $status, 'submitted_at' => now()])->save();
    expect(fn () => app(UploadPublicationFile::class)->replace($admin, $publication->id, $old->id, publicationMutationFile()))->toThrow(ValidationException::class);
    expect(fn () => app(DeletePublicationFile::class)->delete($admin, $publication->id, $old->id))->toThrow(ValidationException::class);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($old->path);
    $this->assertDatabaseHas('publication_files', ['id' => $old->id]);
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('menolak mutasi berkas oleh co-author yang bukan pemilik', function () {
    [, , $coAuthor, $publication, $old] = publicationMutationWithDocument();
    expect(fn () => app(UploadPublicationFile::class)->replace($coAuthor, $publication->id, $old->id, publicationMutationFile()))->toThrow(HttpException::class);
    expect(fn () => app(DeletePublicationFile::class)->delete($coAuthor, $publication->id, $old->id))->toThrow(HttpException::class);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($old->path);
});

it('menolak ID berkas milik publikasi lain', function () {
    [$admin, , , , $old] = publicationMutationWithDocument();
    $other = Publication::factory()->for($admin, 'creator')->create();
    expect(fn () => app(UploadPublicationFile::class)->replace($admin, $other->id, $old->id, publicationMutationFile()))->toThrow(ModelNotFoundException::class);
    expect(fn () => app(DeletePublicationFile::class)->delete($admin, $other->id, $old->id))->toThrow(ModelNotFoundException::class);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($old->path);
});

it('menolak mutasi path yang bukan dikelola action upload', function () {
    [$admin, , , $publication] = publicationMutationFixture();
    $foreign = PublicationFile::factory()->for($publication)->create();
    Storage::disk(UploadPublicationFile::DISK)->put($foreign->path, 'fixture');
    expect(fn () => app(UploadPublicationFile::class)->replace($admin, $publication->id, $foreign->id, publicationMutationFile()))->toThrow(ValidationException::class);
    expect(fn () => app(DeletePublicationFile::class)->delete($admin, $publication->id, $foreign->id))->toThrow(ValidationException::class);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($foreign->path);
});

it('memeriksa orphan tanpa menghapus secara default dan hanya menghapus kandidat aman dengan opsi eksplisit', function () {
    [, , , $publication, $record] = publicationMutationWithDocument();
    $disk = Storage::disk(UploadPublicationFile::DISK);
    $oldOrphan = $publication->id.'/manuscript/'.Str::uuid().'.pdf';
    $freshOrphan = $publication->id.'/manuscript/'.Str::uuid().'.pdf';
    $unknown = 'manual/keep.pdf';
    foreach ([$oldOrphan, $freshOrphan, $unknown] as $path) {
        $disk->put($path, publicationMutationPdf());
    }
    foreach ([$oldOrphan, $unknown, $record->path] as $path) {
        expect(touch($disk->path($path), time() - 48 * 3600))->toBeTrue();
    }
    clearstatcache();

    $this->artisan('publications:reconcile-files')->expectsOutput('Kandidat: 1; dihapus: 0; gagal: 0')->assertSuccessful();
    $disk->assertExists([$oldOrphan, $freshOrphan, $unknown, $record->path]);
    $this->artisan('publications:reconcile-files', ['--delete' => true])->expectsOutput('Kandidat: 1; dihapus: 1; gagal: 0')->assertSuccessful();
    $disk->assertMissing($oldOrphan);
    $disk->assertExists([$freshOrphan, $unknown, $record->path]);
    $this->assertDatabaseHas('publication_files', ['id' => $record->id]);
});
