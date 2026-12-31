<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_page_lists_only_normal_users(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN, 'email' => 'panel-admin@example.com']);
        User::factory()->create(['role_id' => Role::USER, 'email' => 'app-user@example.com', 'username' => 'appuser']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('appuser')
            ->assertSee('app-user@example.com')
            ->assertSee('dataTables.responsive.min.js')
            ->assertDontSee('panel-admin@example.com');
    }

    public function test_users_page_shows_an_empty_state(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('No users found.');
    }

    public function test_admin_can_open_the_edit_and_change_password_pages_for_a_user(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        $user = User::factory()->create([
            'role_id' => Role::USER,
            'first_name' => 'Meera',
            'status' => User::STATUS_INACTIVE,
        ]);

        $this->actingAs($admin)->get(route('admin.users.edit', $user))
            ->assertOk()
            ->assertSee('value="Meera"', false)
            ->assertSee('Inactive')
            ->assertSee(route('admin.users.password.edit', $user));

        $this->actingAs($admin)->get(route('admin.users.password.edit', $user))
            ->assertOk()
            ->assertSee('Password Requirements')
            ->assertSee($user->email);
    }

    public function test_admin_can_update_a_user_and_change_their_password(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        $user = User::factory()->create(['role_id' => Role::USER]);

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'first_name' => 'Updated',
            'last_name' => 'User',
            'username' => 'updateduser',
            'email' => $user->email,
            'status' => User::STATUS_ACTIVE,
        ])->assertRedirect(route('admin.users.edit', $user));

        $this->actingAs($admin)->put(route('admin.users.password.update', $user), [
            'password' => 'changed-pass',
            'password_confirmation' => 'changed-pass',
        ])->assertRedirect(route('admin.users.password.edit', $user));

        $user->refresh();
        $this->assertSame('Updated', $user->first_name);
        $this->assertSame('updateduser', $user->username);
        $this->assertTrue(Hash::check('changed-pass', $user->password));
    }

    public function test_admin_cannot_open_another_admin_from_the_users_page(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        $otherAdmin = User::factory()->create(['role_id' => Role::SUPER_ADMIN]);

        $this->actingAs($admin)->get(route('admin.users.edit', $otherAdmin))->assertNotFound();
    }

    public function test_deactivating_a_user_clears_the_api_token(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        $user = User::factory()->create([
            'role_id' => Role::USER,
            'access_token' => hash('sha256', 'token'),
        ]);

        $this->actingAs($admin)->patch(route('admin.users.status', $user))->assertRedirect();

        $user->refresh();
        $this->assertSame(User::STATUS_INACTIVE, $user->status);
        $this->assertNull($user->access_token);
    }
}
