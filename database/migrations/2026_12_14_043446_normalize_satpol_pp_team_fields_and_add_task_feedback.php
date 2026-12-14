<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BIDANG_LAMA_KE_BARU = [
        'Ketertiban Umum' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
        'Penegakan Perda' => 'Penegakan Produk Hukum Daerah (Perda)',
        'Tindak Cepat' => 'Perlindungan Masyarakat (Linmas)',
    ];

    private const BIDANG_BARU_KE_LAMA = [
        'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)' => 'Ketertiban Umum',
        'Penegakan Produk Hukum Daerah (Perda)' => 'Penegakan Perda',
        'Perlindungan Masyarakat (Linmas)' => 'Tindak Cepat',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table) {
            $table->text('catatan_lapangan')->nullable();
            $table->text('rekomendasi_manual')->nullable();
            $table->string('status_tugas', 24)->default('siaga')->change();
        });

        foreach (self::BIDANG_LAMA_KE_BARU as $bidangLama => $bidangBaru) {
            DB::table('petugas_satpol_pps')
                ->where('regu_bidang', $bidangLama)
                ->update(['regu_bidang' => $bidangBaru]);

            DB::table('pemantauan_petugas_satpol_pp_handoffs')
                ->where('dari_regu_bidang', $bidangLama)
                ->update(['dari_regu_bidang' => $bidangBaru]);

            DB::table('pemantauan_petugas_satpol_pp_handoffs')
                ->where('ke_regu_bidang', $bidangLama)
                ->update(['ke_regu_bidang' => $bidangBaru]);
        }

        DB::table('pemantauan_petugas_satpol_pps')
            ->where('status_tugas', 'menunggu')
            ->update(['status_tugas' => 'siaga']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table) {
            $table->string('status_tugas', 24)->default('menunggu')->change();
        });

        DB::table('pemantauan_petugas_satpol_pps')
            ->where('status_tugas', 'siaga')
            ->update(['status_tugas' => 'menunggu']);

        foreach (self::BIDANG_BARU_KE_LAMA as $bidangBaru => $bidangLama) {
            DB::table('petugas_satpol_pps')
                ->where('regu_bidang', $bidangBaru)
                ->update(['regu_bidang' => $bidangLama]);

            DB::table('pemantauan_petugas_satpol_pp_handoffs')
                ->where('dari_regu_bidang', $bidangBaru)
                ->update(['dari_regu_bidang' => $bidangLama]);

            DB::table('pemantauan_petugas_satpol_pp_handoffs')
                ->where('ke_regu_bidang', $bidangBaru)
                ->update(['ke_regu_bidang' => $bidangLama]);
        }

        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table) {
            $table->dropColumn(['catatan_lapangan', 'rekomendasi_manual']);
        });
    }
};
