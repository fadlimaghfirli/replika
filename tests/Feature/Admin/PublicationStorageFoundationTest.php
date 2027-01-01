<?php

use App\Enums\PublicationFileCategory;
use App\Enums\PublicationType;
use App\Models\PublicationFile;
use Illuminate\Support\Facades\Storage;

it('mengonfigurasi disk dokumen terpisah dari disk lokal dan publik', function () {
    $disk = config('filesystems.disks.publication_documents');

    expect($disk['driver'])->toBe('local')
        ->and($disk['root'])->toBe(storage_path('app/publication-documents'))
        ->and($disk['root'])->not->toBe(config('filesystems.disks.local.root'))
        ->and($disk['root'])->not->toBe(config('filesystems.disks.public.root'))
        ->and($disk['visibility'])->toBe('private')
        ->and($disk['directory_visibility'])->toBe('private')
        ->and($disk['serve'])->toBeFalse()
        ->and($disk['throw'])->toBeTrue()
        ->and($disk)->not->toHaveKey('url')
        ->and(array_values(config('filesystems.links')))->not->toContain($disk['root']);
});

it('menguji operasi filesystem dokumen pada disk palsu', function () {
    Storage::fake('publication_documents');
    Storage::fake('public');

    $disk = Storage::disk('publication_documents');
    $path = 'testing/fixture.pdf';
    $contents = 'fixture filesystem, bukan PDF yang valid';

    expect($disk->put($path, $contents, 'private'))->toBeTrue()
        ->and($disk->get($path))->toBe($contents);

    $disk->assertExists($path);
    Storage::disk('public')->assertMissing($path);

    expect($disk->delete($path))->toBeTrue();
    $disk->assertMissing($path);
});

it('memetakan kategori dokumen dan kewajiban submit untuk setiap jenis publikasi', function (PublicationType $type, array $allowed, array $required) {
    $categories = PublicationFileCategory::cases();

    $actualAllowed = array_values(array_filter($categories, fn (PublicationFileCategory $category): bool => $category->allows($type)));
    $actualRequired = array_values(array_filter($categories, fn (PublicationFileCategory $category): bool => $category->isAlwaysRequiredFor($type)));

    expect($actualAllowed)->toBe($allowed)
        ->and($actualRequired)->toBe($required);
})->with([
    'artikel' => [PublicationType::Article, [PublicationFileCategory::Manuscript, PublicationFileCategory::PublicationProof, PublicationFileCategory::AuthorConsent, PublicationFileCategory::SupportingDocument], [PublicationFileCategory::Manuscript]],
    'buku' => [PublicationType::Book, [PublicationFileCategory::Manuscript, PublicationFileCategory::PublicationProof, PublicationFileCategory::BookCover, PublicationFileCategory::AuthorConsent, PublicationFileCategory::SupportingDocument], [PublicationFileCategory::PublicationProof, PublicationFileCategory::BookCover]],
    'hki' => [PublicationType::Hki, [PublicationFileCategory::Certificate, PublicationFileCategory::HkiWork, PublicationFileCategory::AuthorConsent, PublicationFileCategory::SupportingDocument], [PublicationFileCategory::Certificate]],
]);

it('membatasi MIME dan ukuran per kategori dokumen', function (PublicationFileCategory $category) {
    $manuscript = $category === PublicationFileCategory::Manuscript;

    expect($category->label())->not->toBeEmpty()
        ->and($category->allowedMimeTypes())->toBe($manuscript ? ['application/pdf'] : ['application/pdf', 'image/jpeg', 'image/png'])
        ->and($category->maxSizeInKiB('application/pdf'))->toBe(20480)
        ->and($category->maxSizeInKiB('image/jpeg'))->toBe($manuscript ? null : 5120)
        ->and($category->maxSizeInKiB('image/png'))->toBe($manuscript ? null : 5120)
        ->and($category->maxSizeInKiB('image/svg+xml'))->toBeNull()
        ->and($category->maxSizeInKiB('application/zip'))->toBeNull();
})->with(PublicationFileCategory::cases());

it('menggunakan backing value kategori dan cast enum pada metadata berkas', function () {
    Storage::fake('publication_documents');

    $file = PublicationFile::factory()->create()->refresh();

    expect($file->category)->toBe(PublicationFileCategory::Manuscript)
        ->and($file->disk)->toBe('publication_documents')
        ->and($file->is_public)->toBeFalse()
        ->and($file->toArray()['category'])->toBe('manuscript')
        ->and($file->toArray())->not->toHaveKey('path')
        ->and($file->toArray())->not->toHaveKey('disk')
        ->and($file->toArray())->not->toHaveKey('checksum');

    $this->assertDatabaseHas('publication_files', [
        'id' => $file->id,
        'category' => 'manuscript',
        'disk' => 'publication_documents',
    ]);

    Storage::disk('publication_documents')->assertMissing($file->path);
});

it('menolak nilai kategori dokumen yang tidak dikenal', function () {
    expect(PublicationFileCategory::tryFrom('unknown'))->toBeNull();

    $file = new PublicationFile;

    expect(fn () => $file->forceFill(['category' => 'unknown']))->toThrow(ValueError::class);
});
