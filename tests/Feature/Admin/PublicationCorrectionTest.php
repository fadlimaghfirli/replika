<?php

use App\Actions\Publications\CorrectApprovedPublication;
use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Actions\Publications\SubmitPublication;
use App\Actions\Publications\UploadPublicationFile;
use App\Actions\Publications\ValidatePublication;
use App\Enums\PublicationActivityEvent;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\Indexing;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\PublicationActivityLog;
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

function correctionFixtureStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

/** @return array<string, mixed> */
function correctionFixtureInformation(User $owner, int $fieldId): array
{
    return [
        'title' => 'Publikasi wizard', 'abstract' => 'Abstrak wizard', 'keywords' => ['Informatika'],
        'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$fieldId],
    ];
}

/** @return array{User, User, Publication, int} */
function correctionFixture(PublicationType $type = PublicationType::Article, bool $complete = true, ?User $admin = null, ?string $doi = '10.1234/submit-test'): array
{
    $admin ??= User::factory()->withRole(UserRole::Admin)->create();
    $owner = correctionFixtureStudent();
    $field = FieldOfStudy::firstOrCreate(['name' => 'Bidang submit test']);
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($complete) {
        $publication = $drafts->saveInformation($admin, $publication->id, correctionFixtureInformation($owner, $field->id), true);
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
function correctionFixtureAuthors(User $owner, bool $multiple = false): array
{
    $authors = [['user_id' => $owner->id, 'name' => $owner->name]];
    if ($multiple) {
        $authors[] = ['user_id' => null, 'name' => 'Penulis eksternal'];
    }

    return ['submitted_for' => $owner->id, 'authors' => $authors];
}

function correctionFixturePdf(): string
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

function correctionFixtureUpload(User $admin, Publication $publication, PublicationFileCategory $category): PublicationFile
{
    return app(UploadPublicationFile::class)->upload(
        $admin, $publication->id, $category, UploadedFile::fake()->createWithContent('uji.pdf', correctionFixturePdf()),
    );
}

function correctionFixtureRequiredFiles(User $admin, Publication $publication): void
{
    foreach (PublicationFileCategory::cases() as $category) {
        if ($category->isAlwaysRequiredFor($publication->type)
            || ($publication->type === PublicationType::Article && $category === PublicationFileCategory::PublicationProof)) {
            correctionFixtureUpload($admin, $publication, $category);
        }
    }
}

/** @return array{User, User, Publication, int} */
function correctionReadyFixture(PublicationType $type = PublicationType::Article, ?User $admin = null, ?string $doi = '10.1234/submit-test', bool $multiple = true, bool $confirm = true, bool $proof = true): array
{
    [$admin, $owner, $publication, $fieldId] = correctionFixture($type, admin: $admin, doi: $doi);
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, correctionFixtureAuthors($owner, $multiple), true);
    if ($type === PublicationType::Article && ! $proof) {
        correctionFixtureUpload($admin, $publication, PublicationFileCategory::Manuscript);
    } else {
        correctionFixtureRequiredFiles($admin, $publication);
    }
    $wizard->advanceFromFiles($admin, $publication->id, $type === PublicationType::Article && ! $proof);
    if ($multiple && $confirm) {
        $wizard->saveReview($admin, $publication->id, true);
    }

    return [$admin, $owner, $publication->refresh(), $fieldId];
}

function correctionLatestLog(Publication $publication): PublicationStatusLog
{
    return $publication->statusLogs()->reorder('id', 'desc')->firstOrFail();
}

function correctionSubmit(User $actor, Publication $publication, bool $proof = false, ?string $note = null): Publication
{
    return app(SubmitPublication::class)->handle($actor, $publication->id, $publication->status, correctionLatestLog($publication)->id, $proof, $note);
}

function correctionTransition(User $actor, Publication $publication, PublicationStatus $target, ?string $note = null): Publication
{
    return app(ValidatePublication::class)->handle($actor, $publication->id, $publication->status, correctionLatestLog($publication)->id, $target, $note);
}

function correctionStart(User $admin, Publication $publication, bool $proof = false): Publication
{
    return correctionTransition($admin, correctionSubmit($admin, $publication, $proof), PublicationStatus::UnderReview);
}

/** @return array{User, User, Publication, int} */
function correctionApprovedFixture(PublicationType $type = PublicationType::Article, ?User $admin = null, ?string $doi = '10.1234/submit-test', bool $multiple = true, bool $proof = true): array
{
    [$admin, $owner, $draft, $fieldId] = correctionReadyFixture($type, $admin, $doi, $multiple, proof: $proof);
    $approved = correctionTransition($admin, correctionStart($admin, $draft, ! $proof), PublicationStatus::Approved);

    return [$admin, $owner, $approved, $fieldId];
}

/** @return array<string, mixed> */
function correctionMetadata(Publication $publication): array
{
    $detail = match ($publication->type) {
        PublicationType::Article => $publication->articleDetail()->firstOrFail(),
        PublicationType::Book => $publication->bookDetail()->firstOrFail(),
        PublicationType::Hki => $publication->hkiDetail()->firstOrFail(),
    };
    $result = [];
    foreach ($detail->getFillable() as $key) {
        $value = $detail->getAttribute($key);
        $result[$key] = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
    }
    if ($publication->type === PublicationType::Article) {
        $result['indexing_ids'] = [];
    }

    return $result;
}

/** @param  array<string, mixed>  $input */
function correctFixture(User $actor, Publication $publication, array $input, bool $confirmed = true, string $note = '  Koreksi berdasarkan dokumen resmi.  '): Publication
{
    return app(CorrectApprovedPublication::class)->handle(
        $actor, $publication->id, correctionLatestLog($publication)->id,
        $publication->activityLogs()->reorder('id', 'desc')->first()?->id,
        $input, $note, $confirmed,
    );
}

it('mengoreksi metadata tiga jenis dengan klaim baru dan mempertahankan seluruh riwayat status', function (PublicationType $type) {
    [$admin, , $approved] = correctionApprovedFixture($type);
    $history = $approved->statusLogs()->get()->map(fn (PublicationStatusLog $log) => $log->getRawOriginal())->all();
    $approvedAt = $approved->approved_at?->toISOString();
    $submittedAt = $approved->submitted_at?->toISOString();
    $oldClaim = $approved->identifierClaims()->sole()->id;
    $oldMetadata = correctionMetadata($approved);
    $metadata = $oldMetadata;
    [$key, $value] = match ($type) {
        PublicationType::Article => ['doi', 'https://doi.org/10.1234/CORRECTED'],
        PublicationType::Book => ['isbn', '9780131103627'],
        PublicationType::Hki => ['registration_number', '000124'],
    };
    $metadata[$key] = $value;
    $this->travel(1)->minutes();
    $result = correctFixture($admin, $approved, ['metadata' => $metadata]);
    $log = $result->activityLogs()->sole();
    $changes = $log->getAttribute('changes');
    expect($result->status)->toBe(PublicationStatus::Approved)
        ->and($result->approved_at?->toISOString())->toBe($approvedAt)
        ->and($result->submitted_at?->toISOString())->toBe($submittedAt)
        ->and($result->statusLogs()->get()->map(fn (PublicationStatusLog $entry) => $entry->getRawOriginal())->all())->toBe($history)
        ->and($result->identifierClaims()->sole()->id)->not->toBe($oldClaim)
        ->and($result->author_consent_confirmed_at?->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($result->author_consent_confirmed_by)->toBe($admin->id)
        ->and($log->event)->toBe(PublicationActivityEvent::Correction)
        ->and($log->actor_id)->toBe($admin->id)
        ->and($log->note)->toBe('Koreksi berdasarkan dokumen resmi.')
        ->and($changes['before']['metadata'][$key])->toBe($oldMetadata[$key])
        ->and($changes['after']['metadata'][$key])->toBe($type === PublicationType::Article ? '10.1234/corrected' : $value)
        ->and($result->published_at)->toBeNull();
})->with([PublicationType::Article, PublicationType::Book, PublicationType::Hki]);

it('mengoreksi informasi dan urutan penulis secara atomik tanpa mengubah berkas', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $files = $approved->files()->get()->map(fn (PublicationFile $file) => $file->getRawOriginal())->all();
    $claim = $approved->identifierClaims()->sole()->getRawOriginal();
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Judul diperbaiki';
    $authors = ['submitted_for' => $owner->id, 'authors' => [
        ['user_id' => null, 'name' => 'Penulis eksternal diperbaiki', 'is_corresponding' => true],
        ['user_id' => $owner->id, 'name' => 'Nama mahasiswa sesuai artikel'],
    ]];
    $result = correctFixture($admin, $approved, ['information' => $info, 'authorship' => $authors]);
    $changes = $result->activityLogs()->sole()->getAttribute('changes');
    expect($result->title)->toBe('Judul diperbaiki')
        ->and($result->authors()->pluck('name')->all())->toBe(['Penulis eksternal diperbaiki', 'Nama mahasiswa sesuai artikel'])
        ->and($result->authors()->firstOrFail()->is_corresponding)->toBeTrue()
        ->and($result->identifierClaims()->sole()->getRawOriginal())->toBe($claim)
        ->and($result->files()->get()->map(fn (PublicationFile $file) => $file->getRawOriginal())->all())->toBe($files)
        ->and($changes['before']['title'])->toBe('Publikasi wizard')
        ->and($changes['after']['title'])->toBe('Judul diperbaiki')
        ->and($changes['after']['authors'][0]['name'])->toBe('Penulis eksternal diperbaiki');
});

it('menyembunyikan katalog saat koreksi dan menambahkan audit unpublish terpisah', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $approved->published_at = now();
    $approved->published_by = $admin->id;
    $approved->save();
    $publishedAt = $approved->refresh()->published_at?->toISOString();
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Koreksi kecil';
    $result = correctFixture($admin, $approved, ['information' => $info]);
    $logs = $result->activityLogs()->get();
    $changes = $logs[1]->getAttribute('changes');
    expect($result->status)->toBe(PublicationStatus::Approved)
        ->and($result->published_at)->toBeNull()
        ->and($result->published_by)->toBeNull()
        ->and($logs->pluck('event')->all())->toBe([PublicationActivityEvent::Correction, PublicationActivityEvent::CatalogUnpublished])
        ->and($changes['before']['published_at'])->toBe($publishedAt)
        ->and($changes['after'])->toBe(['published_at' => null, 'published_by' => null])
        ->and($result->statusLogs()->count())->toBe(4);
});

it('menolak koreksi beberapa penulis tanpa konfirmasi ulang dan mempertahankan data lama', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $before = $approved->getRawOriginal();
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Koreksi belum disetujui penulis';
    expect(fn () => correctFixture($admin, $approved, ['information' => $info], false))->toThrow(ValidationException::class);
    expect($approved->refresh()->getRawOriginal())->toBe($before)
        ->and($approved->activityLogs()->count())->toBe(0);
});

it('mengoreksi penulis tunggal tanpa konfirmasi dan memakai deklarasi artikel dari submit', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture(multiple: false, proof: false);
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Koreksi penulis tunggal';
    $result = correctFixture($admin, $approved, ['information' => $info], false);
    expect($result->title)->toBe('Koreksi penulis tunggal')
        ->and($result->author_consent_confirmed_at)->toBeNull()
        ->and($result->author_consent_confirmed_by)->toBeNull()
        ->and($result->activityLogs()->count())->toBe(1);
});

it('menolak koreksi tanpa perubahan nyata termasuk DOI yang hanya berbeda format', function () {
    [$admin, , $approved] = correctionApprovedFixture();
    $metadata = correctionMetadata($approved);
    $metadata['doi'] = 'https://doi.org/10.1234/SUBMIT-TEST';
    $before = $approved->getRawOriginal();
    expect(fn () => correctFixture($admin, $approved, ['metadata' => $metadata]))->toThrow(ValidationException::class);
    expect($approved->refresh()->getRawOriginal())->toBe($before)
        ->and($approved->activityLogs()->count())->toBe(0);
});

it('menolak alasan koreksi kosong atau terlalu panjang', function (string $note) {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Judul baru';
    expect(fn () => correctFixture($admin, $approved, ['information' => $info], note: $note))->toThrow(ValidationException::class);
    expect($approved->refresh()->title)->toBe('Publikasi wizard')
        ->and($approved->activityLogs()->count())->toBe(0);
})->with(['', '   ', "\u{00A0}", str_repeat('a', 5001)]);

it('menolak koreksi oleh pemilik dan pengguna lain', function (bool $ownerActor) {
    [, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $actor = $ownerActor ? $owner : correctionFixtureStudent();
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Perubahan tanpa izin';
    expect(fn () => correctFixture($actor, $approved, ['information' => $info]))->toThrow(AuthorizationException::class);
    expect($approved->refresh()->title)->toBe('Publikasi wizard')
        ->and($approved->activityLogs()->count())->toBe(0);
})->with([true, false]);

it('menolak admin yang tidak lagi terverifikasi dan koreksi status draft', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Judul baru';
    [, , $draft] = correctionFixture(admin: $admin, complete: false);
    expect(fn () => correctFixture($admin, $draft, ['information' => $info]))->toThrow(AuthorizationException::class);
    User::query()->whereKey($admin->id)->update(['email_verified_at' => null]);
    expect(fn () => correctFixture($admin, $approved, ['information' => $info]))->toThrow(AuthorizationException::class);
    expect($approved->refresh()->title)->toBe('Publikasi wizard');
});

it('menjaga action edit wizard tetap terkunci untuk approved', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    expect(fn () => app(ManagePublicationDraft::class)->saveInformation($admin, $approved->id, correctionFixtureInformation($owner, $fieldId)))->toThrow(ValidationException::class);
    expect(fn () => app(ManagePublicationMetadata::class)->save($admin, $approved->id, correctionMetadata($approved)))->toThrow(ValidationException::class);
    expect(fn () => app(ManagePublicationWizard::class)->saveAuthors($admin, $approved->id, correctionFixtureAuthors($owner)))->toThrow(ValidationException::class);
    expect($approved->activityLogs()->count())->toBe(0);
});

it('rollback semua bagian jika identifier baru sudah diklaim', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    correctionApprovedFixture(admin: $admin, doi: '10.1234/claimed');
    $approved->published_at = now();
    $approved->published_by = $admin->id;
    $approved->save();
    $before = $approved->getRawOriginal();
    $claim = $approved->identifierClaims()->sole()->getRawOriginal();
    $metadata = correctionMetadata($approved);
    $metadata['doi'] = '10.1234/claimed';
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Judul gagal disimpan';
    expect(fn () => correctFixture($admin, $approved, ['metadata' => $metadata, 'information' => $info]))->toThrow(ValidationException::class);
    expect($approved->refresh()->getRawOriginal())->toBe($before)
        ->and($approved->identifierClaims()->sole()->getRawOriginal())->toBe($claim)
        ->and($approved->articleDetail()->firstOrFail()->doi)->toBe('10.1234/submit-test')
        ->and($approved->activityLogs()->count())->toBe(0);
});

it('rollback koreksi saat dokumen fisik hilang atau bidang tidak lagi aktif', function (string $problem) {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    if ($problem === 'file') {
        Storage::disk(UploadPublicationFile::DISK)->delete($approved->files()->firstOrFail()->path);
    } else {
        FieldOfStudy::query()->whereKey($fieldId)->update(['is_active' => false]);
    }
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Judul baru';
    expect(fn () => correctFixture($admin, $approved, ['information' => $info]))->toThrow(ValidationException::class);
    expect($approved->refresh()->title)->toBe('Publikasi wizard')
        ->and($approved->activityLogs()->count())->toBe(0);
})->with(['file', 'field']);

it('menolak penghapusan pemilik dari daftar penulis', function () {
    [$admin, $owner, $approved] = correctionApprovedFixture();
    $authorship = ['submitted_for' => $owner->id, 'authors' => [['user_id' => null, 'name' => 'Eksternal']]];
    expect(fn () => correctFixture($admin, $approved, ['authorship' => $authorship]))->toThrow(ValidationException::class);
    expect($approved->authors()->count())->toBe(2)
        ->and($approved->activityLogs()->count())->toBe(0);
});

it('menolak pemilik berbeda antara informasi dan kepenulisan dalam satu koreksi', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $other = correctionFixtureStudent();
    $info = correctionFixtureInformation($owner, $fieldId);
    $authors = correctionFixtureAuthors($other);
    expect(fn () => correctFixture($admin, $approved, ['information' => $info, 'authorship' => $authors]))->toThrow(ValidationException::class);
    expect($approved->refresh()->submitted_for)->toBe($owner->id)
        ->and($approved->authors()->count())->toBe(2);
});

it('menolak payload atribut di luar allowlist', function (array $input) {
    [$admin, , $approved] = correctionApprovedFixture();
    expect(fn () => correctFixture($admin, $approved, $input))->toThrow(ValidationException::class);
    expect($approved->activityLogs()->count())->toBe(0);
})->with([
    'status' => [['status' => 'draft']],
    'path' => [['metadata' => ['path' => 'private/path']]],
    'berkas' => [['files' => []]],
    'kosong' => [[]],
]);

it('menolak status log dan activity log kedaluwarsa meskipun status masih approved', function () {
    [$admin, $owner, $approved, $fieldId] = correctionApprovedFixture();
    $action = app(CorrectApprovedPublication::class);
    $info = correctionFixtureInformation($owner, $fieldId);
    $info['title'] = 'Koreksi pertama';
    $statusLogId = correctionLatestLog($approved)->id;
    expect(fn () => $action->handle($admin, $approved->id, $statusLogId - 1, null, ['information' => $info], 'Alasan', true))->toThrow(ValidationException::class);
    $action->handle($admin, $approved->id, $statusLogId, null, ['information' => $info], 'Alasan', true);
    $info['title'] = 'Koreksi tab lama';
    expect(fn () => $action->handle($admin, $approved->id, $statusLogId, null, ['information' => $info], 'Alasan', true))->toThrow(ValidationException::class);
    expect($approved->refresh()->title)->toBe('Koreksi pertama')
        ->and($approved->activityLogs()->count())->toBe(1);
    expect(correctFixture($admin, $approved, ['information' => $info])->title)->toBe('Koreksi tab lama')
        ->and($approved->activityLogs()->count())->toBe(2);
});

it('rollback perubahan klaim dan katalog jika audit kedua gagal', function () {
    [$admin, , $approved] = correctionApprovedFixture();
    $approved->published_at = now();
    $approved->published_by = $admin->id;
    $approved->save();
    $before = $approved->getRawOriginal();
    $claim = $approved->identifierClaims()->sole()->getRawOriginal();
    $metadata = correctionMetadata($approved);
    $metadata['doi'] = '10.1234/new-claim';
    Event::listen('eloquent.creating: '.PublicationActivityLog::class, function (PublicationActivityLog $log): void {
        if ($log->event === PublicationActivityEvent::CatalogUnpublished) {
            throw new RuntimeException('Simulasi audit unpublish gagal');
        }
    });
    expect(fn () => correctFixture($admin, $approved, ['metadata' => $metadata]))->toThrow(RuntimeException::class, 'Simulasi audit unpublish gagal');
    expect($approved->refresh()->getRawOriginal())->toBe($before)
        ->and($approved->identifierClaims()->sole()->getRawOriginal())->toBe($claim)
        ->and($approved->articleDetail()->firstOrFail()->doi)->toBe('10.1234/submit-test')
        ->and($approved->activityLogs()->count())->toBe(0);
});

it('mencatat perubahan URL dengan hash tanpa menyimpan kredensial atau token pada audit', function () {
    [$admin, , $approved] = correctionApprovedFixture();
    $metadata = correctionMetadata($approved);
    $url = 'https://example.test/article?token=private-test-token';
    $metadata['publication_url'] = $url;
    $result = correctFixture($admin, $approved, ['metadata' => $metadata]);
    $log = $result->activityLogs()->sole();
    $changes = $log->getAttribute('changes');
    expect($result->articleDetail()->firstOrFail()->publication_url)->toBe($url)
        ->and($changes['before']['metadata']['publication_url_sha256'])->toBeNull()
        ->and($changes['after']['metadata']['publication_url_sha256'])->toBe(hash('sha256', $url))
        ->and(json_encode($changes))->not->toContain('private-test-token')
        ->and(array_key_exists('changes', $log->toArray()))->toBeFalse();
});

it('mencatat SINTA dan indeksasi baru dalam audit tanpa mengubah arsip indeksasi lama', function () {
    [$admin, , $approved] = correctionApprovedFixture();
    $detail = $approved->articleDetail()->firstOrFail();
    $detail->indexing = 'Arsip indeksasi';
    $detail->save();
    $indexing = Indexing::firstOrCreate(['name' => 'Indeksasi koreksi']);
    $metadata = correctionMetadata($approved);
    $metadata['sinta_rank'] = 2;
    $metadata['indexing_ids'] = [$indexing->id];
    $result = correctFixture($admin, $approved, ['metadata' => $metadata]);
    $changes = $result->activityLogs()->sole()->getAttribute('changes');
    $detail = $result->articleDetail()->firstOrFail();
    expect($detail->sinta_rank)->toBe(2)
        ->and($detail->indexing)->toBe('Arsip indeksasi')
        ->and($detail->indexings()->pluck('indexings.id')->all())->toBe([$indexing->id])
        ->and($changes['before']['metadata']['indexing_ids'])->toBe([])
        ->and($changes['after']['metadata']['indexing_ids'])->toBe([$indexing->id])
        ->and($changes['after']['metadata']['sinta_rank'])->toBe(2);
});
