<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'description', 'is_active', 'sort_order'])]
class IntellectualPropertyType extends MasterData
{
    protected $table = 'intellectual_property_types';
}
