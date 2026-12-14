<?php

namespace Tests\Feature\Admin;

use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\Laporan;
use App\Models\Layanan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JadwalOperasionalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_schedule_conflicts_all_security_request_statuses_and_uncovered_areas(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Jadwal']);
        $wilayahAcara = $this->createWilayah($kecamatan, 'Desa Acara');
        $wilayahLain = $this->createWilayah($kecamatan, 'Desa Kegiatan Selesai');
        $wilayahKosong = $this->createWilayah($kecamatan, 'Desa Belum Terjadwal');
        $kecamatanLain = Kecamatan::query()->create(['nama' => 'Kecamatan Di Luar Filter']);
        $wilayahDiLuarFilter = $this->createWilayah($kecamatanLain, 'Desa Tidak Ditampilkan');
        $start = now(AbsensiLinmas::LOCAL_TIMEZONE)->startOfMonth()->addDays(10)->setTime(10, 0);
        $end = $start->copy()->addHours(2);
        $kegiatan = KegiatanLinmas::query()->create([
            'wilayah_linmas_id' => $wilayahAcara->id,
            'nama' => 'Patroli pagi',
            'waktu_kegiatan' => $start->copy()->utc(),
            'waktu_selesai' => $end->copy()->utc(),
        ]);
        $this->createService();
        $this->createLaporan('ditolak', $wilayahAcara, $start->copy()->addHour(), 'Acara ditolak');
        $this->createLaporan('selesai', $wilayahLain, $start->copy()->addHours(4), 'Acara selesai');
        $this->createLaporan('menunggu', $wilayahDiLuarFilter, $start->copy(), 'Di luar kecamatan');

        $response = $this->actingAs($admin)->get(route('admin.jadwal-operasional.index', [
            'kecamatan_id' => $kecamatan->id,
            'dari' => $start->toDateString(),
            'sampai' => $start->copy()->addDay()->toDateString(),
        ]));

        $response->assertOk()
            ->assertSee('Jadwal Operasional')
            ->assertSee('Patroli pagi')
            ->assertSee('Acara ditolak')
            ->assertSee('Acara selesai')
            ->assertSee('Ditolak')
            ->assertSee('Selesai')
            ->assertSee('Bentrok')
            ->assertSee('Desa Belum Terjadwal')
            ->assertDontSee('Desa Tidak Ditampilkan');

        $this->assertSame(2, $response->viewData('conflictCount'));
        $this->assertCount(1, $response->viewData('unscheduledAreas'));
    }

    public function test_petugas_cannot_view_the_operational_schedule(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.jadwal-operasional.index'))
            ->assertForbidden();
    }

    private function createWilayah(Kecamatan $kecamatan, string $nama): WilayahLinmas
    {
        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'JADWAL-'.str_replace(' ', '-', strtoupper($nama)),
            'nama' => $nama,
            'jenis' => 'desa',
        ]);
    }

    private function createService(): Layanan
    {
        return Layanan::query()->create([
            'nama_layanan' => 'Permohonan Pengamanan Kegiatan Masyarakat',
            'deskripsi' => 'Pengamanan kegiatan.',
            'persyaratan' => 'Surat permohonan.',
            'waktu_proses' => 'Sesuai jadwal.',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'prosedur' => 'Verifikasi dan pelaksanaan.',
            'is_active' => true,
        ]);
    }

    private function createLaporan(string $status, WilayahLinmas $wilayah, Carbon $start, string $title): Laporan
    {
        static $ticket = 1;
        $service = Layanan::query()->firstOrFail();

        return Laporan::query()->create([
            'nomor_tiket' => 'WPP-JADWAL-'.str_pad((string) $ticket++, 4, '0', STR_PAD_LEFT),
            'layanan_id' => $service->id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama_pelapor' => 'Pelapor Jadwal',
            'kontak_pelapor' => 'pelapor@example.test',
            'judul_laporan' => $title,
            'alamat_lokasi' => 'Balai desa.',
            'uraian_laporan' => 'Permohonan pengamanan kegiatan masyarakat.',
            'detail_tambahan' => [
                'jenis_kegiatan' => 'Kegiatan Keagamaan',
                'tanggal_jam_acara' => $start->format('Y-m-d\TH:i'),
                'tanggal_jam_selesai' => $start->copy()->addHours(2)->format('Y-m-d\TH:i'),
                'perkiraan_peserta' => 100,
            ],
            'status' => $status,
        ]);
    }
}
