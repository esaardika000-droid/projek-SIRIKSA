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
        Schema::table('petugas_satpol_pps', function (Blueprint $table): void {
            $table->dropForeign(['wilayah_linmas_id']);
            $table->unsignedBigInteger('wilayah_linmas_id')->nullable()->change();
            $table->foreign('wilayah_linmas_id')
                ->references('id')
                ->on('wilayah_linmas')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('petugas_satpol_pps', function (Blueprint $table): void {
            $table->dropForeign(['wilayah_linmas_id']);
            $table->unsignedBigInteger('wilayah_linmas_id')->nullable(false)->change();
            $table->foreign('wilayah_linmas_id')
                ->references('id')
                ->on('wilayah_linmas')
                ->restrictOnDelete();
        });
    }
};
