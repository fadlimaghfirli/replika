<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\IntellectualPropertyType;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

function metadataPageFixture(PublicationType $type, bool $advance = true): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($advance) {
        $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
        $student->studentProfile()->create(['nim' => '000000000001', 'cohort_year' => 2020]);
        $field = FieldOfStudy::create(['name' => 'Informatika']);
        $publication = $drafts->saveInformation($admin, $publication->id, [
            'title' => 'Judul uji', 'abstract' => 'Abstrak uji', 'keywords' => ['Informatika'],
            'publication_year' => 2020, 'submitted_for' => $student->id, 'field_of_study_ids' => [$field->id],
        ], true);
    }
    $kind = match ($type) {
        PublicationType::Article => 'artikel',
        PublicationType::Book => 'buku',
        PublicationType::Hki => 'hki',
    };

    return [$admin, $publication, '/admin/'.$kind.'/'.$publication->id.'/wizard/metadata'];
}

function metadataPagePayload(PublicationType $type, array $overrides = []): array
{
    $keys = match ($type) {
        PublicationType::Article => ['article_type_id', 'journal_name', 'publisher', 'issn', 'eissn', 'volume', 'issue', 'pages', 'doi', 'publication_date', 'sinta_rank', 'publication_url', 'indexing_ids'],
        PublicationType::Book => ['book_type_id', 'isbn', 'eisbn', 'publisher', 'publisher_city', 'edition', 'page_count', 'language', 'publication_date', 'publication_url'],
        PublicationType::Hki => ['intellectual_property_type_id', 'application_number', 'registration_number', 'application_date', 'registration_date', 'rights_holder', 'registration_authority', 'reference_url'],
    };

    return array_replace(array_fill_keys($keys, null), $type === PublicationType::Article ? ['indexing_ids' => []] : [], $overrides);
}

function metadataPageComplete(PublicationType $type): array
{
    return metadataPagePayload($type, match ($type) {
        PublicationType::Article => ['article_type_id' => ArticleType::create(['name' => 'Jurnal'])->id, 'journal_name' => 'Jurnal Informatika', 'doi' => 'https://doi.org/10.1234/ABC', 'publication_date' => '2020-06-10'],
        PublicationType::Book => ['book_type_id' => BookType::create(['name' => 'Buku'])->id, 'publisher' => 'Penerbit', 'language' => 'Indonesia', 'isbn' => '0-306-40615-2', 'page_count' => '120', 'publication_date' => '2020-06-10'],
        PublicationType::Hki => ['intellectual_property_type_id' => IntellectualPropertyType::create(['name' => 'Hak cipta'])->id, 'registration_number' => '000123', 'registration_date' => '2020-06-10', 'rights_holder' => 'Pemegang hak', 'registration_authority' => 'Instansi'],
    });
}

it('membuka form metadata yang tepat dan tidak membuat detail melalui GET', function (PublicationType $type) {
    [$admin, $publication, $url] = metadataPageFixture($type);
    $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/metadata')
        ->where('publication.id', $publication->id)
        ->where('publication.current_step', 2)
        ->where('metadata', metadataPagePayload($type))
        ->where('publicationYear', 2020)
        ->where('today', now()->toDateString())
        ->has('categoryOptions', 0)
    );
    expect($publication->articleDetail()->exists())->toBeFalse()
        ->and($publication->bookDetail()->exists())->toBeFalse()
        ->and($publication->hkiDetail()->exists())->toBeFalse();
})->with(PublicationType::cases());

it('menyimpan metadata parsial dan membacanya kembali sebagai draft', function (PublicationType $type) {
    [$admin, $publication, $url] = metadataPageFixture($type);
    [$key, $value] = match ($type) {
        PublicationType::Article => ['doi', '10.1234/abc'],
        PublicationType::Book => ['isbn', '9780306406157'],
        PublicationType::Hki => ['registration_number', '000123'],
    };
    $this->actingAs($admin)->from($url)->patch($url, ['metadata' => metadataPagePayload($type, [$key => $value]), 'advance' => false])
        ->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->refresh()->current_step)->toBe(2)->and($publication->status)->toBe(PublicationStatus::Draft);
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('metadata.'.$key, $value));
})->with(PublicationType::cases());

it('melanjutkan metadata lengkap dan membaca nilai normalisasi dari server', function (PublicationType $type) {
    [$admin, $publication, $url] = metadataPageFixture($type);
    $this->actingAs($admin)->from($url)->patch($url, ['metadata' => metadataPageComplete($type), 'advance' => true])
        ->assertRedirect(str_replace('/metadata', '/penulis', $url))->assertSessionHasNoErrors();
    expect($publication->refresh()->current_step)->toBe(3)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->submitted_at)->toBeNull()
        ->and($publication->statusLogs()->count())->toBe(1);
    [$key, $value] = match ($type) {
        PublicationType::Article => ['doi', '10.1234/abc'],
        PublicationType::Book => ['isbn', '9780306406157'],
        PublicationType::Hki => ['registration_number', '000123'],
    };
    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('metadata.'.$key, $value)->where('publication.current_step', 3));
    $this->get(str_replace('/wizard/metadata', '', $url))->assertOk()->assertInertia(fn (Assert $page) => $page->where('publication.wizard_url', url(str_replace('/metadata', '/penulis', $url))));
})->with(PublicationType::cases());

it('menampilkan kategori aktif dan kategori historis terpilih saja', function () {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article);
    $selected = ArticleType::create(['name' => 'Kategori historis']);
    $active = ArticleType::create(['name' => 'Kategori aktif']);
    ArticleType::create(['name' => 'Kategori nonaktif lain', 'is_active' => false]);
    app(ManagePublicationMetadata::class)->save($admin, $publication->id, metadataPagePayload(PublicationType::Article, ['article_type_id' => $selected->id]));
    $selected->update(['is_active' => false]);
    $response = $this->actingAs($admin)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('categoryOptions', 2)->where('metadata.article_type_id', (string) $selected->id));
    $options = collect($response->viewData('page')['props']['categoryOptions'])->keyBy('id');
    expect($options->get($selected->id)['is_active'])->toBeFalse()->and($options->get($active->id)['is_active'])->toBeTrue();
    $this->from($url)->patch($url, ['metadata' => metadataPagePayload(PublicationType::Article, ['article_type_id' => $selected->id]), 'advance' => false])->assertSessionHasNoErrors();
});

it('mencegah akses langkah metadata sebelum progres kedua', function () {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article, false);
    $this->actingAs($admin)->get($url)->assertRedirect(str_replace('/metadata', '', $url));
    $this->patch($url, ['metadata' => metadataPagePayload(PublicationType::Article), 'advance' => false])->assertForbidden();
    expect($publication->articleDetail()->exists())->toBeFalse();
});

it('menolak metadata tidak sah atau payload yang tidak sesuai', function (array $overrides, string $error) {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article);
    $payload = metadataPagePayload(PublicationType::Article, $overrides);
    if ($error === 'journal_name') {
        unset($payload['journal_name']);
    }
    $this->actingAs($admin)->from($url)->patch($url, ['metadata' => $payload, 'advance' => false])->assertRedirect($url)->assertSessionHasErrors($error);
    expect($publication->articleDetail()->exists())->toBeFalse();
})->with([
    'DOI salah' => [['doi' => 'tidak-valid'], 'doi'],
    'kolom hilang' => [[], 'journal_name'],
    'atribut sistem' => [['status' => 'approved'], 'metadata'],
]);

it('menolak lanjut jika informasi umum sudah tidak lengkap', function () {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article);
    $publication->fill(['title' => null])->save();
    $this->actingAs($admin)->from($url)->patch($url, ['metadata' => metadataPageComplete(PublicationType::Article), 'advance' => true])->assertSessionHasErrors('title');
    expect($publication->articleDetail()->exists())->toBeFalse()->and($publication->refresh()->current_step)->toBe(2);
});

it('menolak lanjut jika metadata wajib belum lengkap', function () {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article);
    $this->actingAs($admin)->from($url)->patch($url, ['metadata' => metadataPagePayload(PublicationType::Article), 'advance' => true])->assertSessionHasErrors(['article_type_id', 'journal_name']);
    expect($publication->articleDetail()->exists())->toBeFalse();
});

it('menolak jenis URL yang tidak sesuai pada kedua endpoint', function () {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Book);
    $wrongUrl = str_replace('/buku/', '/artikel/', $url);
    $this->actingAs($admin)->get($wrongUrl)->assertNotFound();
    $this->patch($wrongUrl, ['metadata' => metadataPagePayload(PublicationType::Article), 'advance' => false])->assertNotFound();
    expect($publication->bookDetail()->exists())->toBeFalse();
});

it('menolak akses pengguna non-admin pada kedua endpoint', function (UserRole $role) {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article);
    $user = User::factory()->withRole($role)->create();
    if ($role === UserRole::Mahasiswa) {
        $user->studentProfile()->create(['nim' => '000000000002', 'cohort_year' => 2020]);
    } else {
        $user->lecturerProfile()->create(['nidn' => '0123456789']);
    }
    $publication->submitted_for = $user->id;
    $publication->save();
    $this->actingAs($user)->get($url)->assertForbidden();
    $this->patch($url, ['metadata' => metadataPagePayload(PublicationType::Article), 'advance' => false])->assertForbidden();
})->with([UserRole::Mahasiswa, UserRole::Dosen]);

it('menolak akses dan penyimpanan metadata pada status terkunci', function (PublicationStatus $status) {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article);
    $publication->status = $status;
    $publication->submitted_at = now();
    $publication->save();
    $this->actingAs($admin)->get($url)->assertForbidden();
    $this->patch($url, ['metadata' => metadataPagePayload(PublicationType::Article), 'advance' => false])->assertForbidden();
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan penyimpanan metadata saat perlu revisi', function () {
    [$admin, $publication, $url] = metadataPageFixture(PublicationType::Article);
    $publication->status = PublicationStatus::RevisionRequired;
    $publication->submitted_at = now();
    $publication->save();
    $this->actingAs($admin)->get($url)->assertOk();
    $this->from($url)->patch($url, ['metadata' => metadataPagePayload(PublicationType::Article, ['journal_name' => 'Jurnal revisi']), 'advance' => false])->assertRedirect($url)->assertSessionHasNoErrors();
    expect($publication->refresh()->status)->toBe(PublicationStatus::RevisionRequired);
    expect($publication->articleDetail()->sole()->journal_name)->toBe('Jurnal revisi');
});
