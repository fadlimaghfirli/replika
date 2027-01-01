<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake(UploadPublicationFile::DISK);
});

function filesPageStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

/** @return array<string, mixed> */
function filesPageInformation(User $owner, int $fieldId): array
{
    return [
        'title' => 'Publikasi wizard', 'abstract' => 'Abstrak wizard', 'keywords' => ['Informatika'],
        'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$fieldId],
    ];
}

/** @return array{User, User, Publication, int} */
function filesPageFixture(PublicationType $type = PublicationType::Article, bool $complete = true): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = filesPageStudent();
    $field = FieldOfStudy::create(['name' => 'Bidang wizard']);
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($complete) {
        $publication = $drafts->saveInformation($admin, $publication->id, filesPageInformation($owner, $field->id), true);
        $metadata = match ($type) {
            PublicationType::Article => [
                'article_type_id' => ArticleType::create(['name' => 'Jurnal wizard'])->id,
                'journal_name' => 'Jurnal Uji', 'publisher' => null, 'issn' => null, 'eissn' => null,
                'volume' => null, 'issue' => null, 'pages' => null, 'doi' => null,
                'publication_date' => '2020-06-10', 'sinta_rank' => null, 'indexing_ids' => [], 'publication_url' => null,
            ],
            PublicationType::Book => [
                'book_type_id' => BookType::create(['name' => 'Buku wizard'])->id,
                'isbn' => null, 'eisbn' => null, 'publisher' => 'Penerbit Uji', 'publisher_city' => null,
                'edition' => null, 'page_count' => null, 'language' => 'Indonesia',
                'publication_date' => '2020-06-10', 'publication_url' => null,
            ],
            PublicationType::Hki => [
                'intellectual_property_type_id' => IntellectualPropertyType::create(['name' => 'HKI wizard'])->id,
                'application_number' => null, 'registration_number' => '000123', 'application_date' => null,
                'registration_date' => '2020-06-10', 'rights_holder' => 'Pemegang hak',
                'registration_authority' => 'Instansi uji', 'reference_url' => null,
            ],
        };
        $publication = app(ManagePublicationMetadata::class)->save($admin, $publication->id, $metadata, true);
        $publication = app(ManagePublicationWizard::class)->saveAuthors($admin, $publication->id, filesPageInput($owner), true);
    }

    return [$admin, $owner, $publication, $field->id];
}

function filesPageUrl(Publication $publication): string
{
    $kind = match ($publication->type) {
        PublicationType::Article => 'artikel',
        PublicationType::Book => 'buku',
        PublicationType::Hki => 'hki',
    };

    return '/admin/'.$kind.'/'.$publication->id.'/wizard/dokumen';
}

function filesPageInput(User $owner, bool $advance = false): array
{
    return [
        'submitted_for' => $owner->id,
        'authors' => [
            ['user_id' => null, 'name' => 'Penulis Eksternal', 'affiliation' => 'Institusi luar', 'is_corresponding' => false],
            ['user_id' => $owner->id, 'name' => 'Nama sesuai karya', 'affiliation' => 'Institusi asli', 'is_corresponding' => true],
        ],
        'advance' => $advance,
    ];
}

function filesPagePdf(): string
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

function filesPageUpload(string $name = 'Naskah.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, filesPagePdf());
}

it('menampilkan kategori sesuai jenis tanpa membocorkan lokasi penyimpanan', function (PublicationType $type, array $categories) {
    [$admin, , $publication] = filesPageFixture($type);
    $this->actingAs($admin)->get(filesPageUrl($publication))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/files')->where('publication.current_step', 4)
        ->has('documents', 0)->has('categories', count($categories))
        ->where('maxFiles', 10)->where('maxTotalBytes', 100 * 1024 * 1024)
        ->where('categories', fn ($items) => collect($items)->pluck('value')->values()->all() === $categories));
})->with([
    [PublicationType::Article, ['manuscript', 'publication_proof', 'author_consent', 'supporting_document']],
    [PublicationType::Book, ['manuscript', 'publication_proof', 'book_cover', 'author_consent', 'supporting_document']],
    [PublicationType::Hki, ['certificate', 'hki_work', 'author_consent', 'supporting_document']],
]);

it('mengunggah file aktual dan menampilkan metadata aman beserta URL unduhan', function () {
    [$admin, , $publication] = filesPageFixture();
    $url = filesPageUrl($publication);
    app(ManagePublicationWizard::class)->saveReview($admin, $publication->id, true);
    $this->actingAs($admin)->from($url)->post($url, ['category' => 'manuscript', 'file' => filesPageUpload()])->assertRedirect($url)->assertSessionHasNoErrors();
    $file = $publication->files()->firstOrFail();
    Storage::disk(UploadPublicationFile::DISK)->assertExists($file->path);
    expect($publication->refresh()->author_consent_confirmed_at)->toBeNull()
        ->and($publication->current_step)->toBe(4)->and($publication->status)->toBe(PublicationStatus::Draft);
    $download = route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('documents', 1)->where('documents.0.id', $file->id)->where('documents.0.category', 'manuscript')
        ->where('documents.0.original_name', 'Naskah.pdf')->where('documents.0.download_url', $download)
        ->missing('documents.0.path')->missing('documents.0.disk')->missing('documents.0.checksum'));
    $this->get($download)->assertOk()->assertDownload('Naskah.pdf');
});

it('mengganti dokumen dengan record baru dan menghapus dokumen melalui HTTP', function () {
    [$admin, , $publication] = filesPageFixture();
    $url = filesPageUrl($publication);
    $old = app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, filesPageUpload());
    $this->actingAs($admin)->from($url)->post($url.'/'.$old->id.'/ganti', ['file' => filesPageUpload('Pengganti.pdf')])->assertRedirect($url)->assertSessionHasNoErrors();
    $file = $publication->files()->sole();
    expect($file->id)->not->toBe($old->id)->and($file->category)->toBe(PublicationFileCategory::Manuscript);
    Storage::disk(UploadPublicationFile::DISK)->assertMissing($old->path);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($file->path);
    $this->delete($url.'/'.$file->id)->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->files()->count())->toBe(0);
    Storage::disk(UploadPublicationFile::DISK)->assertMissing($file->path);
});

it('mempertahankan dokumen lama jika penggantian tidak valid', function () {
    [$admin, , $publication] = filesPageFixture();
    $url = filesPageUrl($publication);
    $old = app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, filesPageUpload());
    $this->actingAs($admin)->from($url)->post($url.'/'.$old->id.'/ganti', ['file' => UploadedFile::fake()->createWithContent('rusak.pdf', 'teks biasa')])->assertRedirect($url)->assertSessionHasErrors('file');
    expect($publication->files()->sole()->id)->toBe($old->id);
    Storage::disk(UploadPublicationFile::DISK)->assertExists($old->path);
});

it('menolak kategori tidak dikenal atau tidak sesuai jenis', function (string $category) {
    [$admin, , $publication] = filesPageFixture();
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->from($url)->post($url, ['category' => $category, 'file' => filesPageUpload()])->assertRedirect($url)->assertSessionHasErrors('category');
    expect($publication->files()->count())->toBe(0);
})->with(['unknown', 'certificate']);

it('menolak file yang tidak diunggah', function () {
    [$admin, , $publication] = filesPageFixture();
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->from($url)->post($url, ['category' => 'manuscript'])->assertRedirect($url)->assertSessionHasErrors('file');
});

it('melanjutkan ke progres review jika dokumen lengkap', function (PublicationType $type, array $categories, bool $declaration) {
    [$admin, , $publication] = filesPageFixture($type);
    foreach ($categories as $category) {
        app(UploadPublicationFile::class)->upload($admin, $publication->id, $category, filesPageUpload());
    }
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url.'/lanjut', ['article_manuscript_shows_publication' => $declaration])->assertRedirect(str_replace('/dokumen', '/review', $url))->assertSessionHasNoErrors();
    expect($publication->refresh()->current_step)->toBe(5)->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->submitted_at)->toBeNull()->and($publication->statusLogs()->count())->toBe(1);
})->with([
    [PublicationType::Article, [PublicationFileCategory::Manuscript, PublicationFileCategory::PublicationProof], false],
    [PublicationType::Article, [PublicationFileCategory::Manuscript], true],
    [PublicationType::Book, [PublicationFileCategory::PublicationProof, PublicationFileCategory::BookCover], false],
    [PublicationType::Hki, [PublicationFileCategory::Certificate], false],
]);

it('menolak lanjut artikel tanpa bukti terbit atau deklarasi', function () {
    [$admin, , $publication] = filesPageFixture();
    app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, filesPageUpload());
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url.'/lanjut', ['article_manuscript_shows_publication' => false])->assertRedirect($url)->assertSessionHasErrors('files.publication_proof');
    expect($publication->refresh()->current_step)->toBe(4);
});

it('menolak lanjut jika file fisik hilang', function () {
    [$admin, , $publication] = filesPageFixture();
    $file = app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, filesPageUpload());
    Storage::disk(UploadPublicationFile::DISK)->delete($file->path);
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url.'/lanjut', ['article_manuscript_shows_publication' => true])->assertRedirect($url)->assertSessionHasErrors('files.'.$file->id);
});

it('menolak mutasi file milik publikasi lain', function () {
    [$admin, , $publication] = filesPageFixture();
    $other = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    $file = app(UploadPublicationFile::class)->upload($admin, $other->id, PublicationFileCategory::Manuscript, filesPageUpload());
    $url = filesPageUrl($publication).'/'.$file->id;
    $this->actingAs($admin)->post($url.'/ganti', ['file' => filesPageUpload()])->assertNotFound();
    $this->delete($url)->assertNotFound();
    Storage::disk(UploadPublicationFile::DISK)->assertExists($file->path);
});

it('mencegah akses sebelum mencapai langkah dokumen', function () {
    [$admin, , $publication] = filesPageFixture(complete: false);
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertRedirect(str_replace('/dokumen', '', $url));
    $this->post($url, ['category' => 'manuscript', 'file' => filesPageUpload()])->assertForbidden();
    $this->patch($url.'/lanjut', ['article_manuscript_shows_publication' => false])->assertForbidden();
});

it('menolak akses lintas jenis dan pengguna non admin', function () {
    [$admin, $owner, $publication] = filesPageFixture();
    $url = filesPageUrl($publication);
    $wrong = str_replace('/artikel/', '/buku/', $url);
    $this->actingAs($admin)->get($wrong)->assertNotFound();
    $this->post($wrong, ['category' => 'manuscript', 'file' => filesPageUpload()])->assertNotFound();
    $this->actingAs($owner)->get($url)->assertForbidden();
    $this->post($url, ['category' => 'manuscript', 'file' => filesPageUpload()])->assertForbidden();
});

it('menolak seluruh mutasi dokumen pada status terkunci', function (PublicationStatus $status) {
    [$admin, , $publication] = filesPageFixture();
    $file = app(UploadPublicationFile::class)->upload($admin, $publication->id, PublicationFileCategory::Manuscript, filesPageUpload());
    $publication->status = $status;
    $publication->submitted_at = now();
    $publication->save();
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertForbidden();
    $this->post($url, ['category' => 'manuscript', 'file' => filesPageUpload()])->assertForbidden();
    $this->post($url.'/'.$file->id.'/ganti', ['file' => filesPageUpload()])->assertForbidden();
    $this->delete($url.'/'.$file->id)->assertForbidden();
    $this->patch($url.'/lanjut', ['article_manuscript_shows_publication' => false])->assertForbidden();
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan upload pada status perlu revisi', function () {
    [$admin, , $publication] = filesPageFixture();
    $publication->status = PublicationStatus::RevisionRequired;
    $publication->submitted_at = now();
    $publication->save();
    $url = filesPageUrl($publication);
    $this->actingAs($admin)->from($url)->post($url, ['category' => 'manuscript', 'file' => filesPageUpload()])->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->refresh()->status)->toBe(PublicationStatus::RevisionRequired)->and($publication->files()->count())->toBe(1);
});
