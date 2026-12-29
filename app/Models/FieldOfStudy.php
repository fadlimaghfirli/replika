<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'description', 'is_active', 'sort_order'])]
class FieldOfStudy extends MasterData
{
    protected $table = 'fields_of_study';
}
