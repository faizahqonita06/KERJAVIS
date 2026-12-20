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
        Schema::create('impor_tahun', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('nama_file');
            $table->string('sumber');
            $table->text('catatan_definisi')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diunggah_pada');
            $table->timestamps();
        });

        Schema::create('data_ketenagakerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('impor_tahun_id')->constrained('impor_tahun')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('kelompok_data', 32);
            $table->string('kategori', 120);
            $table->string('jenis_kelamin', 16);
            $table->string('metrik', 40);
            $table->unsignedBigInteger('nilai');
            $table->timestamps();

            $table->unique(
                ['tahun', 'kelompok_data', 'kategori', 'jenis_kelamin', 'metrik'],
                'uniq_data_ketenagakerjaan_entri'
            );
            $table->index(['tahun', 'kelompok_data'], 'idx_data_ketenagakerjaan_tahun_kelompok');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_ketenagakerjaan');
        Schema::dropIfExists('impor_tahun');
    }
};
