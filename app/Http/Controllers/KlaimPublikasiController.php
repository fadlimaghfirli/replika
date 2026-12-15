<?php

namespace App\Http\Controllers;

use App\Http\Requests\Klaim\UpdateKlaimRequest;
use App\Models\Author;
use App\Models\DokumenPublikasi;
use App\Models\Publikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class KlaimPublikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', 'pending');
        $availableStatuses = ['pending', 'claimed', 'rejected'];

        if (! in_array($status, $availableStatuses, true)) {
            $status = 'pending';
        }

        $claims = Author::query()
            ->where('user_id', $request->user()->id)
            ->with([
                'publikasi:id,judul,jenis_publikasi_id,tahun_terbit',
                'publikasi.jenisPublikasi:id,nama_jenis',
                'publikasi.authors:id,publikasi_id,user_id,urutan_author',
                'publikasi.authors.user:id,name',
            ])
            ->when(
                $status !== 'semua',
                fn (Builder $query) => $query->where('status_klaim', $status),
            )
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $claims->through(fn (Author $author): array => [
            'id' => $author->id,
            'status_klaim' => $author->status_klaim,
            'urutan_author' => $author->urutan_author,
            'publikasi' => [
                'id' => $author->publikasi->id,
                'judul' => $author->publikasi->judul,
                'jenis_publikasi' => $author->publikasi->jenisPublikasi?->nama_jenis,
                'tahun_terbit' => $author->publikasi->tahun_terbit,
                'penulis_pertama' => $author->publikasi->authors
                    ->sortBy('urutan_author')
                    ->first()?->user?->name,
            ],
        ]);

        $counts = Author::query()
            ->where('user_id', $request->user()->id)
            ->selectRaw('status_klaim, COUNT(*) as aggregate')
            ->groupBy('status_klaim')
            ->pluck('aggregate', 'status_klaim');

        return Inertia::render('Klaim/Index', [
            'klaims' => $claims,
            'filters' => ['status' => $status],
            'summary' => [
                'pending' => (int) ($counts['pending'] ?? 0),
                'claimed' => (int) ($counts['claimed'] ?? 0),
                'rejected' => (int) ($counts['rejected'] ?? 0),
            ],
        ]);
    }

    public function show(Request $request, Author $author): Response
    {
        $this->authorizeAuthor($author, $request);

        $author->load([
            'publikasi.bidangIlmu:id,nama_bidang',
            'publikasi.jenisPublikasi:id,nama_jenis',
            'publikasi.penerbitJurnal:id,nama_jurnal,akreditasi,institusi',
            'publikasi.authors.user:id,name,role',
            'publikasi.authors.user.mahasiswa:user_id,nim',
            'publikasi.authors.user.dosen:user_id,nidn',
            'publikasi.dokumenPublikasis:id,publikasi_id,nama_file,file_path,tipe_dokumen',
        ]);

        return Inertia::render('Klaim/Show', [
            'author' => [
                'id' => $author->id,
                'status_klaim' => $author->status_klaim,
                'urutan_author' => $author->urutan_author,
            ],
            'publikasi' => $this->publicationDetails($author->publikasi),
        ]);
    }

    public function update(UpdateKlaimRequest $request, Author $author): RedirectResponse
    {
        $this->authorizeAuthor($author, $request);
        $status = $request->validated('status_klaim');

        DB::transaction(function () use ($author, $request, $status): void {
            $lockedAuthor = Author::query()
                ->lockForUpdate()
                ->findOrFail($author->getKey());

            $this->authorizeAuthor($lockedAuthor, $request);
            abort_unless($lockedAuthor->status_klaim === 'pending', 403);
            $lockedAuthor->update(['status_klaim' => $status]);
        });

        return redirect()
            ->route('klaim.index')
            ->with(
                'success',
                $status === 'claimed'
                    ? 'Publikasi berhasil ditambahkan ke portofolio Anda.'
                    : 'Permintaan klaim publikasi berhasil ditolak.',
            );
    }

    private function authorizeAuthor(Author $author, Request $request): void
    {
        abort_unless($author->user_id === $request->user()->id, 403);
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
            'bidang_ilmu' => $publikasi->bidangIlmu?->nama_bidang,
            'jenis_publikasi' => $publikasi->jenisPublikasi?->nama_jenis,
            'penerbit_jurnal' => $publikasi->penerbitJurnal?->nama_jurnal,
            'akreditasi' => $publikasi->penerbitJurnal?->akreditasi,
            'institusi_penerbit' => $publikasi->penerbitJurnal?->institusi,
            'authors' => $publikasi->authors
                ->sortBy('urutan_author')
                ->map(fn (Author $publicationAuthor): array => [
                    'id' => $publicationAuthor->user->id,
                    'name' => $publicationAuthor->user->name,
                    'role' => $publicationAuthor->user->role,
                    'identifier' => $publicationAuthor->user->mahasiswa?->nim
                        ?? $publicationAuthor->user->dosen?->nidn,
                    'urutan_author' => $publicationAuthor->urutan_author,
                    'status_klaim' => $publicationAuthor->status_klaim,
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
        ];
    }
}
