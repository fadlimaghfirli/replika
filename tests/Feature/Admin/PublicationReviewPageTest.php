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
use App\Models\Indexing;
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

function reviewPageStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

/** @return array<string, mixed> */
function reviewPageInformation(User $owner, int $fieldId): array
{
    return [
        'title' => 'Publikasi wizard', 'abstract' => 'Abstrak wizard', 'keywords' => ['Informatika'],
        'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$fieldId],
    ];
}

/** @return array{User, User, Publication, int} */
function reviewPageFixture(PublicationType $type = PublicationType::Article, bool $complete = true): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = reviewPageStudent();
    $field = FieldOfStudy::create(['name' => 'Bidang wizard']);
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($complete) {
        $publication = $drafts->saveInformation($admin, $publication->id, reviewPageInformation($owner, $field->id), true);
        $metadata = match ($type) {
            PublicationType::Article => [
                'article_type_id' => ArticleType::create(['name' => 'Jurnal wizard'])->id,
                'journal_name' => 'Jurnal Uji', 'publisher' => null, 'issn' => null, 'eissn' => null,
                'volume' => null, 'issue' => null, 'pages' => null, 'doi' => null,
                'publication_date' => '2020-06-10', 'sinta_rank' => 2, 'indexing_ids' => [Indexing::create(['name' => 'Indeks uji review'])->id], 'publication_url' => null,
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
        $publication = app(ManagePublicationWizard::class)->saveAuthors($admin, $publication->id, reviewPageInput($owner), true);
    }

    return [$admin, $owner, $publication, $field->id];
}

function reviewPageUrl(Publication $publication): string
{
    $kind = match ($publication->type) {
        PublicationType::Article => 'artikel',
        PublicationType::Book => 'buku',
        PublicationType::Hki => 'hki',
    };

    return '/admin/'.$kind.'/'.$publication->id.'/wizard/review';
}

function reviewPageInput(User $owner, bool $advance = false): array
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

function reviewPagePdf(): string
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

function reviewPageUpload(string $name = 'Naskah.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, reviewPagePdf());
}

/** @return array{User, User, Publication, int} */
function reviewPageReady(PublicationType $type = PublicationType::Article, bool $separateProof = true): array
{
    [$admin, $owner, $publication, $fieldId] = reviewPageFixture($type);
    $categories = match ($type) {
        PublicationType::Article => $separateProof ? [PublicationFileCategory::Manuscript, PublicationFileCategory::PublicationProof] : [PublicationFileCategory::Manuscript],
        PublicationType::Book => [PublicationFileCategory::PublicationProof, PublicationFileCategory::BookCover],
        PublicationType::Hki => [PublicationFileCategory::Certificate],
    };
    foreach ($categories as $category) {
        app(UploadPublicationFile::class)->upload($admin, $publication->id, $category, reviewPageUpload());
    }
    $publication = app(ManagePublicationWizard::class)->advanceFromFiles($admin, $publication->id, ! $separateProof);

    return [$admin, $owner, $publication, $fieldId];
}

function reviewPagePayload(bool $confirmed = true, bool $declaration = false): array
{
    return ['confirmed' => $confirmed, 'article_manuscript_shows_publication' => $declaration];
}

it('menampilkan ringkasan aktual dan kelengkapan ketiga jenis publikasi', function (PublicationType $type, string $label, string $value, int $documents) {
    [$admin, $owner, $publication] = reviewPageReady($type);
    $url = reviewPageUrl($publication);
    $file = $publication->files()->orderBy('id')->firstOrFail();
    $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/review')->where('publication.current_step', 5)
        ->where('information.Judul publikasi', 'Publikasi wizard')->where('information.Pemilik pengajuan', $owner->name)
        ->where('information.Bidang keilmuan', 'Bidang wizard')->where('metadata.'.$label, $value)
        ->has('authors', 2)->where('authors.0.name', 'Penulis Eksternal')->where('authors.1.name', 'Nama sesuai karya')
        ->where('authors.1.is_owner', true)->where('authors.1.is_corresponding', true)
        ->has('documents', $documents)->where('documents.0.download_url', route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]))
        ->missing('documents.0.path')->missing('documents.0.disk')->missing('documents.0.checksum')
        ->where('review.ready', false)->where('review.consent_required', true)->where('review.consent_confirmed', false)
        ->has('review.steps.5.author_consent', 1)->has('editUrls', 4));
    $this->get(str_replace('/wizard/review', '', $url))->assertOk()->assertInertia(fn (Assert $page) => $page->where('publication.wizard_url', url($url)));
    expect($publication->refresh()->author_consent_confirmed_at)->toBeNull()->and($publication->statusLogs()->count())->toBe(1);
})->with([
    [PublicationType::Article, 'Nama jurnal / prosiding', 'Jurnal Uji', 2],
    [PublicationType::Book, 'Penerbit', 'Penerbit Uji', 2],
    [PublicationType::Hki, 'Nomor pencatatan', '000123', 1],
]);

it('menampilkan SINTA dan indeksasi dari metadata terstruktur', function () {
    [$admin, , $publication] = reviewPageReady();
    $this->actingAs($admin)->get(reviewPageUrl($publication))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('metadata.Peringkat SINTA', 'SINTA 2')->where('metadata.Indeksasi', 'Indeks uji review'));
});

it('mencatat persetujuan dan memeriksa ulang tanpa mengirim pengajuan', function () {
    [$admin, , $publication] = reviewPageReady();
    $url = reviewPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url, reviewPagePayload())->assertRedirect($url)->assertSessionHasNoErrors();
    $publication->refresh();
    expect($publication->author_consent_confirmed_by)->toBe($admin->id)->and($publication->author_consent_confirmed_at)->not->toBeNull()
        ->and($publication->status)->toBe(PublicationStatus::Draft)->and($publication->submitted_at)->toBeNull()->and($publication->statusLogs()->count())->toBe(1);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', true)
        ->where('review.consent_confirmed', true)->where('consent.recorded_by', $admin->name));
    $this->patch($url, reviewPagePayload(false))->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->refresh()->author_consent_confirmed_at)->toBeNull()->and($publication->author_consent_confirmed_by)->toBeNull();
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', false));
});

it('mengharuskan deklarasi bukti terbit artikel dikonfirmasi ulang', function () {
    [$admin, , $publication] = reviewPageReady(separateProof: false);
    $url = reviewPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('articleManuscriptShowsPublication', false)->where('review.steps.4', fn ($errors) => isset($errors['files.publication_proof'])));
    $this->from($url)->patch($url, reviewPagePayload(true, true))->assertRedirect($url.'?article_manuscript_shows_publication=1')->assertSessionHasNoErrors();
    $this->get($url.'?article_manuscript_shows_publication=1')->assertOk()->assertInertia(fn (Assert $page) => $page->where('articleManuscriptShowsPublication', true)->where('review.ready', true));
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', false)->where('review.consent_confirmed', true));
});

it('tidak memerlukan konfirmasi co author untuk penulis tunggal', function () {
    [$admin, $owner, $publication] = reviewPageReady();
    app(ManagePublicationWizard::class)->saveAuthors($admin, $publication->id, [
        'submitted_for' => $owner->id,
        'authors' => [['user_id' => $owner->id, 'name' => $owner->name, 'affiliation' => null, 'is_corresponding' => false]],
    ]);
    $url = reviewPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', true)->where('review.consent_required', false));
    $this->from($url)->patch($url, reviewPagePayload())->assertRedirect($url)->assertSessionHasErrors('author_consent');
    $this->patch($url, reviewPagePayload(false))->assertRedirect($url)->assertSessionHasNoErrors();
});

it('menunjukkan ketidaklengkapan informasi dan file setelah progres tercapai', function () {
    [$admin, $owner, $publication, $fieldId] = reviewPageReady();
    app(ManagePublicationWizard::class)->saveReview($admin, $publication->id, true);
    app(ManagePublicationDraft::class)->saveInformation($admin, $publication->id, [...reviewPageInformation($owner, $fieldId), 'title' => null]);
    $file = $publication->files()->firstOrFail();
    Storage::disk(UploadPublicationFile::DISK)->delete($file->path);
    $this->actingAs($admin)->get(reviewPageUrl($publication))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('review.ready', false)->where('publication.current_step', 5)->has('review.steps.1.title', 1)
        ->where('review.consent_confirmed', false)->where('review.steps.4', fn ($errors) => isset($errors['files.'.$file->id])));
});

it('mencegah akses review sebelum langkah kelima', function () {
    [$admin, , $publication] = reviewPageFixture();
    $url = reviewPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertRedirect(str_replace('/review', '/dokumen', $url));
    $this->patch($url, reviewPagePayload())->assertForbidden();
});

it('menolak konfirmasi dengan payload tidak valid', function (array $payload, string $key) {
    [$admin, , $publication] = reviewPageReady();
    $url = reviewPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url, $payload)->assertRedirect($url)->assertSessionHasErrors($key);
    expect($publication->refresh()->author_consent_confirmed_at)->toBeNull();
})->with([
    [[], 'confirmed'],
    [['confirmed' => true, 'article_manuscript_shows_publication' => 'invalid'], 'article_manuscript_shows_publication'],
]);

it('menolak jenis URL yang salah dan akses non admin', function () {
    [$admin, $owner, $publication] = reviewPageReady();
    $url = reviewPageUrl($publication);
    $wrong = str_replace('/artikel/', '/buku/', $url);
    $this->actingAs($admin)->get($wrong)->assertNotFound();
    $this->patch($wrong, reviewPagePayload())->assertNotFound();
    $this->actingAs($owner)->get($url)->assertForbidden();
    $this->patch($url, reviewPagePayload())->assertForbidden();
});

it('menolak review pada status terkunci', function (PublicationStatus $status) {
    [$admin, , $publication] = reviewPageReady();
    $publication->status = $status;
    $publication->submitted_at = now();
    $publication->save();
    $url = reviewPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertForbidden();
    $this->patch($url, reviewPagePayload())->assertForbidden();
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan penyimpanan review saat perlu revisi tanpa mengubah status', function () {
    [$admin, , $publication] = reviewPageReady();
    $publication->status = PublicationStatus::RevisionRequired;
    $publication->submitted_at = now();
    $publication->save();
    $url = reviewPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url, reviewPagePayload())->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->refresh()->status)->toBe(PublicationStatus::RevisionRequired)->and($publication->author_consent_confirmed_by)->toBe($admin->id);
});
