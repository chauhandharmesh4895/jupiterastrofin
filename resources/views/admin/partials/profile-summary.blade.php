@php
    $summaryImage = public_upload_url($profileUser->image, asset('assets/admin/images/users/user-1.jpg'));
    $summaryName = trim($profileUser->first_name.' '.$profileUser->last_name);
    $isManagedUser ??= false;
    $summaryLinks = $isManagedUser ? [
        ['admin.users.index', 'All Users', 'users', []],
        ['admin.users.edit', 'Edit User', 'user-edit', $profileUser],
        ['admin.users.password.edit', 'Change Password', 'lock', $profileUser],
    ] : [
        ['admin.profile', 'My Profile', 'user', []],
        ['admin.profile.edit', 'Edit Profile', 'user-edit', []],
        ['admin.password.edit', 'Change Password', 'lock', []],
    ];
@endphp

<div class="card overflow-hidden">
    <div style="height: 110px; background: url('{{ asset('assets/admin/images/profile-bg.jpg') }}') center / cover;"></div>
    <div class="card-body text-center pt-0">
        <img id="profile-photo-preview" src="{{ $summaryImage }}" alt="{{ $summaryName }}" class="rounded-circle border border-4 shadow-sm" width="120" height="120" style="object-fit: cover; margin-top: -60px; border-color: var(--theme-secondary-bg, #fff) !important;">
        <h4 class="mt-3 mb-1">{{ $summaryName }}</h4>
        <p class="text-muted text-break mb-2">{{ $profileUser->email }}</p>
        <div class="d-flex justify-content-center gap-2">
            @if ($profileUser->role)
                <span class="badge bg-primary-subtle text-primary">{{ $profileUser->role->name }}</span>
            @endif
            @if ($profileUser->isActive())
                <span class="badge bg-success-subtle text-success">Active</span>
            @else
                <span class="badge bg-danger-subtle text-danger">Inactive</span>
            @endif
        </div>

        @if ($isManagedUser)
            <hr class="border-dashed my-3">
            <div class="d-flex justify-content-between gap-2 fs-sm mb-1">
                <span class="text-muted">Validity</span>
                <span class="fw-semibold">
                    @if ($profileUser->valid_until === null)
                        Unlimited
                    @elseif ($profileUser->isExpired())
                        <span class="text-danger">Expired ({{ $profileUser->valid_until->format('M d, Y') }})</span>
                    @else
                        <span class="text-success">{{ $profileUser->valid_until->format('M d, Y') }}</span>
                    @endif
                </span>
            </div>
            <div class="d-flex justify-content-between gap-2 fs-sm mb-1">
                <span class="text-muted">Member Since</span>
                <span class="fw-semibold">{{ $profileUser->created_at?->format('M d, Y') ?: '-' }}</span>
            </div>
            <div class="d-flex justify-content-between gap-2 fs-sm mb-1">
                <span class="text-muted">Last Login</span>
                <span class="fw-semibold">{{ $profileUser->last_login?->format('M d, Y h:i A') ?: '-' }}</span>
            </div>
            <div class="text-start fs-sm mt-2 pt-2 border-top border-dashed">
                <div class="text-muted mb-1">Good Houses: <span class="text-success fw-semibold">{{ implode(', ', \App\Services\Kp\Astronomy::formatHouses($profileUser->kpSetting?->good_houses ?? config('kp.default_good_houses'))) }}</span></div>
                <div class="text-muted">Bad Houses: <span class="text-danger fw-semibold">{{ implode(', ', \App\Services\Kp\Astronomy::formatHouses($profileUser->kpSetting?->bad_houses ?? config('kp.default_bad_houses'))) }}</span></div>
            </div>
        @endif

        @if ($canUploadPhoto ?? false)
            <hr class="border-dashed my-3">
            <input type="file" id="image" name="image" class="visually-hidden" accept=".jpg,.jpeg,.png,.webp">
            <label for="image" class="btn btn-sm btn-soft-primary mb-0">
                <i class="ti ti-camera me-1"></i> Change Photo
            </label>
            <div class="form-text">JPG, PNG or WEBP, up to 2 MB.</div>
            @error('image')
                <div class="text-danger fs-sm mt-1">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h4 class="card-title mb-0">Account</h4>
    </div>
    <div class="card-body d-grid gap-2">
        @foreach ($summaryLinks as [$routeName, $label, $icon, $routeParameters])
            <a href="{{ route($routeName, $routeParameters) }}" class="btn text-start {{ request()->routeIs($routeName) ? 'btn-primary' : 'btn-light' }}">
                <i class="ti ti-{{ $icon }} me-2"></i>{{ $label }}
            </a>
        @endforeach
    </div>
</div>
