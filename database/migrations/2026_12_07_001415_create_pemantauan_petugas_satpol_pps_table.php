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
        Schema::create('pemantauan_petugas_satpol_pps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petugas_satpol_pp_id')->constrained('petugas_satpol_pps')->restrictOnDelete();
            $table->foreignId('laporan_id')->nullable()->constrained('laporans')->nullOnDelete();
            $table->foreignId('laporan_keamanan_id')->nullable()->constrained('laporan_keamanans')->nullOnDelete();
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai')->nullable();
            $table->unsignedSmallInteger('standar_waktu_menit');
            $table->unsignedInteger('realisasi_durasi_menit')->nullable();
            $table->boolean('prosedur_sesuai')->default(false);
            $table->enum('status_biaya', ['gratis', 'sesuai_standar', 'tidak_sesuai']);
            $table->enum('status_kepatuhan', ['sesuai', 'tidak_sesuai'])->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['waktu_selesai', 'status_kepatuhan'], 'satpol_monitor_result_idx');
            $table->index(['petugas_satpol_pp_id', 'waktu_mulai'], 'satpol_monitor_officer_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemantauan_petugas_satpol_pps');
    }
};
