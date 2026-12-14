<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\PetugasSatpolPp;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublicSatpolPpTransparencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_transparency_shows_only_aggregate_satpol_pp_performance(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $wilayah = $this->createWilayah();
        $petugasSiaga = $this->createPetugas($wilayah, 'Nama Internal Siaga', 'NIP-RAHASIA-001', 'siaga');
        $petugasBertugas = $this->createPetugas($wilayah, 'Nama Internal Bertugas', 'NIP-RAHASIA-002', 'bertugas');
        $petugasSiaga->pemantauans()->create([
            'jenis_layanan_tugas' => 'Pemantauan ketertiban',
            'waktu_mulai' => Carbon::parse('2026-03-10 08:00:00', 'Asia/Jakarta')->utc(),
            'standar_waktu_menit' => 60,
            'sesuai_prosedur' => true,
            'sesuai_biaya' => true,
            'prosedur_sesuai' => true,
            'status_biaya' => 'gratis',
            'catatan' => 'CATATAN INTERNAL RAHASIA',
        ])->selesaikan(Carbon::parse('2026-03-10 08:40:00', 'Asia/Jakarta')->utc());
        $petugasBertugas->pemantauans()->create([
            'jenis_layanan_tugas' => 'Tindak lanjut laporan',
            'waktu_mulai' => Carbon::parse('2026-03-11 08:00:00', 'Asia/Jakarta')->utc(),
            'standar_waktu_menit' => 60,
            'sesuai_prosedur' => false,
            'sesuai_biaya' => false,
            'prosedur_sesuai' => false,
            'status_biaya' => 'tidak_sesuai',
            'catatan' => 'CATATAN TUGAS PRIBADI',
        ])->selesaikan(Carbon::parse('2026-03-11 09:20:00', 'Asia/Jakarta')->utc());

        $response = $this->get(route('public.linmas-transparency.index'));

        $response->assertOk()
            ->assertSee('Ringkasan kinerja petugas Satpol PP')
            ->assertSee('Petugas siaga')
            ->assertSee('Sedang bertugas')
            ->assertSee('50,0%')
            ->assertDontSee('Nama Internal Siaga')
            ->assertDontSee('Nama Internal Bertugas')
            ->assertDontSee('NIP-RAHASIA-001')
            ->assertDontSee('NIP-RAHASIA-002')
            ->assertDontSee('CATATAN INTERNAL RAHASIA')
            ->assertDontSee('CATATAN TUGAS PRIBADI')
            ->assertDontSee('LOKASI PRIBADI INTERNAL')
            ->assertDontSee('CATATAN PRIBADI INTERNAL');

        $this->assertSame(1, $response->viewData('satpolPpSummary')['siaga']);
        $this->assertSame(1, $response->viewData('satpolPpSummary')['bertugas']);
        $this->assertSame(60.0, $response->viewData('satpolPpSummary')['rata_rata_standar_menit']);
        $this->assertSame(60.0, $response->viewData('satpolPpSummary')['rata_rata_realisasi_menit']);
        $this->assertSame(50.0, $response->viewData('satpolPpSummary')['tingkat_kepatuhan']);
    }

    public function test_public_transparency_displays_a_clear_empty_state_before_monitoring_data_exists(): void
    {
        $response = $this->get(route('public.linmas-transparency.index'));

        $response->assertOk()
            ->assertSee('Ringkasan kinerja petugas Satpol PP')
            ->assertSee('Belum ada data')
            ->assertDontSee('NIP/NRP');
        $this->assertNull($response->viewData('satpolPpSummary')['tingkat_kepatuhan']);
    }

    public function test_public_home_shows_satpol_dashboard_before_the_hero_and_filters_rows_by_regu(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $jatinangor = $this->createWilayah(
            'Kecamatan Jatinangor Publik',
            'Desa Jatinangor Publik',
            'SPP-PUB-03',
        );
        $petugasUtara = $this->createPetugas(
            null,
            'Nama Petugas Publik Utara',
            'NIP-PUBLIC-SECRET-01',
            'bertugas',
            'Perlindungan Masyarakat (Linmas)',
        );
        $petugasJatinangor = $this->createPetugas(
            $jatinangor,
            'Nama Petugas Publik Jatinangor',
            'NIP-PUBLIC-SECRET-02',
            'siaga',
            'Penegakan Produk Hukum Daerah (Perda)',
        );

        foreach ([
            [$petugasUtara, 'Tugas Publik Utara', true],
            [$petugasJatinangor, 'Tugas Publik Jatinangor', false],
        ] as [$petugas, $jenisTugas, $sesuai]) {
            $waktuMulai = Carbon::parse('2026-03-10 08:00:00', 'Asia/Jakarta')->utc();
            $petugas->pemantauans()->create([
                'jenis_layanan_tugas' => $jenisTugas,
                'waktu_mulai' => $waktuMulai,
                'standar_waktu_menit' => 60,
                'sesuai_prosedur' => $sesuai,
                'sesuai_biaya' => true,
                'prosedur_sesuai' => $sesuai,
                'status_biaya' => 'gratis',
                'catatan' => 'CATATAN PEMANTAUAN RAHASIA',
            ])->selesaikan($waktuMulai->copy()->addMinutes(40));
        }

        $allRegus = $this->get(route('public.home'));

        $allRegus->assertOk()
            ->assertSeeInOrder([
                'id="satpol-pp-dashboard-heading"',
                'Layanan publik dan informasi Linmas',
            ], false)
            ->assertSee('Penegakan Produk Hukum Daerah (Perda)')
            ->assertSee('Ringkasan per bidang resmi')
            ->assertSee('name="regu_bidang"', false)
            ->assertDontSee('name="kecamatan_id"', false)
            ->assertDontSee('Kecamatan Tugas')
            ->assertDontSee('Kecamatan Jatinangor Publik')
            ->assertDontSee('Desa Jatinangor Publik')
            ->assertDontSee('NIP-PUBLIC-SECRET-01')
            ->assertDontSee('NIP-PUBLIC-SECRET-02')
            ->assertDontSee('CATATAN PEMANTAUAN RAHASIA')
            ->assertDontSee('LOKASI PRIBADI INTERNAL')
            ->assertDontSee('CATATAN PRIBADI INTERNAL');

        $filtered = $this->get(route('public.home', [
            'regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
        ]));

        $filtered->assertOk()
            ->assertSee('Perlindungan Masyarakat (Linmas)')
            ->assertDontSee('Nama Petugas Publik Utara')
            ->assertDontSee('Nama Petugas Publik Jatinangor')
            ->assertDontSee('Tugas Publik Utara')
            ->assertDontSee('Tugas Publik Jatinangor');

        $this->assertSame(1, $filtered->viewData('satpolPpSummary')['bertugas']);
        $this->assertCount(3, $filtered->viewData('satpolPpFieldSummaries'));
        $this->assertSame([
            'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'Penegakan Produk Hukum Daerah (Perda)',
            'Perlindungan Masyarakat (Linmas)',
        ], $filtered->viewData('reguBidangOptions')->all());
    }

    private function createWilayah(
        string $districtName = 'Kecamatan Publik Satpol',
        string $villageName = 'Desa Publik Satpol',
        string $code = 'SPP-PUB-01',
    ): WilayahLinmas {
        $kecamatan = Kecamatan::query()->create(['nama' => $districtName]);

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => $code,
            'nama' => $villageName,
            'jenis' => 'desa',
        ]);
    }

    private function createPetugas(
        ?WilayahLinmas $wilayah,
        string $nama,
        string $nipNrp,
        string $status,
        string $reguBidang = 'Penegakan Produk Hukum Daerah (Perda)',
    ): PetugasSatpolPp {
        return PetugasSatpolPp::query()->create([
            'nama' => $nama,
            'nip_nrp' => $nipNrp,
            'regu_bidang' => $reguBidang,
            'wilayah_linmas_id' => $wilayah?->id,
            'status_tugas' => $status,
            'lokasi_terakhir' => 'LOKASI PRIBADI INTERNAL',
            'catatan' => 'CATATAN PRIBADI INTERNAL',
        ]);
    }
}
