<?php

use App\Enums\AcademicStatus;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleDetail;
use App\Models\ArticleType;
use App\Models\BookDetail;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\HkiDetail;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use App\Models\PublicationFile;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('membuat draft minimal melalui factory untuk semua jenis publikasi', function (PublicationType $type) {
    $publication = Publication::factory()->create(['type' => $type])->refresh();

    expect($publication->type)->toBe($type)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->current_step)->toBe(1)
        ->and($publication->title)->toBeNull()
        ->and($publication->submitted_for)->toBeNull()
        ->and($publication->published_at)->toBeNull()
        ->and($publication->creator)->toBeInstanceOf(User::class)
        ->and($publication->fieldsOfStudy()->count())->toBe(0)
        ->and($publication->authors()->count())->toBe(0)
        ->and($publication->files()->count())->toBe(0)
        ->and($publication->statusLogs()->count())->toBe(0);
})->with(PublicationType::cases());

it('menyediakan state jenis publikasi dan informasi umum', function () {
    $article = Publication::factory()->article()->withInformation()->create()->refresh();
    $book = Publication::factory()->book()->create();
    $hki = Publication::factory()->hki()->create();

    expect($article->type)->toBe(PublicationType::Article)
        ->and($article->title)->not->toBeEmpty()
        ->and($article->abstract)->not->toBeEmpty()
        ->and($article->keywords)->toBe(['informatika', 'pendidikan'])
        ->and($article->publication_year)->toBe(now()->year)
        ->and($article->status)->toBe(PublicationStatus::Draft)
        ->and($book->type)->toBe(PublicationType::Book)
        ->and($hki->type)->toBe(PublicationType::Hki);
});

it('membuat induk sesuai tipe ketika factory metadata digunakan mandiri', function (string $model, PublicationType $type) {
    $detail = $model::factory()->create()->refresh();

    expect($detail->publication->type)->toBe($type)
        ->and($detail->publication->status)->toBe(PublicationStatus::Draft)
        ->and($detail->publication_id)->toBe($detail->publication->id);

    $this->assertDatabaseCount('publications', 1);
})->with([
    'artikel' => [ArticleDetail::class, PublicationType::Article],
    'buku' => [BookDetail::class, PublicationType::Book],
    'hki' => [HkiDetail::class, PublicationType::Hki],
]);

it('membuat fixture penulis eksternal tanpa akun pengguna tambahan', function () {
    $publication = Publication::factory()->create();
    $author = PublicationAuthor::factory()->for($publication)->create()->refresh();

    expect($author->publication->is($publication))->toBeTrue()
        ->and($author->user_id)->toBeNull()
        ->and($author->author_order)->toBe(1);

    $this->assertDatabaseCount('users', 1);
});

it('membuat metadata berkas privat tanpa membuat file fisik', function () {
    Storage::fake('publication_documents');

    $file = PublicationFile::factory()->create()->refresh();
    $other = PublicationFile::factory()->for($file->publication)->create();

    expect($file->uploader->is($file->publication->creator))->toBeTrue()
        ->and($file->is_public)->toBeFalse()
        ->and($file->size)->toBe(1024)
        ->and($file->checksum)->toHaveLength(64)
        ->and($file->path)->not->toBe($other->path)
        ->and($file->toArray())->not->toHaveKey('disk')
        ->and($file->toArray())->not->toHaveKey('path')
        ->and($file->toArray())->not->toHaveKey('checksum');

    Storage::disk('publication_documents')->assertMissing($file->path);
    Storage::disk('publication_documents')->assertMissing($other->path);
});

it('membuat fixture riwayat draft dengan pembuat sebagai aktor', function () {
    $log = PublicationStatusLog::factory()->create()->refresh();

    expect($log->actor->is($log->publication->creator))->toBeTrue()
        ->and($log->from_status)->toBeNull()
        ->and($log->to_status)->toBe(PublicationStatus::Draft)
        ->and($log->created_at)->not->toBeNull()
        ->and($log->getAttributes())->not->toHaveKey('updated_at');
});

it('menghubungkan seluruh entitas inti pada satu draft tanpa menggandakan induk', function (PublicationType $type) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $student->studentProfile()->create([
        'nim' => '000231100001',
        'cohort_year' => 2023,
        'academic_status' => AcademicStatus::Alumni,
    ]);
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $lecturer->lecturerProfile()->create(['nidn' => '0001234567']);

    $publication = Publication::factory()->withInformation()
        ->for($admin, 'creator')->for($student, 'owner')
        ->create(['type' => $type]);

    $fieldA = FieldOfStudy::query()->create(['name' => 'Bidang Uji A']);
    $fieldB = FieldOfStudy::query()->create(['name' => 'Bidang Uji B']);
    $publication->fieldsOfStudy()->attach([$fieldA->id, $fieldB->id]);

    $category = match ($type) {
        PublicationType::Article => ArticleType::query()->create(['name' => 'Jenis Artikel Uji']),
        PublicationType::Book => BookType::query()->create(['name' => 'Jenis Buku Uji']),
        PublicationType::Hki => IntellectualPropertyType::query()->create(['name' => 'Jenis HKI Uji']),
    };

    $detail = match ($type) {
        PublicationType::Article => ArticleDetail::factory()->for($publication)->create(['article_type_id' => $category->id]),
        PublicationType::Book => BookDetail::factory()->for($publication)->create(['book_type_id' => $category->id]),
        PublicationType::Hki => HkiDetail::factory()->for($publication)->create(['intellectual_property_type_id' => $category->id]),
    };

    $third = PublicationAuthor::factory()->for($publication)->create(['author_order' => 3]);
    $second = PublicationAuthor::factory()->for($publication)->internal($lecturer)->create(['author_order' => 2]);
    $first = PublicationAuthor::factory()->for($publication)->internal($student)->create(['author_order' => 1]);
    $file = PublicationFile::factory()->for($publication)->create([
        'category' => match ($type) {
            PublicationType::Article => 'manuscript',
            PublicationType::Book => 'publication_proof',
            PublicationType::Hki => 'certificate',
        },
    ]);
    $log = PublicationStatusLog::factory()->for($publication)->create();

    $publication->refresh()->load([
        'creator', 'owner.studentProfile', 'fieldsOfStudy',
        'articleDetail.articleType', 'bookDetail.bookType', 'hkiDetail.intellectualPropertyType',
        'authors.user', 'files.uploader', 'statusLogs.actor',
    ]);

    expect($publication->creator->is($admin))->toBeTrue()
        ->and($publication->owner?->is($student))->toBeTrue()
        ->and($publication->owner?->studentProfile?->academic_status)->toBe(AcademicStatus::Alumni)
        ->and($publication->fieldsOfStudy->pluck('id')->sort()->values()->all())->toBe([$fieldA->id, $fieldB->id])
        ->and($publication->authors->pluck('id')->all())->toBe([$first->id, $second->id, $third->id])
        ->and($publication->authors->first()?->user?->is($student))->toBeTrue()
        ->and($publication->files->first()?->uploader->is($admin))->toBeTrue()
        ->and($publication->statusLogs->first()?->actor->is($admin))->toBeTrue()
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->published_at)->toBeNull();

    $loadedDetail = match ($type) {
        PublicationType::Article => $publication->articleDetail,
        PublicationType::Book => $publication->bookDetail,
        PublicationType::Hki => $publication->hkiDetail,
    };
    $loadedCategory = match ($type) {
        PublicationType::Article => $publication->articleDetail?->articleType,
        PublicationType::Book => $publication->bookDetail?->bookType,
        PublicationType::Hki => $publication->hkiDetail?->intellectualPropertyType,
    };
    expect($loadedDetail?->is($detail))->toBeTrue()
        ->and($loadedCategory?->is($category))->toBeTrue()
        ->and($admin->createdPublications()->sole()->is($publication))->toBeTrue()
        ->and($student->ownedPublications()->sole()->is($publication))->toBeTrue()
        ->and($student->publicationAuthorships()->sole()->is($first))->toBeTrue()
        ->and($admin->uploadedPublicationFiles()->sole()->is($file))->toBeTrue()
        ->and($admin->publicationStatusLogs()->sole()->is($log))->toBeTrue()
        ->and($fieldA->publications()->sole()->is($publication))->toBeTrue();

    $this->assertDatabaseCount('users', 3);
    $this->assertDatabaseCount('publications', 1);
    $this->assertDatabaseCount('publication_field_of_study', 2);
    $this->assertDatabaseCount('article_details', $type === PublicationType::Article ? 1 : 0);
    $this->assertDatabaseCount('book_details', $type === PublicationType::Book ? 1 : 0);
    $this->assertDatabaseCount('hki_details', $type === PublicationType::Hki ? 1 : 0);
    $this->assertDatabaseCount('publication_authors', 3);
    $this->assertDatabaseCount('publication_files', 1);
    $this->assertDatabaseCount('publication_status_logs', 1);
})->with(PublicationType::cases());

it('mengembalikan seluruh fixture yang dibuat dalam transaksi yang gagal', function () {
    $creator = User::factory()->create();
    $field = FieldOfStudy::query()->create(['name' => 'Bidang Rollback Uji']);

    expect(fn () => DB::transaction(function () use ($creator, $field): void {
        $publication = Publication::factory()->article()->for($creator, 'creator')->create();
        $publication->fieldsOfStudy()->attach($field->id);
        ArticleDetail::factory()->for($publication)->create();
        PublicationAuthor::factory()->for($publication)->create();
        PublicationFile::factory()->for($publication)->create();
        PublicationStatusLog::factory()->for($publication)->create();

        throw new RuntimeException('Simulasi rollback fixture.');
    }))->toThrow(RuntimeException::class, 'Simulasi rollback fixture.');

    foreach (['publications', 'publication_field_of_study', 'article_details', 'book_details', 'hki_details', 'publication_authors', 'publication_files', 'publication_status_logs'] as $table) {
        $this->assertDatabaseCount($table, 0);
    }
    $this->assertDatabaseCount('users', 1);
    $this->assertDatabaseCount('fields_of_study', 1);
});
