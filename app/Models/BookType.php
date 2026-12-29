<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'description', 'is_active', 'sort_order'])]
class BookType extends MasterData
{
    protected $table = 'book_types';
}
