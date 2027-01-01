<?php

namespace App\Http\Controllers\Academic;

use App\Actions\Publications\DeletePublicationDraft;
use App\Actions\Publications\DeletePublicationFile;
use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Actions\Publications\SubmitPublication;
use App\Actions\Publications\UploadPublicationFile;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ArticleDetail;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\Indexing;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\PublicationAuthor;
use App\Models\PublicationFile;
use App\Models\PublicationStatusLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicationController extends Controller
{
    public function index(Request $request, string $kind): Response
    {
        return $this->listing($request, $kind, true);
    }

    public function submitted(Request $request, string $kind): Response
    {
        return $this->listing($request, $kind, false);
    }

    public function create(Request $request, string $kind): Response
    {
        $actor = $this->actor($request);
        Gate::forUser($actor)->authorize('create', Publication::class);
        $type = $this->type($kind);

        return Inertia::render('academic/publications/create', [
            'publicationType' => $this->typeProps($type, $kind, $actor),
        ]);
    }

    public function store(Request $request, string $kind, ManagePublicationDraft $drafts): RedirectResponse
    {
        $actor = $this->actor($request);
        $publication = $drafts->create($actor, $this->type($kind));

        return redirect()->route($this->routeName($actor, 'wizard'), [
            'kind' => $kind,
            'publication' => $publication->id,
        ]);
    }

    public function destroy(
        Request $request,
        string $kind,
        Publication $publication,
        DeletePublicationDraft $deletes,
    ): RedirectResponse {
        $actor = $this->actor($request);
        abort_unless($publication->type === $this->type($kind), 404);
        $deletes->handle($actor, $publication->id);

        return redirect()->route($this->routeName($actor, 'index'), ['kind' => $kind])
            ->with('success', 'Draft berhasil dihapus. Riwayat pengajuan tetap tersimpan.');
    }

    public function show(Request $request, string $kind, Publication $publication): Response
    {
        $actor = $this->actor($request);
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::forUser($actor)->authorize('view', $publication);

        $publication->load(['owner:id,name', 'creator:id,name', 'publisher:id,name', 'consentRecorder:id,name']);
        $history = $publication->statusLogs()->with('actor:id,name')->get()->map(
            fn (PublicationStatusLog $log): array => [
                'id' => $log->id,
                'from' => $log->from_status?->label(),
                'to' => $log->to_status->label(),
                'actor' => $log->actor->name,
                'note' => $log->note,
                'created_at' => $log->created_at?->format('d/m/Y H:i'),
            ],
        )->all();

        $fields = $publication->fieldsOfStudy()->orderBy('name')->get(['fields_of_study.id', 'fields_of_study.name', 'fields_of_study.is_active'])
            ->map(fn (FieldOfStudy $field): array => [
                'id' => $field->id,
                'name' => $field->name,
                'is_active' => $field->is_active,
            ])->all();

        $authors = $publication->authors()->get()->map(fn (PublicationAuthor $author): array => [
            'id' => $author->id,
            'name' => $author->name,
            'affiliation' => $author->affiliation,
            'author_order' => $author->author_order,
            'is_internal' => $author->user_id !== null,
            'is_owner' => $author->user_id !== null && $author->user_id === $publication->submitted_for,
            'is_corresponding' => $author->is_corresponding,
        ])->all();

        $documents = $publication->files()->orderBy('id')->get()
            ->filter(fn (PublicationFile $file): bool => Gate::forUser($actor)->allows('preview', $file))
            ->map(fn (PublicationFile $file): array => [
                'id' => $file->id,
                'category' => $file->category->label(),
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'size' => $file->size,
                'current_version' => $file->current_version,
                'preview_url' => route('publications.files.preview', ['publication' => $publication->id, 'file' => $file->id]),
                'download_url' => route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]),
            ])->values()->all();

        $canEdit = Gate::forUser($actor)->allows('update', $publication);
        $success = session('success');

        return Inertia::render('academic/publications/show', [
            'publicationType' => $this->typeProps($type, $kind, $actor),
            'success' => is_string($success) ? $success : null,
            'publication' => [
                ...$this->row($publication, $kind, $actor),
                'abstract' => $publication->abstract,
                'keywords' => $publication->keywords ?? [],
                'publication_year' => $publication->publication_year,
                'approved_at' => $publication->approved_at?->format('d/m/Y H:i'),
                'published_at' => $publication->published_at?->format('d/m/Y H:i'),
                'published_by' => $publication->publisher?->name,
                'consent_recorded_by' => $publication->consentRecorder?->name,
                'consent_recorded_at' => $publication->author_consent_confirmed_at?->format('d/m/Y H:i'),
                'can_edit' => $canEdit,
                'can_delete' => Gate::forUser($actor)->allows('deleteDraft', $publication),
                'wizard_url' => $canEdit
                    ? $this->routeFor($actor, $this->wizardRoute($publication), [
                        'kind' => $kind,
                        'publication' => $publication->id,
                    ])
                    : null,
                'delete_url' => Gate::forUser($actor)->allows('deleteDraft', $publication)
                    ? $this->routeFor($actor, 'destroy', ['kind' => $kind, 'publication' => $publication->id])
                    : null,
                'is_owner' => $publication->submitted_for === $actor->id,
            ],
            'fields' => $fields,
            'metadata' => $this->reviewMetadata($publication),
            'authors' => $authors,
            'documents' => $documents,
            'history' => $history,
        ]);
    }

    public function wizard(Request $request, string $kind, Publication $publication): Response
    {
        $actor = $this->actor($request);
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::forUser($actor)->authorize('update', $publication);
        $publication->load(['owner:id,name', 'creator:id,name']);

        $selectedFields = $publication->fieldsOfStudy()->get()->map(fn (FieldOfStudy $field): int => $field->id)->all();
        $fields = FieldOfStudy::query()->ordered()->get()
            ->filter(fn (FieldOfStudy $field): bool => $field->is_active || in_array($field->id, $selectedFields, true))
            ->values()->map(fn (FieldOfStudy $field): array => [
                'id' => $field->id,
                'name' => $field->name,
                'is_active' => $field->is_active,
            ])->all();

        $ownerOptions = array_values(array_filter(
            $this->academicOptions(),
            fn (array $option): bool => $option['id'] === $actor->id,
        ));
        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('academic/publications/wizard', [
            'publicationType' => $this->typeProps($type, $kind, $actor),
            'publication' => $this->row($publication, $kind, $actor),
            'information' => [
                'title' => $publication->title,
                'abstract' => $publication->abstract,
                'keywords' => $publication->keywords ?? [],
                'publication_year' => $publication->publication_year,
                'submitted_for' => $publication->submitted_for,
                'field_of_study_ids' => $selectedFields,
            ],
            'ownerOptions' => $ownerOptions,
            'canChooseOwner' => false,
            'fieldOptions' => $fields,
            'currentYear' => now()->year,
            'saveUrl' => $this->routeFor($actor, 'wizard.information', ['kind' => $kind, 'publication' => $publication->id]),
            'notice' => is_string($notice) ? $notice : null,
        ]);
    }

    public function saveInformation(Request $request, string $kind, Publication $publication, ManagePublicationDraft $drafts): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::forUser($actor)->authorize('update', $publication);
        $request->validate(['advance' => ['required', 'boolean']]);
        $advance = $request->boolean('advance');

        $drafts->saveInformation($actor, $publication->id, $request->only([
            'title', 'abstract', 'keywords', 'publication_year', 'submitted_for', 'field_of_study_ids',
        ]), $advance);

        return redirect()->route($this->routeName($actor, $advance ? 'wizard.metadata' : 'wizard'), [
            'kind' => $kind,
            'publication' => $publication->id,
        ])->with('publication_wizard_notice', $advance
            ? 'Informasi umum berhasil disimpan. Silakan lengkapi metadata publikasi.'
            : 'Informasi umum berhasil disimpan.');
    }

    public function metadata(Request $request, string $kind, Publication $publication): Response|RedirectResponse
    {
        $actor = $this->actor($request);
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::forUser($actor)->authorize('update', $publication);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];

        if ($publication->current_step < 2) {
            return redirect()->route($this->routeName($actor, 'wizard'), $parameters);
        }

        $publication->load(['owner:id,name', 'creator:id,name']);
        $detail = match ($type) {
            PublicationType::Article => $publication->articleDetail()->firstOrNew(),
            PublicationType::Book => $publication->bookDetail()->firstOrNew(),
            PublicationType::Hki => $publication->hkiDetail()->firstOrNew(),
        };
        $categoryKey = match ($type) {
            PublicationType::Article => 'article_type_id',
            PublicationType::Book => 'book_type_id',
            PublicationType::Hki => 'intellectual_property_type_id',
        };
        $selected = $detail->getAttribute($categoryKey);
        $selectedId = is_int($selected) || is_string($selected) ? (int) $selected : null;
        $categories = match ($type) {
            PublicationType::Article => ArticleType::query()->ordered()->get(),
            PublicationType::Book => BookType::query()->ordered()->get(),
            PublicationType::Hki => IntellectualPropertyType::query()->ordered()->get(),
        };
        $options = [];
        foreach ($categories as $category) {
            if ($category->is_active || $category->id === $selectedId) {
                $options[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'is_active' => $category->is_active,
                ];
            }
        }

        $metadata = [];
        foreach ($detail->getFillable() as $key) {
            $value = $detail->getAttribute($key);
            $metadata[$key] = match (true) {
                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                is_string($value), is_int($value) => (string) $value,
                default => null,
            };
        }

        $indexingOptions = [];
        $legacyIndexing = null;
        if ($detail instanceof ArticleDetail) {
            $ids = $detail->exists
                ? $detail->indexings()->orderBy('indexings.id')->get()->map(fn (Indexing $entry): int => $entry->id)->all()
                : [];
            $metadata['indexing_ids'] = $ids;
            $legacyIndexing = $detail->indexing;
            $indexingOptions = Indexing::query()->ordered()->get()
                ->filter(fn (Indexing $entry): bool => $entry->is_active || in_array($entry->id, $ids, true))
                ->values()->map(fn (Indexing $entry): array => [
                    'id' => $entry->id,
                    'name' => $entry->name,
                    'is_active' => $entry->is_active,
                ])->all();
        }

        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('academic/publications/metadata', [
            'publicationType' => $this->typeProps($type, $kind, $actor),
            'publication' => $this->row($publication, $kind, $actor),
            'metadata' => $metadata,
            'categoryOptions' => $options,
            'indexingOptions' => $indexingOptions,
            'legacyIndexing' => $legacyIndexing,
            'publicationYear' => $publication->publication_year,
            'today' => now()->toDateString(),
            'informationUrl' => $this->routeFor($actor, 'wizard', $parameters),
            'saveUrl' => $this->routeFor($actor, 'wizard.metadata.save', $parameters),
            'notice' => is_string($notice) ? $notice : null,
        ]);
    }

    public function saveMetadata(Request $request, string $kind, Publication $publication, ManagePublicationMetadata $metadata): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::forUser($actor)->authorize('update', $publication);
        abort_unless($publication->current_step >= 2, 403);
        $request->validate(['advance' => ['required', 'boolean'], 'metadata' => ['required', 'array']]);
        $raw = $request->input('metadata');
        abort_unless(is_array($raw), 422);
        $input = [];
        foreach ($raw as $key => $value) {
            if (! is_string($key)) {
                throw ValidationException::withMessages(['metadata' => 'Atribut metadata tidak valid.']);
            }
            $input[$key] = $value;
        }
        $advance = $request->boolean('advance');
        $metadata->save($actor, $publication->id, $input, $advance);

        return redirect()->route($this->routeName($actor, $advance ? 'wizard.authors' : 'wizard.metadata'), [
            'kind' => $kind,
            'publication' => $publication->id,
        ])->with('publication_wizard_notice', $advance
            ? 'Metadata berhasil disimpan. Silakan lengkapi daftar penulis.'
            : 'Metadata berhasil disimpan.');
    }

    public function authors(Request $request, string $kind, Publication $publication): Response|RedirectResponse
    {
        $actor = $this->actor($request);
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::forUser($actor)->authorize('update', $publication);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];

        if ($publication->current_step < 3) {
            return redirect()->route($this->routeName($actor, $publication->current_step < 2 ? 'wizard' : 'wizard.metadata'), $parameters);
        }

        $publication->load(['owner:id,name', 'creator:id,name']);
        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('academic/publications/authors', [
            'publicationType' => $this->typeProps($type, $kind, $actor),
            'publication' => $this->row($publication, $kind, $actor),
            'submittedFor' => $publication->submitted_for,
            'authors' => $publication->authors()->get()->map(fn (PublicationAuthor $author): array => [
                'id' => $author->id,
                'user_id' => $author->user_id,
                'name' => $author->name,
                'affiliation' => $author->affiliation,
                'is_corresponding' => $author->is_corresponding,
            ])->all(),
            'ownerOptions' => $this->academicOptions(),
            'canChooseOwner' => false,
            'metadataUrl' => $this->routeFor($actor, 'wizard.metadata', $parameters),
            'saveUrl' => $this->routeFor($actor, 'wizard.authors.save', $parameters),
            'notice' => is_string($notice) ? $notice : null,
        ]);
    }

    public function saveAuthors(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::forUser($actor)->authorize('update', $publication);
        abort_unless($publication->current_step >= 3, 403);
        $request->validate(['advance' => ['required', 'boolean']]);
        $advance = $request->boolean('advance');
        $wizard->saveAuthors($actor, $publication->id, $request->only(['submitted_for', 'authors']), $advance);

        return redirect()->route($this->routeName($actor, $advance ? 'wizard.files' : 'wizard.authors'), [
            'kind' => $kind,
            'publication' => $publication->id,
        ])->with('publication_wizard_notice', $advance
            ? 'Kepenulisan berhasil disimpan. Silakan lengkapi dokumen publikasi.'
            : 'Kepenulisan berhasil disimpan.');
    }

    public function files(Request $request, string $kind, Publication $publication): Response|RedirectResponse
    {
        $actor = $this->actor($request);
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::forUser($actor)->authorize('update', $publication);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];

        if ($publication->current_step < 4) {
            $destination = match ($publication->current_step) {
                1 => 'wizard',
                2 => 'wizard.metadata',
                default => 'wizard.authors',
            };

            return redirect()->route($this->routeName($actor, $destination), $parameters);
        }

        $publication->load(['owner:id,name', 'creator:id,name']);
        $categories = [];
        foreach (PublicationFileCategory::cases() as $category) {
            if ($category->allows($type)) {
                $categories[] = [
                    'value' => $category->value,
                    'label' => $category->label(),
                    'required' => $category->isAlwaysRequiredFor($type),
                    'conditional' => $type === PublicationType::Article && $category === PublicationFileCategory::PublicationProof,
                    'mime_types' => $category->allowedMimeTypes(),
                ];
            }
        }

        $documents = $publication->files()->orderBy('id')->get()->map(fn (PublicationFile $file): array => [
            'id' => $file->id,
            'category' => $file->category->value,
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size' => $file->size,
            'created_at' => $file->created_at?->format('d/m/Y H:i'),
            'preview_url' => route('publications.files.preview', ['publication' => $publication->id, 'file' => $file->id]),
            'download_url' => route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]),
            'replace_url' => $this->routeFor($actor, 'wizard.files.replace', [...$parameters, 'file' => $file->id]),
            'delete_url' => $this->routeFor($actor, 'wizard.files.delete', [...$parameters, 'file' => $file->id]),
        ])->all();

        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('academic/publications/files', [
            'publicationType' => $this->typeProps($type, $kind, $actor),
            'publication' => $this->row($publication, $kind, $actor),
            'documents' => $documents,
            'categories' => $categories,
            'maxFiles' => UploadPublicationFile::MAX_FILES,
            'maxTotalBytes' => UploadPublicationFile::MAX_TOTAL_BYTES,
            'authorsUrl' => $this->routeFor($actor, 'wizard.authors', $parameters),
            'uploadUrl' => $this->routeFor($actor, 'wizard.files.upload', $parameters),
            'advanceUrl' => $this->routeFor($actor, 'wizard.files.advance', $parameters),
            'notice' => is_string($notice) ? $notice : null,
        ]);
    }

    public function uploadFile(Request $request, string $kind, Publication $publication, UploadPublicationFile $uploads): RedirectResponse
    {
        $actor = $this->fileActor($request, $kind, $publication);
        $request->validate(['category' => ['required', 'string'], 'file' => ['required', 'file']]);
        $category = PublicationFileCategory::tryFrom($request->string('category')->toString());

        if ($category === null) {
            throw ValidationException::withMessages(['category' => 'Kategori dokumen tidak dikenal.']);
        }

        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);
        $uploads->upload($actor, $publication->id, $category, $file);

        return $this->filesRedirect($actor, $kind, $publication, 'Dokumen berhasil diunggah dan tersimpan sebagai draft.');
    }

    public function replaceFile(Request $request, string $kind, Publication $publication, int $file, UploadPublicationFile $uploads): RedirectResponse
    {
        $actor = $this->fileActor($request, $kind, $publication);
        $request->validate(['file' => ['required', 'file']]);
        $upload = $request->file('file');
        abort_unless($upload instanceof UploadedFile, 422);
        $uploads->replace($actor, $publication->id, $file, $upload);

        return $this->filesRedirect($actor, $kind, $publication, 'Dokumen berhasil diganti.');
    }

    public function deleteFile(Request $request, string $kind, Publication $publication, int $file, DeletePublicationFile $deletes): RedirectResponse
    {
        $actor = $this->fileActor($request, $kind, $publication);
        $deletes->delete($actor, $publication->id, $file);

        return $this->filesRedirect($actor, $kind, $publication, 'Dokumen berhasil dihapus.');
    }

    public function advanceFiles(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): RedirectResponse
    {
        $actor = $this->fileActor($request, $kind, $publication);
        $request->validate(['article_manuscript_shows_publication' => ['required', 'boolean']]);
        $wizard->advanceFromFiles(
            $actor,
            $publication->id,
            $publication->type === PublicationType::Article && $request->boolean('article_manuscript_shows_publication'),
        );

        return redirect()->route($this->routeName($actor, 'wizard.review'), [
            'kind' => $kind,
            'publication' => $publication->id,
        ])->with('publication_wizard_notice', 'Dokumen lengkap. Silakan periksa kembali seluruh pengajuan.');
    }

    public function review(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): Response|RedirectResponse
    {
        $actor = $this->actor($request);
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::forUser($actor)->authorize('update', $publication);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];

        if ($publication->current_step < 5) {
            $destination = match ($publication->current_step) {
                1 => 'wizard',
                2 => 'wizard.metadata',
                3 => 'wizard.authors',
                default => 'wizard.files',
            };

            return redirect()->route($this->routeName($actor, $destination), $parameters);
        }

        $declaration = $request->query('article_manuscript_shows_publication', '0');
        abort_unless(in_array($declaration, ['0', '1'], true), 422);
        $showsPublication = $type === PublicationType::Article && $declaration === '1';
        $notice = $request->session()->get('publication_wizard_notice');

        $props = DB::transaction(function () use ($actor, $publication, $type, $kind, $parameters, $showsPublication, $wizard, $notice): array {
            $publication = Publication::query()->lockForUpdate()->findOrFail($publication->id);
            $snapshot = $wizard->review($actor, $publication->id, $showsPublication);
            $publication->load(['owner:id,name', 'creator:id,name', 'consentRecorder:id,name']);
            $latestStatusLogId = $publication->statusLogs()->reorder('id', 'desc')->first()?->id;

            return [
                'publicationType' => $this->typeProps($type, $kind, $actor),
                'publication' => $this->row($publication, $kind, $actor),
                'submitUrl' => $this->routeFor($actor, 'submit', $parameters),
                'expectedStatus' => $publication->status->value,
                'expectedLogId' => $latestStatusLogId === null ? null : (int) $latestStatusLogId,
                'canSubmit' => $latestStatusLogId !== null
                    && $publication->status->canTransitionTo(PublicationStatus::Submitted)
                    && Gate::forUser($actor)->allows('submit', $publication),
                'information' => [
                    'Judul publikasi' => $publication->title,
                    'Abstrak / Deskripsi' => $publication->abstract,
                    'Kata kunci' => implode(', ', $publication->keywords ?? []),
                    'Tahun publikasi' => $publication->publication_year,
                    'Pemilik pengajuan' => $publication->owner?->name,
                    'Bidang keilmuan' => $publication->fieldsOfStudy()->get()->map(
                        fn (FieldOfStudy $field): string => $field->name.($field->is_active ? '' : ' (Nonaktif · historis)'),
                    )->implode(', '),
                ],
                'metadata' => $this->reviewMetadata($publication),
                'authors' => $publication->authors()->get()->map(fn (PublicationAuthor $author): array => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'affiliation' => $author->affiliation,
                    'author_order' => $author->author_order,
                    'is_internal' => $author->user_id !== null,
                    'is_owner' => $author->user_id !== null && $author->user_id === $publication->submitted_for,
                    'is_corresponding' => $author->is_corresponding,
                ])->all(),
                'documents' => $publication->files()->orderBy('id')->get()->map(fn (PublicationFile $file): array => [
                    'id' => $file->id,
                    'category' => $file->category->label(),
                    'original_name' => $file->original_name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                    'preview_url' => route('publications.files.preview', ['publication' => $publication->id, 'file' => $file->id]),
                    'download_url' => route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]),
                ])->all(),
                'review' => $snapshot,
                'consent' => [
                    'recorded_by' => $publication->consentRecorder?->name,
                    'recorded_at' => $publication->author_consent_confirmed_at?->format('d/m/Y H:i'),
                ],
                'articleManuscriptShowsPublication' => $showsPublication,
                'editUrls' => [
                    $this->routeFor($actor, 'wizard', $parameters),
                    $this->routeFor($actor, 'wizard.metadata', $parameters),
                    $this->routeFor($actor, 'wizard.authors', $parameters),
                    $this->routeFor($actor, 'wizard.files', $parameters),
                ],
                'saveUrl' => $this->routeFor($actor, 'wizard.review.save', $parameters),
                'notice' => is_string($notice) ? $notice : null,
            ];
        }, 3);

        return Inertia::render('academic/publications/review', $props);
    }

    public function saveReview(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::forUser($actor)->authorize('update', $publication);
        abort_unless($publication->current_step >= 5, 403);
        $request->validate([
            'confirmed' => ['required', 'boolean'],
            'article_manuscript_shows_publication' => ['required', 'boolean'],
        ]);
        $wizard->saveReview($actor, $publication->id, $request->boolean('confirmed'));

        $parameters = ['kind' => $kind, 'publication' => $publication->id];
        if ($publication->type === PublicationType::Article && $request->boolean('article_manuscript_shows_publication')) {
            $parameters['article_manuscript_shows_publication'] = '1';
        }

        return redirect()->route($this->routeName($actor, 'wizard.review'), $parameters)
            ->with('publication_wizard_notice', 'Review draft berhasil disimpan. Kelengkapan diperiksa kembali; pengajuan belum dikirim.');
    }

    public function submit(Request $request, string $kind, Publication $publication, SubmitPublication $submit): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::forUser($actor)->authorize('submit', $publication);

        $data = $request->validate([
            'expected_status' => ['required', Rule::enum(PublicationStatus::class)],
            'expected_log_id' => ['required', 'integer', 'min:1'],
            'article_manuscript_shows_publication' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $note = $data['note'] ?? null;
        $submit->handle(
            $actor,
            $publication->id,
            PublicationStatus::from((string) $data['expected_status']),
            (int) $data['expected_log_id'],
            (bool) $data['article_manuscript_shows_publication'],
            is_string($note) ? $note : null,
        );

        return redirect()->route($this->routeName($actor, 'show'), [
            'kind' => $kind,
            'publication' => $publication->id,
        ])->with('success', 'Pengajuan berhasil dikirim untuk validasi Admin.');
    }

    /**
     * @return array{label: string, kind: string, draft_url: string, create_url: string, list_url: string}
     */
    private function typeProps(PublicationType $type, string $kind, User $actor): array
    {
        return [
            'label' => $type->label(),
            'kind' => $kind,
            'draft_url' => $this->routeFor($actor, 'index', ['kind' => $kind]),
            'create_url' => $this->routeFor($actor, 'create', ['kind' => $kind]),
            'list_url' => $this->routeFor($actor, 'submitted', ['kind' => $kind]),
        ];
    }

    /**
     * @return array{id: int, reference_number: string, title: string|null, owner: string|null, creator: string, status: string, status_label: string, current_step: int, updated_at: string|null, show_url: string, continue_url: string|null, delete_url: string|null}
     */
    private function row(Publication $publication, string $kind, User $actor): array
    {
        $canContinue = Gate::forUser($actor)->allows('update', $publication);
        $canDelete = Gate::forUser($actor)->allows('deleteDraft', $publication);

        return [
            'id' => $publication->id,
            'reference_number' => $publication->reference_number,
            'title' => $publication->title,
            'owner' => $publication->owner?->name,
            'creator' => $publication->creator->name,
            'status' => $publication->status->value,
            'status_label' => $publication->status->label(),
            'current_step' => $publication->current_step,
            'updated_at' => $publication->updated_at?->format('d/m/Y H:i'),
            'show_url' => $this->routeFor($actor, 'show', ['kind' => $kind, 'publication' => $publication->id]),
            'continue_url' => $canContinue
                ? $this->routeFor($actor, $this->wizardRoute($publication), ['kind' => $kind, 'publication' => $publication->id])
                : null,
            'delete_url' => $canDelete
                ? $this->routeFor($actor, 'destroy', ['kind' => $kind, 'publication' => $publication->id])
                : null,
        ];
    }

    private function listing(Request $request, string $kind, bool $drafts): Response
    {
        $actor = $this->actor($request);
        Gate::forUser($actor)->authorize('viewAny', Publication::class);
        $type = $this->type($kind);
        $raw = $request->query('q', '');
        abort_unless(is_string($raw) && mb_strlen($raw) <= 150, 422);
        $search = trim($raw);

        $query = Publication::query()
            ->where('type', $type->value)
            ->with(['owner:id,name', 'creator:id,name']);

        if ($drafts) {
            $query->where('status', PublicationStatus::Draft->value)
                ->where(function (Builder $records) use ($actor): void {
                    $records->where('submitted_for', $actor->id)
                        ->orWhere(function (Builder $created) use ($actor): void {
                            $created->whereNull('submitted_for')
                                ->where('created_by', $actor->id);
                        });
                });
        } else {
            $query->where('status', '!=', PublicationStatus::Draft->value)
                ->where(function (Builder $records) use ($actor): void {
                    $records->where('submitted_for', $actor->id)
                        ->orWhere(function (Builder $coauthored) use ($actor): void {
                            $coauthored->whereNotNull('submitted_at')
                                ->whereHas('authors', fn (Builder $authors): Builder => $authors->where('user_id', $actor->id));
                        });
                });
        }

        if ($search !== '') {
            $query->whereLike('title', '%'.$search.'%');
        }

        $page = $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(15)->appends(['q' => $search]);

        return Inertia::render('academic/publications/index', [
            'publicationType' => $this->typeProps($type, $kind, $actor),
            'tab' => $drafts ? 'draft' : 'list',
            'success' => is_string(session('success')) ? session('success') : null,
            'filters' => ['q' => $search],
            'publications' => [
                'data' => $page->getCollection()->map(
                    fn (Publication $publication): array => $this->row($publication, $kind, $actor),
                )->all(),
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'prev_page_url' => $page->previousPageUrl(),
                'next_page_url' => $page->nextPageUrl(),
            ],
        ]);
    }

    /** @return array<int, array{id: int, name: string, role: string, identifier: string|null, account_status: string, academic_status: string|null}> */
    private function academicOptions(): array
    {
        return User::query()
            ->whereIn('role', [UserRole::Mahasiswa->value, UserRole::Dosen->value])
            ->with(['studentProfile', 'lecturerProfile'])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->filter(fn (User $user): bool => match ($user->role) {
                UserRole::Mahasiswa => $user->studentProfile !== null,
                UserRole::Dosen => $user->lecturerProfile !== null,
                UserRole::Admin => false,
            })
            ->values()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value,
                'identifier' => $user->role === UserRole::Mahasiswa
                    ? $user->studentProfile?->nim
                    : $user->lecturerProfile?->nidn,
                'account_status' => $user->account_status->label(),
                'academic_status' => $user->studentProfile?->academic_status->label(),
            ])->all();
    }

    private function fileActor(Request $request, string $kind, Publication $publication): User
    {
        $actor = $this->actor($request);
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::forUser($actor)->authorize('update', $publication);
        abort_unless($publication->current_step >= 4, 403);

        return $actor;
    }

    private function filesRedirect(User $actor, string $kind, Publication $publication, string $notice): RedirectResponse
    {
        return redirect()->route($this->routeName($actor, 'wizard.files'), [
            'kind' => $kind,
            'publication' => $publication->id,
        ])->with('publication_wizard_notice', $notice);
    }

    private function type(string $kind): PublicationType
    {
        return match ($kind) {
            'artikel' => PublicationType::Article,
            'buku' => PublicationType::Book,
            'hki' => PublicationType::Hki,
            default => abort(404),
        };
    }

    private function wizardRoute(Publication $publication): string
    {
        return match (true) {
            $publication->current_step >= 5 => 'wizard.review',
            $publication->current_step >= 4 => 'wizard.files',
            $publication->current_step >= 3 => 'wizard.authors',
            $publication->current_step >= 2 => 'wizard.metadata',
            default => 'wizard',
        };
    }

    private function routeName(User $actor, string $suffix): string
    {
        $role = match ($actor->role) {
            UserRole::Mahasiswa => 'mahasiswa',
            UserRole::Dosen => 'dosen',
            UserRole::Admin => abort(403),
        };

        return $role.'.publications.'.$suffix;
    }

    /** @param array<string, int|string> $parameters */
    private function routeFor(User $actor, string $suffix, array $parameters): string
    {
        return route($this->routeName($actor, $suffix), $parameters);
    }

    /**
     * @return array<string, string|int|null>
     */
    private function reviewMetadata(Publication $publication): array
    {
        if ($publication->type === PublicationType::Article) {
            $detail = $publication->articleDetail()->with('articleType')->firstOrNew();
            $rank = $detail->sinta_rank;

            return [
                'Jenis artikel' => $detail->articleType?->name,
                'Nama jurnal / prosiding' => $detail->journal_name,
                'Penerbit' => $detail->publisher,
                'ISSN' => $detail->issn,
                'e-ISSN' => $detail->eissn,
                'Volume' => $detail->volume,
                'Nomor terbitan' => $detail->issue,
                'Halaman' => $detail->pages,
                'DOI' => $detail->doi,
                'Tanggal publikasi' => $detail->publication_date?->format('d/m/Y'),
                'Peringkat SINTA' => $rank === null ? null : ($rank === 0 ? 'Tidak terakreditasi' : 'SINTA '.$rank),
                'Indeksasi' => $detail->exists
                    ? $detail->indexings()->orderBy('indexings.name')->get()
                        ->map(fn (Indexing $entry): string => $entry->name.($entry->is_active ? '' : ' (Nonaktif · historis)'))
                        ->implode(', ')
                    : null,
                'Catatan indeksasi lama' => $detail->indexing,
                'URL publikasi' => $detail->publication_url,
            ];
        }

        if ($publication->type === PublicationType::Book) {
            $detail = $publication->bookDetail()->with('bookType')->firstOrNew();

            return [
                'Jenis buku' => $detail->bookType?->name,
                'ISBN' => $detail->isbn,
                'e-ISBN' => $detail->eisbn,
                'Penerbit' => $detail->publisher,
                'Kota penerbit' => $detail->publisher_city,
                'Edisi' => $detail->edition,
                'Jumlah halaman' => $detail->page_count,
                'Bahasa' => $detail->language,
                'Tanggal publikasi' => $detail->publication_date?->format('d/m/Y'),
                'URL publikasi' => $detail->publication_url,
            ];
        }

        $detail = $publication->hkiDetail()->with('intellectualPropertyType')->firstOrNew();

        return [
            'Jenis HKI' => $detail->intellectualPropertyType?->name,
            'Nomor permohonan' => $detail->application_number,
            'Nomor pencatatan' => $detail->registration_number,
            'Tanggal permohonan' => $detail->application_date?->format('d/m/Y'),
            'Tanggal pencatatan' => $detail->registration_date?->format('d/m/Y'),
            'Pemegang hak' => $detail->rights_holder,
            'Instansi pencatatan' => $detail->registration_authority,
            'URL referensi' => $detail->reference_url,
        ];
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless(in_array($user->role, [UserRole::Mahasiswa, UserRole::Dosen], true), 403);

        return $user;
    }
}
