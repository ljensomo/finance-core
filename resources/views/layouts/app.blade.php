<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])

    <link rel="icon" href="{{ asset('finance_core_logo.png') }}" type="image/png">
    <style>
        .sub-item {
            padding-left: 2rem;
        }
        .sidebar{
            width: 250px;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
        }
        .sidebar .side-top {
            margin-top: 60px;
        }
        /* Parent Link Styling */
        .nav-link {
            padding: 0.8rem 1rem;
            transition: all 0.3s ease;
            border-radius: 8px;
            margin-bottom: 2px;
        }

        .nav-link:hover, 
        .nav-link.active {
            background-color: var(--bs-primary-bg-subtle) !important;
            color: var(--bs-primary-text-emphasis) !important;
            border-radius: 50rem !important; /* Keeps the rounded pill styling consistent */
            transition: all 0.2s ease-in-out;
        }

        /* Chevron Rotation Logic */
        .nav-link[aria-expanded="true"] .chevron-icon {
            transform: rotate(90deg);
        }

        .chevron-icon {
            transition: transform 0.3s ease;
        }

        /* Submenu container */
        .submenu-list {
            padding-left: 1.5rem; /* Moves sub-items to the right */
            margin-left: 1rem;
            border-left: 1px solid #dee2e6; /* The connector line */
        }

        /* Sub-item styling */
        .sub-item {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            opacity: 0.8;
        }

        .sub-item:hover {
            opacity: 1;
            background: transparent !important;
            color: #0d6efd;
        }

        .tiny-icon {
            font-size: 0.5rem;
            vertical-align: middle;
        }

        .navbar-nav .nav-link {
            transition: opacity 0.3s ease;
        }

        .navbar-nav .nav-link:hover {
            opacity: 0.8;
        }

        .topbar-avatar-img {
            width: 34px;
            height: 34px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.75);
        }

        .topbar-avatar-fallback {
            width: 34px;
            height: 34px;
            font-size: 0.8rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
            border: 2px solid rgba(255, 255, 255, 0.65);
        }

        .topbar-dropdown-avatar {
            width: 42px;
            height: 42px;
            object-fit: cover;
        }

        .topbar-dropdown-fallback {
            width: 42px;
            height: 42px;
            font-size: 0.95rem;
            font-weight: 700;
            background: linear-gradient(135deg, #153f7b 0%, #3b6fb6 100%);
            color: #ffffff;
        }

        .topbar-profile-toggle {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            transition: background-color 0.2s ease;
        }

        .topbar-profile-toggle:hover,
        .topbar-profile-toggle.show {
            background: rgba(255, 255, 255, 0.22);
        }
    </style>
    @stack('styles')
</head>

<body>
    <div id="app">
        <nav class="navbar navbar-expand-lg navbar-dark shadow-sm fixed-top" style="background: linear-gradient(135deg, rgb(21 63 123) 0%, rgb(103 127 161) 100%) !important;">
            <div class="container-fluid">
                <a class="navbar-brand ms-lg-4 fw-bold text-white d-inline-flex align-items-center gap-2" href="{{ url('/') }}">
                    <img src="{{ asset('finance_core_logo.png') }}" alt="Finance Core" width="26" height="26" class="rounded-2 bg-white p-0.5 shadow-sm">
                    <span>{{ config('app.name', 'Finance Core') }}</span>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarText"
                    aria-controls="navbarText" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarText">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0"></ul>
                    <ul class="navbar-nav ms-auto align-items-lg-center">
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link text-white" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif
                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link text-white" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            @php
                                $authUser = Auth::user();
                                $avatarUrl = $authUser->profile_photo_url;
                                $initials = $authUser->initials;
                            @endphp
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown"
                                   class="nav-link dropdown-toggle text-white d-inline-flex align-items-center gap-2 rounded-pill py-1 ps-1 pe-3 topbar-profile-toggle"
                                   href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <img id="topbarAvatarImg"
                                         src="{{ $avatarUrl ?? '' }}"
                                         alt="{{ $authUser->name }}"
                                         class="rounded-circle topbar-avatar-img {{ $avatarUrl ? '' : 'd-none' }}">
                                    <span id="topbarAvatarFallback"
                                          class="rounded-circle d-inline-flex align-items-center justify-content-center topbar-avatar-fallback {{ $avatarUrl ? 'd-none' : '' }}">
                                        {{ $initials }}
                                    </span>
                                    <span id="topbarUserName" class="fw-semibold small">{{ $authUser->name }}</span>
                                </a>

                                <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 py-2 mt-2" style="min-width: 240px;" aria-labelledby="navbarDropdown">
                                    <div class="px-3 py-2 d-flex align-items-center gap-2 border-bottom mb-1">
                                        <img id="topbarDropdownAvatarImg"
                                             src="{{ $avatarUrl ?? '' }}"
                                             alt="{{ $authUser->name }}"
                                             class="rounded-circle flex-shrink-0 topbar-dropdown-avatar {{ $avatarUrl ? '' : 'd-none' }}">
                                        <span id="topbarDropdownAvatarFallback"
                                              class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 topbar-dropdown-fallback {{ $avatarUrl ? 'd-none' : '' }}">
                                            {{ $initials }}
                                        </span>
                                        <div class="min-w-0">
                                            <div id="topbarDropdownName" class="fw-bold text-dark small text-truncate">{{ $authUser->name }}</div>
                                            <div id="topbarDropdownEmail" class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $authUser->email }}</div>
                                        </div>
                                    </div>

                                    <a class="dropdown-item py-2" href="{{ url('settings') }}">
                                        <i class="fa-regular fa-user me-2 text-primary"></i>{{ __('Update Profile') }}
                                    </a>
                                    <a class="dropdown-item py-2" href="{{ url('settings') }}#pin-security">
                                        <i class="fa-solid fa-key me-2 text-muted"></i>{{ __('PIN & Security') }}
                                    </a>
                                    <div class="dropdown-divider my-1"></div>
                                    <a class="dropdown-item py-2 text-danger" href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="fa-solid fa-right-from-bracket me-2"></i>{{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>
        <div class="d-flex">
            @auth
                <nav class="sidebar p-3 shadow-sm bg-body">
                    <div class="side-top"></div>
                    <div class="menu-category text-uppercase text-muted fw-bold px-3 mb-2 x-small opacity-75 tracking-wider">
                        Core
                    </div>
                    <ul class="nav nav-pills flex-column gap-1 mb-3">
                        @php
                            $isDashboardActive = request()->is('dashboard*') || request()->is('monthly-dashboard*') || request()->is('year-end-review*');
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded-3 transition-all d-flex align-items-center justify-content-between {{ $isDashboardActive ? 'active bg-primary text-white' : 'text-dark-emphasis' }}" 
                            data-bs-toggle="collapse" href="#dashboardSubmenu" role="button" aria-expanded="{{ $isDashboardActive ? 'true' : 'false' }}">
                                <span class="d-flex align-items-center">
                                    <i class="fas fa-chart-line me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="fw-medium">{{ __('Dashboard') }}</span>
                                </span>
                                <i class="fas fa-chevron-right small chevron-icon transition-all"></i>
                            </a>
                            <ul class="collapse {{ $isDashboardActive ? 'show' : '' }} list-unstyled ps-4 mt-1" id="dashboardSubmenu">
                                <li><a class="nav-link py-1 {{ request()->is('dashboard*') ? 'text-primary fw-semibold' : 'text-dark-emphasis' }}" href="{{ url('dashboard') }}"><i class="far fa-circle me-2 tiny-icon"></i> {{ __('Overall View') }}</a></li>
                                <li><a class="nav-link py-1 {{ request()->is('monthly-dashboard*') ? 'text-primary fw-semibold' : 'text-dark-emphasis' }}" href="{{ url('monthly-dashboard') }}"><i class="far fa-circle me-2 tiny-icon"></i> {{ __('Monthly Analytics') }}</a></li>
                                <li><a class="nav-link py-1 {{ request()->is('year-end-review*') ? 'text-primary fw-semibold' : 'text-dark-emphasis' }}" href="{{ url('year-end-review') }}"><i class="far fa-circle me-2 tiny-icon"></i> {{ __('Year-End Review') }}</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded-3 transition-all d-flex align-items-center {{ request()->is('transactions*') ? 'active bg-primary text-white' : 'text-dark-emphasis' }}" 
                            href="{{ url('transactions') }}">
                                <i class="fa-solid fa-file-invoice me-3" style="width: 20px; text-align: center;"></i>
                                <span class="fw-medium">{{ 'Transactions' }}</span>
                            </a>
                        </li>
                    </ul>
                    <div class="menu-category text-uppercase text-muted fw-bold px-3 mb-2 x-small opacity-75 tracking-wider">
                        Planning
                    </div>
                    <ul class="nav nav-pills flex-column gap-1 mb-3">  
                        @php
                            $links = [
                                ['url' => 'budgets', 'icon' => 'fa-calculator', 'label' => 'Budgets'],
                                ['url' => 'wishlists', 'icon' => 'fa-heart', 'label' => 'Wishlists'],
                            ];
                        @endphp
                        @foreach($links as $link)
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded-3 transition-all d-flex align-items-center {{ request()->is($link['url'] . '*') ? 'active bg-primary text-white' : 'text-dark-emphasis' }}" 
                            href="{{ url($link['url']) }}">
                                <i class="fa-solid {{ $link['icon'] }} me-3" style="width: 20px; text-align: center;"></i>
                                <span class="fw-medium">{{ __($link['label']) }}</span>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                    <div class="menu-category text-uppercase text-muted fw-bold px-3 mb-2 x-small opacity-75 tracking-wider">
                        System
                    </div>
                    <ul class="nav nav-pills flex-column gap-1 mb-3">
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded-3 transition-all d-flex align-items-center {{ request()->is('import-logs*') ? 'active bg-primary text-white' : 'text-dark-emphasis' }}" 
                            href="{{ url('import-logs') }}">
                                <i class="fa-solid fa-file-alt me-3" style="width: 20px; text-align: center;"></i>
                                <span class="fw-medium">{{ 'Import Logs' }}</span>
                            </a>
                        </li>
                        @php
                            $isSettingsActive = request()->is('settings*') || request()->is('categories*') || request()->is('sub-categories*') || request()->is('wishlist-groups*');
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded-3 transition-all d-flex align-items-center justify-content-between {{ $isSettingsActive ? 'active bg-primary text-white' : 'text-dark-emphasis' }}" 
                            data-bs-toggle="collapse" href="#settingsSubmenu" role="button" aria-expanded="{{ $isSettingsActive ? 'true' : 'false' }}">
                                <span class="d-flex align-items-center">
                                    <i class="fa-solid fa-gear me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="fw-medium">{{ __('Settings') }}</span>
                                </span>
                                <i class="fas fa-chevron-right small chevron-icon transition-all"></i>
                            </a>
                            <div class="collapse {{ $isSettingsActive ? 'show' : '' }} mt-1" id="settingsSubmenu">
                                <ul class="list-unstyled submenu-list mb-2">
                                    <li class="text-uppercase text-muted fw-bold px-2 pt-2 pb-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">
                                        {{ __('Categories') }}
                                    </li>
                                    <li>
                                        <a class="nav-link sub-item py-1 {{ request()->is('categories*') ? 'text-primary fw-semibold opacity-100' : 'text-dark-emphasis' }}" href="{{ url('categories') }}">
                                            <i class="fa-solid fa-tags me-2 tiny-icon"></i> {{ __('Categories') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="nav-link sub-item py-1 {{ request()->is('sub-categories*') ? 'text-primary fw-semibold opacity-100' : 'text-dark-emphasis' }}" href="{{ url('sub-categories') }}">
                                            <i class="fa-solid fa-bars me-2 tiny-icon"></i> {{ __('Sub Categories') }}
                                        </a>
                                    </li>

                                    <li class="text-uppercase text-muted fw-bold px-2 pt-2 pb-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">
                                        {{ __('Wishlists') }}
                                    </li>
                                    <li>
                                        <a class="nav-link sub-item py-1 {{ request()->is('wishlist-groups*') ? 'text-primary fw-semibold opacity-100' : 'text-dark-emphasis' }}" href="{{ url('wishlist-groups') }}">
                                            <i class="fa-solid fa-layer-group me-2 tiny-icon"></i> {{ __('Wishlist Groups') }}
                                        </a>
                                    </li>

                                    <li class="text-uppercase text-muted fw-bold px-2 pt-2 pb-1" style="font-size: 0.65rem; letter-spacing: 0.05em;">
                                        {{ __('Account') }}
                                    </li>
                                    <li>
                                        <a class="nav-link sub-item py-1 {{ request()->is('settings*') ? 'text-primary fw-semibold opacity-100' : 'text-dark-emphasis' }}" href="{{ url('settings') }}">
                                            <i class="fa-solid fa-user-gear me-2 tiny-icon"></i> {{ __('Profile & Security') }}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                    </ul>
                </nav>
                <main class="flex-grow-1 py-4" style="margin-top: 50px; padding-left: 250px; background-color: #e9ecef !important; min-height: calc(100vh - 50px); min-width: 0;">
                    @yield('content')
                </main>
            @endauth
            @guest
                <main class="flex-grow-1 py-4">
                    @yield('content')
                </main>
            @endguest
        </div>
    </div>
    @auth
    <script>
        window.addEventListener('user-profile-updated', function (event) {
            const user = event.detail || {};
            const nameEl = document.getElementById('topbarUserName');
            const dropNameEl = document.getElementById('topbarDropdownName');
            const dropEmailEl = document.getElementById('topbarDropdownEmail');
            const topImg = document.getElementById('topbarAvatarImg');
            const topFallback = document.getElementById('topbarAvatarFallback');
            const dropImg = document.getElementById('topbarDropdownAvatarImg');
            const dropFallback = document.getElementById('topbarDropdownAvatarFallback');

            if (nameEl && user.name) nameEl.textContent = user.name;
            if (dropNameEl && user.name) dropNameEl.textContent = user.name;
            if (dropEmailEl && user.email) dropEmailEl.textContent = user.email;

            [
                [topImg, topFallback],
                [dropImg, dropFallback],
            ].forEach(function (pair) {
                const img = pair[0];
                const fallback = pair[1];
                if (!img || !fallback) return;

                if (user.profile_photo_url) {
                    img.src = user.profile_photo_url;
                    img.alt = user.name || 'Profile';
                    img.classList.remove('d-none');
                    fallback.classList.add('d-none');
                } else {
                    img.src = '';
                    img.classList.add('d-none');
                    fallback.textContent = user.initials || 'U';
                    fallback.classList.remove('d-none');
                }
            });
        });
    </script>
    @endauth
    @stack('scripts')
</body>

</html>
