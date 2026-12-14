<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_petugas_account_without_exposing_its_password(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas.baru@example.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'name' => 'Petugas Baru',
            'email' => 'petugas.baru@example.test',
            'role' => User::ROLE_PETUGAS,
        ]);

        $petugas = User::query()->where('email', 'petugas.baru@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('strong-password', $petugas->password));

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($petugas->name)
            ->assertDontSee('strong-password')
            ->assertDontSee($petugas->password);
    }

    public function test_petugas_cannot_manage_user_accounts(): void
    {
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($petugas)
            ->post(route('admin.users.store'), [
                'name' => 'Akun Tidak Sah',
                'email' => 'tidak-sah@example.test',
                'password' => 'strong-password',
                'password_confirmation' => 'strong-password',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'tidak-sah@example.test']);
    }

    public function test_admin_can_update_an_account_and_change_its_password(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $petugas = User::factory()->create([
            'email' => 'lama@example.test',
            'password' => 'old-password',
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $petugas), [
                'name' => 'Nama Diperbarui',
                'email' => 'baru@example.test',
                'role' => User::ROLE_ADMIN,
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect(route('admin.users.index'));

        $petugas->refresh();
        $this->assertSame('Nama Diperbarui', $petugas->name);
        $this->assertSame('baru@example.test', $petugas->email);
        $this->assertSame(User::ROLE_ADMIN, $petugas->role);
        $this->assertTrue(Hash::check('new-secure-password', $petugas->password));
    }

    public function test_admin_can_update_profile_without_changing_existing_password(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $petugas = User::factory()->create([
            'email' => 'profil-lama@example.test',
            'password' => 'keep-this-password',
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $petugas), [
                'name' => 'Profil Petugas',
                'email' => 'profil-baru@example.test',
                'role' => User::ROLE_PETUGAS,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $petugas->refresh();
        $this->assertSame('Profil Petugas', $petugas->name);
        $this->assertTrue(Hash::check('keep-this-password', $petugas->password));
    }

    public function test_admin_can_delete_another_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $petugas = User::factory()->create(['role' => User::ROLE_PETUGAS]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $petugas))
            ->assertRedirect(route('admin.users.index'));

        $this->assertModelMissing($petugas);
    }

    public function test_admin_cannot_demote_or_delete_the_account_in_use(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => User::ROLE_PETUGAS,
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);

        $this->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertModelExists($admin);
    }

    public function test_account_management_pages_render_for_admin(): void
    {
        $admin = User::factory()->create([
            'name' => 'Administrator',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Kelola Akun');

        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Tambah Akun Petugas');

        $this->get(route('admin.users.edit', $admin))
            ->assertOk()
            ->assertSee('Ubah Akun');
    }
}
