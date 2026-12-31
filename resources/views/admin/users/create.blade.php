@extends('admin.layouts.app')

@section('title', 'Add User')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Add User', 'parent' => 'Users', 'parentUrl' => route('admin.users.index')])
@endsection

@section('content')
    @php
        $fields = [
            ['first_name', 'First Name', 'text', 'user', true],
            ['last_name', 'Last Name', 'text', 'user', false],
            ['username', 'Username', 'text', 'at', false],
            ['email', 'Email', 'email', 'mail', true],
            ['phone', 'Phone', 'text', 'phone', false],
        ];
        $selectedGood = array_map('intval', (array) old('good_houses', $defaultGoodHouses));
        $selectedBad = array_map('intval', (array) old('bad_houses', $defaultBadHouses));
        $defaultGoodLabels = implode(', ', \App\Services\Kp\Astronomy::formatHouses($defaultGoodHouses));
        $defaultBadLabels = implode(', ', \App\Services\Kp\Astronomy::formatHouses($defaultBadHouses));
    @endphp

    <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="kp_houses_submitted" value="1">

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-start gap-2">
                        <span class="avatar-sm rounded bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="ti ti-user-plus fs-lg"></i>
                        </span>
                        <div>
                            <h4 class="card-title mb-0">New User Account</h4>
                            <p class="text-muted fs-sm mb-0">Create a mobile app user with credentials, validity, and KP house settings.</p>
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
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="ti ti-{{ $icon }}"></i></span>
                                        <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" class="form-control @error($field) is-invalid @enderror" placeholder="Enter {{ $label }}" @required($isRequired)>
                                    </div>
                                    @error($field)
                                        <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach

                            <div class="col-md-6">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-key"></i></span>
                                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Min 8 characters" minlength="8" required>
                                </div>
                                @error('password')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-lock-check"></i></span>
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Confirm password" minlength="8" required>
                                </div>
                            </div>
                        </div>

                        <hr class="border-dashed my-4">

                        <h5 class="mb-3"><i class="ti ti-calendar-check me-1 text-primary"></i> Subscription Validity</h5>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-6">
                                <label for="valid_until" class="form-label">Valid Until Date</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                                    <input type="date" id="valid_until" name="valid_until" value="{{ old('valid_until') }}" class="form-control @error('valid_until') is-invalid @enderror">
                                </div>
                                <div class="form-text">Leave blank for unlimited access.</div>
                                @error('valid_until')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-soft-primary" data-validity-days="30">+30 Days</button>
                                    <button type="button" class="btn btn-sm btn-soft-primary" data-validity-days="90">+90 Days</button>
                                    <button type="button" class="btn btn-sm btn-soft-success" data-validity-days="365">+1 Year</button>
                                    <button type="button" class="btn btn-sm btn-soft-secondary" data-validity-days="clear">Unlimited</button>
                                </div>
                            </div>
                        </div>

                        <hr class="border-dashed my-4">

                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                            <h5 class="mb-0"><i class="ti ti-planet me-1 text-primary"></i> KP Houses Settings</h5>
                            <button type="button" class="btn btn-sm btn-soft-secondary" id="reset-default-houses">
                                Reset Default
                            </button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="good_houses" class="form-label">Good Houses (Bullish / Profit)</label>
                                <select id="good_houses" name="good_houses[]" class="form-select @error('good_houses') is-invalid @enderror" data-toggle="select2" data-placeholder="Select Good Houses" multiple>
                                    @foreach ($houseOptions as $option)
                                        <option value="{{ $option['value'] }}" @selected(in_array($option['value'], $selectedGood, true))>{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Default: {{ $defaultGoodLabels }}</div>
                                @error('good_houses')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="bad_houses" class="form-label">Bad Houses (Bearish / Loss)</label>
                                <select id="bad_houses" name="bad_houses[]" class="form-select @error('bad_houses') is-invalid @enderror" data-toggle="select2" data-placeholder="Select Bad Houses" multiple>
                                    @foreach ($houseOptions as $option)
                                        <option value="{{ $option['value'] }}" @selected(in_array($option['value'], $selectedBad, true))>{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Default: {{ $defaultBadLabels }}</div>
                                @error('bad_houses')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="border-dashed my-4">

                        <h5 class="mb-3"><i class="ti ti-shield-check me-1 text-primary"></i> Account Status</h5>
                        <div class="d-flex align-items-center justify-content-between gap-3 border rounded p-3">
                            <label for="user_status" class="mb-0" style="cursor: pointer;">
                                <span class="d-block fw-semibold">Active Account</span>
                                <span class="d-block text-muted fs-sm">Turn off to prevent immediate login.</span>
                            </label>
                            <div class="form-check form-switch fs-xl mb-0">
                                <input type="hidden" name="status" value="0">
                                <input type="checkbox" role="switch" id="user_status" name="status" value="1" class="form-check-input" @checked((int) old('status', 1) === 1)>
                            </div>
                        </div>

                        <hr class="border-dashed my-4">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <i class="ti ti-user-plus me-1"></i> Create User
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 order-first order-xl-last">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">Profile Photo</h4>
                    </div>
                    <div class="card-body text-center">
                        <img id="profile-photo-preview" src="{{ asset('assets/admin/images/users/user-1.jpg') }}" alt="User preview" class="rounded-circle border border-3 mb-3" width="120" height="120" style="object-fit: cover;">
                        <div>
                            <input type="file" id="image" name="image" class="visually-hidden" accept=".jpg,.jpeg,.png,.webp">
                            <label for="image" class="btn btn-sm btn-soft-primary mb-0">
                                <i class="ti ti-camera me-1"></i> Upload Photo
                            </label>
                        </div>
                        <div class="form-text mt-2">JPG, PNG or WEBP, up to 2 MB.</div>
                        @error('image')
                            <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </form>

    @include('admin.partials.select2')
@endsection

@push('scripts')
    <script>
        (function () {
            const validInput = document.getElementById('valid_until');
            document.querySelectorAll('[data-validity-days]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const days = button.dataset.validityDays;
                    if (days === 'clear') {
                        validInput.value = '';
                        return;
                    }
                    const d = new Date();
                    d.setDate(d.getDate() + parseInt(days, 10));
                    validInput.value = d.toISOString().slice(0, 10);
                });
            });

            document.getElementById('reset-default-houses').addEventListener('click', function () {
                $('#good_houses').val(@json(array_map('strval', $defaultGoodHouses))).trigger('change');
                $('#bad_houses').val(@json(array_map('strval', $defaultBadHouses))).trigger('change');
            });

            const input = document.getElementById('image');
            const preview = document.getElementById('profile-photo-preview');
            const originalSource = preview.src;
            input.addEventListener('change', function () {
                preview.src = input.files[0] ? URL.createObjectURL(input.files[0]) : originalSource;
            });
        })();
    </script>
@endpush
