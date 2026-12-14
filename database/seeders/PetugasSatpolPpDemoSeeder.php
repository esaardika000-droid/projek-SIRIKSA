<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class PetugasSatpolPpDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (config('app.env') === 'production') {
            throw new RuntimeException('Seeder akun demo Petugas Satpol PP tidak boleh dijalankan di production.');
        }

        $this->call(WilayahLinmasSeeder::class);

        $assignments = [
            [
                'nip_nrp' => 'DEMO-SATPOL-001',
                'email' => 'petugas-ketertiban@siriksa.test',
                'nama' => 'Petugas Demo Tibumtranmas',
                'regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
                'kecamatan' => 'Sumedang Utara',
                'wilayah' => 'Jatihurip',
                'status_tugas' => 'siaga',
                'lokasi_terakhir' => 'Posko Kecamatan Sumedang Utara',
            ],
            [
                'nip_nrp' => 'DEMO-SATPOL-002',
                'email' => 'petugas-penegakan@siriksa.test',
                'nama' => 'Petugas Demo Perda',
                'regu_bidang' => 'Penegakan Produk Hukum Daerah (Perda)',
                'kecamatan' => 'Jatinangor',
                'wilayah' => 'Cikeruh',
                'status_tugas' => 'selesai',
                'lokasi_terakhir' => 'Wilayah tugas Jatinangor',
            ],
            [
                'nip_nrp' => 'DEMO-SATPOL-003',
                'email' => 'petugas-tindak-cepat@siriksa.test',
                'nama' => 'Petugas Demo Linmas',
                'regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
                'kecamatan' => 'Tanjungsari',
                'wilayah' => 'Tanjungsari',
                'status_tugas' => 'bertugas',
                'lokasi_terakhir' => 'Posko Kecamatan Tanjungsari',
            ],
        ];

        $petugasByNip = [];
        foreach ($assignments as $assignment) {
            $user = User::query()->firstOrCreate(
                ['email' => $assignment['email']],
                [
                    'name' => $assignment['nama'],
                    'password' => 'SatpolDemo!2026',
                    'role' => User::ROLE_PETUGAS,
                ],
            );

            if ($user->role !== User::ROLE_PETUGAS) {
                throw new RuntimeException(
                    'Email akun demo sudah digunakan oleh akun non-Petugas: '.$assignment['email'],
                );
            }

            $kecamatan = Kecamatan::query()
                ->where('nama', $assignment['kecamatan'])
                ->firstOrFail();
            $wilayah = $kecamatan->wilayahLinmas()
                ->where('nama', $assignment['wilayah'])
                ->firstOrFail();

            $existingPetugas = PetugasSatpolPp::query()
                ->where('nip_nrp', $assignment['nip_nrp'])
                ->first();

            if ($existingPetugas?->user_id !== null
                && (int) $existingPetugas->user_id !== (int) $user->id) {
                throw new RuntimeException(
                    'Profil demo sudah tertaut ke akun lain: '.$assignment['nip_nrp'],
                );
            }

            $petugas = PetugasSatpolPp::query()->updateOrCreate(
                ['nip_nrp' => $assignment['nip_nrp']],
                [
                    'nama' => $assignment['nama'],
                    'user_id' => $user->id,
                    'regu_bidang' => $assignment['regu_bidang'],
                    'wilayah_linmas_id' => $wilayah->id,
                    'lokasi_terakhir' => $assignment['lokasi_terakhir'],
                ],
            );

            if ($petugas->wasRecentlyCreated) {
                $petugas->forceFill([
                    'status_tugas' => $assignment['status_tugas'],
                    'catatan' => 'Data simulasi untuk demonstrasi Tema 14 PjBL.',
                ])->save();
            }

            $petugasByNip[$assignment['nip_nrp']] = $petugas;
        }

        $waktuMulai = now('Asia/Jakarta')->startOfMonth()->addMinute();
        if ($waktuMulai->greaterThanOrEqualTo(now('Asia/Jakarta'))) {
            $waktuMulai = now('Asia/Jakarta')->startOfMinute()->subMinute();
        }

        $examples = [
            [
                'petugas' => 'DEMO-SATPOL-001',
                'demo_key' => 'satpol-demo:tibumtranmas',
                'offset' => 0,
                'jenis_layanan_tugas' => 'Penanganan gangguan ketertiban',
                'deskripsi_tugas' => 'Verifikasi gangguan ketertiban di lokasi laporan, koordinasikan penanganan, dan dokumentasikan hasil pemeriksaan.',
                'checklist_sop' => [
                    'Konfirmasi lokasi dan tingkat urgensi',
                    'Periksa kewenangan serta prosedur lapangan',
                    'Dokumentasikan hasil dan tindak lanjut',
                ],
                'status' => 'selesai',
                'durasi' => 35,
                'standar' => 45,
                'prosedur' => true,
                'biaya' => 'gratis',
            ],
            [
                'petugas' => 'DEMO-SATPOL-002',
                'demo_key' => 'satpol-demo:perda',
                'offset' => 1,
                'jenis_layanan_tugas' => 'Penegakan Peraturan Daerah',
                'deskripsi_tugas' => 'Periksa dugaan pelanggaran Perda, lakukan klarifikasi, dan catat hasil pemeriksaan lapangan.',
                'checklist_sop' => [
                    'Verifikasi objek dan dasar pelanggaran',
                    'Lakukan klarifikasi dengan pihak terkait',
                    'Catat hasil pemeriksaan dan arahan tindak lanjut',
                ],
                'status' => 'selesai',
                'durasi' => 78,
                'standar' => 60,
                'prosedur' => true,
                'biaya' => 'sesuai_standar',
            ],
            [
                'petugas' => 'DEMO-SATPOL-003',
                'demo_key' => 'satpol-demo:linmas',
                'offset' => 2,
                'jenis_layanan_tugas' => 'Respons cepat lapangan',
                'deskripsi_tugas' => 'Tangani permintaan respons cepat Linmas, koordinasikan dengan unsur setempat, dan perbarui progres lapangan.',
                'checklist_sop' => [
                    'Konfirmasi lokasi dan kondisi aktual',
                    'Koordinasikan dengan Linmas/unsur setempat',
                    'Laporkan perkembangan dan hasil penanganan',
                ],
                'status' => 'bertugas',
                'durasi' => null,
                'standar' => 90,
                'prosedur' => false,
                'biaya' => 'gratis',
            ],
            [
                'petugas' => 'DEMO-SATPOL-001',
                'demo_key' => 'satpol-demo:tibumtranmas-siaga',
                'offset' => 3,
                'jenis_layanan_tugas' => 'Pemantauan titik rawan ketertiban',
                'deskripsi_tugas' => 'Lakukan pemantauan titik rawan ketertiban pada jadwal yang ditentukan dan laporkan kondisi awal.',
                'checklist_sop' => [
                    'Periksa titik rawan dan kondisi sekitar',
                    'Pastikan koordinasi dengan petugas setempat',
                    'Catat temuan dan kebutuhan tindak lanjut',
                ],
                'status' => 'siaga',
                'durasi' => null,
                'standar' => 60,
                'prosedur' => false,
                'biaya' => 'gratis',
            ],
            [
                'petugas' => 'DEMO-SATPOL-001',
                'demo_key' => 'satpol-demo:tibumtranmas-bertugas',
                'offset' => 4,
                'jenis_layanan_tugas' => 'Koordinasi penertiban area umum',
                'deskripsi_tugas' => 'Koordinasikan penertiban area umum, dokumentasikan arahan lapangan, dan perbarui realisasi tugas.',
                'checklist_sop' => [
                    'Konfirmasi area dan pihak yang terlibat',
                    'Koordinasikan langkah penertiban',
                    'Perbarui catatan lapangan dan realisasi',
                ],
                'status' => 'bertugas',
                'durasi' => null,
                'standar' => 75,
                'prosedur' => true,
                'biaya' => 'gratis',
            ],
            [
                'petugas' => 'DEMO-SATPOL-002',
                'demo_key' => 'satpol-demo:perda-siaga',
                'offset' => 5,
                'jenis_layanan_tugas' => 'Verifikasi pelanggaran bangunan usaha',
                'deskripsi_tugas' => 'Verifikasi bukti pelanggaran bangunan usaha dan siapkan pemeriksaan lapangan sesuai kewenangan.',
                'checklist_sop' => [
                    'Periksa bukti dan identitas objek',
                    'Konfirmasi dasar Perda yang relevan',
                    'Siapkan rencana pemeriksaan lapangan',
                ],
                'status' => 'siaga',
                'durasi' => null,
                'standar' => 90,
                'prosedur' => false,
                'biaya' => 'gratis',
            ],
            [
                'petugas' => 'DEMO-SATPOL-002',
                'demo_key' => 'satpol-demo:perda-bertugas',
                'offset' => 6,
                'jenis_layanan_tugas' => 'Tindak lanjut pelanggaran jam operasional',
                'deskripsi_tugas' => 'Lakukan tindak lanjut pelanggaran jam operasional, beri arahan sesuai ketentuan, dan catat hasilnya.',
                'checklist_sop' => [
                    'Verifikasi waktu dan lokasi pelanggaran',
                    'Sampaikan arahan sesuai ketentuan Perda',
                    'Dokumentasikan hasil tindak lanjut',
                ],
                'status' => 'bertugas',
                'durasi' => null,
                'standar' => 80,
                'prosedur' => true,
                'biaya' => 'sesuai_standar',
            ],
            [
                'petugas' => 'DEMO-SATPOL-003',
                'demo_key' => 'satpol-demo:linmas-siaga',
                'offset' => 7,
                'jenis_layanan_tugas' => 'Patroli kesiapsiagaan Linmas',
                'deskripsi_tugas' => 'Siapkan patroli kesiapsiagaan Linmas, cek titik koordinasi, dan konfirmasi personel yang bertugas.',
                'checklist_sop' => [
                    'Konfirmasi titik patroli dan personel',
                    'Periksa perlengkapan dan jalur koordinasi',
                    'Catat kesiapsiagaan sebelum berangkat',
                ],
                'status' => 'siaga',
                'durasi' => null,
                'standar' => 70,
                'prosedur' => false,
                'biaya' => 'gratis',
            ],
            [
                'petugas' => 'DEMO-SATPOL-003',
                'demo_key' => 'satpol-demo:linmas-selesai',
                'offset' => 8,
                'jenis_layanan_tugas' => 'Pendampingan kegiatan masyarakat',
                'deskripsi_tugas' => 'Dampingi kegiatan masyarakat, pantau kebutuhan pengamanan, dan sampaikan hasil koordinasi.',
                'checklist_sop' => [
                    'Konfirmasi jadwal dan lokasi kegiatan',
                    'Pantau kebutuhan pengamanan Linmas',
                    'Laporkan hasil koordinasi dan penutupan',
                ],
                'status' => 'selesai',
                'durasi' => 55,
                'standar' => 60,
                'prosedur' => true,
                'biaya' => 'gratis',
            ],
        ];

        foreach ($examples as $example) {
            $start = $waktuMulai->copy()->addHours($example['offset']);
            if (PemantauanPetugasSatpolPp::query()
                ->where('demo_key', $example['demo_key'])
                ->exists()) {
                continue;
            }

            $pemantauan = PemantauanPetugasSatpolPp::query()->updateOrCreate(
                ['demo_key' => $example['demo_key']],
                [
                    'petugas_satpol_pp_id' => $petugasByNip[$example['petugas']]->id,
                    'waktu_mulai' => $example['status'] === 'siaga'
                        ? null
                        : $start->copy()->utc(),
                    'jenis_layanan_tugas' => $example['jenis_layanan_tugas'],
                    'deskripsi_tugas' => $example['deskripsi_tugas'],
                    'checklist_sop' => $example['checklist_sop'],
                    'status_tugas' => $example['status'],
                    'prioritas' => 'sedang',
                    'standar_waktu_menit' => $example['standar'],
                    'realisasi_waktu_menit' => null,
                    'sesuai_prosedur' => $example['prosedur'],
                    'sesuai_biaya' => in_array($example['biaya'], ['gratis', 'sesuai_standar'], true),
                    'prosedur_sesuai' => $example['prosedur'],
                    'status_biaya' => $example['biaya'],
                    'catatan' => 'Simulasi demonstrasi; bukan catatan petugas atau kejadian nyata.',
                    'deadline_at' => $start->copy()->addMinutes($example['standar'])->utc(),
                ],
            );

            if ($example['status'] === 'selesai') {
                $pemantauan->selesaikan(
                    $start->copy()->addMinutes($example['durasi'])->utc(),
                    $example['durasi'],
                );
            }
        }
    }
}
