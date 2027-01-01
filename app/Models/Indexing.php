<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'description', 'is_active', 'sort_order'])]
class Indexing extends MasterData
{
    protected $table = 'indexings';

    /** @return BelongsToMany<ArticleDetail, $this> */
    public function articleDetails(): BelongsToMany
    {
        return $this->belongsToMany(ArticleDetail::class, 'article_detail_indexing', 'indexing_id', 'publication_id');
    }
}
