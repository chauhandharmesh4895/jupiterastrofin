<div class="sidenav-menu">
    <a href="{{ route('admin.dashboard') }}" class="logo">
        <span class="logo logo-light">
            <span class="logo-lg">
                <img src="{{ site_logo_url($siteSetting, 'logo') }}" alt="{{ site_title() }}" />
            </span>
            <span class="logo-sm">
                <img src="{{ site_logo_url($siteSetting, 'small_logo') }}" alt="{{ site_title() }}" />
            </span>
        </span>
        <span class="logo logo-dark">
            <span class="logo-lg">
                <img src="{{ site_logo_url($siteSetting, 'dark_logo') }}" alt="{{ site_title() }}" />
            </span>
            <span class="logo-sm">
                <img src="{{ site_logo_url($siteSetting, 'small_logo') }}" alt="{{ site_title() }}" />
            </span>
        </span>
    </a>

    <button class="button-on-hover" type="button">
        <span class="btn-on-hover-icon"></span>
    </button>
    <button class="button-close-offcanvas" type="button">
        <i class="ti ti-menu-4 align-middle"></i>
    </button>

    <div class="scrollbar" data-simplebar="">
        <div id="user-profile-settings" class="sidenav-user" style="background: url({{ asset('assets/admin/images/user-bg-pattern.svg') }})">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="{{ route('admin.profile') }}" class="link-reset">
                        <img src="{{ $adminImage }}" alt="{{ $adminFullName }}" class="rounded-circle mb-2 avatar-md" />
                        <span class="sidenav-user-name fw-bold">{{ $adminFullName }}</span>
                    </a>
                </div>
                <div>
                    <a class="dropdown-toggle drop-arrow-none link-reset sidenav-user-set-icon" data-bs-toggle="dropdown" data-bs-offset="0,12" href="#" aria-haspopup="false" aria-expanded="false">
                        <i class="ti ti-settings fs-24 align-middle ms-1"></i>
                    </a>
                    <div class="dropdown-menu">
                        <div class="dropdown-header noti-title">
                            <h6 class="text-overflow m-0">Welcome back 👋!</h6>
                        </div>
                        <a href="{{ route('admin.profile.edit') }}" class="dropdown-item">
                            <i class="ti ti-user-circle me-1 fs-lg align-middle"></i>
                            <span class="align-middle">Edit Profile</span>
                        </a>
                        <a href="{{ route('admin.password.edit') }}" class="dropdown-item">
                            <i class="ti ti-lock me-1 fs-lg align-middle"></i>
                            <span class="align-middle">Change Password</span>
                        </a>
                        <form action="{{ route('admin.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger fw-semibold border-0 bg-transparent w-100 text-start">
                                <i class="ti ti-logout me-1 fs-lg align-middle"></i>
                                <span class="align-middle">Log Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div id="sidenav-menu">
            <ul class="side-nav">
                <li class="side-nav-title mt-2">Main</li>

                <li class="side-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <a href="{{ route('admin.dashboard') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-dashboard"></i></span>
                        <span class="menu-text">Dashboard</span>
                    </a>
                </li>

                <li class="side-nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.users.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-users"></i></span>
                        <span class="menu-text">Users</span>
                    </a>
                </li>

                <li class="side-nav-title mt-2">Astrology &amp; Data</li>

                <li class="side-nav-item {{ request()->routeIs('admin.astro.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.astro.preview') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-planet"></i></span>
                        <span class="menu-text">Astro Simulator</span>
                    </a>
                </li>

                <li class="side-nav-item {{ request()->routeIs('admin.locations.cities.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.locations.cities.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-map-pin"></i></span>
                        <span class="menu-text">Cities</span>
                    </a>
                </li>

                <li class="side-nav-item {{ request()->routeIs('admin.locations.states.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.locations.states.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-map"></i></span>
                        <span class="menu-text">States</span>
                    </a>
                </li>

                <li class="side-nav-item {{ request()->routeIs('admin.locations.countries.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.locations.countries.index') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-world"></i></span>
                        <span class="menu-text">Countries</span>
                    </a>
                </li>

                <li class="side-nav-title mt-2">Setting</li>

                <li class="side-nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.settings.edit') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-settings-2"></i></span>
                        <span class="menu-text">Site Setting</span>
                    </a>
                </li>

                <li class="side-nav-item {{ request()->routeIs('admin.mail-credentials.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.mail-credentials.edit') }}" class="side-nav-link">
                        <span class="menu-icon"><i class="ti ti-mail"></i></span>
                        <span class="menu-text">Mail Setting</span>
                    </a>
                </li>

                <li class="side-nav-item">
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="side-nav-link border-0 bg-transparent w-100 text-start">
                            <span class="menu-icon"><i class="ti ti-logout"></i></span>
                            <span class="menu-text">Logout</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</div>
