<?php

namespace Tests\Feature;

use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicLinmasTransparencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_and_hub_link_to_the_public_linmas_views(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee(route('public.linmas-transparency.index'))
            ->assertSee(route('public.linmas-transparency.index').'#status-kesiapsiagaan-heading', false)
            ->assertSee('Kesiapsiagaan wilayah')
            ->assertSee(route('public.keamanan.index'));

        $this->get(route('public.linmas-transparency.index'))
            ->assertOk()
            ->assertSee('Transparansi Linmas')
            ->assertSee('Rekap Absensi')
            ->assertSee('Jadwal kegiatan')
            ->assertSee('Ringkasan Evaluasi')
            ->assertSee('Status Kesiapsiagaan & Keaktifan Wilayah')
            ->assertSee(route('public.keamanan.index'))
            ->assertDontSee('method="POST"', false)
            ->assertDontSee('admin.laporan')
            ->assertDontSee('Ganti')
            ->assertDontSee('Hapus');
    }

    public function test_public_attendance_summaries_filter_by_region_and_period_without_exposing_personal_details(): void
    {
        $this->travelTo(Carbon::parse('2026-03-31 12:00:00', 'UTC'));
        [$kecamatan, $wilayah] = $this->createWilayah('Desa Rekap');
        [, $wilayahLain] = $this->createWilayah('Desa Lain', $kecamatan);
        $personelHadir = $this->createPersonel($wilayah, 'NAMA PERSONEL RAHASIA');
        $personelTidakHadir = $this->createPersonel($wilayah, 'NAMA PERSONEL LAIN');

        foreach (['masuk', 'pulang', 'patroli'] as $jenisAbsensi) {
            $this->createAbsensi($kecamatan, $wilayah, $jenisAbsensi, '2026-03-10 09:00:00');
        }
        $this->createAbsensi($kecamatan, $wilayahLain, 'masuk', '2026-03-10 10:00:00');
        $this->createAbsensi($kecamatan, $wilayah, 'masuk', '2026-04-02 10:00:00');
        $kegiatan = $this->createKegiatan($wilayah, 'Patroli Terjadwal', '2026-03-10 11:00:00');
        $kegiatan->personelLinmas()->attach([$personelHadir->id, $personelTidakHadir->id]);
        $kegiatan->personelLinmas()->updateExistingPivot($personelHadir->id, [
            'hadir_at' => Carbon::parse('2026-03-10 04:00:00', 'UTC'),
        ]);
        $otherActivity = $this->createKegiatan($wilayahLain, 'Kegiatan Wilayah Lain', '2026-03-10 11:00:00');
        $otherPersonel = $this->createPersonel($wilayahLain, 'Nama Di Luar Filter');
        $otherActivity->personelLinmas()->attach($otherPersonel->id);

        $response = $this->get(route('public.linmas-transparency.index', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'dari' => '2026-03-01',
            'sampai' => '2026-03-31',
        ]));

        $response->assertOk()
            ->assertSee('value="2026-03-01"', false)
            ->assertSee('value="2026-03-31"', false)
            ->assertDontSee('NAMA PERSONEL RAHASIA')
            ->assertDontSee('NAMA PERSONEL LAIN')
            ->assertDontSee('Nama Di Luar Filter')
            ->assertDontSee('08123456789')
            ->assertDontSee('CATATAN INTERNAL');

        $this->assertCount(1, $response->viewData('absensiSummaries'));
        $attendance = $response->viewData('absensiSummaries')->first();
        $this->assertSame(1, $attendance['masuk']);
        $this->assertSame(1, $attendance['pulang']);
        $this->assertSame(1, $attendance['patroli']);
        $this->assertSame(3, $attendance['total']);

        $this->assertCount(1, $response->viewData('activityAttendanceSummaries'));
        $activityAttendance = $response->viewData('activityAttendanceSummaries')->first();
        $this->assertSame(2, $activityAttendance['ditugaskan']);
        $this->assertSame(1, $activityAttendance['hadir']);
        $this->assertSame(50.0, $activityAttendance['persentase']);
        $this->assertSame('2026-03-31', $response->viewData('filters')['sampai']);
    }

    public function test_public_leaflet_map_shows_only_filtered_active_masuk_and_safe_marker_data(): void
    {
        $this->travelTo(Carbon::parse('2026-03-31 12:00:00', 'UTC'));
        [$kecamatan, $wilayah] = $this->createWilayah('Peta Publik');
        $wilayah->update(['latitude' => -6.8612345, 'longitude' => 107.9123456]);
        $personel = $this->createPersonel($wilayah, 'PERSONEL PRIVATE OPEN');
        $wilayahLain = $this->createWilayah('Peta Luar Filter', $kecamatan)[1];
        $wilayahLain->update(['latitude' => -6.8712345, 'longitude' => 107.9223456]);
        $personelLain = $this->createPersonel($wilayahLain, 'PERSONEL PRIVATE FILTERED');
        $closedPersonel = $this->createPersonel($wilayah, 'PERSONEL PRIVATE CHECKOUT');

        AbsensiLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'personel_linmas_id' => $personel->id,
            'nama_personel' => $personel->nama,
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-03-10 09:00:00', 'Asia/Jakarta')->utc(),
            'catatan_lokasi' => 'CATATAN PRIVATE',
        ]);
        AbsensiLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'personel_linmas_id' => $closedPersonel->id,
            'nama_personel' => $closedPersonel->nama,
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-03-11 09:00:00', 'Asia/Jakarta')->utc(),
        ]);
        AbsensiLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'personel_linmas_id' => $closedPersonel->id,
            'nama_personel' => $closedPersonel->nama,
            'jenis_absensi' => 'pulang',
            'waktu_absen' => Carbon::parse('2026-03-11 09:00:00', 'Asia/Jakarta')->utc(),
        ]);
        AbsensiLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayahLain->id,
            'personel_linmas_id' => $personelLain->id,
            'nama_personel' => $personelLain->nama,
            'jenis_absensi' => 'masuk',
            'waktu_absen' => Carbon::parse('2026-03-12 09:00:00', 'Asia/Jakarta')->utc(),
        ]);

        $response = $this->get(route('public.linmas-transparency.index', [
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'bulan' => '2026-03',
        ]));

        $response->assertOk()
            ->assertSee('leaflet@1.9.4/dist/leaflet.css')
            ->assertSee('leaflet@1.9.4/dist/leaflet.js')
            ->assertSee('Topografi (OpenTopoMap)')
            ->assertSee('Peta Jalan (OpenStreetMap)')
            ->assertSee('Khusus Sumedang')
            ->assertSee('Jawa Barat')
            ->assertSee('Peta Dunia')
            ->assertSee('sumedang-boundary.geojson')
            ->assertSee('CC BY 3.0 IGO')
            ->assertSee('CC BY-IGO 3.0')
            ->assertSee('tile.opentopomap.org/{z}/{x}/{y}.png', false)
            ->assertSee('tile.openstreetmap.org/{z}/{x}/{y}.png', false)
            ->assertSee('Desa Peta Publik')
            ->assertDontSee('PERSONEL PRIVATE OPEN')
            ->assertDontSee('PERSONEL PRIVATE CHECKOUT')
            ->assertDontSee('PERSONEL PRIVATE FILTERED')
            ->assertDontSee('08123456789')
            ->assertDontSee('CATATAN PRIVATE')
            ->assertDontSee('maps.googleapis.com');

        $attendanceMap = $response->viewData('attendanceMap');
        $this->assertSame(1, $attendanceMap['total']);
        $this->assertCount(1, $attendanceMap['areas']);
        $this->assertCount(1, $attendanceMap['markers']);
        $this->assertSame('10/03/2026 09:00 WIB', $attendanceMap['markers']->first()['waktuMasuk']);
        $this->assertSame([
            'wilayahId',
            'latitude',
            'longitude',
            'wilayah',
            'kecamatan',
            'waktuMasuk',
        ], array_keys($attendanceMap['markers']->first()));
    }

    public function test_public_readiness_statuses_count_active_personnel_and_current_week_schedules_by_area(): void
    {
        $this->travelTo(Carbon::parse('2026-12-02 12:00:00', 'Asia/Jakarta'));
        [$kecamatan, $siagaKegiatan] = $this->createWilayah('Siaga Kegiatan');
        [, $siagaOperasional] = $this->createWilayah('Siaga Operasional', $kecamatan);
        [, $perluPerhatian] = $this->createWilayah('Perlu Perhatian', $kecamatan);
        [, $belumTerdata] = $this->createWilayah('Belum Terdata', $kecamatan);
        [, $wilayahLuar] = $this->createWilayah('Wilayah Kecamatan Lain');

        $this->createPersonel($siagaKegiatan, 'PERSONEL RAHASIA SIAGA');
        $this->createPersonel($siagaOperasional, 'PERSONEL RAHASIA OPERASIONAL');
        $this->createPersonel($perluPerhatian, 'PERSONEL RAHASIA PERHATIAN');
        $this->createPersonel($wilayahLuar, 'PERSONEL LUAR FILTER');

        $this->createKegiatan($siagaKegiatan, 'Jadwal Internal Siaga', '2026-12-01 09:00:00');
        $this->createKegiatan($perluPerhatian, 'Jadwal Minggu Sebelumnya', '2026-11-29 12:00:00');
        $this->createKegiatan($perluPerhatian, 'Jadwal Minggu Berikutnya', '2026-12-07 12:00:00');
        $this->createKegiatan($belumTerdata, 'Jadwal Tanpa Personel Aktif', '2026-12-03 09:00:00');
        $this->createKegiatan($wilayahLuar, 'Jadwal Luar Filter', '2026-12-03 09:00:00');

        $securityService = $this->createService('Permohonan Pengamanan Kegiatan Masyarakat');
        $this->createReport(
            $securityService,
            $siagaOperasional,
            'JAD-OPERASIONAL-PROSES',
            'diproses',
            'Permohonan Operasional Umum',
            '2026-12-01 09:00:00',
            null,
            'DETAIL OPERASIONAL RAHASIA',
            '2026-12-04 09:00:00',
        );
        $this->createReport(
            $securityService,
            $siagaOperasional,
            'JAD-OPERASIONAL-DITOLAK',
            'ditolak',
            'Permohonan Ditolak Internal',
            '2026-12-01 09:00:00',
            null,
            'CATATAN DITOLAK RAHASIA',
            '2026-12-04 09:00:00',
        );

        $response = $this->get(route('public.linmas-transparency.index', [
            'kecamatan_id' => $kecamatan->id,
        ]));

        $response->assertOk()
            ->assertSee('Status Kesiapsiagaan & Keaktifan Wilayah')
            ->assertDontSee('PERSONEL RAHASIA SIAGA')
            ->assertDontSee('PERSONEL RAHASIA OPERASIONAL')
            ->assertDontSee('PERSONEL RAHASIA PERHATIAN')
            ->assertDontSee('PERSONEL LUAR FILTER')
            ->assertDontSee('DETAIL OPERASIONAL RAHASIA')
            ->assertDontSee('CATATAN DITOLAK RAHASIA');

        $areas = $response->viewData('readinessAreas')->keyBy('wilayah');
        $this->assertCount(4, $areas);
        $this->assertSame('siaga', $areas['Siaga Kegiatan']['status']);
        $this->assertSame(1, $areas['Siaga Kegiatan']['personel_aktif']);
        $this->assertSame(1, $areas['Siaga Kegiatan']['jadwal_minggu_ini']);
        $this->assertSame('siaga', $areas['Siaga Operasional']['status']);
        $this->assertSame(1, $areas['Siaga Operasional']['jadwal_minggu_ini']);
        $this->assertSame('perlu_perhatian', $areas['Perlu Perhatian']['status']);
        $this->assertSame(0, $areas['Perlu Perhatian']['jadwal_minggu_ini']);
        $this->assertSame('belum_terdata', $areas['Belum Terdata']['status']);
        $this->assertSame(0, $areas['Belum Terdata']['personel_aktif']);
        $this->assertSame(1, $areas['Belum Terdata']['jadwal_minggu_ini']);

        $filteredResponse = $this->get(route('public.linmas-transparency.index', [
            'kecamatan_id' => $kecamatan->id,
            'status_kesiapsiagaan' => 'siaga',
        ]));

        $filteredResponse->assertOk();
        $this->assertSame(
            ['Siaga Kegiatan', 'Siaga Operasional'],
            $filteredResponse->viewData('readinessAreas')->pluck('wilayah')->all(),
        );
    }

    public function test_public_schedule_and_evaluation_only_show_approved_summaries_and_aggregate_sla_metrics(): void
    {
        $this->travelTo(Carbon::parse('2026-03-31 12:00:00', 'UTC'));
        [$kecamatan, $wilayah] = $this->createWilayah('Desa Kinerja');
        [, $wilayahJadwalSaja] = $this->createWilayah('Desa Jadwal Saja', $kecamatan);
        $service = $this->createService('Layanan Umum');
        $securityService = $this->createService('Permohonan Pengamanan Kegiatan Masyarakat');

        $this->createReport($service, $wilayah, 'LAP-MASUK', 'menunggu', 'Laporan Masuk Publik', '2026-03-31 10:00:00');
        $this->createReport(
            $service,
            $wilayah,
            'LAP-SELESAI',
            'selesai',
            'Laporan Selesai Publik',
            '2026-03-11 09:00:00',
            '2026-03-13 09:00:00',
        );
        $this->createReport($service, $wilayah, 'LAP-SLA', 'diproses', 'Laporan Terlambat Privat', '2026-03-01 09:00:00');

        $this->createReport(
            $securityService,
            $wilayah,
            'JAD-DIPROSES',
            'diproses',
            'Kegiatan Publik Diproses',
            '2026-03-31 10:00:00',
            null,
            'PENYELENGGARA RAHASIA',
            '2026-03-15 09:00:00',
        );
        $this->createReport(
            $securityService,
            $wilayah,
            'JAD-SELESAI',
            'selesai',
            'Kegiatan Publik Selesai',
            '2026-03-16 09:00:00',
            '2026-03-17 09:00:00',
            'DETAIL INTERNAL RAHASIA',
        );
        $this->createReport(
            $securityService,
            $wilayah,
            'JAD-MENUNGGU',
            'menunggu',
            'Kegiatan Menunggu Internal',
            '2026-03-31 10:00:00',
            null,
            'CATATAN MENUNGGU RAHASIA',
            '2026-03-18 09:00:00',
        );
        $this->createReport(
            $securityService,
            $wilayah,
            'JAD-DITOLAK',
            'ditolak',
            'Kegiatan Ditolak Internal',
            '2026-03-31 10:00:00',
            null,
            'CATATAN DITOLAK RAHASIA',
            '2026-03-19 09:00:00',
        );
        $this->createKegiatan($wilayah, 'Patroli Aman', '2026-03-20 10:00:00');
        $this->createKegiatan($wilayahJadwalSaja, 'Kegiatan Area Tanpa Laporan', '2026-03-21 10:00:00');

        $response = $this->get(route('public.linmas-transparency.index', [
            'kecamatan_id' => $kecamatan->id,
            'dari' => '2026-03-01',
            'sampai' => '2026-03-31',
        ]));

        $response->assertOk()
            ->assertSee('Kegiatan Publik Diproses')
            ->assertSee('Kegiatan Publik Selesai')
            ->assertSee('Patroli Aman')
            ->assertDontSee('Kegiatan Menunggu Internal')
            ->assertDontSee('Kegiatan Ditolak Internal')
            ->assertDontSee('PENYELENGGARA RAHASIA')
            ->assertDontSee('DETAIL INTERNAL RAHASIA')
            ->assertDontSee('CATATAN MENUNGGU RAHASIA')
            ->assertDontSee('CATATAN DITOLAK RAHASIA')
            ->assertDontSee('LAP-SLA')
            ->assertDontSee('NAMA PELAPOR RAHASIA')
            ->assertDontSee('KONTAK PELAPOR RAHASIA')
            ->assertDontSee('URAIAN INTERNAL RAHASIA')
            ->assertDontSee('CATATAN PETUGAS RAHASIA');

        $events = $response->viewData('events');
        $this->assertSame(
            [
                'Kegiatan Publik Diproses',
                'Kegiatan Publik Selesai',
                'Patroli Aman',
                'Kegiatan Area Tanpa Laporan',
            ],
            $events->pluck('title')->all(),
        );

        $summary = $response->viewData('areaSummaries')->firstWhere('wilayah', 'Desa Kinerja');
        $this->assertNotNull($summary);
        $this->assertSame(7, $summary['laporan_masuk']);
        $this->assertSame(2, $summary['laporan_selesai']);
        $this->assertSame(1, $summary['melewati_sla']);
        $this->assertSame('1.5 hari', $summary['rata_rata_durasi']);
        $areaWithoutReports = $response->viewData('areaSummaries')->firstWhere('wilayah', 'Desa Jadwal Saja');
        $this->assertNotNull($areaWithoutReports);
        $this->assertSame(0, $areaWithoutReports['laporan_masuk']);
        $this->assertSame(0, $areaWithoutReports['laporan_selesai']);
    }

    private function createWilayah(string $nama, ?Kecamatan $kecamatan = null): array
    {
        $kecamatan ??= Kecamatan::query()->create(['nama' => 'Kecamatan '.$nama]);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => Str::upper(Str::random(10)),
            'nama' => $nama,
            'jenis' => 'desa',
        ]);

        return [$kecamatan, $wilayah];
    }

    private function createPersonel(WilayahLinmas $wilayah, string $nama): PersonelLinmas
    {
        return $wilayah->personelLinmas()->create([
            'nama' => $nama,
            'jabatan_peran' => 'Anggota',
            'no_hp_posko' => '08123456789',
            'status' => 'aktif',
        ]);
    }

    private function createAbsensi(
        Kecamatan $kecamatan,
        WilayahLinmas $wilayah,
        string $jenis,
        string $waktu,
    ): AbsensiLinmas {
        return AbsensiLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama_personel' => 'NAMA PERSONEL RAHASIA',
            'jenis_absensi' => $jenis,
            'waktu_absen' => Carbon::parse($waktu, 'Asia/Jakarta')->utc(),
            'catatan_lokasi' => 'CATATAN INTERNAL',
        ]);
    }

    private function createKegiatan(WilayahLinmas $wilayah, string $nama, string $waktu): KegiatanLinmas
    {
        return KegiatanLinmas::query()->create([
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => $nama,
            'deskripsi' => 'DESKRIPSI INTERNAL RAHASIA',
            'waktu_kegiatan' => Carbon::parse($waktu, 'Asia/Jakarta')->utc(),
        ]);
    }

    private function createService(string $nama): Layanan
    {
        return Layanan::query()->create([
            'nama_layanan' => $nama,
            'deskripsi' => 'Layanan pengujian.',
            'persyaratan' => 'Identitas.',
            'waktu_proses' => '24 jam.',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'prosedur' => 'Verifikasi.',
            'is_active' => true,
        ]);
    }

    private function createReport(
        Layanan $layanan,
        WilayahLinmas $wilayah,
        string $ticket,
        string $status,
        string $title,
        string $createdAt,
        ?string $completedAt = null,
        ?string $extraSecret = null,
        ?string $eventAt = null,
    ): Laporan {
        $report = Laporan::query()->create([
            'nomor_tiket' => $ticket,
            'layanan_id' => $layanan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama_pelapor' => 'NAMA PELAPOR RAHASIA',
            'kontak_pelapor' => 'KONTAK PELAPOR RAHASIA',
            'judul_laporan' => $title,
            'uraian_laporan' => $extraSecret === null ? 'URAIAN INTERNAL RAHASIA' : $extraSecret,
            'alamat_lokasi' => 'Alamat internal rahasia.',
            'detail_tambahan' => $layanan->submissionFormType() === 'pengamanan'
                ? [
                    'jenis_kegiatan' => 'Kegiatan Masyarakat',
                    'tanggal_jam_acara' => Carbon::parse($eventAt ?? $createdAt, 'Asia/Jakarta')
                        ->addDays($eventAt === null ? 4 : 0)
                        ->format('Y-m-d\TH:i'),
                    'tanggal_jam_selesai' => Carbon::parse($eventAt ?? $createdAt, 'Asia/Jakarta')
                        ->addDays($eventAt === null ? 4 : 0)
                        ->addHours(2)
                        ->format('Y-m-d\TH:i'),
                    'informasi_internal' => $extraSecret,
                ]
                : [],
            'status' => $status,
            'catatan_petugas' => 'CATATAN PETUGAS RAHASIA',
            'completed_at' => $completedAt
                ? Carbon::parse($completedAt, 'Asia/Jakarta')->utc()
                : null,
        ]);

        DB::table('laporans')->where('id', $report->id)->update([
            'created_at' => Carbon::parse($createdAt, 'Asia/Jakarta')->utc()->toDateTimeString(),
            'updated_at' => Carbon::parse($completedAt ?? $createdAt, 'Asia/Jakarta')->utc()->toDateTimeString(),
        ]);

        return $report;
    }
}
