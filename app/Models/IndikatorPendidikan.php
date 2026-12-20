<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated Tidak lagi dipakai pada halaman Ringkasan baru (digantikan ImporTahun & DataKetenagakerjaan).
 *             Dipertahankan sementara untuk halaman Tabel Statistik sampai pembersihan disetujui.
 */
class IndikatorPendidikan extends Model
{
    protected $table = 'indikator_pendidikan';

    protected $fillable = [
        'tahun',
        'kelompok_pendidikan',
        'penduduk_bekerja_l',
        'penduduk_bekerja_p',
        'penduduk_bekerja_total',
        'penganggur_l',
        'penganggur_p',
        'penganggur_total',
        'angkatan_kerja_l',
        'angkatan_kerja_p',
        'angkatan_kerja_total',
        'usia_kerja_l',
        'usia_kerja_p',
        'usia_kerja_total',
        'is_sample',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'penduduk_bekerja_l' => 'integer',
        'penduduk_bekerja_p' => 'integer',
        'penduduk_bekerja_total' => 'integer',
        'penganggur_l' => 'integer',
        'penganggur_p' => 'integer',
        'penganggur_total' => 'integer',
        'angkatan_kerja_l' => 'integer',
        'angkatan_kerja_p' => 'integer',
        'angkatan_kerja_total' => 'integer',
        'usia_kerja_l' => 'integer',
        'usia_kerja_p' => 'integer',
        'usia_kerja_total' => 'integer',
        'is_sample' => 'boolean',
    ];
}
