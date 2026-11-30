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
    </style>
    @stack('styles')
</head>

<body>
    <div id="app">
        <nav class="navbar navbar-expand-lg navbar-dark shadow-sm fixed-top" style="    background: linear-gradient(135deg, rgb(21 63 123) 0%, rgb(103 127 161) 100%) !important;">
            <div class="container-fluid">
                <a class="navbar-brand ms-lg-4 fw-bold text-white" href="{{ url('/') }}">
                    {{ config('app.name', 'Finance Core') }}
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarText"
                    aria-controls="navbarText" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarText">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0"></ul>
                    <ul class="navbar-nav ms-auto">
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
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle text-white" href="#" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    {{ Auth::user()->name }}
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ url('settings') }}">
                                        <i class="fa-solid fa-key me-2 text-muted"></i>{{ __('PIN & Security') }}
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="fa-solid fa-right-from-bracket me-2 text-muted"></i>{{ __('Logout') }}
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
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded-3 transition-all d-flex align-items-center justify-content-between {{ request()->is('dashboard*') ? 'active bg-primary text-white' : 'text-dark-emphasis' }}" 
                            data-bs-toggle="collapse" href="#dashboardSubmenu" role="button" aria-expanded="false">
                                <span class="d-flex align-items-center">
                                    <i class="fas fa-chart-line me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="fw-medium">{{ __('Dashboard') }}</span>
                                </span>
                                <i class="fas fa-chevron-right small transition-all"></i>
                            </a>
                            <ul class="collapse list-unstyled ps-4 mt-1" id="dashboardSubmenu">
                                <li><a class="nav-link py-1 text-dark-emphasis" href="dashboard"><i class="far fa-circle me-2 tiny-icon"></i> {{ __('Overall View') }}</a></li>
                                <li><a class="nav-link py-1 text-dark-emphasis" href="monthly-dashboard"><i class="far fa-circle me-2 tiny-icon"></i> {{ __('Monthly Analytics') }}</a></li>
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
                        <li class="nav-item">
                            <a class="nav-link px-3 py-2 rounded-3 transition-all d-flex align-items-center justify-content-between {{ request()->is('settings*') ? 'active bg-primary text-white' : 'text-dark-emphasis' }}" 
                            data-bs-toggle="collapse" href="#settingsSubmenu" role="button" aria-expanded="false">
                                <span class="d-flex align-items-center">
                                    <i class="fas fa-chart-line me-3" style="width: 20px; text-align: center;"></i>
                                    <span class="fw-medium">{{ __('Settings') }}</span>
                                </span>
                                <i class="fas fa-chevron-right small transition-all"></i>
                            </a>
                            <ul class="collapse list-unstyled ps-4 mt-1" id="settingsSubmenu">
                                <li><a class="nav-link py-1 text-dark-emphasis" href="{{ url('categories') }}"><i class="fa-solid fa-tags me-2 tiny-icon"></i> {{ __('Categories') }}</a></li>
                                <li><a class="nav-link py-1 text-dark-emphasis" href="{{ url('sub-categories') }}"><i class="fa-solid fa-bars me-2 tiny-icon"></i> {{ __('Sub Categories') }}</a></li>
                                <li><a class="nav-link py-1 text-dark-emphasis" href="{{ url('settings') }}"><i class="fa-solid fa-key me-2 tiny-icon"></i> {{ __('PIN & Security') }}</a></li>
                            </ul>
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
    @stack('scripts')
</body>

</html>
