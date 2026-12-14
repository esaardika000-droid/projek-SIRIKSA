<?php

namespace Tests\Feature;

use App\Models\BeritaKeamanan;
use App\Models\FormSubmissionToken;
use App\Models\Kecamatan;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicBeritaKeamananControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_only_the_three_latest_published_security_news(): void
    {
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB001');
        $this->createBerita($wilayah, 'Berita Lama', true);
        $beritaTerbaru = [];

        foreach (range(1, 4) as $number) {
            $beritaTerbaru[] = $this->createBerita($wilayah, 'Berita Terbit '.$number, true);
        }

        $this->createBerita($wilayah, 'Berita Draf', false);

        $this->get(route('public.portal'))
            ->assertOk()
            ->assertSee('Info keamanan terkini')
            ->assertSee($beritaTerbaru[1]->judul)
            ->assertSee($beritaTerbaru[2]->judul)
            ->assertSee($beritaTerbaru[3]->judul)
            ->assertDontSee($beritaTerbaru[0]->judul)
            ->assertDontSee('Berita Draf');
    }

    public function test_public_news_list_filters_by_district_and_hides_drafts(): void
    {
        $wilayahTerpilih = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB002');
        $wilayahLain = $this->createWilayah('Cibugel', 'Jayamekar', 'PUB003');
        $beritaTerpilih = $this->createBerita($wilayahTerpilih, 'Berita Bojongloa', true);
        $this->createBerita($wilayahTerpilih, 'Draf Bojongloa', false);
        $this->createBerita($wilayahLain, 'Berita Jayamekar', true);

        $this->get(route('public.keamanan.index', [
            'kecamatan_id' => $wilayahTerpilih->kecamatan_id,
            'wilayah_linmas_id' => $wilayahTerpilih->id,
        ]))
            ->assertOk()
            ->assertSee($beritaTerpilih->judul)
            ->assertDontSee('Draf Bojongloa')
            ->assertDontSee('Berita Jayamekar');
    }

    public function test_public_news_detail_shows_only_visible_comments_and_escapes_text(): void
    {
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB004');
        $berita = $this->createBerita($wilayah, 'Kewaspadaan Lingkungan', true);
        $berita->komentars()->create([
            'nama_pengirim' => 'Warga Aman',
            'isi_komentar' => '<script>alert(1)</script>',
            'is_visible' => true,
        ]);
        $berita->komentars()->create([
            'nama_pengirim' => 'Komentar Tersembunyi',
            'isi_komentar' => 'Komentar ini tidak boleh tampil.',
            'is_visible' => false,
        ]);

        $this->get(route('public.keamanan.news.show', $berita))
            ->assertOk()
            ->assertSee($berita->judul)
            ->assertSee('Warga Aman')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Komentar Tersembunyi');
    }

    public function test_public_can_submit_a_comment_without_logging_in(): void
    {
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB005');
        $berita = $this->createBerita($wilayah, 'Patroli Malam', true);
        $tokens = $this->get(route('public.keamanan.news.show', $berita))->viewData('formTokens');
        $token = $tokens['comment'];
        $tokenRecord = FormSubmissionToken::query()
            ->whereKey(hash('sha256', $token))
            ->firstOrFail();
        $this->assertNotSame($token, $tokenRecord->token_hash);

        $this->post(route('public.keamanan.news.comments.store', $berita), [
            'form_token' => $token,
            'nama_pengirim' => '',
            'isi_komentar' => '',
        ])->assertSessionHasErrors(['nama_pengirim', 'isi_komentar']);
        $this->assertNull($tokenRecord->fresh()->consumed_at);

        $response = $this->post(route('public.keamanan.news.comments.store', $berita), [
            'form_token' => $token,
            'nama_pengirim' => 'Warga Bojongloa',
            'isi_komentar' => 'Lampu jalan sudah diperbaiki.',
        ]);

        $response->assertRedirect(route('public.keamanan.news.show', $berita).'#komentar');
        $this->assertDatabaseHas('komentar_berita_keamanans', [
            'berita_keamanan_id' => $berita->id,
            'nama_pengirim' => 'Warga Bojongloa',
            'isi_komentar' => 'Lampu jalan sudah diperbaiki.',
            'is_visible' => true,
        ]);
        $this->assertNotNull($tokenRecord->fresh()->consumed_at);

        $this->post(route('public.keamanan.news.comments.store', $berita), [
            'form_token' => $token,
            'nama_pengirim' => 'Warga Bojongloa',
            'isi_komentar' => 'Komentar duplikat.',
        ])->assertSessionHasErrors('form_token');
        $this->assertDatabaseCount('komentar_berita_keamanans', 1);
    }

    public function test_public_comment_masks_phone_and_nik_before_persisting(): void
    {
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB010');
        $berita = $this->createBerita($wilayah, 'Kewaspadaan Data Pribadi', true);
        $tokens = $this->get(route('public.keamanan.news.show', $berita))->viewData('formTokens');

        $this->post(route('public.keamanan.news.comments.store', $berita), [
            'form_token' => $tokens['comment'],
            'nama_pengirim' => 'Warga Uji',
            'isi_komentar' => 'Hubungi 081234567890 atau NIK 1234567890123456 bila diperlukan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('komentar_berita_keamanans', [
            'berita_keamanan_id' => $berita->id,
            'isi_komentar' => 'Hubungi [NOMOR TELEPON DISAMARKAN] atau NIK [NIK DISAMARKAN] bila diperlukan.',
        ]);
        $this->assertDatabaseMissing('komentar_berita_keamanans', [
            'berita_keamanan_id' => $berita->id,
            'isi_komentar' => 'Hubungi 081234567890 atau NIK 1234567890123456 bila diperlukan.',
        ]);
    }

    public function test_public_comment_requires_a_name_and_comment_body(): void
    {
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB006');
        $berita = $this->createBerita($wilayah, 'Informasi Desa', true);

        $this->post(route('public.keamanan.news.comments.store', $berita), [])
            ->assertSessionHasErrors(['nama_pengirim', 'isi_komentar']);

        $this->assertDatabaseCount('komentar_berita_keamanans', 0);
    }

    public function test_public_comment_endpoint_limits_requests_to_five_per_minute(): void
    {
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB007');
        $berita = $this->createBerita($wilayah, 'Informasi Ronda', true);

        foreach (range(1, 5) as $number) {
            $tokens = $this->get(route('public.keamanan.news.show', $berita))->viewData('formTokens');
            $this->post(route('public.keamanan.news.comments.store', $berita), [
                'form_token' => $tokens['comment'],
                'nama_pengirim' => 'Warga '.$number,
                'isi_komentar' => 'Informasi tambahan nomor '.$number,
            ])->assertRedirect();
        }

        $tokens = $this->get(route('public.keamanan.news.show', $berita))->viewData('formTokens');
        $this->post(route('public.keamanan.news.comments.store', $berita), [
            'form_token' => $tokens['comment'],
            'nama_pengirim' => 'Warga Keenam',
            'isi_komentar' => 'Kiriman melewati batas.',
        ])->assertTooManyRequests();

        $this->assertDatabaseCount('komentar_berita_keamanans', 5);
    }

    public function test_draft_news_and_its_photo_are_not_available_to_the_public(): void
    {
        Storage::fake('local');
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB008');
        $berita = $this->createBerita($wilayah, 'Berita Draf', false);
        $berita->update([
            'foto' => UploadedFile::fake()->image('draf.jpg')->store('keamanan/berita', 'local'),
        ]);

        $this->get(route('public.keamanan.news.show', $berita))->assertNotFound();
        $this->get(route('public.keamanan.news.photo', $berita))->assertNotFound();
    }

    public function test_public_can_view_a_photo_attached_to_published_news(): void
    {
        Storage::fake('local');
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'PUB009');
        $berita = $this->createBerita($wilayah, 'Dokumentasi Patroli', true);
        $berita->update([
            'foto' => UploadedFile::fake()->image('patroli.png')->store('keamanan/berita', 'local'),
        ]);

        $this->get(route('public.keamanan.news.photo', $berita))->assertOk();
    }

    private function createWilayah(string $kecamatanName, string $wilayahName, string $kode): WilayahLinmas
    {
        $kecamatan = Kecamatan::query()->create(['nama' => $kecamatanName]);

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => $kode,
            'nama' => $wilayahName,
            'jenis' => 'desa',
        ]);
    }

    private function createBerita(WilayahLinmas $wilayah, string $judul, bool $isPublished): BeritaKeamanan
    {
        return BeritaKeamanan::query()->create([
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'judul' => $judul,
            'kategori' => 'Kejadian',
            'isi_berita' => 'Informasi keamanan wilayah yang telah diverifikasi.',
            'is_published' => $isPublished,
        ]);
    }
}
