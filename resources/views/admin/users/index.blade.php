@extends('admin.layouts.app')

@section('title', 'Users')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Users'])
@endsection

@section('content')
    @php
        $totalUsers = $users->count();
        $activeUsers = $users->filter(fn ($user) => $user->isActive())->count();
        $expiredUsers = $users->filter(fn ($user) => $user->isExpired())->count();
        $stats = [
            ['Total Users', $totalUsers, 'users', 'primary'],
            ['Active Users', $activeUsers, 'user-check', 'success'],
            ['Inactive Users', $totalUsers - $activeUsers, 'user-off', 'danger'],
            ['Expired Validity', $expiredUsers, 'calendar-x', 'warning'],
        ];
    @endphp

    <div class="row g-2 g-md-3">
        @foreach ($stats as [$label, $count, $icon, $color])
            <div class="col-6 col-md-3">
                <div class="card">
                    <div class="card-body d-flex align-items-center gap-3 p-2 p-md-3">
                        <span class="avatar-md rounded bg-{{ $color }}-subtle text-{{ $color }} d-none d-md-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="ti ti-{{ $icon }} fs-xxl"></i>
                        </span>
                        <div>
                            <p class="text-muted mb-0">{{ $label }}</p>
                            <h3 class="mb-0 fw-semibold">{{ $count }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h4 class="card-title mb-0">Registered Users</h4>
                <span class="badge bg-primary-subtle text-primary">{{ $totalUsers }} Total</span>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm fw-semibold">
                <i class="ti ti-user-plus me-1"></i> Add User
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table data-tables="export-data" data-empty="No users found." class="table table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">Sr No.</th>
                            <th class="no-export" style="width: 60px;">Photo</th>
                            <th data-priority="1">First Name</th>
                            <th>Last Name</th>
                            <th>Username</th>
                            <th data-priority="2">Email</th>
                            <th>Phone</th>
                            <th data-priority="3">Status</th>
                            <th>Validity</th>
                            <th>KP Houses</th>
                            <th>Last Login</th>
                            <th>Registered</th>
                            <th class="no-export" data-priority="1" style="width: 180px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $key => $user)
                            @php
                                $daysLeft = $user->remainingValidityDays();
                                $good = $user->kpSetting?->good_houses;
                                $bad = $user->kpSetting?->bad_houses;
                            @endphp
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>
                                    <img src="{{ public_upload_url($user->image, asset('assets/admin/images/users/user-1.jpg')) }}" alt="{{ $user->first_name }}" class="rounded-circle" width="40" height="40" style="object-fit: cover;">
                                </td>
                                <td>{{ $user->first_name }}</td>
                                <td>{{ $user->last_name }}</td>
                                <td>{{ $user->username ?: '-' }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->phone ?: '-' }}</td>
                                <td>
                                    @if ($user->isActive())
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">Inactive</span>
                                    @endif
                                </td>
                                <td data-order="{{ $user->valid_until?->timestamp ?? 9999999999 }}">
                                    @if ($user->valid_until === null)
                                        <span class="badge bg-info-subtle text-info">Unlimited</span>
                                    @elseif ($user->isExpired())
                                        <span class="badge bg-danger-subtle text-danger">Expired ({{ $user->valid_until->format('M d, Y') }})</span>
                                    @elseif ($daysLeft <= 7)
                                        <span class="badge bg-warning-subtle text-warning">{{ $user->valid_until->format('M d, Y') }} ({{ $daysLeft }}d)</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">{{ $user->valid_until->format('M d, Y') }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($good !== null || $bad !== null)
                                        <small class="text-success fw-semibold d-block">Good: {{ implode(', ', \App\Services\Kp\Astronomy::formatHouses($good ?? config('kp.default_good_houses'))) }}</small>
                                        <small class="text-danger fw-semibold d-block">Bad: {{ implode(', ', \App\Services\Kp\Astronomy::formatHouses($bad ?? config('kp.default_bad_houses'))) }}</small>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">Default ({{ implode(', ', \App\Services\Kp\Astronomy::formatHouses(config('kp.default_good_houses'))) }})</span>
                                    @endif
                                </td>
                                <td data-order="{{ $user->last_login?->timestamp ?? 0 }}">{{ $user->last_login?->format('M d, Y h:i A') ?? '-' }}</td>
                                <td data-order="{{ $user->created_at?->timestamp ?? 0 }}">{{ $user->created_at?->format('M d, Y') ?? '-' }}</td>
                                <td>
                                    <div class="d-flex gap-1 admin-table-actions">
                                        <form method="POST" action="{{ route('admin.users.status', $user) }}" class="d-inline" onsubmit="return confirm('Change status for this user?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-soft-warning" data-bs-toggle="tooltip" data-bs-placement="top" title="Toggle Status">
                                                <i class="ti ti-toggle-left"></i>
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.users.password.edit', $user) }}" class="btn btn-sm btn-soft-info" data-bs-toggle="tooltip" data-bs-placement="top" title="Change Password">
                                            <i class="ti ti-lock"></i>
                                        </a>
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-soft-primary" data-bs-toggle="tooltip" data-bs-placement="top" title="Edit">
                                            <i class="ti ti-edit"></i>
                                        </a>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-soft-danger" data-bs-toggle="tooltip" data-bs-placement="top" title="Delete">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @include('admin.partials.datatables')
@endsection
