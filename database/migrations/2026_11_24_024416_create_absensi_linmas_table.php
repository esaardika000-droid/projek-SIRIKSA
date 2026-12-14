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
        Schema::create('absensi_linmas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kecamatan_id')->constrained()->restrictOnDelete();
            $table->foreignId('wilayah_linmas_id')->constrained()->restrictOnDelete();
            $table->foreignId('personel_linmas_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama_personel');
            $table->enum('jenis_absensi', ['masuk', 'pulang', 'patroli']);
            $table->timestamp('waktu_absen');
            $table->text('catatan_lokasi')->nullable();
            $table->string('foto_bukti')->nullable();
            $table->timestamps();

            $table->index(['kecamatan_id', 'waktu_absen']);
            $table->index(['wilayah_linmas_id', 'jenis_absensi', 'waktu_absen'], 'absensi_area_type_time_idx');
            $table->index(['personel_linmas_id', 'jenis_absensi', 'waktu_absen'], 'absensi_person_type_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_linmas');
    }
};
