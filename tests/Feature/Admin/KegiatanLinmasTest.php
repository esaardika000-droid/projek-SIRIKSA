<?php

namespace Tests\Feature\Admin;

use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\PersonelLinmas;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KegiatanLinmasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_activity_with_a_required_roster_and_unique_qr(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kegiatan-D-01');
        $personel = $this->createPersonel($wilayah, 'Linmas Kegiatan');

        $this->actingAs($admin)
            ->get(route('admin.kegiatan-linmas.create'))
            ->assertOk()
            ->assertSee('Personel wajib hadir')
            ->assertSee('Tanggal dan waktu selesai')
            ->assertSee('Cari kecamatan...')
            ->assertSee('Cari nama personel...');

        $response = $this->actingAs($admin)->post(route('admin.kegiatan-linmas.store'), [
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => 'Patroli Lingkungan',
            'deskripsi' => 'Patroli rutin wilayah.',
            'waktu_kegiatan' => '2026-03-15T10:00',
            'waktu_selesai' => '2026-03-15T12:00',
            'personel_linmas_ids' => [$personel->id],
        ]);

        $kegiatan = KegiatanLinmas::query()->firstOrFail();
        $response->assertRedirect(route('admin.kegiatan-linmas.qr', $kegiatan));
        $this->assertSame(64, strlen($kegiatan->qr_token));
        $this->assertDatabaseHas('kegiatan_linmas_personel', [
            'kegiatan_linmas_id' => $kegiatan->id,
            'personel_linmas_id' => $personel->id,
            'hadir_at' => null,
        ]);

        $this->get(route('admin.kegiatan-linmas.qr', $kegiatan))
            ->assertOk()
            ->assertSee(route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token))
            ->assertSee($personel->nama)
            ->assertSee('qrcode.min.js');
        $this->get(route('admin.kegiatan-linmas.index', [
            'kecamatan_id' => $wilayah->kecamatan_id,
            'wilayah_linmas_id' => $wilayah->id,
            'q' => 'Patroli',
        ]))
            ->assertOk()
            ->assertSee('Patroli Lingkungan')
            ->assertSee('value="Patroli"', false);
        $this->get(route('admin.kegiatan-linmas.edit', $kegiatan))
            ->assertOk()
            ->assertSee('Linmas Kegiatan');
    }

    public function test_activity_roster_rejects_personel_from_another_area(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kegiatan-D-02');
        $wilayahLain = $this->createWilayah('Kegiatan-D-03', $wilayah->kecamatan);
        $personelLain = $this->createPersonel($wilayahLain, 'Linmas Wilayah Lain');

        $this->actingAs($admin)
            ->from(route('admin.kegiatan-linmas.create'))
            ->post(route('admin.kegiatan-linmas.store'), [
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'nama' => 'Patroli Tidak Valid',
                'waktu_kegiatan' => '2026-03-15T10:00',
                'waktu_selesai' => '2026-03-15T12:00',
                'personel_linmas_ids' => [$personelLain->id],
            ])
            ->assertSessionHasErrors('personel_linmas_ids.0');

        $this->assertDatabaseCount('kegiatan_linmas', 0);
    }

    public function test_activity_form_rejects_a_village_from_a_different_district(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kegiatan-D-06');
        $otherDistrict = Kecamatan::query()->create(['nama' => 'Kecamatan Lain']);
        $wilayahOtherDistrict = $this->createWilayah('Kegiatan-D-07', $otherDistrict);
        $personel = $this->createPersonel($wilayah, 'Linmas Valid');

        $this->actingAs($admin)
            ->from(route('admin.kegiatan-linmas.create'))
            ->post(route('admin.kegiatan-linmas.store'), [
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayahOtherDistrict->id,
                'nama' => 'Kegiatan dengan wilayah tidak cocok',
                'waktu_kegiatan' => '2026-03-15T10:00',
                'waktu_selesai' => '2026-03-15T12:00',
                'personel_linmas_ids' => [$personel->id],
            ])
            ->assertSessionHasErrors('wilayah_linmas_id');
    }

    public function test_activity_rejects_an_end_time_before_its_start_time(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kegiatan-D-08');
        $personel = $this->createPersonel($wilayah, 'Linmas Jadwal Tidak Valid');

        $this->actingAs($admin)
            ->from(route('admin.kegiatan-linmas.create'))
            ->post(route('admin.kegiatan-linmas.store'), [
                'kecamatan_id' => $wilayah->kecamatan_id,
                'wilayah_linmas_id' => $wilayah->id,
                'nama' => 'Jadwal dengan waktu selesai lebih awal',
                'waktu_kegiatan' => '2026-03-15T10:00',
                'waktu_selesai' => '2026-03-15T09:00',
                'personel_linmas_ids' => [$personel->id],
            ])
            ->assertSessionHasErrors('waktu_selesai');

        $this->assertDatabaseCount('kegiatan_linmas', 0);
    }

    public function test_petugas_cannot_manage_scheduled_linmas_activities(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.kegiatan-linmas.index'))
            ->assertForbidden();
    }

    public function test_activity_with_recorded_attendance_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kegiatan-D-04');
        $personel = $this->createPersonel($wilayah, 'Linmas Terdaftar');
        $kegiatan = KegiatanLinmas::query()->create([
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => 'Kegiatan Tersimpan',
            'waktu_kegiatan' => Carbon::parse('2026-03-15 10:00:00', 'Asia/Jakarta')->utc(),
        ]);
        $kegiatan->personelLinmas()->attach($personel->id, [
            'hadir_at' => Carbon::parse('2026-03-15 03:00:00', 'UTC'),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.kegiatan-linmas.index'))
            ->delete(route('admin.kegiatan-linmas.destroy', $kegiatan))
            ->assertRedirect(route('admin.kegiatan-linmas.index'))
            ->assertSessionHasErrors('kegiatan');

        $this->assertModelExists($kegiatan);
        $this->assertSame(1, DB::table('kegiatan_linmas_personel')->where('kegiatan_linmas_id', $kegiatan->id)->count());
    }

    public function test_personel_cannot_be_deleted_while_assigned_to_a_scheduled_activity(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Kegiatan-D-05');
        $personel = $this->createPersonel($wilayah, 'Linmas Terjadwal');
        $kegiatan = KegiatanLinmas::query()->create([
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => 'Kegiatan dengan Roster',
            'waktu_kegiatan' => Carbon::parse('2026-03-15 10:00:00', 'Asia/Jakarta')->utc(),
        ]);
        $kegiatan->personelLinmas()->attach($personel->id);

        $this->actingAs($admin)
            ->from(route('admin.personel-linmas.index'))
            ->delete(route('admin.personel-linmas.destroy', $personel))
            ->assertRedirect(route('admin.personel-linmas.index'))
            ->assertSessionHasErrors('personel');

        $this->assertModelExists($personel);
    }

    private function createWilayah(string $kode, ?Kecamatan $kecamatan = null): WilayahLinmas
    {
        $kecamatan ??= Kecamatan::query()->create(['nama' => 'Kecamatan '.$kode]);

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => $kode,
            'nama' => 'Desa '.$kode,
            'jenis' => 'desa',
        ]);
    }

    private function createPersonel(WilayahLinmas $wilayah, string $nama): PersonelLinmas
    {
        return $wilayah->personelLinmas()->create([
            'nama' => $nama,
            'jabatan_peran' => 'Anggota',
            'status' => 'aktif',
        ]);
    }
}
