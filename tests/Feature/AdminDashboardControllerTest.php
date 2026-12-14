<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Kecamatan;
use App\Models\Layanan;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_places_satpol_monitoring_first_and_shows_compliance_data(): void
    {
        $this->travelTo(Carbon::parse('2026-03-15 12:00:00', 'Asia/Jakarta'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Monitoring Admin']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'SPP-ADMIN-01',
            'nama' => 'Desa Monitoring Admin',
            'jenis' => 'desa',
        ]);
        $petugas = PetugasSatpolPp::query()->create([
            'nama' => 'Nama Petugas Dashboard Admin',
            'nip_nrp' => 'NIP-ADMIN-DASHBOARD',
            'regu_bidang' => 'Ketertiban Umum',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => 'bertugas',
        ]);
        $waktuMulai = Carbon::parse('2026-03-14 08:00:00', 'Asia/Jakarta')->utc();
        $petugas->pemantauans()->create([
            'jenis_layanan_tugas' => 'Penanganan gangguan ketertiban',
            'waktu_mulai' => $waktuMulai,
            'standar_waktu_menit' => 60,
            'sesuai_prosedur' => true,
            'sesuai_biaya' => true,
            'prosedur_sesuai' => true,
            'status_biaya' => 'gratis',
        ])->selesaikan($waktuMulai->copy()->addMinutes(40));

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSeeInOrder([
                'id="satpol-pp-admin-dashboard-heading"',
                'Ikhtisar layanan',
            ], false)
            ->assertSee('Nama Petugas Dashboard Admin')
            ->assertSee('Penanganan gangguan ketertiban')
            ->assertSee('Sesuai Standar');

        $this->assertSame(1, $response->viewData('satpolPpSummary')['total_pemantauan_selesai']);
        $this->assertSame(100.0, $response->viewData('satpolPpSummary')['tingkat_kepatuhan']);
        $this->assertCount(1, $response->viewData('satpolPpRows'));
    }

    public function test_dashboard_counts_only_open_reports_strictly_past_24_hours_as_overdue(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->travelTo(Carbon::parse('2026-03-15 12:00:00', 'UTC'));

        $layanan = Layanan::query()->create([
            'nama_layanan' => 'Layanan Pemantauan SLA',
            'deskripsi' => 'Layanan untuk pengujian SLA.',
            'persyaratan' => 'Identitas.',
            'waktu_proses' => '1 hari',
            'biaya_layanan' => 'GRATIS (Rp 0)',
            'prosedur' => 'Ajukan laporan.',
            'is_active' => true,
        ]);

        foreach ([
            ['SLA-OVERDUE', 'menunggu', '2026-03-14 11:59:59'],
            ['SLA-BOUNDARY', 'diproses', '2026-03-14 12:00:00'],
            ['SLA-COMPLETED', 'selesai', '2026-03-13 12:00:00'],
            ['SLA-REJECTED', 'ditolak', '2026-03-13 12:00:00'],
        ] as [$ticket, $status, $createdAt]) {
            $laporan = Laporan::query()->create([
                'nomor_tiket' => $ticket,
                'layanan_id' => $layanan->id,
                'nama_pelapor' => 'Pelapor SLA',
                'kontak_pelapor' => 'sla@example.test',
                'judul_laporan' => 'Pengujian SLA',
                'uraian_laporan' => 'Laporan untuk memastikan ambang SLA.',
                'status' => $status,
            ]);
            $laporan->forceFill(['created_at' => Carbon::parse($createdAt, 'UTC')])->save();
        }

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Melewati SLA');
        $this->assertSame(1, $response->viewData('stats')['melewati_sla']);
    }

    public function test_admin_is_warned_when_a_demo_account_still_uses_its_default_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@siriksa.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kredensial akun demo masih aktif')
            ->assertDontSee('password');

        $admin->update(['password' => 'a-strong-local-password']);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Kredensial akun demo masih aktif');
    }

    public function test_demo_credential_warning_covers_demo_officer_accounts_without_showing_passwords(): void
    {
        User::factory()->create([
            'email' => 'petugas-ketertiban@siriksa.test',
            'password' => 'SatpolDemo!2026',
            'role' => User::ROLE_PETUGAS,
        ]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kredensial akun demo masih aktif')
            ->assertDontSee('SatpolDemo!2026');
    }
}
