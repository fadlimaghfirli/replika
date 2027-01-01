<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $names = ['Scopus', 'Web of Science', 'DOAJ', 'GARUDA', 'EBSCO'];
            $ids = [];
            foreach ($names as $position => $name) {
                $slug = Str::slug($name);
                DB::table('indexings')->insertOrIgnore([
                    'name' => $name,
                    'slug' => $slug,
                    'is_active' => true,
                    'sort_order' => $position + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $id = DB::table('indexings')->where('slug', $slug)->value('id');
                if (is_int($id) || is_string($id)) {
                    $ids[strtolower($name)] = (int) $id;
                }
            }

            // Preserve the original column verbatim; map only exact known tokens.
            DB::table('article_details')->whereNotNull('indexing')->chunkById(200, function (Collection $rows) use ($ids): void {
                foreach ($rows as $row) {
                    if (! is_string($row->indexing)) {
                        continue;
                    }
                    $ranks = [];
                    foreach (preg_split('/[,;|]/u', $row->indexing) ?: [] as $token) {
                        $token = strtolower(trim($token));
                        if (isset($ids[$token])) {
                            DB::table('article_detail_indexing')->insertOrIgnore([
                                'publication_id' => $row->publication_id,
                                'indexing_id' => $ids[$token],
                            ]);
                        }
                        if (preg_match('/^sinta\s+([1-6])$/D', $token, $matches) === 1) {
                            $ranks[] = (int) $matches[1];
                        } elseif ($token === 'tidak terakreditasi') {
                            $ranks[] = 0;
                        }
                    }
                    $ranks = array_values(array_unique($ranks));
                    if (count($ranks) === 1) {
                        DB::table('article_details')->where('publication_id', $row->publication_id)
                            ->whereNull('sinta_rank')->update(['sinta_rank' => $ranks[0]]);
                    }
                }
            }, 'publication_id');
        });
    }

    public function down(): void
    {
        // The raw legacy values remain untouched. Schema rollback removes the new tables/column.
    }
};
