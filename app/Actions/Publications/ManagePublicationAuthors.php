<?php

namespace App\Actions\Publications;

use App\Enums\AcademicStatus;
use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type AuthorData array{user_id: int|null, name: string, affiliation: string|null, author_order: int, is_corresponding: bool}
 */
class ManagePublicationAuthors
{
    /**
     * Replace the authorship of an editable submission atomically.
     * The caller must provide the authenticated actor, never an actor ID from request data.
     *
     * @param  array<string, mixed>  $input
     */
    public function save(User $actor, int $publicationId, array $input): Publication
    {
        return DB::transaction(function () use ($actor, $publicationId, $input): Publication {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publicationId);
            $actor = User::query()->findOrFail($actor->id);

            $this->authorizeEditable($actor, $publication);

            return $this->persist($actor, $publication, $input);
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

        return $this->persist($actor, $publication, $input);
    }

    /** @param  array<string, mixed>  $input */
    private function persist(User $actor, Publication $publication, array $input): Publication
    {
        $data = $this->validateInput($input);
        $ownerId = $data['submitted_for'];
        $authors = $data['authors'];

        if ($actor->role !== UserRole::Admin) {
            abort_if($ownerId !== null && $ownerId !== $actor->id, 403);
            $ownerId = $actor->id;
        }

        $this->validateAcademicUsers($ownerId, $authors);

        $previous = $this->storedAuthors($publication);
        if ($publication->submitted_for === $ownerId && $previous === $authors) {
            return $publication->load('authors');
        }

        // There are no dependent author IDs. Replace the editable list inside the
        // transaction so swaps never collide with the unique order constraint.
        if ($previous !== $authors) {
            $publication->authors()->delete();

            foreach ($authors as $dataRow) {
                $author = new PublicationAuthor;
                $author->forceFill($dataRow);
                if ($publication->authors()->save($author) === false) {
                    throw new \RuntimeException('Kepenulisan gagal disimpan.');
                }
            }
        }

        $publication->submitted_for = $ownerId;
        $publication->author_consent_confirmed_at = null;
        $publication->author_consent_confirmed_by = null;
        if (! $publication->save()) {
            throw new \RuntimeException('Data publikasi gagal disimpan.');
        }

        return $publication->refresh()->load('authors');
    }

    /**
     * Check authorship completeness, not all requirements for submission.
     * Call with the locked publication inside the submission transaction in the workflow.
     */
    public function assertComplete(Publication $publication): void
    {
        $authors = $publication->authors()->with(['user.studentProfile', 'user.lecturerProfile'])->get();
        $ownerFound = false;
        $studentFound = false;
        $errors = [];

        if ($publication->submitted_for === null) {
            $errors['submitted_for'] = 'Tentukan pemilik pengajuan.';
        }

        if ($authors->isEmpty()) {
            $errors['authors'] = 'Tambahkan minimal satu penulis.';
        }

        foreach ($authors as $index => $author) {
            if ($author->author_order !== $index + 1) {
                $errors['authors'] = 'Urutan penulis harus berurutan mulai dari satu.';
            }

            if (trim($author->name) === '') {
                $errors['authors'] = 'Nama setiap penulis wajib diisi.';
            }

            if ($author->user_id === null) {
                continue;
            }

            $user = $author->user;
            if ($user === null || ! $this->isAcademic($user)) {
                $errors['authors'] = 'Setiap penulis internal harus memiliki profil akademik yang sesuai.';

                continue;
            }

            if ($user->id === $publication->submitted_for) {
                $ownerFound = true;
            }

            if ($user->role === UserRole::Mahasiswa && in_array($user->studentProfile?->academic_status, [AcademicStatus::Active, AcademicStatus::Alumni], true)) {
                $studentFound = true;
            }
        }

        if ($publication->submitted_for !== null && ! $ownerFound) {
            $errors['submitted_for'] = 'Pemilik pengajuan harus tercantum sebagai penulis internal.';
        }

        if (! $studentFound) {
            $errors['student_author'] = 'Tambahkan minimal satu penulis mahasiswa aktif atau alumni Pendidikan Informatika.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Check the actor and editable status of a locked publication.
     * The caller must reload the actor from the database before calling this method.
     */
    public function authorizeEditable(User $actor, Publication $publication): void
    {
        abort_unless(Gate::forUser($actor)->allows('manageSubmission', $publication), 403);

        if (! in_array($publication->status, [PublicationStatus::Draft, PublicationStatus::RevisionRequired], true)) {
            throw ValidationException::withMessages([
                'status' => 'Kepenulisan hanya dapat diubah pada draft atau pengajuan yang perlu revisi.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{submitted_for: int|null, authors: list<AuthorData>}
     */
    private function validateInput(array $input): array
    {
        /** @var array{submitted_for: int|string|null, authors: list<array{user_id?: int|string|null, name: string, affiliation?: string|null, is_corresponding?: bool|int|string}>} $validated */
        $validated = Validator::make($input, [
            'submitted_for' => ['present', 'nullable', 'integer', 'min:1'],
            'authors' => ['present', 'array', 'list', 'max:100'],
            'authors.*' => ['required', 'array:user_id,name,affiliation,is_corresponding'],
            'authors.*.user_id' => ['nullable', 'integer', 'min:1'],
            'authors.*.name' => ['required', 'string', 'max:255'],
            'authors.*.affiliation' => ['nullable', 'string', 'max:255'],
            'authors.*.is_corresponding' => ['sometimes', 'boolean'],
        ])->validate();

        $authors = [];
        $seen = [];
        foreach ($validated['authors'] as $index => $row) {
            $userId = isset($row['user_id']) ? (int) $row['user_id'] : null;
            if ($userId !== null) {
                if (isset($seen[$userId])) {
                    throw ValidationException::withMessages([
                        "authors.$index.user_id" => 'Akun penulis internal tidak boleh dicantumkan dua kali.',
                    ]);
                }
                $seen[$userId] = true;
            }

            $name = trim($row['name']);
            $affiliation = trim($row['affiliation'] ?? '');
            if ($name === '') {
                throw ValidationException::withMessages([
                    "authors.$index.name" => 'Nama penulis wajib diisi.',
                ]);
            }

            $authors[] = [
                'user_id' => $userId,
                'name' => $name,
                'affiliation' => $affiliation === '' ? null : $affiliation,
                'author_order' => $index + 1,
                'is_corresponding' => (bool) ($row['is_corresponding'] ?? false),
            ];
        }

        return [
            'submitted_for' => $validated['submitted_for'] === null ? null : (int) $validated['submitted_for'],
            'authors' => $authors,
        ];
    }

    /** @param list<AuthorData> $authors */
    private function validateAcademicUsers(?int $ownerId, array $authors): void
    {
        $ids = $ownerId === null ? [] : [$ownerId];
        foreach ($authors as $author) {
            if ($author['user_id'] !== null) {
                $ids[] = $author['user_id'];
            }
        }

        $users = User::query()->with(['studentProfile', 'lecturerProfile'])->whereIn('id', array_unique($ids))->get()->keyBy('id');

        if ($ownerId !== null) {
            $owner = $users->get($ownerId);
            if ($owner === null || ! $this->isAcademic($owner)) {
                throw ValidationException::withMessages([
                    'submitted_for' => 'Pemilik pengajuan harus merupakan akun mahasiswa atau dosen dengan profil akademik.',
                ]);
            }
        }

        foreach ($authors as $index => $author) {
            if ($author['user_id'] === null) {
                continue;
            }

            $user = $users->get($author['user_id']);
            if ($user === null || ! $this->isAcademic($user)) {
                throw ValidationException::withMessages([
                    "authors.$index.user_id" => 'Penulis internal harus merupakan akun mahasiswa atau dosen dengan profil akademik.',
                ]);
            }
        }
    }

    private function isAcademic(User $user): bool
    {
        return match ($user->role) {
            UserRole::Mahasiswa => $user->studentProfile !== null,
            UserRole::Dosen => $user->lecturerProfile !== null,
            UserRole::Admin => false,
        };
    }

    /** @return list<AuthorData> */
    private function storedAuthors(Publication $publication): array
    {
        $authors = [];
        foreach ($publication->authors()->get() as $author) {
            $authors[] = [
                'user_id' => $author->user_id,
                'name' => $author->name,
                'affiliation' => $author->affiliation,
                'author_order' => $author->author_order,
                'is_corresponding' => $author->is_corresponding,
            ];
        }

        return $authors;
    }
}
