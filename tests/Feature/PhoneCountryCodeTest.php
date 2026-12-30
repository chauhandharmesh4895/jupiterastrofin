<?php

namespace Tests\Feature;

use App\Models\BasicSetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneCountryCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_profile_saves_and_shows_the_country_code(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            ...$this->profileData($admin),
            'country_code' => '+44',
            'phone' => '7911 123-456',
        ])->assertRedirect(route('admin.profile'));

        $admin->refresh();
        $this->assertSame('+44', $admin->country_code);
        $this->assertSame('7911123456', $admin->phone);

        $this->actingAs($admin)->get(route('admin.profile'))->assertSee('+44 7911123456');
        $this->actingAs($admin)->get(route('admin.profile.edit'))->assertSee('name="country_code" value="+44"', false);
    }

    public function test_user_management_saves_and_lists_the_country_code(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        $user = User::factory()->create(['role_id' => Role::USER]);

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            ...$this->profileData($user),
            'status' => User::STATUS_ACTIVE,
            'country_code' => '+971',
            'phone' => '501234567',
        ])->assertSessionHasNoErrors();

        $this->assertSame('+971', $user->fresh()->country_code);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee('+971 501234567');
    }

    public function test_settings_save_the_contact_country_code(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'website_title' => 'Jupiter Astro',
            'website_short_title' => 'JAF',
            'email_address' => 'hello@example.com',
            'footer_content' => 'Copyright Jupiter',
            'country_code' => '+1',
            'contact_number' => '2025550123',
        ])->assertSessionHasNoErrors();

        $this->assertSame('+1', BasicSetting::query()->value('country_code'));
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertSee('data-country="us"', false);
    }

    public function test_api_accepts_a_country_code_without_the_plus_sign(): void
    {
        $user = User::factory()->create(['access_token' => hash('sha256', 'valid-token')]);

        $this->withToken('valid-token')->postJson('/api/v1/profile', [
            ...$this->profileData($user),
            'country_code' => '61',
            'phone' => '412345678',
        ])->assertOk()->assertJsonPath('data.country_code', '+61')->assertJsonPath('data.phone', '412345678');
    }

    public function test_missing_country_code_keeps_the_saved_one_or_uses_the_default(): void
    {
        $user = User::factory()->create(['access_token' => hash('sha256', 'valid-token')]);
        $data = [...$this->profileData($user), 'phone' => '9876543210'];

        $this->withToken('valid-token')->postJson('/api/v1/profile', $data)
            ->assertOk()->assertJsonPath('data.country_code', '+91');

        $user->forceFill(['country_code' => '+44'])->save();
        $this->app['auth']->forgetGuards();

        $this->withToken('valid-token')->postJson('/api/v1/profile', $data)
            ->assertOk()->assertJsonPath('data.country_code', '+44');
    }

    public function test_clearing_the_phone_also_clears_the_country_code(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN, 'country_code' => '+91', 'phone' => '9876543210']);

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            ...$this->profileData($admin),
            'country_code' => '+91',
            'phone' => '',
        ])->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertNull($admin->country_code);
        $this->assertNull($admin->phone);
    }

    public function test_api_rejects_invalid_country_code_and_phone(): void
    {
        $user = User::factory()->create(['access_token' => hash('sha256', 'valid-token')]);

        $this->withToken('valid-token')->postJson('/api/v1/profile', [
            ...$this->profileData($user),
            'country_code' => '+999',
            'phone' => 'call me',
        ])->assertOk()->assertJsonPath('status', 101)->assertJsonStructure(['message' => ['country_code', 'phone']]);

        $this->withToken('valid-token')->postJson('/api/v1/profile', [
            ...$this->profileData($user),
            'country_code' => '+91',
            'phone' => '12345678901234',
        ])->assertOk()->assertJsonPath('status', 101)->assertJsonStructure(['message' => ['phone']]);
    }

    public function test_phone_must_be_unique_within_the_same_country_code(): void
    {
        User::factory()->create(['country_code' => '+91', 'phone' => '9876543210']);
        User::factory()->create(['country_code' => null, 'phone' => '1111111111']);
        $user = User::factory()->create(['access_token' => hash('sha256', 'valid-token')]);
        $data = [...$this->profileData($user), 'phone' => '9876543210'];

        $this->withToken('valid-token')->postJson('/api/v1/profile', [...$data, 'country_code' => '+91'])
            ->assertOk()->assertJsonPath('status', 101)->assertJsonStructure(['message' => ['phone']]);

        $this->withToken('valid-token')->postJson('/api/v1/profile', [...$data, 'country_code' => '+1'])
            ->assertOk()->assertJsonPath('status', 100);
    }

    /**
     * @return array<string, string>
     */
    private function profileData(User $user): array
    {
        return ['first_name' => 'Ravi', 'email' => $user->email];
    }
}
