<?php

namespace Tests\Feature\Admin;

use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PerformanceReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_report_metrics_by_month_and_district(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        [$kecamatan, $wilayah, $layanan, $petugas] = $this->createPerformanceData();
        $this->createCompletedReport($wilayah, $layanan);
        $this->createCompletedMonitoring($petugas, $layanan);
        AbsensiLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama_personel' => 'Linmas Uji',
            'jenis_absensi' => 'masuk',
            'waktu_absen' => now()->utc(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.performance-reports.index', [
            'bulan' => '2026-03',
            'kecamatan_id' => $kecamatan->id,
        ]));

        $response->assertOk()
            ->assertSee('Rekap &amp; Ekspor Kinerja', false)
            ->assertSee('Laporan selesai')
            ->assertSee('Catatan hadir Linmas')
            ->assertSee($petugas->nama);
        $this->assertSame(1, $response->viewData('summary')['report_count']);
        $this->assertSame(1, $response->viewData('summary')['completed_report_count']);
        $this->assertSame('0.5 jam', $response->viewData('summary')['average_report_duration']);
        $this->assertSame(1, $response->viewData('summary')['completed_monitoring_count']);
        $this->assertSame(100.0, $response->viewData('summary')['compliance_rate']);
        $this->assertSame(1, $response->viewData('summary')['linmas_attendance_count']);
    }

    public function test_csv_export_contains_summary_and_service_and_officer_rows(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        [$kecamatan, $wilayah, $layanan, $petugas] = $this->createPerformanceData();
        $this->createCompletedReport($wilayah, $layanan);
        $this->createCompletedMonitoring($petugas, $layanan);

        $response = $this->actingAs($admin)->get(route('admin.performance-reports.csv', [
            'bulan' => '2026-03',
            'kecamatan_id' => $kecamatan->id,
        ]));

        $response->assertOk()->assertDownload('rekap-kinerja-siriksa-20260301-20260331.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Laporan selesai', $csv);
        $this->assertStringContainsString('Layanan Uji Rekap', $csv);
        $this->assertStringContainsString('Petugas Rekap', $csv);
        $this->assertStringContainsString('Sesuai Standar', $csv);
    }

    public function test_performance_report_displays_a_neutral_location_for_a_petugas_without_a_region(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        [, , $layanan, $petugas] = $this->createPerformanceData();
        $petugas->update(['wilayah_linmas_id' => null]);
        $this->createCompletedMonitoring($petugas, $layanan);

        $response = $this->actingAs($admin)->get(route('admin.performance-reports.index', [
            'bulan' => '2026-03',
        ]));

        $response->assertOk()
            ->assertSee('Petugas Rekap')
            ->assertSee('Tidak ditentukan')
            ->assertDontSee('Desa Rekap');
    }

    public function test_petugas_cannot_access_performance_exports(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.performance-reports.index'))
            ->assertForbidden();
    }

    /**
     * @return array{Kecamatan, WilayahLinmas, Layanan, PetugasSatpolPp}
     */
    private function createPerformanceData(): array
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Rekap']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'PR-01',
            'nama' => 'Desa Rekap',
            'jenis' => 'desa',
        ]);
        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Layanan Uji Rekap',
            'deskripsi' => 'Layanan untuk uji rekap.',
            'persyaratan' => 'Identitas.',
            'waktu_proses' => '30 menit',
            'standar_waktu_menit' => 60,
            'biaya_layanan' => 'GRATIS',
            'prosedur' => 'Ajukan layanan.',
            'is_active' => true,
        ]);
        $petugas = PetugasSatpolPp::query()->create([
            'nama' => 'Petugas Rekap',
            'regu_bidang' => 'Tindak Cepat',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => 'siaga',
        ]);

        return [$kecamatan, $wilayah, $layanan, $petugas];
    }

    private function createCompletedReport(WilayahLinmas $wilayah, Layanan $layanan): Laporan
    {
        return Laporan::query()->create([
            'nomor_tiket' => 'REKAP-001',
            'layanan_id' => $layanan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama_pelapor' => 'Pelapor Rekap',
            'kontak_pelapor' => 'pelapor@example.test',
            'judul_laporan' => 'Laporan rekap',
            'uraian_laporan' => 'Laporan yang digunakan untuk menguji ekspor kinerja.',
            'status' => 'selesai',
            'completed_at' => now()->addMinutes(30),
        ]);
    }

    private function createCompletedMonitoring(PetugasSatpolPp $petugas, Layanan $layanan): void
    {
        $start = now()->utc();
        $monitoring = $petugas->pemantauans()->create([
            'layanan_id' => $layanan->id,
            'jenis_layanan_tugas' => $layanan->nama_layanan,
            'waktu_mulai' => $start,
            'standar_waktu_menit' => $layanan->standar_waktu_menit,
            'sesuai_prosedur' => true,
            'sesuai_biaya' => true,
            'prosedur_sesuai' => true,
            'status_biaya' => 'gratis',
        ]);
        $monitoring->selesaikan($start->copy()->addMinutes(30));
    }
}
