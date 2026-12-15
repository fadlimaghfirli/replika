<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => 'string',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen';
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function activeProfile(): ?Model
    {
        return match ($this->role) {
            'admin' => $this->loadMissing('admin')->getRelation('admin'),
            'dosen' => $this->loadMissing('dosen')->getRelation('dosen'),
            'mahasiswa' => $this->loadMissing('mahasiswa')->getRelation('mahasiswa'),
            default => null,
        };
    }

    public function getActiveProfileAttribute(): ?Model
    {
        return $this->activeProfile();
    }

    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class);
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function authors(): HasMany
    {
        return $this->hasMany(Author::class);
    }

    public function publikasis(): BelongsToMany
    {
        return $this->belongsToMany(Publikasi::class, 'authors')
            ->withPivot('urutan_author', 'status_klaim')
            ->withTimestamps();
    }
}
