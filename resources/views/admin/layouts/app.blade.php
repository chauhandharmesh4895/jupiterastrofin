@php
    $adminUser = auth()->user();
    $adminImage = filled($adminUser?->image) ? public_upload_url($adminUser->image) : asset('assets/admin/images/users/user-1.jpg');
    $adminFullName = trim(($adminUser?->first_name ?? '').' '.($adminUser?->last_name ?? ''));
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'Admin') | {{ site_title() }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="{{ $siteSetting?->description }}" />
    <meta name="keywords" content="{{ $siteSetting?->keyword }}" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ site_favicon_url($siteSetting) }}" />
    <script src="{{ asset('assets/admin/js/config.js') }}"></script>
    <link href="{{ asset('assets/admin/css/vendors.min.css') }}" rel="stylesheet" type="text/css" />
    <link id="app-style" href="{{ asset('assets/admin/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    @stack('styles')
    <style>
        .page-title-head {
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        @media (max-width: 767.98px) {
            .page-title-head .text-end {
                width: 100%;
                text-align: left !important;
            }

            .admin-table-actions {
                flex-wrap: wrap;
            }

            .admin-table-actions .btn {
                padding: 0.25rem 0.45rem;
            }
        }

        html {
            scrollbar-width: thin;
            scrollbar-color: var(--theme-primary, #236dc9) var(--theme-body-bg, #f6f7fb);
        }

        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }

        ::-webkit-scrollbar-track {
            background: var(--theme-body-bg, #f6f7fb);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--theme-primary, #236dc9);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--theme-primary-hover, #1b5aa5);
        }

        .scrollbar::-webkit-scrollbar,
        [data-simplebar] .simplebar-scrollbar::before,
        .offcanvas-body::-webkit-scrollbar,
        textarea::-webkit-scrollbar,
        pre::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }

        .scrollbar::-webkit-scrollbar-thumb,
        .offcanvas-body::-webkit-scrollbar-thumb,
        textarea::-webkit-scrollbar-thumb,
        pre::-webkit-scrollbar-thumb {
            background: var(--theme-primary, #236dc9);
            border-radius: 10px;
            opacity: 0.6;
        }

        .scrollbar::-webkit-scrollbar-track,
        .offcanvas-body::-webkit-scrollbar-track,
        textarea::-webkit-scrollbar-track,
        pre::-webkit-scrollbar-track {
            background: transparent;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        @include('admin.layouts.navbar')
        @include('admin.layouts.sidebar')
        <div class="content-page">
            <div class="container-fluid">
                @php($hasPageTitle = false)
                @hasSection('page-title')
                    @php($hasPageTitle = true)
                    @yield('page-title')
                @endif

                @if (session('success'))
                    <div @class(['alert alert-success', 'mt-3' => ! $hasPageTitle])>{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div @class(['alert alert-danger', 'mt-3' => ! $hasPageTitle])>{{ session('error') }}</div>
                @endif

                @if ($errors->any())
                    <div @class(['alert alert-danger', 'mt-3' => ! $hasPageTitle])>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
            @include('admin.layouts.footer')
        </div>
    </div>

    <script src="{{ asset('assets/admin/js/vendors.min.js') }}"></script>
    <script src="{{ asset('assets/admin/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
