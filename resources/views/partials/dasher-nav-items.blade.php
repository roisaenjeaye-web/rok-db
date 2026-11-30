@php
    $currentPath = trim(request()->path(), '/');
    $isStok = ($currentPath === 'stok' || str_starts_with($currentPath, 'stok/'));
    $isKalkulator = ($currentPath === 'kalkulator');
    $isRiwayat = ($currentPath === 'riwayat');
    $isAkun = ($currentPath === 'akun' || str_starts_with($currentPath, 'akun/'));
    $isJadwal = ($currentPath === 'jadwal' || str_starts_with($currentPath, 'jadwal/'));
    $isAdminNav = ($currentPath === 'admin' || str_starts_with($currentPath, 'admin/'));
    $userIsAdmin = auth()->check() && auth()->user()->isAdmin();
@endphp

<ul class="navbar-nav flex-column">
    <li class="nav-item">
        <div class="nav-heading">Operasional</div>
        <hr class="mx-4 nav-line mb-1" />
    </li>

    <li class="nav-item">
        <a class="nav-link {{ $isJadwal ? 'active' : '' }}" href="/jadwal" title="Jadwal Farm (KD)">
            <span class="nav-icon"><i class="bi bi-alarm fs-5"></i></span>
            <span class="text">Jadwal Farm</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ $isAkun ? 'active' : '' }}" href="/akun" title="Database Akun & Ternak">
            <span class="nav-icon"><i class="bi bi-people fs-5"></i></span>
            <span class="text">Database Akun</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ $isStok ? 'active' : '' }}" href="/stok" title="Dashboard Stok & Gaji">
            <span class="nav-icon"><i class="bi bi-box-seam fs-5"></i></span>
            <span class="text">Stok & Gaji</span>
        </a>
    </li>

    <li class="nav-item mt-2">
        <div class="nav-heading">Transaksi & Alat</div>
        <hr class="mx-4 nav-line mb-1" />
    </li>

    <li class="nav-item">
        <a class="nav-link {{ $isKalkulator ? 'active' : '' }}" href="/kalkulator" title="Kalkulator Pajak TP">
            <span class="nav-icon"><i class="bi bi-calculator fs-5"></i></span>
            <span class="text">Kalkulator Pajak</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ $isRiwayat ? 'active' : '' }}" href="/riwayat" title="Buku Kas & Order">
            <span class="nav-icon"><i class="bi bi-journal-text fs-5"></i></span>
            <span class="text">Buku Kas</span>
        </a>
    </li>

    @if($userIsAdmin)
        <li class="nav-item mt-2">
            <div class="nav-heading">Administrator</div>
            <hr class="mx-4 nav-line mb-1" />
        </li>
        <li class="nav-item">
            <a class="nav-link nav-admin-link {{ $isAdminNav ? 'active' : '' }}" href="/admin" title="Panel Admin">
                <span class="nav-icon"><i class="bi bi-shield-lock fs-5"></i></span>
                <span class="text">Panel Admin</span>
            </a>
        </li>
    @endif
</ul>
