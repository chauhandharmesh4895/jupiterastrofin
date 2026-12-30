<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token): View|RedirectResponse
    {
        $admin = $this->adminForReset($request->string('email')->toString());

        if ($admin === null || ! Password::broker()->tokenExists($admin, $token)) {
            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'This password reset link is invalid or has expired.']);
        }

        return view('admin.auth.reset-password', [
            'token' => $token,
            'email' => $admin->email,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $admin = $this->adminForReset($request->string('email')->toString());

        if ($admin === null) {
            return back()->withErrors(['email' => 'This password reset link is invalid or has expired.']);
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($admin): void {
                if ($user->id !== $admin->id) {
                    return;
                }

                $user->forceFill([
                    'password' => $password,
                    'remember_token' => null,
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)]);
        }

        return redirect()->route('admin.login')->with('success', 'Password reset successfully. You can now log in.');
    }

    private function adminForReset(string $email): ?User
    {
        return User::query()
            ->where('email', $email)
            ->whereIn('role_id', [Role::SUPER_ADMIN, Role::ADMIN])
            ->where('status', User::STATUS_ACTIVE)
            ->first();
    }
}
