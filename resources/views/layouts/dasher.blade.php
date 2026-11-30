<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RoK Joki Admin')</title>

    {{-- PWA & Meta --}}
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#00a76f">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icon-192.png">

    {{-- Restore Theme & Sidebar State Before Render --}}
    <script>
        (function () {
            var expanded = localStorage.getItem('sidebarExpanded');
            if (expanded === 'false') {
                document.documentElement.classList.add('collapsed');
                document.documentElement.classList.remove('expanded');
            } else {
                document.documentElement.classList.remove('collapsed');
                document.documentElement.classList.add('expanded');
            }
            var theme = localStorage.getItem('rok_theme') || 'light';
            if (theme === 'auto') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>

    {{-- Fonts & Icons --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@300;400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    {{-- Dasher Theme & RoK Joki Custom Layer --}}
    <link rel="stylesheet" href="/css/dasher-theme.css">
    <link rel="stylesheet" href="/css/rok-dasher.css?v={{ filemtime(public_path('css/rok-dasher.css')) }}">

    @stack('head')
</head>
<body>
@php
    $authUser = auth()->user();
    $isAdminUser = $authUser ? $authUser->isAdmin() : false;
    $userInitial = $authUser ? strtoupper(substr($authUser->name, 0, 1)) : 'R';
    $currPath = trim(request()->path(), '/');
@endphp

<div>
    {{-- Desktop Collapsible Sidebar (Dasher Pattern) --}}
    <aside id="miniSidebar">
        <div class="brand-logo border-bottom border-dashed">
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="/jadwal">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white shadow-xs flex-shrink-0" style="width: 34px; height: 34px;">
                    <i class="bi bi-shield-shaded fs-5"></i>
                </span>
                <span class="fw-bold fs-5 site-logo-text text-dark mb-0">RoK<span class="text-primary">Joki</span></span>
            </a>
        </div>

        @include('partials.dasher-nav-items')

        @auth
            <div class="mt-auto p-3 border-top border-dashed site-logo-text">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 34px; height: 34px; font-size: 13px;">
                        {{ $userInitial }}
                    </div>
                    <div class="overflow-hidden">
                        <div class="fw-bold small text-truncate text-dark">{{ $authUser->name }}</div>
                        <div class="text-muted text-truncate" style="font-size: 11px;">{{ $isAdminUser ? 'Administrator' : 'Operator Joki' }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100 py-1 fw-semibold" style="font-size: 12px;">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </button>
                </form>
            </div>
        @endauth
    </aside>

    {{-- Mobile Offcanvas Drawer (Dasher Native Bootstrap 5) --}}
    <div class="offcanvasNav offcanvas offcanvas-start" tabindex="-1" id="offcanvasSidebar" aria-labelledby="offcanvasSidebarLabel">
        <div class="offcanvas-header border-bottom border-dashed py-3">
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="/jadwal" id="offcanvasSidebarLabel">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white flex-shrink-0" style="width: 32px; height: 32px;">
                    <i class="bi bi-shield-shaded fs-5"></i>
                </span>
                <span class="fw-bold fs-5 text-dark">RoK<span class="text-primary">Joki</span></span>
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body p-0 d-flex flex-column">
            <div class="flex-grow-1 overflow-auto py-2">
                @include('partials.dasher-nav-items')
            </div>
            @auth
                <div class="p-3 border-top border-dashed">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 34px; height: 34px;">
                            {{ $userInitial }}
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold small text-truncate text-dark">{{ $authUser->name }}</div>
                            <div class="text-muted text-truncate" style="font-size: 11px;">{{ $authUser->email }}</div>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100 fw-semibold">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </div>

    {{-- Main Content Shell --}}
    <div id="content" class="position-relative">
        {{-- Dasher Glass Topbar --}}
        <div class="navbar-glass navbar navbar-expand-lg px-0 px-lg-4">
            <div class="container-fluid px-2 px-lg-0">
                <div class="d-flex align-items-center gap-2">
                    {{-- Mobile Menu Toggle --}}
                    <div class="d-block d-lg-none">
                        <button class="btn btn-ghost btn-icon rounded-circle text-inherit" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar" aria-controls="offcanvasSidebar" aria-label="Menu">
                            <i class="bi bi-list fs-4"></i>
                        </button>
                    </div>
                    {{-- Desktop Sidebar Collapse Toggle --}}
                    <div class="d-none d-lg-block">
                        <a class="sidebar-toggle d-flex align-items-center p-2 text-secondary text-decoration-none" href="javascript:void(0)" title="Ciutkan / Lebarkan Menu">
                            <span class="collapse-mini">
                                <i class="bi bi-layout-sidebar fs-5"></i>
                            </span>
                            <span class="collapse-expanded">
                                <i class="bi bi-layout-sidebar-inset fs-5"></i>
                            </span>
                        </a>
                    </div>
                    {{-- Mobile Brand Compact --}}
                    <a href="/jadwal" class="d-flex d-lg-none align-items-center gap-1 text-decoration-none fw-bold fs-5 text-dark">
                        <i class="bi bi-shield-shaded text-primary"></i>
                        <span>RoK<span class="text-primary">Joki</span></span>
                    </a>
                </div>

                {{-- Right Topbar Controls --}}
                <ul class="list-unstyled d-flex align-items-center mb-0 gap-2">
                    @yield('topbar_actions')

                    {{-- Quick Jump Search Modal Trigger --}}
                    <li>
                        <button type="button" class="btn btn-white btn-sm border d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalQuickNav" title="Navigasi Cepat (Ctrl+K)">
                            <i class="bi bi-search"></i>
                            <span class="d-none d-md-inline small text-muted ms-1">Cari Menu</span>
                            <kbd class="d-none d-md-inline bg-light text-muted border px-1 rounded ms-1" style="font-size: 10px;">⌘K</kbd>
                        </button>
                    </li>

                    {{-- Light / Dark / Auto Mode Switcher --}}
                    <li>
                        <div class="dropdown">
                            <button class="btn btn-ghost btn-icon rounded-circle d-flex align-items-center justify-content-center" type="button" aria-expanded="false" data-bs-toggle="dropdown" aria-label="Ubah Tema">
                                <i class="bi bi-sun theme-icon-active fs-5 lh-1"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="light" aria-pressed="false">
                                        <i class="bi bi-sun theme-icon"></i>
                                        <span>Light Mode</span>
                                    </button>
                                </li>
                                <li>
                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="dark" aria-pressed="false">
                                        <i class="bi bi-moon-stars theme-icon"></i>
                                        <span>Dark Mode</span>
                                    </button>
                                </li>
                                <li>
                                    <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-bs-theme-value="auto" aria-pressed="false">
                                        <i class="bi bi-circle-half theme-icon"></i>
                                        <span>Auto Sistem</span>
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </li>

                    {{-- User Profile Dropdown --}}
                    @auth
                        <li class="dropdown">
                            <a href="#" class="d-flex align-items-center text-decoration-none" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="rounded-circle {{ $isAdminUser ? 'bg-warning text-dark' : 'bg-primary text-white' }} d-flex align-items-center justify-content-center fw-bold shadow-xs" style="width: 34px; height: 34px; font-size: 13px;">
                                    {{ $userInitial }}
                                </div>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end shadow p-0" style="min-width: 230px;">
                                <div class="d-flex gap-2 align-items-center border-bottom border-dashed px-3 py-3">
                                    <div class="rounded-circle {{ $isAdminUser ? 'bg-warning text-dark' : 'bg-primary text-white' }} d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 38px; height: 38px;">
                                        {{ $userInitial }}
                                    </div>
                                    <div class="overflow-hidden">
                                        <div class="fw-bold text-dark text-truncate">{{ $authUser->name }}</div>
                                        <div class="text-muted text-truncate" style="font-size: 11px;">{{ $authUser->email }}</div>
                                        <span class="badge {{ $isAdminUser ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }} mt-1" style="font-size: 10px;">
                                            {{ $isAdminUser ? 'Admin' : 'Operator' }}
                                        </span>
                                    </div>
                                </div>
                                <div class="p-2 d-flex flex-column gap-1">
                                    <a href="/jadwal" class="dropdown-item rounded d-flex align-items-center gap-2 py-2">
                                        <i class="bi bi-alarm text-primary"></i> <span>Jadwal Farm</span>
                                    </a>
                                    <a href="/akun" class="dropdown-item rounded d-flex align-items-center gap-2 py-2">
                                        <i class="bi bi-people text-success"></i> <span>Database Akun</span>
                                    </a>
                                    <a href="/stok" class="dropdown-item rounded d-flex align-items-center gap-2 py-2">
                                        <i class="bi bi-box-seam text-info"></i> <span>Stok & Gaji</span>
                                    </a>
                                    @if($isAdminUser)
                                        <a href="/admin" class="dropdown-item rounded d-flex align-items-center gap-2 py-2">
                                            <i class="bi bi-shield-lock text-warning"></i> <span>Panel Admin</span>
                                        </a>
                                    @endif
                                </div>
                                <div class="border-top border-dashed p-2">
                                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="dropdown-item rounded text-danger d-flex align-items-center gap-2 py-2">
                                            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>

        {{-- Page Body --}}
        <div class="container-fluid px-0">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Terjadi kesalahan input:</strong>
                    <ul class="mb-0 mt-1 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

{{-- Mobile Fixed Bottom Navigation --}}
<nav class="mobile-bottom-nav d-lg-none" aria-label="Menu Cepat Mobile">
    <a href="/stok" class="{{ ($currPath === 'stok' || str_starts_with($currPath, 'stok/')) ? 'active' : '' }}">
        <i class="bi bi-box-seam"></i>
        <span>Stok</span>
    </a>
    <a href="/kalkulator" class="{{ $currPath === 'kalkulator' ? 'active' : '' }}">
        <i class="bi bi-calculator"></i>
        <span>Kalkulator</span>
    </a>
    <a href="/jadwal" class="{{ $currPath === 'jadwal' ? 'active' : '' }}">
        <i class="bi bi-alarm"></i>
        <span>Jadwal</span>
    </a>
    <a href="/akun" class="{{ $currPath === 'akun' ? 'active' : '' }}">
        <i class="bi bi-people"></i>
        <span>Akun</span>
    </a>
    <a href="/riwayat" class="{{ $currPath === 'riwayat' ? 'active' : '' }}">
        <i class="bi bi-journal-text"></i>
        <span>Kas</span>
    </a>
</nav>

{{-- Global Quick Navigation Modal (Ctrl+K) --}}
<div class="modal fade" id="modalQuickNav" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-dashed py-2 px-3">
                <div class="input-group input-group-sm border-0">
                    <span class="input-group-text bg-transparent border-0 ps-0"><i class="bi bi-search text-primary"></i></span>
                    <input type="search" id="globalSearchInput" class="form-control border-0 shadow-none" placeholder="Cari halaman / menu...">
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2">
                <div class="list-group list-group-flush">
                    <a href="/jadwal" class="list-group-item list-group-item-action rounded border-0 d-flex align-items-center gap-2 quick-nav-item">
                        <i class="bi bi-alarm text-primary"></i> <span>Jadwal Farm (KD)</span>
                    </a>
                    <a href="/akun" class="list-group-item list-group-item-action rounded border-0 d-flex align-items-center gap-2 quick-nav-item">
                        <i class="bi bi-people text-success"></i> <span>Database Akun & Ternak</span>
                    </a>
                    <a href="/stok" class="list-group-item list-group-item-action rounded border-0 d-flex align-items-center gap-2 quick-nav-item">
                        <i class="bi bi-box-seam text-info"></i> <span>Dashboard Stok & Gaji</span>
                    </a>
                    <a href="/kalkulator" class="list-group-item list-group-item-action rounded border-0 d-flex align-items-center gap-2 quick-nav-item">
                        <i class="bi bi-calculator text-warning"></i> <span>Kalkulator Pajak Trading Post</span>
                    </a>
                    <a href="/riwayat" class="list-group-item list-group-item-action rounded border-0 d-flex align-items-center gap-2 quick-nav-item">
                        <i class="bi bi-journal-text text-secondary"></i> <span>Buku Kas & Order RSS</span>
                    </a>
                    @if($isAdminUser)
                        <a href="/admin" class="list-group-item list-group-item-action rounded border-0 d-flex align-items-center gap-2 quick-nav-item">
                            <i class="bi bi-shield-lock text-danger"></i> <span>Panel Admin</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@stack('modals')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/dasher-theme.js?v={{ filemtime(public_path('js/dasher-theme.js')) }}"></script>
<script src="/js/satset.js?v={{ time() }}"></script>
@stack('scripts')
</body>
</html>
