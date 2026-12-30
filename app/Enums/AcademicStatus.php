<?php

namespace App\Enums;

enum AcademicStatus: string
{
    case Active = 'aktif';
    case Alumni = 'alumni';
    case Inactive = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Alumni => 'Alumni',
            self::Inactive => 'Nonaktif',
        };
    }
}
