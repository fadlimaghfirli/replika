<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Mahasiswa = 'mahasiswa';
    case Dosen = 'dosen';

    /**
     * Get the dashboard route name for this role.
     */
    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Mahasiswa => 'mahasiswa.dashboard',
            self::Dosen => 'dosen.dashboard',
        };
    }
}
