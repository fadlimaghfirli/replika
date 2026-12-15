<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publikasi extends Model
{
    protected $fillable = [
        'bidang_ilmu_id',
        'jenis_publikasi_id',
        'penerbit_jurnal_id',
        'admin_id',
        'judul',
        'abstrak',
        'kata_kunci',
        'doi',
        'url_publikasi',
        'tahun_terbit',
        'status_validasi',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tahun_terbit' => 'integer',
        ];
    }

    public function bidangIlmu(): BelongsTo
    {
        return $this->belongsTo(BidangIlmu::class);
    }

    public function jenisPublikasi(): BelongsTo
    {
        return $this->belongsTo(JenisPublikasi::class);
    }

    public function penerbitJurnal(): BelongsTo
    {
        return $this->belongsTo(PenerbitJurnal::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function authors(): HasMany
    {
        return $this->hasMany(Author::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'authors')
            ->withPivot('urutan_author', 'status_klaim')
            ->withTimestamps();
    }

    public function dokumenPublikasis(): HasMany
    {
        return $this->hasMany(DokumenPublikasi::class);
    }
}
