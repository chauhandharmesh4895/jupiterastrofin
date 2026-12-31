<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee('Admin Login');
    }

    #[TestWith([Role::SUPER_ADMIN])]
    #[TestWith([Role::ADMIN])]
    public function test_admins_can_log_in_and_open_the_dashboard(int $roleId): void
    {
        $admin = User::factory()->create(['role_id' => $roleId]);

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login);
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total Users')
            ->assertSee('Site Setting')
            ->assertSee('Mail Setting')
            ->assertDontSee('Admin Customizer');
    }

    public function test_an_admin_can_log_in_with_a_username(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN, 'username' => 'paneladmin']);

        $this->post(route('admin.login.store'), ['email' => 'paneladmin', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_the_login_page_asks_for_an_email_or_username(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Email or Username')
            ->assertSee('Enter Email or Username');
    }

    #[TestWith([Role::USER, User::STATUS_ACTIVE, 'password'])]
    #[TestWith([Role::ADMIN, User::STATUS_INACTIVE, 'password'])]
    #[TestWith([Role::ADMIN, User::STATUS_ACTIVE, 'wrong-password'])]
    public function test_login_is_refused(int $roleId, int $status, string $password): void
    {
        $user = User::factory()->create(['role_id' => $roleId, 'status' => $status]);

        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => $password])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    #[TestWith([Role::USER, User::STATUS_ACTIVE])]
    #[TestWith([Role::ADMIN, User::STATUS_INACTIVE])]
    public function test_a_signed_in_user_without_admin_access_is_signed_out(int $roleId, int $status): void
    {
        $user = User::factory()->create(['role_id' => $roleId, 'status' => $status]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_admin_can_log_out(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_attempts_in_a_minute(): void
    {
        $credentials = ['email' => 'admin@example.com', 'password' => 'wrong-password'];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('admin.login.store'), $credentials)->assertRedirect();
        }

        $this->post(route('admin.login.store'), $credentials)->assertTooManyRequests();
    }
}
