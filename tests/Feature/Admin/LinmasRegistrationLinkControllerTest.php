<?php

namespace Tests\Feature\Admin;

use App\Models\Kecamatan;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Tests\TestCase;

class LinmasRegistrationLinkControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_link_once_while_the_wilayah_table_hides_per_area_links(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Desa Buat Link', 'LINK-01');

        $this->actingAs($admin)
            ->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee('QR Code Pendaftaran Terpadu')
            ->assertDontSee('Buat link');

        $this->post(route('admin.wilayah-linmas.registration-link.store', $wilayah))
            ->assertRedirect()
            ->assertSessionHas('success');

        $wilayah->refresh();
        $token = $wilayah->registration_token_encrypted;
        $url = route('public.linmas-registration.create', ['token' => $token]);

        $this->assertIsString($token);
        $this->assertSame(64, strlen($token));
        $this->assertSame(hash('sha256', $token), $wilayah->registration_token_hash);
        $this->assertNotSame($token, $wilayah->getRawOriginal('registration_token_encrypted'));
        $this->assertArrayNotHasKey('registration_token_encrypted', $wilayah->toArray());

        $this->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee('QR Code Pendaftaran Terpadu')
            ->assertDontSee('Link aktif')
            ->assertDontSee($url)
            ->assertDontSee('Salin')
            ->assertDontSee('Ganti link')
            ->assertDontSee($wilayah->registration_token_hash);
        $this->get(route('public.linmas-registration.create', ['token' => $token]))
            ->assertOk();

        $this->post(route('admin.wilayah-linmas.registration-link.store', $wilayah))
            ->assertSessionHasErrors('registration_link');

        $this->assertSame($token, $wilayah->fresh()->registration_token_encrypted);
    }

    public function test_admin_can_replace_a_link_and_the_old_token_becomes_invalid(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Desa Rotasi', 'LINK-02');
        $oldToken = Str::random(64);
        $this->storeToken($wilayah, $oldToken);

        $this->actingAs($admin)
            ->post(route('admin.wilayah-linmas.registration-link.replace', $wilayah))
            ->assertRedirect()
            ->assertSessionHas('success');

        $newToken = $wilayah->fresh()->registration_token_encrypted;
        $this->assertNotSame($oldToken, $newToken);
        $this->assertSame(hash('sha256', $newToken), $wilayah->fresh()->registration_token_hash);

        $this->get(route('public.linmas-registration.create', ['token' => $oldToken]))
            ->assertNotFound();
        $this->get(route('public.linmas-registration.create', ['token' => $newToken]))
            ->assertOk();
    }

    public function test_legacy_hash_only_link_stays_active_until_an_admin_replaces_it(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Desa Link Lama', 'LINK-03');
        $oldToken = Str::random(64);
        $wilayah->registration_token_hash = hash('sha256', $oldToken);
        $wilayah->save();

        $this->actingAs($admin)
            ->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee('QR Code Pendaftaran Terpadu')
            ->assertDontSee('Link lama masih aktif')
            ->assertDontSee('daftar-linmas/'.$oldToken);

        $this->get(route('public.linmas-registration.create', ['token' => $oldToken]))
            ->assertOk();

        $this->post(route('admin.wilayah-linmas.registration-link.replace', $wilayah))
            ->assertRedirect();

        $this->get(route('public.linmas-registration.create', ['token' => $oldToken]))
            ->assertNotFound();
        $this->assertIsString($wilayah->fresh()->registration_token_encrypted);
    }

    public function test_bulk_creation_only_creates_missing_links_in_the_explicit_kecamatan_scope(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = $this->createKecamatan('Kecamatan Bulk A');
        $kecamatanLain = $this->createKecamatan('Kecamatan Bulk B');
        $wilayahAktif = $this->createWilayah('Desa Sudah Ada', 'BULK-01', $kecamatan->id);
        $wilayahKosong = $this->createWilayah('Desa Belum Ada', 'BULK-02', $kecamatan->id);
        $wilayahDiLuarCakupan = $this->createWilayah('Desa Di Luar', 'BULK-03', $kecamatanLain->id);
        $tokenLama = str_repeat('a', 64);
        $this->storeToken($wilayahAktif, $tokenLama);

        $response = $this->actingAs($admin)
            ->post(route('admin.wilayah-linmas.registration-links.bulk'), [
                'action' => 'create_missing',
                'scope' => 'kecamatan',
                'kecamatan_id' => $kecamatan->id,
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $tokenBaru = $wilayahKosong->fresh()->registration_token_encrypted;
        $this->assertIsString($tokenBaru);
        $this->assertSame(hash('sha256', $tokenBaru), $wilayahKosong->fresh()->registration_token_hash);
        $this->assertSame($tokenLama, $wilayahAktif->fresh()->registration_token_encrypted);
        $this->assertNull($wilayahDiLuarCakupan->fresh()->registration_token_hash);

        $encryptedResults = $response->getSession()->get('registration_link_results');
        $this->assertIsString($encryptedResults);
        $this->assertStringNotContainsString($tokenBaru, $encryptedResults);
        $registrationLinks = json_decode(Crypt::decryptString($encryptedResults), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $registrationLinks);
        $this->assertStringContainsString($tokenBaru, $registrationLinks[0]['url']);

        $this->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee('QR Code Pendaftaran Terpadu')
            ->assertDontSee('Link hasil aksi massal')
            ->assertDontSee($registrationLinks[0]['url'])
            ->assertDontSee('Salin semua link');

        $exportResponse = $this->get(route('admin.wilayah-linmas.registration-links.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($tokenBaru, $exportResponse->streamedContent());
    }

    public function test_bulk_creation_can_cover_all_regions_without_a_kecamatan_filter(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayahPertama = $this->createWilayah('Desa Semua A', 'ALL-01');
        $wilayahKedua = $this->createWilayah('Desa Semua B', 'ALL-02');

        $response = $this->actingAs($admin)
            ->post(route('admin.wilayah-linmas.registration-links.bulk'), [
                'action' => 'create_missing',
                'scope' => 'all',
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertIsString($wilayahPertama->fresh()->registration_token_encrypted);
        $this->assertIsString($wilayahKedua->fresh()->registration_token_encrypted);
        $registrationLinks = json_decode(
            Crypt::decryptString($response->getSession()->get('registration_link_results')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $this->assertCount(2, $registrationLinks);
    }

    public function test_bulk_csv_export_escapes_spreadsheet_formulas_in_kecamatan_names(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = $this->createKecamatan('=HYPERLINK("https://example.test")');
        $this->createWilayah('Desa CSV', 'CSV-01', $kecamatan->id);

        $this->actingAs($admin)
            ->post(route('admin.wilayah-linmas.registration-links.bulk'), [
                'action' => 'create_missing',
                'scope' => 'all',
            ])
            ->assertRedirect();

        $exportResponse = $this->get(route('admin.wilayah-linmas.registration-links.export'))
            ->assertOk();

        $this->assertStringContainsString("'=HYPERLINK", $exportResponse->streamedContent());
    }

    public function test_bulk_replacement_rotates_all_links_only_within_the_selected_scope(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $kecamatan = $this->createKecamatan('Kecamatan Ganti A');
        $kecamatanLain = $this->createKecamatan('Kecamatan Ganti B');
        $wilayahAktif = $this->createWilayah('Desa Aktif A', 'ROTATE-01', $kecamatan->id);
        $wilayahKosong = $this->createWilayah('Desa Kosong A', 'ROTATE-02', $kecamatan->id);
        $wilayahDiLuarCakupan = $this->createWilayah('Desa Aktif B', 'ROTATE-03', $kecamatanLain->id);
        $tokenLamaAktif = str_repeat('b', 64);
        $tokenLamaDiLuar = str_repeat('c', 64);
        $this->storeToken($wilayahAktif, $tokenLamaAktif);
        $this->storeToken($wilayahDiLuarCakupan, $tokenLamaDiLuar);

        $this->actingAs($admin)
            ->post(route('admin.wilayah-linmas.registration-links.bulk'), [
                'action' => 'replace_all',
                'scope' => 'kecamatan',
                'kecamatan_id' => $kecamatan->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tokenBaruAktif = $wilayahAktif->fresh()->registration_token_encrypted;
        $tokenBaruKosong = $wilayahKosong->fresh()->registration_token_encrypted;
        $this->assertNotSame($tokenLamaAktif, $tokenBaruAktif);
        $this->assertIsString($tokenBaruKosong);
        $this->assertSame($tokenLamaDiLuar, $wilayahDiLuarCakupan->fresh()->registration_token_encrypted);

        $this->get(route('public.linmas-registration.create', ['token' => $tokenLamaAktif]))
            ->assertNotFound();
        $this->get(route('public.linmas-registration.create', ['token' => $tokenLamaDiLuar]))
            ->assertOk();

        $registrationLinks = json_decode(
            Crypt::decryptString(session('registration_link_results')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $this->assertCount(2, $registrationLinks);
    }

    public function test_only_admin_can_create_or_bulk_manage_registration_links(): void
    {
        $wilayah = $this->createWilayah('Desa Otorisasi', 'AUTH-01');
        $token = str_repeat('d', 64);
        $this->storeToken($wilayah, $token);
        $linkUrl = route('admin.wilayah-linmas.registration-link.store', $wilayah);
        $bulkUrl = route('admin.wilayah-linmas.registration-links.bulk');

        $this->post($linkUrl)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => User::ROLE_PETUGAS]))
            ->post($linkUrl)
            ->assertForbidden();
        $this->post($bulkUrl, [
            'action' => 'create_missing',
            'scope' => 'all',
        ])->assertForbidden();
        $this->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertDontSee('QR Code Pendaftaran Terpadu')
            ->assertDontSee(route('public.linmas-registration.create', ['token' => $token]))
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame(hash('sha256', $token), $wilayah->fresh()->registration_token_hash);
        $this->assertSame($token, $wilayah->fresh()->registration_token_encrypted);
    }

    public function test_bulk_kecamatan_scope_requires_an_existing_kecamatan(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $wilayah = $this->createWilayah('Desa Validasi', 'VALID-01');

        $this->actingAs($admin)
            ->post(route('admin.wilayah-linmas.registration-links.bulk'), [
                'action' => 'create_missing',
                'scope' => 'kecamatan',
            ])
            ->assertSessionHasErrors('kecamatan_id');

        $this->assertNull($wilayah->fresh()->registration_token_hash);
    }

    public function test_wilayah_table_displays_coordinate_readiness_and_only_the_unified_registration_card(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $readyWilayah = $this->createWilayah('Desa Siap Peta', 'MAP-01');
        $readyWilayah->update(['latitude' => -6.8542, 'longitude' => 107.9410]);
        $unsetWilayah = $this->createWilayah('Desa Belum Peta', 'MAP-02');
        $legacyToken = Str::random(64);
        $this->storeToken($readyWilayah, $legacyToken);
        $legacyUrl = route('public.linmas-registration.create', ['token' => $legacyToken]);

        $this->actingAs($admin)
            ->get(route('admin.wilayah-linmas.index'))
            ->assertOk()
            ->assertSee('Koordinat peta')
            ->assertSee('Siap di Peta')
            ->assertSee('-6.8542, 107.9410')
            ->assertSee('Belum Diatur')
            ->assertSee('QR Code Pendaftaran Terpadu')
            ->assertSee('Ubah')
            ->assertSee('sticky right-0', false)
            ->assertSee('min-w-[760px]', false)
            ->assertDontSee('Pembuatan link massal')
            ->assertDontSee('Link hasil aksi massal')
            ->assertDontSee('Link aktif')
            ->assertDontSee('Ganti link')
            ->assertDontSee('Salin')
            ->assertDontSee($legacyUrl);

        $this->get(route('public.linmas-registration.create', ['token' => $legacyToken]))
            ->assertOk();
    }

    private function createKecamatan(string $nama): Kecamatan
    {
        return Kecamatan::query()->create(['nama' => $nama]);
    }

    private function createWilayah(string $nama, string $kode, ?int $kecamatanId = null): WilayahLinmas
    {
        $kecamatanId ??= $this->createKecamatan('Kecamatan '.$kode)->id;

        return WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatanId,
            'kode' => $kode,
            'nama' => $nama,
            'jenis' => 'desa',
        ]);
    }

    private function storeToken(WilayahLinmas $wilayah, string $token): void
    {
        $wilayah->registration_token_hash = hash('sha256', $token);
        $wilayah->registration_token_encrypted = $token;
        $wilayah->save();
    }
}
