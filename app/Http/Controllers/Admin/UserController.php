<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->where('role_id', Role::USER)->latest()->get(),
        ]);
    }

    public function edit(User $user): View
    {
        $this->ensureManagedUser($user);

        return view('admin.users.edit', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureManagedUser($user);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:191'],
            'last_name' => ['nullable', 'string', 'max:191'],
            'username' => username_rules($request, $user->id),
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user->id)],
            ...phone_rules($request, 'phone', $user->id),
            'status' => ['required', Rule::in([User::STATUS_INACTIVE, User::STATUS_ACTIVE])],
            'image' => image_upload_rules(),
        ]);

        $user->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'],
            'username' => $request->exists('username') ? ($data['username'] ?? null) : $user->username,
            'phone' => $data['phone'] ?? null,
        ]);
        $user->status = (int) $data['status'];

        if ($user->status === User::STATUS_INACTIVE) {
            $user->access_token = null;
        }

        if ($request->hasFile('image')) {
            $user->image = store_public_upload($request->file('image'), 'images/users');
            delete_public_upload($user->getRawOriginal('image'));
        }

        $user->save();

        return redirect()->route('admin.users.edit', $user)->with('success', 'User updated successfully.');
    }

    public function editPassword(User $user): View
    {
        $this->ensureManagedUser($user);

        return view('admin.users.change-password', ['user' => $user]);
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureManagedUser($user);

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->forceFill([
            'password' => $request->string('password')->toString(),
            'access_token' => null,
        ])->save();

        return redirect()->route('admin.users.password.edit', $user)->with('success', 'Password updated successfully.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $this->ensureManagedUser($user);

        $user->status = $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;

        if (! $user->isActive()) {
            $user->access_token = null;
        }

        $user->save();

        return back()->with('success', 'User status updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureManagedUser($user);

        delete_public_upload($user->getRawOriginal('image'));
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    private function ensureManagedUser(User $user): void
    {
        abort_unless($user->role_id === Role::USER, 404);
    }
}
