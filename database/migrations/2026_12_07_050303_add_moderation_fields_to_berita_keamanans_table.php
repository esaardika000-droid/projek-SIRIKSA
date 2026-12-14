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
        Schema::table('berita_keamanans', function (Blueprint $table) {
            $table->dropForeign(['wilayah_linmas_id']);
            $table->unsignedBigInteger('wilayah_linmas_id')->nullable()->change();
            $table->foreign('wilayah_linmas_id')
                ->references('id')
                ->on('wilayah_linmas')
                ->nullOnDelete();

            $table->string('status', 32)->default('draf')->after('is_published');
            $table->boolean('is_anonymous')->default(false)->after('status');
            $table->string('nama_pengirim', 100)->nullable()->after('is_anonymous');
            $table->text('kontak_pengirim')->nullable()->after('nama_pengirim');
            $table->index(['status', 'created_at']);
        });

        DB::table('berita_keamanans')
            ->where('is_published', true)
            ->update(['status' => 'terbit']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('berita_keamanans')->whereNull('wilayah_linmas_id')->exists()) {
            throw new RuntimeException(
                'Cannot roll back news moderation while a news item has no village/kelurahan assigned.',
            );
        }

        Schema::table('berita_keamanans', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropForeign(['wilayah_linmas_id']);
            $table->dropColumn(['status', 'is_anonymous', 'nama_pengirim', 'kontak_pengirim']);
            $table->unsignedBigInteger('wilayah_linmas_id')->nullable(false)->change();
            $table->foreign('wilayah_linmas_id')
                ->references('id')
                ->on('wilayah_linmas')
                ->cascadeOnDelete();
        });
    }
};
