<?php

namespace App\Enums;

enum PublicationActivityEvent: string
{
    case Correction = 'correction';
    case CatalogPublished = 'catalog_published';
    case CatalogUnpublished = 'catalog_unpublished';

    public function label(): string
    {
        return match ($this) {
            self::Correction => 'Koreksi publikasi',
            self::CatalogPublished => 'Diterbitkan ke katalog',
            self::CatalogUnpublished => 'Disembunyikan dari katalog',
        };
    }
}
