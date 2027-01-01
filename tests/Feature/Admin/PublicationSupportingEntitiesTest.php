<?php

use App\Enums\AccountStatus;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use App\Models\PublicationFile;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

function createSupportingPublication(?User $creator = null): Publication
{
    $publication = new Publication;
    $publication->type = PublicationType::Article;
    $publication->creator()->associate($creator ?? User::factory()->create());
    $publication->save();

    return $publication;
}

function createSupportingAuthor(Publication $publication, int $order = 1, ?User $user = null): PublicationAuthor
{
    $author = new PublicationAuthor([
        'name' => $user?->name ?? 'Penulis Eksternal',
        'affiliation' => 'Afiliasi pada karya asli',
        'author_order' => $order,
    ]);
    $author->user_id = $user?->id;
    $publication->authors()->save($author);

    return $author;
}

function supportingFileAttributes(User $uploader, string $path = 'publications/example.pdf'): array
{
    return [
        'uploaded_by' => $uploader->id,
        'category' => 'manuscript',
        'original_name' => 'Artikel Uji.pdf',
        'path' => $path,
        'disk' => 'local',
        'mime_type' => 'application/pdf',
        'size' => 12345,
        'checksum' => hash('sha256', 'contoh metadata berkas'),
    ];
}

function createSupportingFile(Publication $publication, User $uploader, string $path = 'publications/example.pdf'): PublicationFile
{
    $file = new PublicationFile;
    $file->forceFill(supportingFileAttributes($uploader, $path));
    $publication->files()->save($file);

    return $file;
}

function createSupportingLog(Publication $publication, User $actor, ?PublicationStatus $from = null, PublicationStatus $to = PublicationStatus::Draft, ?string $note = null): PublicationStatusLog
{
    $log = new PublicationStatusLog;
    $log->forceFill([
        'actor_id' => $actor->id,
        'from_status' => $from,
        'to_status' => $to,
        'note' => $note,
    ]);
    $publication->statusLogs()->save($log);

    return $log;
}

it('menyimpan penulis internal dan beberapa penulis eksternal dengan urutan yang stabil', function () {
    $publication = createSupportingPublication();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $lecturer = User::factory()->withRole(UserRole::Dosen)->create();
    $external = createSupportingAuthor($publication, 3);
    $first = createSupportingAuthor($publication, 1, $student);
    $second = createSupportingAuthor($publication, 2, $lecturer);
    $fourth = createSupportingAuthor($publication, 4);
    $second->update(['is_corresponding' => true]);

    expect($publication->authors()->pluck('id')->all())->toBe([$first->id, $second->id, $external->id, $fourth->id])
        ->and($first->user?->is($student))->toBeTrue()
        ->and($second->refresh()->is_corresponding)->toBeTrue()
        ->and($first->publication->is($publication))->toBeTrue()
        ->and($external->refresh()->user_id)->toBeNull()
        ->and($fourth->user)->toBeNull()
        ->and($student->publicationAuthorships()->sole()->is($first))->toBeTrue()
        ->and($first->refresh()->author_order)->toBe(1);
});

it('mempertahankan snapshot penulis ketika profil akun berubah atau dinonaktifkan', function () {
    $student = User::factory()->create();
    $publication = createSupportingPublication();
    $author = createSupportingAuthor($publication, 1, $student);
    $name = $author->name;

    $student->name = 'Nama akun yang diperbarui';
    $student->account_status = AccountStatus::Inactive;
    $student->save();

    expect($author->refresh()->name)->toBe($name)
        ->and($author->affiliation)->toBe('Afiliasi pada karya asli')
        ->and($author->user?->account_status)->toBe(AccountStatus::Inactive);
});

it('menolak urutan penulis yang ganda dalam satu publikasi', function () {
    $publication = createSupportingPublication();
    createSupportingAuthor($publication, 1);

    expect(fn () => createSupportingAuthor($publication, 1))->toThrow(UniqueConstraintViolationException::class);
    $this->assertDatabaseCount('publication_authors', 1);
});

it('menolak akun internal yang dicantumkan dua kali dalam satu publikasi', function () {
    $publication = createSupportingPublication();
    $student = User::factory()->create();
    createSupportingAuthor($publication, 1, $student);

    expect(fn () => createSupportingAuthor($publication, 2, $student))->toThrow(UniqueConstraintViolationException::class);
});

it('mengizinkan akun penulis yang sama pada publikasi berbeda', function () {
    $student = User::factory()->create();
    createSupportingAuthor(createSupportingPublication(), 1, $student);
    createSupportingAuthor(createSupportingPublication(), 1, $student);

    expect($student->publicationAuthorships()->count())->toBe(2);
});

it('menolak urutan penulis di luar rentang yang dapat disimpan', function (int $order) {
    $publication = createSupportingPublication();

    expect(fn () => createSupportingAuthor($publication, $order))->toThrow(ValidationException::class);
})->with([0, -1, 65536]);

it('menolak administrator sebagai penulis internal', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = createSupportingPublication($admin);

    expect(fn () => createSupportingAuthor($publication, 1, $admin))->toThrow(ValidationException::class);
});

it('menolak pemindahan penulis ke publikasi lain', function () {
    $publication = createSupportingPublication();
    $other = createSupportingPublication();
    $author = createSupportingAuthor($publication);
    $author->publication()->associate($other);

    expect(fn () => $author->save())->toThrow(ValidationException::class);
    expect($author->refresh()->publication_id)->toBe($publication->id);
});

it('menyimpan metadata berkas dengan visibilitas privat secara default', function () {
    $uploader = User::factory()->create();
    $publication = createSupportingPublication();
    $file = createSupportingFile($publication, $uploader)->refresh();

    expect($file->is_public)->toBeFalse()
        ->and($file->size)->toBe(12345)
        ->and($file->original_name)->toBe('Artikel Uji.pdf')
        ->and($file->checksum)->toBe(hash('sha256', 'contoh metadata berkas'))
        ->and($file->publication->is($publication))->toBeTrue()
        ->and($file->uploader->is($uploader))->toBeTrue()
        ->and($uploader->uploadedPublicationFiles()->sole()->is($file))->toBeTrue()
        ->and($publication->files()->sole()->is($file))->toBeTrue()
        ->and($file->toArray())->not->toHaveKey('path')
        ->and($file->toArray())->not->toHaveKey('disk')
        ->and($file->toArray())->not->toHaveKey('checksum');
});

it('mencegah dua record menunjuk lokasi berkas yang sama pada disk yang sama', function () {
    $uploader = User::factory()->create();
    createSupportingFile(createSupportingPublication(), $uploader);
    $other = createSupportingPublication();

    expect(fn () => createSupportingFile($other, $uploader))->toThrow(UniqueConstraintViolationException::class);
});

it('menolak pemindahan berkas atau penggantian identitas pengunggah', function (string $relation) {
    $publication = createSupportingPublication();
    $uploader = User::factory()->create();
    $file = createSupportingFile($publication, $uploader);

    if ($relation === 'publication') {
        $file->publication()->associate(createSupportingPublication());
    } else {
        $file->uploader()->associate(User::factory()->create());
    }

    expect(fn () => $file->save())->toThrow(ValidationException::class);
    expect($file->refresh()->publication_id)->toBe($publication->id)
        ->and($file->uploaded_by)->toBe($uploader->id);
})->with(['publication', 'uploader']);

it('menyimpan kronologi status sebagai record terpisah dengan aktor dan waktu', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $publication = createSupportingPublication($admin);
    $initial = createSupportingLog($publication, $admin)->refresh();
    $submitted = createSupportingLog($publication, $admin, PublicationStatus::Draft, PublicationStatus::Submitted, 'Diajukan')->refresh();
    $review = createSupportingLog($publication, $admin, PublicationStatus::Submitted, PublicationStatus::UnderReview)->refresh();
    $revision = createSupportingLog($publication, $admin, PublicationStatus::UnderReview, PublicationStatus::RevisionRequired, 'Lengkapi dokumen.')->refresh();

    expect($initial->from_status)->toBeNull()
        ->and($initial->to_status)->toBe(PublicationStatus::Draft)
        ->and($initial->created_at)->not->toBeNull()
        ->and($submitted->from_status)->toBe(PublicationStatus::Draft)
        ->and($revision->note)->toBe('Lengkapi dokumen.')
        ->and($revision->actor->is($admin))->toBeTrue()
        ->and($revision->publication->is($publication))->toBeTrue()
        ->and($publication->statusLogs()->pluck('id')->all())->toBe([$initial->id, $submitted->id, $review->id, $revision->id])
        ->and($admin->publicationStatusLogs()->count())->toBe(4)
        ->and(Schema::hasColumn('publication_status_logs', 'updated_at'))->toBeFalse();
});

it('menolak log dengan status asal kosong selain draft awal', function () {
    $actor = User::factory()->create();
    $publication = createSupportingPublication($actor);

    expect(fn () => createSupportingLog($publication, $actor, null, PublicationStatus::Submitted))->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_status_logs', 0);
});

it('mencegah perubahan dan penghapusan riwayat status melalui model', function () {
    $actor = User::factory()->create();
    $publication = createSupportingPublication($actor);
    $log = createSupportingLog($publication, $actor, note: 'Catatan awal');
    $log->note = 'Catatan pengganti';

    expect(fn () => $log->save())->toThrow(ValidationException::class);
    expect($log->refresh()->note)->toBe('Catatan awal');
    expect(fn () => $log->delete())->toThrow(ValidationException::class);
    $this->assertDatabaseCount('publication_status_logs', 1);
});

it('melindungi atribut identitas berkas penulis dan log dari mass assignment', function () {
    $author = new PublicationAuthor;
    $file = new PublicationFile;
    $log = new PublicationStatusLog;

    foreach (['publication_id', 'user_id'] as $attribute) {
        expect($author->isFillable($attribute))->toBeFalse();
    }
    foreach (array_keys(supportingFileAttributes(User::factory()->create())) as $attribute) {
        expect($file->isFillable($attribute))->toBeFalse();
    }
    expect($file->isFillable('is_public'))->toBeFalse()
        ->and($file->isFillable('publication_id'))->toBeFalse();
    foreach (['publication_id', 'actor_id', 'from_status', 'to_status', 'note', 'created_at'] as $attribute) {
        expect($log->isFillable($attribute))->toBeFalse();
    }
});

it('menolak status log yang tidak dikenal pada database', function (string $column) {
    $actor = User::factory()->create();
    $publication = createSupportingPublication($actor);
    $attributes = [
        'publication_id' => $publication->id,
        'actor_id' => $actor->id,
        'from_status' => 'draft',
        'to_status' => 'submitted',
    ];
    $attributes[$column] = 'invalid';

    expect(fn () => DB::table('publication_status_logs')->insert($attributes))->toThrow(QueryException::class);
})->with(['from_status', 'to_status']);

it('melindungi publikasi dan akun yang masih dirujuk entitas pendukung', function (string $entity) {
    $publication = createSupportingPublication();
    $related = User::factory()->create();

    match ($entity) {
        'author' => createSupportingAuthor($publication, 1, $related),
        'file' => createSupportingFile($publication, $related),
        'log' => createSupportingLog($publication, $related),
    };

    expect(fn () => $publication->forceDelete())->toThrow(QueryException::class);
    expect(fn () => $related->delete())->toThrow(QueryException::class);
})->with(['author', 'file', 'log']);

it('menolak foreign key publikasi dan pengguna yang tidak tersedia pada database', function (string $entity) {
    $publication = createSupportingPublication();
    $user = User::factory()->create();
    [$table, $foreignKey, $attributes] = match ($entity) {
        'author' => ['publication_authors', 'user_id', ['user_id' => $user->id, 'name' => 'Penulis', 'author_order' => 1]],
        'file' => ['publication_files', 'uploaded_by', supportingFileAttributes($user)],
        'log' => ['publication_status_logs', 'actor_id', ['actor_id' => $user->id, 'to_status' => 'draft']],
    };

    expect(fn () => DB::table($table)->insert([...$attributes, 'publication_id' => 999999]))->toThrow(QueryException::class);
    expect(fn () => DB::table($table)->insert([...$attributes, 'publication_id' => $publication->id, $foreignKey => 999999]))->toThrow(QueryException::class);
})->with(['author', 'file', 'log']);
