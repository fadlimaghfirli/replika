<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Publikasi;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->activeProfile();
        $portofolioPublikasi = Publikasi::query()
            ->whereHas(
                'authors',
                fn (Builder $query) => $query
                    ->where('user_id', $user->id)
                    ->where('status_klaim', 'claimed'),
            )
            ->with([
                'bidangIlmu:id,nama_bidang',
                'jenisPublikasi:id,nama_jenis',
            ])
            ->latest()
            ->paginate(6)
            ->withQueryString();

        $portofolioPublikasi->through(fn (Publikasi $publikasi): array => [
            'id' => $publikasi->id,
            'judul' => $publikasi->judul,
            'tahun_terbit' => $publikasi->tahun_terbit,
            'status_validasi' => $publikasi->status_validasi,
            'bidang_ilmu' => $publikasi->bidangIlmu->nama_bidang,
            'jenis_publikasi' => $publikasi->jenisPublikasi->nama_jenis,
            'url' => match ($user->role) {
                'mahasiswa' => route('mahasiswa.publikasi.show', $publikasi),
                'dosen' => route('dosen.publikasi.show', $publikasi),
                default => route('admin.validasi.show', $publikasi),
            },
        ]);

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'nim' => $profile?->nim,
                'angkatan' => $profile?->angkatan,
                'nidn' => $profile?->nidn,
                'bidang_riset' => $profile?->bidang_riset,
                'nip' => $profile?->nip,
                'foto' => $profile?->foto,
            ],
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'portofolioPublikasi' => $portofolioPublikasi,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $oldPhotoPath = match ($user->role) {
            'mahasiswa' => $user->mahasiswa()->value('foto'),
            'dosen' => $user->dosen()->value('foto'),
            'admin' => $user->admin()->value('foto'),
            default => null,
        };
        $newPhotoPath = null;

        if ($request->hasFile('foto')) {
            $newPhotoPath = $request->file('foto')->store('profiles', 'public');

            if ($newPhotoPath === false) {
                throw new RuntimeException('Foto profil gagal disimpan.');
            }
        }

        try {
            DB::transaction(function () use ($user, $validated, $newPhotoPath, $oldPhotoPath): void {
                $user->fill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ]);

                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                }

                $user->save();
                $photoPath = $newPhotoPath ?? $oldPhotoPath;

                foreach (['mahasiswa', 'dosen', 'admin'] as $profileRelation) {
                    $user->{$profileRelation}()->update([
                        'nama' => $validated['name'],
                        'foto' => $photoPath,
                    ]);
                }

                $profileAttributes = [
                    'nama' => $validated['name'],
                    'foto' => $photoPath,
                ];

                if ($user->isMahasiswa()) {
                    $user->mahasiswa()->updateOrCreate(['user_id' => $user->id], [
                        ...$profileAttributes,
                        'nim' => $validated['nim'],
                        'angkatan' => $validated['angkatan'],
                    ]);
                } elseif ($user->isDosen()) {
                    $user->dosen()->updateOrCreate(['user_id' => $user->id], [
                        ...$profileAttributes,
                        'nidn' => $validated['nidn'],
                        'bidang_riset' => $validated['bidang_riset'] ?? null,
                    ]);
                } elseif ($user->isAdmin()) {
                    $user->admin()->updateOrCreate(['user_id' => $user->id], [
                        ...$profileAttributes,
                        'nip' => $validated['nip'],
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $exception;
        }

        if ($newPhotoPath !== null && $oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return Redirect::route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
