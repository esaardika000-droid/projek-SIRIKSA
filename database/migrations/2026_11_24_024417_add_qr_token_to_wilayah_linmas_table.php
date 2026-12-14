<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wilayah_linmas', function (Blueprint $table) {
            $table->string('qr_token', 64)->nullable()->after('jenis');
        });

        DB::table('wilayah_linmas')
            ->whereNull('qr_token')
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($wilayah) {
                foreach ($wilayah as $area) {
                    do {
                        $token = Str::random(64);
                    } while (DB::table('wilayah_linmas')->where('qr_token', $token)->exists());

                    DB::table('wilayah_linmas')
                        ->where('id', $area->id)
                        ->update(['qr_token' => $token]);
                }
            });

        Schema::table('wilayah_linmas', function (Blueprint $table) {
            $table->unique('qr_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wilayah_linmas', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};
