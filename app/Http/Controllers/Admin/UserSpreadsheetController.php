<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UserSpreadsheetExport;
use App\Actions\Admin\UserSpreadsheetTemplate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Queries\Admin\UserListQuery;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserSpreadsheetController extends Controller
{
    public function template(UserRole $role, UserSpreadsheetTemplate $templates): StreamedResponse
    {
        abort_unless(in_array($role, [UserRole::Mahasiswa, UserRole::Dosen], true), 404);

        return response()->streamDownload(function () use ($templates, $role): void {
            $spreadsheet = $templates->build($role);

            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'template-impor-'.$role->value.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function export(Request $request, UserListQuery $list, UserSpreadsheetExport $exports): StreamedResponse
    {
        $filters = $list->filters($request);
        $role = isset($filters['role']) ? (string) $filters['role'] : null;
        $query = $list->ordered($list->withAccountStatus($list->base($filters), $filters));

        return response()->streamDownload(function () use ($exports, $query, $role): void {
            $spreadsheet = $exports->build($query, $role);

            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'pengguna-'.($role ?? 'semua').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
