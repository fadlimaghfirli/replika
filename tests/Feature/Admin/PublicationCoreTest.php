<?php

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\FieldOfStudy;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function createCorePublication(User $creator, PublicationType $type = PublicationType::Article): Publication
{
    $publication = new Publication;
    $publication->type = $type;
    $publication->creator()->associate($creator);
    $publication->save();

    return $publication;
}

it('menyimpan draft kosong untuk setiap jenis publikasi', function (PublicationType $type, string $label) {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = createCorePublication($admin, $type)->refresh();

    expect($publication->type)->toBe($type)
        ->and($type->label())->toBe($label)
        ->and($publication->status)->toBe(PublicationStatus::Draft)
        ->and($publication->status->label())->toBe('Draft')
        ->and($publication->current_step)->toBe(1)
        ->and($publication->title)->toBeNull()
        ->and($publication->abstract)->toBeNull()
        ->and($publication->keywords)->toBeNull()
        ->and($publication->publication_year)->toBeNull()
        ->and($publication->owner)->toBeNull()
        ->and($publication->published_at)->toBeNull()
        ->and($publication->published_by)->toBeNull()
        ->and($publication->creator->is($admin))->toBeTrue();
})->with([
    'artikel' => [PublicationType::Article, 'Artikel'],
    'buku' => [PublicationType::Book, 'Buku'],
    'hki' => [PublicationType::Hki, 'HKI'],
]);

it('memisahkan pembuat dan pemilik serta menyimpan metadata umum', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $publication = createCorePublication($admin);
    $publication->owner()->associate($student);
    $publication->fill([
        'title' => 'Media Pembelajaran Informatika',
        'abstract' => 'Contoh abstrak.',
        'keywords' => ['Informatika', 'Pembelajaran'],
        'publication_year' => 2024,
    ]);
    $publication->current_step = 2;
    $publication->save();
    $publication->refresh();

    expect($publication->creator->is($admin))->toBeTrue()
        ->and($publication->owner?->is($student))->toBeTrue()
        ->and($publication->keywords)->toBe(['Informatika', 'Pembelajaran'])
        ->and($publication->publication_year)->toBe(2024)
        ->and($publication->current_step)->toBe(2)
        ->and($admin->createdPublications()->sole()->is($publication))->toBeTrue()
        ->and($student->ownedPublications()->sole()->is($publication))->toBeTrue()
        ->and($admin->ownedPublications()->count())->toBe(0);
});

it('mendukung beberapa bidang keilmuan dan mempertahankan kategori historis', function () {
    $publication = createCorePublication(User::factory()->create());
    $first = FieldOfStudy::create(['name' => 'Pendidikan Informatika']);
    $second = FieldOfStudy::create(['name' => 'Kecerdasan Buatan']);
    $publication->fieldsOfStudy()->attach([$first->id, $second->id]);
    $other = createCorePublication(User::factory()->create(), PublicationType::Book);
    $other->fieldsOfStudy()->attach($first->id);

    $first->update(['is_active' => false]);

    expect($publication->fieldsOfStudy()->count())->toBe(2)
        ->and($first->publications()->count())->toBe(2)
        ->and($publication->fieldsOfStudy()->where('fields_of_study.id', $first->id)->sole()->is_active)->toBeFalse();
});

it('mencegah bidang keilmuan yang sama terhubung dua kali', function () {
    $publication = createCorePublication(User::factory()->create());
    $field = FieldOfStudy::create(['name' => 'Teknologi Pendidikan']);
    $publication->fieldsOfStudy()->attach($field->id);

    expect(fn () => $publication->fieldsOfStudy()->attach($field->id))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('menolak foreign key pembuat yang tidak tersedia', function () {
    expect(fn () => DB::table('publications')->insert([
        'type' => 'article',
        'created_by' => 999999,
    ]))->toThrow(QueryException::class);
});

it('mencegah penghapusan bidang keilmuan yang masih digunakan', function () {
    $publication = createCorePublication(User::factory()->create());
    $field = FieldOfStudy::create(['name' => 'Multimedia']);
    $publication->fieldsOfStudy()->attach($field->id);

    expect(fn () => $field->delete())->toThrow(QueryException::class);
});

it('menolak jenis atau status yang tidak dikenal pada database', function (string $column) {
    $user = User::factory()->create();
    $data = ['type' => 'article', 'created_by' => $user->id, 'status' => 'draft'];
    $data[$column] = 'invalid';

    expect(fn () => DB::table('publications')->insert($data))->toThrow(QueryException::class);
})->with(['type', 'status']);

it('mencegah perubahan jenis publikasi setelah draft dibuat', function () {
    $publication = createCorePublication(User::factory()->create());
    $publication->type = PublicationType::Book;

    expect(fn () => $publication->save())->toThrow(ValidationException::class);
    expect($publication->refresh()->type)->toBe(PublicationType::Article);
});

it('mencegah perubahan pembuat publikasi', function () {
    $creator = User::factory()->create();
    $publication = createCorePublication($creator);
    $publication->creator()->associate(User::factory()->create());

    expect(fn () => $publication->save())->toThrow(ValidationException::class);
    expect($publication->refresh()->created_by)->toBe($creator->id);
});

it('menolak langkah wizard di luar rentang', function (int $step) {
    $publication = createCorePublication(User::factory()->create());
    $publication->current_step = $step;

    expect(fn () => $publication->save())->toThrow(ValidationException::class);
})->with([0, 6]);

it('melindungi atribut sistem dari mass assignment biasa', function () {
    $publication = new Publication;

    foreach (['type', 'created_by', 'submitted_for', 'status', 'current_step', 'author_consent_confirmed_at', 'author_consent_confirmed_by', 'submitted_at', 'approved_at', 'published_at', 'published_by'] as $attribute) {
        expect($publication->isFillable($attribute))->toBeFalse();
    }

    expect($publication->isFillable('title'))->toBeTrue();
});

it('menolak visibilitas katalog sebelum publikasi disetujui', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = createCorePublication($admin);
    $publication->published_at = now();
    $publication->publisher()->associate($admin);

    expect(fn () => $publication->save())->toThrow(ValidationException::class);
});

it('memisahkan status disetujui dari visibilitas katalog', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = createCorePublication($admin);

    // Fixture model saja; action workflow akan diuji pada tahap berikutnya.
    $publication->status = PublicationStatus::Approved;
    $publication->approved_at = now();
    $publication->save();

    expect($publication->refresh()->published_at)->toBeNull()
        ->and($publication->published_by)->toBeNull();

    $publication->published_at = now();
    expect(fn () => $publication->save())->toThrow(ValidationException::class);

    $publication->publisher()->associate($admin);
    $publication->save();
    expect($publication->refresh()->status)->toBe(PublicationStatus::Approved)
        ->and($publication->publisher?->is($admin))->toBeTrue()
        ->and($publication->published_at)->not->toBeNull();
});
