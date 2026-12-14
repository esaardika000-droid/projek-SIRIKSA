<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pemantauan_petugas_satpol_pp_progress_histories')) {
            Schema::create('pemantauan_petugas_satpol_pp_progress_histories', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('pemantauan_petugas_satpol_pp_id');
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('action', 40);
                $table->json('before')->nullable();
                $table->json('after')->nullable();
                $table->timestamps();
            });
        }

        $foreignKeys = collect(Schema::getForeignKeys(
            'pemantauan_petugas_satpol_pp_progress_histories',
        ))
            ->pluck('name')
            ->all();

        Schema::table('pemantauan_petugas_satpol_pp_progress_histories', function (Blueprint $table) use ($foreignKeys): void {
            if (! in_array('pspph_task_fk', $foreignKeys, true)) {
                $table->foreign(
                    'pemantauan_petugas_satpol_pp_id',
                    'pspph_task_fk',
                )
                    ->references('id')
                    ->on('pemantauan_petugas_satpol_pps')
                    ->cascadeOnDelete();
            }

            if (! in_array('pspph_actor_fk', $foreignKeys, true)) {
                $table->foreign('actor_user_id', 'pspph_actor_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }
        });

        $indexes = collect(Schema::getIndexes(
            'pemantauan_petugas_satpol_pp_progress_histories',
        ))
            ->pluck('name')
            ->all();

        Schema::table('pemantauan_petugas_satpol_pp_progress_histories', function (Blueprint $table) use ($indexes): void {
            if (! in_array('pspph_task_created_idx', $indexes, true)) {
                $table->index(
                    ['pemantauan_petugas_satpol_pp_id', 'created_at'],
                    'pspph_task_created_idx',
                );
            }

            if (! in_array('pspph_actor_created_idx', $indexes, true)) {
                $table->index(
                    ['actor_user_id', 'created_at'],
                    'pspph_actor_created_idx',
                );
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pemantauan_petugas_satpol_pp_progress_histories')) {
            return;
        }

        $foreignKeys = collect(Schema::getForeignKeys(
            'pemantauan_petugas_satpol_pp_progress_histories',
        ))
            ->pluck('name')
            ->all();

        Schema::table('pemantauan_petugas_satpol_pp_progress_histories', function (Blueprint $table) use ($foreignKeys): void {
            if (in_array('pspph_task_fk', $foreignKeys, true)) {
                $table->dropForeign('pspph_task_fk');
            }

            if (in_array('pspph_actor_fk', $foreignKeys, true)) {
                $table->dropForeign('pspph_actor_fk');
            }
        });

        Schema::dropIfExists('pemantauan_petugas_satpol_pp_progress_histories');
    }
};
