@php
    $activeNav = $activeNav ?? '';
    $pageTitle = $pageTitle ?? 'RoK Joki';
    $user = auth()->user();
    $isAdminUser = $user && method_exists($user, 'isAdmin') && $user->isAdmin();
    $initials = $user ? strtoupper(substr($user->name ?: 'U', 0, 1)) : 'R';
@endphp

<div class="rs-mobile-trigger">
    <button type="button" class="rs-toggle-btn" onclick="roisToggleSidebar()" aria-label="Buka Sidebar">
        <i class="bi bi-list"></i>
    </button>
    <span class="rs-mobile-title">{{ $pageTitle }}</span>
    <div class="ms-auto d-flex align-items-center gap-1">
        <button type="button" class="rs-toggle-btn" onclick="window.roisOpenCmdPalette && window.roisOpenCmdPalette()" aria-label="Cari Cepat">
            <i class="bi bi-search"></i>
        </button>
        <button type="button" class="rs-toggle-btn" onclick="roisToggleTheme()" aria-label="Ganti Tema">
            <i class="bi bi-sun-fill" data-theme-icon></i>
        </button>
    </div>
</div>

<div id="rsBackdrop" class="rs-backdrop" onclick="roisCloseMobileSidebar()"></div>

<aside id="rsSidebar" class="rs-sidebar" aria-label="Navigasi RoK Joki">
    <div class="rs-sb-head">
        <button type="button" class="rs-toggle-btn" onclick="roisToggleSidebar()" aria-label="Lipat atau Buka Sidebar">
            <i class="bi bi-layout-sidebar"></i>
        </button>
        <a href="/stok" class="rs-brand">
            <span class="rs-brand-dot">R</span>
            <span class="rs-hide-collapsed">RoK <span class="accent">Joki</span></span>
        </a>
    </div>

    <nav class="rs-sb-nav" aria-label="Menu Operasional RoK">
        <div class="rs-group-label rs-hide-collapsed">Operasional</div>
        <a href="/stok" class="rs-link {{ $activeNav === 'stok' ? 'is-active' : '' }}" title="Stok Kingdom">
            <i class="bi bi-boxes"></i><span class="rs-hide-collapsed">Stok Kingdom</span>
        </a>
        <a href="/kalkulator" class="rs-link {{ $activeNav === 'kalkulator' ? 'is-active' : '' }}" title="Kalkulator Joki">
            <i class="bi bi-calculator"></i><span class="rs-hide-collapsed">Kalkulator Joki</span>
        </a>
        <a href="/riwayat" class="rs-link {{ $activeNav === 'riwayat' ? 'is-active' : '' }}" title="Riwayat Order">
            <i class="bi bi-clock-history"></i><span class="rs-hide-collapsed">Riwayat Order</span>
        </a>
        <a href="/akun" class="rs-link {{ $activeNav === 'akun' ? 'is-active' : '' }}" title="Akun & Farm">
            <i class="bi bi-person-badge"></i><span class="rs-hide-collapsed">Akun &amp; Farm</span>
        </a>
        <a href="/jadwal" class="rs-link {{ $activeNav === 'jadwal' ? 'is-active' : '' }}" title="Jadwal Panen">
            <i class="bi bi-calendar-check"></i><span class="rs-hide-collapsed">Jadwal Panen</span>
        </a>
        <a href="/help" class="rs-link {{ $activeNav === 'help' ? 'is-active' : '' }}" title="Panduan">
            <i class="bi bi-question-circle"></i><span class="rs-hide-collapsed">Panduan</span>
        </a>

        @if($isAdminUser)
            <div class="rs-group-label rs-hide-collapsed">Kontrol Admin</div>
            <a href="/admin" class="rs-link {{ $activeNav === 'admin' ? 'is-active' : '' }}" title="Panel Admin">
                <i class="bi bi-shield-lock"></i><span class="rs-hide-collapsed">Panel Admin</span>
            </a>
            <a href="http://31.58.231.46:8082/dashboard" class="rs-link is-eco" title="Kembali ke rois-os">
                <i class="bi bi-arrow-left-circle"></i><span class="rs-hide-collapsed">Kembali ke rois-os</span>
            </a>
            <a href="http://31.58.231.46:8082/command" class="rs-link" title="Command Center">
                <i class="bi bi-cpu"></i><span class="rs-hide-collapsed">Command Center</span>
            </a>
        @endif
    </nav>

    <div class="rs-sb-foot">
        @auth
            <div class="rs-user-row">
                <div class="rs-user-avatar">{{ $initials }}</div>
                <div class="rs-user-info rs-hide-collapsed" style="min-width:0;">
                    <div class="rs-user-name">{{ $user->name }}</div>
                    <div class="rs-user-role">{{ $isAdminUser ? 'Administrator' : 'Operator' }}</div>
                </div>
            </div>
        @endauth
        <div class="rs-foot-icon-row">
            <button type="button" class="rs-foot-icon-btn" onclick="window.roisOpenCmdPalette && window.roisOpenCmdPalette()" title="Cari Cepat (Ctrl+K)" aria-label="Cari Cepat">
                <i class="bi bi-search"></i>
            </button>
            <button type="button" class="rs-foot-icon-btn" onclick="roisToggleTheme()" title="Ganti Tema (Gelap / Terang)" aria-label="Ganti Tema">
                <i class="bi bi-sun-fill" data-theme-icon></i>
            </button>
            @auth
                <form action="{{ route('logout') }}" method="POST" class="m-0" data-no-lock>
                    @csrf
                    <button type="submit" class="rs-foot-icon-btn is-danger w-100" title="Keluar" aria-label="Keluar">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            @endauth
        </div>
    </div>
</aside>

{{-- Thumb-First Mobile Bottom Dock (100% Operator-Safe Routes; Admin reaches /admin via sidebar drawer) --}}
<nav class="rs-mobile-dock" aria-label="Navigasi Cepat Bawah">
    <a href="/stok" class="{{ $activeNav === 'stok' ? 'is-active' : '' }}">
        <i class="bi bi-boxes"></i><span>Stok</span>
    </a>
    <a href="/kalkulator" class="{{ $activeNav === 'kalkulator' ? 'is-active' : '' }}">
        <i class="bi bi-calculator"></i><span>Hitung</span>
    </a>
    <a href="/jadwal" class="{{ $activeNav === 'jadwal' ? 'is-active' : '' }}">
        <i class="bi bi-calendar-check"></i><span>Jadwal</span>
    </a>
    <a href="/akun" class="{{ $activeNav === 'akun' ? 'is-active' : '' }}">
        <i class="bi bi-person-badge"></i><span>Akun</span>
    </a>
    <a href="/riwayat" class="{{ $activeNav === 'riwayat' ? 'is-active' : '' }}">
        <i class="bi bi-clock-history"></i><span>Riwayat</span>
    </a>
</nav>

<script>(function(){try{var n=document.querySelector('#rsSidebar .rs-sb-nav');if(!n)return;var k='rois_sb_scroll_web1',y=sessionStorage.getItem(k);if(y!==null){n.scrollTop=parseInt(y,10)||0;}else{var a=n.querySelector('.is-active');if(a&&a.scrollIntoView)a.scrollIntoView({block:'center'});}n.addEventListener('scroll',function(){try{sessionStorage.setItem(k,String(n.scrollTop));}catch(e){}},{passive:true});n.addEventListener('click',function(){try{sessionStorage.setItem(k,String(n.scrollTop));}catch(e){}},true);}catch(e){}})();</script>
