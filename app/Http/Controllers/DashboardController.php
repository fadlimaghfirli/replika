<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Mahasiswa;
use App\Models\Publikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $currentYearStart = now()->startOfYear();
        $currentYearEnd = now()->endOfYear();
        $monthlyPublications = array_fill(1, 12, 0);
        $isMahasiswa = $request->user()->isMahasiswa();
        $isDosen = $request->user()->isDosen();

        if ($isMahasiswa) {
            $authoredPublications = Publikasi::query()
                ->whereHas(
                    'authors',
                    fn (Builder $query) => $query->where('user_id', $request->user()->id),
                );

            $totalPublikasi = (clone $authoredPublications)->count();
            $menungguValidasi = (clone $authoredPublications)
                ->where('status_validasi', 'pending')
                ->count();
            $perluRevisi = (clone $authoredPublications)
                ->where('status_validasi', 'revisi')
                ->count();
            $publicationQuery = (clone $authoredPublications)
                ->whereBetween('created_at', [$currentYearStart, $currentYearEnd]);
            $totalPublikasiProdi = 0;
        } elseif ($isDosen) {
            $totalPublikasi = Publikasi::query()
                ->whereHas(
                    'authors',
                    fn (Builder $query) => $query
                        ->where('user_id', $request->user()->id)
                        ->where('status_klaim', 'claimed'),
                )
                ->count();
            $menungguValidasi = Author::query()
                ->where('user_id', $request->user()->id)
                ->where('status_klaim', 'pending')
                ->count();
            $perluRevisi = 0;
            $totalPublikasiProdi = Publikasi::query()->count();
            $publicationQuery = Publikasi::query()
                ->whereBetween('created_at', [$currentYearStart, $currentYearEnd]);
        } else {
            $totalPublikasi = Publikasi::query()->count();
            $menungguValidasi = Publikasi::query()
                ->where('status_validasi', 'pending')
                ->count();
            $perluRevisi = 0;
            $totalPublikasiProdi = $totalPublikasi;
            $publicationQuery = Publikasi::query()
                ->whereBetween('created_at', [$currentYearStart, $currentYearEnd]);
        }

        $publicationQuery
            ->get(['created_at'])
            ->each(function (Publikasi $publikasi) use (&$monthlyPublications): void {
                $month = (int) $publikasi->created_at->format('n');
                $monthlyPublications[$month]++;
            });

        return Inertia::render('Dashboard', [
            'isMahasiswa' => $isMahasiswa,
            'isDosen' => $isDosen,
            'totalPublikasi' => $totalPublikasi,
            'menungguValidasi' => $menungguValidasi,
            'perluRevisi' => $perluRevisi,
            'totalMahasiswa' => $isMahasiswa ? 0 : Mahasiswa::query()->count(),
            'totalPublikasiProdi' => $totalPublikasiProdi,
            'monthlyPublications' => array_values($monthlyPublications),
        ]);
    }
}
