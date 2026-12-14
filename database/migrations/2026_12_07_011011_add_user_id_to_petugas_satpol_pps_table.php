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
        Schema::table('petugas_satpol_pps', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unique('user_id', 'pspps_user_uq');
            $table->foreign('user_id', 'pspps_user_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('petugas_satpol_pps', function (Blueprint $table) {
            $table->dropForeign('pspps_user_fk');
            $table->dropUnique('pspps_user_uq');
            $table->dropColumn('user_id');
        });
    }
};
