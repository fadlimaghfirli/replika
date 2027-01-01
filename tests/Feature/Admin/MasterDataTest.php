<?php

use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\Indexing;
use App\Models\IntellectualPropertyType;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('menyimpan data master dengan nilai bawaan dan slug otomatis', function (string $model, string $table) {
    $entry = $model::query()->create(['name' => 'Kategori Baru'])->refresh();

    expect($entry->getTable())->toBe($table)
        ->and($entry->slug)->toBe('kategori-baru')
        ->and($entry->is_active)->toBeTrue()
        ->and($entry->description)->toBeNull()
        ->and($entry->sort_order)->toBe(0)
        ->and($entry->isFillable('slug'))->toBeFalse();

    $this->assertDatabaseHas($table, ['name' => 'Kategori Baru']);
})->with([
    'bidang keilmuan' => [FieldOfStudy::class, 'fields_of_study'],
    'jenis artikel' => [ArticleType::class, 'article_types'],
    'jenis buku' => [BookType::class, 'book_types'],
    'jenis HKI' => [IntellectualPropertyType::class, 'intellectual_property_types'],
    'indeksasi' => [Indexing::class, 'indexings'],
]);

it('mengisi 31 kategori awal tanpa duplikasi saat seeder dijalankan ulang', function () {
    $this->seed(MasterDataSeeder::class);
    $this->seed(MasterDataSeeder::class);

    $this->assertDatabaseCount('fields_of_study', 12);
    $this->assertDatabaseCount('article_types', 2);
    $this->assertDatabaseCount('book_types', 4);
    $this->assertDatabaseCount('intellectual_property_types', 8);
    $this->assertDatabaseCount('indexings', 5);

    expect(FieldOfStudy::query()->active()->ordered()->value('name'))->toBe('Rekayasa Perangkat Lunak')
        ->and(ArticleType::query()->ordered()->pluck('name')->all())->toBe(['Jurnal', 'Prosiding'])
        ->and(BookType::query()->active()->count())->toBe(4)
        ->and(IntellectualPropertyType::query()->active()->count())->toBe(8);
});

it('mempertahankan slug dan perubahan admin ketika data awal diisi ulang', function () {
    $this->seed(MasterDataSeeder::class);

    $entry = BookType::query()->where('slug', 'buku-ajar')->firstOrFail();
    $entry->update([
        'name' => 'Buku Pembelajaran',
        'description' => 'Untuk perkuliahan',
        'is_active' => false,
        'sort_order' => 20,
    ]);

    $this->seed(MasterDataSeeder::class);

    $entry->refresh();
    expect($entry->slug)->toBe('buku-ajar')
        ->and($entry->name)->toBe('Buku Pembelajaran')
        ->and($entry->description)->toBe('Untuk perkuliahan')
        ->and($entry->is_active)->toBeFalse()
        ->and($entry->sort_order)->toBe(20);

    $this->assertDatabaseCount('book_types', 4);
});

it('membedakan dua nama yang menghasilkan slug dasar yang sama', function () {
    $first = FieldOfStudy::query()->create(['name' => 'Data Sains']);
    $second = FieldOfStudy::query()->create(['name' => 'Data-Sains']);

    expect($first->slug)->toBe('data-sains')
        ->and($second->slug)->toBe('data-sains-2');
});

it('mengurutkan pilihan aktif tanpa menghapus kategori nonaktif', function () {
    ArticleType::query()->create(['name' => 'B', 'sort_order' => 2]);
    ArticleType::query()->create(['name' => 'A', 'sort_order' => 2]);
    ArticleType::query()->create(['name' => 'C', 'sort_order' => 1]);
    ArticleType::query()->create(['name' => 'D', 'is_active' => false]);

    expect(ArticleType::query()->active()->ordered()->pluck('name')->all())->toBe(['C', 'A', 'B'])
        ->and(ArticleType::query()->count())->toBe(4);
});

it('menolak nama atau slug duplikat di tingkat database', function (string $name, string $slug) {
    BookType::query()->create(['name' => 'Monograf']);

    expect(fn () => DB::table('book_types')->insert([
        'name' => $name,
        'slug' => $slug,
    ]))->toThrow(UniqueConstraintViolationException::class);
})->with([
    'nama sama' => ['Monograf', 'slug-lain'],
    'slug sama' => ['Nama Lain', 'monograf'],
]);
