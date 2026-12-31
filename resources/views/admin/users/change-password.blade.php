@extends('admin.layouts.app')

@section('title', 'Change User Password')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Change Password', 'parent' => 'Users', 'parentUrl' => route('admin.users.index')])
@endsection

@section('content')
    @php
        $fields = [
            ['password', 'New Password', 'key', 'Enter New Password'],
            ['password_confirmation', 'Confirm Password', 'lock-check', 'Confirm New Password'],
        ];
    @endphp

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-start gap-2">
                    <span class="avatar-sm rounded bg-warning-subtle text-warning d-inline-flex align-items-center justify-content-center flex-shrink-0">
                        <i class="ti ti-shield-lock fs-lg"></i>
                    </span>
                    <div>
                        <h4 class="card-title mb-0">Change Password</h4>
                        <p class="text-muted fs-sm mb-0">Set a new password for {{ trim($user->first_name.' '.$user->last_name) }}.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.users.password.update', $user) }}">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            @foreach ($fields as [$field, $label, $icon, $placeholder])
                                <div class="col-md-6">
                                    <label for="{{ $field }}" class="form-label">{{ $label }} <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="ti ti-{{ $icon }}"></i></span>
                                        <input type="password" id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" placeholder="{{ $placeholder }}" autocomplete="new-password" minlength="8" required>
                                        <button type="button" class="btn btn-light border" data-toggle-password="{{ $field }}" aria-label="Show or hide {{ strtolower($label) }}">
                                            <i class="ti ti-eye"></i>
                                        </button>
                                    </div>
                                    @error($field)
                                        <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endforeach
                        </div>

                        <hr class="border-dashed my-4">

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <i class="ti ti-device-floppy me-1"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title mb-0"><i class="ti ti-info-circle me-1 text-info"></i> Password Requirements</h4>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled d-flex flex-column gap-2 mb-0 text-muted">
                        <li id="rule-length"><i class="ti ti-circle me-1"></i> At least 8 characters</li>
                        <li id="rule-match"><i class="ti ti-circle me-1"></i> New password and confirmation match</li>
                        <li><i class="ti ti-shield-check me-1 text-info"></i> Tip: mix letters, numbers and symbols for a stronger password.</li>
                        <li><i class="ti ti-logout me-1 text-warning"></i> Changing the password signs this user out of the app.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-4 order-first order-xl-last">
            @include('admin.partials.profile-summary', ['profileUser' => $user, 'isManagedUser' => true])
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const input = document.getElementById(button.dataset.togglePassword);
                    const isHidden = input.type === 'password';

                    input.type = isHidden ? 'text' : 'password';
                    button.querySelector('i').className = isHidden ? 'ti ti-eye-off' : 'ti ti-eye';
                });
            });

            const password = document.getElementById('password');
            const confirmation = document.getElementById('password_confirmation');

            function markRule(id, isMet) {
                const rule = document.getElementById(id);
                rule.classList.toggle('text-success', isMet);
                rule.querySelector('i').className = isMet ? 'ti ti-circle-check me-1' : 'ti ti-circle me-1';
            }

            function checkRules() {
                const isMatch = password.value !== '' && password.value === confirmation.value;

                markRule('rule-length', password.value.length >= 8);
                markRule('rule-match', isMatch);
                confirmation.setCustomValidity(confirmation.value !== '' && !isMatch ? 'Passwords do not match.' : '');
            }

            password.addEventListener('input', checkRules);
            confirmation.addEventListener('input', checkRules);
        })();
    </script>
@endpush
