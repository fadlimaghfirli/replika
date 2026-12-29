<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MasterDataGroup;
use App\Http\Controllers\Controller;
use App\Models\MasterData;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MasterDataController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $key = $request->query('group', MasterDataGroup::FieldOfStudy->value);
        $group = is_string($key) ? MasterDataGroup::tryFrom($key) : null;
        if ($group === null) {
            abort(404);
        }

        $term = $request->query('q');
        $search = is_string($term) ? mb_substr(trim($term), 0, 150) : '';
        $status = $request->query('status');
        $status = in_array($status, ['active', 'inactive'], true) ? $status : 'all';
        $filters = ['group' => $group->value, 'q' => $search, 'status' => $status];

        $model = $group->model();
        $query = $model::query()->ordered();

        if ($search !== '') {
            $literal = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$literal.'%']);
        }

        if ($status !== 'all') {
            $query->where('is_active', $status === 'active');
        }

        $entries = $query->paginate(10)->appends($filters);

        // Kembali ke halaman yang masih berisi data setelah baris terakhir dihapus.
        if ($entries->currentPage() > $entries->lastPage()) {
            return to_route('admin.master-data.index', [...$filters, 'page' => $entries->lastPage()]);
        }

        return Inertia::render('admin/master-data/index', [
            'groups' => array_map(function (MasterDataGroup $item): array {
                $model = $item->model();

                return [
                    'key' => $item->value,
                    'label' => $item->label(),
                    'count' => $model::query()->count(),
                ];
            }, MasterDataGroup::cases()),
            'filters' => $filters,
            'entries' => $entries,
        ]);
    }

    public function store(Request $request, MasterDataGroup $group): RedirectResponse
    {
        $model = $group->model();
        $this->saveEntry($request, new $model);

        return to_route('admin.master-data.index', ['group' => $group->value]);
    }

    public function update(Request $request, MasterDataGroup $group, int $id): RedirectResponse
    {
        $model = $group->model();
        $this->saveEntry($request, $model::query()->findOrFail($id));

        return back();
    }

    public function status(Request $request, MasterDataGroup $group, int $id): RedirectResponse
    {
        $model = $group->model();
        $entry = $model::query()->findOrFail($id);
        $entry->update($request->validate([
            'is_active' => ['required', 'boolean'],
        ], [
            'is_active.required' => 'Pilih status kategori.',
            'is_active.boolean' => 'Status kategori tidak valid.',
        ]));

        return back();
    }

    public function destroy(MasterDataGroup $group, int $id): RedirectResponse
    {
        $model = $group->model();
        $entry = $model::query()->findOrFail($id);

        try {
            $entry->deleteOrFail();
        } catch (QueryException $exception) {
            // MySQL dan SQLite menolak penghapusan jika ada referensi RESTRICT.
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            $restricted = $driverCode === 1451
                || (in_array($driverCode, [19, 787, 1811], true) && str_contains($exception->getMessage(), 'FOREIGN KEY constraint failed'));

            if (! $restricted) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'deletion' => 'Kategori ini masih digunakan. Nonaktifkan jika tidak ingin menawarkannya pada pengajuan baru.',
            ]);
        }

        return back();
    }

    private function saveEntry(Request $request, MasterData $entry): void
    {
        $unique = Rule::unique($entry->getTable(), 'name');

        if ($entry->exists) {
            $unique->ignore($entry);
        }

        $data = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:150', $unique],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer', 'between:0,65535'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.string' => 'Nama harus berupa teks.',
            'name.max' => 'Nama maksimal 150 karakter.',
            'name.unique' => 'Nama ini sudah digunakan dalam kelompok yang sama.',
            'description.string' => 'Deskripsi harus berupa teks.',
            'description.max' => 'Deskripsi maksimal 2.000 karakter.',
            'sort_order.required' => 'Urutan wajib diisi.',
            'sort_order.integer' => 'Masukkan bilangan bulat.',
            'sort_order.between' => 'Urutan harus antara 0 dan 65.535.',
            'is_active.required' => 'Pilih status kategori.',
            'is_active.boolean' => 'Status kategori tidak valid.',
        ]);

        try {
            $entry->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => 'Nama atau slug sudah digunakan. Muat ulang dan coba lagi.',
            ]);
        }
    }
}
