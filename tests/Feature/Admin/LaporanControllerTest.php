<?php

namespace Tests\Feature\Admin;

use App\Models\Kecamatan;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_finishing_a_report_records_the_completion_time(): void
    {
        Storage::fake('local');
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $laporan = $this->createLaporan();
        $this->travelTo(Carbon::parse('2026-03-15 05:00:00', 'UTC'));

        $this->actingAs($petugas)
            ->put(route('admin.laporan.update', $laporan), [
                'status' => 'selesai',
                'catatan_petugas' => 'Penanganan selesai.',
                'file_hasil' => UploadedFile::fake()->create('hasil.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect(route('admin.laporan.show', $laporan));

        $laporan->refresh();
        $this->assertSame('selesai', $laporan->status);
        $this->assertSame('2026-03-15 05:00:00', $laporan->completed_at->toDateTimeString());
        Storage::disk('local')->assertExists($laporan->file_hasil);
    }

    public function test_reopening_a_completed_report_clears_its_completion_time(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('laporan/hasil/arsip.pdf', 'hasil');
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $laporan = $this->createLaporan([
            'status' => 'selesai',
            'completed_at' => Carbon::parse('2026-03-14 08:00:00', 'UTC'),
            'file_hasil' => 'laporan/hasil/arsip.pdf',
        ]);

        $this->actingAs($petugas)
            ->put(route('admin.laporan.update', $laporan), [
                'status' => 'diproses',
                'catatan_petugas' => 'Perlu tindak lanjut.',
            ])
            ->assertRedirect(route('admin.laporan.show', $laporan));

        $this->assertNull($laporan->fresh()->completed_at);
        $this->assertSame('diproses', $laporan->fresh()->status);
        Storage::disk('local')->assertExists('laporan/hasil/arsip.pdf');
    }

    public function test_admin_can_assign_a_report_to_a_petugas_without_a_region(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $petugasUser = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $wilayah = $this->createWilayah();
        $laporan = $this->createLaporan();
        $laporan->update(['wilayah_linmas_id' => $wilayah->id]);
        $laporan->layanan->update(['standar_waktu_menit' => 90]);
        $petugas = PetugasSatpolPp::query()->create([
            'nama' => 'Petugas Regu Internal',
            'user_id' => $petugasUser->id,
            'regu_bidang' => 'Tindak Cepat',
            'wilayah_linmas_id' => null,
            'status_tugas' => 'siaga',
        ]);
        $this->travelTo(Carbon::parse('2026-03-15 05:00:00', 'UTC'));

        $this->actingAs($admin)
            ->get(route('admin.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Petugas Regu Internal')
            ->assertSee('Tindak Cepat');

        $this->actingAs($admin)
            ->post(route('admin.laporan.assign', $laporan), [
                'petugas_satpol_pp_id' => $petugas->id,
                'prioritas' => 'tinggi',
                'catatan_tindak_lanjut' => 'Prioritas internal.',
            ])
            ->assertRedirect(route('admin.laporan.show', $laporan));

        $this->assertDatabaseHas('pemantauan_petugas_satpol_pps', [
            'laporan_id' => $laporan->id,
            'petugas_satpol_pp_id' => $petugas->id,
            'prioritas' => 'tinggi',
            'standar_waktu_menit' => 90,
        ]);
        $this->assertSame('diproses', $laporan->fresh()->status);
    }

    public function test_admin_can_filter_reports_by_name_and_region_and_keep_filters_in_pagination(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Filter Laporan']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'LF-01',
            'nama' => 'Desa Filter Laporan',
            'jenis' => 'desa',
        ]);
        $kecamatanLain = Kecamatan::query()->create(['nama' => 'Kecamatan Lain Laporan']);
        $wilayahLain = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatanLain->id,
            'kode' => 'LF-02',
            'nama' => 'Desa Lain Laporan',
            'jenis' => 'desa',
        ]);
        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Layanan Filter Laporan',
            'deskripsi' => 'Layanan pengujian.',
            'persyaratan' => 'Identitas.',
            'waktu_proses' => '1 hari',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'prosedur' => 'Ajukan laporan.',
            'is_active' => true,
        ]);

        for ($index = 1; $index <= 16; $index++) {
            Laporan::query()->create([
                'nomor_tiket' => 'FILTER-'.$index,
                'layanan_id' => $layanan->id,
                'wilayah_linmas_id' => $wilayah->id,
                'nama_pelapor' => 'Sari Pelapor '.$index,
                'kontak_pelapor' => 'sari'.$index.'@example.test',
                'judul_laporan' => 'Laporan filter',
                'uraian_laporan' => 'Laporan untuk pengujian pencarian nama dan wilayah.',
            ]);
        }

        Laporan::query()->create([
            'nomor_tiket' => 'OTHER-AREA',
            'layanan_id' => $layanan->id,
            'wilayah_linmas_id' => $wilayahLain->id,
            'nama_pelapor' => 'Sari Pelapor Wilayah Lain',
            'kontak_pelapor' => 'lain@example.test',
            'judul_laporan' => 'Laporan wilayah lain',
            'uraian_laporan' => 'Laporan yang tidak boleh lolos filter wilayah.',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'q' => 'Sari',
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
                'kecamatan_search' => 'Filter',
                'wilayah_search' => 'Desa',
            ]));

        $response->assertOk()
            ->assertSee('Sari Pelapor 1')
            ->assertDontSee('Sari Pelapor Wilayah Lain')
            ->assertSee('value="Sari"', false)
            ->assertSee('value="Filter"', false)
            ->assertSee('value="Desa"', false)
            ->assertSee('data-searchable-select', false);

        $nextPageUrl = $response->viewData('laporans')->url(2);
        $this->assertStringContainsString('q=Sari', $nextPageUrl);
        $this->assertStringContainsString('kecamatan_id='.$kecamatan->id, $nextPageUrl);
        $this->assertStringContainsString('wilayah_linmas_id='.$wilayah->id, $nextPageUrl);
        $this->assertStringContainsString('kecamatan_search=Filter', $nextPageUrl);
        $this->assertStringContainsString('wilayah_search=Desa', $nextPageUrl);

        $this->actingAs($admin)
            ->get(route('admin.laporan.reports', [
                'q' => 'Sari',
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
            ]))
            ->assertOk()
            ->assertSee('Desa Filter Laporan')
            ->assertSee('Kecamatan Filter Laporan')
            ->assertDontSee('Sari Pelapor Wilayah Lain');
    }

    public function test_report_list_shows_age_and_marks_only_open_reports_past_the_24_hour_sla(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->travelTo(Carbon::parse('2026-03-15 12:00:00', 'UTC'));

        $overdue = $this->createLaporan(['nomor_tiket' => 'SLA-OVERDUE']);
        $overdue->forceFill(['created_at' => Carbon::parse('2026-03-14 11:59:59', 'UTC')])->save();
        $atBoundary = $this->createLaporan(['nomor_tiket' => 'SLA-BOUNDARY']);
        $atBoundary->forceFill(['created_at' => Carbon::parse('2026-03-14 12:00:00', 'UTC')])->save();
        $completed = $this->createLaporan([
            'nomor_tiket' => 'SLA-COMPLETED',
            'status' => 'selesai',
        ]);
        $completed->forceFill(['created_at' => Carbon::parse('2026-03-13 12:00:00', 'UTC')])->save();

        $response = $this->actingAs($admin)->get(route('admin.laporan.index'));

        $response->assertOk()
            ->assertSee($overdue->nomor_tiket)
            ->assertSee($atBoundary->nomor_tiket)
            ->assertSee('Umur laporan')
            ->assertSee('Melewati SLA')
            ->assertSee('title="14/03/2026 11:59"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'Melewati SLA'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createLaporan(array $attributes = []): Laporan
    {
        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Layanan Laporan Uji',
            'deskripsi' => 'Layanan untuk pengujian.',
            'persyaratan' => 'Identitas.',
            'waktu_proses' => '1 hari',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'prosedur' => 'Ajukan laporan.',
            'is_active' => true,
        ]);

        return Laporan::query()->create([
            'nomor_tiket' => 'TEST-LAPORAN',
            'layanan_id' => $layanan->id,
            'nama_pelapor' => 'Pelapor Uji',
            'kontak_pelapor' => 'pelapor@example.test',
            'judul_laporan' => 'Laporan Uji',
            'uraian_laporan' => 'Laporan untuk menguji pencatatan waktu penyelesaian.',
            ...$attributes,
        ]);
    }

    private function createWilayah(): WilayahLinmas
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Laporan Petugas']);

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'LP-01',
            'nama' => 'Desa Laporan Petugas',
            'jenis' => 'desa',
        ]);
    }
}
