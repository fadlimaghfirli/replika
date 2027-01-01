<?php

namespace App\Actions\Publications;

use App\Enums\PublicationType;
use App\Models\ArticleDetail;
use App\Models\FieldOfStudy;
use App\Models\Indexing;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use DateTimeInterface;

/** Explicit audit allowlist. Never serialize whole users, files or request bodies. */
class PublicationCorrectionSnapshot
{
    /** @return array<string, mixed> */
    public function capture(Publication $publication): array
    {
        $fields = $publication->fieldsOfStudy()->get()->map(static fn (FieldOfStudy $field): int => $field->id)->all();
        sort($fields, SORT_NUMERIC);

        return [
            'title' => $publication->title,
            'abstract' => $publication->abstract,
            'keywords' => $publication->keywords,
            'publication_year' => $publication->publication_year,
            'submitted_for' => $publication->submitted_for,
            'field_of_study_ids' => $fields,
            'metadata' => $this->metadata($publication),
            'authors' => $publication->authors()->get()->map(static fn (PublicationAuthor $author): array => [
                'user_id' => $author->user_id,
                'name' => $author->name,
                'affiliation' => $author->affiliation,
                'author_order' => $author->author_order,
                'is_corresponding' => $author->is_corresponding,
            ])->all(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function metadata(Publication $publication): ?array
    {
        [$detail, $keys] = match ($publication->type) {
            PublicationType::Article => [$publication->articleDetail()->first(), [
                'article_type_id', 'journal_name', 'publisher', 'issn', 'eissn', 'volume', 'issue', 'pages',
                'doi', 'publication_date', 'sinta_rank', 'publication_url',
            ]],
            PublicationType::Book => [$publication->bookDetail()->first(), [
                'book_type_id', 'isbn', 'eisbn', 'publisher', 'publisher_city', 'edition', 'page_count',
                'language', 'publication_date', 'publication_url',
            ]],
            PublicationType::Hki => [$publication->hkiDetail()->first(), [
                'intellectual_property_type_id', 'application_number', 'registration_number', 'application_date',
                'registration_date', 'rights_holder', 'registration_authority', 'reference_url',
            ]],
        };
        if ($detail === null) {
            return null;
        }

        $data = [];
        foreach ($keys as $key) {
            $value = $detail->getAttribute($key);
            if (in_array($key, ['publication_url', 'reference_url'], true)) {
                // An external URL may contain credentials or signed query parameters.
                // Retain evidence of change, not the URL itself.
                $data[$key.'_sha256'] = is_string($value) ? hash('sha256', $value) : null;
            } else {
                $data[$key] = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;
            }
        }
        if ($detail instanceof ArticleDetail) {
            $ids = $detail->indexings()->get()->map(static fn (Indexing $indexing): int => $indexing->id)->all();
            sort($ids, SORT_NUMERIC);
            $data['indexing_ids'] = $ids;
        }

        return $data;
    }

    /** @return array{author_consent_confirmed_at: string|null, author_consent_confirmed_by: int|null} */
    public function consent(Publication $publication): array
    {
        return [
            'author_consent_confirmed_at' => $publication->author_consent_confirmed_at?->toISOString(),
            'author_consent_confirmed_by' => $publication->author_consent_confirmed_by,
        ];
    }

    /** @return array{published_at: string|null, published_by: int|null} */
    public function catalog(Publication $publication): array
    {
        return [
            'published_at' => $publication->published_at?->toISOString(),
            'published_by' => $publication->published_by,
        ];
    }
}
