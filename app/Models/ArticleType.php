<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'description', 'is_active', 'sort_order'])]
class ArticleType extends MasterData
{
    protected $table = 'article_types';
}
