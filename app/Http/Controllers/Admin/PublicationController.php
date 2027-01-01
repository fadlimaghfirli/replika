<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Publications\CorrectApprovedPublication;
use App\Actions\Publications\CorrectApprovedPublicationFile;
use App\Actions\Publications\DeletePublicationDraft;
use App\Actions\Publications\DeletePublicationFile;
use App\Actions\Publications\ManagePublicationCatalog;
use App\Actions\Publications\ManagePublicationDraft;
use App\Actions\Publications\ManagePublicationMetadata;
use App\Actions\Publications\ManagePublicationWizard;
use App\Actions\Publications\SubmitPublication;
use App\Actions\Publications\UploadPublicationFile;
use App\Actions\Publications\ValidatePublication;
use App\Enums\PublicationFileCategory;
use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ArticleDetail;
use App\Models\ArticleType;
use App\Models\BookDetail;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\HkiDetail;
use App\Models\Indexing;
use App\Models\IntellectualPropertyType;
use App\Models\Publication;
use App\Models\PublicationActivityLog;
use App\Models\PublicationAuthor;
use App\Models\PublicationFile;
use App\Models\PublicationFileVersion;
use App\Models\PublicationStatusLog;
use App\Models\User;
use App\Queries\Admin\PublicationListQuery;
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
    public function index(Request $request, string $kind, PublicationListQuery $list): Response
    {
        return $this->listing($request, $kind, $list, true);
    }

    public function submitted(Request $request, string $kind, PublicationListQuery $list): Response
    {
        return $this->listing($request, $kind, $list, false);
    }

    public function create(string $kind): Response
    {
        Gate::authorize('create', Publication::class);
        $type = $this->type($kind);

        return Inertia::render('admin/publications/create', [
            'publicationType' => $this->typeProps($type, $kind),
        ]);
    }

    public function store(Request $request, string $kind, ManagePublicationDraft $drafts): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $publication = $drafts->create($actor, $this->type($kind));

        return redirect()->route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id]);
    }

    public function destroy(
        Request $request,
        string $kind,
        Publication $publication,
        DeletePublicationDraft $deletes
    ): RedirectResponse {
        abort_unless($publication->type === $this->type($kind), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $deletes->handle($actor, $publication->id);

        return redirect()->route('admin.publications.index', ['kind' => $kind])
            ->with('success', 'Draft berhasil dihapus. Riwayat pengajuan tetap tersimpan.');
    }

    public function show(string $kind, Publication $publication): Response
    {
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::authorize('view', $publication);
        Gate::authorize('viewActivityLogs', $publication);

        $publication->load(['owner:id,name', 'creator:id,name', 'publisher:id,name']);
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
        $activityHistory = $publication->activityLogs()->with('actor:id,name')->get()->map(
            fn (PublicationActivityLog $log): array => [
                'id' => $log->id,
                'event' => $log->event->label(),
                'actor' => $log->actor->name,
                'note' => $log->note,
                'created_at' => $log->created_at?->format('d/m/Y H:i'),
                'changes' => $log->changes,
            ],
        )->all();
        $latestStatusLogId = $publication->statusLogs()->reorder('id', 'desc')->first()?->id;
        $success = session('success');
        $validationTargets = array_values(array_filter(
            $publication->status->allowedTransitions(),
            static fn (PublicationStatus $target): bool => in_array($target, [
                PublicationStatus::UnderReview,
                PublicationStatus::RevisionRequired,
                PublicationStatus::Approved,
                PublicationStatus::Rejected,
            ], true),
        ));

        return Inertia::render('admin/publications/show', [
            'publicationType' => $this->typeProps($type, $kind),
            'success' => is_string($success) ? $success : null,
            'publication' => [
                ...$this->row($publication, $kind),
                'abstract' => $publication->abstract,
                'keywords' => $publication->keywords ?? [],
                'publication_year' => $publication->publication_year,
                'approved_at' => $publication->approved_at?->format('d/m/Y H:i'),
                'published_at' => $publication->published_at?->format('d/m/Y H:i'),
                'published_by' => $publication->publisher?->name,
                'can_edit' => Gate::allows('update', $publication),
                'wizard_url' => route(match (true) {
                    $publication->current_step >= 5 => 'admin.publications.wizard.review',
                    $publication->current_step >= 4 => 'admin.publications.wizard.files',
                    $publication->current_step >= 3 => 'admin.publications.wizard.authors',
                    $publication->current_step >= 2 => 'admin.publications.wizard.metadata',
                    default => 'admin.publications.wizard',
                }, ['kind' => $kind, 'publication' => $publication->id]),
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
            'documents' => $publication->files()->with('versions')->orderBy('id')->get()->map(fn (PublicationFile $file): array => [
                'id' => $file->id,
                'category' => $file->category->label(),
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'preview_url' => route('publications.files.preview', ['publication' => $publication->id, 'file' => $file->id]),
                'size' => $file->size,
                'current_version' => $file->current_version,
                'download_url' => route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]),
                'versions' => $file->versions->map(fn (PublicationFileVersion $version): array => [
                    'id' => $version->id,
                    'version' => $version->version,
                    'original_name' => $version->original_name,
                    'size' => $version->size,
                    'reason' => $version->reason,
                    'created_at' => $version->created_at?->format('d/m/Y H:i'),
                    'download_url' => route('publications.files.versions.download', [
                        'publication' => $publication->id,
                        'file' => $file->id,
                        'version' => $version->id,
                    ]),
                ])->all(),
            ])->all(),
            'history' => $history,
            'activityHistory' => $activityHistory,
            'workflow' => [
                'expected_status' => $publication->status->value,
                'expected_log_id' => $latestStatusLogId,
                'validation_targets' => array_map(static fn (PublicationStatus $target): array => [
                    'value' => $target->value,
                    'label' => $target->label(),
                ], $validationTargets),
                'can_validate' => Gate::allows('validateSubmission', $publication) && $validationTargets !== [],
                'validate_url' => route('admin.publications.validate', ['kind' => $kind, 'publication' => $publication->id]),
                'can_publish' => Gate::allows('publishToCatalog', $publication),
                'can_unpublish' => Gate::allows('unpublishFromCatalog', $publication),
                'can_correct' => Gate::allows('correctApproved', $publication),
                'publish_url' => route('admin.publications.catalog.publish', ['kind' => $kind, 'publication' => $publication->id]),
                'unpublish_url' => route('admin.publications.catalog.unpublish', ['kind' => $kind, 'publication' => $publication->id]),
                'correction_url' => route('admin.publications.correction', ['kind' => $kind, 'publication' => $publication->id]),
            ],
        ]);
    }

    public function correction(string $kind, Publication $publication): Response
    {
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::authorize('correctApproved', $publication);

        $publication->load(['owner:id,name', 'creator:id,name']);
        $fieldIds = $publication->fieldsOfStudy()->pluck('fields_of_study.id')->map(static fn ($id): int => (int) $id)->all();
        $fields = FieldOfStudy::query()
            ->where('is_active', true)
            ->orWhereIn('id', $fieldIds)
            ->orderBy('name')
            ->get(['id', 'name', 'is_active'])
            ->map(static fn (FieldOfStudy $field): array => [
                'id' => $field->id,
                'name' => $field->name,
                'is_active' => $field->is_active,
            ])->all();

        $detail = match ($type) {
            PublicationType::Article => $publication->articleDetail()->firstOrNew(),
            PublicationType::Book => $publication->bookDetail()->firstOrNew(),
            PublicationType::Hki => $publication->hkiDetail()->firstOrNew(),
        };

        $metadata = [];
        $categoryOptions = [];
        $indexingOptions = [];
        if ($detail instanceof ArticleDetail) {
            $indexingIds = $detail->exists ? $detail->indexings()->pluck('indexings.id')->map(static fn ($id): int => (int) $id)->all() : [];
            $metadata = [
                'article_type_id' => $detail->article_type_id,
                'journal_name' => $detail->journal_name,
                'publisher' => $detail->publisher,
                'issn' => $detail->issn,
                'eissn' => $detail->eissn,
                'volume' => $detail->volume,
                'issue' => $detail->issue,
                'pages' => $detail->pages,
                'doi' => $detail->doi,
                'publication_date' => $detail->publication_date?->format('Y-m-d'),
                'sinta_rank' => $detail->sinta_rank,
                'publication_url' => $detail->publication_url,
                'indexing_ids' => $indexingIds,
            ];
            $categoryOptions = ArticleType::query()->where('is_active', true)->orWhere('id', $detail->article_type_id)->orderBy('name')->get(['id', 'name', 'is_active'])->map(static fn (ArticleType $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'is_active' => $option->is_active,
            ])->all();
            $indexingOptions = Indexing::query()->where('is_active', true)->orWhereIn('id', $indexingIds)->orderBy('name')->get(['id', 'name', 'is_active'])->map(static fn (Indexing $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'is_active' => $option->is_active,
            ])->all();
        } elseif ($detail instanceof BookDetail) {
            $metadata = [
                'book_type_id' => $detail->book_type_id,
                'isbn' => $detail->isbn,
                'eisbn' => $detail->eisbn,
                'publisher' => $detail->publisher,
                'publisher_city' => $detail->publisher_city,
                'edition' => $detail->edition,
                'page_count' => $detail->page_count,
                'language' => $detail->language,
                'publication_date' => $detail->publication_date?->format('Y-m-d'),
                'publication_url' => $detail->publication_url,
            ];
            $categoryOptions = BookType::query()->where('is_active', true)->orWhere('id', $detail->book_type_id)->orderBy('name')->get(['id', 'name', 'is_active'])->map(static fn (BookType $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'is_active' => $option->is_active,
            ])->all();
        } elseif ($detail instanceof HkiDetail) {
            $metadata = [
                'intellectual_property_type_id' => $detail->intellectual_property_type_id,
                'application_number' => $detail->application_number,
                'registration_number' => $detail->registration_number,
                'application_date' => $detail->application_date?->format('Y-m-d'),
                'registration_date' => $detail->registration_date?->format('Y-m-d'),
                'rights_holder' => $detail->rights_holder,
                'registration_authority' => $detail->registration_authority,
                'reference_url' => $detail->reference_url,
            ];
            $categoryOptions = IntellectualPropertyType::query()->where('is_active', true)->orWhere('id', $detail->intellectual_property_type_id)->orderBy('name')->get(['id', 'name', 'is_active'])->map(static fn (IntellectualPropertyType $option): array => [
                'id' => $option->id,
                'name' => $option->name,
                'is_active' => $option->is_active,
            ])->all();
        }

        $latestStatusLogId = $publication->statusLogs()->reorder('id', 'desc')->value('id');
        abort_if($latestStatusLogId === null, 409, 'Riwayat status persetujuan tidak tersedia.');
        $latestActivityLogId = $publication->activityLogs()->reorder('id', 'desc')->value('id');
        $documents = $publication->files()->with(['versions.uploader:id,name', 'versions.replacer:id,name'])->orderBy('id')->get()->map(fn (PublicationFile $file): array => [
            'id' => $file->id,
            'category' => $file->category->label(),
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'preview_url' => route('publications.files.preview', ['publication' => $publication->id, 'file' => $file->id]),
            'size' => $file->size,
            'current_version' => $file->current_version,
            'mime_types' => $file->category->allowedMimeTypes(),
            'download_url' => route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]),
            'correct_url' => route('admin.publications.files.correct', ['kind' => $kind, 'publication' => $publication->id, 'file' => $file->id]),
            'versions' => $file->versions->map(fn (PublicationFileVersion $version): array => [
                'id' => $version->id,
                'version' => $version->version,
                'original_name' => $version->original_name,
                'size' => $version->size,
                'reason' => $version->reason,
                'uploader' => $version->uploader->name,
                'replacer' => $version->replacer->name,
                'created_at' => $version->created_at?->format('d/m/Y H:i'),
                'download_url' => route('publications.files.versions.download', ['publication' => $publication->id, 'file' => $file->id, 'version' => $version->id]),
            ])->all(),
        ])->all();

        return Inertia::render('admin/publications/correction', [
            'success' => is_string(session('success')) ? session('success') : null,
            'publicationType' => $this->typeProps($type, $kind),
            'publication' => [
                ...$this->row($publication, $kind),
                'abstract' => $publication->abstract,
                'keywords' => $publication->keywords ?? [],
                'publication_year' => $publication->publication_year,
                'submitted_for' => $publication->submitted_for,
                'field_of_study_ids' => $fieldIds,
            ],
            'information' => [
                'title' => $publication->title,
                'abstract' => $publication->abstract,
                'keywords' => $publication->keywords ?? [],
                'publication_year' => $publication->publication_year,
                'submitted_for' => $publication->submitted_for,
                'field_of_study_ids' => $fieldIds,
            ],
            'metadata' => $metadata,
            'authors' => $publication->authors()->get()->map(fn (PublicationAuthor $author): array => [
                'id' => $author->id,
                'user_id' => $author->user_id,
                'name' => $author->name,
                'affiliation' => $author->affiliation,
                'is_corresponding' => $author->is_corresponding,
            ])->all(),
            'ownerOptions' => $this->academicOptions(),
            'fieldOptions' => $fields,
            'categoryOptions' => $categoryOptions,
            'indexingOptions' => $indexingOptions,
            'documents' => $documents,
            'expectedLogId' => (int) $latestStatusLogId,
            'expectedActivityLogId' => $latestActivityLogId === null ? null : (int) $latestActivityLogId,
            'authorConsentRequired' => $publication->authors()->count() > 1,
            'saveUrl' => route('admin.publications.correct', ['kind' => $kind, 'publication' => $publication->id]),
            'returnUrl' => route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id]),
        ]);
    }

    public function correct(Request $request, string $kind, Publication $publication, CorrectApprovedPublication $corrections): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('correctApproved', $publication);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $validated = $request->validate([
            'expected_log_id' => ['required', 'integer', 'min:1'],
            'expected_activity_log_id' => ['nullable', 'integer', 'min:1'],
            'sections' => ['required', 'array', 'min:1'],
            'note' => ['required', 'string', 'max:5000'],
            'author_consent_confirmed' => ['sometimes', 'boolean'],
        ]);

        $sections = $validated['sections'];
        $note = $validated['note'];
        abort_unless(is_array($sections) && is_string($note), 422);

        $corrections->handle(
            $actor,
            $publication->id,
            (int) $validated['expected_log_id'],
            isset($validated['expected_activity_log_id']) ? (int) $validated['expected_activity_log_id'] : null,
            $sections,
            $note,
            $request->boolean('author_consent_confirmed'),
        );

        return redirect()->route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id])
            ->with('success', 'Koreksi data publikasi berhasil disimpan. Publikasi disembunyikan dari katalog dan perlu diterbitkan kembali secara terpisah.');
    }

    public function correctFile(Request $request, string $kind, Publication $publication, int $file, CorrectApprovedPublicationFile $corrections): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('correctApproved', $publication);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $validated = $request->validate([
            'expected_log_id' => ['required', 'integer', 'min:1'],
            'expected_activity_log_id' => ['nullable', 'integer', 'min:1'],
            'file' => ['required', 'file'],
            'note' => ['required', 'string', 'max:5000'],
            'author_consent_confirmed' => ['sometimes', 'boolean'],
        ]);
        $upload = $request->file('file');
        abort_unless($upload instanceof UploadedFile, 422);

        $note = $validated['note'];
        abort_unless(is_string($note), 422);

        $corrections->handle(
            $actor,
            $publication->id,
            $file,
            (int) $validated['expected_log_id'],
            isset($validated['expected_activity_log_id']) ? (int) $validated['expected_activity_log_id'] : null,
            $upload,
            $note,
            $request->boolean('author_consent_confirmed'),
        );

        return redirect()->route('admin.publications.correction', ['kind' => $kind, 'publication' => $publication->id])
            ->with('success', 'Dokumen berhasil dikoreksi. Versi sebelumnya tetap tersimpan dalam arsip.');
    }

    public function wizard(Request $request, string $kind, Publication $publication): Response
    {
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::authorize('update', $publication);
        $publication->load(['owner:id,name', 'creator:id,name']);

        $selectedFields = $publication->fieldsOfStudy()->get()->map(fn (FieldOfStudy $field): int => $field->id)->all();
        $fields = FieldOfStudy::query()->ordered()->get()
            ->filter(fn (FieldOfStudy $field): bool => $field->is_active || in_array($field->id, $selectedFields, true))
            ->values()->map(fn (FieldOfStudy $field): array => [
                'id' => $field->id,
                'name' => $field->name,
                'is_active' => $field->is_active,
            ])->all();

        $owners = $this->academicOptions();

        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('admin/publications/wizard', [
            'publicationType' => $this->typeProps($type, $kind),
            'publication' => $this->row($publication, $kind),
            'information' => [
                'title' => $publication->title,
                'abstract' => $publication->abstract,
                'keywords' => $publication->keywords ?? [],
                'publication_year' => $publication->publication_year,
                'submitted_for' => $publication->submitted_for,
                'field_of_study_ids' => $selectedFields,
            ],
            'ownerOptions' => $owners,
            'fieldOptions' => $fields,
            'currentYear' => now()->year,
            'saveUrl' => route('admin.publications.wizard.information', ['kind' => $kind, 'publication' => $publication->id]),
            'notice' => is_string($notice) ? $notice : null,
        ]);
    }

    public function saveInformation(Request $request, string $kind, Publication $publication, ManagePublicationDraft $drafts): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('update', $publication);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $request->validate(['advance' => ['required', 'boolean']]);
        $advance = $request->boolean('advance');

        $drafts->saveInformation($actor, $publication->id, $request->only([
            'title', 'abstract', 'keywords', 'publication_year', 'submitted_for', 'field_of_study_ids',
        ]), $advance);

        return redirect()->route($advance ? 'admin.publications.wizard.metadata' : 'admin.publications.wizard', ['kind' => $kind, 'publication' => $publication->id])
            ->with('publication_wizard_notice', $advance
                ? 'Informasi umum berhasil disimpan. Silakan lengkapi metadata publikasi.'
                : 'Informasi umum berhasil disimpan.');
    }

    public function metadata(Request $request, string $kind, Publication $publication): Response|RedirectResponse
    {
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::authorize('update', $publication);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];
        if ($publication->current_step < 2) {
            return redirect()->route('admin.publications.wizard', $parameters);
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
            $ids = $detail->exists ? $detail->indexings()->orderBy('indexings.id')->get()->map(fn (Indexing $entry): int => $entry->id)->all() : [];
            $metadata['indexing_ids'] = $ids;
            $legacyIndexing = $detail->indexing;
            $indexingOptions = Indexing::query()->ordered()->get()
                ->filter(fn (Indexing $entry): bool => $entry->is_active || in_array($entry->id, $ids, true))
                ->values()->map(fn (Indexing $entry): array => [
                    'id' => $entry->id, 'name' => $entry->name, 'is_active' => $entry->is_active,
                ])->all();
        }
        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('admin/publications/metadata', [
            'publicationType' => $this->typeProps($type, $kind),
            'publication' => $this->row($publication, $kind),
            'metadata' => $metadata,
            'categoryOptions' => $options,
            'indexingOptions' => $indexingOptions,
            'legacyIndexing' => $legacyIndexing,
            'publicationYear' => $publication->publication_year,
            'today' => now()->toDateString(),
            'informationUrl' => route('admin.publications.wizard', $parameters),
            'saveUrl' => route('admin.publications.wizard.metadata.save', $parameters),
            'notice' => is_string($notice) ? $notice : null,
        ]);
    }

    public function saveMetadata(Request $request, string $kind, Publication $publication, ManagePublicationMetadata $metadata): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('update', $publication);
        abort_unless($publication->current_step >= 2, 403);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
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

        return redirect()->route($advance ? 'admin.publications.wizard.authors' : 'admin.publications.wizard.metadata', ['kind' => $kind, 'publication' => $publication->id])
            ->with('publication_wizard_notice', $advance
                ? 'Metadata berhasil disimpan. Silakan lengkapi daftar penulis.'
                : 'Metadata berhasil disimpan.');
    }

    public function authors(Request $request, string $kind, Publication $publication): Response|RedirectResponse
    {
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::authorize('update', $publication);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];
        if ($publication->current_step < 3) {
            return redirect()->route($publication->current_step < 2 ? 'admin.publications.wizard' : 'admin.publications.wizard.metadata', $parameters);
        }

        $publication->load(['owner:id,name', 'creator:id,name']);
        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('admin/publications/authors', [
            'publicationType' => $this->typeProps($type, $kind),
            'publication' => $this->row($publication, $kind),
            'submittedFor' => $publication->submitted_for,
            'authors' => $publication->authors()->get()->map(fn (PublicationAuthor $author): array => [
                'id' => $author->id,
                'user_id' => $author->user_id,
                'name' => $author->name,
                'affiliation' => $author->affiliation,
                'is_corresponding' => $author->is_corresponding,
            ])->all(),
            'ownerOptions' => $this->academicOptions(),
            'metadataUrl' => route('admin.publications.wizard.metadata', $parameters),
            'saveUrl' => route('admin.publications.wizard.authors.save', $parameters),
            'notice' => is_string($notice) ? $notice : null,
        ]);
    }

    public function saveAuthors(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('update', $publication);
        abort_unless($publication->current_step >= 3, 403);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $request->validate(['advance' => ['required', 'boolean']]);
        $advance = $request->boolean('advance');

        $wizard->saveAuthors($actor, $publication->id, $request->only(['submitted_for', 'authors']), $advance);

        return redirect()->route($advance ? 'admin.publications.wizard.files' : 'admin.publications.wizard.authors', ['kind' => $kind, 'publication' => $publication->id])
            ->with('publication_wizard_notice', $advance
                ? 'Kepenulisan berhasil disimpan. Silakan lengkapi dokumen publikasi.'
                : 'Kepenulisan berhasil disimpan.');
    }

    public function files(Request $request, string $kind, Publication $publication): Response|RedirectResponse
    {
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::authorize('update', $publication);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];
        if ($publication->current_step < 4) {
            return redirect()->route(match ($publication->current_step) {
                1 => 'admin.publications.wizard',
                2 => 'admin.publications.wizard.metadata',
                default => 'admin.publications.wizard.authors',
            }, $parameters);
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
            'preview_url' => route('publications.files.preview', ['publication' => $publication->id, 'file' => $file->id]),
            'size' => $file->size,
            'created_at' => $file->created_at?->format('d/m/Y H:i'),
            'download_url' => route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]),
            'replace_url' => route('admin.publications.wizard.files.replace', [...$parameters, 'file' => $file->id]),
            'delete_url' => route('admin.publications.wizard.files.delete', [...$parameters, 'file' => $file->id]),
        ])->all();
        $notice = $request->session()->get('publication_wizard_notice');

        return Inertia::render('admin/publications/files', [
            'publicationType' => $this->typeProps($type, $kind),
            'publication' => $this->row($publication, $kind),
            'documents' => $documents,
            'categories' => $categories,
            'maxFiles' => UploadPublicationFile::MAX_FILES,
            'maxTotalBytes' => UploadPublicationFile::MAX_TOTAL_BYTES,
            'authorsUrl' => route('admin.publications.wizard.authors', $parameters),
            'uploadUrl' => route('admin.publications.wizard.files.upload', $parameters),
            'advanceUrl' => route('admin.publications.wizard.files.advance', $parameters),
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

        return $this->filesRedirect($kind, $publication, 'Dokumen berhasil diunggah dan tersimpan sebagai draft.');
    }

    public function replaceFile(Request $request, string $kind, Publication $publication, int $file, UploadPublicationFile $uploads): RedirectResponse
    {
        $actor = $this->fileActor($request, $kind, $publication);
        $request->validate(['file' => ['required', 'file']]);
        $upload = $request->file('file');
        abort_unless($upload instanceof UploadedFile, 422);
        $uploads->replace($actor, $publication->id, $file, $upload);

        return $this->filesRedirect($kind, $publication, 'Dokumen berhasil diganti.');
    }

    public function deleteFile(Request $request, string $kind, Publication $publication, int $file, DeletePublicationFile $deletes): RedirectResponse
    {
        $actor = $this->fileActor($request, $kind, $publication);
        $deletes->delete($actor, $publication->id, $file);

        return $this->filesRedirect($kind, $publication, 'Dokumen berhasil dihapus.');
    }

    public function advanceFiles(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): RedirectResponse
    {
        $actor = $this->fileActor($request, $kind, $publication);
        $request->validate(['article_manuscript_shows_publication' => ['required', 'boolean']]);
        $wizard->advanceFromFiles($actor, $publication->id, $publication->type === PublicationType::Article && $request->boolean('article_manuscript_shows_publication'));

        return redirect()->route('admin.publications.wizard.review', ['kind' => $kind, 'publication' => $publication->id])
            ->with('publication_wizard_notice', 'Dokumen lengkap. Silakan periksa kembali seluruh pengajuan.');
    }

    public function review(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): Response|RedirectResponse
    {
        $type = $this->type($kind);
        abort_unless($publication->type === $type, 404);
        Gate::authorize('update', $publication);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $parameters = ['kind' => $kind, 'publication' => $publication->id];
        if ($publication->current_step < 5) {
            return redirect()->route(match ($publication->current_step) {
                1 => 'admin.publications.wizard',
                2 => 'admin.publications.wizard.metadata',
                3 => 'admin.publications.wizard.authors',
                default => 'admin.publications.wizard.files',
            }, $parameters);
        }

        // The declaration is only a preview input; it is not stored as evidence.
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
                'publicationType' => $this->typeProps($type, $kind),
                'publication' => $this->row($publication, $kind),
                'submitUrl' => route('admin.publications.submit', $parameters),
                'expectedStatus' => $publication->status->value,
                'expectedLogId' => (int) $latestStatusLogId,
                'canSubmit' => $latestStatusLogId !== null
                    && $publication->status->canTransitionTo(PublicationStatus::Submitted)
                    && Gate::forUser($actor)->allows('submit', $publication),
                'information' => [
                    'Judul publikasi' => $publication->title,
                    'Abstrak / Deskripsi' => $publication->abstract,
                    'Kata kunci' => implode(', ', $publication->keywords ?? []),
                    'Tahun publikasi' => $publication->publication_year,
                    'Pemilik pengajuan' => $publication->owner?->name,
                    'Bidang keilmuan' => $publication->fieldsOfStudy()->get()->map(fn (FieldOfStudy $field): string => $field->name.($field->is_active ? '' : ' (Nonaktif · historis)'))->implode(', '),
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
                    'preview_url' => route('publications.files.preview', ['publication' => $publication->id, 'file' => $file->id]),
                    'size' => $file->size,
                    'download_url' => route('publications.files.download', ['publication' => $publication->id, 'file' => $file->id]),
                ])->all(),
                'review' => $snapshot,
                'consent' => [
                    'recorded_by' => $publication->consentRecorder?->name,
                    'recorded_at' => $publication->author_consent_confirmed_at?->format('d/m/Y H:i'),
                ],
                'articleManuscriptShowsPublication' => $showsPublication,
                'editUrls' => [
                    route('admin.publications.wizard', $parameters),
                    route('admin.publications.wizard.metadata', $parameters),
                    route('admin.publications.wizard.authors', $parameters),
                    route('admin.publications.wizard.files', $parameters),
                ],
                'saveUrl' => route('admin.publications.wizard.review.save', $parameters),
                'notice' => is_string($notice) ? $notice : null,
            ];
        }, 3);

        return Inertia::render('admin/publications/review', $props);
    }

    public function saveReview(Request $request, string $kind, Publication $publication, ManagePublicationWizard $wizard): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('update', $publication);
        abort_unless($publication->current_step >= 5, 403);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $request->validate([
            'confirmed' => ['required', 'boolean'],
            'article_manuscript_shows_publication' => ['required', 'boolean'],
        ]);
        $wizard->saveReview($actor, $publication->id, $request->boolean('confirmed'));
        $parameters = ['kind' => $kind, 'publication' => $publication->id];
        if ($publication->type === PublicationType::Article && $request->boolean('article_manuscript_shows_publication')) {
            $parameters['article_manuscript_shows_publication'] = '1';
        }

        return redirect()->route('admin.publications.wizard.review', $parameters)
            ->with('publication_wizard_notice', 'Review draft berhasil disimpan. Kelengkapan diperiksa kembali; pengajuan belum dikirim.');
    }

    public function submit(Request $request, string $kind, Publication $publication, SubmitPublication $submit): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('submit', $publication);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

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

        return redirect()->route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id])
            ->with('success', 'Pengajuan berhasil dikirim untuk validasi Admin.');
    }

    public function validateStatus(Request $request, string $kind, Publication $publication, ValidatePublication $validation): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('validateSubmission', $publication);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $data = $request->validate([
            'expected_status' => ['required', Rule::enum(PublicationStatus::class)],
            'expected_log_id' => ['required', 'integer', 'min:1'],
            'target_status' => ['required', Rule::enum(PublicationStatus::class)],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $note = $data['note'] ?? null;
        $publication = $validation->handle(
            $actor,
            $publication->id,
            PublicationStatus::from((string) $data['expected_status']),
            (int) $data['expected_log_id'],
            PublicationStatus::from((string) $data['target_status']),
            is_string($note) ? $note : null,
        );

        return redirect()->route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id])
            ->with('success', 'Status publikasi berhasil diperbarui.');
    }

    public function publishCatalog(Request $request, string $kind, Publication $publication, ManagePublicationCatalog $catalog): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:5000']]);
        $note = $data['note'] ?? null;

        $catalog->publish($actor, $publication->id, is_string($note) ? $note : null);

        return redirect()->route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id])
            ->with('success', 'Publikasi berhasil diterbitkan ke katalog.');
    }

    public function unpublishCatalog(Request $request, string $kind, Publication $publication, ManagePublicationCatalog $catalog): RedirectResponse
    {
        abort_unless($publication->type === $this->type($kind), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:5000']]);
        $note = $data['note'] ?? null;

        $catalog->unpublish($actor, $publication->id, is_string($note) ? $note : null);

        return redirect()->route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id])
            ->with('success', 'Publikasi berhasil disembunyikan dari katalog.');
    }

    /** @return array<string, string|int|null> */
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
                'Indeksasi' => $detail->exists ? $detail->indexings()->orderBy('indexings.name')->get()->map(fn (Indexing $entry): string => $entry->name.($entry->is_active ? '' : ' (Nonaktif · historis)'))->implode(', ') : null,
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

    private function fileActor(Request $request, string $kind, Publication $publication): User
    {
        abort_unless($publication->type === $this->type($kind), 404);
        Gate::authorize('update', $publication);
        abort_unless($publication->current_step >= 4, 403);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        return $actor;
    }

    private function filesRedirect(string $kind, Publication $publication, string $notice): RedirectResponse
    {
        return redirect()->route('admin.publications.wizard.files', ['kind' => $kind, 'publication' => $publication->id])
            ->with('publication_wizard_notice', $notice);
    }

    /** @return array<int, array{id: int, name: string, role: string, identifier: string|null, account_status: string, academic_status: string|null}> */
    private function academicOptions(): array
    {
        return User::query()->whereIn('role', [UserRole::Mahasiswa->value, UserRole::Dosen->value])
            ->with(['studentProfile', 'lecturerProfile'])->orderBy('name')->orderBy('id')->get()
            ->filter(fn (User $user): bool => match ($user->role) {
                UserRole::Mahasiswa => $user->studentProfile !== null,
                UserRole::Dosen => $user->lecturerProfile !== null,
                UserRole::Admin => false,
            })->values()->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value,
                'identifier' => $user->role === UserRole::Mahasiswa ? $user->studentProfile?->nim : $user->lecturerProfile?->nidn,
                'account_status' => $user->account_status->label(),
                'academic_status' => $user->studentProfile?->academic_status->label(),
            ])->all();
    }

    private function listing(Request $request, string $kind, PublicationListQuery $list, bool $drafts): Response
    {
        Gate::authorize('viewAny', Publication::class);
        $type = $this->type($kind);
        $raw = $request->query('q', '');
        abort_unless(is_string($raw) && mb_strlen($raw) <= 150, 422);
        $search = trim($raw);
        $page = $list->paginate($type, $drafts, $search);

        return Inertia::render('admin/publications/index', [
            'publicationType' => $this->typeProps($type, $kind),
            'tab' => $drafts ? 'draft' : 'list',
            'filters' => ['q' => $search],
            'queueSummary' => $drafts ? null : $this->queueSummary($type),
            'publications' => [
                'data' => $page->getCollection()->map(fn (Publication $publication): array => $this->row($publication, $kind))->all(),
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'prev_page_url' => $page->previousPageUrl(),
                'next_page_url' => $page->nextPageUrl(),
            ],
        ]);
    }

    /**
     * @return array{total: int, pending_review: int, revision_required: int, approved: int, rejected: int}
     */
    private function queueSummary(PublicationType $type): array
    {
        $counts = Publication::query()
            ->where('type', $type->value)
            ->where('status', '!=', PublicationStatus::Draft->value)
            ->select('status')
            ->selectRaw('COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pendingReview = (int) $counts->get(PublicationStatus::Submitted->value, 0)
            + (int) $counts->get(PublicationStatus::UnderReview->value, 0);
        $revisionRequired = (int) $counts->get(PublicationStatus::RevisionRequired->value, 0);
        $approved = (int) $counts->get(PublicationStatus::Approved->value, 0);
        $rejected = (int) $counts->get(PublicationStatus::Rejected->value, 0);

        return [
            'total' => $pendingReview + $revisionRequired + $approved + $rejected,
            'pending_review' => $pendingReview,
            'revision_required' => $revisionRequired,
            'approved' => $approved,
            'rejected' => $rejected,
        ];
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

    /** @return array{label: string, kind: string, draft_url: string, create_url: string, list_url: string} */
    private function typeProps(PublicationType $type, string $kind): array
    {
        return [
            'label' => $type->label(),
            'kind' => $kind,
            'draft_url' => route('admin.publications.index', ['kind' => $kind]),
            'create_url' => route('admin.publications.create', ['kind' => $kind]),
            'list_url' => route('admin.publications.submitted', ['kind' => $kind]),
        ];
    }

    /**
     * @return array{
     *     id: int,
     *     reference_number: string,
     *     title: string|null,
     *     owner: string|null,
     *     creator: string,
     *     status: string,
     *     status_label: string,
     *     current_step: int,
     *     updated_at: string|null,
     *     show_url: string,
     *     continue_url: string|null,
     *     delete_url: string|null,
     *     review_url: string|null,
     *     history_url: string,
     *     correction_url: string|null,
     *     can_validate: bool,
     *     can_correct: bool
     * }
     */
    private function row(Publication $publication, string $kind): array
    {
        $canContinue = Gate::allows('update', $publication);
        $canDelete = Gate::allows('deleteDraft', $publication);
        $validationTargets = array_filter(
            $publication->status->allowedTransitions(),
            static fn (PublicationStatus $target): bool => in_array($target, [
                PublicationStatus::UnderReview,
                PublicationStatus::RevisionRequired,
                PublicationStatus::Approved,
                PublicationStatus::Rejected,
            ], true),
        );
        $canValidate = Gate::allows('validateSubmission', $publication) && $validationTargets !== [];
        $canCorrect = Gate::allows('correctApproved', $publication);
        $showUrl = route('admin.publications.show', ['kind' => $kind, 'publication' => $publication->id]);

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
            'show_url' => $showUrl,
            'continue_url' => $canContinue
                ? route($this->wizardRoute($publication), ['kind' => $kind, 'publication' => $publication->id])
                : null,
            'delete_url' => $canDelete
                ? route('admin.publications.destroy', ['kind' => $kind, 'publication' => $publication->id])
                : null,
            'review_url' => $canValidate ? $showUrl.'#validasi-admin' : null,
            'history_url' => $showUrl.'#riwayat-status',
            'correction_url' => $canCorrect
                ? route('admin.publications.correction', ['kind' => $kind, 'publication' => $publication->id])
                : null,
            'can_validate' => $canValidate,
            'can_correct' => $canCorrect,
        ];
    }

    private function wizardRoute(Publication $publication): string
    {
        return match (true) {
            $publication->current_step >= 5 => 'admin.publications.wizard.review',
            $publication->current_step >= 4 => 'admin.publications.wizard.files',
            $publication->current_step >= 3 => 'admin.publications.wizard.authors',
            $publication->current_step >= 2 => 'admin.publications.wizard.metadata',
            default => 'admin.publications.wizard',
        };
    }
}
