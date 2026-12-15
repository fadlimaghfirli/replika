<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $roles = ['admin', 'dosen', 'mahasiswa'];
        $role = $request->query('role', 'semua');
        $search = trim((string) $request->query('search', ''));

        if (! in_array($role, ['semua', ...$roles], true)) {
            $role = 'semua';
        }

        $query = User::query()
            ->select(['id', 'name', 'email', 'role'])
            ->with(['admin', 'dosen', 'mahasiswa'])
            ->orderBy('name')
            ->orderBy('id');

        if ($role !== 'semua') {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $likeSearch = "%{$search}%";

                $query->where('name', 'like', $likeSearch)
                    ->orWhere('email', 'like', $likeSearch)
                    ->orWhereHas('mahasiswa', fn (Builder $profileQuery) => $profileQuery->where('nim', 'like', $likeSearch))
                    ->orWhereHas('dosen', fn (Builder $profileQuery) => $profileQuery->where('nidn', 'like', $likeSearch))
                    ->orWhereHas('admin', fn (Builder $profileQuery) => $profileQuery->where('nip', 'like', $likeSearch));
            });
        }

        $users = $query->paginate(10)->withQueryString();
        $users->through(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'nim' => $user->mahasiswa?->nim,
            'angkatan' => $user->mahasiswa?->angkatan,
            'nidn' => $user->dosen?->nidn,
            'bidang_riset' => $user->dosen?->bidang_riset,
            'nip' => $user->admin?->nip,
        ]);

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as aggregate')
            ->groupBy('role')
            ->pluck('aggregate', 'role');

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => ['role' => $role, 'search' => $search],
            'summary' => [
                'admin' => (int) ($roleCounts['admin'] ?? 0),
                'dosen' => (int) ($roleCounts['dosen'] ?? 0),
                'mahasiswa' => (int) ($roleCounts['mahasiswa'] ?? 0),
            ],
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $validated['role'],
            ]);

            $this->saveProfile($user, $validated, null);
        });

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            $profile = $user->activeProfile();
            $photoPath = $profile?->foto;
            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ];

            if (($validated['password'] ?? null) !== null) {
                $attributes['password'] = $validated['password'];
            }

            $user->fill($attributes);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
            $this->saveProfile($user, $validated, $photoPath);
        });

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Akun admin yang sedang digunakan tidak dapat dihapus.');
        }

        $user->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveProfile(User $user, array $data, ?string $photoPath): void
    {
        foreach (['mahasiswa', 'dosen', 'admin'] as $profileRelation) {
            $user->{$profileRelation}()->update([
                'nama' => $data['name'],
                'foto' => $photoPath,
            ]);
        }

        $commonAttributes = [
            'nama' => $data['name'],
            'foto' => $photoPath,
        ];

        if ($data['role'] === 'mahasiswa') {
            $user->mahasiswa()->updateOrCreate(['user_id' => $user->id], [
                ...$commonAttributes,
                'nim' => $data['nim'],
                'angkatan' => $data['angkatan'],
            ]);
        } elseif ($data['role'] === 'dosen') {
            $user->dosen()->updateOrCreate(['user_id' => $user->id], [
                ...$commonAttributes,
                'nidn' => $data['nidn'],
                'bidang_riset' => $data['bidang_riset'] ?? null,
            ]);
        } else {
            $user->admin()->updateOrCreate(['user_id' => $user->id], [
                ...$commonAttributes,
                'nip' => $data['nip'],
            ]);
        }
    }
}
