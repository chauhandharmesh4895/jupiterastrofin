<?php

namespace Tests\Feature\Api\V1;

use App\Models\MailCredential;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_sends_a_reset_code(): void
    {
        Event::fake([MessageSent::class]);
        MailCredential::query()->create([
            'mail_mailer' => 'array',
            'mail_from_address' => 'sender@example.com',
            'mail_from_name' => 'Jupiter AstroFin',
            'status' => 1,
        ]);
        $user = User::factory()->create();

        $this->postJson('/api/v1/forgot-password', ['email' => $user->email])
            ->assertOk()->assertJsonPath('status', 100)
            ->assertJsonPath('message', 'If that email is registered, a reset code has been sent.');

        Event::assertDispatched(MessageSent::class);
    }

    public function test_user_can_reset_password_and_old_token_stops_working(): void
    {
        $user = User::factory()->create(['access_token' => hash('sha256', 'old-token')]);
        $token = Password::broker()->createToken($user);

        $this->postJson('/api/v1/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'reset-password',
            'password_confirmation' => 'reset-password',
        ])->assertOk()->assertJsonPath('status', 100);

        $user->refresh();
        $this->assertTrue(Hash::check('reset-password', $user->password));
        $this->assertNull($user->access_token);
    }

    public function test_user_can_change_password_and_update_profile(): void
    {
        $user = User::factory()->create([
            'access_token' => hash('sha256', 'valid-token'),
            'first_name' => 'Old',
        ]);

        $this->withToken('valid-token')->postJson('/api/v1/change-password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk()->assertJsonPath('status', 100);

        $this->withToken('valid-token')->postJson('/api/v1/profile', [
            'first_name' => 'New',
            'last_name' => 'Name',
            'email' => $user->email,
        ])->assertOk()->assertJsonPath('status', 100)->assertJsonPath('data.first_name', 'New');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_password_errors_use_the_standard_error_response(): void
    {
        $user = User::factory()->create(['access_token' => hash('sha256', 'valid-token')]);

        $this->postJson('/api/v1/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertExactJson(['status' => 101, 'message' => 'The reset email could not be sent.', 'data' => []]);

        $this->postJson('/api/v1/reset-password', [
            'email' => $user->email,
            'token' => 'wrong-code',
            'password' => 'reset-password',
            'password_confirmation' => 'reset-password',
        ])->assertOk()->assertExactJson(['status' => 101, 'message' => __(Password::INVALID_TOKEN), 'data' => []]);

        $this->withToken('valid-token')->postJson('/api/v1/change-password', [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk()->assertExactJson(['status' => 101, 'message' => 'Current password is incorrect.', 'data' => []]);
    }
}
