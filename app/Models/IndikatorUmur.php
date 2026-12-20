<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated Tidak lagi dipakai pada halaman Ringkasan baru (digantikan ImporTahun & DataKetenagakerjaan).
 *             Dipertahankan sementara untuk halaman Tabel Statistik sampai pembersihan disetujui.
 */
class IndikatorUmur extends Model
{
    protected $table = 'indikator_umur';

    protected $fillable = [
        'tahun',
        'kelompok_umur',
        'angkatan_kerja_l',
        'angkatan_kerja_p',
        'angkatan_kerja_total',
        'penganggur_l',
        'penganggur_p',
        'penganggur_total',
        'usia_kerja_l',
        'usia_kerja_p',
        'usia_kerja_total',
        'tpak_l',
        'tpak_p',
        'tpak_total',
        'setengah_penganggur',
        'paruh_waktu',
        'is_sample',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'angkatan_kerja_l' => 'integer',
        'angkatan_kerja_p' => 'integer',
        'angkatan_kerja_total' => 'integer',
        'penganggur_l' => 'integer',
        'penganggur_p' => 'integer',
        'penganggur_total' => 'integer',
        'usia_kerja_l' => 'integer',
        'usia_kerja_p' => 'integer',
        'usia_kerja_total' => 'integer',
        'tpak_l' => 'float',
        'tpak_p' => 'float',
        'tpak_total' => 'float',
        'setengah_penganggur' => 'integer',
        'paruh_waktu' => 'integer',
        'is_sample' => 'boolean',
    ];
}
