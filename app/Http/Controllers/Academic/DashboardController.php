<?php

namespace App\Http\Controllers\Academic;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const FILTERS = ['all', 'draft', 'in_review', 'revision_required', 'approved', 'rejected'];

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        abort_unless(in_array($user->role, [UserRole::Mahasiswa, UserRole::Dosen], true), 403);

        $rawFilter = $request->query('filter', 'all');
        abort_unless(is_string($rawFilter) && in_array($rawFilter, self::FILTERS, true), 422);
        $filter = $rawFilter;

        $user->loadMissing(['studentProfile', 'lecturerProfile']);

        $publications = $this->visiblePublications($user);

        $statistics = [
            'total' => (clone $publications)->count(),
            'draft' => (clone $publications)
                ->where('status', PublicationStatus::Draft->value)
                ->count(),
            'in_review' => (clone $publications)
                ->whereIn('status', [
                    PublicationStatus::Submitted->value,
                    PublicationStatus::UnderReview->value,
                ])
                ->count(),
            'revision_required' => (clone $publications)
                ->where('status', PublicationStatus::RevisionRequired->value)
                ->count(),
            'approved' => (clone $publications)
                ->where('status', PublicationStatus::Approved->value)
                ->count(),
            'rejected' => (clone $publications)
                ->where('status', PublicationStatus::Rejected->value)
                ->count(),
        ];

        $now = CarbonImmutable::now();
        $firstMonth = $now->startOfMonth()->subMonths(11);
        $monthlyTotals = (clone $publications)
            ->whereNotNull('submitted_at')
            ->whereBetween('submitted_at', [$firstMonth, $now->endOfMonth()])
            ->get(['id', 'submitted_at'])
            ->map(static fn (Publication $publication): ?string => $publication->submitted_at?->format('Y-n'))
            ->filter()
            ->countBy();

        $publicationFrequency = [
            'year' => $now->year,
            'months' => collect(range(0, 11))
                ->map(static function (int $offset) use ($firstMonth, $monthlyTotals): array {
                    $month = $firstMonth->addMonths($offset);

                    return [
                        'year' => $month->year,
                        'month' => $month->month,
                        'total' => (int) $monthlyTotals->get($month->format('Y-n'), 0),
                    ];
                })
                ->all(),
        ];

        $filteredPublications = clone $publications;

        if ($filter === 'draft') {
            $filteredPublications->where('status', PublicationStatus::Draft->value);
        } elseif ($filter === 'in_review') {
            $filteredPublications->whereIn('status', [
                PublicationStatus::Submitted->value,
                PublicationStatus::UnderReview->value,
            ]);
        } elseif ($filter === 'revision_required') {
            $filteredPublications->where('status', PublicationStatus::RevisionRequired->value);
        } elseif ($filter === 'approved') {
            $filteredPublications->where('status', PublicationStatus::Approved->value);
        } elseif ($filter === 'rejected') {
            $filteredPublications->where('status', PublicationStatus::Rejected->value);
        }

        $rolePrefix = $user->role === UserRole::Mahasiswa ? 'mahasiswa' : 'dosen';
        $page = $filteredPublications
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(6)
            ->withQueryString();

        $publicationRows = $page->getCollection()
            ->map(function (Publication $publication) use ($rolePrefix, $user): array {
                $kind = match ($publication->type) {
                    PublicationType::Article => 'artikel',
                    PublicationType::Book => 'buku',
                    PublicationType::Hki => 'hki',
                };

                $showUrl = route($rolePrefix.'.publications.show', [
                    'kind' => $kind,
                    'publication' => $publication->id,
                ]);

                $wizardRoute = match (true) {
                    $publication->current_step >= 5 => $rolePrefix.'.publications.wizard.review',
                    $publication->current_step >= 4 => $rolePrefix.'.publications.wizard.files',
                    $publication->current_step >= 3 => $rolePrefix.'.publications.wizard.authors',
                    $publication->current_step >= 2 => $rolePrefix.'.publications.wizard.metadata',
                    default => $rolePrefix.'.publications.wizard',
                };

                return [
                    'id' => $publication->id,
                    'reference_number' => $publication->reference_number,
                    'title' => $publication->title ?: 'Judul belum diisi',
                    'type' => $publication->type->value,
                    'type_label' => $publication->type->label(),
                    'status' => $publication->status->value,
                    'status_label' => $publication->status->label(),
                    'current_step' => $publication->current_step,
                    'role_label' => $publication->submitted_for === $user->id
                        || ($publication->submitted_for === null && $publication->created_by === $user->id)
                        ? 'Pemilik pengajuan'
                        : 'Penulis',
                    'updated_at' => $publication->updated_at?->toISOString(),
                    'show_url' => $showUrl,
                    'continue_url' => Gate::allows('update', $publication)
                        ? route($wizardRoute, [
                            'kind' => $kind,
                            'publication' => $publication->id,
                        ])
                        : null,
                ];
            })
            ->values()
            ->all();

        $studentProfile = $user->studentProfile;
        $lecturerProfile = $user->lecturerProfile;

        $identity = match ($user->role) {
            UserRole::Mahasiswa => [
                ['label' => 'NIM', 'value' => $studentProfile->nim ?? '—'],
                [
                    'label' => 'Angkatan',
                    'value' => $studentProfile === null
                        ? '—'
                        : (string) $studentProfile->cohort_year,
                ],
                [
                    'label' => 'Status Akademik',
                    'value' => $studentProfile?->academic_status?->label() ?? '—',
                ],
            ],
            UserRole::Dosen => [
                ['label' => 'NIDN', 'value' => $lecturerProfile->nidn ?? '—'],
                ['label' => 'NIP', 'value' => $lecturerProfile->nip ?? '—'],
            ],
            default => [],
        };

        return Inertia::render('academic/dashboard', [
            'userName' => $user->name,
            'roleLabel' => $user->role === UserRole::Dosen ? 'Dosen' : 'Mahasiswa',
            'identity' => $identity,
            'statistics' => $statistics,
            'filters' => [
                'status' => $filter,
            ],
            'dashboardUrl' => route($rolePrefix.'.dashboard'),
            'publications' => [
                'data' => $publicationRows,
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'prev_page_url' => $page->previousPageUrl(),
                'next_page_url' => $page->nextPageUrl(),
            ],
            'publicationFrequency' => $publicationFrequency,
        ]);
    }

    /**
     * Match PublicationPolicy::view() for a signed-in student or lecturer:
     * owned submissions (including their own drafts), plus submitted records
     * where the user is an internal co-author.
     *
     * @return Builder<Publication>
     */
    private function visiblePublications(User $user): Builder
    {
        return Publication::query()->where(function (Builder $query) use ($user): void {
            $query
                ->where('submitted_for', $user->id)
                ->orWhere(function (Builder $query) use ($user): void {
                    $query
                        ->whereNull('submitted_for')
                        ->where('created_by', $user->id)
                        ->where('status', PublicationStatus::Draft->value);
                })
                ->orWhere(function (Builder $query) use ($user): void {
                    $query
                        ->whereNotNull('submitted_at')
                        ->where('status', '!=', PublicationStatus::Draft->value)
                        ->whereHas(
                            'authors',
                            fn (Builder $authors): Builder => $authors->where('user_id', $user->id),
                        );
                });
        });
    }
}
