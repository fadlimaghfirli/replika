<?php

namespace App\Queries\Admin;

use App\Enums\AcademicStatus;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserListQuery
{
    /** @return array<string, mixed> */
    public function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in([UserRole::Mahasiswa->value, UserRole::Dosen->value])],
            'status' => ['nullable', Rule::enum(AccountStatus::class)],
            'academic_status' => ['nullable', Rule::enum(AcademicStatus::class)],
            'cohort_year' => ['nullable', 'integer', 'digits:4'],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000000'],
        ]);
    }

    /** @param array<string, mixed> $filters */
    public function base(array $filters): Builder
    {
        $query = DB::table('users as u')
            ->leftJoin('student_profiles as s', 's.user_id', '=', 'u.id')
            ->leftJoin('lecturer_profiles as l', 'l.user_id', '=', 'u.id')
            ->whereIn('u.role', [UserRole::Mahasiswa->value, UserRole::Dosen->value])
            ->select([
                'u.id', 'u.name', 'u.role', 'u.email', 'u.whatsapp_number',
                'u.account_status', 'u.email_verified_at', 's.nim', 's.cohort_year',
                's.academic_status', 'l.nidn', 'l.nip',
            ]);

        $columns = [
            'role' => 'u.role',
            'academic_status' => 's.academic_status',
            'cohort_year' => 's.cohort_year',
        ];

        foreach ($columns as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }

        $term = trim($filters['q'] ?? '');
        if ($term !== '') {
            $like = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($nested) use ($like): void {
                foreach (['u.name', 'u.email', 's.nim', 'l.nidn', 'l.nip'] as $column) {
                    $nested->orWhereRaw("$column LIKE ? ESCAPE '!'", [$like]);
                }
            });
        }

        return $query;
    }

    /** @param array<string, mixed> $filters */
    public function withAccountStatus(Builder $query, array $filters): Builder
    {
        if (isset($filters['status'])) {
            $query->where('u.account_status', $filters['status']);
        }

        return $query;
    }

    public function ordered(Builder $query): Builder
    {
        return $query->orderBy('u.name')->orderBy('u.id');
    }
}
