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
        Schema::create('kegiatan_linmas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wilayah_linmas_id')->constrained()->restrictOnDelete();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->timestamp('waktu_kegiatan')->index();
            $table->string('qr_token', 64)->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kegiatan_linmas');
    }
};
