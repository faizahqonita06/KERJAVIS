<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated Tidak lagi dipakai pada halaman Ringkasan baru (digantikan ImporTahun & DataKetenagakerjaan).
 *             Dipertahankan sementara untuk halaman Tabel Statistik sampai pembersihan disetujui.
 */
class StrukturPekerjaan extends Model
{
    protected $table = 'struktur_pekerjaan';

    protected $fillable = [
        'tahun',
        'jenis',
        'kategori',
        'urutan',
        'jumlah_l',
        'jumlah_p',
        'jumlah_total',
        'is_valid',
        'is_sample',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'urutan' => 'integer',
        'jumlah_l' => 'integer',
        'jumlah_p' => 'integer',
        'jumlah_total' => 'integer',
        'is_valid' => 'boolean',
        'is_sample' => 'boolean',
    ];
}
