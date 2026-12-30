<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $admin = User::query()
            ->where('email', $request->string('email')->toString())
            ->whereIn('role_id', [Role::SUPER_ADMIN, Role::ADMIN])
            ->where('status', User::STATUS_ACTIVE)
            ->first();

        if ($admin !== null) {
            $token = Password::broker()->createToken($admin);
            $resetUrl = route('admin.password.reset', ['token' => $token, 'email' => $admin->email]);

            $mail = send_mail($admin->email, 'Reset Password - '.site_title(), [
                'body' => "Hello {$admin->first_name},\n\nUse this link to reset your admin password. It expires in ".config('auth.passwords.users.expire')." minutes.\n\n{$resetUrl}",
            ]);

            if ($mail['error'] !== null) {
                return back()->withInput()->with('error', 'The reset email could not be sent: '.$mail['error']);
            }

            if ($mail['status'] === 0) {
                return back()->withInput()->with('error', 'Mail is turned off, so the reset link was not sent. Turn on mail credentials and try again.');
            }
        }

        return back()->with('success', 'If that email belongs to an active admin, a reset link has been sent.');
    }
}
