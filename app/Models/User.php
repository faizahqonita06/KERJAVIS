<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'peran',
        'status_aktif',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'status_aktif' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function isPegawai(): bool
    {
        return $this->peran === 'pegawai' || $this->peran === 'admin';
    }

    public function canEditNotes(): bool
    {
        return $this->status_aktif && $this->isPegawai();
    }

    public function canImport(): bool
    {
        return $this->status_aktif && $this->isPegawai();
    }

    public function catatanSorotan()
    {
        return $this->hasMany(CatatanSorotan::class, 'diedit_oleh');
    }

    public function sumberBuku()
    {
        return $this->hasMany(SumberBuku::class, 'diunggah_oleh');
    }
}
