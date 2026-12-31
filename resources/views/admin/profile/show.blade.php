@extends('admin.layouts.app')

@section('title', 'Profile')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Profile'])
@endsection

@section('content')
    @php
        $sections = [
            [
                'title' => 'Personal Information',
                'subtitle' => 'Your basic contact details.',
                'icon' => 'user',
                'color' => 'primary',
                'details' => [
                    ['First Name', $admin->first_name, 'user'],
                    ['Last Name', $admin->last_name, 'user'],
                    ['Username', $admin->username, 'at'],
                    ['Email', $admin->email, 'mail'],
                    ['Phone', $admin->phone, 'phone'],
                ],
            ],
            [
                'title' => 'Account Details',
                'subtitle' => 'Your role and recent activity.',
                'icon' => 'shield-check',
                'color' => 'success',
                'details' => [
                    ['Role', $admin->role?->name, 'shield-check'],
                    ['Member Since', $admin->created_at?->format('M d, Y'), 'calendar'],
                    ['Last Login', $admin->last_login?->format('M d, Y h:i A'), 'clock'],
                ],
            ],
        ];
    @endphp

    <div class="row">
        <div class="col-xl-8">
            @foreach ($sections as $section)
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-start gap-2">
                        <span class="avatar-sm rounded bg-{{ $section['color'] }}-subtle text-{{ $section['color'] }} d-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="ti ti-{{ $section['icon'] }} fs-lg"></i>
                        </span>
                        <div class="flex-grow-1">
                            <h4 class="card-title mb-0">{{ $section['title'] }}</h4>
                            <p class="text-muted fs-sm mb-0">{{ $section['subtitle'] }}</p>
                        </div>
                        @if ($loop->first)
                            <a href="{{ route('admin.profile.edit') }}" class="btn btn-sm btn-soft-primary text-nowrap">
                                <i class="ti ti-edit me-1"></i> Edit
                            </a>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            @foreach ($section['details'] as [$label, $value, $icon])
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center gap-3 border rounded p-3 h-100">
                                        <span class="avatar-sm rounded bg-light d-inline-flex align-items-center justify-content-center flex-shrink-0">
                                            <i class="ti ti-{{ $icon }} fs-lg text-muted"></i>
                                        </span>
                                        <div style="min-width: 0;">
                                            <p class="text-muted fs-sm mb-0">{{ $label }}</p>
                                            <p class="fw-semibold text-break mb-0">{{ $value ?: '-' }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="col-xl-4 order-first order-xl-last">
            @include('admin.partials.profile-summary', ['profileUser' => $admin])
        </div>
    </div>
@endsection
