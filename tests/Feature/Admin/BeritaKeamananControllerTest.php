<?php

namespace Tests\Feature\Admin;

use App\Models\BeritaKeamanan;
use App\Models\Kecamatan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeritaKeamananControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_load_news_management_pages(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'ADM000');
        $berita = $this->createBerita($wilayah, 'Draf untuk diubah', false);

        $this->actingAs($admin)
            ->get(route('admin.berita-keamanan.index'))
            ->assertOk()
            ->assertSee('Info Keamanan / Berita');

        $this->get(route('admin.berita-keamanan.create'))
            ->assertOk()
            ->assertSee('Buat info keamanan');

        $this->get(route('admin.berita-keamanan.edit', $berita))
            ->assertOk()
            ->assertSee($berita->judul);
    }

    public function test_admin_can_create_published_news_with_a_photo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'ADM001');

        $response = $this->actingAs($admin)->post(route('admin.berita-keamanan.store'), [
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'judul' => 'Waspada Keamanan Lingkungan',
            'kategori' => 'Kewaspadaan',
            'isi_berita' => 'Warga diminta meningkatkan kewaspadaan pada malam hari.',
            'is_published' => '1',
            'foto' => UploadedFile::fake()->image('waspada.jpg'),
        ]);

        $berita = BeritaKeamanan::query()->where('judul', 'Waspada Keamanan Lingkungan')->firstOrFail();
        $response->assertRedirect(route('admin.berita-keamanan.show', $berita));
        $this->assertDatabaseHas('berita_keamanans', [
            'id' => $berita->id,
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'is_published' => true,
        ]);
        Storage::disk('local')->assertExists($berita->foto);
    }

    public function test_petugas_cannot_manage_security_news(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.berita-keamanan.index'))
            ->assertForbidden();
    }

    public function test_admin_can_update_publication_and_moderate_comments(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'ADM002');
        $berita = $this->createBerita($wilayah, 'Draf Kegiatan', false);
        $komentar = $berita->komentars()->create([
            'nama_pengirim' => 'Warga',
            'isi_komentar' => 'Terima kasih atas informasinya.',
            'is_visible' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.berita-keamanan.show', $berita))
            ->assertOk()
            ->assertSee($komentar->isi_komentar);

        $this->actingAs($admin)
            ->put(route('admin.berita-keamanan.update', $berita), [
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'judul' => 'Kegiatan Linmas Diperbarui',
                'kategori' => 'Patroli',
                'isi_berita' => 'Patroli lingkungan dijadwalkan kembali malam ini.',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.berita-keamanan.show', $berita));

        $this->assertSame('Kegiatan Linmas Diperbarui', $berita->fresh()->judul);
        $this->assertTrue($berita->fresh()->is_published);

        $this->post(route('admin.komentar-berita.toggle-visibility', $komentar))
            ->assertRedirect(route('admin.berita-keamanan.show', $berita));

        $this->assertFalse($komentar->fresh()->is_visible);

        $this->delete(route('admin.komentar-berita.destroy', $komentar))
            ->assertRedirect(route('admin.berita-keamanan.show', $berita));

        $this->assertModelMissing($komentar);
    }

    public function test_admin_cannot_assign_a_village_from_another_district(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayahA = $this->createWilayah('Buahdua', 'Bojongloa', 'ADM003');
        $wilayahB = $this->createWilayah('Cibugel', 'Jayamekar', 'ADM004');

        $this->actingAs($admin)
            ->from(route('admin.berita-keamanan.create'))
            ->post(route('admin.berita-keamanan.store'), [
                'kecamatan_id' => $wilayahA->kecamatan_id,
                'wilayah_linmas_id' => $wilayahB->id,
                'judul' => 'Berita Wilayah',
                'kategori' => 'Kejadian',
                'isi_berita' => 'Isi berita yang valid untuk pengujian.',
            ])
            ->assertSessionHasErrors('wilayah_linmas_id');

        $this->assertDatabaseCount('berita_keamanans', 0);
    }

    public function test_admin_rejects_non_image_uploads(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'ADM005');

        $this->actingAs($admin)
            ->from(route('admin.berita-keamanan.create'))
            ->post(route('admin.berita-keamanan.store'), [
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'judul' => 'Kegiatan Patroli',
                'kategori' => 'Patroli',
                'isi_berita' => 'Kegiatan patroli berjalan dengan aman dan tertib.',
                'foto' => UploadedFile::fake()->create('lampiran.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('berita_keamanans', 0);
        Storage::disk('local')->assertDirectoryEmpty('keamanan/berita');
    }

    public function test_admin_deleting_news_removes_its_photo_and_comments(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Buahdua', 'Bojongloa', 'ADM006');
        $berita = $this->createBerita($wilayah, 'Berita yang Dihapus', false);
        $berita->update([
            'foto' => UploadedFile::fake()->image('hapus.png')->store('keamanan/berita', 'local'),
        ]);
        $photoPath = $berita->foto;
        $komentar = $berita->komentars()->create([
            'nama_pengirim' => 'Warga',
            'isi_komentar' => 'Komentar pada berita yang dihapus.',
            'is_visible' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.berita-keamanan.destroy', $berita))
            ->assertRedirect(route('admin.berita-keamanan.index'));

        $this->assertModelMissing($berita);
        $this->assertModelMissing($komentar);
        Storage::disk('local')->assertMissing($photoPath);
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
