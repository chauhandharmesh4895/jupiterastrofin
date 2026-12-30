<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('admin.profile.show', ['admin' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['admin' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $admin = $request->user();

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:191'],
            'last_name' => ['nullable', 'string', 'max:191'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($admin->id)],
            ...phone_rules($request, 'phone', $admin->country_code, $admin->id),
            'image' => image_upload_rules(),
        ]);

        $admin->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'],
            'country_code' => filled($data['phone'] ?? null) ? $data['country_code'] : null,
            'phone' => $data['phone'] ?? null,
        ]);

        if ($request->hasFile('image')) {
            $admin->image = store_public_upload($request->file('image'), 'images/users');
            delete_public_upload($admin->getRawOriginal('image'));
        }

        $admin->save();

        return redirect()->route('admin.profile')->with('success', 'Profile updated successfully.');
    }

    public function editPassword(): View
    {
        return view('admin.profile.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $admin = $request->user();

        if (! Hash::check($request->string('current_password')->toString(), $admin->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $admin->forceFill(['password' => $request->string('password')->toString()])->save();

        return back()->with('success', 'Password updated successfully.');
    }
}
