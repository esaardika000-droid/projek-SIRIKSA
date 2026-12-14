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
        Schema::create('petugas_activation_codes', function (Blueprint $table) {
            $table->id();
            $table->char('code_hash', 64)->unique('pac_hash_uq');
            $table->text('code_encrypted');
            $table->foreignId('petugas_satpol_pp_id')
                ->nullable()
                ->constrained('petugas_satpol_pps', 'id', 'pac_petugas_fk')
                ->cascadeOnDelete();
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->constrained('users', 'id', 'pac_creator_fk')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'expires_at'], 'pac_state_exp_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('petugas_activation_codes');
    }
};
