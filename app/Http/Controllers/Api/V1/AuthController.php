<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Sign in an account with the User role and issue a new token, which replaces any earlier one.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->where('role_id', Role::USER)->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return api_error(__('auth.failed'));
        }

        if (! $user->isActive()) {
            return api_error('Your account is inactive.');
        }

        $token = Str::random(60);

        $user->forceFill([
            'access_token' => hash('sha256', $token),
            'last_login' => now(),
        ])->save();

        return api_success('Login Success!', [
            ...(new UserResource($user))->resolve($request),
            'access_token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->forceFill(['access_token' => null])->save();

        return api_success('Logged out successfully.');
    }
}
