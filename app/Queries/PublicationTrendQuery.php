<?php

namespace App\Queries;

use App\Models\Publication;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Build date-bucketed submission and approval counts for dashboard charts.
 */
class PublicationTrendQuery
{
    /**
     * @param  Builder<Publication>  $query
     * @return array{
     *     from: string,
     *     to: string,
     *     granularity: 'day'|'month',
     *     total_submissions: int,
     *     total_approved: int,
     *     buckets: list<array{key: string, label: string, submissions: int, approved: int}>
     * }
     */
    public function build(
        Builder $query,
        CarbonImmutable $from,
        CarbonImmutable $to,
    ): array {
        $daily = $from->diffInDays($to) <= 30;
        $cursor = $daily ? $from->startOfDay() : $from->startOfMonth();
        $last = $daily ? $to->startOfDay() : $to->startOfMonth();
        $format = $daily ? 'Y-m-d' : 'Y-m';

        $monthLabels = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        /** @var array<string, array{key: string, label: string, submissions: int, approved: int}> $buckets */
        $buckets = [];

        while ($cursor->lessThanOrEqualTo($last)) {
            $key = $cursor->format($format);
            $month = (int) $cursor->format('n');

            $label = $daily
                ? $cursor->format('d').' '.$monthLabels[$month]
                : $monthLabels[$month].' '.$cursor->format('Y');

            $buckets[$key] = [
                'key' => $key,
                'label' => $label,
                'submissions' => 0,
                'approved' => 0,
            ];

            $cursor = $daily ? $cursor->addDay() : $cursor->addMonth();
        }

        $records = (clone $query)
            ->where(function (Builder $publicationQuery) use ($from, $to): void {
                $publicationQuery
                    ->whereBetween('submitted_at', [$from->startOfDay(), $to->endOfDay()])
                    ->orWhereBetween('approved_at', [$from->startOfDay(), $to->endOfDay()]);
            })
            ->get(['id', 'submitted_at', 'approved_at']);

        foreach ($records as $publication) {
            $submissionKey = $this->bucketKey(
                $publication->submitted_at,
                $from,
                $to,
                $format,
            );

            if ($submissionKey !== null && isset($buckets[$submissionKey])) {
                $buckets[$submissionKey]['submissions']++;
            }

            $approvalKey = $this->bucketKey(
                $publication->approved_at,
                $from,
                $to,
                $format,
            );

            if ($approvalKey !== null && isset($buckets[$approvalKey])) {
                $buckets[$approvalKey]['approved']++;
            }
        }

        $bucketList = array_values($buckets);

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'granularity' => $daily ? 'day' : 'month',
            'total_submissions' => (int) array_sum(array_column($bucketList, 'submissions')),
            'total_approved' => (int) array_sum(array_column($bucketList, 'approved')),
            'buckets' => $bucketList,
        ];
    }

    private function bucketKey(
        ?CarbonInterface $timestamp,
        CarbonImmutable $from,
        CarbonImmutable $to,
        string $format,
    ): ?string {
        if ($timestamp === null) {
            return null;
        }

        if (
            $timestamp->lessThan($from->startOfDay())
            || $timestamp->greaterThan($to->endOfDay())
        ) {
            return null;
        }

        return $timestamp->format($format);
    }
}
