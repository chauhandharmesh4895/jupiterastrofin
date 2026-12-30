<?php

namespace Tests\Feature\Admin;

use App\Models\BasicSetting;
use App\Models\MailCredential;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_main_settings(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'website_title' => 'Jupiter Astro',
            'website_short_title' => 'JAF',
            'email_address' => 'hello@example.com',
            'footer_content' => 'Copyright Jupiter',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Jupiter Astro', BasicSetting::query()->value('website_title'));
        $this->assertSame('Jupiter Astro', site_title());
    }

    public function test_settings_form_shows_the_saved_values(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        BasicSetting::query()->create([
            'website_title' => 'Jupiter Astro',
            'facebook_url' => 'https://facebook.com/jupiter',
            'logo' => 'images/settings/logo.png',
        ]);

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('value="Jupiter Astro"', false)
            ->assertSee('value="https://facebook.com/jupiter"', false)
            ->assertSee('storage/images/settings/logo.png', false);
    }

    public function test_tags_and_keywords_are_saved_and_loaded_into_the_tag_inputs(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'website_title' => 'Jupiter Astro',
            'website_short_title' => 'JAF',
            'email_address' => 'hello@example.com',
            'footer_content' => 'Copyright Jupiter',
            'tag' => 'astro, finance',
            'keyword' => 'stocks, planets',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertSee('name="tag" value="astro, finance"', false)
            ->assertSee('name="keyword" value="stocks, planets"', false)
            ->assertSee('<meta name="keywords" content="stocks, planets"', false);
    }

    public function test_pages_and_emails_use_the_saved_branding(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        BasicSetting::query()->create([
            'website_title' => 'Jupiter Astro',
            'footer_content' => 'Copyright Jupiter',
            'logo' => 'images/settings/brand.png',
            'favicon' => 'images/settings/brand.ico',
        ]);

        $this->get(route('admin.login'))
            ->assertSee('| Jupiter Astro</title>', false)
            ->assertSee('storage/images/settings/brand.png', false)
            ->assertSee('storage/images/settings/brand.ico', false)
            ->assertDontSee('logo-black.png');

        $this->get('/favicon.ico')->assertRedirect(asset('storage/images/settings/brand.ico'));

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertSee('Copyright Jupiter')
            ->assertSee('storage/images/settings/brand.png', false)
            ->assertDontSee('assets/admin/images/logo', false);

        $email = view('emails.common', ['subject' => 'Hello'])->render();
        $this->assertStringContainsString('storage/images/settings/brand.png', $email);
        $this->assertStringContainsString('alt="Jupiter Astro"', $email);
        $this->assertStringContainsString('Copyright Jupiter', $email);
    }

    public function test_admin_can_update_mail_credentials_without_retyping_the_password(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        MailCredential::query()->create([
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.com',
            'mail_port' => '587',
            'mail_username' => 'mailer',
            'mail_password' => 'secret-pass',
            'mail_encryption' => 'tls',
            'mail_from_address' => 'noreply@example.com',
            'mail_from_name' => 'Jupiter',
            'status' => 0,
        ]);

        $this->actingAs($admin)->put(route('admin.mail-credentials.update'), [
            'mail_mailer' => 'smtp',
            'mail_host' => 'smtp.example.com',
            'mail_port' => '465',
            'mail_username' => 'mailer',
            'mail_encryption' => 'ssl',
            'mail_from_address' => 'noreply@example.com',
            'mail_from_name' => 'Jupiter',
            'status' => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $credential = MailCredential::query()->first();
        $this->assertSame('465', $credential->mail_port);
        $this->assertSame(1, $credential->status);
        $this->assertSame('secret-pass', $credential->getRawOriginal('mail_password'));
    }

    public function test_mail_form_does_not_show_the_saved_password(): void
    {
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        MailCredential::query()->create([
            'mail_mailer' => 'smtp',
            'mail_password' => 'secret-pass',
            'status' => 1,
        ]);

        $this->actingAs($admin)->get(route('admin.mail-credentials.edit'))
            ->assertOk()
            ->assertSee('name="status" value="1" class="form-check-input" checked', false)
            ->assertDontSee('secret-pass');
    }
}
