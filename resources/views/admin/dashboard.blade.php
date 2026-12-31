@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Dashboard', 'currentOnly' => true])
@endsection

@section('content')
    @php
        $astroSignal = $todayAstro['signal'] ?? 'sideways';
        $astroBadge = $astroSignal === 'bullish' ? 'success' : ($astroSignal === 'bearish' ? 'danger' : 'warning');
        $panchakSignal = $todayPanchak['signal'] ?? 'sideways';
        $panchakBadge = $panchakSignal === 'bullish' ? 'success' : ($panchakSignal === 'bearish' ? 'danger' : 'secondary');
    @endphp

    <div class="row g-3">
        <div class="col-sm-6 col-xl-3 col-12">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Total Users</p>
                            <h3 class="mb-0">{{ $userCount }}</h3>
                            <small class="text-muted">{{ $activeUserCount }} active · {{ $inactiveUserCount }} inactive</small>
                        </div>
                        <div class="avatar-md bg-primary-subtle rounded">
                            <i class="ti ti-users fs-24 text-primary d-flex justify-content-center align-items-center h-100"></i>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-soft-primary">View Users</a>
                        <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary">+ Add User</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 col-12">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Subscription Validity</p>
                            <h3 class="mb-0 text-warning">{{ $expiringSoonCount }} <small class="fs-sm text-muted fw-normal">expiring (7d)</small></h3>
                            <small class="text-danger">{{ $expiredUserCount }} expired</small>
                        </div>
                        <div class="avatar-md bg-warning-subtle rounded">
                            <i class="ti ti-calendar-time fs-24 text-warning d-flex justify-content-center align-items-center h-100"></i>
                        </div>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-soft-warning mt-3">Manage Validity</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 col-12">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Active Locations</p>
                            <h3 class="mb-0">{{ number_format($activeCities) }} <small class="fs-sm text-muted fw-normal">cities</small></h3>
                            <small class="text-muted">{{ number_format($activeCountries) }} countries · {{ number_format($activeStates) }} states</small>
                        </div>
                        <div class="avatar-md bg-success-subtle rounded">
                            <i class="ti ti-map-pin fs-24 text-success d-flex justify-content-center align-items-center h-100"></i>
                        </div>
                    </div>
                    <a href="{{ route('admin.locations.cities.index') }}" class="btn btn-sm btn-soft-success mt-3">Manage Cities</a>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3 col-12">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Today Astro ({{ $todayDate }})</p>
                            <h3 class="mb-0">
                                <span class="badge bg-{{ $astroBadge }}-subtle text-{{ $astroBadge }} text-capitalize">{{ $astroSignal }}</span>
                                <small class="fs-sm text-muted fw-normal">({{ $todayAstro['score'] > 0 ? '+' : '' }}{{ $todayAstro['score'] }})</small>
                            </h3>
                            <small class="text-muted">
                                @if ($todayPanchak['active'])
                                    Panchak: <span class="text-{{ $panchakBadge }} fw-semibold">{{ ucfirst($panchakSignal) }} ({{ $todayPanchak['sign'] }})</span>
                                @else
                                    No Panchak today · {{ $todayPanchak['moon_sign'] }}
                                @endif
                            </small>
                        </div>
                        <div class="avatar-md bg-info-subtle rounded">
                            <i class="ti ti-zodiac-aquarius fs-24 text-info d-flex justify-content-center align-items-center h-100"></i>
                        </div>
                    </div>
                    <a href="{{ route('admin.astro.preview') }}" class="btn btn-sm btn-soft-info mt-3">Open Astro Simulator</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0"><i class="ti ti-clock-check me-1 text-primary"></i> Recent User Logins</h4>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-soft-primary">All Users</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>User</th>
                                    <th>Status</th>
                                    <th>Validity</th>
                                    <th>Last Login</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentUsers as $recentUser)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.users.edit', $recentUser) }}" class="fw-semibold text-reset">
                                                {{ trim($recentUser->first_name.' '.$recentUser->last_name) }}
                                            </a>
                                            <div class="text-muted fs-xs">{{ $recentUser->username ?: $recentUser->email }}</div>
                                        </td>
                                        <td>
                                            @if ($recentUser->isActive())
                                                <span class="badge bg-success-subtle text-success">Active</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($recentUser->valid_until === null)
                                                <span class="badge bg-info-subtle text-info">Unlimited</span>
                                            @elseif ($recentUser->isExpired())
                                                <span class="badge bg-danger-subtle text-danger">Expired</span>
                                            @else
                                                <span>{{ $recentUser->valid_until->format('M d, Y') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $recentUser->last_login?->format('M d, Y h:i A') ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No user logins recorded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h4 class="card-title mb-0"><i class="ti ti-alert-triangle me-1 text-warning"></i> Validity Watchlist</h4>
                    <form method="POST" action="{{ route('admin.astro.cache-clear') }}" class="d-inline" onsubmit="return confirm('Clear cached monthly Panchak, Gochar, and Book Badhu calculations?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-soft-secondary">
                            <i class="ti ti-refresh me-1"></i> Clear Astro Cache
                        </button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>User</th>
                                    <th>Valid Until</th>
                                    <th>State</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($expiringUsers as $expiringUser)
                                    @php($daysLeft = $expiringUser->remainingValidityDays())
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ trim($expiringUser->first_name.' '.$expiringUser->last_name) }}</div>
                                            <div class="text-muted fs-xs">{{ $expiringUser->email }}</div>
                                        </td>
                                        <td>{{ $expiringUser->valid_until?->format('M d, Y') }}</td>
                                        <td>
                                            @if ($expiringUser->isExpired())
                                                <span class="badge bg-danger-subtle text-danger">Expired</span>
                                            @elseif ($daysLeft !== null && $daysLeft <= 7)
                                                <span class="badge bg-warning-subtle text-warning">{{ $daysLeft }} day(s) left</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success">{{ $daysLeft }} day(s) left</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.users.edit', $expiringUser) }}" class="btn btn-sm btn-soft-primary">Extend</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No users with expiring validity dates.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
