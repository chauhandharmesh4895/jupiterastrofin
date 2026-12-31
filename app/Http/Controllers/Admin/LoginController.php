<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(login_rules($request));

        $admin = User::query()
            ->whereLogin(login_identifier($request))
            ->whereIn('role_id', [Role::SUPER_ADMIN, Role::ADMIN])
            ->where('status', User::STATUS_ACTIVE)
            ->first();

        if ($admin === null || ! Hash::check($request->string('password')->toString(), $admin->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        Auth::guard('web')->login($admin, $request->boolean('remember'));

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login' => now()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
