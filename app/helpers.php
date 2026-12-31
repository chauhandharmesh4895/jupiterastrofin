<?php

use App\Models\BasicSetting;
use App\Models\MailCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

if (! function_exists('api_success')) {
    /**
     * Standard API success response. Empty data is sent as [].
     */
    function api_success(string $message, mixed $data = []): JsonResponse
    {
        return response()->json([
            'status' => 100,
            'message' => $message,
            'data' => $data instanceof JsonResource ? $data->resolve() : $data,
        ]);
    }
}

if (! function_exists('api_error')) {
    /**
     * Standard API error response. Validation errors are sent as a field-keyed array in "message".
     *
     * @param  string|array<string, array<int, string>>  $message
     * @param  array<array-key, mixed>  $headers
     */
    function api_error(string|array $message, int $httpStatus = 200, array $headers = []): JsonResponse
    {
        return response()->json(['status' => 101, 'message' => $message, 'data' => []], $httpStatus, $headers);
    }
}

if (! function_exists('site_setting')) {
    /**
     * The single basic_settings row.
     */
    function site_setting(): ?BasicSetting
    {
        return BasicSetting::query()->first();
    }
}

if (! function_exists('clear_site_setting')) {
    function clear_site_setting(): void
    {
        // Settings are read from the database on each call, so nothing is cached.
    }
}

if (! function_exists('site_title')) {
    function site_title(): string
    {
        return site_setting()?->website_title ?: (string) config('app.name');
    }
}

if (! function_exists('site_logo_url')) {
    /**
     * URL of a site logo. A missing variant falls back to another uploaded logo before the theme default.
     *
     * @param  'logo'|'dark_logo'|'small_logo'  $variant
     */
    function site_logo_url(?BasicSetting $setting, string $variant = 'logo'): string
    {
        [$order, $default] = match ($variant) {
            'dark_logo' => [['dark_logo', 'logo', 'small_logo'], 'logo-black.png'],
            'small_logo' => [['small_logo', 'favicon', 'logo', 'dark_logo'], 'logo-sm.png'],
            default => [['logo', 'dark_logo', 'small_logo'], 'logo.png'],
        };

        foreach ($order as $field) {
            if (filled($setting?->{$field})) {
                return public_upload_url($setting->{$field});
            }
        }

        return asset('assets/admin/images/'.$default);
    }
}

if (! function_exists('site_favicon_url')) {
    function site_favicon_url(?BasicSetting $setting): string
    {
        return public_upload_url($setting?->favicon ?: $setting?->small_logo, asset('assets/admin/images/favicon.ico'));
    }
}

if (! function_exists('phone_rules')) {
    /**
     * Normalize the phone number on the request and return its validation rules.
     *
     * @return array<string, list<mixed>>
     */
    function phone_rules(Request $request, string $field = 'phone', ?int $uniqueExceptUserId = null): array
    {
        $phone = $request->input($field);

        if (is_int($phone)) {
            $phone = (string) $phone;
        }

        if (is_string($phone)) {
            $phone = preg_replace('/[\s\-().]+/', '', $phone);
            $phone = $phone === '' ? null : $phone;
        }

        $request->merge([$field => $phone]);

        $phoneRules = ['nullable', 'string', 'regex:/^[0-9]{4,15}$/'];

        if ($uniqueExceptUserId !== null) {
            $phoneRules[] = Rule::unique('users', 'phone')->ignore($uniqueExceptUserId);
        }

        return [
            $field => $phoneRules,
        ];
    }
}

if (! function_exists('login_identifier')) {
    /**
     * The email or username sent to a login form. "login" is accepted as an alias of "email".
     */
    function login_identifier(Request $request): string
    {
        $login = $request->input('login', $request->input('email'));

        return is_string($login) ? trim($login) : '';
    }
}

if (! function_exists('login_rules')) {
    /**
     * Login accepts either an email address or a username in the same required field.
     *
     * @return array<string, list<string>>
     */
    function login_rules(Request $request): array
    {
        $request->merge(['email' => login_identifier($request)]);

        return [
            'email' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string'],
        ];
    }
}

if (! function_exists('username_rules')) {
    /**
     * Normalize an optional username and return its validation rules.
     *
     * @return list<mixed>
     */
    function username_rules(Request $request, ?int $uniqueExceptUserId = null): array
    {
        if ($request->exists('username')) {
            $username = $request->input('username');

            if (is_string($username)) {
                $username = strtolower(trim($username));
                $username = $username === '' ? null : $username;
            }

            $request->merge(['username' => $username]);
        }

        $rules = ['nullable', 'string', 'min:3', 'max:191', 'alpha_dash:ascii'];

        if ($uniqueExceptUserId !== null) {
            $rules[] = Rule::unique('users', 'username')->ignore($uniqueExceptUserId);
        } else {
            $rules[] = Rule::unique('users', 'username');
        }

        return $rules;
    }
}

if (! function_exists('public_upload_url')) {
    /**
     * URL of a file stored on the public disk. Full URLs and empty values are returned as they are.
     */
    function public_upload_url(?string $path, ?string $fallback = null): ?string
    {
        if (blank($path)) {
            return $fallback;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.$path);
    }
}

if (! function_exists('allowed_image_extensions')) {
    /**
     * @return list<string>
     */
    function allowed_image_extensions(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp'];
    }
}

if (! function_exists('image_upload_rules')) {
    /**
     * Validation rules for an optional image upload: file name extension, real content type and size.
     *
     * @return list<string>
     */
    function image_upload_rules(int $maxKilobytes = 2048): array
    {
        $extensions = implode(',', allowed_image_extensions());

        return ['nullable', 'bail', 'file', "extensions:{$extensions}", 'image', "mimes:{$extensions}", "max:{$maxKilobytes}"];
    }
}

if (! function_exists('is_valid_ico_upload')) {
    /**
     * Whether the file content is a real ICO image.
     */
    function is_valid_ico_upload(UploadedFile $file): bool
    {
        $icoMimeTypes = ['image/vnd.microsoft.icon', 'image/x-icon', 'image/ico', 'image/icon'];

        if (! in_array($file->getMimeType(), $icoMimeTypes, true)) {
            return false;
        }

        $header = (string) file_get_contents($file->getRealPath(), false, null, 0, 22);

        if (strlen($header) < 22 || ! str_starts_with($header, "\x00\x00\x01\x00")) {
            return false;
        }

        $imageCount = unpack('v', $header, 4)[1];
        $imageSize = unpack('V', $header, 14)[1];
        $imageOffset = unpack('V', $header, 18)[1];

        return $imageCount > 0
            && $imageSize > 0
            && $imageOffset >= 6 + 16 * $imageCount
            && $imageOffset + $imageSize <= $file->getSize();
    }
}

if (! function_exists('favicon_upload_rules')) {
    /**
     * Validation rules for the favicon: the allowed images plus ICO.
     *
     * @return list<mixed>
     */
    function favicon_upload_rules(int $maxKilobytes = 1024): array
    {
        $extensions = implode(',', allowed_image_extensions());

        return ['nullable', 'bail', 'file', "extensions:{$extensions},ico", "max:{$maxKilobytes}", function (string $attribute, mixed $value, Closure $fail): void {
            $isValid = in_array($value->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)
                || (strtolower($value->getClientOriginalExtension()) === 'ico' && is_valid_ico_upload($value));

            if (! $isValid) {
                $fail('The :attribute field must be a file of type: '.implode(', ', allowed_image_extensions()).', ico.');
            }
        }];
    }
}

if (! function_exists('upload_htaccess_contents')) {
    /**
     * Apache rules that stop scripts from running inside an upload folder.
     */
    function upload_htaccess_contents(): string
    {
        return <<<'HTACCESS'
<FilesMatch "(?i)\.(php[0-9a-z]*|phtml|pht|phar|cgi|pl|py|sh|asp|aspx|jsp|exe)(\.|$)">
    Require all denied
</FilesMatch>
Options -Indexes -ExecCGI

HTACCESS;
    }
}

if (! function_exists('store_public_upload')) {
    /**
     * Store an image on the public disk under a random name, with the extension taken from its real content.
     *
     * @throws ValidationException When the file is not an allowed image.
     */
    function store_public_upload(UploadedFile $file, string $directory, bool $allowIco = false): string
    {
        $storedExtensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        $clientExtension = strtolower($file->getClientOriginalExtension());
        $storedExtension = $storedExtensions[(string) $file->getMimeType()] ?? null;

        if ($allowIco && $clientExtension === 'ico') {
            $storedExtension ??= is_valid_ico_upload($file) ? 'ico' : null;
        } elseif (! in_array($clientExtension, allowed_image_extensions(), true)) {
            $storedExtension = null;
        }

        if ($storedExtension === null) {
            throw ValidationException::withMessages(['file' => 'File type not allowed.']);
        }

        $disk = Storage::disk('public');
        $directory = trim($directory, '/');

        foreach (['.htaccess', $directory === '' ? '.htaccess' : "{$directory}/.htaccess"] as $htaccessPath) {
            if (! $disk->exists($htaccessPath) && ! $disk->put($htaccessPath, upload_htaccess_contents())) {
                throw new RuntimeException('Unable to protect the upload folder.');
            }
        }

        $path = $file->storeAs($directory, Str::random(40).'.'.$storedExtension, 'public');

        if ($path === false) {
            throw new RuntimeException('Unable to store the uploaded file.');
        }

        return $path;
    }
}

if (! function_exists('delete_public_upload')) {
    function delete_public_upload(?string $path): void
    {
        if (filled($path) && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}

if (! function_exists('send_mail')) {
    /**
     * Send an email using the settings stored in the mail_credentials table.
     *
     * Mail failures are logged and returned instead of thrown, so the calling code always continues.
     *
     * - Sent: ['status' => 1, 'error' => null]
     * - Mail turned off (mail_credentials.status = 0): ['status' => 0, 'error' => null]
     * - Failed: ['status' => 0, 'error' => 'the reason']
     *
     * @param  string|array<int, string>|null  $to
     * @param  array<string, mixed>  $data  Variables for the view. The name "message" is reserved by Laravel.
     * @return array{status: int, error: string|null}
     */
    function send_mail(string|array|null $to, string $subject, array $data = [], string $view = 'emails.common'): array
    {
        try {
            $credential = MailCredential::query()->orderByDesc('status')->first();

            if ($credential === null) {
                return ['status' => 0, 'error' => 'Mail settings are missing.'];
            }

            if ($credential->status !== 1) {
                return ['status' => 0, 'error' => null];
            }

            if (blank($to)) {
                return ['status' => 0, 'error' => 'Recipient email address is missing.'];
            }

            $mailer = Mail::build([
                'transport' => $credential->mail_mailer,
                'scheme' => strtolower((string) $credential->mail_encryption) === 'ssl' ? 'smtps' : null,
                'host' => $credential->mail_host,
                'port' => (int) $credential->mail_port,
                'username' => $credential->mail_username,
                'password' => $credential->mail_password,
                'timeout' => 15,
            ]);

            $mailer->alwaysFrom($credential->mail_from_address, $credential->mail_from_name);

            $mailer->send($view, ['subject' => $subject, ...$data], function ($message) use ($to, $subject): void {
                $message->to($to)->subject($subject);
            });

            return ['status' => 1, 'error' => null];
        } catch (Throwable $exception) {
            report($exception);

            return ['status' => 0, 'error' => $exception->getMessage()];
        }
    }
}
