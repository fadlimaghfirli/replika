<?php

use App\Actions\Publications\FindSimilarPublications;
use App\Actions\Publications\ManagePublicationIdentifierClaims;
use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\BookType;
use App\Models\Publication;
use App\Models\PublicationIdentifierClaim;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// These helpers simulate the future workflow's transaction boundary. They are
// test-only: the real submit action will also authorize, validate and log.
function identifierClaimSubmit(Publication $publication): void
{
    DB::transaction(function () use ($publication): void {
        $locked = Publication::query()->lockForUpdate()->findOrFail($publication->id);
        $locked->status = PublicationStatus::Submitted;
        $locked->save();
        app(ManagePublicationIdentifierClaims::class)->synchronize($locked);
    });
}

function identifierClaimArticle(?string $doi): Publication
{
    $publication = Publication::factory()->article()->create();
    $publication->articleDetail()->create(['doi' => $doi]);

    return $publication;
}

function identifierClaimBook(BookType $category, ?string $isbn, ?string $eisbn = null): Publication
{
    $publication = Publication::factory()->book()->create();
    $publication->bookDetail()->create(['book_type_id' => $category->id, 'isbn' => $isbn, 'eisbn' => $eisbn]);

    return $publication;
}

function identifierClaimHki(?string $number, ?string $authority): Publication
{
    $publication = Publication::factory()->hki()->create();
    $publication->hkiDetail()->create(['registration_number' => $number, 'registration_authority' => $authority]);

    return $publication;
}

it('tidak membuat klaim pada draft yang memiliki DOI sama', function () {
    identifierClaimArticle('10.1234/abc');
    identifierClaimArticle('10.1234/abc');

    expect(PublicationIdentifierClaim::query()->count())->toBe(0);
});

it('mengklaim DOI kanonis dan menolak variasi identitas yang sama', function (string $duplicate) {
    $first = identifierClaimArticle('https://doi.org/10.1234/ABC');
    $other = identifierClaimArticle($duplicate);
    identifierClaimSubmit($first);
    $claim = $first->identifierClaims()->sole();
    expect($claim->identifier_type)->toBe('doi')
        ->and($claim->normalized_value)->toBe('10.1234/abc')
        ->and($claim->identifier_hash)->toBe(hash('sha256', '10.1234/abc'))
        ->and($claim->publication->is($first))->toBeTrue();

    expect(fn () => identifierClaimSubmit($other))->toThrow(ValidationException::class);
    expect($other->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($other->identifierClaims()->count())->toBe(0)
        ->and($first->identifierClaims()->count())->toBe(1);
})->with(['10.1234/abc', 'doi:10.1234/ABC', 'https://dx.doi.org/10.1234/AbC']);

it('mengizinkan identifier opsional yang belum tersedia', function (string $kind) {
    $publication = $kind === 'article'
        ? identifierClaimArticle(null)
        : identifierClaimBook(BookType::create(['name' => 'Buku Ajar']), null);
    identifierClaimSubmit($publication);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Submitted)
        ->and($publication->identifierClaims()->count())->toBe(0);
})->with(['article', 'book']);

it('menggunakan namespace bersama ISBN dan e-ISBN dengan satu klaim per nilai kanonis', function () {
    $category = BookType::create(['name' => 'Buku Ajar']);
    $first = identifierClaimBook($category, '0-306-40615-2', '978-0-306-40615-7');
    identifierClaimSubmit($first);
    expect($first->identifierClaims()->count())->toBe(1)
        ->and($first->identifierClaims()->sole()->normalized_value)->toBe('9780306406157');
    $other = identifierClaimBook($category, null, '9780306406157');
    expect(fn () => identifierClaimSubmit($other))->toThrow(ValidationException::class);
    expect($other->refresh()->status)->toBe(PublicationStatus::Draft);
});

it('membuat dua klaim untuk ISBN cetak dan elektronik yang berbeda', function () {
    $category = BookType::create(['name' => 'Buku Referensi']);
    $publication = identifierClaimBook($category, '9780306406157', '9780131103627');
    identifierClaimSubmit($publication);
    expect($publication->identifierClaims()->orderBy('normalized_value')->pluck('normalized_value')->all())
        ->toBe(['9780131103627', '9780306406157']);
});

it('tidak memblokir bab berbeda atau buku induk yang berbagi ISBN', function () {
    $chapter = BookType::create(['name' => 'Book Chapter']);
    $chapter->update(['name' => 'Bab Buku']);
    $book = BookType::create(['name' => 'Buku Referensi']);
    $first = identifierClaimBook($chapter, '9780306406157');
    $second = identifierClaimBook($chapter, '9780306406157');
    $whole = identifierClaimBook($book, '9780306406157');
    identifierClaimSubmit($whole);
    identifierClaimSubmit($first);
    identifierClaimSubmit($second);
    expect($chapter->refresh()->slug)->toBe('book-chapter')
        ->and($first->identifierClaims()->count())->toBe(0)
        ->and($second->identifierClaims()->count())->toBe(0)
        ->and($whole->identifierClaims()->count())->toBe(1);
});

it('menolak identifier tidak valid walaupun metadata dimasukkan langsung', function (string $kind) {
    $publication = match ($kind) {
        'article' => identifierClaimArticle('invalid'),
        'book' => identifierClaimBook(BookType::create(['name' => 'Buku Ajar']), '9780306406158'),
        'chapter' => identifierClaimBook(BookType::create(['name' => 'Book Chapter']), '9780306406158'),
        'hki' => identifierClaimHki(null, 'Instansi Uji'),
        'hki authority' => identifierClaimHki('0012', '   '),
    };
    expect(fn () => identifierClaimSubmit($publication))->toThrow(ValidationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($publication->identifierClaims()->count())->toBe(0);
})->with(['article', 'book', 'chapter', 'hki', 'hki authority']);

it('mengklaim nomor HKI bersama instansi dengan normalisasi yang konservatif', function () {
    $first = identifierClaimHki(' 00-12/AB ', ' Instansi   Resmi ');
    identifierClaimSubmit($first);
    expect(json_decode($first->identifierClaims()->sole()->normalized_value, true))->toBe(['instansi resmi', '00-12/ab']);
    $other = identifierClaimHki('00-12/ab', 'INSTANSI RESMI');
    expect(fn () => identifierClaimSubmit($other))->toThrow(ValidationException::class);

    foreach ([['00-12/AB', 'Instansi Lain'], ['0-12/AB', 'Instansi Resmi'], ['0012/AB', 'Instansi Resmi'], ['00-12 /AB', 'Instansi Resmi']] as [$number, $authority]) {
        identifierClaimSubmit(identifierClaimHki($number, $authority));
    }
    expect(PublicationIdentifierClaim::query()->count())->toBe(5);
});

it('mempertahankan klaim selama status aktif dan revisi meskipun metadata berubah', function (PublicationStatus $status) {
    $first = identifierClaimArticle('10.1234/abc');
    identifierClaimSubmit($first);
    $first->refresh();
    $first->status = $status;
    $first->save();
    if ($status === PublicationStatus::RevisionRequired) {
        $first->articleDetail()->update(['doi' => '10.1234/new']);
    }
    $other = identifierClaimArticle('10.1234/abc');
    expect(fn () => identifierClaimSubmit($other))->toThrow(ValidationException::class);
    expect($first->identifierClaims()->sole()->normalized_value)->toBe('10.1234/abc');
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::RevisionRequired, PublicationStatus::Approved]);

it('mengganti klaim saat pengajuan ulang dan tidak mengganti record jika identitas tetap sama', function () {
    $first = identifierClaimArticle('10.1234/abc');
    identifierClaimSubmit($first);
    $id = $first->identifierClaims()->sole()->id;
    identifierClaimSubmit($first);
    expect($first->identifierClaims()->sole()->id)->toBe($id);
    $first->refresh();
    $first->status = PublicationStatus::RevisionRequired;
    $first->save();
    $first->articleDetail()->update(['doi' => '10.1234/new']);
    identifierClaimSubmit($first);
    expect($first->identifierClaims()->sole()->normalized_value)->toBe('10.1234/new');
    identifierClaimSubmit(identifierClaimArticle('10.1234/abc'));
    expect(PublicationIdentifierClaim::query()->count())->toBe(2);
});

it('rollback klaim baru sebagian dan mempertahankan klaim lama saat pengajuan ulang konflik', function () {
    $category = BookType::create(['name' => 'Buku Ajar']);
    $blocker = identifierClaimBook($category, '9780306406157');
    $revision = identifierClaimBook($category, '9780201633610');
    identifierClaimSubmit($blocker);
    identifierClaimSubmit($revision);
    $oldId = $revision->identifierClaims()->sole()->id;
    $revision->refresh();
    $revision->status = PublicationStatus::RevisionRequired;
    $revision->save();
    $revision->bookDetail()->update(['isbn' => '9780131103627', 'eisbn' => '9780306406157']);
    expect(fn () => identifierClaimSubmit($revision))->toThrow(ValidationException::class);
    expect($revision->refresh()->status)->toBe(PublicationStatus::RevisionRequired)
        ->and($revision->identifierClaims()->sole()->id)->toBe($oldId)
        ->and($revision->identifierClaims()->sole()->normalized_value)->toBe('9780201633610')
        ->and(PublicationIdentifierClaim::query()->where('normalized_value', '9780131103627')->exists())->toBeFalse();
});

it('melepas klaim ketika ditolak tanpa menghapus metadata', function () {
    $first = identifierClaimArticle('10.1234/abc');
    identifierClaimSubmit($first);
    DB::transaction(function () use ($first): void {
        $locked = Publication::query()->lockForUpdate()->findOrFail($first->id);
        $locked->status = PublicationStatus::Rejected;
        $locked->save();
        app(ManagePublicationIdentifierClaims::class)->releaseRejected($locked);
    });
    expect($first->refresh()->status)->toBe(PublicationStatus::Rejected)
        ->and($first->articleDetail()->sole()->doi)->toBe('10.1234/abc')
        ->and($first->identifierClaims()->count())->toBe(0);
    identifierClaimSubmit(identifierClaimArticle('10.1234/abc'));
    expect(PublicationIdentifierClaim::query()->count())->toBe(1);
});

it('menolak operasi klaim pada status yang tidak sesuai', function () {
    $draft = identifierClaimArticle('10.1234/abc');
    $action = app(ManagePublicationIdentifierClaims::class);
    expect(fn () => DB::transaction(fn () => $action->synchronize($draft)))->toThrow(LogicException::class);
    identifierClaimSubmit($draft);
    expect(fn () => DB::transaction(fn () => $action->releaseRejected($draft)))->toThrow(LogicException::class);
    expect($draft->identifierClaims()->count())->toBe(1);
});

it('mempertahankan klaim jika pelepasan ikut rollback transaksi luar', function () {
    $first = identifierClaimArticle('10.1234/abc');
    identifierClaimSubmit($first);
    expect(fn () => DB::transaction(function () use ($first): void {
        $locked = Publication::query()->lockForUpdate()->findOrFail($first->id);
        $locked->status = PublicationStatus::Rejected;
        $locked->save();
        app(ManagePublicationIdentifierClaims::class)->releaseRejected($locked);
        throw new RuntimeException('Uji rollback log status');
    }))->toThrow(RuntimeException::class);
    expect($first->refresh()->status)->toBe(PublicationStatus::Submitted)
        ->and($first->identifierClaims()->count())->toBe(1);
});

it('menegakkan constraint unik langsung pada database tanpa pemeriksaan aplikasi', function () {
    $first = identifierClaimArticle('10.1234/abc');
    identifierClaimSubmit($first);
    $other = identifierClaimArticle('10.1234/abc');
    expect(fn () => DB::transaction(fn () => DB::table('publication_identifier_claims')->insert([
        'publication_id' => $other->id,
        'identifier_type' => 'doi',
        'normalized_value' => '10.1234/abc',
        'identifier_hash' => hash('sha256', '10.1234/abc'),
        'created_at' => now(),
    ])))->toThrow(UniqueConstraintViolationException::class);
    expect(PublicationIdentifierClaim::query()->count())->toBe(1);
});

it('menghasilkan peringatan judul yang sama atau mirip tanpa memblokir klaim', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $source = identifierClaimArticle(null);
    $source->update(['title' => 'Pengembangan media pembelajaran informatika interaktif', 'publication_year' => 2026]);
    $exact = identifierClaimArticle(null);
    $exact->update(['title' => ' PENGEMBANGAN   MEDIA pembelajaran informatika interaktif! ', 'publication_year' => 2026]);
    $similar = identifierClaimArticle(null);
    $similar->update(['title' => 'Pengembangan media pembelajaran informatika interaktif web', 'publication_year' => 2026]);
    $different = identifierClaimArticle(null);
    $different->update(['title' => 'Evaluasi jaringan komputer', 'publication_year' => 2026]);
    $draft = identifierClaimArticle(null);
    $draft->update(['title' => $source->title, 'publication_year' => 2026]);
    foreach ([$exact, $similar, $different] as $publication) {
        identifierClaimSubmit($publication);
    }
    $result = app(FindSimilarPublications::class)->find($admin, $source);
    expect(array_column($result, 'publication_id'))->toBe([$exact->id, $similar->id])
        ->and($result[0]['score'])->toBe(1.0)
        ->and($result[1]['score'])->toBeGreaterThanOrEqual(0.8);
    identifierClaimSubmit($source);
    expect($source->refresh()->status)->toBe(PublicationStatus::Submitted);
});

it('menyertakan kandidat beda tahun jika memiliki penulis internal yang sama', function () {
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $source = identifierClaimArticle(null);
    $other = identifierClaimArticle(null);
    $source->update(['title' => 'Media pembelajaran informatika', 'publication_year' => 2026]);
    $other->update(['title' => $source->title, 'publication_year' => 2025]);
    foreach ([$source, $other] as $publication) {
        $author = $publication->authors()->make(['name' => $student->name, 'author_order' => 1]);
        $author->user()->associate($student);
        $author->save();
    }
    identifierClaimSubmit($other);
    expect(array_column(app(FindSimilarPublications::class)->find($admin, $source), 'publication_id'))->toBe([$other->id]);
});

it('menolak akses peringatan kemiripan oleh non-admin', function () {
    $student = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $source = identifierClaimArticle(null);
    expect(fn () => app(FindSimilarPublications::class)->find($student, $source))->toThrow(AuthorizationException::class);
});

it('menghentikan migrasi apabila ditemukan publikasi aktif yang belum direkonsiliasi', function () {
    $publication = identifierClaimArticle(null);
    identifierClaimSubmit($publication);
    $migration = require database_path('migrations/2027_01_01_053000_create_publication_identifier_claims_table.php');
    expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'Terdapat publikasi non-draft aktif. Rekonsiliasi identitas publikasi sebelum migrasi klaim.');
});

it('menghapus klaim DOI opsional hanya setelah revisi dikirim ulang', function () {
    $first = identifierClaimArticle('10.1234/abc');
    identifierClaimSubmit($first);
    $first->refresh();
    $first->status = PublicationStatus::RevisionRequired;
    $first->save();
    $first->articleDetail()->update(['doi' => null]);
    expect($first->identifierClaims()->count())->toBe(1);
    identifierClaimSubmit($first);
    expect($first->identifierClaims()->count())->toBe(0);
    identifierClaimSubmit(identifierClaimArticle('10.1234/abc'));
    expect(PublicationIdentifierClaim::query()->count())->toBe(1);
});

it('mendukung sinkronisasi koreksi approved dan rollback metadata saat terjadi konflik', function () {
    $first = identifierClaimArticle('10.1234/abc');
    identifierClaimSubmit($first);
    $first->refresh();
    $first->status = PublicationStatus::Approved;
    $first->save();
    identifierClaimSubmit(identifierClaimArticle('10.1234/blocked'));

    $correct = function (string $doi) use ($first): void {
        DB::transaction(function () use ($first, $doi): void {
            $locked = Publication::query()->lockForUpdate()->findOrFail($first->id);
            $locked->articleDetail()->update(['doi' => $doi]);
            app(ManagePublicationIdentifierClaims::class)->synchronize($locked);
        });
    };

    expect(fn () => $correct('10.1234/blocked'))->toThrow(ValidationException::class);
    expect($first->articleDetail()->sole()->doi)->toBe('10.1234/abc')
        ->and($first->identifierClaims()->sole()->normalized_value)->toBe('10.1234/abc');
    $correct('10.1234/corrected');
    expect($first->refresh()->status)->toBe(PublicationStatus::Approved)
        ->and($first->identifierClaims()->sole()->normalized_value)->toBe('10.1234/corrected');
});
