<?php

namespace Tests\Feature;

use App\Models\BasicSetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FileUploadTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private const SCRIPT_CONTENT = '<?php echo "not an image";';

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $temporaryFile) {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }

        parent::tearDown();
    }

    public function test_image_is_stored_under_a_random_name_in_a_protected_folder(): void
    {
        $disk = Storage::fake('public');
        $disk->put('images/users/old.png', 'old');
        $admin = User::factory()->create(['role_id' => Role::ADMIN, 'image' => 'images/users/old.png']);

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            ...$this->profileData($admin),
            'image' => $this->upload('My Photo.PNG', base64_decode(self::PNG_BASE64)),
        ])->assertRedirect(route('admin.profile'));

        $path = $admin->fresh()->image;
        $this->assertMatchesRegularExpression('#^images/users/[A-Za-z0-9]{40}\.png$#', $path);
        $disk->assertExists(['.htaccess', 'images/users/.htaccess', $path]);
        $disk->assertMissing('images/users/old.png');
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function disallowedUploads(): array
    {
        return [
            'php script' => ['shell.php', false],
            'phtml script' => ['shell.phtml', false],
            'phar archive' => ['shell.phar', false],
            'script renamed to jpg' => ['photo.jpg', false],
            'image named as svg' => ['photo.svg', true],
            'image named as ico' => ['photo.ico', true],
            'image without extension' => ['photo', true],
        ];
    }

    #[DataProvider('disallowedUploads')]
    public function test_admin_profile_rejects_disallowed_uploads(string $name, bool $isImage): void
    {
        $disk = Storage::fake('public');
        $admin = User::factory()->create(['role_id' => Role::ADMIN, 'image' => null]);

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            ...$this->profileData($admin),
            'image' => $this->upload($name, $isImage ? base64_decode(self::PNG_BASE64) : self::SCRIPT_CONTENT),
        ])->assertSessionHasErrors('image');

        $this->assertNull($admin->fresh()->image);
        $this->assertSame([], $disk->allFiles());
    }

    #[DataProvider('disallowedUploads')]
    public function test_storage_helper_refuses_disallowed_uploads(string $name, bool $isImage): void
    {
        Storage::fake('public');

        $this->expectException(ValidationException::class);

        store_public_upload($this->upload($name, $isImage ? base64_decode(self::PNG_BASE64) : self::SCRIPT_CONTENT), 'images/users');
    }

    public function test_oversized_image_is_rejected(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.profile.update'), [
            ...$this->profileData($admin),
            'image' => UploadedFile::fake()->image('large.png')->size(2049),
        ])->assertSessionHasErrors('image');
    }

    public function test_user_management_rejects_a_disguised_script(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);
        $user = User::factory()->create(['role_id' => Role::USER]);

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            ...$this->profileData($user),
            'status' => User::STATUS_ACTIVE,
            'image' => $this->upload('photo.jpg', self::SCRIPT_CONTENT),
        ])->assertSessionHasErrors('image');
    }

    public function test_settings_reject_disallowed_brand_images(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            ...$this->settingsData(),
            'logo' => $this->upload('logo.jpg', self::SCRIPT_CONTENT),
            'dark_logo' => $this->upload('logo.jpg', self::SCRIPT_CONTENT),
            'small_logo' => $this->upload('logo.jpg', self::SCRIPT_CONTENT),
            'favicon' => $this->upload('favicon.ico', self::SCRIPT_CONTENT),
        ])->assertSessionHasErrors(['logo', 'dark_logo', 'small_logo', 'favicon']);
    }

    public function test_settings_store_an_allowed_favicon(): void
    {
        $disk = Storage::fake('public');
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            ...$this->settingsData(),
            'favicon' => $this->upload('favicon.png', base64_decode(self::PNG_BASE64)),
        ])->assertSessionHasNoErrors();

        $path = BasicSetting::query()->value('favicon');
        $this->assertMatchesRegularExpression('#^images/settings/[A-Za-z0-9]{40}\.png$#', $path);
        $disk->assertExists($path);
    }

    public function test_settings_store_an_ico_favicon(): void
    {
        $disk = Storage::fake('public');
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            ...$this->settingsData(),
            'favicon' => $this->upload('favicon.ico', file_get_contents(public_path('assets/admin/images/favicon.ico'))),
        ])->assertSessionHasNoErrors();

        $path = BasicSetting::query()->value('favicon');
        $this->assertMatchesRegularExpression('#^images/settings/[A-Za-z0-9]{40}\.ico$#', $path);
        $disk->assertExists($path);
    }

    public function test_ico_is_not_accepted_for_logos(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role_id' => Role::ADMIN]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            ...$this->settingsData(),
            'logo' => $this->upload('logo.ico', file_get_contents(public_path('assets/admin/images/favicon.ico'))),
        ])->assertSessionHasErrors('logo');
    }

    public function test_api_profile_rejects_a_disguised_script(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['access_token' => hash('sha256', 'valid-token')]);

        $this->withToken('valid-token')->post('/api/v1/profile', [
            ...$this->profileData($user),
            'image' => $this->upload('photo.jpg', self::SCRIPT_CONTENT),
        ])->assertOk()->assertJsonPath('status', 101)->assertJsonStructure(['message' => ['image']]);
    }

    public function test_guests_cannot_upload_files(): void
    {
        $disk = Storage::fake('public');
        $user = User::factory()->create(['role_id' => Role::USER]);
        $data = [...$this->profileData($user), 'image' => $this->upload('photo.png', base64_decode(self::PNG_BASE64))];

        $this->put(route('admin.profile.update'), $data)->assertRedirect(route('admin.login'));
        $this->put(route('admin.users.update', $user), $data)->assertRedirect(route('admin.login'));
        $this->put(route('admin.settings.update'), $data)->assertRedirect(route('admin.login'));
        $this->post('/api/v1/profile', $data)->assertUnauthorized();

        $this->assertSame([], $disk->allFiles());
    }

    public function test_unused_storage_upload_route_is_disabled(): void
    {
        $this->assertFalse(Route::has('storage.local.upload'));
    }

    public function test_upload_folders_ship_with_the_htaccess_rules(): void
    {
        $this->assertSame(public_path('storage'), config('filesystems.disks.public.root'));
        $this->assertSame(upload_htaccess_contents(), file_get_contents(public_path('storage/.htaccess')));
    }

    private function upload(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $contents);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    /**
     * @return array<string, string>
     */
    private function profileData(User $user): array
    {
        return ['first_name' => 'Ravi', 'email' => $user->email];
    }

    /**
     * @return array<string, string>
     */
    private function settingsData(): array
    {
        return [
            'website_title' => 'Jupiter Astro',
            'website_short_title' => 'JAF',
            'email_address' => 'hello@example.com',
            'footer_content' => 'Copyright Jupiter',
        ];
    }
}
