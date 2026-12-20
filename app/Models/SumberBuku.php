<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SumberBuku extends Model
{
    protected $table = 'sumber_buku';

    protected $fillable = [
        'tahun',
        'nama_berkas',
        'status_impor',
        'diunggah_oleh',
        'tanggal_unggah',
        'is_sample',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'tanggal_unggah' => 'datetime',
        'is_sample' => 'boolean',
    ];

    public function pengunggah()
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
