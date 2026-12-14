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
        Schema::create('personel_linmas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wilayah_linmas_id')->constrained()->restrictOnDelete();
            $table->string('nama');
            $table->string('jabatan_peran');
            $table->string('no_hp_posko')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();

            $table->index(['wilayah_linmas_id', 'status', 'nama']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personel_linmas');
    }
};
