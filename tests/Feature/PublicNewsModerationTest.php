<?php

namespace Tests\Feature;

use App\Models\BeritaKeamanan;
use App\Models\FormSubmissionToken;
use App\Models\Kecamatan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNewsModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_news_waits_for_approval_and_never_exposes_sender_details(): void
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Buahdua']);
        $formToken = $this->formToken();

        $this->post(route('public.keamanan.news.store'), [
            'form_token' => $formToken,
            'kecamatan_id' => $kecamatan->id,
            'judul' => 'Informasi ronda malam',
            'kategori' => 'Kewaspadaan',
            'isi_berita' => 'Warga melaporkan peningkatan patroli lingkungan malam ini.',
            'is_anonymous' => '1',
            'is_published' => '1',
            'nama_pengirim' => 'Nama Rahasia',
            'kontak_pengirim' => 'kontak-rahasia@example.test',
            'status' => BeritaKeamanan::STATUS_PUBLISHED,
        ])
            ->assertRedirect(route('public.keamanan.index'))
            ->assertSessionHas('success');

        $berita = BeritaKeamanan::query()->where('judul', 'Informasi ronda malam')->firstOrFail();
        $this->assertDatabaseHas('berita_keamanans', [
            'id' => $berita->id,
            'status' => BeritaKeamanan::STATUS_PENDING,
            'is_published' => false,
            'is_anonymous' => true,
            'nama_pengirim' => 'Nama Rahasia',
            'wilayah_linmas_id' => null,
        ]);
        $this->assertSame('kontak-rahasia@example.test', $berita->fresh()->kontak_pengirim);
        $this->assertArrayNotHasKey('kontak_pengirim', $berita->fresh()->toArray());

        $this->get(route('public.keamanan.index'))
            ->assertOk()
            ->assertDontSee($berita->judul)
            ->assertDontSee('kontak-rahasia@example.test');
        $this->get(route('public.keamanan.news.show', $berita))->assertNotFound();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->get(route('admin.berita-keamanan.index'))
            ->assertOk()
            ->assertSee('Anonim')
            ->assertSee('Nama Rahasia')
            ->assertSee('kontak-rahasia@example.test');
        $this->get(route('admin.berita-keamanan.show', $berita))
            ->assertOk()
            ->assertSee('Kontak (khusus Admin)')
            ->assertSee('Setujui &amp; Terbitkan', false);
        $this->post(route('admin.berita-keamanan.approve', $berita))
            ->assertRedirect(route('admin.berita-keamanan.show', $berita));

        $this->assertDatabaseHas('berita_keamanans', [
            'id' => $berita->id,
            'status' => BeritaKeamanan::STATUS_PUBLISHED,
            'is_published' => true,
        ]);
        $this->get(route('public.keamanan.news.show', $berita))
            ->assertOk()
            ->assertSee('Anonim')
            ->assertDontSee('Nama Rahasia')
            ->assertDontSee('kontak-rahasia@example.test');
        $this->get(route('public.keamanan.index'))
            ->assertOk()
            ->assertSee('Anonim')
            ->assertDontSee('kontak-rahasia@example.test');
        $this->get(route('public.portal'))
            ->assertOk()
            ->assertSee('Anonim')
            ->assertDontSee('kontak-rahasia@example.test');
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'updated',
            'auditable_type' => 'berita_keamanan',
            'auditable_id' => $berita->id,
        ]);
    }

    public function test_named_news_is_pending_until_admin_approval_then_displays_only_the_name(): void
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Cibugel']);
        $formToken = $this->formToken();

        $this->post(route('public.keamanan.news.store'), [
            'form_token' => $formToken,
            'kecamatan_id' => $kecamatan->id,
            'judul' => 'Laporan penerangan jalan',
            'kategori' => 'Kejadian',
            'isi_berita' => 'Lampu penerangan jalan di sekitar balai desa padam.',
            'is_anonymous' => '0',
            'nama_pengirim' => 'Rina Warga',
            'kontak_pengirim' => '081234567890',
        ])->assertRedirect(route('public.keamanan.index'));

        $berita = BeritaKeamanan::query()->where('judul', 'Laporan penerangan jalan')->firstOrFail();
        $this->assertDatabaseHas('berita_keamanans', [
            'id' => $berita->id,
            'status' => BeritaKeamanan::STATUS_PENDING,
            'is_published' => false,
            'is_anonymous' => false,
            'nama_pengirim' => 'Rina Warga',
        ]);
        $this->assertSame('081234567890', $berita->fresh()->kontak_pengirim);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->post(route('admin.berita-keamanan.approve', $berita))
            ->assertRedirect(route('admin.berita-keamanan.show', $berita));

        $this->get(route('public.keamanan.news.show', $berita))
            ->assertOk()
            ->assertSee('Rina Warga')
            ->assertDontSee('081234567890');
    }

    public function test_named_news_uses_a_safe_fallback_when_the_sender_leaves_the_name_blank(): void
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Tanjungsari']);

        $this->post(route('public.keamanan.news.store'), [
            'form_token' => $this->formToken(),
            'kecamatan_id' => $kecamatan->id,
            'judul' => 'Penerangan jalan umum',
            'kategori' => 'Kewaspadaan',
            'isi_berita' => 'Penerangan jalan di sekitar lapangan perlu diperiksa.',
            'is_anonymous' => '0',
        ])->assertRedirect(route('public.keamanan.index'));

        $berita = BeritaKeamanan::query()->where('judul', 'Penerangan jalan umum')->firstOrFail();
        $this->assertSame('Warga', $berita->fresh()->nama_pengirim);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->post(route('admin.berita-keamanan.approve', $berita));

        $this->get(route('public.keamanan.news.show', $berita))
            ->assertOk()
            ->assertSee('Dikirim oleh Warga');
    }

    public function test_public_submission_requires_a_district_and_rejects_a_village_from_another_district(): void
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Buahdua']);
        $wilayahLain = $this->createWilayah('Cibugel', 'Jayamekar', 'MOD001');
        $formToken = $this->formToken();

        $this->from(route('public.keamanan.news.create'))
            ->post(route('public.keamanan.news.store'), [
                'form_token' => $formToken,
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayahLain->id,
                'judul' => 'Berita wilayah tidak cocok',
                'kategori' => 'Kejadian',
                'isi_berita' => 'Informasi ini tidak boleh disimpan ke wilayah lain.',
                'is_anonymous' => '0',
            ])
            ->assertSessionHasErrors('wilayah_linmas_id');

        $this->assertDatabaseCount('berita_keamanans', 0);
        $this->assertNull(
            FormSubmissionToken::query()->whereKey(hash('sha256', $formToken))->firstOrFail()->consumed_at,
        );
    }

    public function test_public_news_submission_token_cannot_be_reused(): void
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Sumedang Utara']);
        $formToken = $this->formToken();
        $payload = [
            'form_token' => $formToken,
            'kecamatan_id' => $kecamatan->id,
            'judul' => 'Kegiatan ronda warga',
            'kategori' => 'Kejadian',
            'isi_berita' => 'Kegiatan ronda berlangsung dengan aman.',
            'is_anonymous' => '0',
            'nama_pengirim' => 'Warga',
        ];

        $this->post(route('public.keamanan.news.store'), $payload)->assertRedirect();
        $this->from(route('public.keamanan.news.create'))
            ->followingRedirects()
            ->post(route('public.keamanan.news.store'), $payload)
            ->assertOk()
            ->assertSee('Formulir ini sudah dikirim, kedaluwarsa, atau tidak valid.');

        $this->assertDatabaseCount('berita_keamanans', 1);
    }

    public function test_public_news_submission_is_limited_to_five_requests_per_minute(): void
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Sumedang Selatan']);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.42']);

        foreach (range(1, 5) as $number) {
            $this->post(route('public.keamanan.news.store'), [
                'form_token' => $this->formToken(),
                'kecamatan_id' => $kecamatan->id,
                'judul' => 'Kabar lingkungan '.$number,
                'kategori' => 'Kejadian',
                'isi_berita' => 'Kabar keamanan warga nomor '.$number.' telah dikirim.',
                'is_anonymous' => '0',
            ])->assertRedirect();
        }

        $this->post(route('public.keamanan.news.store'), [
            'form_token' => $this->formToken(),
            'kecamatan_id' => $kecamatan->id,
            'judul' => 'Kabar keenam',
            'kategori' => 'Kejadian',
            'isi_berita' => 'Kiriman keenam harus ditolak oleh pembatasan laju.',
            'is_anonymous' => '0',
        ])->assertTooManyRequests();

        $this->assertDatabaseCount('berita_keamanans', 5);
    }

    public function test_petugas_cannot_approve_public_news(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'MOD002');
        $berita = BeritaKeamanan::query()->create([
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'judul' => 'Menunggu pemeriksaan',
            'kategori' => 'Kejadian',
            'isi_berita' => 'Berita publik menunggu persetujuan admin yang berwenang.',
            'status' => BeritaKeamanan::STATUS_PENDING,
        ]);

        $this->actingAs($petugas)
            ->post(route('admin.berita-keamanan.approve', $berita))
            ->assertForbidden();

        $this->assertSame(BeritaKeamanan::STATUS_PENDING, $berita->fresh()->status);
    }

    public function test_admin_cannot_publish_a_pending_submission_through_the_edit_form_and_can_reject_it(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'MOD003');
        $berita = BeritaKeamanan::query()->create([
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'judul' => 'Menunggu keputusan',
            'kategori' => 'Kejadian',
            'isi_berita' => 'Kiriman ini harus menunggu aksi moderasi yang eksplisit.',
            'status' => BeritaKeamanan::STATUS_PENDING,
            'nama_pengirim' => 'Warga Uji',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.berita-keamanan.update', $berita), [
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'judul' => 'Masih menunggu keputusan',
                'kategori' => 'Kejadian',
                'isi_berita' => 'Perubahan isi tidak boleh melewati pemeriksaan admin.',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.berita-keamanan.show', $berita));

        $this->assertDatabaseHas('berita_keamanans', [
            'id' => $berita->id,
            'status' => BeritaKeamanan::STATUS_PENDING,
            'is_published' => false,
        ]);

        $this->post(route('admin.berita-keamanan.reject', $berita))
            ->assertRedirect(route('admin.berita-keamanan.show', $berita));
        $this->assertDatabaseHas('berita_keamanans', [
            'id' => $berita->id,
            'status' => BeritaKeamanan::STATUS_REJECTED,
            'is_published' => false,
        ]);
        $this->get(route('public.keamanan.news.show', $berita))->assertNotFound();
    }

    private function formToken(): string
    {
        $response = $this->get(route('public.keamanan.news.create'));
        $response->assertOk()
            ->assertSee('name="is_anonymous" value="0" required checked', false);

        return $response->viewData('formToken');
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
}
