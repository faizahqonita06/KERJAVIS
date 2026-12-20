<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImporTahun extends Model
{
    protected $table = 'impor_tahun';

    protected $fillable = [
        'tahun',
        'nama_file',
        'sumber',
        'catatan_definisi',
        'is_sample',
        'diunggah_oleh',
        'diunggah_pada',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'is_sample' => 'boolean',
        'diunggah_pada' => 'datetime',
    ];

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function dataKetenagakerjaan(): HasMany
    {
        return $this->hasMany(DataKetenagakerjaan::class, 'impor_tahun_id');
    }
}
