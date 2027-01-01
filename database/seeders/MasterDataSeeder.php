<?php

namespace Database\Seeders;

use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\FieldOfStudy;
use App\Models\Indexing;
use App\Models\IntellectualPropertyType;
use App\Models\MasterData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedGroup(FieldOfStudy::class, [
                'Rekayasa Perangkat Lunak',
                'Kecerdasan Buatan',
                'Data Science',
                'Jaringan Komputer',
                'Keamanan Siber',
                'Sistem Informasi',
                'Multimedia',
                'Interaksi Manusia dan Komputer',
                'Teknologi Pendidikan',
                'Algoritma dan Pemrograman',
                'Internet of Things',
                'Pengembangan Game',
            ]);

            $this->seedGroup(ArticleType::class, [
                'Jurnal',
                'Prosiding',
            ]);

            $this->seedGroup(BookType::class, [
                'Buku Ajar',
                'Buku Referensi',
                'Monograf',
                'Book Chapter',
            ]);

            $this->seedGroup(Indexing::class, [
                'Scopus', 'Web of Science', 'DOAJ', 'GARUDA', 'EBSCO',
            ]);

            $this->seedGroup(IntellectualPropertyType::class, [
                'Hak Cipta',
                'Paten',
                'Paten Sederhana',
                'Merek',
                'Desain Industri',
                'Rahasia Dagang',
                'Desain Tata Letak Sirkuit Terpadu',
                'Indikasi Geografis',
            ]);
        });
    }

    /**
     * @param  class-string<MasterData>  $model
     * @param  list<string>  $names
     */
    private function seedGroup(string $model, array $names): void
    {
        foreach ($names as $position => $name) {
            $slug = Str::slug($name);

            // Slug tetap sama meskipun admin mengganti nama kategori.
            if ($model::query()->where('slug', $slug)->orWhere('name', $name)->exists()) {
                continue;
            }

            $entry = new $model;
            $entry->name = $name;
            $entry->slug = $slug;
            $entry->sort_order = $position + 1;
            $entry->save();
        }
    }
}
