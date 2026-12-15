<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Author extends Model
{
    protected $fillable = [
        'publikasi_id',
        'user_id',
        'urutan_author',
        'status_klaim',
    ];

    protected function casts(): array
    {
        return [
            'urutan_author' => 'integer',
        ];
    }

    public function publikasi(): BelongsTo
    {
        return $this->belongsTo(Publikasi::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
