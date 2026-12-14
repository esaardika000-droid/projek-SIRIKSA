<?php

namespace Tests\Feature;

use App\Models\Kecamatan;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Models\WilayahLinmas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_a_warga_account_and_logs_in_immediately(): void
    {
        $response = $this->post(route('public.register.store'), [
            'name' => 'Warga SIRIKSA',
            'email' => 'warga@example.test',
            'password' => 'warga-password',
            'password_confirmation' => 'warga-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $warga = User::query()->where('email', 'warga@example.test')->firstOrFail();

        $response->assertRedirect(route('public.portal'));
        $this->assertDatabaseHas('users', [
            'name' => 'Warga SIRIKSA',
            'email' => 'warga@example.test',
            'role' => User::ROLE_WARGA,
        ]);
        $this->assertTrue(Hash::check('warga-password', $warga->password));
        $this->assertAuthenticatedAs($warga);
    }

    public function test_public_registration_rejects_duplicate_email_and_unconfirmed_password(): void
    {
        User::factory()->create(['email' => 'existing@example.test']);

        $this->from(route('public.register'))
            ->post(route('public.register.store'), [
                'name' => 'Warga Baru',
                'email' => 'existing@example.test',
                'password' => 'warga-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('public.register'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_public_login_accepts_warga_accounts_and_redirects_to_the_public_portal(): void
    {
        $warga = User::factory()->create([
            'email' => 'warga@example.test',
            'password' => 'warga-password',
            'role' => User::ROLE_WARGA,
        ]);

        $this->post(route('public.login.submit'), [
            'email' => 'warga@example.test',
            'password' => 'warga-password',
        ])->assertRedirect(route('public.portal'));

        $this->assertAuthenticatedAs($warga);

        $this->get(route('public.portal'))
            ->assertOk()
            ->assertSee('Portal Warga')
            ->assertSee('action="'.route('public.logout').'"', false)
            ->assertDontSee(route('admin.dashboard'), false);
    }

    public function test_public_login_rejects_staff_accounts(): void
    {
        User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'petugas-password',
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->from(route('public.login'))
            ->post(route('public.login.submit'), [
                'email' => 'petugas@example.test',
                'password' => 'petugas-password',
            ])
            ->assertRedirect(route('public.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_rejects_warga_accounts(): void
    {
        User::factory()->create([
            'email' => 'warga@example.test',
            'password' => 'warga-password',
            'role' => User::ROLE_WARGA,
        ]);

        $this->from(route('login'))
            ->post(route('admin.login.submit'), [
                'email' => 'warga@example.test',
                'password' => 'warga-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_login_rejects_petugas_accounts(): void
    {
        $petugas = User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'petugas-password',
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->from(route('login'))
            ->post(route('admin.login.submit'), [
                'email' => 'petugas@example.test',
                'password' => 'petugas-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertModelExists($petugas);
    }

    public function test_admin_login_accepts_admin_accounts_and_ignores_a_petugas_intended_url(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'admin-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->withSession(['url.intended' => route('petugas.tugas.index')])
            ->post(route('admin.login.submit'), [
                'email' => 'admin@example.test',
                'password' => 'admin-password',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionMissing('url.intended');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_petugas_login_requires_a_linked_non_disabled_profile_and_redirects_to_tasks(): void
    {
        $petugas = User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'petugas-password',
            'role' => User::ROLE_PETUGAS,
        ]);
        $this->createPetugasProfile($petugas, 'siaga');

        $this->withSession(['url.intended' => route('admin.dashboard')])
            ->post(route('petugas.login.submit'), [
                'email' => 'petugas@example.test',
                'password' => 'petugas-password',
            ])
            ->assertRedirect(route('petugas.tugas.index'))
            ->assertSessionMissing('url.intended');

        $this->assertAuthenticatedAs($petugas);
    }

    public function test_petugas_with_a_completed_task_status_can_still_log_in(): void
    {
        $petugas = User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'petugas-password',
            'role' => User::ROLE_PETUGAS,
        ]);
        $this->createPetugasProfile($petugas, 'selesai');

        $this->post(route('petugas.login.submit'), [
            'email' => 'petugas@example.test',
            'password' => 'petugas-password',
        ])->assertRedirect(route('petugas.tugas.index'));

        $this->assertAuthenticatedAs($petugas);
    }

    public function test_petugas_login_rejects_accounts_without_a_linked_profile(): void
    {
        User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'petugas-password',
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->from(route('petugas.login'))
            ->post(route('petugas.login.submit'), [
                'email' => 'petugas@example.test',
                'password' => 'petugas-password',
            ])
            ->assertRedirect(route('petugas.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_petugas_login_rejects_admin_accounts(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'admin-password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->from(route('petugas.login'))
            ->post(route('petugas.login.submit'), [
                'email' => 'admin@example.test',
                'password' => 'admin-password',
            ])
            ->assertRedirect(route('petugas.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_petugas_login_rejects_disabled_profiles(): void
    {
        $petugas = User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'petugas-password',
            'role' => User::ROLE_PETUGAS,
        ]);
        $this->createPetugasProfile($petugas, 'nonaktif');

        $this->from(route('petugas.login'))
            ->post(route('petugas.login.submit'), [
                'email' => 'petugas@example.test',
                'password' => 'petugas-password',
            ])
            ->assertRedirect(route('petugas.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_warga_cannot_access_admin_routes_but_staff_roles_can(): void
    {
        $warga = User::factory()->create(['role' => User::ROLE_WARGA]);

        $this->actingAs($warga)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        foreach ([User::ROLE_ADMIN, User::ROLE_PETUGAS] as $staffRole) {
            $staff = User::factory()->create(['role' => $staffRole]);

            $this->actingAs($staff)
                ->get(route('admin.dashboard'))
                ->assertOk();
        }
    }

    public function test_login_pages_are_distinct_and_public_pages_remain_open_to_guests(): void
    {
        $this->get(route('public.login'))
            ->assertOk()
            ->assertSee('Masuk Warga')
            ->assertSee(route('public.register'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk Admin')
            ->assertDontSee('Petugas yang telah terdaftar');

        $this->get(route('petugas.login'))
            ->assertOk()
            ->assertSee('Masuk Petugas')
            ->assertSee(route('petugas.activation.create'));

        $this->get(route('public.register'))
            ->assertOk()
            ->assertSee('Buat Akun Publik');

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Login Publik')
            ->assertSee(route('login'))
            ->assertSee(route('petugas.login'))
            ->assertSee('Login Petugas')
            ->assertSee('Login Admin')
            ->assertDontSee('Login Admin/Petugas')
            ->assertDontSee('aria-label="Login Admin atau Petugas"', false);

        $this->get('/petugas/masuk')->assertRedirect(route('petugas.login'));
        $this->get(route('petugas.activation.create'))
            ->assertOk()
            ->assertSee(route('petugas.login'));
        $this->get(route('public.portal'))->assertOk();
        $this->get(route('public.keamanan.index'))->assertOk();
        $this->get(route('public.tracking'))->assertOk();
        $this->get(route('public.linmas-transparency.index'))->assertOk();
    }

    public function test_authenticated_staff_navigation_uses_the_matching_dashboard(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->get(route('public.home'))
            ->assertOk()
            ->assertSee('href="'.route('petugas.tugas.index').'"', false)
            ->assertSee('Tugas Saya')
            ->assertDontSee('href="'.route('admin.dashboard').'"', false);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('public.home'))
            ->assertOk()
            ->assertSee('href="'.route('admin.dashboard').'"', false)
            ->assertSee('Dashboard Admin')
            ->assertDontSee('href="'.route('petugas.tugas.index').'"', false);
    }

    public function test_warga_logout_returns_to_the_public_homepage(): void
    {
        $warga = User::factory()->create(['role' => User::ROLE_WARGA]);

        $this->actingAs($warga)
            ->post(route('public.logout'))
            ->assertRedirect(route('public.home'));

        $this->assertGuest();
    }

    public function test_petugas_logout_redirects_to_the_petugas_login_page(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->post(route('admin.logout'))
            ->assertRedirect(route('petugas.login'));

        $this->assertGuest();
    }

    private function createPetugasProfile(User $user, string $statusTugas): PetugasSatpolPp
    {
        $kecamatan = Kecamatan::query()->create(['nama' => 'Kecamatan Login']);
        $wilayah = WilayahLinmas::query()->create([
            'kecamatan_id' => $kecamatan->id,
            'kode' => 'LOGIN-001',
            'nama' => 'Desa Login',
            'jenis' => 'desa',
        ]);

        return PetugasSatpolPp::query()->create([
            'nama' => 'Petugas Login',
            'nip_nrp' => 'LOGIN-001',
            'user_id' => $user->id,
            'regu_bidang' => 'Tindak Cepat',
            'wilayah_linmas_id' => $wilayah->id,
            'status_tugas' => $statusTugas,
        ]);
    }
}
