<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemuanValidasi extends Model
{
    protected $table = 'temuan_validasi';

    protected $fillable = [
        'tahun',
        'tabel',
        'deskripsi',
        'status',
        'ditinjau_oleh',
        'catatan_tinjauan',
        'is_sample',
    ];

    protected $casts = [
        'is_sample' => 'boolean',
    ];

    public function peninjau()
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }
}
