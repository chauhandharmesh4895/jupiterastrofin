@extends('admin.layouts.app')

@section('title', 'Edit User')

@section('content')
    @php
        $fields = [
            ['first_name', 'First Name', 'text', 'user', true],
            ['last_name', 'Last Name', 'text', 'user', false],
            ['email', 'Email', 'email', 'mail', true],
            ['phone', 'Phone', 'text', 'phone', false],
        ];
        $selectedStatus = (int) old('status', $user->status);
    @endphp

    @include('admin.partials.page-title', ['title' => 'Edit User', 'parent' => 'Users', 'parentUrl' => route('admin.users.index')])

    <form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-start gap-2">
                        <span class="avatar-sm rounded bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="ti ti-user-edit fs-lg"></i>
                        </span>
                        <div>
                            <h4 class="card-title mb-0">Personal Information</h4>
                            <p class="text-muted fs-sm mb-0">Update this user's name and contact details.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            @foreach ($fields as [$field, $label, $type, $icon, $isRequired])
                                <div class="col-md-6">
                                    <label for="{{ $field }}" class="form-label">
                                        {{ $label }}
                                        @if ($isRequired)
                                            <span class="text-danger">*</span>
                                        @endif
                                    </label>
                                    @if ($field === 'phone')
                                        @include('admin.partials.phone-input', ['countryCode' => $user->country_code, 'value' => old($field, $user->phone), 'placeholder' => 'Enter Phone'])
                                    @else
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="ti ti-{{ $icon }}"></i></span>
                                            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->{$field}) }}" class="form-control @error($field) is-invalid @enderror" placeholder="Enter {{ $label }}" @required($isRequired)>
                                        </div>
                                    @endif
                                    @error($field)
                                        <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>

                        <hr class="border-dashed my-4">

                        <h5 class="mb-3"><i class="ti ti-shield-check me-1 text-primary"></i> Account Status</h5>
                        <div class="d-flex align-items-center justify-content-between gap-3 border rounded p-3">
                            <label for="user_status" class="mb-0" style="cursor: pointer;">
                                <span class="d-block fw-semibold">Active Account</span>
                                <span class="d-block text-muted fs-sm">Turn off to sign this user out and block access.</span>
                            </label>
                            <div class="form-check form-switch fs-xl mb-0">
                                <input type="hidden" name="status" value="0">
                                <input type="checkbox" role="switch" id="user_status" name="status" value="1" class="form-check-input" @checked($selectedStatus === 1)>
                            </div>
                        </div>
                        @error('status')
                            <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                        @enderror

                        <hr class="border-dashed my-4">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <i class="ti ti-device-floppy me-1"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 order-first order-xl-last">
                @include('admin.partials.profile-summary', ['profileUser' => $user, 'canUploadPhoto' => true, 'isManagedUser' => true])
            </div>
        </div>
    </form>
@endsection

@push('styles')
    <style>
        #image:focus-visible + label {
            outline: 2px solid var(--theme-primary);
        }
    </style>
@endpush

@push('scripts')
    <script>
        (function () {
            const input = document.getElementById('image');
            const preview = document.getElementById('profile-photo-preview');
            const originalSource = preview.src;

            input.addEventListener('change', function () {
                preview.src = input.files[0] ? URL.createObjectURL(input.files[0]) : originalSource;
            });
        })();
    </script>
@endpush
