<?php

namespace App\Actions\Publications;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class FindSimilarPublications
{
    /**
     * Admin-only advisory results; never part of the blocking submit checks.
     *
     * @return list<array{publication_id: int, title: string, publication_year: int|null, status: string, score: float}>
     */
    public function find(User $actor, Publication $publication): array
    {
        $actor = User::query()->findOrFail($actor->id);
        $publication = Publication::query()->findOrFail($publication->id);
        Gate::forUser($actor)->authorize('validateSubmission', $publication);

        $title = $this->normalizedTitle($publication->title ?? '');
        if ($title === '') {
            return [];
        }

        $authorIds = $publication->authors()->whereNotNull('user_id')->pluck('user_id')->all();
        $year = $publication->publication_year;
        if ($year === null && $authorIds === []) {
            return [];
        }

        $query = Publication::query()
            ->where('id', '!=', $publication->id)
            ->where('type', $publication->type->value)
            ->whereIn('status', ManagePublicationIdentifierClaims::RESERVING_STATUSES)
            ->whereNotNull('title')
            ->where(function (Builder $query) use ($year, $authorIds): void {
                if ($year !== null) {
                    $query->where('publication_year', $year);
                }
                if ($authorIds !== []) {
                    $query->orWhereHas('authors', fn (Builder $authors) => $authors->whereIn('user_id', $authorIds));
                }
            });

        $matches = [];
        foreach ($query->lazyById(200) as $candidate) {
            $candidateTitle = $candidate->title ?? '';
            $normalized = $this->normalizedTitle($candidateTitle);
            if ($normalized === '') {
                continue;
            }
            $score = $this->score($title, $normalized);
            if ($score < 0.8) {
                continue;
            }

            $matches[] = [
                'publication_id' => $candidate->id,
                'title' => $candidateTitle,
                'publication_year' => $candidate->publication_year,
                'status' => $candidate->status->value,
                'score' => $score,
            ];
            usort($matches, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: ($b['publication_id'] <=> $a['publication_id']));
            $matches = array_slice($matches, 0, 20);
        }

        return $matches;
    }

    private function normalizedTitle(string $title): string
    {
        $title = mb_strtolower($title, 'UTF-8');

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $title) ?? $title);
    }

    private function score(string $left, string $right): float
    {
        if ($left === $right) {
            return 1.0;
        }

        $a = array_unique(explode(' ', $left));
        $b = array_unique(explode(' ', $right));
        if (count($a) < 3 || count($b) < 3) {
            return 0.0;
        }

        return count(array_intersect($a, $b)) / count(array_unique(array_merge($a, $b)));
    }
}
