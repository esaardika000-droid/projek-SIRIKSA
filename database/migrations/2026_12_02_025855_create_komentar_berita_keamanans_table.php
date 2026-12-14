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
        Schema::create('komentar_berita_keamanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('berita_keamanan_id')
                ->constrained(indexName: 'snc_news_fk')
                ->cascadeOnDelete();
            $table->string('nama_pengirim', 100);
            $table->text('isi_komentar');
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->index(
                ['berita_keamanan_id', 'is_visible', 'created_at'],
                'snc_news_visible_created_idx',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('komentar_berita_keamanans');
    }
};
