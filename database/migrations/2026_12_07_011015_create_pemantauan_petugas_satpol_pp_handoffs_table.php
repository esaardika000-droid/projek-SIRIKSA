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
        Schema::create('pemantauan_petugas_satpol_pp_handoffs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pemantauan_petugas_satpol_pp_id');
            $table->unsignedBigInteger('dari_petugas_satpol_pp_id')->nullable();
            $table->unsignedBigInteger('ke_petugas_satpol_pp_id')->nullable();
            $table->unsignedBigInteger('diubah_oleh_user_id')->nullable();
            $table->string('dari_nama', 150)->nullable();
            $table->string('ke_nama', 150);
            $table->string('dari_regu_bidang', 120)->nullable();
            $table->string('ke_regu_bidang', 120);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('pemantauan_petugas_satpol_pp_id', 'psph_task_fk')
                ->references('id')
                ->on('pemantauan_petugas_satpol_pps')
                ->cascadeOnDelete();
            $table->foreign('dari_petugas_satpol_pp_id', 'psph_from_fk')
                ->references('id')
                ->on('petugas_satpol_pps')
                ->nullOnDelete();
            $table->foreign('ke_petugas_satpol_pp_id', 'psph_to_fk')
                ->references('id')
                ->on('petugas_satpol_pps')
                ->nullOnDelete();
            $table->foreign('diubah_oleh_user_id', 'psph_user_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->index(
                ['pemantauan_petugas_satpol_pp_id', 'created_at'],
                'psph_task_created_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemantauan_petugas_satpol_pp_handoffs');
    }
};
