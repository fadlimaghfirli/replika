<?php

namespace Database\Factories;

use App\Enums\PublicationFileCategory;
use App\Models\Publication;
use App\Models\PublicationFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PublicationFile>
 */
class PublicationFileFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'publication_id' => PublicationFactory::new(),
            'uploaded_by' => fn (array $attributes): int => Publication::query()->whereKey($attributes['publication_id'])->firstOrFail()->created_by,
            'category' => PublicationFileCategory::Manuscript,
            'original_name' => 'Dokumen Uji.pdf',
            'path' => 'testing/'.Str::uuid().'.pdf',
            'disk' => 'publication_documents',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'checksum' => hash('sha256', 'metadata pengujian'),
            'is_public' => false,
        ];
    }
}
