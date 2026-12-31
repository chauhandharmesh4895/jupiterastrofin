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
        $request->validate(login_rules($request));

        $user = User::query()
            ->whereLogin(login_identifier($request))
            ->where('role_id', Role::USER)
            ->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return api_error(__('auth.failed'));
        }

        if (! $user->isActive()) {
            return api_error('Your account is inactive.');
        }

        if ($user->isExpired()) {
            return api_error('Your validity has expired. Please contact support.');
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
