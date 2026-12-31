<?php

namespace App\Enums;

enum AccountStatus: string
{
    case PendingActivation = 'menunggu_aktivasi';
    case Active = 'aktif';
    case Inactive = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::PendingActivation => 'Menunggu Aktivasi',
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }
}
