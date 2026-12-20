<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanSorotan extends Model
{
    protected $table = 'catatan_sorotan';

    protected $fillable = [
        'kunci',
        'tahun',
        'jenis_kelamin',
        'kelompok_umur',
        'kelompok_pendidikan',
        'teks',
        'diedit_oleh',
        'diedit_pada',
        'is_sample',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'diedit_pada' => 'datetime',
        'is_sample' => 'boolean',
    ];

    public function editor()
    {
        return $this->belongsTo(User::class, 'diedit_oleh');
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatCatatan::class, 'catatan_sorotan_id')->latest();
    }
}
