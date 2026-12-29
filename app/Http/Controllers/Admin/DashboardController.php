<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $now = CarbonImmutable::now();

        // Periode 12 bulan terakhir.
        $firstMonth = $now->startOfMonth()->subMonths(11);

        $monthlyRegistrations = collect(range(0, 11))
            ->map(function (int $offset) use ($firstMonth): array {
                $month = $firstMonth->addMonths($offset);

                return [
                    'year' => $month->year,
                    'month' => $month->month,
                    'total' => User::query()
                        ->whereBetween('created_at', [
                            $month->startOfMonth(),
                            $month->endOfMonth(),
                        ])
                        ->count(),
                ];
            })
            ->values()
            ->all();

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

            'monthlyRegistrations' => $monthlyRegistrations,
        ]);
    }
}
