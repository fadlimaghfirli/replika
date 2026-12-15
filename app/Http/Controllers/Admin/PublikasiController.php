<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePublikasiRequest;
use App\Models\BidangIlmu;
use App\Models\JenisPublikasi;
use App\Models\PenerbitJurnal;
use App\Models\Publikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class PublikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => (string) $request->query('status', 'semua'),
            'bidang_ilmu_id' => (string) $request->query('bidang_ilmu_id', ''),
            'jenis_publikasi_id' => (string) $request->query('jenis_publikasi_id', ''),
            'tahun_terbit' => (string) $request->query('tahun_terbit', ''),
        ];

        if (! in_array($filters['status'], ['semua', 'pending', 'revisi', 'approved'], true)) {
            $filters['status'] = 'semua';
        }

        $query = Publikasi::query()->with([
            'bidangIlmu:id,nama_bidang',
            'jenisPublikasi:id,nama_jenis',
            'authors' => fn (HasMany $authorQuery) => $authorQuery
                ->orderBy('urutan_author')
                ->with('user:id,name'),
        ]);

        if ($filters['status'] !== 'semua') {
            $query->where('status_validasi', $filters['status']);
        }

        if ($filters['search'] !== '') {
            $query->where(function (Builder $searchQuery) use ($filters): void {
                $likeSearch = '%'.$filters['search'].'%';
                $searchQuery->where('judul', 'like', $likeSearch)
                    ->orWhere('doi', 'like', $likeSearch)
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

        $publikasis = $query->latest()->paginate(10)->withQueryString();
        $publikasis->through(fn (Publikasi $publikasi): array => [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'doi' => $publikasi->doi,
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

        return Inertia::render('Admin/Publikasi/Index', [
            'publikasis' => $publikasis,
            'filters' => $filters,
            'summary' => [
                'total' => (int) $counts->sum(),
                'pending' => (int) ($counts['pending'] ?? 0),
                'revisi' => (int) ($counts['revisi'] ?? 0),
                'approved' => (int) ($counts['approved'] ?? 0),
            ],
            'bidangIlmus' => BidangIlmu::query()->orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'jenisPublikasis' => JenisPublikasi::query()->orderBy('nama_jenis')->get(['id', 'nama_jenis']),
            'tahunTerbit' => Publikasi::query()
                ->distinct()
                ->orderByDesc('tahun_terbit')
                ->pluck('tahun_terbit'),
        ]);
    }

    public function edit(Publikasi $publikasi): Response
    {
        return Inertia::render('Admin/Publikasi/Edit', [
            'publikasi' => $publikasi->only([
                'id',
                'judul',
                'abstrak',
                'kata_kunci',
                'bidang_ilmu_id',
                'jenis_publikasi_id',
                'penerbit_jurnal_id',
                'tahun_terbit',
                'doi',
                'url_publikasi',
            ]),
            'bidangIlmus' => BidangIlmu::query()->orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'jenisPublikasis' => JenisPublikasi::query()->orderBy('nama_jenis')->get(['id', 'nama_jenis']),
            'penerbitJurnals' => PenerbitJurnal::query()->orderBy('nama_jurnal')->get(['id', 'nama_jurnal']),
        ]);
    }

    public function update(
        UpdatePublikasiRequest $request,
        Publikasi $publikasi,
    ): RedirectResponse {
        $publikasi->update($request->validated());

        return redirect()
            ->route('admin.publikasi.index')
            ->with('success', 'Metadata publikasi berhasil diperbarui.');
    }

    public function destroy(Publikasi $publikasi): RedirectResponse
    {
        DB::transaction(function () use ($publikasi): void {
            $lockedPublication = Publikasi::query()
                ->lockForUpdate()
                ->findOrFail($publikasi->getKey());
            $filePaths = $lockedPublication->dokumenPublikasis()->pluck('file_path')->all();

            if ($filePaths !== [] && ! Storage::disk('public')->delete($filePaths)) {
                throw new RuntimeException('Berkas publikasi gagal dihapus dari penyimpanan.');
            }

            $lockedPublication->delete();
        });

        return redirect()
            ->route('admin.publikasi.index')
            ->with('success', 'Publikasi dan seluruh dokumennya berhasil dihapus.');
    }
}
