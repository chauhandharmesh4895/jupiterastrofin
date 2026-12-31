<?php

namespace Tests\Feature\Api\V1;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_log_in_and_use_the_token(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/api/v1/login', ['email' => $user->email, 'password' => 'password']);

        $response->assertOk()
            ->assertJsonPath('status', 100)
            ->assertJsonPath('message', 'Login Success!')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.status', User::STATUS_ACTIVE)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
        $this->assertSame(['status', 'message', 'data'], array_keys($response->json()));
        $token = $response->json('data.access_token');
        $this->assertSame(hash('sha256', $token), $user->fresh()->access_token);

        $this->withToken($token)->get('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('status', 100)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.username', $user->username)
            ->assertJsonMissingPath('data.access_token');
    }

    public function test_a_user_can_log_in_with_a_username(): void
    {
        $user = User::factory()->create(['username' => 'johndoe']);

        $this->post('/api/v1/login', ['email' => 'johndoe', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('status', 100)
            ->assertJsonPath('message', 'Login Success!')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.username', 'johndoe');
    }

    public function test_a_user_can_log_in_with_the_login_field(): void
    {
        $user = User::factory()->create(['username' => 'johndoe']);

        $this->post('/api/v1/login', ['login' => 'johndoe', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('status', 100)
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_an_unknown_username_is_refused(): void
    {
        User::factory()->create(['username' => 'johndoe']);

        $this->post('/api/v1/login', ['email' => 'missinguser', 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['status' => 101, 'message' => __('auth.failed'), 'data' => []]);
    }

    public function test_validation_errors_are_returned_in_the_message(): void
    {
        $this->post('/api/v1/login', [])
            ->assertOk()
            ->assertJsonPath('status', 101)
            ->assertJsonPath('data', [])
            ->assertJsonStructure(['message' => ['email', 'password']]);
    }

    public function test_an_unknown_api_route_uses_the_standard_error_response(): void
    {
        $this->get('/api/v1/unknown')
            ->assertNotFound()
            ->assertJsonPath('status', 101)
            ->assertJsonPath('data', []);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $user = User::factory()->create();

        $this->post('/api/v1/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertOk()
            ->assertExactJson(['status' => 101, 'message' => __('auth.failed'), 'data' => []]);

        $this->assertNull($user->fresh()->access_token);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function adminRoles(): array
    {
        return [
            'super admin' => [Role::SUPER_ADMIN],
            'admin' => [Role::ADMIN],
        ];
    }

    #[DataProvider('adminRoles')]
    public function test_admins_cannot_log_in(int $roleId): void
    {
        $admin = User::factory()->create(['role_id' => $roleId]);

        $this->post('/api/v1/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['status' => 101, 'message' => __('auth.failed'), 'data' => []]);

        $this->assertNull($admin->fresh()->access_token);
    }

    #[DataProvider('adminRoles')]
    public function test_admins_cannot_use_an_existing_token(int $roleId): void
    {
        $this->createUserWithToken('valid-token', ['role_id' => $roleId]);

        $this->withToken('valid-token')->get('/api/v1/profile')
            ->assertUnauthorized()
            ->assertJsonPath('status', 101);
    }

    public function test_an_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_INACTIVE]);

        $this->post('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertExactJson(['status' => 101, 'message' => 'Your account is inactive.', 'data' => []]);
    }

    public function test_a_missing_or_wrong_token_gets_a_json_401(): void
    {
        $expected = ['status' => 101, 'message' => 'Invalid or expired session. Please log in again.', 'data' => []];

        $this->get('/api/v1/profile')->assertUnauthorized()->assertExactJson($expected);
        $this->withToken('wrong-token')->get('/api/v1/profile')->assertUnauthorized()->assertExactJson($expected);
    }

    public function test_a_deactivated_user_can_no_longer_use_the_token(): void
    {
        $this->createUserWithToken('valid-token', ['status' => User::STATUS_INACTIVE]);

        $this->withToken('valid-token')->get('/api/v1/profile')
            ->assertForbidden()
            ->assertExactJson(['status' => 101, 'message' => 'Your account is inactive.', 'data' => []]);
    }

    public function test_logout_removes_the_token(): void
    {
        $user = $this->createUserWithToken('valid-token');

        $this->withToken('valid-token')->post('/api/v1/logout')
            ->assertOk()
            ->assertExactJson(['status' => 100, 'message' => 'Logged out successfully.', 'data' => []]);

        $this->assertNull($user->fresh()->access_token);
        $this->app['auth']->forgetGuards();
        $this->withToken('valid-token')->get('/api/v1/profile')->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUserWithToken(string $token, array $attributes = []): User
    {
        return User::factory()->create([
            'access_token' => hash('sha256', $token),
            ...$attributes,
        ]);
    }
}
