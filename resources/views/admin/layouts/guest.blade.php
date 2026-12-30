<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>@yield('title') | {{ site_title() }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="{{ $siteSetting?->description }}" />
    <meta name="keywords" content="{{ $siteSetting?->keyword }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ site_favicon_url($siteSetting) }}" />
    <script src="{{ asset('assets/admin/js/config.js') }}"></script>
    <link href="{{ asset('assets/admin/css/vendors.min.css') }}" rel="stylesheet" type="text/css" />
    <link id="app-style" href="{{ asset('assets/admin/css/app.min.css') }}" rel="stylesheet" type="text/css" />
</head>
<body>
    <div class="position-absolute top-0 end-0">
        <img src="{{ asset('assets/admin/images/auth-card-bg.svg') }}" class="auth-card-bg-img" alt="auth-card-bg" />
    </div>
    <div class="position-absolute bottom-0 start-0" style="transform: rotate(180deg)">
        <img src="{{ asset('assets/admin/images/auth-card-bg.svg') }}" class="auth-card-bg-img" alt="auth-card-bg" />
    </div>
    <div class="auth-box overflow-hidden align-items-center d-flex">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xxl-5 col-md-6 col-sm-8">
                    <div class="card p-4">
                        <div class="auth-brand text-center mb-2">
                            <a href="{{ route('admin.login') }}" class="logo-dark">
                                <img src="{{ site_logo_url($siteSetting, 'dark_logo') }}" alt="{{ site_title() }}" />
                            </a>
                            <a href="{{ route('admin.login') }}" class="logo-light">
                                <img src="{{ site_logo_url($siteSetting, 'logo') }}" alt="{{ site_title() }}" />
                            </a>
                            <p class="text-muted w-lg-75 mt-3 mx-auto">@yield('heading')</p>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/admin/js/vendors.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/app.js') }}"></script>
</body>
</html>
