<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPublikasi extends Model
{
    protected $fillable = [
        'publikasi_id',
        'nama_file',
        'file_path',
        'tipe_dokumen',
    ];

    protected function casts(): array
    {
        return [];
    }

    public function publikasi(): BelongsTo
    {
        return $this->belongsTo(Publikasi::class);
    }
}
