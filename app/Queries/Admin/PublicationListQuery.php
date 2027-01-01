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
            $query->where('status', '!=', PublicationStatus::Draft->value);
        }

        if ($search !== '') {
            $query->whereLike('title', '%'.$search.'%');
        }

        return $query->orderByDesc('updated_at')->orderByDesc('id')->paginate(15)->appends(['q' => $search]);
    }
}
