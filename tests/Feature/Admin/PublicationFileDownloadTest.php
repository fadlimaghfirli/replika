<?php

use App\Actions\Publications\ManagePublicationAuthors;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\AccountStatus;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\User;
use App\Policies\PublicationFilePolicy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake(UploadPublicationFile::DISK);
});

/** @return array{User, User, User, User, Publication} */
function publicationDownloadFixture(PublicationType $type = PublicationType::Article): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $owner->studentProfile()->create([
        'nim' => str_pad((string) $owner->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2023,
    ]);
    $coAuthor = User::factory()->withRole(UserRole::Dosen)->create();
    $coAuthor->lecturerProfile()->create(['nidn' => str_pad((string) $coAuthor->id, 10, '0', STR_PAD_LEFT)]);
    $other = User::factory()->withRole(UserRole::Dosen)->create();
    $other->lecturerProfile()->create(['nidn' => str_pad((string) $other->id, 10, '0', STR_PAD_LEFT)]);
    $publication = Publication::factory()->for($admin, 'creator')->create(['type' => $type]);
    $publication = app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
        'submitted_for' => $owner->id,
        'authors' => [
            ['user_id' => $owner->id, 'name' => $owner->name],
            ['user_id' => $coAuthor->id, 'name' => $coAuthor->name],
        ],
    ]);

    return [$admin, $owner, $coAuthor, $other, $publication];
}

/** Seed actual bytes on fake storage; upload format validation is tested separately. */
function publicationDownloadDocument(Publication $publication, PublicationFileCategory $category = PublicationFileCategory::Manuscript, string $name = 'Naskah Uji.pdf'): PublicationFile
{
    $path = $publication->id.'/'.$category->value.'/'.Str::uuid().'.pdf';
    $contents = 'Isi dokumen pengujian unduhan.';
    Storage::disk(UploadPublicationFile::DISK)->put($path, $contents);

    return PublicationFile::factory()->for($publication)->create([
        'category' => $category,
        'original_name' => $name,
        'path' => $path,
        'size' => strlen($contents),
        'checksum' => hash('sha256', $contents),
    ]);
}

function publicationDownloadUrl(Publication $publication, PublicationFile $file): string
{
    return route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]);
}

it('menemukan policy unduhan melalui Gate', function () {
    expect(Gate::getPolicyFor(PublicationFile::class))->toBeInstanceOf(PublicationFilePolicy::class);
});

it('mengizinkan pengelola mengunduh bukti persetujuan privat dengan header aman', function (string $actor) {
    [$admin, $owner, , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication, PublicationFileCategory::AuthorConsent);
    $response = $this->actingAs($actor === 'admin' ? $admin : $owner)->get(publicationDownloadUrl($publication, $file));
    $response->assertOk()
        ->assertDownload('Naskah Uji.pdf')
        ->assertHeader('Content-Type', 'application/octet-stream')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertStreamedContent('Isi dokumen pengujian unduhan.');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
})->with(['admin', 'pemilik']);

it('menerapkan batas kategori unduhan co-author setelah submit', function (PublicationType $type, PublicationFileCategory $category, bool $allowed) {
    [, , $coAuthor, , $publication] = publicationDownloadFixture($type);
    $file = publicationDownloadDocument($publication, $category);
    $publication->forceFill(['status' => PublicationStatus::Submitted, 'submitted_at' => now()])->save();
    $response = $this->actingAs($coAuthor)->get(publicationDownloadUrl($publication, $file));
    if ($allowed) {
        $response->assertOk()->assertDownload('Naskah Uji.pdf')->assertStreamedContent('Isi dokumen pengujian unduhan.');
    } else {
        $response->assertForbidden();
    }
})->with([
    'naskah' => [PublicationType::Article, PublicationFileCategory::Manuscript, true],
    'bukti terbit' => [PublicationType::Article, PublicationFileCategory::PublicationProof, true],
    'cover' => [PublicationType::Book, PublicationFileCategory::BookCover, true],
    'sertifikat' => [PublicationType::Hki, PublicationFileCategory::Certificate, true],
    'karya' => [PublicationType::Hki, PublicationFileCategory::HkiWork, true],
    'persetujuan' => [PublicationType::Article, PublicationFileCategory::AuthorConsent, false],
    'pendukung' => [PublicationType::Article, PublicationFileCategory::SupportingDocument, false],
]);

it('menolak co-author pada draft awal', function () {
    [, , $coAuthor, , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $this->actingAs($coAuthor)->get(publicationDownloadUrl($publication, $file))->assertForbidden();
});

it('menolak pengguna lain walaupun publikasi dan file ditandai publik', function () {
    [$admin, , , $other, $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $publication->forceFill([
        'status' => PublicationStatus::Approved,
        'submitted_at' => now(),
        'approved_at' => now(),
        'published_at' => now(),
        'published_by' => $admin->id,
    ])->save();
    $file->forceFill(['is_public' => true])->save();
    $this->actingAs($other)->get(publicationDownloadUrl($publication, $file))->assertForbidden();
});

it('mengharuskan autentikasi pada endpoint unduhan', function () {
    [, , , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $this->get(publicationDownloadUrl($publication, $file))->assertRedirect(route('login'));
});

it('menolak pasangan ID publikasi dan file yang berbeda bahkan bagi admin', function () {
    [$admin, , , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $otherPublication = Publication::factory()->for($admin, 'creator')->create();
    $this->actingAs($admin)->get(publicationDownloadUrl($otherPublication, $file))->assertNotFound();
});

it('mengembalikan 404 jika metadata ada tetapi file fisik hilang', function () {
    [$admin, , , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    Storage::disk(UploadPublicationFile::DISK)->delete($file->path);
    $this->actingAs($admin)->get(publicationDownloadUrl($publication, $file))->assertNotFound();
});

it('menolak lokasi di luar penyimpanan yang dikelola', function (string $scenario) {
    [$admin, , , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $file->forceFill($scenario === 'disk' ? ['disk' => 'public'] : ['path' => 'testing/'.Str::uuid().'.pdf'])->save();
    $this->actingAs($admin)->get(publicationDownloadUrl($publication, $file))->assertNotFound();
})->with(['disk', 'path']);

it('menolak akses akun pemilik yang dinonaktifkan', function () {
    [, $owner, , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $owner->forceFill(['account_status' => AccountStatus::Inactive])->save();
    $this->actingAs($owner)->get(publicationDownloadUrl($publication, $file))->assertRedirect(route('login'));
});

it('menolak akses pemilik yang belum terverifikasi', function () {
    [, $owner, , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $owner->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($owner)->get(publicationDownloadUrl($publication, $file))->assertRedirect(route('verification.notice'));
});

it('mencabut hak unduhan co-author yang dikeluarkan dari kepenulisan', function () {
    [$admin, $owner, $coAuthor, , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication);
    $publication->forceFill(['status' => PublicationStatus::RevisionRequired, 'submitted_at' => now()])->save();
    app(ManagePublicationAuthors::class)->save($admin, $publication->id, [
        'submitted_for' => $owner->id,
        'authors' => [['user_id' => $owner->id, 'name' => $owner->name]],
    ]);
    $this->actingAs($coAuthor)->get(publicationDownloadUrl($publication, $file))->assertForbidden();
});

it('menggunakan nama unduhan yang aman dengan ekstensi dari path terkelola', function () {
    [$admin, , , , $publication] = publicationDownloadFixture();
    $file = publicationDownloadDocument($publication, PublicationFileCategory::Manuscript, '../unsafe%name.php');
    $this->actingAs($admin)->get(publicationDownloadUrl($publication, $file))
        ->assertOk()->assertDownload('unsafe_name.pdf')->assertStreamedContent('Isi dokumen pengujian unduhan.');
});

function publicationDownloadPdf(): string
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

it('mengunduh byte yang sama dari dokumen hasil action upload', function () {
    [$admin, $owner, , , $publication] = publicationDownloadFixture();
    $contents = publicationDownloadPdf();
    $file = app(UploadPublicationFile::class)->upload(
        $admin,
        $publication->id,
        PublicationFileCategory::Manuscript,
        UploadedFile::fake()->createWithContent('Artikel Uji.pdf', $contents),
    );
    $this->actingAs($owner)->get(publicationDownloadUrl($publication, $file))
        ->assertOk()->assertDownload('Artikel Uji.pdf')->assertStreamedContent($contents);
});
