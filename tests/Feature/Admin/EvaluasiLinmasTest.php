<?php

namespace Tests\Feature\Admin;

use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EvaluasiLinmasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_activity_attendance_and_completed_report_metrics_for_the_selected_month(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Evaluasi']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'EV-D-01',
            'nama' => 'Desa Evaluasi',
            'jenis' => 'desa',
        ]);
        $hadir = $wilayah->personelLinmas()->create([
            'nama' => 'Linmas Hadir',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $tidakHadir = $wilayah->personelLinmas()->create([
            'nama' => 'Linmas Tidak Hadir',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $kegiatanPertama = $this->createKegiatan($wilayah, [$hadir, $tidakHadir], '2026-03-05 09:00:00');
        $kegiatanKedua = $this->createKegiatan($wilayah, [$hadir], '2026-03-20 09:00:00');
        $kegiatanDiLuarPeriode = $this->createKegiatan($wilayah, [$hadir], '2026-04-02 09:00:00');
        $kegiatanPertama->personelLinmas()->updateExistingPivot(
            $hadir->id,
            ['hadir_at' => Carbon::parse('2026-03-05 02:00:00', 'UTC')],
        );
        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Layanan Evaluasi',
            'deskripsi' => 'Layanan pengujian.',
            'persyaratan' => 'Identitas.',
            'waktu_proses' => '1 hari',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'prosedur' => 'Ajukan laporan.',
            'is_active' => true,
        ]);
        $this->createCompletedReport($layanan, $wilayah, 'EV-001', '2026-03-10 00:00:00', '2026-03-12 00:00:00');
        $this->createCompletedReport($layanan, $wilayah, 'EV-002', '2026-03-20 00:00:00', '2026-03-21 00:00:00');
        $this->createCompletedReport($layanan, $wilayah, 'EV-003', '2026-04-01 00:00:00', '2026-04-03 00:00:00');

        $response = $this->actingAs($admin)
            ->get(route('admin.evaluasi-linmas.index', [
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
                'bulan' => '2026-03',
            ]));

        $response->assertOk()
            ->assertSee('Evaluasi Kinerja Linmas')
            ->assertSee('Linmas Hadir')
            ->assertSee('1 / 2')
            ->assertSee('Linmas Tidak Hadir')
            ->assertSee('0 / 1')
            ->assertSee('50.0%')
            ->assertSee('Desa Evaluasi');

        $this->assertSame('1.5 hari', $response->viewData('stats')['rata_rata_durasi']);
        $this->assertSame(2, (int) $response->viewData('stats')['kegiatan']);
        $this->assertSame(2, (int) $response->viewData('stats')['laporan_masuk']);
        $this->assertSame(2, (int) $response->viewData('stats')['laporan_selesai']);
        $this->assertSame(33.3, (float) $response->viewData('stats')['persentase_kehadiran']);
        $this->assertSame(2, $response->viewData('areaSummaries')->first()['laporan_selesai']);
    }

    public function test_petugas_cannot_view_the_admin_evaluation_dashboard(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.evaluasi-linmas.index'))
            ->assertForbidden();
    }

    public function test_evaluation_filter_rejects_a_month_and_date_range_together(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.evaluasi-linmas.index', [
                'bulan' => '2026-03',
                'dari' => '2026-03-01',
                'sampai' => '2026-03-31',
            ]))
            ->assertSessionHasErrors([
                'bulan' => 'Pilih bulan atau rentang tanggal, bukan keduanya.',
            ]);
    }

    public function test_personnel_name_search_only_filters_the_personnel_table(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Nama Linmas']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'EN-01',
            'nama' => 'Desa Nama Linmas',
            'jenis' => 'desa',
        ]);
        $personelDicari = $wilayah->personelLinmas()->create([
            'nama' => 'Siti Linmas',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $personelLain = $wilayah->personelLinmas()->create([
            'nama' => 'Budi Linmas',
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
        $this->createKegiatan($wilayah, [$personelDicari, $personelLain], '2026-03-05 09:00:00');

        $response = $this->actingAs($admin)
            ->get(route('admin.evaluasi-linmas.index', [
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
                'bulan' => '2026-03',
                'q' => 'Siti',
            ]));

        $response->assertOk()
            ->assertSee($personelDicari->nama)
            ->assertDontSee($personelLain->nama)
            ->assertSee('value="Siti"', false);
        $this->assertSame(1, (int) $response->viewData('stats')['kegiatan']);
        $this->assertSame(1, $response->viewData('personels')->total());
    }

    private function createKegiatan(WilayahLinmas $wilayah, array $personels, string $waktu): KegiatanLinmas
    {
        $kegiatan = KegiatanLinmas::query()->create([
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => 'Kegiatan Evaluasi '.$waktu,
            'waktu_kegiatan' => Carbon::parse($waktu, 'Asia/Jakarta')->utc(),
        ]);
        $kegiatan->personelLinmas()->attach(
            array_map(static fn ($personel): int => $personel->id, $personels),
        );

        return $kegiatan;
    }

    private function createCompletedReport(
        Layanan $layanan,
        WilayahLinmas $wilayah,
        string $ticket,
        string $createdAt,
        string $completedAt,
    ): Laporan {
        $laporan = Laporan::query()->create([
            'nomor_tiket' => $ticket,
            'layanan_id' => $layanan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama_pelapor' => 'Pelapor Evaluasi',
            'kontak_pelapor' => 'pelapor@example.test',
            'judul_laporan' => 'Laporan evaluasi',
            'uraian_laporan' => 'Laporan contoh untuk menguji durasi penanganan.',
            'alamat_lokasi' => 'Desa Evaluasi',
            'status' => 'selesai',
            'completed_at' => Carbon::parse($completedAt, 'Asia/Jakarta')->utc(),
        ]);

        DB::table('laporans')->where('id', $laporan->id)->update([
            'created_at' => Carbon::parse($createdAt, 'Asia/Jakarta')->utc()->toDateTimeString(),
            'updated_at' => Carbon::parse($completedAt, 'Asia/Jakarta')->utc()->toDateTimeString(),
        ]);

        return $laporan;
    }
}
