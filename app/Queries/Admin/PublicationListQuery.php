<?php

namespace App\Queries\Admin;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\Publication;
use Illuminate\Pagination\LengthAwarePaginator;

class PublicationListQuery
{
    /** @return LengthAwarePaginator<int, Publication> */
    public function paginate(PublicationType $type, bool $drafts, string $search): LengthAwarePaginator
    {
        $query = Publication::query()
            ->where('type', $type->value)
            ->with(['owner:id,name', 'creator:id,name']);

        if ($drafts) {
            $query->where('status', PublicationStatus::Draft->value);
        } else {
            $query
                ->where('status', '!=', PublicationStatus::Draft->value)
                ->orderByRaw(
                    'CASE status WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 WHEN ? THEN 4 ELSE 5 END',
                    [
                        PublicationStatus::Submitted->value,
                        PublicationStatus::UnderReview->value,
                        PublicationStatus::RevisionRequired->value,
                        PublicationStatus::Approved->value,
                        PublicationStatus::Rejected->value,
                    ],
                );
        }

        if ($search !== '') {
            $query->whereLike('title', '%'.$search.'%');
        }

        return $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(15)->appends(['q' => $search]);
    }
}
