<?php

use App\Actions\Publications\AssertPublicationFilesComplete;
use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Actions\Publications\UploadPublicationFile;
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
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Storage::fake(UploadPublicationFile::DISK);
});

function wizardStudent(): User
{
    $user = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $user->studentProfile()->create([
        'nim' => str_pad((string) $user->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);

    return $user;
}

/** @return array<string, mixed> */
function wizardInformation(User $owner, int $fieldId): array
{
    return [
        'title' => 'Publikasi wizard', 'abstract' => 'Abstrak wizard', 'keywords' => ['Informatika'],
        'publication_year' => 2020, 'submitted_for' => $owner->id, 'field_of_study_ids' => [$fieldId],
    ];
}

/** @return array{User, User, Publication, int} */
function wizardFixture(PublicationType $type = PublicationType::Article, bool $complete = true): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = wizardStudent();
    $field = FieldOfStudy::create(['name' => 'Bidang wizard']);
    $drafts = app(ManagePublicationDraft::class);
    $publication = $drafts->create($admin, $type);
    if ($complete) {
        $publication = $drafts->saveInformation($admin, $publication->id, wizardInformation($owner, $field->id), true);
        $metadata = match ($type) {
            PublicationType::Article => [
                'article_type_id' => ArticleType::create(['name' => 'Jurnal wizard'])->id,
                'journal_name' => 'Jurnal Uji', 'publisher' => null, 'issn' => null, 'eissn' => null,
                'volume' => null, 'issue' => null, 'pages' => null, 'doi' => null,
                'publication_date' => '2020-06-10', 'sinta_rank' => null, 'indexing_ids' => [], 'publication_url' => null,
            ],
            PublicationType::Book => [
                'book_type_id' => BookType::create(['name' => 'Buku wizard'])->id,
                'isbn' => null, 'eisbn' => null, 'publisher' => 'Penerbit Uji', 'publisher_city' => null,
                'edition' => null, 'page_count' => null, 'language' => 'Indonesia',
                'publication_date' => '2020-06-10', 'publication_url' => null,
            ],
            PublicationType::Hki => [
                'intellectual_property_type_id' => IntellectualPropertyType::create(['name' => 'HKI wizard'])->id,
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
function wizardAuthors(User $owner, bool $multiple = false): array
{
    $authors = [['user_id' => $owner->id, 'name' => $owner->name]];
    if ($multiple) {
        $authors[] = ['user_id' => null, 'name' => 'Penulis eksternal'];
    }

    return ['submitted_for' => $owner->id, 'authors' => $authors];
}

function wizardPdf(): string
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

function wizardUpload(User $admin, Publication $publication, PublicationFileCategory $category): PublicationFile
{
    return app(UploadPublicationFile::class)->upload(
        $admin, $publication->id, $category, UploadedFile::fake()->createWithContent('uji.pdf', wizardPdf()),
    );
}

function wizardRequiredFiles(User $admin, Publication $publication): void
{
    foreach (PublicationFileCategory::cases() as $category) {
        if ($category->isAlwaysRequiredFor($publication->type)
            || ($publication->type === PublicationType::Article && $category === PublicationFileCategory::PublicationProof)) {
            wizardUpload($admin, $publication, $category);
        }
    }
}

it('mengintegrasikan kelima langkah tanpa mengirim pengajuan untuk setiap jenis', function (PublicationType $type) {
    [$admin, $owner, $publication] = wizardFixture($type);
    $wizard = app(ManagePublicationWizard::class);
    $result = $wizard->saveAuthors($admin, $publication->id, wizardAuthors($owner, true), true);
    expect($result->current_step)->toBe(4);
    wizardRequiredFiles($admin, $result);
    $result = $wizard->advanceFromFiles($admin, $result->id);
    expect($result->current_step)->toBe(5);
    $before = $wizard->review($admin, $result->id);
    expect($before['ready'])->toBeFalse()->and($before['steps'][5])->toHaveKey('author_consent');
    $result = $wizard->saveReview($admin, $result->id, true);
    $after = $wizard->review($admin, $result->id);
    expect($after['ready'])->toBeTrue()->and($after['consent_required'])->toBeTrue()
        ->and($after['consent_confirmed'])->toBeTrue()->and($after['steps'])->toBe([1 => [], 2 => [], 3 => [], 4 => [], 5 => []]);
    DB::transaction(fn () => $wizard->assertReady(Publication::query()->lockForUpdate()->findOrFail($result->id)));
    expect($result->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($result->submitted_at)->toBeNull()->and($result->statusLogs()->count())->toBe(1);
})->with(PublicationType::cases());

it('menyimpan kepenulisan belum lengkap tanpa mengubah progres', function () {
    [$admin, $owner, $publication] = wizardFixture();
    $result = app(ManagePublicationWizard::class)->saveAuthors($admin, $publication->id, ['submitted_for' => $owner->id, 'authors' => []]);
    expect($result->current_step)->toBe(3)->and($result->authors()->count())->toBe(0);
});

it('membatalkan penyimpanan kepenulisan apabila lanjut gagal', function () {
    [$admin, $owner, $publication] = wizardFixture();
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, wizardAuthors($owner));
    expect(fn () => $wizard->saveAuthors($admin, $publication->id, ['submitted_for' => $owner->id, 'authors' => []], true))->toThrow(ValidationException::class);
    expect($publication->refresh()->current_step)->toBe(3)->and($publication->authors()->count())->toBe(1);
});

it('menolak melanjutkan kepenulisan apabila informasi sebelumnya belum lengkap', function () {
    [$admin, $owner, $publication] = wizardFixture(complete: false);
    expect(fn () => app(ManagePublicationWizard::class)->saveAuthors($admin, $publication->id, wizardAuthors($owner), true))->toThrow(ValidationException::class);
    expect($publication->refresh()->current_step)->toBe(1)->and($publication->authors()->count())->toBe(0);
});

it('memerlukan bukti penerbitan artikel atau deklarasi eksplisit bahwa naskah memuat bukti', function () {
    [$admin, $owner, $publication] = wizardFixture();
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, wizardAuthors($owner), true);
    wizardUpload($admin, $publication, PublicationFileCategory::Manuscript);
    expect($wizard->review($admin, $publication->id)['steps'][4])->toHaveKey('files.publication_proof');
    expect(fn () => $wizard->advanceFromFiles($admin, $publication->id))->toThrow(ValidationException::class);
    expect($wizard->advanceFromFiles($admin, $publication->id, true)->current_step)->toBe(5);
    expect($wizard->review($admin, $publication->id, true)['ready'])->toBeTrue()
        ->and($wizard->review($admin, $publication->id)['ready'])->toBeFalse();
});

it('tetap mewajibkan naskah artikel meskipun deklarasi diberikan', function () {
    [$admin, , $publication] = wizardFixture();
    $review = app(ManagePublicationWizard::class)->review($admin, $publication->id, true);
    expect($review['steps'][4])->toHaveKey('files.manuscript');
});

it('mewajibkan kedua dokumen buku', function (PublicationFileCategory $category, string $missing) {
    [$admin, , $publication] = wizardFixture(PublicationType::Book);
    wizardUpload($admin, $publication, $category);
    expect(app(ManagePublicationWizard::class)->review($admin, $publication->id)['steps'][4])->toHaveKey($missing);
})->with([
    [PublicationFileCategory::BookCover, 'files.publication_proof'],
    [PublicationFileCategory::PublicationProof, 'files.book_cover'],
]);

it('mewajibkan sertifikat HKI walaupun dokumen karya tersedia', function () {
    [$admin, , $publication] = wizardFixture(PublicationType::Hki);
    wizardUpload($admin, $publication, PublicationFileCategory::HkiWork);
    expect(app(ManagePublicationWizard::class)->review($admin, $publication->id)['steps'][4])->toHaveKey('files.certificate');
});

it('menolak dokumen yang hilang secara fisik walaupun metadata tersedia', function () {
    [$admin, $owner, $publication] = wizardFixture();
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, wizardAuthors($owner), true);
    $file = wizardUpload($admin, $publication, PublicationFileCategory::Manuscript);
    Storage::disk(UploadPublicationFile::DISK)->delete($file->path);
    $review = $wizard->review($admin, $publication->id, true);
    expect($review['steps'][4])->toHaveKeys(['files.'.$file->id, 'files.manuscript']);
    expect(fn () => $wizard->advanceFromFiles($admin, $publication->id, true))->toThrow(ValidationException::class);
});

it('menolak ukuran fisik yang tidak sesuai metadata', function () {
    [$admin, , $publication] = wizardFixture();
    $file = wizardUpload($admin, $publication, PublicationFileCategory::Manuscript);
    Storage::disk(UploadPublicationFile::DISK)->put($file->path, 'changed');
    expect(app(ManagePublicationWizard::class)->review($admin, $publication->id, true)['steps'][4])->toHaveKey('files.'.$file->id);
});

it('menolak lokasi dokumen yang tidak dikelola', function () {
    [$admin, , $publication] = wizardFixture();
    $file = wizardUpload($admin, $publication, PublicationFileCategory::Manuscript);
    $file->forceFill(['path' => 'testing/unmanaged.pdf'])->save();
    expect(app(ManagePublicationWizard::class)->review($admin, $publication->id, true)['steps'][4])->toHaveKey('files.'.$file->id);
});

it('menolak kategori dokumen yang tidak sesuai jenis publikasi', function () {
    [$admin, , $publication] = wizardFixture();
    $file = wizardUpload($admin, $publication, PublicationFileCategory::Manuscript);
    $file->forceFill(['category' => PublicationFileCategory::BookCover])->save();
    expect(app(ManagePublicationWizard::class)->review($admin, $publication->id, true)['steps'][4])->toHaveKey('files.'.$file->id);
});

it('memeriksa ulang persetujuan setelah dokumen berubah dan tidak mempercayai progres lama', function () {
    [$admin, $owner, $publication] = wizardFixture();
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, wizardAuthors($owner, true), true);
    wizardRequiredFiles($admin, $publication);
    $wizard->advanceFromFiles($admin, $publication->id);
    $wizard->saveReview($admin, $publication->id, true);
    wizardUpload($admin, $publication, PublicationFileCategory::SupportingDocument);
    $review = $wizard->review($admin, $publication->id);
    expect($review['current_step'])->toBe(5)->and($review['ready'])->toBeFalse()
        ->and($review['steps'][5])->toHaveKey('author_consent');
    expect(fn () => DB::transaction(fn () => $wizard->assertReady(Publication::query()->lockForUpdate()->findOrFail($publication->id))))->toThrow(ValidationException::class);
});

it('mengizinkan pemilik melanjutkan pengajuan yang menjadi tanggung jawabnya', function () {
    [$admin, $owner, $publication] = wizardFixture(PublicationType::Hki);
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($owner, $publication->id, wizardAuthors($owner), true);
    wizardRequiredFiles($admin, $publication);
    expect($wizard->advanceFromFiles($owner, $publication->id)->current_step)->toBe(5)
        ->and($wizard->review($owner, $publication->id)['ready'])->toBeTrue();
});

it('menolak aktor lain atau co-author mengelola wizard', function (bool $coauthor) {
    [$admin, $owner, $publication] = wizardFixture();
    $other = wizardStudent();
    $wizard = app(ManagePublicationWizard::class);
    if ($coauthor) {
        $input = wizardAuthors($owner);
        $input['authors'][] = ['user_id' => $other->id, 'name' => $other->name];
        $wizard->saveAuthors($admin, $publication->id, $input, true);
    }
    expect(fn () => $wizard->review($other, $publication->id))->toThrow(HttpException::class);
    expect(fn () => $wizard->saveAuthors($other, $publication->id, wizardAuthors($other)))->toThrow(HttpException::class);
    expect(fn () => $wizard->advanceFromFiles($other, $publication->id))->toThrow(HttpException::class);
    expect(fn () => $wizard->saveReview($other, $publication->id, false))->toThrow(HttpException::class);
})->with([false, true]);

it('menolak operasi wizard pada status yang tidak dapat diedit', function (PublicationStatus $status) {
    [$admin, $owner, $publication] = wizardFixture();
    $publication->forceFill(['status' => $status, 'submitted_at' => now()])->save();
    $wizard = app(ManagePublicationWizard::class);
    expect(fn () => $wizard->review($admin, $publication->id))->toThrow(ValidationException::class);
    expect(fn () => $wizard->advanceFromFiles($admin, $publication->id))->toThrow(ValidationException::class);
    expect(fn () => $wizard->saveAuthors($admin, $publication->id, wizardAuthors($owner)))->toThrow(ValidationException::class);
    expect(fn () => $wizard->saveReview($admin, $publication->id, false))->toThrow(ValidationException::class);
})->with([PublicationStatus::Submitted, PublicationStatus::UnderReview, PublicationStatus::Approved, PublicationStatus::Rejected]);

it('menghasilkan ringkasan kesalahan beberapa langkah tanpa menulis progres atau status', function () {
    [$admin, , $publication] = wizardFixture(complete: false);
    $wizard = app(ManagePublicationWizard::class);
    $result = $wizard->review($admin, $publication->id);
    expect($result['ready'])->toBeFalse()->and($result['steps'][1])->toHaveKey('title')
        ->and($result['steps'][2])->toHaveKey('metadata')->and($result['steps'][3])->toHaveKey('authors')
        ->and($result['steps'][4])->toHaveKey('files.manuscript');
    expect($publication->refresh()->current_step)->toBe(1)->and($publication->statusLogs()->count())->toBe(1);
});

it('memvalidasi ulang perubahan informasi umum setelah langkah review tercapai', function () {
    [$admin, $owner, $publication, $fieldId] = wizardFixture();
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($admin, $publication->id, wizardAuthors($owner), true);
    wizardRequiredFiles($admin, $publication);
    $wizard->advanceFromFiles($admin, $publication->id);
    $input = wizardInformation($owner, $fieldId);
    $input['title'] = null;
    app(ManagePublicationDraft::class)->saveInformation($admin, $publication->id, $input);
    $review = $wizard->review($admin, $publication->id);
    expect($review['current_step'])->toBe(5)->and($review['ready'])->toBeFalse()->and($review['steps'][1])->toHaveKey('title');
});

it('mengizinkan review pengajuan yang perlu revisi tanpa mengubah status', function () {
    [$admin, $owner, $publication] = wizardFixture(PublicationType::Hki);
    $publication->forceFill(['status' => PublicationStatus::RevisionRequired, 'submitted_at' => now()])->save();
    $wizard = app(ManagePublicationWizard::class);
    $wizard->saveAuthors($owner, $publication->id, wizardAuthors($owner), true);
    wizardRequiredFiles($admin, $publication);
    $result = $wizard->advanceFromFiles($owner, $publication->id);
    expect($result->status)->toBe(PublicationStatus::RevisionRequired)->and($wizard->review($owner, $publication->id)['ready'])->toBeTrue();
});

it('menolak kapasitas jumlah berkas yang tidak lagi memenuhi batas', function () {
    [$admin, , $publication] = wizardFixture();
    $file = wizardUpload($admin, $publication, PublicationFileCategory::Manuscript);
    for ($i = 0; $i < UploadPublicationFile::MAX_FILES; $i++) {
        $path = $publication->id.'/manuscript/'.Str::uuid().'.pdf';
        Storage::disk(UploadPublicationFile::DISK)->put($path, wizardPdf());
        $record = $file->replicate();
        $record->path = $path;
        $record->save();
    }
    try {
        app(AssertPublicationFilesComplete::class)->handle($publication, true);
        $this->fail('Kapasitas berkas seharusnya ditolak.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('files.capacity');
    }
});
