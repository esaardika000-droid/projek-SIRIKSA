<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEMO_TASKS = [
        [
            'nip_nrp' => 'DEMO-SATPOL-001',
            'jenis_layanan_tugas' => 'Penanganan gangguan ketertiban',
            'demo_key' => 'satpol-demo:tibumtranmas',
        ],
        [
            'nip_nrp' => 'DEMO-SATPOL-002',
            'jenis_layanan_tugas' => 'Penegakan Peraturan Daerah',
            'demo_key' => 'satpol-demo:perda',
        ],
        [
            'nip_nrp' => 'DEMO-SATPOL-003',
            'jenis_layanan_tugas' => 'Respons cepat lapangan',
            'demo_key' => 'satpol-demo:linmas',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('pemantauan_petugas_satpol_pps')) {
            return;
        }

        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
            if (! Schema::hasColumn('pemantauan_petugas_satpol_pps', 'catatan_lapangan')) {
                $table->text('catatan_lapangan')->nullable();
            }

            if (! Schema::hasColumn('pemantauan_petugas_satpol_pps', 'rekomendasi_manual')) {
                $table->text('rekomendasi_manual')->nullable();
            }

            if (! Schema::hasColumn('pemantauan_petugas_satpol_pps', 'status_tugas')) {
                $table->string('status_tugas', 24)->default('siaga');
            }

            if (! Schema::hasColumn('pemantauan_petugas_satpol_pps', 'demo_key')) {
                $table->string('demo_key', 80)->nullable();
            }
        });

        if (Schema::hasColumn('pemantauan_petugas_satpol_pps', 'status_tugas')) {
            Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
                $table->string('status_tugas', 24)->default('siaga')->change();
            });
        }

        $indexNames = collect(Schema::getIndexes('pemantauan_petugas_satpol_pps'))
            ->pluck('name')
            ->all();

        if (! in_array('pspps_demo_key_unique', $indexNames, true)) {
            Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
                $table->unique('demo_key', 'pspps_demo_key_unique');
            });
        }

        if (! Schema::hasTable('petugas_satpol_pps')) {
            return;
        }

        foreach (self::DEMO_TASKS as $demoTask) {
            $taskIds = DB::table('pemantauan_petugas_satpol_pps as task')
                ->join(
                    'petugas_satpol_pps as officer',
                    'officer.id',
                    '=',
                    'task.petugas_satpol_pp_id',
                )
                ->where('officer.nip_nrp', $demoTask['nip_nrp'])
                ->where('task.jenis_layanan_tugas', $demoTask['jenis_layanan_tugas'])
                ->where('task.catatan', 'Simulasi demonstrasi; bukan catatan petugas atau kejadian nyata.')
                ->whereNull('task.demo_key')
                ->whereNull('task.catatan_lapangan')
                ->whereNull('task.rekomendasi_manual')
                ->pluck('task.id');

            if ($taskIds->count() !== 1) {
                continue;
            }

            DB::table('pemantauan_petugas_satpol_pps')
                ->where('id', $taskIds->first())
                ->update(['demo_key' => $demoTask['demo_key']]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('pemantauan_petugas_satpol_pps')) {
            return;
        }

        $indexNames = collect(Schema::getIndexes('pemantauan_petugas_satpol_pps'))
            ->pluck('name')
            ->all();

        if (in_array('pspps_demo_key_unique', $indexNames, true)) {
            Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
                $table->dropUnique('pspps_demo_key_unique');
            });
        }

        if (Schema::hasColumn('pemantauan_petugas_satpol_pps', 'demo_key')) {
            Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
                $table->dropColumn('demo_key');
            });
        }
    }
};
