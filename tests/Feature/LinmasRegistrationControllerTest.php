<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LinmasRegistrationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_link_shows_registration_form_with_a_locked_wilayah(): void
    {
        [$wilayah, $token] = $this->createWilayahWithToken();

        $this->get(route('public.linmas-registration.create', ['token' => $token]))
            ->assertOk()
            ->assertSee('Pendaftaran Personel Linmas')
            ->assertSee('Desa Pendaftaran, Kecamatan Kecamatan Pendaftaran')
            ->assertDontSee('name="wilayah_linmas_id"', false)
            ->assertDontSee('name="kecamatan_id"', false)
            ->assertDontSee('name="password"', false)
            ->assertSee('name="tanggal_lahir"', false)
            ->assertSee('name="sehat_jasmani"', false)
            ->assertSee('name="siap_bertugas"', false)
            ->assertSee('Usia minimal 18 tahun')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_invalid_or_rotated_registration_link_cannot_be_used(): void
    {
        [, $token] = $this->createWilayahWithToken();
        $invalidToken = Str::random(64);

        $this->get(route('public.linmas-registration.create', ['token' => $invalidToken]))
            ->assertNotFound();

        $this->post(route('public.linmas-registration.store', ['token' => $invalidToken]), [
            'nama' => 'Pendaftar Tidak Valid',
            'jabatan_peran' => 'Anggota Linmas',
        ])->assertNotFound();

        $this->assertDatabaseCount('personel_linmas', 0);
    }

    public function test_registration_creates_a_personel_awaiting_verification_in_the_token_wilayah(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
        [$wilayah, $token] = $this->createWilayahWithToken();
        $wilayahLain = $this->createWilayah('Wilayah Lain', 'PENDAFTARAN-02');
        $formToken = $this->get(route('public.linmas-registration.create', ['token' => $token]))
            ->viewData('formToken');

        $response = $this->post(route('public.linmas-registration.store', ['token' => $token]), [
            'form_token' => $formToken,
            'nama' => 'Asep Pendaftar',
            'jabatan_peran' => 'Anggota Linmas',
            'no_hp_posko' => '081234567890',
            'tanggal_lahir' => '2008-11-30',
            'sehat_jasmani' => '1',
            'siap_bertugas' => '1',
            'wilayah_linmas_id' => $wilayahLain->id,
            'kecamatan_id' => $wilayahLain->kecamatan_id,
            'status' => 'aktif',
        ]);

        $response->assertRedirect(route('public.linmas-registration.success'));
        $personel = PersonelLinmas::query()->where('nama', 'Asep Pendaftar')->firstOrFail();
        $this->assertDatabaseHas('personel_linmas', [
            'id' => $personel->id,
            'wilayah_linmas_id' => $wilayah->id,
            'jabatan_peran' => 'Anggota Linmas',
            'no_hp_posko' => '081234567890',
            'sehat_jasmani' => true,
            'siap_bertugas' => true,
            'status' => 'menunggu_verifikasi',
        ]);
        $this->assertSame('2008-11-30', $personel->fresh()->tanggal_lahir->toDateString());
        $this->assertDatabaseCount('users', 0);

        $this->get(route('public.linmas-registration.success'))
            ->assertOk()
            ->assertSee('Pendaftaran diterima')
            ->assertSee('Desa Pendaftaran — Kecamatan Pendaftaran');

        $this->get(route('public.linmas-registration.success'))
            ->assertRedirect(route('public.home'));
    }

    public function test_registration_link_is_reusable_until_rotated(): void
    {
        [, $token] = $this->createWilayahWithToken();

        $formToken = $this->get(route('public.linmas-registration.create', ['token' => $token]))
            ->viewData('formToken');
        $this->post(route('public.linmas-registration.store', ['token' => $token]), [
            'form_token' => $formToken,
            'nama' => 'Pendaftar Pertama',
            'jabatan_peran' => 'Anggota Linmas',
            'tanggal_lahir' => '1940-01-01',
            'sehat_jasmani' => '1',
            'siap_bertugas' => '1',
        ])->assertRedirect(route('public.linmas-registration.success'));

        $formToken = $this->get(route('public.linmas-registration.create', ['token' => $token]))
            ->viewData('formToken');
        $this->post(route('public.linmas-registration.store', ['token' => $token]), [
            'form_token' => $formToken,
            'nama' => 'Pendaftar Kedua',
            'jabatan_peran' => 'Anggota Linmas',
            'tanggal_lahir' => '1940-01-01',
            'sehat_jasmani' => '1',
            'siap_bertugas' => '1',
        ])->assertRedirect(route('public.linmas-registration.success'));

        $this->assertDatabaseCount('personel_linmas', 2);
    }

    public function test_registration_rejects_underage_applicants_and_missing_required_declarations(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
        [, $token] = $this->createWilayahWithToken();

        $this->from(route('public.linmas-registration.create', ['token' => $token]))
            ->post(route('public.linmas-registration.store', ['token' => $token]), [
                'nama' => 'Pendaftar Belum Cukup Umur',
                'jabatan_peran' => 'Anggota Linmas',
                'tanggal_lahir' => '2008-12-01',
            ])
            ->assertInvalid([
                'tanggal_lahir' => 'Usia pendaftar minimal 18 tahun.',
                'sehat_jasmani' => 'Pernyataan sehat jasmani wajib disetujui.',
                'siap_bertugas' => 'Pernyataan kesiapan bertugas wajib disetujui.',
            ]);

        $this->assertDatabaseCount('personel_linmas', 0);
    }

    public function test_registration_requires_name_and_role_and_does_not_create_personel_on_failure(): void
    {
        [, $token] = $this->createWilayahWithToken();

        $this->from(route('public.linmas-registration.create', ['token' => $token]))
            ->post(route('public.linmas-registration.store', ['token' => $token]), [
                'nama' => '',
                'jabatan_peran' => '',
            ])
            ->assertInvalid([
                'nama',
                'jabatan_peran',
                'tanggal_lahir',
                'sehat_jasmani',
                'siap_bertugas',
            ]);

        $this->assertDatabaseCount('personel_linmas', 0);
    }

    public function test_registration_link_is_not_shown_in_public_navigation(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertDontSee('daftar-linmas');
    }

    /**
     * @return array{WilayahLinmas, string}
     */
    private function createWilayahWithToken(): array
    {
        $wilayah = $this->createWilayah();
        $token = Str::random(64);
        $wilayah->registration_token_hash = hash('sha256', $token);
        $wilayah->save();

        return [$wilayah, $token];
    }

    private function createWilayah(string $nama = 'Pendaftaran', string $kode = 'PENDAFTARAN-01'): WilayahLinmas
    {
        $kecamatan = Kecamatan::query()->create([
            'nama' => $kode === 'PENDAFTARAN-01' ? 'Kecamatan Pendaftaran' : 'Kecamatan Lain',
        ]);

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => $kode,
            'nama' => $nama,
            'jenis' => 'desa',
        ]);
    }
}
