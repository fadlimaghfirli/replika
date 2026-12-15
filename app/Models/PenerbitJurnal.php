<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenerbitJurnal extends Model
{
    protected $fillable = [
        'nama_jurnal',
        'akreditasi',
        'institusi',
    ];

    protected function casts(): array
    {
        return [];
    }

    public function publikasis(): HasMany
    {
        return $this->hasMany(Publikasi::class);
    }
}
