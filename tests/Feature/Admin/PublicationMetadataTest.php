<?php

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function createMetadataPublication(PublicationType $type): Publication
{
    $publication = new Publication;
    $publication->type = $type;
    $publication->creator()->associate(User::factory()->create());
    $publication->save();

    return $publication;
}

dataset('publication metadata types', [
    'artikel' => [PublicationType::Article, 'articleDetail', ArticleType::class, 'article_type_id', 'articleType', 'article_details'],
    'buku' => [PublicationType::Book, 'bookDetail', BookType::class, 'book_type_id', 'bookType', 'book_details'],
    'hki' => [PublicationType::Hki, 'hkiDetail', IntellectualPropertyType::class, 'intellectual_property_type_id', 'intellectualPropertyType', 'hki_details'],
]);

it('mengizinkan metadata kosong pada draft dan menghubungkan detail ke induk', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    $publication = createMetadataPublication($type);
    expect($publication->{$relation}()->exists())->toBeFalse();

    $detail = $publication->{$relation}()->create([])->refresh();

    expect($detail->getKey())->toBe($publication->id)
        ->and($detail->publication->is($publication))->toBeTrue()
        ->and($detail->getAttribute($foreignKey))->toBeNull()
        ->and($detail->getAttribute($masterRelation))->toBeNull()
        ->and($publication->refresh()->getAttribute($relation)->is($detail))->toBeTrue()
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($detail->isFillable('publication_id'))->toBeFalse();
    $this->assertDatabaseCount($table, 1);
})->with('publication metadata types');

it('membatasi satu detail per publikasi', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    $publication = createMetadataPublication($type);
    $publication->{$relation}()->create([]);

    expect(fn () => $publication->{$relation}()->create([]))->toThrow(UniqueConstraintViolationException::class);
    $this->assertDatabaseCount($table, 1);
})->with('publication metadata types');

it('menolak detail yang tidak sesuai dengan jenis induk', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    foreach (PublicationType::cases() as $otherType) {
        if ($otherType === $type) {
            continue;
        }

        $publication = createMetadataPublication($otherType);
        expect(fn () => $publication->{$relation}()->create([]))->toThrow(ValidationException::class);
    }

    $this->assertDatabaseCount($table, 0);
})->with('publication metadata types');

it('mempertahankan kategori historis dan menolak pemilihan kategori nonaktif baru', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    $first = $master::create(['name' => 'Kategori Uji']);
    $second = $master::create(['name' => 'Kategori Nonaktif', 'is_active' => false]);
    $publication = createMetadataPublication($type);
    $detail = $publication->{$relation}()->create([$foreignKey => $first->id]);

    $first->update(['is_active' => false]);
    $detail->refresh()->save();

    expect($detail->refresh()->getAttribute($masterRelation)->is($first))->toBeTrue()
        ->and($detail->getAttribute($masterRelation)->is_active)->toBeFalse();

    $other = createMetadataPublication($type);
    expect(fn () => $other->{$relation}()->create([$foreignKey => $first->id]))->toThrow(ValidationException::class);
    expect(fn () => $detail->update([$foreignKey => $second->id]))->toThrow(ValidationException::class);
    expect($detail->refresh()->getAttribute($foreignKey))->toBe($first->id);
})->with('publication metadata types');

it('menolak foreign key publikasi yang tidak tersedia pada database', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    expect(fn () => DB::table($table)->insert(['publication_id' => 999999]))->toThrow(QueryException::class);
})->with('publication metadata types');

it('menolak foreign key kategori yang tidak tersedia pada database', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    $publication = createMetadataPublication($type);

    expect(fn () => DB::table($table)->insert([
        'publication_id' => $publication->id,
        $foreignKey => 999999,
    ]))->toThrow(QueryException::class);
})->with('publication metadata types');

it('melindungi induk dan kategori yang masih dirujuk detail', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    $category = $master::create(['name' => 'Kategori Uji']);
    $publication = createMetadataPublication($type);
    $publication->{$relation}()->create([$foreignKey => $category->id]);

    expect(fn () => $category->delete())->toThrow(QueryException::class);
    expect(fn () => $publication->forceDelete())->toThrow(QueryException::class);
})->with('publication metadata types');

it('menolak pemindahan detail ke publikasi lain', function (PublicationType $type, string $relation, string $master, string $foreignKey, string $masterRelation, string $table) {
    $publication = createMetadataPublication($type);
    $other = createMetadataPublication($type);
    $detail = $publication->{$relation}()->create([]);
    $detail->publication()->associate($other);

    expect(fn () => $detail->save())->toThrow(ValidationException::class);
    expect($publication->{$relation}()->exists())->toBeTrue()
        ->and($other->{$relation}()->exists())->toBeFalse();
})->with('publication metadata types');

it('menyimpan metadata artikel dan mempertahankan identitas teks', function () {
    $category = ArticleType::create(['name' => 'Jurnal']);
    $publication = createMetadataPublication(PublicationType::Article);
    $detail = $publication->articleDetail()->create([
        'article_type_id' => $category->id,
        'journal_name' => 'Jurnal Uji',
        'publisher' => 'Penerbit Uji',
        'issn' => '0123-4567',
        'eissn' => '0001-2345',
        'volume' => '01',
        'issue' => '02',
        'pages' => '10–20',
        'doi' => '10.1234/example',
        'publication_date' => '2024-06-01',
        'sinta_rank' => 2,
        'publication_url' => 'https://example.test/article',
    ])->refresh();

    expect($detail->articleType?->is($category))->toBeTrue()
        ->and($detail->sinta_rank)->toBe(2)
        ->and($detail->issn)->toBe('0123-4567')
        ->and($detail->eissn)->toBe('0001-2345')
        ->and($detail->volume)->toBe('01')
        ->and($detail->issue)->toBe('02')
        ->and($detail->doi)->toBe('10.1234/example')
        ->and($detail->publication_date?->toDateString())->toBe('2024-06-01');
});

it('menyimpan metadata buku dan casting jumlah halaman', function () {
    $category = BookType::create(['name' => 'Buku Ajar']);
    $publication = createMetadataPublication(PublicationType::Book);
    $detail = $publication->bookDetail()->create([
        'book_type_id' => $category->id,
        'isbn' => '0306406152',
        'eisbn' => '9780306406157',
        'publisher' => 'Penerbit Uji',
        'publisher_city' => 'Surabaya',
        'edition' => 'Pertama',
        'page_count' => 250,
        'language' => 'Indonesia',
        'publication_date' => '2024-07-01',
        'publication_url' => 'https://example.test/book',
    ])->refresh();

    expect($detail->bookType?->is($category))->toBeTrue()
        ->and($detail->isbn)->toBe('0306406152')
        ->and($detail->eisbn)->toBe('9780306406157')
        ->and($detail->page_count)->toBe(250)
        ->and($detail->publication_date?->toDateString())->toBe('2024-07-01');
});

it('menyimpan metadata HKI dan mempertahankan nomor pencatatan asli', function () {
    $category = IntellectualPropertyType::create(['name' => 'Hak Cipta']);
    $publication = createMetadataPublication(PublicationType::Hki);
    $detail = $publication->hkiDetail()->create([
        'intellectual_property_type_id' => $category->id,
        'application_number' => '000123',
        'registration_number' => '000456',
        'application_date' => '2024-01-01',
        'registration_date' => '2024-02-01',
        'rights_holder' => 'Pemegang Hak Uji',
        'registration_authority' => 'Instansi Uji',
        'reference_url' => 'https://example.test/hki',
    ])->refresh();

    expect($detail->intellectualPropertyType?->is($category))->toBeTrue()
        ->and($detail->application_number)->toBe('000123')
        ->and($detail->registration_number)->toBe('000456')
        ->and($detail->application_date?->toDateString())->toBe('2024-01-01')
        ->and($detail->registration_date?->toDateString())->toBe('2024-02-01');
});

it('mengizinkan identifier sama pada draft sebelum reservasi saat submit', function () {
    $first = createMetadataPublication(PublicationType::Article);
    $second = createMetadataPublication(PublicationType::Article);
    $first->articleDetail()->create(['doi' => '10.1234/example']);
    $second->articleDetail()->create(['doi' => '10.1234/example']);

    $this->assertDatabaseCount('article_details', 2);
});
