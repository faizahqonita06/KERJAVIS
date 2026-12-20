<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated Tidak lagi dipakai pada halaman Ringkasan baru (digantikan ImporTahun & DataKetenagakerjaan).
 *             Dipertahankan sementara sampai pembersihan disetujui.
 */
class TptTahunan extends Model
{
    protected $table = 'tpt_tahunan';

    protected $fillable = [
        'tahun',
        'jenis_kelamin',
        'tpt',
        'is_sample',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'tpt' => 'float',
        'is_sample' => 'boolean',
    ];
}
