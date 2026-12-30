@extends('admin.layouts.app')

@section('title', 'Edit Profile')

@section('content')
    @php
        $fields = [
            ['first_name', 'First Name', 'text', 'user', true],
            ['last_name', 'Last Name', 'text', 'user', false],
            ['email', 'Email', 'email', 'mail', true],
            ['phone', 'Phone', 'text', 'phone', false],
        ];
    @endphp

    @include('admin.partials.page-title', ['title' => 'Edit Profile', 'parent' => 'Profile', 'parentUrl' => route('admin.profile')])

    <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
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
                            <p class="text-muted fs-sm mb-0">Update your name and contact details.</p>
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
                                        @include('admin.partials.phone-input', ['countryCode' => $admin->country_code, 'value' => old($field, $admin->phone), 'placeholder' => 'Enter Phone'])
                                    @else
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="ti ti-{{ $icon }}"></i></span>
                                            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $admin->{$field}) }}" class="form-control @error($field) is-invalid @enderror" placeholder="Enter {{ $label }}" @required($isRequired)>
                                        </div>
                                    @endif
                                    @error($field)
                                        <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>

                        <hr class="border-dashed my-4">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.profile') }}" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <i class="ti ti-device-floppy me-1"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 order-first order-xl-last">
                @include('admin.partials.profile-summary', ['profileUser' => $admin, 'canUploadPhoto' => true])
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
