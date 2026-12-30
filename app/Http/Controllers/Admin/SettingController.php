<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BasicSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'setting' => BasicSetting::query()->first() ?? new BasicSetting,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = BasicSetting::query()->first() ?? new BasicSetting;

        $data = $request->validate([
            'website_title' => ['required', 'string', 'max:191'],
            'website_short_title' => ['required', 'string', 'max:191'],
            'tag' => ['nullable', 'string', 'max:191'],
            'keyword' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'email_address' => ['required', 'email', 'max:191'],
            ...phone_rules($request, 'contact_number', $setting->country_code),
            'address' => ['nullable', 'string'],
            'footer_content' => ['required', 'string'],
            'facebook_url' => ['nullable', 'url', 'max:191'],
            'instagram_url' => ['nullable', 'url', 'max:191'],
            'youtube_url' => ['nullable', 'url', 'max:191'],
            'twitter_url' => ['nullable', 'url', 'max:191'],
            'linkedin_url' => ['nullable', 'url', 'max:191'],
            'reddit_url' => ['nullable', 'url'],
            'pinterest_url' => ['nullable', 'url'],
            'logo' => image_upload_rules(),
            'dark_logo' => image_upload_rules(),
            'small_logo' => image_upload_rules(),
            'favicon' => favicon_upload_rules(),
        ]);

        if (blank($data['contact_number'] ?? null)) {
            $data['country_code'] = null;
        }

        $setting->fill(collect($data)->except(['logo', 'dark_logo', 'small_logo', 'favicon'])->all());

        foreach (['logo', 'dark_logo', 'small_logo', 'favicon'] as $field) {
            if ($request->hasFile($field)) {
                $setting->{$field} = store_public_upload($request->file($field), 'images/settings', $field === 'favicon');
                delete_public_upload($setting->getRawOriginal($field));
            }
        }

        $setting->save();
        clear_site_setting();

        return back()->with('success', 'Site setting updated successfully.');
    }
}
