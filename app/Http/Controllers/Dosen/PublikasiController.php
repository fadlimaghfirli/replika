<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\JenisPublikasi;
use App\Models\Publikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = (string) $request->query('tab', 'saya');

        if (! in_array($tab, ['saya', 'semua'], true)) {
            $tab = 'saya';
        }

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'bidang_ilmu_id' => (string) $request->query('bidang_ilmu_id', ''),
            'jenis_publikasi_id' => (string) $request->query('jenis_publikasi_id', ''),
            'tahun_terbit' => (string) $request->query('tahun_terbit', ''),
        ];

        $query = Publikasi::query()
            ->with([
                'bidangIlmu:id,nama_bidang',
                'jenisPublikasi:id,nama_jenis',
                'authors.user:id,name,role',
            ])
            ->when(
                $tab === 'saya',
                fn (Builder $publicationQuery) => $publicationQuery->whereHas(
                    'authors',
                    fn (Builder $authorQuery) => $authorQuery
                        ->where('user_id', $request->user()->id)
                        ->where('status_klaim', 'claimed'),
                ),
                fn (Builder $publicationQuery) => $publicationQuery
                    ->where('status_validasi', 'approved'),
            );

        $this->applyFilters($query, $filters);

        $publikasis = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $publikasis->through(fn (Publikasi $publikasi): array => [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'tahun_terbit' => $publikasi->tahun_terbit,
            'status_validasi' => $publikasi->status_validasi,
            'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
            'jenis_publikasi' => $publikasi->jenisPublikasi->nama_jenis,
            'authors' => $publikasi->authors
                ->sortBy('urutan_author')
                ->map(fn (Author $author): array => [
                    'name' => $author->user->name,
                    'status_klaim' => $author->status_klaim,
                ])
                ->values(),
        ]);

        $authorBaseQuery = Author::query()->where('user_id', $request->user()->id);

        return Inertia::render('Dosen/Publikasi/Index', [
            'publikasis' => $publikasis,
            'tab' => $tab,
            'filters' => $filters,
            'summary' => [
                'claimed' => (clone $authorBaseQuery)->where('status_klaim', 'claimed')->count(),
                'pending' => (clone $authorBaseQuery)->where('status_klaim', 'pending')->count(),
                'approved' => Publikasi::query()->where('status_validasi', 'approved')->count(),
            ],
            'bidangIlmus' => BidangIlmu::query()->orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'jenisPublikasis' => JenisPublikasi::query()->orderBy('nama_jenis')->get(['id', 'nama_jenis']),
            'tahunTerbit' => Publikasi::query()
                ->where('status_validasi', 'approved')
                ->distinct()
                ->orderByDesc('tahun_terbit')
                ->pluck('tahun_terbit'),
        ]);
    }

    public function show(Request $request, Publikasi $publikasi): Response
    {
        abort_unless(
            $publikasi->status_validasi === 'approved'
                || $publikasi->authors()
                    ->where('user_id', $request->user()->id)
                    ->where('status_klaim', 'claimed')
                    ->exists(),
            403,
        );

        $publikasi->load([
            'bidangIlmu:id,nama_bidang',
            'jenisPublikasi:id,nama_jenis',
            'penerbitJurnal:id,nama_jurnal,akreditasi,institusi',
            'authors.user:id,name,role',
            'authors.user.mahasiswa:user_id,nim',
            'authors.user.dosen:user_id,nidn',
            'dokumenPublikasis:id,publikasi_id,nama_file,tipe_dokumen',
        ]);

        return Inertia::render('Dosen/Publikasi/Show', [
            'publikasi' => [
                'id' => $publikasi->id,
                'judul' => $publikasi->judul,
                'abstrak' => $publikasi->abstrak,
                'kata_kunci' => $publikasi->kata_kunci,
                'tahun_terbit' => $publikasi->tahun_terbit,
                'doi' => $publikasi->doi,
                'url_publikasi' => $publikasi->url_publikasi,
                'status_validasi' => $publikasi->status_validasi,
                'catatan' => $publikasi->catatan,
                'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
                'jenis_publikasi' => $publikasi->jenisPublikasi->nama_jenis,
                'penerbit_jurnal' => $publikasi->penerbitJurnal?->nama_jurnal,
                'akreditasi' => $publikasi->penerbitJurnal?->akreditasi,
                'institusi_penerbit' => $publikasi->penerbitJurnal?->institusi,
                'authors' => $publikasi->authors
                    ->sortBy('urutan_author')
                    ->map(fn (Author $author): array => [
                        'id' => $author->user->id,
                        'name' => $author->user->name,
                        'role' => $author->user->role,
                        'identifier' => $author->user->mahasiswa?->nim
                            ?? $author->user->dosen?->nidn,
                        'urutan_author' => $author->urutan_author,
                        'status_klaim' => $author->status_klaim,
                    ])
                    ->values(),
                'dokumens' => $publikasi->dokumenPublikasis
                    ->map(fn (DokumenPublikasi $document): array => [
                        'id' => $document->id,
                        'nama_file' => $document->nama_file,
                        'tipe_dokumen' => $document->tipe_dokumen,
                        'preview_url' => route('dokumen.preview', $document),
                        'download_url' => route('dokumen.download', $document),
                    ]),
            ],
        ]);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['search'] !== '') {
            $query->where(function (Builder $searchQuery) use ($filters): void {
                $likeSearch = '%'.$filters['search'].'%';
                $searchQuery->where('judul', 'like', $likeSearch)
                    ->orWhere('abstrak', 'like', $likeSearch)
                    ->orWhere('kata_kunci', 'like', $likeSearch)
                    ->orWhereHas('authors.user', fn (Builder $authorQuery) => $authorQuery
                        ->where('name', 'like', $likeSearch));
            });
        }

        foreach ([
            'bidang_ilmu_id' => 'bidang_ilmu_id',
            'jenis_publikasi_id' => 'jenis_publikasi_id',
            'tahun_terbit' => 'tahun_terbit',
        ] as $filter => $column) {
            if ($filters[$filter] !== '' && ctype_digit($filters[$filter])) {
                $query->where($column, (int) $filters[$filter]);
            }
        }
    }
}
