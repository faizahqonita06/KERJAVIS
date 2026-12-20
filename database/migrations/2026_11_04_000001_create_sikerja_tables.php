<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Sumber Buku Publikasi
        Schema::create('sumber_buku', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('nama_berkas');
            $table->string('status_impor')->default('selesai');
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('tanggal_unggah');
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // 2. Indikator Umur
        Schema::create('indikator_umur', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('kelompok_umur');
            $table->unsignedInteger('angkatan_kerja_l')->default(0);
            $table->unsignedInteger('angkatan_kerja_p')->default(0);
            $table->unsignedInteger('angkatan_kerja_total')->default(0);
            $table->unsignedInteger('penganggur_l')->default(0);
            $table->unsignedInteger('penganggur_p')->default(0);
            $table->unsignedInteger('penganggur_total')->default(0);
            $table->unsignedInteger('usia_kerja_l')->default(0);
            $table->unsignedInteger('usia_kerja_p')->default(0);
            $table->unsignedInteger('usia_kerja_total')->default(0);
            $table->decimal('tpak_l', 5, 2)->nullable();
            $table->decimal('tpak_p', 5, 2)->nullable();
            $table->decimal('tpak_total', 5, 2)->nullable();
            $table->unsignedInteger('setengah_penganggur')->nullable();
            $table->unsignedInteger('paruh_waktu')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->index(['tahun', 'kelompok_umur']);
        });

        // 3. Indikator Pendidikan
        Schema::create('indikator_pendidikan', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('kelompok_pendidikan');
            $table->unsignedInteger('penduduk_bekerja_l')->default(0);
            $table->unsignedInteger('penduduk_bekerja_p')->default(0);
            $table->unsignedInteger('penduduk_bekerja_total')->default(0);
            $table->unsignedInteger('penganggur_l')->default(0);
            $table->unsignedInteger('penganggur_p')->default(0);
            $table->unsignedInteger('penganggur_total')->default(0);
            $table->unsignedInteger('angkatan_kerja_l')->default(0);
            $table->unsignedInteger('angkatan_kerja_p')->default(0);
            $table->unsignedInteger('angkatan_kerja_total')->default(0);
            $table->unsignedInteger('usia_kerja_l')->default(0);
            $table->unsignedInteger('usia_kerja_p')->default(0);
            $table->unsignedInteger('usia_kerja_total')->default(0);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->index(['tahun', 'kelompok_pendidikan']);
        });

        // 4. Indikator Umum & Kualitas Kerja
        Schema::create('indikator_umum', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->unsignedInteger('usia_kerja_l')->default(0);
            $table->unsignedInteger('usia_kerja_p')->default(0);
            $table->unsignedInteger('usia_kerja_total')->default(0);
            $table->unsignedInteger('angkatan_kerja_l')->default(0);
            $table->unsignedInteger('angkatan_kerja_p')->default(0);
            $table->unsignedInteger('angkatan_kerja_total')->default(0);
            $table->unsignedInteger('bekerja_l')->default(0);
            $table->unsignedInteger('bekerja_p')->default(0);
            $table->unsignedInteger('bekerja_total')->default(0);
            $table->unsignedInteger('penganggur_l')->default(0);
            $table->unsignedInteger('penganggur_p')->default(0);
            $table->unsignedInteger('penganggur_total')->default(0);
            $table->unsignedInteger('bukan_ak_sekolah')->default(0);
            $table->unsignedInteger('bukan_ak_rt')->default(0);
            $table->unsignedInteger('bukan_ak_lainnya')->default(0);
            $table->unsignedInteger('pekerja_informal_l')->default(0);
            $table->unsignedInteger('pekerja_informal_p')->default(0);
            $table->unsignedInteger('pekerja_informal_total')->default(0);
            $table->unsignedInteger('bekerja_kurang_35_l')->default(0);
            $table->unsignedInteger('bekerja_kurang_35_p')->default(0);
            $table->unsignedInteger('bekerja_kurang_35_total')->default(0);
            $table->unsignedInteger('bekerja_lebih_40_l')->default(0);
            $table->unsignedInteger('bekerja_lebih_40_p')->default(0);
            $table->unsignedInteger('bekerja_lebih_40_total')->default(0);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // 5. Struktur Pekerjaan
        Schema::create('struktur_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('jenis'); // status, jam, lapangan
            $table->string('kategori');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->unsignedInteger('jumlah_l')->default(0);
            $table->unsignedInteger('jumlah_p')->default(0);
            $table->unsignedInteger('jumlah_total')->default(0);
            $table->boolean('is_valid')->default(true);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->index(['tahun', 'jenis']);
        });

        // 6. TPT Tahunan
        Schema::create('tpt_tahunan', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('jenis_kelamin'); // semua, laki-laki, perempuan
            $table->decimal('tpt', 5, 2);
            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->unique(['tahun', 'jenis_kelamin']);
        });

        // 7. Temuan Validasi
        Schema::create('temuan_validasi', function (Blueprint $table) {
            $table->id();
            $table->string('tahun');
            $table->string('tabel');
            $table->text('deskripsi');
            $table->string('status'); // selisih, perlu_cek, lolos
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_tinjauan')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // 8. Catatan Sorotan
        Schema::create('catatan_sorotan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique(); // {tahun}|{gender}|{umur}|{pendidikan}
            $table->unsignedSmallInteger('tahun');
            $table->string('jenis_kelamin')->default('semua');
            $table->string('kelompok_umur')->default('SEMUA');
            $table->string('kelompok_pendidikan')->default('SEMUA');
            $table->text('teks');
            $table->foreignId('diedit_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diedit_pada')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
        });

        // 9. Riwayat Catatan
        Schema::create('riwayat_catatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catatan_sorotan_id')->constrained('catatan_sorotan')->cascadeOnDelete();
            $table->text('teks');
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_catatan');
        Schema::dropIfExists('catatan_sorotan');
        Schema::dropIfExists('temuan_validasi');
        Schema::dropIfExists('tpt_tahunan');
        Schema::dropIfExists('struktur_pekerjaan');
        Schema::dropIfExists('indikator_umum');
        Schema::dropIfExists('indikator_pendidikan');
        Schema::dropIfExists('indikator_umur');
        Schema::dropIfExists('sumber_buku');
    }
};
