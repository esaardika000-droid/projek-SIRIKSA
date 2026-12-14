<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\PetugasActivationCode;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PetugasActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_issue_and_review_encrypted_activation_codes_for_a_profile(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $petugas = $this->createPetugasProfile('ID-TEST-1001');

        $this->actingAs($admin)
            ->post(route('admin.petugas-activation-codes.store'), [
                'petugas_satpol_pp_id' => $petugas->id,
                'expires_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.petugas-activation-codes.index'));

        $activationCode = PetugasActivationCode::query()->firstOrFail();
        $storedCiphertext = DB::table('petugas_activation_codes')
            ->where('id', $activationCode->id)
            ->value('code_encrypted');

        $this->assertNotSame($activationCode->code_encrypted, $storedCiphertext);
        $this->assertSame(40, strlen($activationCode->code_encrypted));
        $this->assertSame($petugas->id, $activationCode->petugas_satpol_pp_id);

        $this->get(route('admin.petugas-activation-codes.index'))
            ->assertOk()
            ->assertSee($activationCode->code_encrypted)
            ->assertSee('Petugas ID-TEST-1001');
    }

    public function test_admin_can_issue_a_code_without_a_preset_petugas_profile(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.petugas-activation-codes.store'), [
                'petugas_satpol_pp_id' => '',
                'expires_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.petugas-activation-codes.index'));

        $activationCode = PetugasActivationCode::query()->firstOrFail();
        $this->assertNull($activationCode->petugas_satpol_pp_id);

        $this->get(route('admin.petugas-activation-codes.index'))
            ->assertOk()
            ->assertSee('Profil dicocokkan saat aktivasi')
            ->assertSee($activationCode->code_encrypted);
    }

    public function test_non_admin_cannot_issue_or_view_activation_codes(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('admin.petugas-activation-codes.index'))
            ->assertForbidden();

        $this->post(route('admin.petugas-activation-codes.store'), [
            'expires_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
        ])->assertForbidden();

        $this->assertDatabaseCount('petugas_activation_codes', 0);
    }

    public function test_guest_can_open_activation_form_without_changing_existing_registration_routes(): void
    {
        $this->get(route('petugas.activation.create'))
            ->assertOk()
            ->assertSee('Aktivasi Akun Petugas')
            ->assertSee('NIP/NRP atau nomor identitas internal')
            ->assertSee(route('petugas.activation.store'));

        $this->get(route('public.register'))->assertOk();
        $this->get(route('public.login'))->assertOk();
    }

    public function test_valid_code_creates_and_links_petugas_account_then_logs_in(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-2001');
        $activationCode = $this->createActivationCode('SIRIKSA-VALID-CODE-2001', $petugas);

        $this->post(route('petugas.activation.store'), $this->activationPayload(
            'SIRIKSA-VALID-CODE-2001',
            'ID-TEST-2001',
        ))
            ->assertRedirect(route('petugas.tugas.index'))
            ->assertSessionHas('success');

        $user = User::query()->where('email', 'petugas.aktivasi@example.test')->firstOrFail();

        $this->assertSame(User::ROLE_PETUGAS, $user->role);
        $this->assertSame($petugas->nama, $user->name);
        $this->assertTrue(Hash::check('kata-sandi-kuat', $user->password));
        $this->assertSame($user->id, $petugas->fresh()->user_id);
        $this->assertNotNull($activationCode->fresh()->used_at);
        $this->assertFalse($activationCode->fresh()->is_active);
        $this->assertAuthenticatedAs($user);

        $this->get(route('petugas.tugas.index'))->assertOk();
    }

    public function test_activation_rejects_nonaktif_profiles_without_consuming_the_code(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-2002', 'nonaktif');
        $activationCode = $this->createActivationCode('SIRIKSA-INACTIVE-PROFILE-2002', $petugas);

        $this->from(route('petugas.activation.create'))
            ->post(route('petugas.activation.store'), $this->activationPayload(
                'SIRIKSA-INACTIVE-PROFILE-2002',
                'ID-TEST-2002',
            ))
            ->assertRedirect(route('petugas.activation.create'))
            ->assertSessionHasErrors([
                'nip_nrp' => 'Profil petugas tidak aktif dan tidak dapat diaktivasi.',
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertNull($petugas->fresh()->user_id);
        $this->assertNull($activationCode->fresh()->used_at);
        $this->assertTrue($activationCode->fresh()->is_active);
        $this->assertGuest();
    }

    public function test_valid_code_links_an_existing_unlinked_petugas_account_with_its_current_password(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-2501');
        $user = User::factory()->create([
            'email' => 'akun.petugas.lama@example.test',
            'password' => 'kata-sandi-lama',
            'role' => User::ROLE_PETUGAS,
        ]);
        $this->createActivationCode('SIRIKSA-LINK-ACCOUNT-2501', $petugas);

        $this->post(route('petugas.activation.store'), $this->activationPayload(
            'SIRIKSA-LINK-ACCOUNT-2501',
            'ID-TEST-2501',
            'akun.petugas.lama@example.test',
            'kata-sandi-lama',
        ))->assertRedirect(route('petugas.tugas.index'));

        $this->assertSame($user->id, $petugas->fresh()->user_id);
        $this->assertDatabaseCount('users', 1);
        $this->assertAuthenticatedAs($user);
    }

    public function test_unbound_code_matches_an_unlinked_profile_using_its_nip_nrp(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-2551');
        $this->createActivationCode('SIRIKSA-UNBOUND-CODE-2551');

        $this->post(route('petugas.activation.store'), $this->activationPayload(
            'SIRIKSA-UNBOUND-CODE-2551',
            'ID-TEST-2551',
        ))->assertRedirect(route('petugas.tugas.index'));

        $this->assertSame(
            'petugas.aktivasi@example.test',
            $petugas->fresh()->user()->value('email'),
        );
    }

    public function test_existing_petugas_account_requires_its_password_before_linking(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-2552');
        $user = User::factory()->create([
            'email' => 'petugas.lama@example.test',
            'password' => 'password-yang-benar',
            'role' => User::ROLE_PETUGAS,
        ]);
        $activationCode = $this->createActivationCode('SIRIKSA-LINK-WRONG-PASSWORD-2552', $petugas);

        $this->from(route('petugas.activation.create'))
            ->post(route('petugas.activation.store'), $this->activationPayload(
                'SIRIKSA-LINK-WRONG-PASSWORD-2552',
                'ID-TEST-2552',
                'petugas.lama@example.test',
                'password-yang-salah',
            ))
            ->assertRedirect(route('petugas.activation.create'))
            ->assertSessionHasErrors([
                'password' => 'Kata sandi akun petugas yang sudah ada tidak sesuai.',
            ]);

        $this->assertNull($petugas->fresh()->user_id);
        $this->assertNull($activationCode->fresh()->used_at);
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
        $this->assertModelExists($user);
    }

    public function test_existing_non_petugas_accounts_cannot_be_linked_or_promoted_by_activation(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-2601');
        $warga = User::factory()->create([
            'email' => 'warga.sudah.ada@example.test',
            'password' => 'kata-sandi-lama',
            'role' => User::ROLE_WARGA,
        ]);
        $activationCode = $this->createActivationCode('SIRIKSA-WARGA-ACCOUNT-2601', $petugas);

        $this->from(route('petugas.activation.create'))
            ->post(route('petugas.activation.store'), $this->activationPayload(
                'SIRIKSA-WARGA-ACCOUNT-2601',
                'ID-TEST-2601',
                'warga.sudah.ada@example.test',
                'kata-sandi-lama',
            ))
            ->assertRedirect(route('petugas.activation.create'))
            ->assertSessionHasErrors([
                'email' => 'Email tersebut telah digunakan oleh akun non-petugas.',
            ]);

        $this->assertSame(User::ROLE_WARGA, $warga->fresh()->role);
        $this->assertNull($petugas->fresh()->user_id);
        $this->assertNull($activationCode->fresh()->used_at);
    }

    public function test_activation_rejects_an_identity_that_does_not_match_the_target_profile(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-3001');
        $activationCode = $this->createActivationCode('SIRIKSA-WRONG-IDENTITY-3001', $petugas);

        $this->from(route('petugas.activation.create'))
            ->post(route('petugas.activation.store'), $this->activationPayload(
                'SIRIKSA-WRONG-IDENTITY-3001',
                'ID-TEST-3002',
            ))
            ->assertRedirect(route('petugas.activation.create'))
            ->assertSessionHasErrors([
                'nip_nrp' => 'Nomor identitas tidak cocok dengan profil petugas untuk kode ini.',
            ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertNull($petugas->fresh()->user_id);
        $this->assertNull($activationCode->fresh()->used_at);
        $this->assertTrue($activationCode->fresh()->is_active);
    }

    public function test_activation_rejects_invalid_expired_and_used_codes_without_creating_accounts(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-4001');
        $expiredCode = $this->createActivationCode(
            'SIRIKSA-EXPIRED-CODE-4001',
            $petugas,
            now()->subMinute(),
        );
        $usedPetugas = $this->createPetugasProfile('ID-TEST-4002');
        $usedCode = $this->createActivationCode(
            'SIRIKSA-USED-CODE-4002',
            $usedPetugas,
            now()->addDay(),
            now()->subMinute(),
        );

        $this->from(route('petugas.activation.create'))
            ->post(route('petugas.activation.store'), $this->activationPayload(
                'SIRIKSA-NO-SUCH-CODE',
                'ID-TEST-4001',
            ))
            ->assertRedirect(route('petugas.activation.create'))
            ->assertSessionHasErrors([
                'activation_code' => 'Kode aktivasi tidak ditemukan atau tidak valid.',
            ]);

        $this->post(route('petugas.activation.store'), $this->activationPayload(
            'SIRIKSA-EXPIRED-CODE-4001',
            'ID-TEST-4001',
        ))->assertSessionHasErrors([
            'activation_code' => 'Kode aktivasi sudah kedaluwarsa.',
        ]);

        $this->post(route('petugas.activation.store'), $this->activationPayload(
            'SIRIKSA-USED-CODE-4002',
            'ID-TEST-4002',
        ))->assertSessionHasErrors([
            'activation_code' => 'Kode aktivasi sudah digunakan.',
        ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertNull($petugas->fresh()->user_id);
        $this->assertNull($expiredCode->fresh()->used_at);
        $this->assertNotNull($usedCode->fresh()->used_at);
    }

    public function test_activation_code_can_only_be_redeemed_once(): void
    {
        $petugas = $this->createPetugasProfile('ID-TEST-5001');
        $this->createActivationCode('SIRIKSA-ONCE-CODE-5001', $petugas);

        $this->post(route('petugas.activation.store'), $this->activationPayload(
            'SIRIKSA-ONCE-CODE-5001',
            'ID-TEST-5001',
        ))->assertRedirect(route('petugas.tugas.index'));

        $this->post(route('admin.logout'));

        $this->from(route('petugas.activation.create'))
            ->post(route('petugas.activation.store'), $this->activationPayload(
                'SIRIKSA-ONCE-CODE-5001',
                'ID-TEST-5001',
                'petugas.kedua@example.test',
            ))
            ->assertRedirect(route('petugas.activation.create'))
            ->assertSessionHasErrors([
                'activation_code' => 'Kode aktivasi sudah digunakan.',
            ]);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_activation_endpoint_limits_repeated_attempts(): void
    {
        $payload = $this->activationPayload('SIRIKSA-INVALID-THROTTLE', 'ID-DOES-NOT-EXIST');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('petugas.activation.store'), $payload)
                ->assertSessionHasErrors('activation_code');
        }

        $this->post(route('petugas.activation.store'), $payload)
            ->assertTooManyRequests();

        $this->assertDatabaseCount('users', 0);
    }

    private function createPetugasProfile(string $nipNrp, string $statusTugas = 'siaga'): PetugasSatpolPp
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan '.$nipNrp]);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'AC-'.substr($nipNrp, -4),
            'nama' => 'Desa Aktivasi '.$nipNrp,
            'jenis' => 'desa',
        ]);

        return PetugasSatpolPp::query()->create([
            'nama' => 'Petugas '.$nipNrp,
            'nip_nrp' => $nipNrp,
            'regu_bidang' => 'Tindak Cepat',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => $statusTugas,
        ]);
    }

    private function createActivationCode(
        string $code,
        ?PetugasSatpolPp $petugas = null,
        ?Carbon $expiresAt = null,
        ?Carbon $usedAt = null,
    ): PetugasActivationCode {
        return PetugasActivationCode::query()->create([
            'code_hash' => hash('sha256', $code),
            'code_encrypted' => $code,
            'petugas_satpol_pp_id' => $petugas?->id,
            'created_by_user_id' => null,
            'is_active' => $usedAt === null,
            'expires_at' => $expiresAt ?? now()->addDays(7),
            'used_at' => $usedAt,
        ]);
    }

    /**
     * @return array{activation_code: string, nip_nrp: string, email: string, password: string, password_confirmation: string}
     */
    private function activationPayload(
        string $code,
        string $nipNrp,
        string $email = 'petugas.aktivasi@example.test',
        string $password = 'kata-sandi-kuat',
    ): array {
        return [
            'activation_code' => $code,
            'nip_nrp' => $nipNrp,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ];
    }
}
