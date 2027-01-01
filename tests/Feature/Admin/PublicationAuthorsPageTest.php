<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function authorsPageStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

/** @return array<string, mixed> */
function authorsPageInformation(User $owner, int $fieldId): array
{
    return [
        'title' => 'Publikasi wizard', 'abstract' => 'Abstrak wizard', 'keywords' => ['Informatika'],
        'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$fieldId],
    ];
}

/** @return array{User, User, Publication, int} */
function authorsPageFixture(PublicationType $type = PublicationType::Article, bool $complete = true): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = authorsPageStudent();
    $field = FieldOfStudy::create(['name' => 'Bidang wizard']);
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($complete) {
        $publication = $drafts->saveInformation($admin, $publication->id, authorsPageInformation($owner, $field->id), true);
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
    }

    return [$admin, $owner, $publication, $field->id];
}

function authorsPageUrl(Publication $publication): string
{
    $kind = match ($publication->type) {
        PublicationType::Article => 'artikel',
        PublicationType::Book => 'buku',
        PublicationType::Hki => 'hki',
    };

    return '/admin/'.$kind.'/'.$publication->id.'/wizard/penulis';
}

function authorsPageInput(User $owner, bool $advance = false): array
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

it('membuka langkah kepenulisan untuk ketiga jenis tanpa menambah penulis otomatis', function (PublicationType $type) {
    [$admin, $owner, $publication] = authorsPageFixture($type);
    $this->actingAs($admin)->get(authorsPageUrl($publication))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/authors')->where('publication.current_step', 3)
        ->where('submittedFor', $owner->id)->has('authors', 0)->has('ownerOptions', 1)
        ->where('ownerOptions.0.id', $owner->id));
    expect($publication->authors()->count())->toBe(0);
})->with(PublicationType::cases());

it('menyimpan penulis internal eksternal snapshot urutan dan corresponding author', function () {
    [$admin, $owner, $publication] = authorsPageFixture();
    $url = authorsPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url, authorsPageInput($owner))->assertRedirect($url)->assertSessionHasNoErrors();
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('authors', 2)->where('authors.0.user_id', null)->where('authors.0.name', 'Penulis Eksternal')
        ->where('authors.1.user_id', $owner->id)->where('authors.1.name', 'Nama sesuai karya')
        ->where('authors.1.affiliation', 'Institusi asli')->where('authors.1.is_corresponding', true));
    expect($publication->authors()->pluck('author_order')->all())->toBe([1, 2]);
    expect($publication->refresh()->current_step)->toBe(3);
});

it('mengizinkan draft tanpa penulis dan tidak mengirim pengajuan', function () {
    [$admin, $owner, $publication] = authorsPageFixture();
    $url = authorsPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url, ['submitted_for' => $owner->id, 'authors' => [], 'advance' => false])
        ->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->authors()->count())->toBe(0)->and($publication->refresh()->status)->toBe(PublicationStatus::Draft);
});

it('melanjutkan progres ke dokumen dan mempertahankan riwayat', function (PublicationType $type) {
    [$admin, $owner, $publication] = authorsPageFixture($type);
    $url = authorsPageUrl($publication);
    $this->actingAs($admin)->from($url)->patch($url, authorsPageInput($owner, true))->assertRedirect(str_replace('/penulis', '/dokumen', $url))->assertSessionHasNoErrors();
    expect($publication->refresh()->current_step)->toBe(4)->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->submitted_at)->toBeNull()->and($publication->statusLogs()->count())->toBe(1);
    $this->get(str_replace('/wizard/penulis', '', $url))->assertOk()->assertInertia(fn (Assert $page) => $page->where('publication.wizard_url', url(str_replace('/penulis', '/dokumen', $url))));
})->with(PublicationType::cases());

it('menolak lanjut bila pemilik tidak tercantum dan mempertahankan daftar sebelumnya', function () {
    [$admin, $owner, $publication] = authorsPageFixture();
    $url = authorsPageUrl($publication);
    app(ManagePublicationWizard::class)->saveAuthors($admin, $publication->id, authorsPageInput($owner));
    $this->actingAs($admin)->from($url)->patch($url, ['submitted_for' => $owner->id, 'authors' => [['user_id' => null, 'name' => 'Eksternal']], 'advance' => true])
        ->assertRedirect($url)->assertSessionHasErrors(['submitted_for', 'student_author']);
    expect($publication->authors()->count())->toBe(2)->and($publication->refresh()->current_step)->toBe(3);
});

it('menolak penulis duplikat atau nama kosong pada draft', function (string $scenario, string $error) {
    [$admin, $owner, $publication] = authorsPageFixture();
    $url = authorsPageUrl($publication);
    $payload = authorsPageInput($owner);
    if ($scenario === 'duplicate') {
        $payload['authors'][0]['user_id'] = $owner->id;
    } else {
        $payload['authors'][0]['name'] = '';
    }
    $this->actingAs($admin)->from($url)->patch($url, $payload)->assertSessionHasErrors($error);
    expect($publication->authors()->count())->toBe(0);
})->with([['duplicate', 'authors.1.user_id'], ['empty', 'authors.0.name']]);

it('menyimpan perubahan urutan dan membatalkan persetujuan sebelumnya', function () {
    [$admin, $owner, $publication] = authorsPageFixture();
    $url = authorsPageUrl($publication);
    $payload = authorsPageInput($owner);
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, $payload);
    $wizard->saveReview($admin, $publication->id, true);
    $payload['authors'] = array_reverse($payload['authors']);
    $this->actingAs($admin)->from($url)->patch($url, $payload)->assertSessionHasNoErrors();
    expect($publication->authors()->firstOrFail()->user_id)->toBe($owner->id)
        ->and($publication->refresh()->author_consent_confirmed_at)->toBeNull()
        ->and($publication->author_consent_confirmed_by)->toBeNull();
});

it('mencegah akses langsung sebelum langkah ketiga', function () {
    [$admin, $owner, $publication] = authorsPageFixture(complete: false);
    $url = authorsPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertRedirect(str_replace('/penulis', '', $url));
    $this->patch($url, authorsPageInput($owner))->assertForbidden();
});

it('menolak jenis publikasi yang tidak sesuai', function () {
    [$admin, $owner, $publication] = authorsPageFixture(PublicationType::Book);
    $url = str_replace('/buku/', '/artikel/', authorsPageUrl($publication));
    $this->actingAs($admin)->get($url)->assertNotFound();
    $this->patch($url, authorsPageInput($owner))->assertNotFound();
});

it('menolak akses pemilik non admin melalui route admin', function () {
    [$admin, $owner, $publication] = authorsPageFixture();
    $url = authorsPageUrl($publication);
    $this->actingAs($owner)->get($url)->assertForbidden();
    $this->patch($url, authorsPageInput($owner))->assertForbidden();
});

it('menolak perubahan penulis pada status terkunci', function (PublicationStatus $status) {
    [$admin, $owner, $publication] = authorsPageFixture();
    $publication->status = $status;
    $publication->submitted_at = now();
    $publication->save();
    $url = authorsPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertForbidden();
    $this->patch($url, authorsPageInput($owner))->assertForbidden();
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan perbaikan kepenulisan pada status perlu revisi', function () {
    [$admin, $owner, $publication] = authorsPageFixture();
    $publication->status = PublicationStatus::RevisionRequired;
    $publication->submitted_at = now();
    $publication->save();
    $url = authorsPageUrl($publication);
    $this->actingAs($admin)->get($url)->assertOk();
    $this->from($url)->patch($url, authorsPageInput($owner))->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->refresh()->status)->toBe(PublicationStatus::RevisionRequired);
});
