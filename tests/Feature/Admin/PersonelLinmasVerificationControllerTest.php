<?php

namespace Tests\Feature\Admin;

use App\Models\Kecamatan;
use App\Models\PersonelLinmas;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonelLinmasVerificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_a_pending_registration(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $personel = $this->createPersonel();

        $response = $this->actingAs($admin)
            ->post(route('admin.personel-linmas.approve', $personel));

        $response->assertRedirect();
        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'status' => 'aktif',
            'catatan_penolakan' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.personel-linmas.reject', $personel))
            ->assertSessionHasErrors('personel');

        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'status' => 'aktif',
        ]);
    }

    public function test_admin_can_reject_a_pending_registration_with_an_optional_note(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $personel = $this->createPersonel();

        $response = $this->actingAs($admin)
            ->post(route('admin.personel-linmas.reject', $personel), [
                'catatan_penolakan' => 'Data wilayah belum dapat diverifikasi.',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'status' => 'ditolak',
            'catatan_penolakan' => 'Data wilayah belum dapat diverifikasi.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.personel-linmas.index', ['status' => 'ditolak']))
            ->assertOk()
            ->assertSee('Data wilayah belum dapat diverifikasi.');
    }

    public function test_admin_can_reject_a_pending_registration_without_a_note(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $personel = $this->createPersonel();

        $this->actingAs($admin)
            ->post(route('admin.personel-linmas.reject', $personel))
            ->assertRedirect();

        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'status' => 'ditolak',
            'catatan_penolakan' => null,
        ]);
    }

    public function test_petugas_cannot_review_a_registration(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);
        $personel = $this->createPersonel();

        $this->actingAs($petugas)
            ->post(route('admin.personel-linmas.approve', $personel))
            ->assertForbidden();

        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'status' => 'menunggu_verifikasi',
        ]);
    }

    public function test_registration_queue_filters_pending_people_and_prevents_manual_activation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $pending = $this->createPersonel('Pendaftar Menunggu');
        $active = $this->createPersonel('Personel Aktif', 'aktif');

        $this->actingAs($admin)
            ->get(route('admin.personel-linmas.index', ['status' => 'menunggu_verifikasi']))
            ->assertOk()
            ->assertSee('Pendaftar Menunggu')
            ->assertDontSee('Personel Aktif</p>', false)
            ->assertSee('Terima')
            ->assertSee('Tolak');

        $this->actingAs($admin)
            ->put(route('admin.personel-linmas.update', $pending), [
                'kecamatan_id' => $pending->wilayahLinmas->kecamatan_id,
                'wilayah_linmas_id' => $pending->wilayah_linmas_id,
                'nama' => $pending->nama,
                'jabatan_peran' => $pending->jabatan_peran,
                'no_hp_posko' => $pending->no_hp_posko,
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('personel_linmas', [
            'id' => $pending->id,
            'status' => 'menunggu_verifikasi',
        ]);
        $this->assertDatabaseHas('personel_linmas', [
            'id' => $active->id,
            'status' => 'aktif',
        ]);
    }

    public function test_admin_registration_queue_displays_age_and_required_declarations(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $personel = $this->createPersonel();
        $personel->update([
            'tanggal_lahir' => '1940-01-01',
            'sehat_jasmani' => true,
            'siap_bertugas' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.personel-linmas.index', ['status' => 'menunggu_verifikasi']))
            ->assertOk()
            ->assertSee('Usia: 86 tahun')
            ->assertSee('Sehat jasmani: Ya')
            ->assertSee('Siap bertugas: Ya');
    }

    private function createPersonel(string $nama = 'Pendaftar Baru', string $status = 'menunggu_verifikasi'): PersonelLinmas
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan '.$nama]);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'LINMAS-'.str_replace(' ', '-', strtoupper($nama)),
            'nama' => 'Desa '.$nama,
            'jenis' => 'desa',
        ]);

        return PersonelLinmas::query()->create([
            'wilayah_linmas_id' => $wilayah->id,
            'nama' => $nama,
            'jabatan_peran' => 'Anggota Linmas',
            'no_hp_posko' => null,
            'status' => $status,
        ]);
    }
}
