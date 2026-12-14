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
        Schema::create('laporan_keamanans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_tiket')->unique();
            $table->foreignId('wilayah_linmas_id')->constrained()->restrictOnDelete();
            $table->string('jenis_kejadian');
            $table->dateTime('waktu_kejadian');
            $table->text('lokasi_detail');
            $table->text('uraian');
            $table->string('file_bukti')->nullable();
            $table->enum('status', ['baru', 'ditinjau'])->default('baru');
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_keamanans');
    }
};
