<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return api_success('Profile fetched successfully.', new UserResource($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:191'],
            'last_name' => ['nullable', 'string', 'max:191'],
            'username' => username_rules($request, $user->id),
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user->id)],
            ...phone_rules($request, 'phone', $user->id),
            'image' => image_upload_rules(),
        ]);

        $user->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'],
            'username' => $request->exists('username') ? ($data['username'] ?? null) : $user->username,
            'phone' => $data['phone'] ?? null,
        ]);

        if ($request->hasFile('image')) {
            $user->image = store_public_upload($request->file('image'), 'images/users');
            delete_public_upload($user->getRawOriginal('image'));
        }

        $user->save();

        return api_success('Profile updated successfully.', new UserResource($user));
    }
}
