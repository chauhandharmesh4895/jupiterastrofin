<?php

namespace Tests\Feature\Admin;

use App\Models\MailCredential;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_profile(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN, 'first_name' => 'Old']);

        $this->actingAs($admin)->get(route('admin.profile'))->assertOk()->assertSee('Old');

        $this->actingAs($admin)->followingRedirects()->put(route('admin.profile.update'), [
            'first_name' => 'New',
            'last_name' => 'Admin',
            'email' => $admin->email,
            'phone' => '9999999999',
        ])->assertOk()->assertSeeInOrder([
            'page-title-head',
            'alert alert-success',
            'Profile updated successfully.',
            'Personal Information',
        ], false);

        $this->assertSame('New', $admin->fresh()->first_name);
    }

    public function test_admin_can_open_the_edit_profile_and_change_password_pages(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN, 'first_name' => 'Ravi']);

        $this->actingAs($admin)->get(route('admin.profile.edit'))->assertOk()->assertSee('value="Ravi"', false);
        $this->actingAs($admin)->get(route('admin.password.edit'))->assertOk()->assertSee('Password Requirements');
    }

    public function test_admin_can_change_password(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.password.change'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-password', $admin->fresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->from(route('admin.password.edit'))->put(route('admin.password.change'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('admin.password.edit'))->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_forgot_password_emails_a_reset_link_to_an_admin(): void
    {
        Event::fake([MessageSent::class]);
        $this->enableMail();
        $admin = User::factory()->create(['role_id' => Role::SUPER_ADMIN]);

        $this->post(route('admin.password.email'), ['email' => $admin->email])
            ->assertRedirect()
            ->assertSessionHas('success');

        Event::assertDispatched(MessageSent::class, fn (MessageSent $event): bool => $event->message->getTo()[0]->getAddress() === $admin->email);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $admin->email]);
    }

    public function test_admin_can_reset_password_with_a_valid_token(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        $token = Password::broker()->createToken($admin);

        $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]))->assertOk();

        $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'reset-password',
            'password_confirmation' => 'reset-password',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Hash::check('reset-password', $admin->fresh()->password));
    }

    public function test_a_normal_user_cannot_reset_password_from_the_admin_form(): void
    {
        $user = User::factory()->create(['role_id' => Role::USER]);
        $token = Password::broker()->createToken($user);

        $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'reset-password',
            'password_confirmation' => 'reset-password',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    private function enableMail(): void
    {
        MailCredential::query()->create([
            'mail_mailer' => 'array',
            'mail_from_address' => 'sender@example.com',
            'mail_from_name' => 'Jupiter AstroFin',
            'status' => 1,
        ]);
    }
}
