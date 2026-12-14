<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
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
            $table->string('jenis_layanan_tugas', 255)->default('Pemantauan lapangan');
            $table->unsignedInteger('realisasi_waktu_menit')->nullable();
            $table->boolean('sesuai_prosedur')->default(false);
            $table->boolean('sesuai_biaya')->default(false);
        });

        DB::table('pemantauan_petugas_satpol_pps')
            ->whereNotNull('realisasi_durasi_menit')
            ->update([
                'realisasi_waktu_menit' => DB::raw('realisasi_durasi_menit'),
            ]);

        DB::table('pemantauan_petugas_satpol_pps')
            ->update([
                'sesuai_prosedur' => DB::raw('prosedur_sesuai'),
            ]);

        DB::table('pemantauan_petugas_satpol_pps')
            ->whereIn('status_biaya', ['gratis', 'sesuai_standar'])
            ->update(['sesuai_biaya' => true]);

        DB::table('pemantauan_petugas_satpol_pps')
            ->select(['id', 'laporan_id', 'laporan_keamanan_id'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $pemantauans): void {
                $laporanIds = $pemantauans->pluck('laporan_id')->filter()->unique()->values();
                $laporanKeamananIds = $pemantauans->pluck('laporan_keamanan_id')->filter()->unique()->values();

                $jenisLayanan = $laporanIds->isEmpty()
                    ? collect()
                    : DB::table('laporans')
                        ->join('layanans', 'layanans.id', '=', 'laporans.layanan_id')
                        ->whereIn('laporans.id', $laporanIds)
                        ->pluck('layanans.nama_layanan', 'laporans.id');
                $jenisKejadian = $laporanKeamananIds->isEmpty()
                    ? collect()
                    : DB::table('laporan_keamanans')
                        ->whereIn('id', $laporanKeamananIds)
                        ->pluck('jenis_kejadian', 'id');

                foreach ($pemantauans as $pemantauan) {
                    $jenisTugas = $pemantauan->laporan_id !== null
                        ? ($jenisLayanan[$pemantauan->laporan_id] ?? null)
                        : null;
                    $jenisTugas ??= $pemantauan->laporan_keamanan_id !== null
                        ? ($jenisKejadian[$pemantauan->laporan_keamanan_id] ?? null)
                        : null;

                    if ($jenisTugas !== null) {
                        DB::table('pemantauan_petugas_satpol_pps')
                            ->where('id', $pemantauan->id)
                            ->update(['jenis_layanan_tugas' => $jenisTugas]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table) {
            $table->dropColumn([
                'jenis_layanan_tugas',
                'realisasi_waktu_menit',
                'sesuai_prosedur',
                'sesuai_biaya',
            ]);
        });
    }
};
