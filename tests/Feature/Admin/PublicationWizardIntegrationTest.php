<?php

use App\Actions\Publications\UploadPublicationFile;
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
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake(UploadPublicationFile::DISK);
});

function wizardIntegrationUpload(string $name): UploadedFile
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
    $pdf .= "trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";

    return UploadedFile::fake()->createWithContent($name, $pdf);
}

/** @return array<string, mixed> */
function wizardIntegrationMetadata(PublicationType $type): array
{
    return match ($type) {
        PublicationType::Article => [
            'article_type_id' => ArticleType::create(['name' => 'Jurnal integrasi'])->id,
            'journal_name' => 'Jurnal Informatika',
            'publisher' => null,
            'issn' => '03178471',
            'eissn' => null,
            'volume' => '5',
            'issue' => '2',
            'pages' => '10-20',
            'doi' => 'https://doi.org/10.1234/ABC',
            'publication_date' => '2020-06-10',
            'sinta_rank' => 2,
            'indexing_ids' => [Indexing::create(['name' => 'Indeks A integrasi'])->id, Indexing::create(['name' => 'Indeks B integrasi'])->id],
            'publication_url' => null,
        ],
        PublicationType::Book => [
            'book_type_id' => BookType::create(['name' => 'Buku integrasi'])->id,
            'isbn' => '0-306-40615-2',
            'eisbn' => null,
            'publisher' => 'Penerbit Integrasi',
            'publisher_city' => null,
            'edition' => '1',
            'page_count' => 120,
            'language' => 'Indonesia',
            'publication_date' => '2020-06-10',
            'publication_url' => null,
        ],
        PublicationType::Hki => [
            'intellectual_property_type_id' => IntellectualPropertyType::create(['name' => 'HKI integrasi'])->id,
            'application_number' => null,
            'registration_number' => '000123',
            'application_date' => null,
            'registration_date' => '2020-06-10',
            'rights_holder' => 'Pemegang hak integrasi',
            'registration_authority' => 'Instansi Integrasi',
            'reference_url' => null,
        ],
    };
}

/**
 * Create the publication and every wizard record using public HTTP endpoints.
 * Only academic users and master data are arranged directly for the test.
 *
 * @return array{Publication, User, User, string, array<string, mixed>, array<string, mixed>, array<string, mixed>}
 */
function wizardIntegrationReady(TestCase $test, string $kind = 'artikel', PublicationType $type = PublicationType::Article, bool $declaration = false): array
{
    $admin = User::factory()->withRole(UserRole::Admin)->create();
    $owner = User::factory()->withRole(UserRole::Mahasiswa)->create();
    $owner->studentProfile()->create([
        'nim' => str_pad((string) $owner->id, 12, '0', STR_PAD_LEFT),
        'cohort_year' => 2020,
    ]);
    $field = FieldOfStudy::create(['name' => 'Informatika integrasi']);
    $test->actingAs($admin);
    $test->get('/admin/'.$kind.'/baru')->assertOk();
    expect(Publication::query()->count())->toBe(0);
    $response = $test->post('/admin/'.$kind.'/baru');
    $publication = Publication::query()->sole();
    $detail = '/admin/'.$kind.'/'.$publication->id;
    $url = $detail.'/wizard';
    $response->assertRedirect($detail);
    expect($publication->type)->toBe($type)->and($publication->current_step)->toBe(1);
    $test->get($detail)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publication.wizard_url', url($url))->has('history', 1));

    $information = [
        'title' => 'Publikasi integrasi',
        'abstract' => 'Abstrak integrasi',
        'keywords' => ['Informatika', 'Media, digital'],
        'publication_year' => 2020,
        'submitted_for' => $owner->id,
        'field_of_study_ids' => [$field->id],
        'advance' => false,
    ];
    $test->get($url.'/review')->assertRedirect($url);
    $test->from($url)->patch($url.'/informasi', array_replace($information, ['abstract' => null]))
        ->assertRedirect($url)->assertSessionHasNoErrors();
    $test->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/wizard')->where('publication.current_step', 1)
        ->where('information.title', $information['title'])->where('information.abstract', null));
    $test->patch($url.'/informasi', array_replace($information, ['advance' => true]))
        ->assertRedirect($url.'/metadata')->assertSessionHasNoErrors();

    $metadata = wizardIntegrationMetadata($type);
    $test->get($url.'/metadata')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/metadata')->where('publication.current_step', 2));
    $test->from($url.'/metadata')->patch($url.'/metadata', ['metadata' => $metadata, 'advance' => false])
        ->assertRedirect($url.'/metadata')->assertSessionHasNoErrors();
    [$key, $normalized] = match ($type) {
        PublicationType::Article => ['doi', '10.1234/abc'],
        PublicationType::Book => ['isbn', '9780306406157'],
        PublicationType::Hki => ['registration_number', '000123'],
    };
    $test->get($url.'/metadata')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('metadata.'.$key, $normalized)->where('publication.current_step', 2));
    $test->patch($url.'/metadata', ['metadata' => $metadata, 'advance' => true])
        ->assertRedirect($url.'/penulis')->assertSessionHasNoErrors();

    $authors = [
        'submitted_for' => $owner->id,
        'authors' => [
            ['user_id' => null, 'name' => 'Penulis Eksternal', 'affiliation' => 'Institusi luar', 'is_corresponding' => false],
            ['user_id' => $owner->id, 'name' => 'Nama pada karya', 'affiliation' => 'Institusi asli', 'is_corresponding' => true],
        ],
        'advance' => false,
    ];
    $test->get($url.'/penulis')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/authors')->where('publication.current_step', 3)->where('submittedFor', $owner->id));
    $test->from($url.'/penulis')->patch($url.'/penulis', array_replace($authors, ['authors' => []]))
        ->assertRedirect($url.'/penulis')->assertSessionHasNoErrors();
    $test->get($url.'/penulis')->assertOk()->assertInertia(fn (Assert $page) => $page->has('authors', 0));
    $test->patch($url.'/penulis', array_replace($authors, ['advance' => true]))
        ->assertRedirect($url.'/dokumen')->assertSessionHasNoErrors();

    $categories = match ($type) {
        PublicationType::Article => $declaration ? ['manuscript'] : ['manuscript', 'publication_proof'],
        PublicationType::Book => ['publication_proof', 'book_cover'],
        PublicationType::Hki => ['certificate'],
    };
    $test->get($url.'/dokumen')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/files')->where('publication.current_step', 4)->has('documents', 0));
    foreach ($categories as $category) {
        $test->from($url.'/dokumen')->post($url.'/dokumen', [
            'category' => $category,
            'file' => wizardIntegrationUpload($category.'.pdf'),
        ])->assertRedirect($url.'/dokumen')->assertSessionHasNoErrors();
    }
    $test->get($url.'/dokumen')->assertOk()->assertInertia(fn (Assert $page) => $page->has('documents', count($categories)));
    $test->patch($url.'/dokumen/lanjut', ['article_manuscript_shows_publication' => $declaration])
        ->assertRedirect($url.'/review')->assertSessionHasNoErrors();
    $test->get($url.'/review')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/publications/review')->where('publication.current_step', 5)
        ->where('review.ready', false)->where('review.consent_confirmed', false));

    $reviewUrl = $url.'/review'.($declaration ? '?article_manuscript_shows_publication=1' : '');
    $test->from($url.'/review')->patch($url.'/review', [
        'confirmed' => true,
        'article_manuscript_shows_publication' => $declaration,
    ])->assertRedirect($reviewUrl)->assertSessionHasNoErrors();
    $test->get($reviewUrl)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('review.ready', true)->where('review.consent_confirmed', true)->where('consent.recorded_by', $admin->name));

    return [$publication->refresh(), $admin, $owner, $url, $information, $metadata, $authors];
}

it('mengintegrasikan seluruh endpoint wizard hingga review siap tanpa submit', function (string $kind, PublicationType $type) {
    [$publication, $admin, $owner, $url] = wizardIntegrationReady($this, $kind, $type);
    [$key, $value] = match ($type) {
        PublicationType::Article => ['DOI', '10.1234/abc'],
        PublicationType::Book => ['ISBN', '9780306406157'],
        PublicationType::Hki => ['Nomor pencatatan', '000123'],
    };
    $this->get($url.'/review')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('information.Judul publikasi', 'Publikasi integrasi')
        ->where('information.Pemilik pengajuan', $owner->name)
        ->where('metadata.'.$key, $value)
        ->where('authors.0.author_order', 1)->where('authors.1.author_order', 2)
        ->where('authors.1.is_owner', true)->where('authors.1.is_corresponding', true)
        ->missing('documents.0.path')->missing('documents.0.disk')->missing('documents.0.checksum')
        ->where('editUrls', [url($url), url($url.'/metadata'), url($url.'/penulis'), url($url.'/dokumen')])
        ->where('review.ready', true));
    if ($type === PublicationType::Article) {
        $this->get($url.'/review')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('metadata.Peringkat SINTA', 'SINTA 2')->where('metadata.Indeksasi', 'Indeks A integrasi, Indeks B integrasi'));
    }
    foreach ($publication->files()->get() as $file) {
        Storage::disk(UploadPublicationFile::DISK)->assertExists($file->path);
        $this->get(route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]))
            ->assertOk()->assertDownload($file->original_name);
    }
    $this->get(str_replace('/wizard', '', $url))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publication.wizard_url', url($url.'/review'))->where('publication.current_step', 5)
        ->has('history', 1)->where('history.0.from', null)->where('history.0.to', 'Draft')
        ->where('history.0.actor', $admin->name)->where('history.0.note', 'Draft pengajuan dibuat.'));
    $this->get('/admin/'.$kind)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('publications.total', 1)->where('publications.data.0.id', $publication->id)->where('publications.data.0.current_step', 5));
    $this->get('/admin/'.$kind.'/daftar')->assertOk()->assertInertia(fn (Assert $page) => $page->where('publications.total', 0));
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($publication->submitted_at)->toBeNull()->and($publication->approved_at)->toBeNull()
        ->and($publication->published_at)->toBeNull()->and($publication->published_by)->toBeNull()
        ->and($publication->author_consent_confirmed_by)->toBe($admin->id)
        ->and($publication->statusLogs()->count())->toBe(1);
})->with([
    'artikel' => ['artikel', PublicationType::Article],
    'buku' => ['buku', PublicationType::Book],
    'hki' => ['hki', PublicationType::Hki],
]);

it('memeriksa ulang kelengkapan dan membatalkan persetujuan setelah edit lintas langkah', function (int $step, string $errorKey) {
    [$publication,,, $url, $information, $metadata, $authors] = wizardIntegrationReady($this);
    $history = $publication->statusLogs()->sole()->getRawOriginal();
    $proof = $publication->files()->where('category', PublicationFileCategory::PublicationProof->value)->sole();
    $reviewUrl = $url.'/review';
    switch ($step) {
        case 1:
            $this->from($url)->patch($url.'/informasi', array_replace($information, ['title' => null]))
                ->assertRedirect($url)->assertSessionHasNoErrors();
            break;
        case 2:
            $this->from($url.'/metadata')->patch($url.'/metadata', ['metadata' => array_replace($metadata, ['journal_name' => null]), 'advance' => false])
                ->assertRedirect($url.'/metadata')->assertSessionHasNoErrors();
            break;
        case 3:
            $this->from($url.'/penulis')->patch($url.'/penulis', array_replace($authors, ['authors' => [$authors['authors'][0]]]))
                ->assertRedirect($url.'/penulis')->assertSessionHasNoErrors();
            break;
        case 4:
            $this->from($url.'/dokumen')->delete($url.'/dokumen/'.$proof->id)
                ->assertRedirect($url.'/dokumen')->assertSessionHasNoErrors();
            Storage::disk(UploadPublicationFile::DISK)->assertMissing($proof->path);
            break;
    }
    expect($publication->refresh()->current_step)->toBe(5)
        ->and($publication->author_consent_confirmed_at)->toBeNull()->and($publication->author_consent_confirmed_by)->toBeNull();
    $this->get($reviewUrl)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('review.ready', false)->where('review.consent_confirmed', false)
        ->where('review.steps.'.$step, fn ($errors) => isset($errors[$errorKey])));

    // Recover through HTTP and confirm again; the original audit entry must remain untouched.
    switch ($step) {
        case 1:
            $this->patch($url.'/informasi', $information)->assertRedirect($url)->assertSessionHasNoErrors();
            break;
        case 2:
            $this->patch($url.'/metadata', ['metadata' => $metadata, 'advance' => false])
                ->assertRedirect($url.'/metadata')->assertSessionHasNoErrors();
            break;
        case 3:
            $this->patch($url.'/penulis', $authors)->assertRedirect($url.'/penulis')->assertSessionHasNoErrors();
            break;
        case 4:
            $this->post($url.'/dokumen', ['category' => 'publication_proof', 'file' => wizardIntegrationUpload('Bukti baru.pdf')])
                ->assertRedirect($url.'/dokumen')->assertSessionHasNoErrors();
            break;
    }
    $this->get($reviewUrl)->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', false)->where('review.consent_confirmed', false));
    $this->patch($reviewUrl, ['confirmed' => true, 'article_manuscript_shows_publication' => false])
        ->assertRedirect($reviewUrl)->assertSessionHasNoErrors();
    $this->get($reviewUrl)->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', true));
    expect($publication->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($publication->submitted_at)->toBeNull()
        ->and($publication->statusLogs()->sole()->getRawOriginal())->toBe($history);
})->with([
    'informasi' => [1, 'title'],
    'metadata' => [2, 'journal_name'],
    'penulis' => [3, 'submitted_for'],
    'dokumen' => [4, 'files.publication_proof'],
]);

it('mendeteksi berkas fisik yang hilang meskipun konfirmasi dan progres tersimpan', function () {
    [$publication,,, $url] = wizardIntegrationReady($this);
    $file = $publication->files()->where('category', PublicationFileCategory::Manuscript->value)->sole();
    Storage::disk(UploadPublicationFile::DISK)->delete($file->path);
    $this->get($url.'/review')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('review.ready', false)->where('review.consent_confirmed', true)
        ->where('review.steps.4', fn ($errors) => isset($errors['files.'.$file->id], $errors['files.manuscript'])));
    $this->from($url.'/dokumen')->patch($url.'/dokumen/lanjut', ['article_manuscript_shows_publication' => true])
        ->assertRedirect($url.'/dokumen')->assertSessionHasErrors('files.'.$file->id);
    expect($publication->refresh()->current_step)->toBe(5)->and($publication->status)->toBe(PublicationStatus::Draft);
});

it('memerlukan deklarasi bukti terbit setiap kali review artikel tanpa bukti terpisah', function () {
    [$publication,,, $url] = wizardIntegrationReady($this, declaration: true);
    $this->get($url.'/review')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('review.ready', false)->where('review.consent_confirmed', true)
        ->where('review.steps.4', fn ($errors) => isset($errors['files.publication_proof'])));
    $this->get($url.'/review?article_manuscript_shows_publication=1')->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', true));
    expect($publication->files()->count())->toBe(1)->and($publication->refresh()->status)->toBe(PublicationStatus::Draft);
});

it('mempertahankan data dan persetujuan ketika percobaan lanjut kepenulisan gagal', function () {
    [$publication,,, $url,,, $authors] = wizardIntegrationReady($this);
    $previous = $publication->authors()->get()->map(fn ($author) => $author->getRawOriginal())->all();
    $confirmedAt = $publication->getRawOriginal('author_consent_confirmed_at');
    $confirmedBy = $publication->author_consent_confirmed_by;
    $this->from($url.'/penulis')->patch($url.'/penulis', array_replace($authors, [
        'authors' => [$authors['authors'][0]],
        'advance' => true,
    ]))->assertRedirect($url.'/penulis')->assertSessionHasErrors(['submitted_for', 'student_author']);
    expect($publication->refresh()->current_step)->toBe(5)
        ->and($publication->getRawOriginal('author_consent_confirmed_at'))->toBe($confirmedAt)
        ->and($publication->author_consent_confirmed_by)->toBe($confirmedBy)
        ->and($publication->authors()->get()->map(fn ($author) => $author->getRawOriginal())->all())->toBe($previous);
    $this->get($url.'/review')->assertOk()->assertInertia(fn (Assert $page) => $page->where('review.ready', true));
});
