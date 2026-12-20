<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatCatatan extends Model
{
    protected $table = 'riwayat_catatan';

    protected $fillable = [
        'catatan_sorotan_id',
        'teks',
        'diubah_oleh',
    ];

    public function catatanSorotan()
    {
        return $this->belongsTo(CatatanSorotan::class, 'catatan_sorotan_id');
    }

    public function pengubah()
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
