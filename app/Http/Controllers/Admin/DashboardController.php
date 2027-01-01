<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Publication;
use App\Models\User;
use App\Queries\DashboardDateRange;
use App\Queries\PublicationTrendQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardDateRange $dateRange,
        PublicationTrendQuery $publicationTrends,
    ): Response {
        [$chartFrom, $chartTo] = $dateRange->resolve($request);

        $counts = Publication::query()
            ->select('status')
            ->selectRaw('COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pendingValidation = (int) $counts->get(PublicationStatus::Submitted->value, 0)
            + (int) $counts->get(PublicationStatus::UnderReview->value, 0);

        $queue = Publication::query()
            ->with(['owner:id,name', 'creator:id,name'])
            ->whereIn('status', [
                PublicationStatus::Submitted->value,
                PublicationStatus::UnderReview->value,
            ])
            ->orderByRaw(
                'CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END',
                [
                    PublicationStatus::Submitted->value,
                    PublicationStatus::UnderReview->value,
                ],
            )
            ->orderBy('submitted_at')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(function (Publication $publication): array {
                $kind = match ($publication->type) {
                    PublicationType::Article => 'artikel',
                    PublicationType::Book => 'buku',
                    PublicationType::Hki => 'hki',
                };
                $showUrl = route('admin.publications.show', [
                    'kind' => $kind,
                    'publication' => $publication->id,
                ]);
                $canValidate = Gate::allows('validateSubmission', $publication)
                    && $publication->status->allowedTransitions() !== [];

                return [
                    'id' => $publication->id,
                    'reference_number' => $publication->reference_number,
                    'title' => $publication->title ?: 'Judul belum diisi',
                    'kind' => $kind,
                    'type_label' => $publication->type->label(),
                    'owner' => $publication->owner->name ?? $publication->creator->name,
                    'status' => $publication->status->value,
                    'status_label' => $publication->status->label(),
                    'submitted_at' => $publication->submitted_at?->format('d/m/Y H:i'),
                    'show_url' => $showUrl,
                    'review_url' => $canValidate ? $showUrl.'#validasi-admin' : null,
                    'history_url' => $showUrl.'#riwayat-status',
                ];
            })
            ->values()
            ->all();

        $publicationTrend = $publicationTrends->build(
            Publication::query(),
            $chartFrom,
            $chartTo,
        );

        return Inertia::render('admin/dashboard', [
            'statistics' => [
                'totalUsers' => User::query()->count(),
                'mahasiswa' => User::query()
                    ->where('role', UserRole::Mahasiswa->value)
                    ->count(),
                'dosen' => User::query()
                    ->where('role', UserRole::Dosen->value)
                    ->count(),
                'admin' => User::query()
                    ->where('role', UserRole::Admin->value)
                    ->count(),
            ],
            'publicationStatistics' => [
                'total' => array_sum(array_map('intval', $counts->all())),
                'draft' => (int) $counts->get(PublicationStatus::Draft->value, 0),
                'pending_validation' => $pendingValidation,
                'revision_required' => (int) $counts->get(PublicationStatus::RevisionRequired->value, 0),
                'approved' => (int) $counts->get(PublicationStatus::Approved->value, 0),
                'rejected' => (int) $counts->get(PublicationStatus::Rejected->value, 0),
            ],
            'validationQueue' => $queue,
            'publicationTrend' => $publicationTrend,
            'createUrls' => [
                'artikel' => route('admin.publications.create', ['kind' => 'artikel']),
                'buku' => route('admin.publications.create', ['kind' => 'buku']),
                'hki' => route('admin.publications.create', ['kind' => 'hki']),
            ],
            'listUrls' => [
                'artikel' => route('admin.publications.submitted', ['kind' => 'artikel']),
                'buku' => route('admin.publications.submitted', ['kind' => 'buku']),
                'hki' => route('admin.publications.submitted', ['kind' => 'hki']),
            ],
        ]);
    }
}
