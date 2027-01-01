<?php

use App\Actions\Publications\DeletePublicationFile;
use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Actions\Publications\SubmitPublication;
use App\Actions\Publications\UploadPublicationFile;
use App\Actions\Publications\ValidatePublication;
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
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake(UploadPublicationFile::DISK);
});

function validationFixtureStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

/** @return array<string, mixed> */
function validationFixtureInformation(User $owner, int $fieldId): array
{
    return [
        'title' => 'Publikasi wizard', 'abstract' => 'Abstrak wizard', 'keywords' => ['Informatika'],
        'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$fieldId],
    ];
}

/** @return array{User, User, Publication, int} */
function validationFixture(PublicationType $type = PublicationType::Article, bool $complete = true, ?User $admin = null, ?string $doi = '10.1234/submit-test'): array
{
    $admin ??= User::factory()->withRole(UserRole::Admin)->create();
    $owner = validationFixtureStudent();
    $field = FieldOfStudy::firstOrCreate(['name' => 'Bidang submit test']);
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($complete) {
        $publication = $drafts->saveInformation($admin, $publication->id, validationFixtureInformation($owner, $field->id), true);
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
function validationFixtureAuthors(User $owner, bool $multiple = false): array
{
    $authors = [['user_id' => $owner->id, 'name' => $owner->name]];
    if ($multiple) {
        $authors[] = ['user_id' => null, 'name' => 'Penulis eksternal'];
    }

    return ['submitted_for' => $owner->id, 'authors' => $authors];
}

function validationFixturePdf(): string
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

function validationFixtureUpload(User $admin, Publication $publication, PublicationFileCategory $category): PublicationFile
{
    return app(UploadPublicationFile::class)->upload(
        $admin, $publication->id, $category, UploadedFile::fake()->createWithContent('uji.pdf', validationFixturePdf()),
    );
}

function validationFixtureRequiredFiles(User $admin, Publication $publication): void
{
    foreach (PublicationFileCategory::cases() as $category) {
        if ($category->isAlwaysRequiredFor($publication->type)
            || ($publication->type === PublicationType::Article && $category === PublicationFileCategory::PublicationProof)) {
            validationFixtureUpload($admin, $publication, $category);
        }
    }
}

/** @return array{User, User, Publication, int} */
function validationReadyFixture(PublicationType $type = PublicationType::Article, ?User $admin = null, ?string $doi = '10.1234/submit-test', bool $multiple = true, bool $confirm = true, bool $proof = true): array
{
    [$admin, $owner, $publication, $fieldId] = validationFixture($type, admin: $admin, doi: $doi);
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, validationFixtureAuthors($owner, $multiple), true);
    if ($type === PublicationType::Article && ! $proof) {
        validationFixtureUpload($admin, $publication, PublicationFileCategory::Manuscript);
    } else {
        validationFixtureRequiredFiles($admin, $publication);
    }
    $wizard->advanceFromFiles($admin, $publication->id, $type === PublicationType::Article && ! $proof);
    if ($multiple && $confirm) {
        $wizard->saveReview($admin, $publication->id, true);
    }

    return [$admin, $owner, $publication->refresh(), $fieldId];
}

function validationLatestLog(Publication $publication): PublicationStatusLog
{
    return $publication->statusLogs()->reorder('id', 'desc')->firstOrFail();
}

function validationSubmit(User $actor, Publication $publication, bool $proof = false, ?string $note = null): Publication
{
    return app(SubmitPublication::class)->handle($actor, $publication->id, $publication->status, validationLatestLog($publication)->id, $proof, $note);
}

function validationTransition(User $actor, Publication $publication, PublicationStatus $target, ?string $note = null): Publication
{
    return app(ValidatePublication::class)->handle($actor, $publication->id, $publication->status, validationLatestLog($publication)->id, $target, $note);
}

function validationStart(User $admin, Publication $publication, bool $proof = false): Publication
{
    return validationTransition($admin, validationSubmit($admin, $publication, $proof), PublicationStatus::UnderReview);
}

it('menyetujui ketiga jenis tanpa menerbitkan ke katalog dan mempertahankan klaim serta riwayat', function (PublicationType $type) {
    [$admin, , $draft] = validationReadyFixture($type);
    $review = validationStart($admin, $draft);
    $claimId = $review->identifierClaims()->sole()->id;
    $before = $review->statusLogs()->get()->map(fn (PublicationStatusLog $log) => $log->getRawOriginal())->all();
    $submittedAt = $review->submitted_at?->toDateTimeString();
    $this->travel(1)->minutes();
    $approved = validationTransition($admin, $review, PublicationStatus::Approved, '  Dokumen diperiksa.  ');
    $log = validationLatestLog($approved);
    expect($approved->status)->toBe(PublicationStatus::Approved)
        ->and($approved->approved_at?->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($approved->submitted_at?->toDateTimeString())->toBe($submittedAt)
        ->and($approved->published_at)->toBeNull()
        ->and($approved->published_by)->toBeNull()
        ->and($approved->identifierClaims()->sole()->id)->toBe($claimId)
        ->and($approved->statusLogs()->count())->toBe(4)
        ->and($approved->statusLogs()->limit(3)->get()->map(fn (PublicationStatusLog $log) => $log->getRawOriginal())->all())->toBe($before)
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->from_status)->toBe(PublicationStatus::UnderReview)
        ->and($log->to_status)->toBe(PublicationStatus::Approved)
        ->and($log->note)->toBe('Dokumen diperiksa.')
        ->and($log->created_at?->toDateTimeString())->toBe($approved->approved_at?->toDateTimeString())
        ->and($log->article_manuscript_shows_publication)->toBeNull();
})->with([PublicationType::Article, PublicationType::Book, PublicationType::Hki]);

it('mempertahankan klaim dan waktu submit pada mulai validasi serta permintaan revisi', function () {
    [$admin, , $draft] = validationReadyFixture();
    $submitted = validationSubmit($admin, $draft);
    $claim = $submitted->identifierClaims()->sole()->getRawOriginal();
    $time = $submitted->submitted_at?->toDateTimeString();
    $review = validationTransition($admin, $submitted, PublicationStatus::UnderReview);
    $log = validationLatestLog($review);
    expect($review->status)->toBe(PublicationStatus::UnderReview)
        ->and($log->from_status)->toBe(PublicationStatus::Submitted)
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->note)->toBeNull();
    $revision = validationTransition($admin, $review, PublicationStatus::RevisionRequired, '  Perbaiki bukti terbit.  ');
    expect($revision->status)->toBe(PublicationStatus::RevisionRequired)
        ->and($revision->submitted_at?->toDateTimeString())->toBe($time)
        ->and($revision->approved_at)->toBeNull()
        ->and($revision->identifierClaims()->sole()->getRawOriginal())->toBe($claim)
        ->and($revision->statusLogs()->count())->toBe(4)
        ->and(validationLatestLog($revision)->note)->toBe('Perbaiki bukti terbit.');
});

it('menolak publikasi secara final dan membebaskan identifier untuk pengajuan baru tanpa menghapus bukti', function () {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    $fileCount = $review->files()->count();
    $rejected = validationTransition($admin, $review, PublicationStatus::Rejected, 'Tidak memenuhi ketentuan.');
    expect($rejected->status)->toBe(PublicationStatus::Rejected)
        ->and($rejected->approved_at)->toBeNull()
        ->and($rejected->identifierClaims()->count())->toBe(0)
        ->and($rejected->articleDetail()->firstOrFail()->doi)->toBe('10.1234/submit-test')
        ->and($rejected->files()->count())->toBe($fileCount)
        ->and($rejected->statusLogs()->count())->toBe(4)
        ->and(validationLatestLog($rejected)->note)->toBe('Tidak memenuhi ketentuan.');
    [, , $next] = validationReadyFixture(admin: $admin);
    expect(validationSubmit($admin, $next)->identifierClaims()->count())->toBe(1);
    expect(fn () => validationSubmit($admin, $rejected))->toThrow(ValidationException::class);
});

it('menggunakan deklarasi artikel dari riwayat submit terakhir setelah revisi', function () {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    $revision = validationTransition($admin, $review, PublicationStatus::RevisionRequired, 'Periksa naskah utama.');
    $proof = $revision->files()->where('category', PublicationFileCategory::PublicationProof->value)->firstOrFail();
    app(DeletePublicationFile::class)->delete($admin, $revision->id, $proof->id);
    app(ManagePublicationWizard::class)->saveReview($admin, $revision->id, true);
    $submitted = validationSubmit($admin, $revision->refresh(), proof: true);
    expect(validationLatestLog($submitted)->article_manuscript_shows_publication)->toBeTrue();
    $review = validationTransition($admin, $submitted, PublicationStatus::UnderReview);
    $approved = validationTransition($admin, $review, PublicationStatus::Approved);
    expect($approved->status)->toBe(PublicationStatus::Approved)
        ->and($approved->statusLogs()->where('to_status', PublicationStatus::Submitted->value)->pluck('article_manuscript_shows_publication')->all())->toBe([false, true]);
});

it('menolak persetujuan ketika file fisik hilang tetapi tetap mengizinkan permintaan revisi', function () {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    Storage::disk(UploadPublicationFile::DISK)->delete($review->files()->firstOrFail()->path);
    expect(fn () => validationTransition($admin, $review, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($review->refresh()->status)->toBe(PublicationStatus::UnderReview)
        ->and($review->approved_at)->toBeNull()
        ->and($review->identifierClaims()->count())->toBe(1)
        ->and($review->statusLogs()->count())->toBe(3);
    expect(validationTransition($admin, $review, PublicationStatus::RevisionRequired, 'Unggah kembali dokumen.')->status)->toBe(PublicationStatus::RevisionRequired);
});

it('memeriksa ulang bidang keilmuan aktif sebelum menyetujui', function () {
    [$admin, , $draft, $fieldId] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    $field = FieldOfStudy::findOrFail($fieldId);
    $field->is_active = false;
    $field->save();
    expect(fn () => validationTransition($admin, $review, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($review->refresh()->approved_at)->toBeNull()
        ->and($review->statusLogs()->count())->toBe(3);
});

it('menolak persetujuan ketika konfirmasi penulis tidak lagi tersedia', function () {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    // Simulate out-of-band data loss, not an authorized edit of a locked submission.
    $review->author_consent_confirmed_at = null;
    $review->author_consent_confirmed_by = null;
    $review->save();
    expect(fn () => validationTransition($admin, $review, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($review->refresh()->status)->toBe(PublicationStatus::UnderReview);
});

it('menolak aksi validasi oleh pemilik dan pengguna lain', function (bool $ownerActor) {
    [$admin, $owner, $draft] = validationReadyFixture();
    $submitted = validationSubmit($admin, $draft);
    $actor = $ownerActor ? $owner : validationFixtureStudent();
    expect(fn () => validationTransition($actor, $submitted, PublicationStatus::UnderReview))->toThrow(AuthorizationException::class);
    expect($submitted->refresh()->status)->toBe(PublicationStatus::Submitted)
        ->and($submitted->statusLogs()->count())->toBe(2);
})->with([true, false]);

it('memuat ulang akun admin dan menolak admin yang tidak lagi terverifikasi', function () {
    [$admin, , $draft] = validationReadyFixture();
    $submitted = validationSubmit($admin, $draft);
    User::query()->whereKey($admin->id)->update(['email_verified_at' => null]);
    expect(fn () => validationTransition($admin, $submitted, PublicationStatus::UnderReview))->toThrow(AuthorizationException::class);
    expect($submitted->refresh()->status)->toBe(PublicationStatus::Submitted);
});

it('menolak catatan kosong untuk revisi dan penolakan', function (PublicationStatus $target) {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    expect(fn () => validationTransition($admin, $review, $target, '   '))->toThrow(ValidationException::class);
    expect($review->refresh()->status)->toBe(PublicationStatus::UnderReview)
        ->and($review->identifierClaims()->count())->toBe(1)
        ->and($review->statusLogs()->count())->toBe(3);
})->with([PublicationStatus::RevisionRequired, PublicationStatus::Rejected]);

it('menolak submit melalui action validasi dan lompatan langsung ke approved', function () {
    [$admin, , $draft] = validationReadyFixture();
    expect(fn () => validationTransition($admin, $draft, PublicationStatus::Submitted))->toThrow(ValidationException::class);
    $submitted = validationSubmit($admin, $draft);
    expect(fn () => validationTransition($admin, $submitted, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($submitted->refresh()->status)->toBe(PublicationStatus::Submitted);
});

it('menolak transisi ulang terhadap publikasi terminal', function (PublicationStatus $target) {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    $terminal = validationTransition($admin, $review, $target, 'Keputusan akhir.');
    expect(fn () => validationTransition($admin, $terminal, PublicationStatus::RevisionRequired, 'Revisi lagi.'))->toThrow(ValidationException::class);
    expect($terminal->refresh()->status)->toBe($target)
        ->and($terminal->statusLogs()->count())->toBe(4);
})->with([PublicationStatus::Approved, PublicationStatus::Rejected]);

it('menolak status asal atau id riwayat yang tidak sesuai', function () {
    [$admin, , $draft] = validationReadyFixture();
    $submitted = validationSubmit($admin, $draft);
    $oldId = validationLatestLog($submitted)->id;
    $review = validationTransition($admin, $submitted, PublicationStatus::UnderReview);
    $action = app(ValidatePublication::class);
    expect(fn () => $action->handle($admin, $review->id, PublicationStatus::Submitted, $oldId, PublicationStatus::UnderReview))->toThrow(ValidationException::class);
    expect(fn () => $action->handle($admin, $review->id, PublicationStatus::UnderReview, $oldId, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($review->refresh()->statusLogs()->count())->toBe(3);
});

it('menolak permintaan validasi dari siklus lama ketika status kembali sama', function () {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    $oldId = validationLatestLog($review)->id;
    $revision = validationTransition($admin, $review, PublicationStatus::RevisionRequired, 'Periksa ulang.');
    $review = validationStart($admin, $revision);
    expect(fn () => app(ValidatePublication::class)->handle($admin, $review->id, PublicationStatus::UnderReview, $oldId, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($review->refresh()->status)->toBe(PublicationStatus::UnderReview)
        ->and($review->statusLogs()->count())->toBe(6);
});

it('rollback keputusan dan klaim jika pencatatan riwayat gagal', function (PublicationStatus $target) {
    [$admin, , $draft] = validationReadyFixture();
    $review = validationStart($admin, $draft);
    $before = $review->getRawOriginal();
    $claim = $review->identifierClaims()->sole()->getRawOriginal();
    Event::listen('eloquent.creating: '.PublicationStatusLog::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan riwayat validasi');
    });
    expect(fn () => validationTransition($admin, $review, $target, 'Keputusan.'))->toThrow(RuntimeException::class, 'Simulasi kegagalan riwayat validasi');
    expect($review->refresh()->getRawOriginal())->toBe($before)
        ->and($review->identifierClaims()->sole()->getRawOriginal())->toBe($claim)
        ->and($review->statusLogs()->count())->toBe(3);
})->with([PublicationStatus::Approved, PublicationStatus::Rejected]);

it('membatalkan persetujuan jika identifier terkini konflik dengan pengajuan lain', function () {
    [$admin, , $first] = validationReadyFixture();
    validationSubmit($admin, $first);
    [, , $second] = validationReadyFixture(admin: $admin, doi: '10.1234/validation-second');
    $review = validationStart($admin, $second);
    $oldClaim = $review->identifierClaims()->sole()->getRawOriginal();
    // Simulate an out-of-band metadata inconsistency; normal edits are locked.
    $detail = $review->articleDetail()->firstOrFail();
    $detail->doi = '10.1234/submit-test';
    $detail->save();
    expect(fn () => validationTransition($admin, $review, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($review->refresh()->status)->toBe(PublicationStatus::UnderReview)
        ->and($review->approved_at)->toBeNull()
        ->and($review->identifierClaims()->sole()->getRawOriginal())->toBe($oldClaim)
        ->and($review->statusLogs()->count())->toBe(3)
        ->and($first->identifierClaims()->count())->toBe(1);
});

it('menolak persetujuan tanpa riwayat pengiriman meskipun status dalam validasi', function () {
    [$admin, , $draft] = validationReadyFixture();
    // Simulate inconsistent legacy data without a Submitted log.
    $draft->status = PublicationStatus::UnderReview;
    $draft->submitted_at = now();
    $draft->save();
    $log = new PublicationStatusLog;
    $log->actor_id = $admin->id;
    $log->from_status = PublicationStatus::Submitted;
    $log->to_status = PublicationStatus::UnderReview;
    $draft->statusLogs()->save($log);
    expect(fn () => validationTransition($admin, $draft, PublicationStatus::Approved))->toThrow(ValidationException::class);
    expect($draft->refresh()->approved_at)->toBeNull()
        ->and($draft->identifierClaims()->count())->toBe(0)
        ->and($draft->statusLogs()->count())->toBe(2);
});
