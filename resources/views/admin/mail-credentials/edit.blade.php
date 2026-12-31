@extends('admin.layouts.app')

@section('title', 'Mail Setting')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Mail Setting'])
@endsection

@section('content')
    @php
        $hasSavedPassword = filled($mailCredential->getRawOriginal('mail_password'));
        $isMailEnabled = $mailCredential->status === 1;
        $selectedStatus = (int) old('status', $mailCredential->status ?? 0);
        $selectedEncryption = old('mail_encryption', $mailCredential->mail_encryption ?: 'tls');
    @endphp

    <form method="POST" action="{{ route('admin.mail-credentials.update') }}">
        @csrf
        @method('PUT')

        <div class="row">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-start gap-2">
                        <span class="avatar-sm rounded bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center">
                            <i class="ti ti-server fs-lg"></i>
                        </span>
                        <div>
                            <h4 class="card-title mb-0">Server Configuration</h4>
                            <p class="text-muted fs-sm mb-0">Connection details of your outgoing mail server.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="mail_mailer">Mailer <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-mail-cog"></i></span>
                                    <select id="mail_mailer" name="mail_mailer" class="form-select @error('mail_mailer') is-invalid @enderror" required>
                                        @foreach (['smtp' => 'SMTP', 'sendmail' => 'Sendmail'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old('mail_mailer', $mailCredential->mail_mailer ?: 'smtp') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('mail_mailer')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label" for="mail_host">Host <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-world"></i></span>
                                    <input type="text" id="mail_host" name="mail_host" value="{{ old('mail_host', $mailCredential->mail_host) }}" class="form-control @error('mail_host') is-invalid @enderror" placeholder="e.g. smtp.gmail.com" required>
                                </div>
                                @error('mail_host')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="mail_port">Port <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-plug-connected"></i></span>
                                    <input type="text" id="mail_port" name="mail_port" value="{{ old('mail_port', $mailCredential->mail_port ?: '587') }}" class="form-control @error('mail_port') is-invalid @enderror" inputmode="numeric" placeholder="587" required>
                                </div>
                                @error('mail_port')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <span class="form-label d-block">Encryption <span class="text-danger">*</span></span>
                                <div class="row g-2" role="radiogroup" aria-label="Encryption">
                                    @foreach (['tls' => ['TLS', 'Usually used with port 587'], 'ssl' => ['SSL', 'Usually used with port 465']] as $value => [$label, $hint])
                                        <div class="col-sm-6">
                                            <label for="encryption_{{ $value }}" class="d-flex align-items-center gap-2 border rounded p-2 mb-0 h-100" style="cursor: pointer;">
                                                <input type="radio" id="encryption_{{ $value }}" name="mail_encryption" value="{{ $value }}" class="form-check-input m-0 flex-shrink-0" @checked($selectedEncryption === $value) required>
                                                <span>
                                                    <span class="d-block fw-semibold">{{ $label }}</span>
                                                    <span class="d-block text-muted fs-sm">{{ $hint }}</span>
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                @error('mail_encryption')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="border-dashed my-4">

                        <h5 class="mb-3"><i class="ti ti-key me-1 text-primary"></i> Authentication</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="mail_username">Username <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-user"></i></span>
                                    <input type="text" id="mail_username" name="mail_username" value="{{ old('mail_username', $mailCredential->mail_username) }}" class="form-control @error('mail_username') is-invalid @enderror" placeholder="Enter SMTP username" autocomplete="off" required>
                                </div>
                                @error('mail_username')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="mail_password">
                                    Password
                                    @unless ($hasSavedPassword)
                                        <span class="text-danger">*</span>
                                    @endunless
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-lock"></i></span>
                                    <input type="password" id="mail_password" name="mail_password" class="form-control @error('mail_password') is-invalid @enderror" placeholder="{{ $hasSavedPassword ? '••••••••' : 'Enter SMTP password' }}" autocomplete="new-password" @required(! $hasSavedPassword)>
                                    <button type="button" id="toggle-mail-password" class="btn btn-light border" aria-label="Show or hide password">
                                        <i class="ti ti-eye"></i>
                                    </button>
                                </div>
                                @error('mail_password')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                                @if ($hasSavedPassword)
                                    <div class="form-text">A password is saved. Leave this blank to keep it.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-start gap-2">
                        <span class="avatar-sm rounded bg-success-subtle text-success d-inline-flex align-items-center justify-content-center">
                            <i class="ti ti-send fs-lg"></i>
                        </span>
                        <div>
                            <h4 class="card-title mb-0">Sender Details</h4>
                            <p class="text-muted fs-sm mb-0">The name and address recipients see in their inbox.</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="mail_from_name">From Name <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-id"></i></span>
                                    <input type="text" id="mail_from_name" name="mail_from_name" value="{{ old('mail_from_name', $mailCredential->mail_from_name) }}" class="form-control @error('mail_from_name') is-invalid @enderror" placeholder="e.g. {{ site_title() }}" required>
                                </div>
                                @error('mail_from_name')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="mail_from_address">From Address <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-at"></i></span>
                                    <input type="email" id="mail_from_address" name="mail_from_address" value="{{ old('mail_from_address', $mailCredential->mail_from_address) }}" class="form-control @error('mail_from_address') is-invalid @enderror" placeholder="e.g. noreply@example.com" required>
                                </div>
                                @error('mail_from_address')
                                    <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h4 class="card-title mb-0">Mail Status</h4>
                        @if ($isMailEnabled)
                            <span class="badge bg-success-subtle text-success">Active</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger">Inactive</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between gap-3 border rounded p-3">
                            <label for="mail_status" class="mb-0" style="cursor: pointer;">
                                <span class="d-block fw-semibold">Enable Email Sending</span>
                                <span class="d-block text-muted fs-sm">Turn off to stop all outgoing emails.</span>
                            </label>
                            <div class="form-check form-switch fs-xl mb-0">
                                <input type="hidden" name="status" value="0">
                                <input type="checkbox" role="switch" id="mail_status" name="status" value="1" class="form-check-input" @checked($selectedStatus === 1)>
                            </div>
                        </div>
                        @error('status')
                            <div class="text-danger fs-sm mt-1">{{ $message }}</div>
                        @enderror

                        <div class="d-grid mt-3">
                            <button type="submit" class="btn btn-primary fw-semibold py-2">
                                <i class="ti ti-device-floppy me-1"></i> Save Mail Settings
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0"><i class="ti ti-info-circle me-1 text-info"></i> Quick Guide</h4>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled d-flex flex-column gap-3 mb-0 text-muted">
                            <li><strong class="text-body">Host &amp; Port:</strong> Use the SMTP details given by your email provider.</li>
                            <li><strong class="text-body">Gmail:</strong> Use an app password instead of your regular account password.</li>
                            <li><strong class="text-body">From Address:</strong> Keep it the same as your username for better delivery.</li>
                            <li><strong class="text-body">Status Off:</strong> Password reset emails will not be sent.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.getElementById('toggle-mail-password').addEventListener('click', function () {
            const input = document.getElementById('mail_password');
            const isHidden = input.type === 'password';

            input.type = isHidden ? 'text' : 'password';
            this.querySelector('i').className = isHidden ? 'ti ti-eye-off' : 'ti ti-eye';
        });
    </script>
@endpush
