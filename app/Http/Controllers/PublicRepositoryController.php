<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\JenisPublikasi;
use App\Models\PenerbitJurnal;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicRepositoryController extends Controller
{
    public function home(): Response
    {
        $approvedPublications = fn (Builder $query): Builder => $query
            ->where('status_validasi', 'approved');

        $latestPublications = Publikasi::query()
            ->where('status_validasi', 'approved')
            ->with($this->publicationCardRelations())
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Publikasi $publikasi): array => $this->publicationCard($publikasi));

        $fields = BidangIlmu::query()
            ->withCount(['publikasis as publikasi_approved_count' => $approvedPublications])
            ->orderByDesc('publikasi_approved_count')
            ->orderBy('nama_bidang')
            ->get(['id', 'nama_bidang', 'publikasi_approved_count']);

        return Inertia::render('Public/Home', [
            'statistics' => [
                'publications' => Publikasi::query()
                    ->where('status_validasi', 'approved')
                    ->count(),
                'authors' => User::query()
                    ->whereIn('role', ['mahasiswa', 'dosen'])
                    ->whereHas('authors.publikasi', $approvedPublications)
                    ->count(),
                'fields' => BidangIlmu::query()
                    ->whereHas('publikasis', $approvedPublications)
                    ->count(),
                'publishers' => PenerbitJurnal::query()
                    ->whereHas('publikasis', $approvedPublications)
                    ->count(),
            ],
            'latestPublications' => $latestPublications,
            'fields' => $fields,
        ]);
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'bidang_ilmu_id' => (string) $request->query('bidang_ilmu_id', ''),
            'jenis_publikasi_id' => (string) $request->query('jenis_publikasi_id', ''),
            'tahun_terbit' => (string) $request->query('tahun_terbit', ''),
            'akreditasi' => trim((string) $request->query('akreditasi', '')),
            'sort' => (string) $request->query('sort', 'terbaru'),
        ];

        if (! in_array($filters['sort'], ['terbaru', 'terlama', 'judul'], true)) {
            $filters['sort'] = 'terbaru';
        }

        $query = Publikasi::query()
            ->where('status_validasi', 'approved')
            ->with($this->publicationCardRelations());

        if ($filters['q'] !== '') {
            $this->applySearch($query, $filters['q']);
        }

        foreach (['bidang_ilmu_id', 'jenis_publikasi_id', 'tahun_terbit'] as $filter) {
            if ($filters[$filter] !== '' && ctype_digit($filters[$filter])) {
                $query->where($filter, (int) $filters[$filter]);
            }
        }

        if ($filters['akreditasi'] !== '') {
            $query->whereHas('penerbitJurnal', fn (Builder $publisherQuery): Builder => $publisherQuery
                ->where('akreditasi', $filters['akreditasi']));
        }

        match ($filters['sort']) {
            'terlama' => $query->orderBy('tahun_terbit')->orderBy('created_at')->orderBy('id'),
            'judul' => $query->orderBy('judul')->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $publications = $query
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Publikasi $publikasi): array => $this->publicationCard($publikasi));

        return Inertia::render('Public/Katalog', [
            'publikasis' => $publications,
            'filters' => $filters,
            'filterOptions' => [
                'bidangIlmus' => BidangIlmu::query()->orderBy('nama_bidang')->get(['id', 'nama_bidang']),
                'jenisPublikasis' => JenisPublikasi::query()->orderBy('nama_jenis')->get(['id', 'nama_jenis']),
                'tahunTerbit' => Publikasi::query()
                    ->where('status_validasi', 'approved')
                    ->distinct()
                    ->orderByDesc('tahun_terbit')
                    ->pluck('tahun_terbit'),
                'akreditasi' => PenerbitJurnal::query()
                    ->whereHas('publikasis', fn (Builder $publisherQuery): Builder => $publisherQuery
                        ->where('status_validasi', 'approved'))
                    ->whereNotNull('akreditasi')
                    ->where('akreditasi', '!=', '')
                    ->distinct()
                    ->orderBy('akreditasi')
                    ->pluck('akreditasi'),
            ],
        ]);
    }

    public function show(string $publikasi): Response
    {
        $publikasi = Publikasi::query()
            ->where('status_validasi', 'approved')
            ->with([
                'bidangIlmu:id,nama_bidang',
                'jenisPublikasi:id,nama_jenis',
                'penerbitJurnal:id,nama_jurnal,akreditasi,institusi',
                'authors' => fn (HasMany $query): HasMany => $query
                    ->orderBy('urutan_author')
                    ->with([
                        'user:id,name,role',
                        'user.mahasiswa:user_id,nim',
                        'user.dosen:user_id,nidn',
                    ]),
                'dokumenPublikasis:id,publikasi_id,nama_file,tipe_dokumen',
            ])
            ->findOrFail($publikasi);

        return Inertia::render('Public/Show', [
            'publikasi' => [
                'id' => $publikasi->id,
                'judul' => $publikasi->judul,
                'abstrak' => $publikasi->abstrak,
                'kata_kunci' => $publikasi->kata_kunci,
                'tahun_terbit' => $publikasi->tahun_terbit,
                'doi' => $publikasi->doi,
                'url_publikasi' => $this->publicUrl($publikasi->url_publikasi),
                'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
                'jenis_publikasi' => $publikasi->jenisPublikasi->nama_jenis,
                'penerbit_jurnal' => $publikasi->penerbitJurnal
                    ? [
                        'nama_jurnal' => $publikasi->penerbitJurnal->nama_jurnal,
                        'akreditasi' => $publikasi->penerbitJurnal->akreditasi,
                        'institusi' => $publikasi->penerbitJurnal->institusi,
                    ]
                    : null,
                'authors' => $publikasi->authors->map(fn (Author $author): array => [
                    'id' => $author->user->id,
                    'name' => $author->user->name,
                    'role' => $author->user->role,
                    'identifier' => $author->user->mahasiswa?->nim ?? $author->user->dosen?->nidn,
                    'urutan_author' => $author->urutan_author,
                ])->values(),
                'dokumens' => $publikasi->dokumenPublikasis->map(
                    fn (DokumenPublikasi $dokumen): array => [
                        'id' => $dokumen->id,
                        'nama_file' => $dokumen->nama_file,
                        'tipe_dokumen' => $dokumen->tipe_dokumen,
                        'preview_url' => route('dokumen.preview', $dokumen),
                        'download_url' => route('dokumen.download', $dokumen),
                    ],
                )->values(),
            ],
        ]);
    }

    public function tentang(): Response
    {
        return Inertia::render('Public/Tentang');
    }

    public function panduan(): Response
    {
        return Inertia::render('Public/Panduan');
    }

    public function searchQuick(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $search = trim($validated['q']);

        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        $query = Publikasi::query()
            ->where('status_validasi', 'approved');
        $this->applySearch($query, $search);

        $results = $query
            ->with([
                'bidangIlmu:id,nama_bidang',
                'authors' => fn (HasMany $authorQuery): HasMany => $authorQuery
                    ->orderBy('urutan_author')
                    ->with('user:id,name'),
            ])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Publikasi $publikasi): array => $this->publicationQuickResult($publikasi));

        return response()->json($results);
    }

    /**
     * @return array<string, mixed>
     */
    private function publicationCardRelations(): array
    {
        return [
            'bidangIlmu:id,nama_bidang',
            'jenisPublikasi:id,nama_jenis',
            'penerbitJurnal:id,nama_jurnal,akreditasi',
            'authors' => fn (HasMany $query): HasMany => $query
                ->orderBy('urutan_author')
                ->with('user:id,name,role'),
        ];
    }

    private function applySearch(Builder $query, string $search): void
    {
        $likeSearch = '%'.$search.'%';

        $query->where(function (Builder $searchQuery) use ($likeSearch): void {
            $searchQuery
                ->where('judul', 'like', $likeSearch)
                ->orWhere('abstrak', 'like', $likeSearch)
                ->orWhere('kata_kunci', 'like', $likeSearch)
                ->orWhereHas('authors.user', fn (Builder $authorQuery): Builder => $authorQuery
                    ->where('name', 'like', $likeSearch));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function publicationCard(Publikasi $publikasi): array
    {
        return [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'abstrak' => $publikasi->abstrak,
            'kata_kunci' => $publikasi->kata_kunci,
            'tahun_terbit' => $publikasi->tahun_terbit,
            'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
            'jenis_publikasi' => $publikasi->jenisPublikasi->nama_jenis,
            'akreditasi' => $publikasi->penerbitJurnal?->akreditasi,
            'authors' => $publikasi->authors->map(fn (Author $author): array => [
                'name' => $author->user->name,
                'role' => $author->user->role,
                'urutan_author' => $author->urutan_author,
            ])->values(),
        ];
    }

    /**
     * @return array{id: int, judul: string, authors: array<int, array{name: string}>, tahun_terbit: int, bidang_ilmu: string}
     */
    private function publicationQuickResult(Publikasi $publikasi): array
    {
        return [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'authors' => $publikasi->authors->map(fn (Author $author): array => [
                'name' => $author->user->name,
            ])->values()->all(),
            'tahun_terbit' => $publikasi->tahun_terbit,
            'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
        ];
    }

    private function publicUrl(?string $url): ?string
    {
        if ($url === null || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            ? $url
            : null;
    }
}
