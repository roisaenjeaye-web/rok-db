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
</div>

<div id="rsBackdrop" class="rs-backdrop" onclick="roisCloseMobileSidebar()"></div>

<aside id="rsSidebar" class="rs-sidebar" aria-label="Navigasi RoK Joki">
    <div class="rs-sb-head">
        <button type="button" class="rs-toggle-btn" onclick="roisToggleSidebar()" aria-label="Lipat atau Buka Sidebar">
            <i class="bi bi-layout-sidebar"></i>
        </button>
        <a href="/stok" class="rs-brand">
            <span class="rs-brand-dot">@include('partials.rok-icons-svg', ['name' => 'crest', 'class' => 'w-75 h-75'])</span>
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
            <div class="rs-group-label rs-hide-collapsed">Khusus Admin</div>
            <a href="/admin" class="rs-link {{ $activeNav === 'admin' ? 'is-active' : '' }}" title="Panel Admin">
                <i class="bi bi-shield-lock"></i><span class="rs-hide-collapsed">Panel Admin</span>
            </a>
            <a href="http://31.58.231.46:8082/dashboard" class="rs-link" style="background:rgba(99,102,241,0.14);border-color:rgba(129,140,248,0.35);color:#a5b4fc;font-weight:600;" title="Kembali ke rois-os">
                <i class="bi bi-arrow-left-circle-fill"></i><span class="rs-hide-collapsed">Kembali ke rois-os</span>
            </a>
            <a href="http://31.58.231.46:8082/command" class="rs-link" title="Command Center">
                <i class="bi bi-cpu"></i><span class="rs-hide-collapsed">Command Center</span>
            </a>
        @endif
    </nav>

    <div class="rs-sb-foot">
        @auth
            <div class="rs-user">
                <div class="rs-user-avatar">{{ $initials }}</div>
                <div class="rs-user-info rs-hide-collapsed">
                    <div class="rs-user-name">{{ $user->name }}</div>
                    <div class="rs-user-role">{{ $isAdminUser ? 'Admin' : 'Operator' }}</div>
                </div>
            </div>
        @endauth
        <button type="button" class="rs-foot-btn" onclick="window.roisOpenCmdPalette && window.roisOpenCmdPalette()" title="Cari Cepat (Ctrl+K)">
            <i class="bi bi-search"></i><span class="rs-hide-collapsed">Cari Cepat (Ctrl+K)</span>
        </button>
        <button type="button" class="rs-foot-btn" onclick="roisToggleTheme()" title="Ganti Tema">
            <i class="bi bi-circle-half"></i><span class="rs-hide-collapsed">Ganti Tema</span>
        </button>
        @auth
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="rs-foot-btn is-danger" title="Keluar">
                    <i class="bi bi-box-arrow-right"></i><span class="rs-hide-collapsed">Keluar</span>
                </button>
            </form>
        @endauth
    </div>
</aside>
<script>(function(){try{var n=document.querySelector('#rsSidebar .rs-sb-nav');if(!n)return;var k='rois_sb_scroll_web1',y=sessionStorage.getItem(k);if(y!==null){n.scrollTop=parseInt(y,10)||0;}else{var a=n.querySelector('.is-active');if(a&&a.scrollIntoView)a.scrollIntoView({block:'center'});}n.addEventListener('scroll',function(){try{sessionStorage.setItem(k,String(n.scrollTop));}catch(e){}},{passive:true});n.addEventListener('click',function(){try{sessionStorage.setItem(k,String(n.scrollTop));}catch(e){}},true);}catch(e){}})();</script>
