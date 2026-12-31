@extends('admin.layouts.app')

@section('title', 'Edit User')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Edit User', 'parent' => 'Users', 'parentUrl' => route('admin.users.index')])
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
        $selectedStatus = (int) old('status', $user->status);
        $selectedGood = array_map('intval', (array) old('good_houses', $goodHouses));
        $selectedBad = array_map('intval', (array) old('bad_houses', $badHouses));
        $defaultGoodHouses = config('kp.default_good_houses');
        $defaultBadHouses = config('kp.default_bad_houses');
        $defaultGoodLabels = implode(', ', \App\Services\Kp\Astronomy::formatHouses($defaultGoodHouses));
        $defaultBadLabels = implode(', ', \App\Services\Kp\Astronomy::formatHouses($defaultBadHouses));
    @endphp

    <form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="kp_houses_submitted" value="1">

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-start gap-2">
                        <span class="avatar-sm rounded bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0">
                            <i class="ti ti-user-edit fs-lg"></i>
                        </span>
                        <div>
                            <h4 class="card-title mb-0">Personal Information</h4>
                            <p class="text-muted fs-sm mb-0">Update this user's name, contact details, validity, and KP settings.</p>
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
                                        <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->{$field}) }}" class="form-control @error($field) is-invalid @enderror" placeholder="Enter {{ $label }}" @required($isRequired)>
                                    </div>
                                    @error($field)
                                        <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>

                        <hr class="border-dashed my-4">

                        <h5 class="mb-3"><i class="ti ti-calendar-check me-1 text-primary"></i> Subscription Validity</h5>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-6">
                                <label for="valid_until" class="form-label">Valid Until Date</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                                    <input type="date" id="valid_until" name="valid_until" value="{{ old('valid_until', $user->valid_until?->toDateString()) }}" class="form-control @error('valid_until') is-invalid @enderror">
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

    @include('admin.partials.select2')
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
            const validInput = document.getElementById('valid_until');
            document.querySelectorAll('[data-validity-days]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const days = button.dataset.validityDays;
                    if (days === 'clear') {
                        validInput.value = '';
                        return;
                    }
                    const base = validInput.value ? new Date(validInput.value + 'T00:00:00') : new Date();
                    const today = new Date();
                    const start = base > today ? base : today;
                    start.setDate(start.getDate() + parseInt(days, 10));
                    validInput.value = start.toISOString().slice(0, 10);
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
