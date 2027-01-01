<?php

namespace App\Enums;

enum PublicationType: string
{
    case Article = 'article';
    case Book = 'book';
    case Hki = 'hki';

    public function label(): string
    {
        return match ($this) {
            self::Article => 'Artikel',
            self::Book => 'Buku',
            self::Hki => 'HKI',
        };
    }
}
