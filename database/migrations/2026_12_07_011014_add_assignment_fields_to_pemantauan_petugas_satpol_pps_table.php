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
        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table) {
            $table->string('status_tugas', 24)->default('menunggu');
            $table->string('prioritas', 16)->default('sedang');
            $table->text('catatan_tindak_lanjut')->nullable();
            $table->string('bukti_lapangan_path')->nullable();
            $table->unsignedBigInteger('layanan_id')->nullable();
            $table->unsignedBigInteger('assigned_by_user_id')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->dateTime('waktu_mulai')->nullable()->change();
            $table->index(['petugas_satpol_pp_id', 'status_tugas'], 'pspps_owner_status_idx');
            $table->index('deadline_at', 'pspps_deadline_idx');
            $table->foreign('layanan_id', 'pspps_layanan_fk')
                ->references('id')
                ->on('layanans')
                ->nullOnDelete();
            $table->foreign('assigned_by_user_id', 'pspps_assigner_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        DB::table('pemantauan_petugas_satpol_pps')
            ->whereNotNull('waktu_selesai')
            ->update(['status_tugas' => 'selesai']);

        DB::table('pemantauan_petugas_satpol_pps')
            ->whereNull('waktu_selesai')
            ->whereNotNull('waktu_mulai')
            ->update(['status_tugas' => 'bertugas']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('pemantauan_petugas_satpol_pps')
            ->whereNull('waktu_mulai')
            ->update(['waktu_mulai' => DB::raw('created_at')]);

        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table) {
            $table->dropForeign('pspps_layanan_fk');
            $table->dropForeign('pspps_assigner_fk');
            $table->dropIndex('pspps_owner_status_idx');
            $table->dropIndex('pspps_deadline_idx');
            $table->dropColumn([
                'status_tugas',
                'prioritas',
                'catatan_tindak_lanjut',
                'bukti_lapangan_path',
                'layanan_id',
                'assigned_by_user_id',
                'deadline_at',
            ]);
            $table->dateTime('waktu_mulai')->nullable(false)->change();
        });
    }
};
