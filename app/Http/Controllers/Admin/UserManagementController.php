<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ManageAcademicUser;
use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Queries\Admin\UserListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class UserManagementController extends Controller
{
    public function index(Request $request, UserListQuery $list): Response
    {
        $filters = $list->filters($request);
        $query = $list->base($filters);
        $term = trim($filters['q'] ?? '');

        // Terapkan semua filter selain status akun saat menghitung isi setiap kartu.
        $totals = (clone $query)->select('u.account_status')->selectRaw('COUNT(*) AS amount')
            ->groupBy('u.account_status')->pluck('amount', 'u.account_status');

        $counts = ['all' => 0];
        foreach (AccountStatus::cases() as $status) {
            $count = (int) $totals->get($status->value, 0);
            $counts[$status->value] = $count;
            $counts['all'] += $count;
        }

        $list->withAccountStatus($query, $filters);

        $total = $counts[$filters['status'] ?? 'all'];
        $page = min((int) ($filters['page'] ?? 1), max(1, (int) ceil($total / 10)));
        unset($filters['page']);
        $users = $list->ordered($query)
            ->paginate(10, ['*'], 'page', $page, $total)->appends($filters);

        $data = ['users' => $users, 'filters' => $filters];

        if ($request->expectsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json($data)->header('Cache-Control', 'private, no-store');
        }

        $years = DB::table('student_profiles')->distinct()->orderByDesc('cohort_year')->pluck('cohort_year');
        $data['filters'] = [
            'q' => $term,
            'role' => $filters['role'] ?? '',
            'status' => $filters['status'] ?? '',
            'academic_status' => $filters['academic_status'] ?? '',
            'cohort_year' => (string) ($filters['cohort_year'] ?? ''),
        ];
        $response = Inertia::render('admin/users/index', [
            ...$data,
            'counts' => $counts,
            'years' => $years,
            'currentYear' => now()->year,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function store(Request $request, ManageAcademicUser $accounts): RedirectResponse
    {
        $accounts->save($request->all());

        return back()->with('status', 'Akun dibuat. Undangan aktivasi belum dikirim.');
    }

    public function update(Request $request, int $id, ManageAcademicUser $accounts): RedirectResponse
    {
        $accounts->save($request->all(), $id);

        return back()->with('status', 'Data pengguna diperbarui.');
    }

    public function status(Request $request, int $id, ManageAcademicUser $accounts): RedirectResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        $status = $accounts->setEnabled($id, $request->boolean('enabled'));

        return back()->with('status', 'Status akun sekarang '.$status->label().'.');
    }
}
