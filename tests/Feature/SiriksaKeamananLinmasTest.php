<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\LaporanKeamanan;
use App\Models\PersonelLinmas;
use App\Models\User;
use App\Models\WilayahLinmas;
use Database\Seeders\WilayahLinmasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiriksaKeamananLinmasTest extends TestCase
{
    use RefreshDatabase;

    public function test_wilayah_seeder_creates_all_sumedang_regions_and_preserves_admin_edits(): void
    {
        $this->seed(WilayahLinmasSeeder::class);

        $this->assertSame(26, Kecamatan::query()->count());
        $this->assertSame(277, WilayahLinmas::query()->count());
        $this->assertSame(270, WilayahLinmas::query()->where('jenis', 'desa')->count());
        $this->assertSame(7, WilayahLinmas::query()->where('jenis', 'kelurahan')->count());

        $desa = WilayahLinmas::query()->where('nama', 'Bojongloa')->firstOrFail();
        $desa->update(['nama' => 'Bojongloa Disesuaikan']);

        $this->seed(WilayahLinmasSeeder::class);

        $this->assertSame(277, WilayahLinmas::query()->count());
        $this->assertSame('Bojongloa Disesuaikan', $desa->fresh()->nama);
    }

    public function test_public_can_find_active_linmas_personnel_by_village(): void
    {
        $this->seed(WilayahLinmasSeeder::class);
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', 'Bojongloa')
            ->firstOrFail();
        $personelAktif = $wilayah->personelLinmas()->create([
            'nama' => 'Asep Linmas',
            'jabatan_peran' => 'Komandan Regu',
            'no_hp_posko' => '08123456789-PUBLIC-SECRET',
            'tanggal_lahir' => '1980-04-15',
            'sehat_jasmani' => true,
            'siap_bertugas' => true,
            'status' => 'aktif',
        ]);
        $personelAktifLain = $wilayah->personelLinmas()->create([
            'nama' => 'Dadan Linmas',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $wilayahLain = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('id', '!=', $wilayah->id)
            ->firstOrFail();
        $personelWilayahLain = $wilayahLain->personelLinmas()->create([
            'nama' => 'Euis Linmas',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $kecamatanLain = Kecamatan::query()->where('nama', 'Cibugel')->firstOrFail();
        $wilayahKecamatanLain = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatanLain->id)
            ->firstOrFail();
        $personelKecamatanLain = $wilayahKecamatanLain->personelLinmas()->create([
            'nama' => 'Fajar Linmas',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $wilayah->personelLinmas()->create([
            'nama' => 'Personel Nonaktif',
            'jabatan_peran' => 'Anggota',
            'status' => 'nonaktif',
        ]);
        $wilayah->personelLinmas()->create([
            'nama' => 'Pendaftar Menunggu',
            'jabatan_peran' => 'Anggota',
            'status' => 'menunggu_verifikasi',
        ]);
        $wilayah->personelLinmas()->create([
            'nama' => 'Pendaftar Ditolak',
            'jabatan_peran' => 'Anggota',
            'status' => 'ditolak',
        ]);

        $this->get(route('public.keamanan.index', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
        ]))
            ->assertOk()
            ->assertSee($personelAktif->nama)
            ->assertSee($kecamatan->nama)
            ->assertSee($wilayah->nama)
            ->assertDontSee($personelAktif->jabatan_peran)
            ->assertDontSee($personelAktif->no_hp_posko)
            ->assertDontSee('1980-04-15')
            ->assertDontSee('Sehat jasmani')
            ->assertDontSee('Siap bertugas')
            ->assertDontSee('Kontak Posko')
            ->assertDontSee('Personel Nonaktif')
            ->assertDontSee('Pendaftar Menunggu')
            ->assertDontSee('Pendaftar Ditolak');

        $this->get(route('public.keamanan.index', ['kecamatan_id' => $kecamatan->id]))
            ->assertOk()
            ->assertSee($personelAktif->nama)
            ->assertSee($personelWilayahLain->nama)
            ->assertDontSee($personelKecamatanLain->nama);

        $this->get(route('public.keamanan.areas', $kecamatan))
            ->assertOk()
            ->assertJsonCount(14)
            ->assertJsonFragment(['id' => $wilayah->id, 'nama' => 'Bojongloa', 'jenis' => 'desa']);

        $this->get(route('public.keamanan.index', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'q' => 'Asep',
        ]))
            ->assertOk()
            ->assertSee($personelAktif->nama)
            ->assertDontSee($personelAktifLain->nama)
            ->assertDontSee($personelWilayahLain->nama);

        $this->get(route('public.keamanan.index', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'q' => 'Nama Tidak Ada',
        ]))
            ->assertOk()
            ->assertSee('Tidak ditemukan personel Linmas aktif untuk filter yang dipilih');
    }

    public function test_public_directory_lists_active_personnel_by_default_and_preserves_filters_in_pagination(): void
    {
        $this->seed(WilayahLinmasSeeder::class);
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', 'Bojongloa')
            ->firstOrFail();

        foreach (range(1, 21) as $number) {
            $wilayah->personelLinmas()->create([
                'nama' => 'Personel Publik '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'jabatan_peran' => 'Anggota',
                'status' => 'aktif',
            ]);
        }

        $this->get(route('public.keamanan.index'))
            ->assertOk()
            ->assertSee('Personel Publik 01')
            ->assertSee('Personel Publik 20')
            ->assertDontSee('Personel Publik 21');

        $response = $this->get(route('public.keamanan.index', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'q' => 'Personel Publik',
        ]));
        $response->assertOk()
            ->assertSee('Personel Publik 20')
            ->assertDontSee('Personel Publik 21');

        $nextPageUrl = $response->viewData('personel')->nextPageUrl();
        $this->assertIsString($nextPageUrl);
        $this->assertStringContainsString('kecamatan_id='.$kecamatan->id, $nextPageUrl);
        $this->assertStringContainsString('wilayah_linmas_id='.$wilayah->id, $nextPageUrl);
        $this->assertStringContainsString('q=Personel', $nextPageUrl);

        $this->get($nextPageUrl)
            ->assertOk()
            ->assertSee('Personel Publik 21');
    }

    public function test_admin_can_create_update_and_delete_personel_and_edit_wilayah_name(): void
    {
        $this->seed(WilayahLinmasSeeder::class);
        $admin = User::factory()->create();
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', 'Bojongloa')
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.personel-linmas.store'), [
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
                'nama' => 'Dadan Petugas',
                'jabatan_peran' => 'Anggota',
                'no_hp_posko' => '081200001111',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('admin.personel-linmas.index'));

        $personel = PersonelLinmas::query()->where('nama', 'Dadan Petugas')->firstOrFail();
        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'wilayah_linmas_id' => $wilayah->id,
            'status' => 'aktif',
        ]);

        $this->put(route('admin.personel-linmas.update', $personel), [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => 'Dadan Petugas Diperbarui',
            'jabatan_peran' => 'Komandan Regu',
            'no_hp_posko' => '',
            'status' => 'nonaktif',
        ])->assertRedirect(route('admin.personel-linmas.index'));

        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'nama' => 'Dadan Petugas Diperbarui',
            'jabatan_peran' => 'Komandan Regu',
            'status' => 'nonaktif',
        ]);

        $this->put(route('admin.wilayah-linmas.update', $wilayah), [
            'nama' => 'Bojongloa Baru',
        ])->assertRedirect(route('admin.wilayah-linmas.index'));

        $this->assertDatabaseHas('wilayah_linmas', [
            'id' => $wilayah->id,
            'nama' => 'Bojongloa Baru',
        ]);

        $this->delete(route('admin.personel-linmas.destroy', $personel))
            ->assertRedirect(route('admin.personel-linmas.index'));

        $this->assertDatabaseMissing('personel_linmas', ['id' => $personel->id]);
    }

    public function test_public_and_admin_linmas_management_pages_render(): void
    {
        $this->seed(WilayahLinmasSeeder::class);
        $user = User::factory()->create();
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()->where('kecamatan_id', $kecamatan->id)->firstOrFail();
        $personel = $wilayah->personelLinmas()->create([
            'nama' => 'Petugas Wilayah',
            'jabatan_peran' => 'Anggota',
            'no_hp_posko' => '081200009999',
            'status' => 'aktif',
        ]);

        $this->get(route('public.keamanan.index'))
            ->assertOk()
            ->assertSee('Panduan Operasional Linmas')
            ->assertSee('Absensi piket dan patroli melalui QR')
            ->assertSee('data-interaction-entry', false)
            ->assertSee('Cari kecamatan...')
            ->assertSee('Cari nama Linmas...')
            ->assertSee($personel->nama)
            ->assertDontSee($personel->no_hp_posko);
        $this->get(route('public.keamanan.create'))
            ->assertOk()
            ->assertSee('Laporkan kejadian keamanan')
            ->assertSee('Cari desa/kelurahan...');
        $this->get(route('public.reports.create'))
            ->assertOk()
            ->assertSee('Cari kecamatan...')
            ->assertSee('Cari desa/kelurahan...');

        $this->actingAs($user)
            ->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee($wilayah->nama);

        $this->get(route('admin.wilayah-linmas.edit', $wilayah))
            ->assertOk()
            ->assertSee('Ubah nama wilayah');

        $this->get(route('admin.personel-linmas.index'))
            ->assertOk()
            ->assertSee($personel->nama)
            ->assertSee($personel->no_hp_posko)
            ->assertSee('Kontak posko');
        $this->get(route('admin.personel-linmas.index', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'q' => 'Petugas Wilayah',
        ]))
            ->assertOk()
            ->assertSee($personel->nama)
            ->assertSee('value="Petugas Wilayah"', false)
            ->assertSee('data-searchable-select', false);

        $this->get(route('admin.personel-linmas.create'))
            ->assertOk()
            ->assertSee('Tambah personel Linmas');

        $this->get(route('admin.personel-linmas.edit', $personel))
            ->assertOk()
            ->assertSee('Ubah personel Linmas');

        $this->get(route('admin.laporan-keamanan.index'))
            ->assertOk()
            ->assertSee('Inbox laporan keamanan');
    }

    public function test_security_report_is_saved_with_private_evidence_and_receipt(): void
    {
        Storage::fake('local');
        $this->seed(WilayahLinmasSeeder::class);
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()
            ->where('kecamatan_id', $kecamatan->id)
            ->where('nama', 'Bojongloa')
            ->firstOrFail();

        $token = $this->get(route('public.keamanan.create'))->viewData('formToken');
        $response = $this->post(route('public.keamanan.store'), [
            'form_token' => $token,
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'jenis_kejadian' => 'Kecolongan',
            'waktu_kejadian' => now()->format('Y-m-d\TH:i'),
            'lokasi_detail' => 'Jalan utama dekat balai desa.',
            'uraian' => 'Warga melaporkan kejadian keamanan untuk ditindaklanjuti petugas.',
            'file_bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);

        $laporan = LaporanKeamanan::query()->firstOrFail();
        $response->assertRedirect(route('public.keamanan.receipt', $laporan->nomor_tiket));
        $this->assertDatabaseHas('laporan_keamanans', [
            'id' => $laporan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'jenis_kejadian' => 'Kecolongan',
            'status' => 'baru',
        ]);
        Storage::disk('local')->assertExists($laporan->file_bukti);

        $this->get(route('public.keamanan.receipt', $laporan->nomor_tiket))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Laporan keamanan diterima');
    }

    public function test_security_report_rejects_a_village_from_a_different_district(): void
    {
        $this->seed(WilayahLinmasSeeder::class);
        $buahdua = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $cibugel = Kecamatan::query()->where('nama', 'Cibugel')->firstOrFail();
        $villageInCibugel = WilayahLinmas::query()->where('kecamatan_id', $cibugel->id)->firstOrFail();

        $token = $this->get(route('public.keamanan.create'))->viewData('formToken');
        $this->from(route('public.keamanan.create'))
            ->post(route('public.keamanan.store'), [
                'form_token' => $token,
                'kecamatan_id' => $buahdua->id,
                'wilayah_linmas_id' => $villageInCibugel->id,
                'jenis_kejadian' => 'Kecolongan',
                'waktu_kejadian' => now()->format('Y-m-d\TH:i'),
                'lokasi_detail' => 'Lokasi kejadian dekat balai desa.',
                'uraian' => 'Uraian laporan keamanan yang cukup panjang.',
            ])
            ->assertSessionHasErrors('wilayah_linmas_id');

        $this->assertDatabaseCount('laporan_keamanans', 0);
    }

    public function test_admin_inbox_shows_security_reports_and_protects_evidence(): void
    {
        Storage::fake('local');
        $this->seed(WilayahLinmasSeeder::class);
        $kecamatan = Kecamatan::query()->where('nama', 'Buahdua')->firstOrFail();
        $wilayah = WilayahLinmas::query()->where('kecamatan_id', $kecamatan->id)->firstOrFail();
        $path = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')->store('keamanan/bukti', 'local');
        $laporan = LaporanKeamanan::query()->create([
            'nomor_tiket' => 'KLM-20261123-ABC123',
            'wilayah_linmas_id' => $wilayah->id,
            'jenis_kejadian' => 'Kecolongan',
            'waktu_kejadian' => now(),
            'lokasi_detail' => 'Jalan utama.',
            'uraian' => 'Laporan keamanan untuk peninjauan admin.',
            'file_bukti' => $path,
        ]);

        $this->get(route('admin.laporan-keamanan.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.laporan-keamanan.index', [
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'q' => $laporan->nomor_tiket,
            ]))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Kecolongan')
            ->assertSee('value="'.$laporan->nomor_tiket.'"', false);

        $this->get(route('admin.laporan-keamanan.show', $laporan))
            ->assertOk()
            ->assertSee($laporan->lokasi_detail)
            ->assertSee('Unduh bukti lampiran');

        $this->get(route('admin.laporan-keamanan.lampiran', $laporan))->assertOk();
    }
}
