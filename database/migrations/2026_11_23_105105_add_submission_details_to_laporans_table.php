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
        Schema::table('laporans', function (Blueprint $table) {
            $table->string('judul_laporan')->nullable()->after('kontak_pelapor');
            $table->foreignId('wilayah_linmas_id')
                ->nullable()
                ->after('layanan_id')
                ->constrained('wilayah_linmas')
                ->restrictOnDelete();
            $table->text('alamat_lokasi')->nullable()->after('wilayah_linmas_id');
            $table->json('detail_tambahan')->nullable()->after('alamat_lokasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wilayah_linmas_id');
            $table->dropColumn(['judul_laporan', 'alamat_lokasi', 'detail_tambahan']);
        });
    }
};
