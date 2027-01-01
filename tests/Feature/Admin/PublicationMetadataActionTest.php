<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleDetail;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

function metadataActionPayload(PublicationType $type, array $overrides = []): array
{
    $keys = match ($type) {
        PublicationType::Article => ['article_type_id', 'journal_name', 'publisher', 'issn', 'eissn', 'volume', 'issue', 'pages', 'doi', 'publication_date', 'sinta_rank', 'indexing_ids', 'publication_url'],
        PublicationType::Book => ['book_type_id', 'isbn', 'eisbn', 'publisher', 'publisher_city', 'edition', 'page_count', 'language', 'publication_date', 'publication_url'],
        PublicationType::Hki => ['intellectual_property_type_id', 'application_number', 'registration_number', 'application_date', 'registration_date', 'rights_holder', 'registration_authority', 'reference_url'],
    };

    return array_replace(array_fill_keys($keys, null), $type === PublicationType::Article ? ['indexing_ids' => []] : [], $overrides);
}

function metadataActionStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

function metadataActionFixture(PublicationType $type, bool $completeInformation = false): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($completeInformation) {
        $owner = metadataActionStudent();
        $field = FieldOfStudy::create(['name' => 'Bidang metadata']);
        $publication = $drafts->saveInformation($admin, $publication->id, [
            'title' => 'Publikasi uji', 'abstract' => 'Abstrak uji', 'keywords' => ['Informatika'],
            'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$field->id],
        ], true);
    }

    return [$admin, $publication];
}

function metadataActionCompletePayload(PublicationType $type): array
{
    return metadataActionPayload($type, match ($type) {
        PublicationType::Article => [
            'article_type_id' => ArticleType::create(['name' => 'Jurnal uji'])->id,
            'journal_name' => 'Jurnal Informatika', 'doi' => 'https://doi.org/10.1234/ABC',
            'issn' => '0317-8471', 'eissn' => '2434561X', 'publication_date' => '2020-06-10',
        ],
        PublicationType::Book => [
            'book_type_id' => BookType::create(['name' => 'Buku uji'])->id,
            'publisher' => 'Penerbit Uji', 'language' => 'Indonesia', 'isbn' => '0-306-40615-2',
            'eisbn' => '978-0-306-40615-7', 'page_count' => '120', 'publication_date' => '2020-06-10',
        ],
        PublicationType::Hki => [
            'intellectual_property_type_id' => IntellectualPropertyType::create(['name' => 'Hak Cipta Uji'])->id,
            'registration_number' => '000123', 'application_number' => '000012',
            'application_date' => '2020-01-01', 'registration_date' => '2020-06-10',
            'rights_holder' => 'Pemegang Hak', 'registration_authority' => 'Instansi Uji',
        ],
    });
}

it('menyimpan metadata kosong pada draft setiap jenis tanpa melanjutkan progres', function (PublicationType $type) {
    [$admin, $publication] = metadataActionFixture($type);
    $result = app(ManagePublicationMetadata::class)->save($admin, $publication->id, metadataActionPayload($type));
    expect($result->current_step)->toBe(1)
        ->and($result->status)->toBe(PublicationStatus::Draft)
        ->and($result->statusLogs()->count())->toBe(1);
    expect(match ($type) {
        PublicationType::Article => $result->articleDetail,
        PublicationType::Book => $result->bookDetail,
        PublicationType::Hki => $result->hkiDetail,
    })->not->toBeNull();
})->with(PublicationType::cases());

it('menyimpan metadata lengkap dan melanjutkan progres untuk setiap jenis', function (PublicationType $type) {
    [$admin, $publication] = metadataActionFixture($type, true);
    $action = app(ManagePublicationMetadata::class);
    $result = $action->save($admin, $publication->id, metadataActionCompletePayload($type), true);
    expect($result->current_step)->toBe(3)->and($result->status)->toBe(PublicationStatus::Draft);
    $action->assertMetadataComplete($result);
    match ($type) {
        PublicationType::Article => expect($result->articleDetail->doi)->toBe('10.1234/abc')
            ->and($result->articleDetail->issn)->toBe('0317-8471')
            ->and($result->articleDetail->eissn)->toBe('2434-561X'),
        PublicationType::Book => expect($result->bookDetail->isbn)->toBe('9780306406157')
            ->and($result->bookDetail->eisbn)->toBe('9780306406157')
            ->and($result->bookDetail->page_count)->toBe(120),
        PublicationType::Hki => expect($result->hkiDetail->registration_number)->toBe('000123')
            ->and($result->hkiDetail->application_number)->toBe('000012'),
    };
})->with(PublicationType::cases());

it('menolak lanjut jika metadata wajib belum lengkap', function (PublicationType $type) {
    [$admin, $publication] = metadataActionFixture($type, true);
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $publication->id, metadataActionPayload($type), true))
        ->toThrow(ValidationException::class);
    expect($publication->refresh()->current_step)->toBe(2);
})->with(PublicationType::cases());

it('menolak lanjut apabila informasi umum belum lengkap', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article);
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $publication->id, metadataActionCompletePayload(PublicationType::Article), true))
        ->toThrow(ValidationException::class);
    expect($publication->articleDetail()->exists())->toBeFalse();
});

it('menolak nilai metadata tidak sah pada draft', function (PublicationType $type, array $invalid) {
    [$admin, $publication] = metadataActionFixture($type);
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $publication->id, metadataActionPayload($type, $invalid)))
        ->toThrow(ValidationException::class);
})->with([
    'DOI tidak valid' => [PublicationType::Article, ['doi' => 'bukan-doi']],
    'ISSN checksum salah' => [PublicationType::Article, ['issn' => '0317-8472']],
    'ISBN checksum salah' => [PublicationType::Book, ['isbn' => '9780306406158']],
    'ISBN bukan prefix buku' => [PublicationType::Book, ['isbn' => '4006381333931']],
    'jumlah halaman nol' => [PublicationType::Book, ['page_count' => 0]],
    'URL bukan HTTP' => [PublicationType::Hki, ['reference_url' => 'file:///tmp/secret']],
    'tanggal tidak valid' => [PublicationType::Article, ['publication_date' => '2020-02-30']],
    'tanggal masa depan' => [PublicationType::Book, ['publication_date' => '9999-01-01']],
    'nomor HKI bukan string' => [PublicationType::Hki, ['registration_number' => 123]],
    'tanggal HKI terbalik' => [PublicationType::Hki, ['application_date' => '2020-06-10', 'registration_date' => '2020-01-01']],
    'atribut sistem' => [PublicationType::Article, ['status' => 'approved']],
    'atribut jenis lain' => [PublicationType::Article, ['isbn' => '9780306406157']],
]);

it('menolak payload yang kehilangan salah satu kolom metadata', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article);
    $data = metadataActionPayload(PublicationType::Article);
    unset($data['doi']);
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $publication->id, $data))->toThrow(ValidationException::class);
});

it('mempertahankan draft yang berbeda tahun tetapi menolak lanjut dan validasi akhir', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Book, true);
    $action = app(ManagePublicationMetadata::class);
    $data = metadataActionCompletePayload(PublicationType::Book);
    $data['publication_date'] = '2019-12-01';
    $result = $action->save($admin, $publication->id, $data);
    expect($result->current_step)->toBe(2);
    expect(fn () => $action->save($admin, $publication->id, $data, true))->toThrow(ValidationException::class);
    expect(fn () => $action->assertMetadataComplete($result))->toThrow(ValidationException::class);
});

it('menolak kategori nonaktif baru dan mempertahankan kategori historis', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article, true);
    $action = app(ManagePublicationMetadata::class);
    $data = metadataActionCompletePayload(PublicationType::Article);
    $action->save($admin, $publication->id, $data);
    ArticleType::findOrFail($data['article_type_id'])->update(['is_active' => false]);
    $result = $action->save($admin, $publication->id, $data, true);
    expect($result->articleDetail->article_type_id)->toBe($data['article_type_id']);
    $other = app(ManagePublicationDraft::class)->create($admin, PublicationType::Article);
    expect(fn () => $action->save($admin, $other->id, $data))->toThrow(ValidationException::class);
});

it('mempertahankan konfirmasi pada data sama dan membatalkannya ketika metadata berubah atau dikosongkan', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article, true);
    $action = app(ManagePublicationMetadata::class);
    $data = metadataActionCompletePayload(PublicationType::Article);
    $result = $action->save($admin, $publication->id, $data, true);
    $result->forceFill(['author_consent_confirmed_at' => now(), 'author_consent_confirmed_by' => $admin->id])->save();
    $same = $action->save($admin, $publication->id, $data);
    expect($same->author_consent_confirmed_at)->not->toBeNull();
    $cleared = $action->save($admin, $publication->id, metadataActionPayload(PublicationType::Article));
    expect($cleared->author_consent_confirmed_at)->toBeNull()
        ->and($cleared->author_consent_confirmed_by)->toBeNull()
        ->and($cleared->current_step)->toBe(3);
});

it('menolak pengubahan metadata oleh pengguna lain', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article);
    $other = metadataActionStudent();
    expect(fn () => app(ManagePublicationMetadata::class)->save($other, $publication->id, metadataActionPayload(PublicationType::Article)))
        ->toThrow(HttpException::class);
});

it('menolak pengubahan metadata pada status terkunci', function (PublicationStatus $status) {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article);
    $publication->status = $status;
    $publication->save();
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $publication->id, metadataActionPayload(PublicationType::Article)))
        ->toThrow(ValidationException::class);
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('mengizinkan penyimpanan metadata oleh pemilik saat revisi', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Hki, true);
    $publication->status = PublicationStatus::RevisionRequired;
    $publication->save();
    $owner = $publication->owner()->firstOrFail();
    $result = app(ManagePublicationMetadata::class)->save($owner, $publication->id, metadataActionCompletePayload(PublicationType::Hki), true);
    expect($result->status)->toBe(PublicationStatus::RevisionRequired)->and($result->current_step)->toBe(3);
});

it('menolak metadata jenis lain yang disisipkan melalui query builder', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article);
    DB::table('book_details')->insert(['publication_id' => $publication->id]);
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $publication->id, metadataActionPayload(PublicationType::Article)))
        ->toThrow(ValidationException::class);
});

it('membatalkan perubahan metadata jika penyimpanan induk gagal', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Article, true);
    $action = app(ManagePublicationMetadata::class);
    $data = metadataActionCompletePayload(PublicationType::Article);
    Event::listen('eloquent.saving: '.Publication::class, function (): void {
        throw new RuntimeException('Gagal menyimpan induk.');
    });
    expect(fn () => $action->save($admin, $publication->id, $data, true))->toThrow(RuntimeException::class, 'Gagal menyimpan induk.');
    expect(ArticleDetail::query()->where('publication_id', $publication->id)->exists())->toBeFalse()
        ->and($publication->refresh()->current_step)->toBe(2);
});

it('menolak metadata tersimpan yang belum lengkap sebelum submit', function () {
    [$admin, $publication] = metadataActionFixture(PublicationType::Hki);
    $action = app(ManagePublicationMetadata::class);
    expect(fn () => $action->assertMetadataComplete($publication))->toThrow(ValidationException::class);
    $result = $action->save($admin, $publication->id, metadataActionPayload(PublicationType::Hki));
    expect(fn () => $action->assertMetadataComplete($result))->toThrow(ValidationException::class);
});
