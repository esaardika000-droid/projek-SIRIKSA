<?php

namespace Tests\Feature\Admin;

use App\Models\Kecamatan;
use App\Models\Laporan;
use App\Models\LaporanKeamanan;
use App\Models\Layanan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PemantauanPetugasSatpolPpProgressHistory;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Database\Seeders\PetugasSatpolPpDemoSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PemantauanSatpolPpTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_petugas_satpol_pp(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $akunPetugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $wilayah = $this->createWilayah('Kecamatan Petugas', 'Desa Petugas', 'SPP-01');

        $response = $this->actingAs($admin)->post(route('admin.petugas-satpol-pp.store'), [
            'nama' => 'Petugas Uji',
            'nip_nrp' => 'NIP-TEST-01',
            'user_id' => $akunPetugas->id,
            'regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => 'siaga',
            'lokasi_terakhir' => 'Posko Desa Petugas',
        ]);

        $petugas = PetugasSatpolPp::query()->where('nip_nrp', 'NIP-TEST-01')->firstOrFail();
        $response->assertRedirect(route('admin.pemantauan-satpol-pp.index'));
        $this->assertDatabaseHas('petugas_satpol_pps', [
            'id' => $petugas->id,
            'nama' => 'Petugas Uji',
            'user_id' => $akunPetugas->id,
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => 'siaga',
        ]);

        $this->put(route('admin.petugas-satpol-pp.update', $petugas), [
            'nama' => 'Petugas Uji Diperbarui',
            'nip_nrp' => 'NIP-TEST-01',
            'regu_bidang' => 'Penegakan Produk Hukum Daerah (Perda)',
            'status_tugas' => 'bertugas',
            'lokasi_terakhir' => 'Lapangan',
        ])->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $this->assertSame('Petugas Uji Diperbarui', $petugas->fresh()->nama);
        $this->assertSame('bertugas', $petugas->fresh()->status_tugas);
        $this->assertSame($akunPetugas->id, $petugas->fresh()->user_id);

        $this->actingAs($admin)
            ->post(route('admin.petugas-satpol-pp.store'), [
                'user_id' => $akunPetugas->id,
                'nama' => 'Petugas Tanpa NIP',
                'regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'status_tugas' => 'siaga',
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('petugas_satpol_pps', 1);

        $this->actingAs($admin)
            ->post(route('admin.petugas-satpol-pp.store'), [
                'nama' => 'Petugas Tanpa NIP',
                'regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'status_tugas' => 'siaga',
            ])
            ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $this->assertDatabaseHas('petugas_satpol_pps', [
            'nama' => 'Petugas Tanpa NIP',
            'nip_nrp' => null,
            'user_id' => null,
        ]);
    }

    public function test_admin_can_create_and_assign_a_petugas_without_a_region(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $akunPetugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($admin)
            ->post(route('admin.petugas-satpol-pp.store'), [
                'nama' => 'Petugas Tanpa Wilayah',
                'user_id' => $akunPetugas->id,
                'regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
                'status_tugas' => 'siaga',
            ])
            ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $petugas = PetugasSatpolPp::query()->where('nama', 'Petugas Tanpa Wilayah')->firstOrFail();
        $this->assertDatabaseHas('petugas_satpol_pps', [
            'id' => $petugas->id,
            'wilayah_linmas_id' => null,
            'regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
        ]);

        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Pengamanan Regu Linmas',
            'deskripsi' => 'Layanan untuk uji penugasan internal.',
            'persyaratan' => 'Tidak ada.',
            'waktu_proses' => '60 menit',
            'biaya_layanan' => 'GRATIS',
            'prosedur' => 'Tindak lanjuti tugas.',
            'is_active' => true,
            'standar_waktu_menit' => 60,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pemantauan-satpol-pp.assign'), [
                'petugas_satpol_pp_id' => $petugas->id,
                'layanan_id' => $layanan->id,
                'prioritas' => 'sedang',
            ])
            ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $this->assertDatabaseHas('pemantauan_petugas_satpol_pps', [
            'petugas_satpol_pp_id' => $petugas->id,
            'layanan_id' => $layanan->id,
            'status_tugas' => 'siaga',
        ]);

        $dashboard = $this->actingAs($admin)
            ->get(route('admin.pemantauan-satpol-pp.index', ['regu_bidang' => 'Perlindungan Masyarakat (Linmas)']));

        $dashboard->assertOk()
            ->assertSee('Petugas Tanpa Wilayah')
            ->assertSee('Perlindungan Masyarakat (Linmas)')
            ->assertDontSee('Kecamatan Tugas');

        $form = $this->actingAs($admin)
            ->get(route('admin.petugas-satpol-pp.create'));

        $form->assertOk()
            ->assertSee('Regu/Bidang')
            ->assertDontSee('name="kecamatan_id"', false)
            ->assertDontSee('name="wilayah_linmas_id"', false)
            ->assertDontSee('Kecamatan tugas');
    }

    public function test_petugas_role_cannot_access_satpol_pp_monitoring(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.pemantauan-satpol-pp.index'))
            ->assertForbidden();
    }

    public function test_completed_monitoring_calculates_duration_and_compliance_from_all_requirements(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Log', 'Desa Log', 'SPP-04');
        $petugas = $this->createPetugas($wilayah, 'Petugas Log');

        $this->actingAs($admin)
            ->post(route('admin.pemantauan-satpol-pp.store'), [
                'petugas_satpol_pp_id' => $petugas->id,
                'waktu_mulai' => '2026-03-12T08:00',
                'waktu_selesai' => '2026-03-12T08:45',
                'standar_waktu_menit' => 45,
                'jenis_layanan_tugas' => 'Penanganan gangguan ketertiban',
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
            ])
            ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $pemantauan = PemantauanPetugasSatpolPp::query()->firstOrFail();
        $this->assertSame(45, $pemantauan->realisasi_durasi_menit);
        $this->assertSame(45, $pemantauan->realisasi_waktu_menit);
        $this->assertSame('sesuai', $pemantauan->status_kepatuhan);
        $this->assertDatabaseHas('pemantauan_petugas_satpol_pps', [
            'id' => $pemantauan->id,
            'realisasi_durasi_menit' => 45,
            'realisasi_waktu_menit' => 45,
            'sesuai_prosedur' => true,
            'sesuai_biaya' => true,
            'status_kepatuhan' => 'sesuai',
        ]);
    }

    public function test_monitoring_is_noncompliant_when_time_procedure_or_fee_does_not_meet_the_standard(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Evaluasi', 'Desa Evaluasi', 'SPP-05');
        $petugas = $this->createPetugas($wilayah, 'Petugas Evaluasi');
        $cases = [
            [
                'waktu_selesai' => '2026-03-12T09:01',
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
                'durasi' => 61,
            ],
            [
                'waktu_selesai' => '2026-03-12T08:30',
                'sesuai_prosedur' => '0',
                'status_biaya' => 'gratis',
                'durasi' => 30,
            ],
            [
                'waktu_selesai' => '2026-03-12T08:30',
                'sesuai_prosedur' => '1',
                'status_biaya' => 'tidak_sesuai',
                'durasi' => 30,
            ],
            [
                'waktu_selesai' => '2026-03-12T08:30:59',
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
                'durasi' => 31,
            ],
        ];

        foreach ($cases as $case) {
            $this->actingAs($admin)
                ->post(route('admin.pemantauan-satpol-pp.store'), [
                    'petugas_satpol_pp_id' => $petugas->id,
                    'waktu_mulai' => '2026-03-12T08:00',
                    'waktu_selesai' => $case['waktu_selesai'],
                    'standar_waktu_menit' => 30,
                    'jenis_layanan_tugas' => 'Pengujian kepatuhan',
                    'sesuai_prosedur' => $case['sesuai_prosedur'],
                    'status_biaya' => $case['status_biaya'],
                ])
                ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

            $this->assertDatabaseHas('pemantauan_petugas_satpol_pps', [
                'petugas_satpol_pp_id' => $petugas->id,
                'realisasi_durasi_menit' => $case['durasi'],
                'status_kepatuhan' => 'tidak_sesuai',
            ]);
        }
    }

    public function test_monitoring_rejects_both_report_links_and_does_not_create_a_log(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Validasi', 'Desa Validasi', 'SPP-06');
        $petugas = $this->createPetugas($wilayah, 'Petugas Validasi');
        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Layanan Pemantauan',
            'deskripsi' => 'Layanan untuk uji keterkaitan laporan.',
            'persyaratan' => 'Tidak ada.',
            'waktu_proses' => '30 menit',
            'biaya_layanan' => 'GRATIS',
            'prosedur' => 'Tidak ada.',
            'is_active' => true,
        ]);
        $laporan = Laporan::query()->create([
            'nomor_tiket' => 'SPP-LAP-001',
            'layanan_id' => $layanan->id,
            'nama_pelapor' => 'Pelapor Uji',
            'kontak_pelapor' => 'pelapor@example.test',
            'uraian_laporan' => 'Laporan untuk pengujian.',
            'wilayah_linmas_id' => $wilayah->id,
        ]);
        $laporanKeamanan = LaporanKeamanan::query()->create([
            'nomor_tiket' => 'SPP-KEAMANAN-001',
            'wilayah_linmas_id' => $wilayah->id,
            'jenis_kejadian' => 'Gangguan ketertiban',
            'waktu_kejadian' => '2026-03-12 08:00:00',
            'lokasi_detail' => 'Desa Validasi',
            'uraian' => 'Laporan keamanan untuk pengujian.',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pemantauan-satpol-pp.store'), [
                'petugas_satpol_pp_id' => $petugas->id,
                'laporan_id' => $laporan->id,
                'laporan_keamanan_id' => $laporanKeamanan->id,
                'jenis_layanan_tugas' => 'Laporan terkait',
                'waktu_mulai' => '2026-03-12T08:00',
                'standar_waktu_menit' => 30,
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
            ])
            ->assertSessionHasErrors([
                'laporan_id' => 'Pilih laporan pelayanan atau laporan keamanan, bukan keduanya.',
            ]);

        $this->assertDatabaseCount('pemantauan_petugas_satpol_pps', 0);
    }

    public function test_monitoring_rejects_a_finish_time_equal_to_the_start_time(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Durasi Nol', 'Desa Durasi Nol', 'SPP-08');
        $petugas = $this->createPetugas($wilayah, 'Petugas Durasi Nol');

        $this->actingAs($admin)
            ->post(route('admin.pemantauan-satpol-pp.store'), [
                'petugas_satpol_pp_id' => $petugas->id,
                'jenis_layanan_tugas' => 'Pemantauan lapangan',
                'waktu_mulai' => '2026-03-12T08:00',
                'waktu_selesai' => '2026-03-12T08:00',
                'standar_waktu_menit' => 30,
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
            ])
            ->assertSessionHasErrors([
                'waktu_selesai' => 'Waktu selesai harus setelah waktu mulai.',
            ]);

        $this->assertDatabaseCount('pemantauan_petugas_satpol_pps', 0);
    }

    public function test_dashboard_fields_migration_backfills_values_from_legacy_monitoring_columns(): void
    {
        $wilayah = $this->createWilayah('Kecamatan Migrasi', 'Desa Migrasi', 'SPP-MIG-01');
        $petugas = $this->createPetugas($wilayah, 'Petugas Migrasi');
        $waktuMulai = Carbon::parse('2026-03-12 08:00:00', 'Asia/Jakarta')->utc();
        $pemantauan = $petugas->pemantauans()->create([
            'jenis_layanan_tugas' => 'Tugas Legacy',
            'waktu_mulai' => $waktuMulai,
            'standar_waktu_menit' => 60,
            'sesuai_prosedur' => true,
            'sesuai_biaya' => true,
            'prosedur_sesuai' => true,
            'status_biaya' => 'gratis',
        ]);
        DB::table('pemantauan_petugas_satpol_pps')
            ->where('id', $pemantauan->id)
            ->update(['realisasi_durasi_menit' => 47]);

        Schema::table('pemantauan_petugas_satpol_pps', function (Blueprint $table): void {
            $table->dropColumn([
                'jenis_layanan_tugas',
                'realisasi_waktu_menit',
                'sesuai_prosedur',
                'sesuai_biaya',
            ]);
        });

        $migration = require database_path(
            'migrations/2026_12_07_003723_add_main_dashboard_fields_to_pemantauan_petugas_satpol_pps_table.php',
        );
        $migration->up();

        $backfilled = DB::table('pemantauan_petugas_satpol_pps')
            ->where('id', $pemantauan->id)
            ->first();

        $this->assertSame(47, (int) $backfilled->realisasi_waktu_menit);
        $this->assertSame(1, (int) $backfilled->sesuai_prosedur);
        $this->assertSame(1, (int) $backfilled->sesuai_biaya);
        $this->assertSame('Pemantauan lapangan', $backfilled->jenis_layanan_tugas);
    }

    public function test_dashboard_shows_filtered_monthly_aggregate_and_active_task_rows(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan KPI', 'Desa KPI', 'SPP-07');
        $petugasSiaga = $this->createPetugas($wilayah, 'Petugas KPI Siaga', 'siaga');
        $petugasBertugas = $this->createPetugas($wilayah, 'Petugas KPI Bertugas', 'bertugas');
        $this->createCompletedMonitoring($petugasSiaga, '2026-03-05 08:00:00', 40, 60, 'sesuai');
        $this->createCompletedMonitoring($petugasBertugas, '2026-03-06 08:00:00', 80, 60, 'tidak_sesuai');
        $petugasBertugas->pemantauans()->create([
            'jenis_layanan_tugas' => 'Tugas yang masih berjalan',
            'waktu_mulai' => Carbon::parse('2026-03-20 08:00:00', 'Asia/Jakarta')->utc(),
            'standar_waktu_menit' => 90,
            'sesuai_prosedur' => true,
            'sesuai_biaya' => true,
            'prosedur_sesuai' => true,
            'status_biaya' => 'gratis',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.pemantauan-satpol-pp.index', [
            'regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'status_kepatuhan' => 'sesuai',
        ]));

        $response->assertOk()
            ->assertSee('Pemantauan Petugas Satpol PP')
            ->assertSee('Regu / Bidang')
            ->assertSee('name="regu_bidang"', false)
            ->assertDontSee('name="kecamatan_id"', false)
            ->assertDontSee('Kecamatan Tugas')
            ->assertSee('Petugas KPI Siaga')
            ->assertSee('Sesuai Standar');
        $this->assertSame(
            ['Petugas KPI Siaga'],
            $response->viewData('pemantauans')
                ->getCollection()
                ->pluck('petugasSatpolPp.nama')
                ->all(),
        );
        $this->assertSame(2, $response->viewData('stats')['total_petugas']);
        $this->assertSame(1, $response->viewData('stats')['bertugas']);
        $this->assertSame(60.0, $response->viewData('stats')['rata_rata_realisasi_menit']);
        $this->assertSame(60.0, $response->viewData('stats')['rata_rata_standar_menit']);
        $this->assertSame(50.0, $response->viewData('stats')['tingkat_kepatuhan']);
    }

    public function test_admin_dashboard_filters_by_a_regu_from_existing_officer_data(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Regu Filter', 'Desa Regu Filter', 'SPP-REGU-01');
        $ketertiban = $this->createPetugas($wilayah, 'Petugas Ketertiban');
        $ketertiban->update(['regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)']);
        $penegakan = $this->createPetugas($wilayah, 'Petugas Penegakan');
        $penegakan->update(['regu_bidang' => 'Penegakan Produk Hukum Daerah (Perda)']);
        $this->createCompletedMonitoring($ketertiban, '2026-03-05 08:00:00', 40, 60, 'sesuai');
        $this->createCompletedMonitoring($penegakan, '2026-03-06 08:00:00', 50, 60, 'sesuai');

        $response = $this->actingAs($admin)->get(route('admin.pemantauan-satpol-pp.index', [
            'regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
        ]));

        $response->assertOk()
            ->assertSee('Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)')
            ->assertSee('Petugas Penegakan')
            ->assertDontSee('Kecamatan Regu Filter')
            ->assertDontSee('Desa Regu Filter');
        $this->assertSame([
            'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'Penegakan Produk Hukum Daerah (Perda)',
            'Perlindungan Masyarakat (Linmas)',
        ], $response->viewData('reguBidangOptions')->all());
        $this->assertSame(1, $response->viewData('stats')['total_petugas']);
        $this->assertCount(1, $response->viewData('pemantauans')->getCollection());
        $this->assertSame(
            ['Petugas Ketertiban'],
            $response->viewData('pemantauans')
                ->getCollection()
                ->pluck('petugasSatpolPp.nama')
                ->all(),
        );
        $this->assertSame(
            ['Petugas Ketertiban', 'Petugas Penegakan'],
            $response->viewData('officerPerformanceSummary')['overall']->pluck('nama')->all(),
        );
        $this->assertCount(1, $response->viewData('serviceComplianceRows'));
    }

    public function test_admin_dashboard_rejects_a_regu_not_present_in_officer_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Regu Validasi', 'Desa Regu Validasi', 'SPP-REGU-02');
        $this->createPetugas($wilayah, 'Petugas Regu Validasi');

        $this->actingAs($admin)
            ->get(route('admin.pemantauan-satpol-pp.index', [
                'regu_bidang' => 'Regu Tidak Dikenal',
            ]))
            ->assertRedirect(route('public.home'))
            ->assertSessionHasErrors('regu_bidang');
    }

    public function test_admin_can_edit_a_completed_task_and_updates_monthly_compliance_summaries(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Edit Tugas', 'Desa Edit Tugas', 'SPP-EDIT-01');
        $petugas = $this->createPetugas($wilayah, 'Petugas Edit Tugas');
        $task = $this->createCompletedMonitoring(
            $petugas,
            '2026-03-05 08:00:00',
            40,
            60,
            'sesuai',
        );
        $task->update(['catatan_lapangan' => 'Catatan lapangan petugas.']);

        $editResponse = $this->actingAs($admin)
            ->get(route('admin.pemantauan-satpol-pp.edit', $task))
            ->assertOk()
            ->assertSee('Edit tugas pemantauan')
            ->assertSee('Petugas Edit Tugas')
            ->assertSee('name="status_kepatuhan"', false);
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*\bname="realisasi_waktu_menit")(?=[^>]*\bvalue="40")[^>]*>/',
            $editResponse->getContent(),
        );

        $this->actingAs($admin)
            ->put(route('admin.pemantauan-satpol-pp.update', $task), [
                'petugas_satpol_pp_id' => $petugas->id,
                'jenis_layanan_tugas' => 'Pemantauan demonstrasi diperbarui',
                'status_tugas' => 'selesai',
                'waktu_mulai' => '2026-03-05T08:00',
                'waktu_selesai' => '2026-03-05T08:40',
                'standar_waktu_menit' => 60,
                'realisasi_waktu_menit' => 75,
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
                'status_kepatuhan' => 'tidak_sesuai',
                'catatan' => 'Realisasi dikoreksi setelah verifikasi.',
            ])
            ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $task->refresh();
        $this->assertSame('selesai', $task->status_tugas);
        $this->assertSame('Pemantauan demonstrasi diperbarui', $task->jenis_layanan_tugas);
        $this->assertSame(75, $task->realisasi_waktu_menit);
        $this->assertSame(40, $task->realisasi_durasi_menit);
        $this->assertSame('tidak_sesuai', $task->status_kepatuhan);
        $this->assertSame('Realisasi dikoreksi setelah verifikasi.', $task->catatan);

        $dashboard = $this->actingAs($admin)->get(route('admin.pemantauan-satpol-pp.index'));
        $rows = $dashboard->viewData('serviceComplianceRows')->keyBy('nama_layanan');

        $this->assertSame(75.0, $dashboard->viewData('stats')['rata_rata_realisasi_menit']);
        $this->assertSame(0.0, $dashboard->viewData('stats')['tingkat_kepatuhan']);
        $this->assertSame(75.0, $rows['Pemantauan demonstrasi diperbarui']->rata_rata_realisasi_menit);
        $this->assertFalse($rows['Pemantauan demonstrasi diperbarui']->sesuai_standar);
        $performanceRows = $dashboard->viewData('officerPerformanceSummary')['overall']->keyBy('nama');
        $this->assertSame('merah', $performanceRows['Petugas Edit Tugas']->status_warna);
        $this->assertSame(
            'Catatan lapangan petugas.',
            $performanceRows['Petugas Edit Tugas']->catatan_manual,
        );

        $history = PemantauanPetugasSatpolPpProgressHistory::query()
            ->where('pemantauan_petugas_satpol_pp_id', $task->id)
            ->where('action', 'admin_updated')
            ->firstOrFail();
        $this->assertSame($admin->id, $history->actor_user_id);
        $this->assertSame('selesai', $history->after['status_tugas']);
        $this->assertSame(75, $history->after['realisasi_waktu_menit']);
    }

    public function test_dashboard_scores_each_officer_and_includes_manual_notes_and_recommendations(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Skor Petugas', 'Desa Skor Petugas', 'SPP-SKOR-01');

        $petugasAktif = $this->createPetugas($wilayah, 'Petugas Tugas Aktif');
        $petugasAktif->pemantauans()->create([
            'jenis_layanan_tugas' => 'Tugas masih berjalan',
            'status_tugas' => 'bertugas',
            'waktu_mulai' => Carbon::parse('2026-02-12 08:00:00', 'Asia/Jakarta')->utc(),
            'standar_waktu_menit' => 60,
            'status_biaya' => 'gratis',
        ]);

        $petugasTidakPatuh = $this->createPetugas($wilayah, 'Petugas Tidak Patuh');
        $this->createCompletedMonitoring(
            $petugasTidakPatuh,
            '2026-03-05 08:00:00',
            70,
            60,
            'tidak_sesuai',
        );

        $petugasMendekatiStandar = $this->createPetugas($wilayah, 'Petugas Mendekati Standar');
        $this->createCompletedMonitoring(
            $petugasMendekatiStandar,
            '2026-03-06 08:00:00',
            65,
            60,
            'sesuai',
        );

        $petugasDenganCatatan = $this->createPetugas($wilayah, 'Petugas Dengan Catatan');
        $taskWithNote = $this->createCompletedMonitoring(
            $petugasDenganCatatan,
            '2026-03-07 08:00:00',
            20,
            60,
            'sesuai',
        );
        $taskWithNote->update(['catatan_lapangan' => 'Catatan perlu ditindaklanjuti.']);

        $petugasPatuh = $this->createPetugas($wilayah, 'Petugas Patuh');
        $this->createCompletedMonitoring(
            $petugasPatuh,
            '2026-03-08 08:00:00',
            20,
            60,
            'sesuai',
        );

        $petugasTanpaData = $this->createPetugas($wilayah, 'Petugas Tanpa Data Periode');
        $this->createCompletedMonitoring(
            $petugasTanpaData,
            '2026-02-07 08:00:00',
            20,
            60,
            'sesuai',
        );

        $response = $this->actingAs($admin)->get(route('admin.pemantauan-satpol-pp.index'));
        $performanceRows = $response->viewData('officerPerformanceSummary')['overall']->keyBy('nama');

        $response->assertOk()
            ->assertSee('Indikator kinerja per Regu / Bidang')
            ->assertSee('Rekap keseluruhan')
            ->assertSee('Catatan / rekomendasi');
        $this->assertSame('merah', $performanceRows['Petugas Tugas Aktif']->status_warna);
        $this->assertSame('merah', $performanceRows['Petugas Tidak Patuh']->status_warna);
        $this->assertSame('kuning', $performanceRows['Petugas Mendekati Standar']->status_warna);
        $this->assertSame('hijau', $performanceRows['Petugas Dengan Catatan']->status_warna);
        $this->assertSame('hijau', $performanceRows['Petugas Patuh']->status_warna);
        $this->assertSame('belum_ada_data', $performanceRows['Petugas Tanpa Data Periode']->status_warna);
        $this->assertSame('Catatan perlu ditindaklanjuti.', $performanceRows['Petugas Dengan Catatan']->catatan_manual);
        $this->assertStringContainsString('koordinasi', strtolower($performanceRows['Petugas Mendekati Standar']->rekomendasi));
        $this->assertStringContainsString('evaluasi', strtolower($performanceRows['Petugas Tugas Aktif']->rekomendasi));
    }

    public function test_officer_groups_and_overall_summary_ignore_task_filters_and_pagination(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Rekap Global', 'Desa Rekap Global', 'SPP-GLOBAL-01');
        $petugasBidangA = $this->createPetugas($wilayah, 'Petugas Bidang A');
        $petugasBidangB = $this->createPetugas($wilayah, 'Petugas Bidang B');
        $petugasBidangB->update(['regu_bidang' => 'Penegakan Produk Hukum Daerah (Perda)']);

        foreach (range(1, 26) as $taskNumber) {
            $petugasBidangA->pemantauans()->create([
                'jenis_layanan_tugas' => 'Tugas aktif '.$taskNumber,
                'status_tugas' => 'siaga',
                'standar_waktu_menit' => 60,
                'status_biaya' => 'gratis',
            ]);
        }

        $this->createCompletedMonitoring(
            $petugasBidangB,
            '2026-03-10 08:00:00',
            20,
            60,
            'sesuai',
        );

        $response = $this->actingAs($admin)->get(route('admin.pemantauan-satpol-pp.index', [
            'regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'status_kepatuhan' => 'belum_selesai',
        ]));
        $summary = $response->viewData('officerPerformanceSummary');
        $overallRows = $summary['overall']->keyBy('nama');

        $response->assertOk()
            ->assertSee('Petugas Bidang A')
            ->assertSee('Penegakan Produk Hukum Daerah (Perda)');
        $this->assertCount(25, $response->viewData('pemantauans')->getCollection());
        $this->assertCount(2, $overallRows);
        $this->assertCount(3, $summary['groups']);
        $this->assertSame(26, $overallRows['Petugas Bidang A']->jumlah_tugas_aktif);
        $this->assertSame('hijau', $overallRows['Petugas Bidang B']->status_warna);
        $this->assertSame(1, $overallRows['Petugas Bidang B']->jumlah_tugas_selesai);

        $taskSummary = $response->viewData('taskPerformanceSummary');
        $this->assertCount(3, $taskSummary['groups']);
        $this->assertCount(26, $taskSummary['groups'][PetugasSatpolPp::BIDANG_RESMI[0]]);
        $this->assertCount(1, $taskSummary['groups'][PetugasSatpolPp::BIDANG_RESMI[1]]);
        $this->assertCount(27, $taskSummary['overall']);
    }

    public function test_task_indicator_uses_the_20_percent_completion_boundary(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Batas 20', 'Desa Batas 20', 'SPP-BOUNDARY-01');
        $petugas = $this->createPetugas($wilayah, 'Petugas Batas 20');
        $withinTolerance = $this->createCompletedMonitoring(
            $petugas,
            '2026-03-05 08:00:00',
            72,
            60,
            'sesuai',
        );
        $overTolerance = $this->createCompletedMonitoring(
            $petugas,
            '2026-03-06 08:00:00',
            73,
            60,
            'sesuai',
        );

        $taskSummary = $this->actingAs($admin)
            ->get(route('admin.pemantauan-satpol-pp.index'))
            ->viewData('taskPerformanceSummary')['overall']
            ->keyBy('id');

        $this->assertSame('kuning', $taskSummary[$withinTolerance->id]->status_warna);
        $this->assertSame('merah', $taskSummary[$overTolerance->id]->status_warna);
    }

    public function test_repair_migration_is_repeatable_and_keeps_the_demo_key_index_unique(): void
    {
        $migration = require database_path(
            'migrations/2026_12_14_123500_repair_satpol_pp_monitoring_schema_and_demo_keys.php',
        );

        $migration->up();

        $this->assertTrue(Schema::hasColumn('pemantauan_petugas_satpol_pps', 'demo_key'));
        $this->assertTrue(
            collect(Schema::getIndexes('pemantauan_petugas_satpol_pps'))
                ->contains(fn (array $index): bool => $index['name'] === 'pspps_demo_key_unique'
                    && $index['unique'] === true),
        );
    }

    public function test_admin_cannot_mark_a_task_compliant_when_realization_exceeds_its_standard(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Edit Validasi', 'Desa Edit Validasi', 'SPP-EDIT-02');
        $petugas = $this->createPetugas($wilayah, 'Petugas Edit Validasi');
        $task = $this->createCompletedMonitoring(
            $petugas,
            '2026-03-05 08:00:00',
            40,
            60,
            'sesuai',
        );

        $this->actingAs($admin)
            ->put(route('admin.pemantauan-satpol-pp.update', $task), [
                'petugas_satpol_pp_id' => $petugas->id,
                'jenis_layanan_tugas' => 'Pemantauan demonstrasi',
                'status_tugas' => 'selesai',
                'waktu_mulai' => '2026-03-05T08:00',
                'waktu_selesai' => '2026-03-05T08:40',
                'standar_waktu_menit' => 60,
                'realisasi_waktu_menit' => 75,
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
                'status_kepatuhan' => 'sesuai',
                'catatan' => 'Tidak boleh disimpan sebagai sesuai.',
            ])
            ->assertSessionHasErrors([
                'status_kepatuhan' => 'Tugas yang melampaui standar atau tidak memenuhi prosedur/biaya tidak dapat ditandai sesuai.',
            ]);

        $this->assertSame(40, $task->fresh()->realisasi_waktu_menit);
        $this->assertSame('sesuai', $task->fresh()->status_kepatuhan);
    }

    public function test_admin_can_update_an_active_task_without_creating_a_final_compliance_result(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Edit Aktif', 'Desa Edit Aktif', 'SPP-EDIT-03');
        $petugas = $this->createPetugas($wilayah, 'Petugas Edit Aktif');
        $task = $petugas->pemantauans()->create([
            'jenis_layanan_tugas' => 'Pemantauan awal',
            'standar_waktu_menit' => 60,
            'status_tugas' => 'siaga',
            'status_biaya' => 'gratis',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pemantauan-satpol-pp.update', $task), [
                'petugas_satpol_pp_id' => $petugas->id,
                'jenis_layanan_tugas' => 'Pemantauan berjalan',
                'status_tugas' => 'bertugas',
                'waktu_mulai' => '2026-03-12T08:00',
                'waktu_selesai' => '',
                'standar_waktu_menit' => 60,
                'realisasi_waktu_menit' => '',
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
                'status_kepatuhan' => 'belum_selesai',
                'catatan' => 'Petugas sudah check-in.',
            ])
            ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $this->assertDatabaseHas('pemantauan_petugas_satpol_pps', [
            'id' => $task->id,
            'status_tugas' => 'bertugas',
            'waktu_selesai' => null,
            'realisasi_waktu_menit' => null,
            'status_kepatuhan' => null,
            'catatan' => 'Petugas sudah check-in.',
        ]);
        $this->assertSame('bertugas', $petugas->fresh()->status_tugas);
    }

    public function test_admin_can_reassign_a_completed_task_and_preserves_handoff_history(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $petugasUser = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $wilayah = $this->createWilayah('Kecamatan Edit Alih', 'Desa Edit Alih', 'SPP-EDIT-04');
        $petugasLama = $this->createPetugas($wilayah, 'Petugas Penanggung Jawab Lama');
        $petugasBaru = PetugasSatpolPp::query()->create([
            'nama' => 'Petugas Penanggung Jawab Baru',
            'user_id' => $petugasUser->id,
            'regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => 'siaga',
        ]);
        $task = $this->createCompletedMonitoring(
            $petugasLama,
            '2026-03-05 08:00:00',
            40,
            60,
            'sesuai',
        );

        $this->actingAs($admin)
            ->put(route('admin.pemantauan-satpol-pp.update', $task), [
                'petugas_satpol_pp_id' => $petugasBaru->id,
                'jenis_layanan_tugas' => 'Pemantauan demonstrasi',
                'status_tugas' => 'selesai',
                'waktu_mulai' => '2026-03-05T08:00',
                'waktu_selesai' => '2026-03-05T08:40',
                'standar_waktu_menit' => 60,
                'realisasi_waktu_menit' => 40,
                'sesuai_prosedur' => '1',
                'status_biaya' => 'gratis',
                'status_kepatuhan' => 'sesuai',
                'catatan' => '',
                'catatan_serah_terima' => 'Koreksi penanggung jawab administratif.',
            ])
            ->assertRedirect(route('admin.pemantauan-satpol-pp.index'));

        $this->assertDatabaseHas('pemantauan_petugas_satpol_pps', [
            'id' => $task->id,
            'petugas_satpol_pp_id' => $petugasBaru->id,
            'status_tugas' => 'selesai',
            'status_kepatuhan' => 'sesuai',
        ]);
        $this->assertDatabaseHas('pemantauan_petugas_satpol_pp_handoffs', [
            'pemantauan_petugas_satpol_pp_id' => $task->id,
            'dari_petugas_satpol_pp_id' => $petugasLama->id,
            'ke_petugas_satpol_pp_id' => $petugasBaru->id,
            'dari_regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'ke_regu_bidang' => 'Perlindungan Masyarakat (Linmas)',
            'diubah_oleh_user_id' => $admin->id,
            'catatan' => 'Koreksi penanggung jawab administratif.',
        ]);
    }

    public function test_petugas_cannot_access_the_admin_task_edit_form(): void
    {
        $petugasUser = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $wilayah = $this->createWilayah('Kecamatan Edit Akses', 'Desa Edit Akses', 'SPP-EDIT-05');
        $petugas = $this->createPetugas($wilayah, 'Petugas Edit Akses');
        $task = $this->createCompletedMonitoring(
            $petugas,
            '2026-03-05 08:00:00',
            40,
            60,
            'sesuai',
        );

        $this->actingAs($petugasUser)
            ->get(route('admin.pemantauan-satpol-pp.edit', $task))
            ->assertForbidden();
    }

    public function test_dashboard_groups_completed_tasks_by_service_and_requires_every_task_to_meet_the_standard(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kecamatan Rekap Layanan', 'Desa Rekap Layanan', 'SPP-09');
        $petugasPatuh = $this->createPetugas($wilayah, 'Petugas Patuh');
        $petugasEvaluasi = $this->createPetugas($wilayah, 'Petugas Evaluasi Layanan');
        $this->createCompletedMonitoring(
            $petugasPatuh,
            '2026-03-05 08:00:00',
            20,
            30,
            'sesuai',
        );
        $this->createCompletedMonitoring(
            $petugasEvaluasi,
            '2026-03-06 08:00:00',
            35,
            30,
            'tidak_sesuai',
        );
        $this->createCompletedMonitoring(
            $petugasPatuh,
            '2026-03-07 08:00:00',
            20,
            30,
            'sesuai',
        );

        $response = $this->actingAs($admin)->get(route('admin.pemantauan-satpol-pp.index'));
        $rows = $response->viewData('serviceComplianceRows')->keyBy('nama_layanan');

        $response->assertOk()
            ->assertSee('Kepatuhan per jenis layanan')
            ->assertSee('Tidak Sesuai');
        $this->assertSame(3, $rows['Pemantauan demonstrasi']->jumlah_layanan);
        $this->assertSame(30.0, $rows['Pemantauan demonstrasi']->standar_waktu_menit);
        $this->assertSame(25.0, $rows['Pemantauan demonstrasi']->rata_rata_realisasi_menit);
        $this->assertFalse($rows['Pemantauan demonstrasi']->sesuai_standar);
        $this->assertSame(1, $rows->count());
    }

    public function test_demo_seeder_can_run_repeatedly_without_duplicating_officers_or_logs(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00', 'Asia/Jakarta'));

        $this->seed(PetugasSatpolPpDemoSeeder::class);
        $this->seed(PetugasSatpolPpDemoSeeder::class);

        $this->assertDatabaseCount('petugas_satpol_pps', 3);
        $this->assertDatabaseCount('pemantauan_petugas_satpol_pps', 9);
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

    private function createPetugas(
        WilayahLinmas $wilayah,
        string $nama,
        string $status = 'siaga',
    ): PetugasSatpolPp {
        return PetugasSatpolPp::query()->create([
            'nama' => $nama,
            'regu_bidang' => 'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => $status,
        ]);
    }

    private function createCompletedMonitoring(
        PetugasSatpolPp $petugas,
        string $startedAt,
        int $duration,
        int $standard,
        string $compliance,
    ): PemantauanPetugasSatpolPp {
        $start = Carbon::parse($startedAt, 'Asia/Jakarta');
        $pemantauan = $petugas->pemantauans()->create([
            'jenis_layanan_tugas' => 'Pemantauan demonstrasi',
            'waktu_mulai' => $start->copy()->utc(),
            'standar_waktu_menit' => $standard,
            'sesuai_prosedur' => $compliance === 'sesuai',
            'sesuai_biaya' => true,
            'prosedur_sesuai' => $compliance === 'sesuai',
            'status_biaya' => 'gratis',
        ]);
        $pemantauan->selesaikan($start->copy()->addMinutes($duration)->utc());

        return $pemantauan;
    }
}
