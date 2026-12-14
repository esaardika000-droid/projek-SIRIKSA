<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pemantauan_petugas_satpol_pps')) {
            return;
        }

        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
            if (! Schema::hasColumn('pemantauan_petugas_satpol_pps', 'deskripsi_tugas')) {
                $table->text('deskripsi_tugas')->nullable();
            }

            if (! Schema::hasColumn('pemantauan_petugas_satpol_pps', 'checklist_sop')) {
                $table->json('checklist_sop')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pemantauan_petugas_satpol_pps')) {
            return;
        }

        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
            if (Schema::hasColumn('pemantauan_petugas_satpol_pps', 'checklist_sop')) {
                $table->dropColumn('checklist_sop');
            }

            if (Schema::hasColumn('pemantauan_petugas_satpol_pps', 'deskripsi_tugas')) {
                $table->dropColumn('deskripsi_tugas');
            }
        });
    }
};
