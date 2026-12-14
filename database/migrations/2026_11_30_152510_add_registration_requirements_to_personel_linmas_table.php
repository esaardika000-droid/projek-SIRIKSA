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
        Schema::table('personel_linmas', function (Blueprint $table) {
            $table->date('tanggal_lahir')->nullable();
            $table->boolean('sehat_jasmani')->nullable();
            $table->boolean('siap_bertugas')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('personel_linmas', function (Blueprint $table) {
            $table->dropColumn(['tanggal_lahir', 'sehat_jasmani', 'siap_bertugas']);
        });
    }
};
