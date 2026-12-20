<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataKetenagakerjaan extends Model
{
    protected $table = 'data_ketenagakerjaan';

    protected $fillable = [
        'impor_tahun_id',
        'tahun',
        'kelompok_data',
        'kategori',
        'jenis_kelamin',
        'metrik',
        'nilai',
    ];

    protected $casts = [
        'impor_tahun_id' => 'integer',
        'tahun' => 'integer',
        'nilai' => 'integer',
    ];

    public function imporTahun(): BelongsTo
    {
        return $this->belongsTo(ImporTahun::class, 'impor_tahun_id');
    }
}
