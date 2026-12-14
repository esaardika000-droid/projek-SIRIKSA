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
        Schema::create('kegiatan_linmas_personel', function (Blueprint $table) {
            $table->foreignId('kegiatan_linmas_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personel_linmas_id')->constrained()->restrictOnDelete();
            $table->timestamp('hadir_at')->nullable();
            $table->timestamps();

            $table->primary(['kegiatan_linmas_id', 'personel_linmas_id']);
            $table->index(['personel_linmas_id', 'hadir_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kegiatan_linmas_personel');
    }
};
