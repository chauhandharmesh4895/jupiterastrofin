<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KpSetting;
use App\Models\Role;
use App\Models\User;
use App\Services\Kp\Astronomy;
use App\Services\Kp\KpInputResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private KpInputResolver $inputs) {}

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()
                ->where('role_id', Role::USER)
                ->with('kpSetting')
                ->latest()
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'defaultGoodHouses' => config('kp.default_good_houses'),
            'defaultBadHouses' => config('kp.default_bad_houses'),
            'houseOptions' => Astronomy::houseOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $phoneRules = phone_rules($request, 'phone');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:191'],
            'last_name' => ['nullable', 'string', 'max:191'],
            'username' => username_rules($request),
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'phone' => [...$phoneRules['phone'], Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'status' => ['required', Rule::in([User::STATUS_INACTIVE, User::STATUS_ACTIVE])],
            'valid_until' => ['nullable', 'date'],
            'good_houses' => ['nullable'],
            'bad_houses' => ['nullable'],
            'image' => image_upload_rules(),
        ]);

        if ($request->boolean('kp_houses_submitted')) {
            $houses = $this->resolveHouses($data['good_houses'] ?? [], $data['bad_houses'] ?? []);
            if ($houses['good'] === [] && $houses['bad'] === []) {
                throw ValidationException::withMessages([
                    'good_houses' => ['Select at least one good or bad house.'],
                ]);
            }
        } else {
            $houses = $this->resolveHouses($data['good_houses'] ?? null, $data['bad_houses'] ?? null);
        }

        $user = new User([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'username' => $data['username'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);
        $user->role_id = Role::USER;
        $user->status = (int) $data['status'];
        $user->valid_until = $data['valid_until'] ?? null;

        if ($request->hasFile('image')) {
            $user->image = store_public_upload($request->file('image'), 'images/users');
        }

        $user->save();

        KpSetting::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'good_houses' => $houses['good'],
                'bad_houses' => $houses['bad'],
            ],
        );

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user): View
    {
        $this->ensureManagedUser($user);
        $user->loadMissing('kpSetting');

        return view('admin.users.edit', [
            'user' => $user,
            'goodHouses' => $user->kpSetting?->good_houses ?? config('kp.default_good_houses'),
            'badHouses' => $user->kpSetting?->bad_houses ?? config('kp.default_bad_houses'),
            'houseOptions' => Astronomy::houseOptions(),
        ]);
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
            'valid_until' => ['nullable', 'date'],
            'good_houses' => ['nullable'],
            'bad_houses' => ['nullable'],
            'image' => image_upload_rules(),
        ]);

        $houses = null;
        if ($request->boolean('kp_houses_submitted')) {
            $houses = $this->resolveHouses($data['good_houses'] ?? [], $data['bad_houses'] ?? []);
            if ($houses['good'] === [] && $houses['bad'] === []) {
                throw ValidationException::withMessages([
                    'good_houses' => ['Select at least one good or bad house.'],
                ]);
            }
        } elseif ($request->exists('good_houses') || $request->exists('bad_houses')) {
            $houses = $this->resolveHouses(
                $data['good_houses'] ?? null,
                $data['bad_houses'] ?? null,
                $user->kpSetting?->good_houses ?? config('kp.default_good_houses'),
                $user->kpSetting?->bad_houses ?? config('kp.default_bad_houses'),
            );
        }

        $user->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'] ?? null,
            'email' => $data['email'],
            'username' => $request->exists('username') ? ($data['username'] ?? null) : $user->username,
            'phone' => $data['phone'] ?? null,
        ]);
        $user->status = (int) $data['status'];

        if ($request->exists('valid_until')) {
            $user->valid_until = $data['valid_until'] ?? null;
        }

        if ($user->status === User::STATUS_INACTIVE) {
            $user->access_token = null;
        }

        if ($request->hasFile('image')) {
            $user->image = store_public_upload($request->file('image'), 'images/users');
            delete_public_upload($user->getRawOriginal('image'));
        }

        $user->save();

        if ($houses !== null) {
            KpSetting::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'good_houses' => $houses['good'],
                    'bad_houses' => $houses['bad'],
                ],
            );
        }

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

    /**
     * @param  list<int>|null  $fallbackGood
     * @param  list<int>|null  $fallbackBad
     * @return array{good: list<int>, bad: list<int>}
     */
    private function resolveHouses(mixed $goodInput, mixed $badInput, ?array $fallbackGood = null, ?array $fallbackBad = null): array
    {
        $good = $goodInput !== null && $goodInput !== ''
            ? $this->inputs->parseHouses($goodInput, 'good_houses')
            : ($fallbackGood ?? config('kp.default_good_houses'));
        $bad = $badInput !== null && $badInput !== ''
            ? $this->inputs->parseHouses($badInput, 'bad_houses')
            : ($fallbackBad ?? config('kp.default_bad_houses'));

        $bad = array_values(array_filter($bad, fn (int $house): bool => ! in_array($house, $good, true)));

        return ['good' => array_values($good), 'bad' => array_values($bad)];
    }
}
