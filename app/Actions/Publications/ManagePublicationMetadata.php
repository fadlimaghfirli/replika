<?php

namespace App\Actions\Publications;

use App\Enums\PublicationType;
use App\Models\ArticleDetail;
use App\Models\ArticleType;
use App\Models\BookDetail;
use App\Models\BookType;
use App\Models\HkiDetail;
use App\Models\Indexing;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManagePublicationMetadata
{
    public function __construct(
        private readonly ManagePublicationAuthors $authors,
        private readonly ManagePublicationDraft $drafts,
        private readonly NormalizePublicationIdentifier $identifiers,
    ) {}

    /**
     * Save the complete step-two payload. Missing keys are not equivalent to null.
     *
     * @param  array<string, mixed>  $input
     */
    public function save(User $actor, int $publicationId, array $input, bool $advance = false): Publication
    {
        return DB::transaction(function () use ($actor, $publicationId, $input, $advance): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);
            $this->authors->authorizeEditable($actor, $publication);

            return $this->persist($publication, $input, $advance);
        }, 3);
    }

    /**
     * Internal writer for CorrectApprovedPublication only. The caller must
     * hold the parent row lock and commit validation, claims and audit together.
     * Not an HTTP entry point; ordinary save() retains its editable-status guard.
     *
     * @internal
     *
     * @param  array<string, mixed>  $input
     */
    public function applyApprovedCorrection(User $actor, Publication $publication, array $input): Publication
    {
        if (DB::connection()->transactionLevel() === 0) {
            throw new \LogicException('Koreksi harus berada dalam transaksi workflow.');
        }

        Gate::forUser($actor)->authorize('correctApproved', $publication);

        return $this->persist($publication, $input, false);
    }

    /** @param  array<string, mixed>  $input */
    private function persist(Publication $publication, array $input, bool $advance): Publication
    {
        $this->assertMatchingDetails($publication);

        $detail = $this->detail($publication);
        $indexingIds = [];
        $existingIds = [];
        if ($detail instanceof ArticleDetail) {
            $existingIds = $this->storedIndexingIds($detail);
            $indexingIds = $this->validateIndexings($input, $existingIds);
            unset($input['indexing_ids']);
        }
        $data = $this->validateInput($publication->type, $input);
        $this->validateCategory($publication->type, $data, $detail);
        $this->validateDates($publication, $data, $advance);

        if ($advance) {
            $this->drafts->assertInformationComplete($publication);
            $this->requireComplete($publication->type, $data);
        }

        $detail->fill($data);
        $changed = $detail->exists
            ? $detail->isDirty()
            : array_filter($data, static fn (int|string|null $value): bool => $value !== null) !== [];
        if (! $detail->exists || $changed) {
            if (! $detail->save()) {
                throw new \RuntimeException('Metadata publikasi gagal disimpan.');
            }
        }

        if ($detail instanceof ArticleDetail && $indexingIds !== $existingIds) {
            $detail->indexings()->sync($indexingIds);
            $changed = true;
        }

        if ($changed) {
            $publication->author_consent_confirmed_at = null;
            $publication->author_consent_confirmed_by = null;
        }

        if ($advance) {
            $publication->current_step = max(3, $publication->current_step);
        }

        if (! $publication->save()) {
            throw new \RuntimeException('Data publikasi gagal disimpan.');
        }

        return $publication->refresh()->load(['articleDetail', 'bookDetail', 'hkiDetail']);
    }

    /** Revalidate stored metadata inside the workflow's locked parent transaction. */
    public function assertMetadataComplete(Publication $publication): void
    {
        $this->assertMatchingDetails($publication);
        $detail = $this->detail($publication);
        if (! $detail->exists) {
            throw ValidationException::withMessages(['metadata' => 'Lengkapi metadata publikasi.']);
        }

        if ($detail instanceof ArticleDetail) {
            $ids = $this->storedIndexingIds($detail);
            $this->validateIndexings(['indexing_ids' => $ids], $ids);
        }

        $input = [];
        foreach (array_keys($this->rules($publication->type)) as $key) {
            $value = $detail->getAttribute($key);
            $input[$key] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }

        $data = $this->validateInput($publication->type, $input);
        $this->validateCategory($publication->type, $data, $detail);
        $this->validateDates($publication, $data, true);
        $this->requireComplete($publication->type, $data);
    }

    private function detail(Publication $publication): ArticleDetail|BookDetail|HkiDetail
    {
        return match ($publication->type) {
            PublicationType::Article => $publication->articleDetail()->firstOrNew(),
            PublicationType::Book => $publication->bookDetail()->firstOrNew(),
            PublicationType::Hki => $publication->hkiDetail()->firstOrNew(),
        };
    }

    private function assertMatchingDetails(Publication $publication): void
    {
        if (($publication->type !== PublicationType::Article && $publication->articleDetail()->exists())
            || ($publication->type !== PublicationType::Book && $publication->bookDetail()->exists())
            || ($publication->type !== PublicationType::Hki && $publication->hkiDetail()->exists())) {
            throw ValidationException::withMessages(['metadata' => 'Metadata tidak sesuai jenis publikasi.']);
        }
    }

    /** @return array<string, list<string>> */
    private function rules(PublicationType $type): array
    {
        $date = ['present', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now()->toDateString()];
        $id = ['present', 'nullable', 'integer', 'min:1'];
        $text = ['present', 'nullable', 'string', 'max:255'];
        $url = ['present', 'nullable', 'string', 'max:2048', 'url:http,https'];

        return match ($type) {
            PublicationType::Article => [
                'article_type_id' => $id,
                'journal_name' => $text,
                'publisher' => $text,
                'issn' => ['present', 'nullable', 'string', 'max:20'],
                'eissn' => ['present', 'nullable', 'string', 'max:20'],
                'volume' => ['present', 'nullable', 'string', 'max:50'],
                'issue' => ['present', 'nullable', 'string', 'max:50'],
                'pages' => ['present', 'nullable', 'string', 'max:50'],
                'doi' => ['present', 'nullable', 'string', 'max:300'],
                'publication_date' => $date,
                'sinta_rank' => ['present', 'nullable', 'integer', 'between:0,6'],
                'publication_url' => $url,
            ],
            PublicationType::Book => [
                'book_type_id' => $id,
                'isbn' => ['present', 'nullable', 'string', 'max:30'],
                'eisbn' => ['present', 'nullable', 'string', 'max:30'],
                'publisher' => $text,
                'publisher_city' => ['present', 'nullable', 'string', 'max:150'],
                'edition' => ['present', 'nullable', 'string', 'max:100'],
                'page_count' => ['present', 'nullable', 'integer', 'min:1', 'max:4294967295'],
                'language' => ['present', 'nullable', 'string', 'max:100'],
                'publication_date' => $date,
                'publication_url' => $url,
            ],
            PublicationType::Hki => [
                'intellectual_property_type_id' => $id,
                'application_number' => ['present', 'nullable', 'string', 'max:100'],
                'registration_number' => ['present', 'nullable', 'string', 'max:100'],
                'application_date' => $date,
                'registration_date' => $date,
                'rights_holder' => ['present', 'nullable', 'string', 'max:10000'],
                'registration_authority' => $text,
                'reference_url' => $url,
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, int|string|null>
     */
    private function validateInput(PublicationType $type, array $input): array
    {
        $rules = $this->rules($type);
        if (array_diff_key($input, $rules) !== []) {
            throw ValidationException::withMessages(['metadata' => 'Terdapat atribut metadata yang tidak diizinkan.']);
        }

        foreach ($input as $key => $value) {
            if (is_string($value)) {
                $input[$key] = trim($value) === '' ? null : trim($value);
            }
        }

        /** @var array<string, int|string|null>  $data */
        $data = Validator::make($input, $rules)->validate();
        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (str_ends_with($key, '_type_id') || in_array($key, ['page_count', 'sinta_rank'], true)) {
                $data[$key] = (int) $value;

                continue;
            }

            $normalized = match ($key) {
                'doi' => $this->identifiers->doi((string) $value),
                'issn', 'eissn' => $this->identifiers->issn((string) $value),
                'isbn', 'eisbn' => $this->identifiers->isbn((string) $value),
                default => $value,
            };
            if ($normalized === null) {
                throw ValidationException::withMessages([$key => 'Format atau checksum identitas publikasi tidak valid.']);
            }
            $data[$key] = $normalized;
        }

        return $data;
    }

    /** @return list<int> */
    private function storedIndexingIds(ArticleDetail $detail): array
    {
        if (! $detail->exists) {
            return [];
        }

        $ids = $detail->indexings()->get()->map(static fn (Indexing $entry): int => $entry->id)->all();
        sort($ids);

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<int>  $existing
     * @return list<int>
     */
    private function validateIndexings(array $input, array $existing): array
    {
        /** @var array{indexing_ids: list<int|string>} $validated */
        $validated = Validator::make($input, [
            'indexing_ids' => ['present', 'array', 'list', 'max:50'],
            'indexing_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ])->validate();
        $ids = array_map(static fn (int|string $id): int => (int) $id, $validated['indexing_ids']);
        sort($ids, SORT_NUMERIC);
        $records = Indexing::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        if ($records->count() !== count($ids) || $records->contains(fn (Indexing $entry): bool => ! $entry->is_active && ! in_array($entry->id, $existing, true))) {
            throw ValidationException::withMessages(['indexing_ids' => 'Pilih indeksasi yang tersedia dan aktif.']);
        }

        return $ids;
    }

    private function categoryKey(PublicationType $type): string
    {
        return match ($type) {
            PublicationType::Article => 'article_type_id',
            PublicationType::Book => 'book_type_id',
            PublicationType::Hki => 'intellectual_property_type_id',
        };
    }

    /** @param  array<string, int|string|null>  $data */
    private function validateCategory(PublicationType $type, array $data, ArticleDetail|BookDetail|HkiDetail $detail): void
    {
        $key = $this->categoryKey($type);
        $id = $data[$key];
        if ($id === null) {
            return;
        }

        $category = match ($type) {
            PublicationType::Article => ArticleType::query()->lockForUpdate()->find((int) $id),
            PublicationType::Book => BookType::query()->lockForUpdate()->find((int) $id),
            PublicationType::Hki => IntellectualPropertyType::query()->lockForUpdate()->find((int) $id),
        };

        if ($category === null || (! $category->is_active && (! $detail->exists || (int) $detail->getAttribute($key) !== (int) $id))) {
            throw ValidationException::withMessages([$key => 'Pilih jenis publikasi yang tersedia dan aktif.']);
        }
    }

    /** @param  array<string, int|string|null>  $data */
    private function validateDates(Publication $publication, array $data, bool $complete): void
    {
        $application = $data['application_date'] ?? null;
        $registration = $data['registration_date'] ?? null;
        if ($application !== null && $registration !== null && $application > $registration) {
            throw ValidationException::withMessages(['registration_date' => 'Tanggal pencatatan tidak boleh mendahului tanggal permohonan.']);
        }

        $date = $publication->type === PublicationType::Hki ? $registration : ($data['publication_date'] ?? null);
        if ($complete && $date !== null && $publication->publication_year !== (int) substr((string) $date, 0, 4)) {
            throw ValidationException::withMessages([
                $publication->type === PublicationType::Hki ? 'registration_date' : 'publication_date' => 'Tahun tanggal harus sesuai dengan tahun publikasi pada informasi umum.',
            ]);
        }
    }

    /** @param  array<string, int|string|null>  $data */
    private function requireComplete(PublicationType $type, array $data): void
    {
        $required = match ($type) {
            PublicationType::Article => ['article_type_id', 'journal_name'],
            PublicationType::Book => ['book_type_id', 'publisher', 'language'],
            PublicationType::Hki => ['intellectual_property_type_id', 'registration_number', 'registration_date', 'rights_holder', 'registration_authority'],
        };
        $errors = [];
        foreach ($required as $key) {
            if ($data[$key] === null) {
                $errors[$key] = 'Kolom ini wajib diisi sebelum melanjutkan.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
