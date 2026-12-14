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
        Schema::table('wilayah_linmas', function (Blueprint $table) {
            $table->string('registration_token_hash', 64)->nullable()->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wilayah_linmas', function (Blueprint $table) {
            $table->dropUnique('wilayah_linmas_registration_token_hash_unique');
            $table->dropColumn('registration_token_hash');
        });
    }
};
