<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @deprecated Tidak lagi dipakai pada halaman Ringkasan baru (digantikan ImporTahun & DataKetenagakerjaan).
 *             Dipertahankan sementara untuk halaman Tabel Statistik sampai pembersihan disetujui.
 */
class IndikatorUmum extends Model
{
    protected $table = 'indikator_umum';

    protected $fillable = [
        'tahun',
        'usia_kerja_l',
        'usia_kerja_p',
        'usia_kerja_total',
        'angkatan_kerja_l',
        'angkatan_kerja_p',
        'angkatan_kerja_total',
        'bekerja_l',
        'bekerja_p',
        'bekerja_total',
        'penganggur_l',
        'penganggur_p',
        'penganggur_total',
        'bukan_ak_sekolah',
        'bukan_ak_rt',
        'bukan_ak_lainnya',
        'pekerja_informal_l',
        'pekerja_informal_p',
        'pekerja_informal_total',
        'bekerja_kurang_35_l',
        'bekerja_kurang_35_p',
        'bekerja_kurang_35_total',
        'bekerja_lebih_40_l',
        'bekerja_lebih_40_p',
        'bekerja_lebih_40_total',
        'is_sample',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'usia_kerja_l' => 'integer',
        'usia_kerja_p' => 'integer',
        'usia_kerja_total' => 'integer',
        'angkatan_kerja_l' => 'integer',
        'angkatan_kerja_p' => 'integer',
        'angkatan_kerja_total' => 'integer',
        'bekerja_l' => 'integer',
        'bekerja_p' => 'integer',
        'bekerja_total' => 'integer',
        'penganggur_l' => 'integer',
        'penganggur_p' => 'integer',
        'penganggur_total' => 'integer',
        'bukan_ak_sekolah' => 'integer',
        'bukan_ak_rt' => 'integer',
        'bukan_ak_lainnya' => 'integer',
        'pekerja_informal_l' => 'integer',
        'pekerja_informal_p' => 'integer',
        'pekerja_informal_total' => 'integer',
        'bekerja_kurang_35_l' => 'integer',
        'bekerja_kurang_35_p' => 'integer',
        'bekerja_kurang_35_total' => 'integer',
        'bekerja_lebih_40_l' => 'integer',
        'bekerja_lebih_40_p' => 'integer',
        'bekerja_lebih_40_total' => 'integer',
        'is_sample' => 'boolean',
    ];
}
