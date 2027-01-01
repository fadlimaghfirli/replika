<?php

namespace App\Actions\Publications;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Models\FieldOfStudy;
use App\Models\Publication;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type Information array{title: string|null, abstract: string|null, keywords: list<string>|null, publication_year: int|null, submitted_for: int|null, field_of_study_ids: list<int>}
 */
class ManagePublicationDraft
{
    public function __construct(private readonly ManagePublicationAuthors $authors) {}

    public function create(User $actor, PublicationType $type): Publication
    {
        return DB::transaction(function () use ($actor, $type): Publication {
            $actor = User::query()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('create', Publication::class);

            $publication = new Publication;
            $publication->type = $type;
            $publication->created_by = $actor->id;
            $publication->submitted_for = $actor->role === UserRole::Admin ? null : $actor->id;
            $publication->status = PublicationStatus::Draft;
            $publication->current_step = 1;
            $publication->save();

            $log = new PublicationStatusLog;
            $log->actor_id = $actor->id;
            $log->from_status = null;
            $log->to_status = PublicationStatus::Draft;
            $log->note = 'Draft pengajuan dibuat.';
            $publication->statusLogs()->save($log);

            return $publication->refresh();
        }, 3);
    }

    /**
     * Save the complete step-one payload, allowing null/empty draft fields.
     * Advancing requires complete information, but never submits the publication.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveInformation(User $actor, int $publicationId, array $input, bool $advance = false): Publication
    {
        return DB::transaction(function () use ($actor, $publicationId, $input, $advance): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);
            $this->authors->authorizeEditable($actor, $publication);

            return $this->persist($actor, $publication, $input, $advance);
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

        return $this->persist($actor, $publication, $input, false);
    }

    /** @param  array<string, mixed>  $input */
    private function persist(User $actor, Publication $publication, array $input, bool $advance): Publication
    {
        $data = $this->validateInput($input);

        if ($actor->role !== UserRole::Admin) {
            abort_if($data['submitted_for'] !== null && $data['submitted_for'] !== $actor->id, 403);
            $data['submitted_for'] = $actor->id;
        }

        $this->validateOwner($data['submitted_for']);
        $previousFields = $this->fieldIds($publication);
        $hasActiveField = $this->validateFields($data['field_of_study_ids'], $previousFields);

        if ($advance) {
            $this->requireComplete($data, $hasActiveField);
        }

        $publication->fill([
            'title' => $data['title'],
            'abstract' => $data['abstract'],
            'keywords' => $data['keywords'],
            'publication_year' => $data['publication_year'],
        ]);
        $publication->submitted_for = $data['submitted_for'];

        $fieldsChanged = $previousFields !== $data['field_of_study_ids'];
        if ($fieldsChanged || $publication->isDirty(['title', 'abstract', 'keywords', 'publication_year', 'submitted_for'])) {
            $publication->author_consent_confirmed_at = null;
            $publication->author_consent_confirmed_by = null;
        }

        if ($advance) {
            $publication->current_step = max(2, $publication->current_step);
        }

        if (! $publication->save()) {
            throw new \RuntimeException('Informasi publikasi gagal disimpan.');
        }
        if ($fieldsChanged) {
            $publication->fieldsOfStudy()->sync($data['field_of_study_ids']);
        }

        return $publication->refresh()->load('fieldsOfStudy');
    }

    /**
     * Recheck persisted information before submission. The workflow must call
     * this with the freshly locked parent inside its own database transaction.
     */
    public function assertInformationComplete(Publication $publication): void
    {
        $ids = $this->fieldIds($publication);
        $data = $this->validateInput([
            'title' => $publication->title,
            'abstract' => $publication->abstract,
            'keywords' => $publication->keywords,
            'publication_year' => $publication->publication_year,
            'submitted_for' => $publication->submitted_for,
            'field_of_study_ids' => $ids,
        ]);

        $this->validateOwner($data['submitted_for']);
        $this->requireComplete($data, $this->validateFields($ids, $ids));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return Information
     */
    private function validateInput(array $input): array
    {
        /** @var array{title: string|null, abstract: string|null, keywords: list<string>|null, publication_year: int|string|null, submitted_for: int|string|null, field_of_study_ids: list<int|string>} $validated */
        $validated = Validator::make($input, [
            'title' => ['present', 'nullable', 'string', 'max:500'],
            'abstract' => ['present', 'nullable', 'string', 'max:10000'],
            'keywords' => ['present', 'nullable', 'array', 'list', 'max:10'],
            'keywords.*' => ['required', 'string', 'max:100'],
            'publication_year' => ['present', 'nullable', 'integer', 'min:1', 'max:'.now()->year],
            'submitted_for' => ['present', 'nullable', 'integer', 'min:1'],
            'field_of_study_ids' => ['present', 'array', 'list', 'max:50'],
            'field_of_study_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ])->validate();

        $keywords = array_map(trim(...), $validated['keywords'] ?? []);
        $ids = array_map(static fn (int|string $id): int => (int) $id, $validated['field_of_study_ids']);
        sort($ids);

        return [
            'title' => $this->normalizeText($validated['title']),
            'abstract' => $this->normalizeText($validated['abstract']),
            'keywords' => $keywords === [] ? null : $keywords,
            'publication_year' => $validated['publication_year'] === null ? null : (int) $validated['publication_year'],
            'submitted_for' => $validated['submitted_for'] === null ? null : (int) $validated['submitted_for'],
            'field_of_study_ids' => $ids,
        ];
    }

    private function normalizeText(?string $value): ?string
    {
        $value = trim($value ?? '');

        return $value === '' ? null : $value;
    }

    private function validateOwner(?int $ownerId): void
    {
        if ($ownerId === null) {
            return;
        }

        $owner = User::query()->find($ownerId);
        $valid = $owner !== null && match ($owner->role) {
            UserRole::Admin => false,
            UserRole::Mahasiswa => $owner->studentProfile()->exists(),
            UserRole::Dosen => $owner->lecturerProfile()->exists(),
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                'submitted_for' => 'Pemilik pengajuan harus merupakan mahasiswa atau dosen dengan profil akademik.',
            ]);
        }
    }

    /** @return list<int> */
    private function fieldIds(Publication $publication): array
    {
        $ids = $publication->fieldsOfStudy()->get()->map(static fn (FieldOfStudy $field): int => $field->id)->all();
        sort($ids);

        return $ids;
    }

    /**
     * Retain inactive historical links, but never attach an inactive field anew.
     *
     * @param  list<int>  $ids
     * @param  list<int>  $previous
     */
    private function validateFields(array $ids, array $previous): bool
    {
        $fields = FieldOfStudy::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $hasActiveField = false;

        foreach ($ids as $id) {
            $field = $fields->get($id);
            if ($field === null || (! $field->is_active && ! in_array($id, $previous, true))) {
                throw ValidationException::withMessages([
                    'field_of_study_ids' => 'Pilih bidang keilmuan yang tersedia dan aktif.',
                ]);
            }
            $hasActiveField = $hasActiveField || $field->is_active;
        }

        return $hasActiveField;
    }

    /** @param Information $data */
    private function requireComplete(array $data, bool $hasActiveField): void
    {
        $errors = [];
        foreach ([
            'title' => 'Judul wajib diisi.',
            'abstract' => 'Abstrak atau deskripsi wajib diisi.',
            'keywords' => 'Tambahkan minimal satu kata kunci.',
            'publication_year' => 'Tahun publikasi wajib diisi.',
            'submitted_for' => 'Tentukan pemilik pengajuan.',
        ] as $key => $message) {
            if ($data[$key] === null) {
                $errors[$key] = $message;
            }
        }

        if (! $hasActiveField) {
            $errors['field_of_study_ids'] = 'Pilih minimal satu bidang keilmuan aktif.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
