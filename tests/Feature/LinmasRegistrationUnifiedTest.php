<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\LinmasRegistrationToken;
use App\Models\PersonelLinmas;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LinmasRegistrationUnifiedTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_replace_a_separate_unified_registration_token(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Desa Pendaftaran Lama');
        $villageToken = Str::random(64);
        $wilayah->registration_token_hash = hash('sha256', $villageToken);
        $wilayah->registration_token_encrypted = $villageToken;
        $wilayah->save();

        $this->actingAs($admin)
            ->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee('QR Code Pendaftaran Terpadu')
            ->assertSee('Buat Token Terpadu');

        $this->post(route('admin.linmas-registration-token.store'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $tokenRecord = LinmasRegistrationToken::query()->findOrFail(1);
        $oldToken = $tokenRecord->token_encrypted;
        $this->assertIsString($oldToken);
        $this->assertSame(hash('sha256', $oldToken), $tokenRecord->token_hash);
        $this->assertNotSame($oldToken, $tokenRecord->getRawOriginal('token_encrypted'));
        $this->assertSame(hash('sha256', $villageToken), $wilayah->fresh()->registration_token_hash);
        $this->post(route('admin.linmas-registration-token.store'))
            ->assertSessionHasErrors('unified_registration_token');

        $oldUrl = route('public.linmas-registration-unified.create', ['token' => $oldToken]);
        $this->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee($oldUrl)
            ->assertSee('Salin Link')
            ->assertSee('Unduh QR')
            ->assertSee('Cetak QR')
            ->assertDontSee($tokenRecord->token_hash);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_PETUGAS]))
            ->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertDontSee($oldUrl)
            ->assertDontSee('QR Code Pendaftaran Terpadu');

        $this->actingAs($admin);
        $this->get($oldUrl)->assertOk();

        $this->post(route('admin.linmas-registration-token.replace'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $newToken = LinmasRegistrationToken::query()->findOrFail(1)->token_encrypted;
        $this->assertNotSame($oldToken, $newToken);
        $newUrl = route('public.linmas-registration-unified.create', ['token' => $newToken]);
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee($newUrl)
            ->assertDontSee($oldUrl);
        $this->get(route('public.linmas-registration-unified.create', ['token' => $oldToken]))
            ->assertNotFound();
        $this->get($newUrl)
            ->assertOk();
        $this->get(route('public.linmas-registration.create', ['token' => $villageToken]))
            ->assertOk();
    }

    public function test_only_users_with_manage_users_permission_can_manage_the_unified_token(): void
    {
        $storeUrl = route('admin.linmas-registration-token.store');

        $this->post($storeUrl)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => User::ROLE_PETUGAS]))
            ->post($storeUrl)
            ->assertForbidden();

        $this->assertDatabaseHas('linmas_registration_tokens', [
            'id' => 1,
            'token_hash' => null,
        ]);
    }

    public function test_valid_unified_link_shows_form_and_saves_pending_personnel_in_selected_area(): void
    {
        [$token, $kecamatan, $wilayah] = $this->createUnifiedLinkWithArea();

        $formResponse = $this->get(route('public.linmas-registration-unified.create', ['token' => $token]));
        $formResponse->assertOk()
            ->assertSee('Pendaftaran Personel Linmas')
            ->assertSee('Kecamatan')
            ->assertSee('Desa/Kelurahan')
            ->assertSee('name="tanggal_lahir"', false)
            ->assertSee('name="sehat_jasmani"', false)
            ->assertSee('name="siap_bertugas"', false)
            ->assertSee('Usia minimal 18 tahun')
            ->assertSee(route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']))
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->get(route('public.keamanan.areas', $kecamatan))
            ->assertOk()
            ->assertJsonFragment(['id' => $wilayah->id, 'nama' => $wilayah->nama, 'jenis' => 'desa']);

        $this->post(route('public.linmas-registration-unified.store', ['token' => $token]), [
            'form_token' => $formResponse->viewData('formToken'),
            'nama' => 'Pendaftar QR Terpadu',
            'jabatan_peran' => 'Anggota Linmas',
            'no_hp_posko' => '081234567890',
            'tanggal_lahir' => '1940-01-01',
            'sehat_jasmani' => '1',
            'siap_bertugas' => '1',
            'kecamatan_id' => $kecamatan->id,
            'wilayah_linmas_id' => $wilayah->id,
            'status' => 'aktif',
        ])->assertRedirect(route('public.linmas-registration.success'));

        $this->assertDatabaseHas('personel_linmas', [
            'nama' => 'Pendaftar QR Terpadu',
            'wilayah_linmas_id' => $wilayah->id,
            'jabatan_peran' => 'Anggota Linmas',
            'no_hp_posko' => '081234567890',
            'sehat_jasmani' => true,
            'siap_bertugas' => true,
            'status' => 'menunggu_verifikasi',
        ]);
        $personel = PersonelLinmas::query()->where('nama', 'Pendaftar QR Terpadu')->firstOrFail();
        $this->assertSame('1940-01-01', $personel->tanggal_lahir->toDateString());

        $this->get(route('public.linmas-registration.success'))
            ->assertOk()
            ->assertSee('Pendaftaran diterima')
            ->assertSee($wilayah->nama);
    }

    public function test_unified_registration_rejects_a_village_from_another_kecamatan(): void
    {
        [$token, $kecamatan] = $this->createUnifiedLinkWithArea();
        $wilayahLain = $this->createWilayah('Desa Kecamatan Lain');

        $this->from(route('public.linmas-registration-unified.create', ['token' => $token]))
            ->post(route('public.linmas-registration-unified.store', ['token' => $token]), [
                'nama' => 'Pendaftar Tidak Sesuai',
                'jabatan_peran' => 'Anggota Linmas',
                'tanggal_lahir' => '1940-01-01',
                'sehat_jasmani' => '1',
                'siap_bertugas' => '1',
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayahLain->id,
            ])
            ->assertSessionHasErrors('wilayah_linmas_id');

        $this->assertDatabaseMissing('personel_linmas', [
            'nama' => 'Pendaftar Tidak Sesuai',
        ]);
    }

    public function test_unified_registration_rejects_underage_applicants_and_missing_required_declarations(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30)->setTime(12, 0));
        [$token, $kecamatan, $wilayah] = $this->createUnifiedLinkWithArea();

        $this->from(route('public.linmas-registration-unified.create', ['token' => $token]))
            ->post(route('public.linmas-registration-unified.store', ['token' => $token]), [
                'nama' => 'Pendaftar Belum Cukup Umur',
                'jabatan_peran' => 'Anggota Linmas',
                'tanggal_lahir' => '2008-12-01',
                'kecamatan_id' => $kecamatan->id,
                'wilayah_linmas_id' => $wilayah->id,
            ])
            ->assertInvalid([
                'tanggal_lahir' => 'Usia pendaftar minimal 18 tahun.',
                'sehat_jasmani' => 'Pernyataan sehat jasmani wajib disetujui.',
                'siap_bertugas' => 'Pernyataan kesiapan bertugas wajib disetujui.',
            ]);

        $this->assertDatabaseCount('personel_linmas', 0);
    }

    public function test_invalid_or_rotated_unified_token_cannot_open_registration_form(): void
    {
        [$token] = $this->createUnifiedLinkWithArea();
        $invalidToken = Str::random(64);

        $this->get(route('public.linmas-registration-unified.create', ['token' => $invalidToken]))
            ->assertNotFound();

        $this->post(route('admin.linmas-registration-token.replace'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->post(route('admin.linmas-registration-token.replace'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->get(route('public.linmas-registration-unified.create', ['token' => $token]))
            ->assertNotFound();
        $this->assertDatabaseCount('personel_linmas', 0);
    }

    public function test_public_home_shows_registration_notice_when_no_unified_token_is_active(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Pendaftaran Anggota Linmas')
            ->assertSee('Admin perlu membuat Token Terpadu di Panel Admin terlebih dahulu.')
            ->assertSee(route('public.reports.create'))
            ->assertSee(route('public.tracking'))
            ->assertSee(route('public.keamanan.index'))
            ->assertDontSee('id="unified-registration-qr-public"', false)
            ->assertDontSee('/daftar-linmas-terpadu/');
    }

    public function test_public_home_renders_the_active_registration_qr_and_phone_form_link(): void
    {
        [$token] = $this->createUnifiedLinkWithArea();
        $registrationUrl = route('public.linmas-registration-unified.create', ['token' => $token]);
        $tokenHash = hash('sha256', $token);
        $response = $this->get(route('public.home'))->assertOk();

        $this->assertSame($registrationUrl, $response->viewData('unifiedRegistrationUrl'));
        $response
            ->assertSee('Pendaftaran Anggota Linmas')
            ->assertSee('id="unified-registration-qr-public"', false)
            ->assertSee('data-qr-url="'.$registrationUrl.'"', false)
            ->assertSee('Buka Formulir Pendaftaran')
            ->assertSee($registrationUrl)
            ->assertSee('qrcode.min.js')
            ->assertSee('Generator QR tidak dapat dimuat', false)
            ->assertDontSee($tokenHash);

        $this->get($registrationUrl)
            ->assertOk()
            ->assertSee('Desa/Kelurahan');
    }

    /**
     * @return array{string, Kecamatan, WilayahLinmas}
     */
    private function createUnifiedLinkWithArea(): array
    {
        $token = Str::random(64);
        $tokenRecord = LinmasRegistrationToken::query()->findOrFail(1);
        $tokenRecord->token_hash = hash('sha256', $token);
        $tokenRecord->token_encrypted = $token;
        $tokenRecord->save();

        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Terpadu']);
        $wilayah = $this->createWilayah('Desa Terpadu', $kecamatan);

        return [$token, $kecamatan, $wilayah];
    }

    private function createWilayah(string $nama, ?Kecamatan $kecamatan = null): WilayahLinmas
    {
        $kecamatan ??= Kecamatan::query()->create(['nama' => 'Kecamatan '.$nama]);

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => Str::upper(Str::random(10)),
            'nama' => $nama,
            'jenis' => 'desa',
        ]);
    }
}
