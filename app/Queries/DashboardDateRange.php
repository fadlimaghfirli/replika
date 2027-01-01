<?php

namespace App\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardDateRange
{
    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function resolve(Request $request): array
    {
        $validated = $request->validate([
            'chart_from' => ['nullable', 'date_format:Y-m-d', 'required_with:chart_to'],
            'chart_to' => [
                'nullable',
                'date_format:Y-m-d',
                'required_with:chart_from',
                'after_or_equal:chart_from',
                'before_or_equal:today',
            ],
        ]);

        $today = CarbonImmutable::now()->startOfDay();

        $from = $validated['chart_from'] ?? null;
        $to = $validated['chart_to'] ?? null;

        if (is_string($from) && is_string($to)) {
            return [
                CarbonImmutable::parse($from)->startOfDay(),
                CarbonImmutable::parse($to)->startOfDay(),
            ];
        }

        return [$today->startOfMonth()->subMonths(11), $today];
    }
}
