<?php

namespace App\Enums;

use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\Indexing;
use App\Models\IntellectualPropertyType;
use App\Models\MasterData;

enum MasterDataGroup: string
{
    case FieldOfStudy = 'bidang-keilmuan';
    case ArticleType = 'jenis-artikel';
    case BookType = 'jenis-buku';
    case IntellectualPropertyType = 'jenis-hki';
    case Indexing = 'indeksasi-publikasi';

    public function label(): string
    {
        return match ($this) {
            self::FieldOfStudy => 'Bidang Keilmuan',
            self::ArticleType => 'Jenis Artikel',
            self::BookType => 'Jenis Buku',
            self::IntellectualPropertyType => 'Jenis HKI',
            self::Indexing => 'Indeksasi Publikasi',
        };
    }

    /** @return class-string<MasterData> */
    public function model(): string
    {
        return match ($this) {
            self::FieldOfStudy => FieldOfStudy::class,
            self::ArticleType => ArticleType::class,
            self::BookType => BookType::class,
            self::IntellectualPropertyType => IntellectualPropertyType::class,
            self::Indexing => Indexing::class,
        };
    }
}
