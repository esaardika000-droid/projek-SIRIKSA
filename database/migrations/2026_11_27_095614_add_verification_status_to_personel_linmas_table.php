<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('personel_linmas', function (Blueprint $table) {
            $table->enum('status', ['aktif', 'nonaktif', 'menunggu_verifikasi', 'ditolak'])
                ->default('aktif')
                ->change();
            $table->text('catatan_penolakan')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('personel_linmas')
            ->whereIn('status', ['menunggu_verifikasi', 'ditolak'])
            ->update(['status' => 'nonaktif']);

        Schema::table('personel_linmas', function (Blueprint $table) {
            $table->dropColumn('catatan_penolakan');
            $table->enum('status', ['aktif', 'nonaktif'])
                ->default('aktif')
                ->change();
        });
    }
};
