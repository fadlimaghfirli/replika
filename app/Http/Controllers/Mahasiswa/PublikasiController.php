<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mahasiswa\StorePublikasiRequest;
use App\Http\Requests\Mahasiswa\UpdatePublikasiRequest;
use App\Models\Author;
use App\Models\BidangIlmu;
use App\Models\DokumenPublikasi;
use App\Models\JenisPublikasi;
use App\Models\PenerbitJurnal;
use App\Models\Publikasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class PublikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'semua');
        $search = trim((string) $request->query('search', ''));
        $availableStatuses = ['semua', 'pending', 'revisi', 'approved'];

        if (! in_array($status, $availableStatuses, true)) {
            $status = 'semua';
        }

        $publications = Publikasi::query()
            ->whereHas('authors', fn (Builder $query) => $query->where('user_id', $request->user()->id))
            ->with([
                'bidangIlmu:id,nama_bidang',
                'jenisPublikasi:id,nama_jenis',
                'authors.user:id,name',
            ]);

        if ($status !== 'semua') {
            $publications->where('status_validasi', $status);
        }

        if ($search !== '') {
            $publications->where(function (Builder $query) use ($search): void {
                $likeSearch = "%{$search}%";
                $query->where('judul', 'like', $likeSearch)
                    ->orWhere('kata_kunci', 'like', $likeSearch);
            });
        }

        $items = $publications
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $items->through(fn (Publikasi $publikasi): array => [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'kata_kunci' => $publikasi->kata_kunci,
            'tahun_terbit' => $publikasi->tahun_terbit,
            'status_validasi' => $publikasi->status_validasi,
            'catatan' => $publikasi->catatan,
            'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
            'jenis_publikasi' => $publikasi->jenisPublikasi->nama_jenis,
            'authors' => $publikasi->authors
                ->sortBy('urutan_author')
                ->map(fn (Author $author): array => [
                    'name' => $author->user->name,
                    'urutan_author' => $author->urutan_author,
                ])
                ->values(),
        ]);

        $summary = Publikasi::query()
            ->whereHas('authors', fn (Builder $query) => $query->where('user_id', $request->user()->id))
            ->selectRaw('status_validasi, COUNT(*) as total')
            ->groupBy('status_validasi')
            ->pluck('total', 'status_validasi');

        return Inertia::render('Mahasiswa/Publikasi/Index', [
            'publikasis' => $items,
            'filters' => ['status' => $status, 'search' => $search],
            'summary' => [
                'total' => (int) $summary->sum(),
                'pending' => (int) ($summary['pending'] ?? 0),
                'revisi' => (int) ($summary['revisi'] ?? 0),
                'approved' => (int) ($summary['approved'] ?? 0),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Mahasiswa/Publikasi/Create', $this->formOptions());
    }

    public function store(StorePublikasiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];

        try {
            $publikasi = DB::transaction(function () use ($request, $validated, &$storedPaths): Publikasi {
                $publikasi = Publikasi::create([
                    ...$this->metadata($validated),
                    'status_validasi' => 'pending',
                ]);

                foreach ($validated['authors'] as $author) {
                    $publikasi->authors()->create([
                        'user_id' => $author['user_id'],
                        'urutan_author' => $author['urutan_author'],
                        'status_klaim' => (int) $author['user_id'] === (int) $request->user()->id
                            ? 'claimed'
                            : 'pending',
                    ]);
                }

                $this->storeDocuments($publikasi, $validated['dokumens'], $storedPaths);

                return $publikasi;
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($storedPaths);
            throw $exception;
        }

        return redirect()
            ->route('mahasiswa.publikasi.show', $publikasi)
            ->with('success', 'Publikasi berhasil diunggah dan dikirim untuk validasi.');
    }

    public function show(Request $request, Publikasi $publikasi): Response
    {
        $this->authorizeAuthor($publikasi, $request);

        $publikasi->load([
            'bidangIlmu:id,nama_bidang',
            'jenisPublikasi:id,nama_jenis',
            'penerbitJurnal:id,nama_jurnal,akreditasi,institusi',
            'authors.user:id,name,role',
            'authors.user.mahasiswa:user_id,nim',
            'authors.user.dosen:user_id,nidn',
            'dokumenPublikasis:id,publikasi_id,nama_file,tipe_dokumen,created_at',
        ]);

        return Inertia::render('Mahasiswa/Publikasi/Show', [
            'publikasi' => $this->publicationDetails($publikasi),
        ]);
    }

    public function edit(Request $request, Publikasi $publikasi): Response
    {
        $this->authorizeEditable($publikasi, $request);

        $publikasi->load([
            'bidangIlmu:id,nama_bidang',
            'jenisPublikasi:id,nama_jenis',
            'penerbitJurnal:id,nama_jurnal,akreditasi,institusi',
            'authors.user:id,name,role',
            'authors.user.mahasiswa:user_id,nim',
            'authors.user.dosen:user_id,nidn',
            'dokumenPublikasis:id,publikasi_id,nama_file,tipe_dokumen',
        ]);

        return Inertia::render('Mahasiswa/Publikasi/Edit', [
            ...$this->formOptions(),
            'publikasi' => [
                ...$this->publicationDetails($publikasi),
                'authors' => $publikasi->authors
                    ->sortBy('urutan_author')
                    ->map(fn (Author $author): array => [
                        'user_id' => $author->user_id,
                        'urutan_author' => $author->urutan_author,
                    ])
                    ->values(),
            ],
        ]);
    }

    public function update(UpdatePublikasiRequest $request, Publikasi $publikasi): RedirectResponse
    {
        $validated = $request->validated();
        $storedPaths = [];
        $wasResubmitted = false;

        try {
            DB::transaction(function () use (
                $request,
                $publikasi,
                $validated,
                &$storedPaths,
                &$wasResubmitted,
            ): void {
                $publikasi = Publikasi::query()
                    ->lockForUpdate()
                    ->findOrFail($publikasi->getKey());
                $this->authorizeEditable($publikasi, $request);

                $deletedDocuments = $publikasi->dokumenPublikasis()
                    ->whereIn('id', $validated['deleted_dokumen_ids'] ?? [])
                    ->get();

                if (
                    $publikasi->dokumenPublikasis()->count()
                    - $deletedDocuments->count()
                    + count($validated['dokumens'] ?? [])
                    < 1
                ) {
                    throw ValidationException::withMessages([
                        'dokumens' => 'Publikasi harus memiliki minimal satu dokumen PDF.',
                    ]);
                }

                $wasResubmitted = $publikasi->status_validasi === 'revisi';
                $this->deleteStoredFiles($deletedDocuments->pluck('file_path')->all());
                $deletedDocuments->each->delete();

                $publikasi->update([
                    ...$this->metadata($validated),
                    ...($publikasi->status_validasi === 'revisi'
                        ? ['status_validasi' => 'pending']
                        : []),
                ]);

                $this->synchronizeAuthors($publikasi, $validated['authors'], (int) $request->user()->id);

                if (! empty($validated['dokumens'])) {
                    $this->storeDocuments($publikasi, $validated['dokumens'], $storedPaths);
                }
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($storedPaths);
            throw $exception;
        }

        return redirect()
            ->route('mahasiswa.publikasi.show', $publikasi)
            ->with(
                'success',
                $wasResubmitted
                    ? 'Perbaikan berhasil dikirim ulang untuk validasi.'
                    : 'Publikasi berhasil diperbarui.',
            );
    }

    public function destroy(Request $request, Publikasi $publikasi): RedirectResponse
    {
        $this->authorizeEditable($publikasi, $request);

        DB::transaction(function () use ($request, $publikasi): void {
            $publikasi = Publikasi::query()
                ->lockForUpdate()
                ->findOrFail($publikasi->getKey());
            $this->authorizeEditable($publikasi, $request);
            $this->deleteStoredFiles($publikasi->dokumenPublikasis()->pluck('file_path')->all());
            $publikasi->delete();
        });

        return redirect()
            ->route('mahasiswa.publikasi.index')
            ->with('success', 'Publikasi dan seluruh dokumennya berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        $users = User::query()
            ->select(['id', 'name', 'role'])
            ->whereIn('role', ['mahasiswa', 'dosen'])
            ->with(['mahasiswa:user_id,nim', 'dosen:user_id,nidn'])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'identifier' => $user->mahasiswa?->nim ?? $user->dosen?->nidn,
            ]);

        return [
            'bidangIlmus' => BidangIlmu::query()->orderBy('nama_bidang')->get(['id', 'nama_bidang']),
            'jenisPublikasis' => JenisPublikasi::query()->orderBy('nama_jenis')->get(['id', 'nama_jenis']),
            'penerbitJurnals' => PenerbitJurnal::query()->orderBy('nama_jurnal')->get(['id', 'nama_jurnal']),
            'users' => $users,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function metadata(array $validated): array
    {
        return [
            'judul' => $validated['judul'],
            'abstrak' => $validated['abstrak'],
            'kata_kunci' => $validated['kata_kunci'],
            'bidang_ilmu_id' => $validated['bidang_ilmu_id'],
            'jenis_publikasi_id' => $validated['jenis_publikasi_id'],
            'penerbit_jurnal_id' => $validated['penerbit_jurnal_id'] ?? null,
            'tahun_terbit' => $validated['tahun_terbit'],
            'doi' => $validated['doi'] ?? null,
            'url_publikasi' => $validated['url_publikasi'] ?? null,
        ];
    }

    /**
     * @param  array<int, array{file: UploadedFile, tipe_dokumen: string}>  $documents
     * @param  array<int, string>  $storedPaths
     */
    private function storeDocuments(Publikasi $publikasi, array $documents, array &$storedPaths): void
    {
        foreach ($documents as $document) {
            $filePath = Storage::disk('public')->putFile('publikasi', $document['file']);

            if (! is_string($filePath)) {
                throw new RuntimeException('Dokumen publikasi gagal disimpan.');
            }

            $storedPaths[] = $filePath;
            $publikasi->dokumenPublikasis()->create([
                'nama_file' => $document['file']->getClientOriginalName(),
                'file_path' => $filePath,
                'tipe_dokumen' => $document['tipe_dokumen'],
            ]);
        }
    }

    /**
     * @param  array<int, int>  $userIds
     */
    private function synchronizeAuthors(Publikasi $publikasi, array $authors, int $currentUserId): void
    {
        $existingAuthors = $publikasi->authors()->get()->keyBy('user_id');
        $submittedUserIds = [];

        foreach ($authors as $authorData) {
            $userId = (int) $authorData['user_id'];
            $submittedUserIds[] = $userId;
            $author = $existingAuthors->get($userId);

            if ($author instanceof Author) {
                $author->update(['urutan_author' => $authorData['urutan_author']]);

                continue;
            }

            $publikasi->authors()->create([
                'user_id' => $userId,
                'urutan_author' => $authorData['urutan_author'],
                'status_klaim' => $userId === $currentUserId ? 'claimed' : 'pending',
            ]);
        }

        $publikasi->authors()
            ->whereNotIn('user_id', $submittedUserIds)
            ->delete();
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function deleteStoredFiles(array $paths): void
    {
        if ($paths !== [] && ! Storage::disk('public')->delete($paths)) {
            throw new RuntimeException('Berkas publikasi gagal dihapus dari penyimpanan.');
        }
    }

    private function authorizeAuthor(Publikasi $publikasi, Request $request): void
    {
        abort_unless(
            $publikasi->authors()->where('user_id', $request->user()->id)->exists(),
            403,
        );
    }

    private function authorizeEditable(Publikasi $publikasi, Request $request): void
    {
        $this->authorizeAuthor($publikasi, $request);
        abort_if($publikasi->status_validasi === 'approved', 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function publicationDetails(Publikasi $publikasi): array
    {
        return [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'abstrak' => $publikasi->abstrak,
            'kata_kunci' => $publikasi->kata_kunci,
            'tahun_terbit' => $publikasi->tahun_terbit,
            'doi' => $publikasi->doi,
            'url_publikasi' => $publikasi->url_publikasi,
            'status_validasi' => $publikasi->status_validasi,
            'catatan' => $publikasi->catatan,
            'bidang_ilmu' => [
                'id' => $publikasi->bidangIlmu->id,
                'nama_bidang' => $publikasi->bidangIlmu->nama_bidang,
            ],
            'jenis_publikasi' => [
                'id' => $publikasi->jenisPublikasi->id,
                'nama_jenis' => $publikasi->jenisPublikasi->nama_jenis,
            ],
            'penerbit_jurnal' => $publikasi->penerbitJurnal
                ? [
                    'id' => $publikasi->penerbitJurnal->id,
                    'nama_jurnal' => $publikasi->penerbitJurnal->nama_jurnal,
                    'akreditasi' => $publikasi->penerbitJurnal->akreditasi,
                    'institusi' => $publikasi->penerbitJurnal->institusi,
                ]
                : null,
            'authors' => $publikasi->authors
                ->sortBy('urutan_author')
                ->map(fn (Author $author): array => [
                    'id' => $author->user->id,
                    'name' => $author->user->name,
                    'role' => $author->user->role,
                    'identifier' => $author->user->mahasiswa?->nim ?? $author->user->dosen?->nidn,
                    'urutan_author' => $author->urutan_author,
                    'status_klaim' => $author->status_klaim,
                ])
                ->values(),
            'dokumens' => $publikasi->dokumenPublikasis
                ->map(fn (DokumenPublikasi $dokumen): array => [
                    'id' => $dokumen->id,
                    'nama_file' => $dokumen->nama_file,
                    'tipe_dokumen' => $dokumen->tipe_dokumen,
                    'created_at' => $dokumen->created_at?->toDateString(),
                ]),
        ];
    }
}
