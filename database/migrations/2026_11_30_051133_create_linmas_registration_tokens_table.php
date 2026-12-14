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
        Schema::create('linmas_registration_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->text('token_encrypted')->nullable();
            $table->timestamps();
        });

        DB::table('linmas_registration_tokens')->insert([
            'id' => 1,
            'token_hash' => null,
            'token_encrypted' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('linmas_registration_tokens');
    }
};
