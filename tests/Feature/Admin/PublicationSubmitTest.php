<?php

use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Actions\Publications\SubmitPublication;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\AccountStatus;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\PublicationFile;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake(UploadPublicationFile::DISK);
});

function submitFixtureStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

/** @return array<string, mixed> */
function submitFixtureInformation(User $owner, int $fieldId): array
{
    return [
        'title' => 'Publikasi wizard', 'abstract' => 'Abstrak wizard', 'keywords' => ['Informatika'],
        'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$fieldId],
    ];
}

/** @return array{User, User, Publication, int} */
function submitFixture(PublicationType $type = PublicationType::Article, bool $complete = true, ?User $admin = null, ?string $doi = '10.1234/submit-test'): array
{
    $admin ??= User::factory()->withRole(UserRole::Admin)->create();
    $owner = submitFixtureStudent();
    $field = FieldOfStudy::firstOrCreate(['name' => 'Bidang submit test']);
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($complete) {
        $publication = $drafts->saveInformation($admin, $publication->id, submitFixtureInformation($owner, $field->id), true);
        $metadata = match ($type) {
            PublicationType::Article => [
                'article_type_id' => ArticleType::firstOrCreate(['name' => 'Jurnal submit test'])->id,
                'journal_name' => 'Jurnal Uji', 'publisher' => null, 'issn' => null, 'eissn' => null,
                'volume' => null, 'issue' => null, 'pages' => null, 'doi' => $doi,
                'publication_date' => '2020-06-10', 'sinta_rank' => null, 'indexing_ids' => [], 'publication_url' => null,
            ],
            PublicationType::Book => [
                'book_type_id' => BookType::firstOrCreate(['name' => 'Buku submit test'])->id,
                'isbn' => '9780306406157', 'eisbn' => null, 'publisher' => 'Penerbit Uji', 'publisher_city' => null,
                'edition' => null, 'page_count' => null, 'language' => 'Indonesia',
                'publication_date' => '2020-06-10', 'publication_url' => null,
            ],
            PublicationType::Hki => [
                'intellectual_property_type_id' => IntellectualPropertyType::firstOrCreate(['name' => 'HKI submit test'])->id,
                'application_number' => null, 'registration_number' => '000123', 'application_date' => null,
                'registration_date' => '2020-06-10', 'rights_holder' => 'Pemegang hak',
                'registration_authority' => 'Instansi uji', 'reference_url' => null,
            ],
        };
        $publication = app(ManagePublicationMetadata::class)->save($admin, $publication->id, $metadata, true);
    }

    return [$admin, $owner, $publication, $field->id];
}

/** @return array<string, mixed> */
function submitFixtureAuthors(User $owner, bool $multiple = false): array
{
    $authors = [['user_id' => $owner->id, 'name' => $owner->name]];
    if ($multiple) {
        $authors[] = ['user_id' => null, 'name' => 'Penulis eksternal'];
    }

    return ['submitted_for' => $owner->id, 'authors' => $authors];
}

function submitFixturePdf(): string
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

function submitFixtureUpload(User $admin, Publication $publication, PublicationFileCategory $category): PublicationFile
{
    return app(UploadPublicationFile::class)->upload(
        $admin, $publication->id, $category, UploadedFile::fake()->createWithContent('uji.pdf', submitFixturePdf()),
    );
}

function submitFixtureRequiredFiles(User $admin, Publication $publication): void
{
    foreach (PublicationFileCategory::cases() as $category) {
        if ($category->isAlwaysRequiredFor($publication->type)
            || ($publication->type === PublicationType::Article && $category === PublicationFileCategory::PublicationProof)) {
            submitFixtureUpload($admin, $publication, $category);
        }
    }
}

/** @return array{User, User, Publication, int} */
function submitReadyFixture(PublicationType $type = PublicationType::Article, ?User $admin = null, ?string $doi = '10.1234/submit-test', bool $multiple = true, bool $confirm = true, bool $proof = true): array
{
    [$admin, $owner, $publication, $fieldId] = submitFixture($type, admin: $admin, doi: $doi);
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, submitFixtureAuthors($owner, $multiple), true);
    if ($type === PublicationType::Article && ! $proof) {
        submitFixtureUpload($admin, $publication, PublicationFileCategory::Manuscript);
    } else {
        submitFixtureRequiredFiles($admin, $publication);
    }
    $wizard->advanceFromFiles($admin, $publication->id, $type === PublicationType::Article && ! $proof);
    if ($multiple && $confirm) {
        $wizard->saveReview($admin, $publication->id, true);
    }

    return [$admin, $owner, $publication->refresh(), $fieldId];
}

function submitLatestLog(Publication $publication): PublicationStatusLog
{
    return $publication->statusLogs()->reorder('id', 'desc')->firstOrFail();
}

function submitNow(User $actor, Publication $publication, bool $proof = false, ?string $note = null): Publication
{
    return app(SubmitPublication::class)->handle($actor, $publication->id, $publication->status, submitLatestLog($publication)->id, $proof, $note);
}

/** Test-only fixture for the two Admin transitions implemented in the next stage. */
function submitFixtureRevision(User $admin, Publication $publication): Publication
{
    return DB::transaction(function () use ($admin, $publication): Publication {
        $publication = Publication::query()->lockForUpdate()->findOrFail($publication->id);
        foreach ([PublicationStatus::UnderReview, PublicationStatus::RevisionRequired] as $target) {
            $from = $publication->status;
            $publication->status = $target;
            $publication->save();
            $log = new PublicationStatusLog;
            $log->actor_id = $admin->id;
            $log->from_status = $from;
            $log->to_status = $target;
            $log->note = $target === PublicationStatus::RevisionRequired ? 'Mohon perbaiki metadata.' : null;
            $publication->statusLogs()->save($log);
        }

        return $publication->refresh();
    });
}

/** Use the real draft metadata action to change a DOI during revision. */
function submitChangeDoi(User $admin, Publication $publication, string $doi): void
{
    $detail = $publication->articleDetail()->firstOrFail();
    app(ManagePublicationMetadata::class)->save($admin, $publication->id, [
        'article_type_id' => $detail->article_type_id,
        'journal_name' => $detail->journal_name,
        'publisher' => null, 'issn' => null, 'eissn' => null, 'volume' => null,
        'issue' => null, 'pages' => null, 'doi' => $doi,
        'publication_date' => '2020-06-10', 'sinta_rank' => null, 'indexing_ids' => [], 'publication_url' => null,
    ]);
}

it('mengirim publikasi lengkap secara atomik dengan klaim dan log untuk setiap jenis', function (PublicationType $type, string $identifier) {
    [$admin, , $publication] = submitReadyFixture($type);
    $initial = submitLatestLog($publication)->getRawOriginal();
    $consent = $publication->author_consent_confirmed_at?->toDateTimeString();
    $result = submitNow($admin, $publication, note: '  Pengajuan pertama  ');
    $log = submitLatestLog($result);
    expect($result->status)->toBe(PublicationStatus::Submitted)
        ->and($result->current_step)->toBe(5)
        ->and($result->submitted_at)->not->toBeNull()
        ->and($result->approved_at)->toBeNull()
        ->and($result->published_at)->toBeNull()
        ->and($result->published_by)->toBeNull()
        ->and($result->author_consent_confirmed_at?->toDateTimeString())->toBe($consent)
        ->and($result->statusLogs()->count())->toBe(2)
        ->and($result->statusLogs()->firstOrFail()->getRawOriginal())->toBe($initial)
        ->and($log->from_status)->toBe(PublicationStatus::Draft)
        ->and($log->to_status)->toBe(PublicationStatus::Submitted)
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->note)->toBe('Pengajuan pertama')
        ->and($log->created_at?->toDateTimeString())->toBe($result->submitted_at?->toDateTimeString())
        ->and($log->article_manuscript_shows_publication)->toBe($type === PublicationType::Article ? false : null)
        ->and($result->identifierClaims()->sole()->identifier_type)->toBe($identifier);
})->with([
    [PublicationType::Article, 'doi'],
    [PublicationType::Book, 'isbn'],
    [PublicationType::Hki, 'hki_registration'],
]);

it('mengizinkan pemilik mengirim karya penulis tunggal tanpa konfirmasi co-author dan tanpa DOI', function () {
    [, $owner, $publication] = submitReadyFixture(doi: null, multiple: false);
    $result = submitNow($owner, $publication);
    expect($result->status)->toBe(PublicationStatus::Submitted)
        ->and($result->identifierClaims()->count())->toBe(0)
        ->and($result->author_consent_confirmed_at)->toBeNull()
        ->and(submitLatestLog($result)->actor_id)->toBe($owner->id);
});

it('menolak data belum lengkap walaupun progres lima', function () {
    [$admin, , $publication] = submitFixture(complete: false);
    $publication->current_step = 5;
    $publication->save();
    expect(fn () => submitNow($admin, $publication))->toThrow(ValidationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($publication->submitted_at)->toBeNull()
        ->and($publication->identifierClaims()->count())->toBe(0)
        ->and($publication->statusLogs()->count())->toBe(1);
});

it('tidak memberikan konfirmasi co-author secara otomatis saat submit', function () {
    [$admin, , $publication] = submitReadyFixture(confirm: false);
    expect(fn () => submitNow($admin, $publication))->toThrow(ValidationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($publication->author_consent_confirmed_at)->toBeNull()
        ->and($publication->statusLogs()->count())->toBe(1);
});

it('menolak file fisik hilang meskipun wizard sebelumnya lengkap', function () {
    [$admin, , $publication] = submitReadyFixture();
    Storage::disk(UploadPublicationFile::DISK)->delete($publication->files()->firstOrFail()->path);
    expect(fn () => submitNow($admin, $publication))->toThrow(ValidationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($publication->identifierClaims()->count())->toBe(0)
        ->and($publication->statusLogs()->count())->toBe(1);
});

it('mewajibkan deklarasi bukti terbit saat submit artikel tanpa bukti terpisah dan menyimpannya pada log', function () {
    [$admin, , $publication] = submitReadyFixture(proof: false);
    expect(fn () => submitNow($admin, $publication))->toThrow(ValidationException::class);
    $result = submitNow($admin, $publication, proof: true);
    expect(submitLatestLog($result)->article_manuscript_shows_publication)->toBeTrue()
        ->and($result->status)->toBe(PublicationStatus::Submitted);
});

it('menolak deklarasi artikel pada jenis lain', function (PublicationType $type) {
    [$admin, , $publication] = submitReadyFixture($type);
    expect(fn () => submitNow($admin, $publication, proof: true))->toThrow(ValidationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft);
})->with([PublicationType::Book, PublicationType::Hki]);

it('menolak pengguna yang bukan pemilik meskipun tercatat sebagai penulis', function () {
    [$admin, $owner, $publication] = submitReadyFixture(multiple: false);
    $other = submitFixtureStudent();
    app(ManagePublicationWizard::class)->saveAuthors($admin, $publication->id, [
        'submitted_for' => $owner->id,
        'authors' => [['user_id' => $owner->id, 'name' => $owner->name], ['user_id' => $other->id, 'name' => $other->name]],
    ]);
    app(ManagePublicationWizard::class)->saveReview($admin, $publication->id, true);
    expect(fn () => submitNow($other, $publication->refresh()))->toThrow(AuthorizationException::class);
    expect(fn () => submitNow(submitFixtureStudent(), $publication))->toThrow(AuthorizationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft);
});

it('memeriksa ulang akun aktor yang berubah menjadi nonaktif', function () {
    [, $owner, $publication] = submitReadyFixture();
    User::query()->whereKey($owner->id)->update(['account_status' => AccountStatus::Inactive->value]);
    expect(fn () => submitNow($owner, $publication))->toThrow(AuthorizationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft);
});

it('menolak permintaan submit ulang dengan status asal kedaluwarsa', function () {
    [$admin, , $publication] = submitReadyFixture();
    $expected = submitLatestLog($publication)->id;
    $result = submitNow($admin, $publication);
    expect(fn () => app(SubmitPublication::class)->handle($admin, $publication->id, PublicationStatus::Draft, $expected))->toThrow(ValidationException::class);
    expect($result->refresh()->statusLogs()->count())->toBe(2)
        ->and($result->identifierClaims()->count())->toBe(1);
});

it('menolak ID riwayat status yang tidak sesuai dan pengajuan tanpa riwayat', function () {
    [$admin, , $publication] = submitReadyFixture();
    expect(fn () => app(SubmitPublication::class)->handle($admin, $publication->id, PublicationStatus::Draft, submitLatestLog($publication)->id + 1))->toThrow(ValidationException::class);
    $unlogged = Publication::factory()->create(['created_by' => $admin->id]);
    expect(fn () => app(SubmitPublication::class)->handle($admin, $unlogged->id, PublicationStatus::Draft, 1))->toThrow(ValidationException::class);
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft);
});

it('menolak konflik DOI tanpa mengubah status waktu submit atau riwayat', function () {
    [$admin, , $first] = submitReadyFixture();
    submitNow($admin, $first);
    [, , $second] = submitReadyFixture(admin: $admin);
    expect(fn () => submitNow($admin, $second))->toThrow(ValidationException::class);
    expect($second->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($second->submitted_at)->toBeNull()
        ->and($second->statusLogs()->count())->toBe(1)
        ->and($second->identifierClaims()->count())->toBe(0)
        ->and($first->identifierClaims()->count())->toBe(1);
});

it('memperbarui waktu submit dan klaim setelah revisi tanpa menimpa log lama', function () {
    [$admin, , $publication] = submitReadyFixture();
    $first = submitNow($admin, $publication);
    $oldTime = $first->submitted_at?->toDateTimeString();
    $revision = submitFixtureRevision($admin, $first);
    $oldLogs = $revision->statusLogs()->get()->map(fn (PublicationStatusLog $log) => $log->getRawOriginal())->all();
    submitChangeDoi($admin, $revision, '10.1234/revised');
    expect($revision->identifierClaims()->sole()->normalized_value)->toBe('10.1234/submit-test');
    expect(fn () => submitNow($admin, $revision->refresh()))->toThrow(ValidationException::class);
    app(ManagePublicationWizard::class)->saveReview($admin, $revision->id, true);
    $this->travel(1)->minutes();
    $result = submitNow($admin, $revision->refresh());
    expect($result->status)->toBe(PublicationStatus::Submitted)
        ->and($result->submitted_at?->toDateTimeString())->not->toBe($oldTime)
        ->and($result->identifierClaims()->sole()->normalized_value)->toBe('10.1234/revised')
        ->and($result->statusLogs()->count())->toBe(5)
        ->and($result->statusLogs()->limit(4)->get()->map(fn (PublicationStatusLog $log) => $log->getRawOriginal())->all())->toBe($oldLogs)
        ->and(submitLatestLog($result)->from_status)->toBe(PublicationStatus::RevisionRequired);
});

it('mempertahankan klaim dan timestamp sebelumnya ketika resubmit konflik', function () {
    [$admin, , $first] = submitReadyFixture();
    $first = submitNow($admin, $first);
    [, , $other] = submitReadyFixture(admin: $admin, doi: '10.1234/other');
    submitNow($admin, $other);
    $revision = submitFixtureRevision($admin, $first);
    $oldTime = $revision->submitted_at?->toDateTimeString();
    $claimId = $revision->identifierClaims()->sole()->id;
    submitChangeDoi($admin, $revision, '10.1234/other');
    app(ManagePublicationWizard::class)->saveReview($admin, $revision->id, true);
    expect(fn () => submitNow($admin, $revision->refresh()))->toThrow(ValidationException::class);
    expect($revision->refresh()->status)->toBe(PublicationStatus::RevisionRequired)
        ->and($revision->submitted_at?->toDateTimeString())->toBe($oldTime)
        ->and($revision->identifierClaims()->sole()->id)->toBe($claimId)
        ->and($revision->statusLogs()->count())->toBe(4);
});

it('menolak permintaan lama dari siklus revisi sebelumnya walaupun status sama', function () {
    [$admin, , $publication] = submitReadyFixture();
    $revision = submitFixtureRevision($admin, submitNow($admin, $publication));
    $oldLogId = submitLatestLog($revision)->id;
    $current = submitFixtureRevision($admin, submitNow($admin, $revision));
    expect(fn () => app(SubmitPublication::class)->handle($admin, $current->id, PublicationStatus::RevisionRequired, $oldLogId))->toThrow(ValidationException::class);
    expect($current->refresh()->status)->toBe(PublicationStatus::RevisionRequired)
        ->and($current->statusLogs()->count())->toBe(7);
});

it('membatalkan status timestamp dan klaim apabila penulisan log gagal', function () {
    [$admin, , $publication] = submitReadyFixture();
    $before = $publication->getRawOriginal();
    Event::listen('eloquent.creating: '.PublicationStatusLog::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan riwayat status');
    });
    expect(fn () => submitNow($admin, $publication))->toThrow(RuntimeException::class, 'Simulasi kegagalan riwayat status');
    expect($publication->refresh()->getRawOriginal())->toBe($before)
        ->and($publication->identifierClaims()->count())->toBe(0)
        ->and($publication->statusLogs()->count())->toBe(1);
});
