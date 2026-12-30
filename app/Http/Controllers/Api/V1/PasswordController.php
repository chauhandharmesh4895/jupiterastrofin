<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class PasswordController extends Controller
{
    public function forgot(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()
            ->where('email', $request->string('email')->toString())
            ->where('role_id', Role::USER)
            ->where('status', User::STATUS_ACTIVE)
            ->first();

        if ($user !== null) {
            $token = Password::broker()->createToken($user);

            $mail = send_mail($user->email, 'Reset Password - '.site_title(), [
                'body' => "Hello {$user->first_name},\n\nYour password reset code is:\n\n{$token}\n\nIt expires in ".config('auth.passwords.users.expire').' minutes.',
            ]);

            if ($mail['error'] !== null) {
                return api_error('The reset email could not be sent.');
            }

            if ($mail['status'] === 0) {
                return api_error('Mail is turned off, so the reset code was not sent.');
            }
        }

        return api_success('If that email is registered, a reset code has been sent.');
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()
            ->where('email', $request->string('email')->toString())
            ->where('role_id', Role::USER)
            ->where('status', User::STATUS_ACTIVE)
            ->first();

        if ($user === null) {
            return api_error('This password reset code is invalid or has expired.');
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $resetUser, string $password) use ($user): void {
                if ($resetUser->id !== $user->id) {
                    return;
                }

                $resetUser->forceFill([
                    'password' => $password,
                    'access_token' => null,
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return api_error(__($status));
        }

        return api_success('Password reset successfully.');
    }

    public function change(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($request->string('current_password')->toString(), $user->password)) {
            return api_error('Current password is incorrect.');
        }

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        return api_success('Password updated successfully.');
    }
}
