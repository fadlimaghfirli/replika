<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ValidasiPublikasiRequest;
use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\Publikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ValidasiPublikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', 'pending');

        if (! in_array($status, ['pending', 'revisi', 'approved', 'semua'], true)) {
            $status = 'pending';
        }

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'bidang_ilmu_id' => (string) $request->query('bidang_ilmu_id', ''),
            'tahun_terbit' => (string) $request->query('tahun_terbit', ''),
        ];

        $query = Publikasi::query()->with([
            'bidangIlmu:id,nama_bidang',
            'jenisPublikasi:id,nama_jenis',
            'authors' => fn (HasMany $authorQuery) => $authorQuery
                ->orderBy('urutan_author')
                ->with('user:id,name'),
        ]);

        if ($status !== 'semua') {
            $query->where('status_validasi', $status);
        }

        if ($filters['search'] !== '') {
            $query->where(function (Builder $searchQuery) use ($filters): void {
                $likeSearch = '%'.$filters['search'].'%';
                $searchQuery->where('judul', 'like', $likeSearch)
                    ->orWhereHas('authors.user', fn (Builder $authorQuery) => $authorQuery
                        ->where('name', 'like', $likeSearch));
            });
        }

        if ($filters['bidang_ilmu_id'] !== '' && ctype_digit($filters['bidang_ilmu_id'])) {
            $query->where('bidang_ilmu_id', (int) $filters['bidang_ilmu_id']);
        }

        if ($filters['tahun_terbit'] !== '' && ctype_digit($filters['tahun_terbit'])) {
            $query->where('tahun_terbit', (int) $filters['tahun_terbit']);
        }

        $publikasis = $query->latest()->paginate(10)->withQueryString();
        $publikasis->through(fn (Publikasi $publikasi): array => [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'tahun_terbit' => $publikasi->tahun_terbit,
            'status_validasi' => $publikasi->status_validasi,
            'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
            'jenis_publikasi' => $publikasi->jenisPublikasi->nama_jenis,
            'penulis_pertama' => $publikasi->authors->first()?->user?->name ?? '—',
        ]);

        $counts = Publikasi::query()
            ->selectRaw('status_validasi, COUNT(*) as aggregate')
            ->groupBy('status_validasi')
            ->pluck('aggregate', 'status_validasi');

        return Inertia::render('Admin/Validasi/Index', [
            'publikasis' => $publikasis,
            'filters' => ['status' => $status, ...$filters],
            'summary' => [
                'pending' => (int) ($counts['pending'] ?? 0),
                'revisi' => (int) ($counts['revisi'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
            ],
            'bidangIlmus' => BidangIlmu::query()->orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'tahunTerbit' => Publikasi::query()
                ->distinct()
                ->orderByDesc('tahun_terbit')
                ->pluck('tahun_terbit'),
        ]);
    }

    public function show(Publikasi $publikasi): Response
    {
        $publikasi->load([
            'bidangIlmu:id,nama_bidang',
            'jenisPublikasi:id,nama_jenis',
            'penerbitJurnal:id,nama_jurnal,akreditasi,institusi',
            'authors' => fn (HasMany $query) => $query
                ->orderBy('urutan_author')
                ->with([
                    'user:id,name,role',
                    'user.mahasiswa:user_id,nim',
                    'user.dosen:user_id,nidn',
                ]),
            'dokumenPublikasis:id,publikasi_id,nama_file,tipe_dokumen',
        ]);

        return Inertia::render('Admin/Validasi/Show', [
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

    public function update(
        ValidasiPublikasiRequest $request,
        Publikasi $publikasi,
    ): RedirectResponse {
        $validated = $request->validated();
        $adminId = $request->user()->admin?->id;

        $publikasi->update([
            'status_validasi' => $validated['status_validasi'],
            'catatan' => $validated['catatan'] ?? null,
            'admin_id' => $adminId,
        ]);

        return redirect()
            ->route('admin.validasi.index')
            ->with('success', 'Keputusan validasi publikasi berhasil disimpan.');
    }
}
