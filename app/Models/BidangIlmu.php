<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BidangIlmu extends Model
{
    protected $fillable = [
        'nama_bidang',
        'kode',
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
