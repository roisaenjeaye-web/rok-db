<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Jadwal Farm - RoK Joki Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/mobile.css">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#141d2b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icon-192.png">
    <style>
        body { background-color: var(--rois-bg); font-family: var(--rois-font-sans); overflow-x: hidden; }
        .sidebar { min-height: 100vh; width: 250px; background-color: #212529; position: fixed; top: 0; left: 0; padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); display: flex; flex-direction: column; justify-content: space-between; z-index: 100; }
        .sidebar .brand { color: #fff; font-size: 22px; font-weight: 700; text-align: center; margin-bottom: 30px; letter-spacing: 1px; }
        .sidebar .brand span { color: #0d6efd; }
        .sidebar a { color: #adb5bd; text-decoration: none; padding: 12px 20px; display: block; font-weight: 500; transition: 0.3s; margin-bottom: 5px; }
        .sidebar a:hover, .sidebar a.active { background-color: #0d6efd; color: #fff; border-radius: 0 25px 25px 0; margin-right: 20px; }
        .sidebar a i { margin-right: 10px; font-size: 1.1rem; }
        .content { margin-left: 250px; padding: 30px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); margin-bottom: 20px; transition: 0.2s; }
        .card:hover { transform: translateY(-3px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); }
        .card-header { background-color: #fff; border-bottom: 1px solid #edf2f9; font-weight: 600; border-radius: 10px 10px 0 0 !important; padding: 15px 20px; }
        .btn-xs { padding: 0.15rem 0.4rem; font-size: 0.75rem; line-height: 1.2; border-radius: 0.2rem; }
        .kd-card-wrapper { content-visibility: auto; contain-intrinsic-size: 0 450px; }
    </style>
    <link rel="stylesheet" href="/css/soft-theme.css?v=20261228v2">
    <script src="https://instant.page/5.2.0" type="module" integrity="sha384-jnZyxPjiCGnKDdQRvtnynQt35ypydvQSTmbVYTu29Mtxu5VEVPvyFMDZTnQMrndN"></script>
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="rois-theme-app rois-has-ecobar">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<x-rois.eco-bar active="stok" />

<div class="sidebar">
    <div>
        <div class="brand"><i class="bi bi-shield-shaded"></i> RoK<span>Joki</span></div>
        <a href="/stok"><i class="bi bi-box-seam"></i> Dashboard Stok</a>
        <a href="/kalkulator"><i class="bi bi-calculator"></i> Kalkulator Pajak</a>
        <a href="/riwayat"><i class="bi bi-journal-text"></i> Buku Kas</a>
        <a href="/akun"><i class="bi bi-people"></i> Database Akun</a>
        <a href="/jadwal" class="active"><i class="bi bi-alarm"></i> Jadwal Farm (KD)</a>
        @if(auth()->check() && auth()->user()->isAdmin())
        <a href="/admin" style="color:#ffc107;"><i class="bi bi-shield-lock"></i> Panel Admin</a>
        @endif
        <div class="px-3 pt-3 pb-1 text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.08em; color: rgb(var(--rois-text-muted));">Ekosistem ROIS</div>
        @if(auth()->check() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin())
        <a href="/eco"><i class="bi bi-grid-1x2-fill"></i> Eco Hub</a>
        <a href="/general"><i class="bi bi-activity"></i> Rois General</a>
        @endif
        <a href="/operations"><i class="bi bi-sliders2"></i> Operations V3</a>
        <a href="http://31.58.231.46:8082/dashboard"><i class="bi bi-kanban"></i> rois-os Hub</a>
        <a href="https://email-aja.vercel.app" target="_blank" rel="noopener"><i class="bi bi-envelope-paper"></i> email-aja</a>
        <a href="/developer"><i class="bi bi-code-slash"></i> Developer Portal</a>
        <a href="/help"><i class="bi bi-question-circle"></i> Help Center</a>

    </div>

    @auth
    <div class="p-3 border-top border-secondary-subtle">
        <div class="d-flex align-items-center mb-2">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 34px; height: 34px; font-size: 14px;">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="text-truncate">
                <div class="text-white fw-bold small text-truncate">{{ auth()->user()->name }}</div>
                <div class="text-secondary text-truncate" style="font-size: 11px;">{{ auth()->user()->email }}</div>
            </div>
        </div>
        <button type="button" class="rois-sidebar-theme-btn" onclick="window.roisToggleTheme ? window.roisToggleTheme() : (function(){var d=document.documentElement.classList.toggle('dark');document.documentElement.dataset.theme=d?'dark':'light';try{localStorage.setItem('rois_theme',d?'dark':'light');}catch(e){}})()" aria-label="Ganti Tema Terang atau Gelap">
            <i class="bi bi-circle-half"></i> Ganti Tema
        </button>
        <form action="{{ route('logout') }}" method="POST" class="m-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger w-100 py-1" style="font-size: 11px;">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </div>
    @endauth
</div>

@php $isAdmin = $isAdmin ?? false; @endphp

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h3 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                <i class="bi bi-alarm-fill text-primary"></i> Jadwal Farm
            </h3>
            <p class="text-muted small mb-0">Pantau & panen serentak akun farm multi-operator</p>
        </div>
        <div class="d-flex align-items-center gap-1">
            @if($isAdmin)
                <span class="badge bg-danger px-2 py-1" style="font-size: 11px;" title="Anda login sebagai Admin">
                    <i class="bi bi-shield-lock-fill me-1"></i>Admin
                </span>
            @endif
            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 btn-satset-refresh" title="Refresh Data Terbaru">
                <i class="bi bi-arrow-clockwise me-1"></i><span class="d-none d-sm-inline">Refresh</span>
            </button>
            <a href="/akun" class="btn btn-outline-primary btn-sm py-1 px-2" style="font-size: 12px;">
                <i class="bi bi-gear-fill me-1"></i> <span class="d-none d-sm-inline">Kelola </span>Char
            </a>
        </div>
    </div>

    @php
        $activeWorker = $activeWorker ?? (auth()->check() && !auth()->user()->isAdmin() ? auth()->user()->name : null);
    @endphp


    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm py-2 small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Filter & Pencarian Cepat KD (Ringkas 1 Baris) -->
    <div class="card bg-white border-0 shadow-sm mb-3">
        <div class="card-body p-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-1 overflow-auto" style="white-space: nowrap;">
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-2 px-sm-3 py-1 btn-filter-kd active" data-filter="all" style="font-size: 12px;">
                    <i class="bi bi-grid-fill me-1"></i>Semua ({{ count($groupedByKD) }})
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 px-sm-3 py-1 btn-filter-kd" data-filter="ready" style="font-size: 12px;">
                    <i class="bi bi-lightning-charge-fill me-1"></i>Siap Panen
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 px-sm-3 py-1 btn-filter-kd" data-filter="cooldown" style="font-size: 12px;">
                    <i class="bi bi-clock-history me-1"></i>Cooldown
                </button>
            </div>
            <div class="d-flex align-items-center gap-1 ms-auto flex-wrap">
                <button type="button" class="btn btn-sm {{ $isAutoNotify ? 'btn-success' : 'btn-dark' }} rounded-pill px-2 py-1 fw-bold shadow-xs d-flex align-items-center gap-1" id="btnToggleBotCD" data-active="{{ $isAutoNotify ? '1' : '0' }}" title="{{ $isAutoNotify ? 'Klik untuk Matikan CD (Mode Tidur) — Bot tidak akan spam WA' : 'Klik untuk Aktifkan CD Kembali' }}" style="font-size: 11px;">
                    <i class="bi {{ $isAutoNotify ? 'bi-bell-fill text-warning' : 'bi-moon-stars-fill text-warning' }}"></i>
                    <span>{{ $isAutoNotify ? 'CD: AKTIF' : 'CD: TIDUR' }}</span>
                </button>
                @php
                    $snap = $botDeviceSnapshot ?? [];
                    $snapQuota = $snap['quota'] ?? null;
                    $snapConnected = $snap['connected'] ?? null;
                    $snapInvalid = !empty($snap['invalid_token']);
                    $quotaNumeric = is_numeric($snapQuota) ? (int) $snapQuota : null;
                    $quotaCls = ($snapInvalid || $snapConnected === false || $quotaNumeric === 0)
                        ? 'btn-danger'
                        : (($quotaNumeric !== null && $quotaNumeric <= 50) ? 'btn-warning text-dark' : 'btn-outline-success');
                @endphp
                @if(!empty($snap))
                    <button type="button"
                            class="btn btn-sm {{ $quotaCls }} rounded-pill px-2 py-1 fw-bold shadow-xs d-none d-sm-inline-flex align-items-center gap-1"
                            style="font-size: 11px;"
                            @if($isAdmin) data-bs-toggle="modal" data-bs-target="#modalSettingWA" @endif
                            title="Status Bot WA ({{ $snap['device'] ?? '-' }}) · Cek terakhir: {{ $snap['checked_at'] ?? '-' }}">
                        <i class="bi bi-whatsapp"></i>
                        <span>{{ $snapInvalid ? 'Token Invalid' : ($snapConnected === false ? 'WA Terputus' : 'Kuota WA: ' . ($snapQuota ?? '-')) }}</span>
                    </button>
                @endif
                @php
                    $cronFailedInit = ($botCronMeta['last_result_note'] ?? '') === 'failed';
                    $cronStaleWarn = ($botCronMeta['is_stale'] ?? false) || $cronFailedInit;
                @endphp
                @if($isAdmin && $isAutoNotify && $cronStaleWarn)
                    <button type="button"
                            class="btn btn-sm {{ $cronFailedInit ? 'btn-danger' : 'btn-warning text-dark' }} rounded-pill px-2 py-1 fw-bold shadow-xs d-none d-sm-inline-flex align-items-center gap-1"
                            style="font-size: 11px;"
                            data-bs-toggle="modal"
                            data-bs-target="#modalSettingWA"
                            title="Scheduler cron terakhir cek: {{ $botCronMeta['checked_at_wib'] ?: 'Belum pernah' }} via {{ $botCronMeta['source'] ?? '-' }}{{ !empty($botCronMeta['last_error']) ? ' | Error: ' . $botCronMeta['last_error'] : '' }}. Klik untuk cek atau pasang cron-job.org.">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>{{ $cronFailedInit ? 'Cron WA Gagal' : ('Cron ' . (isset($botCronMeta['checked_ago_minutes']) ? $botCronMeta['checked_ago_minutes'] . 'm lalu' : 'Belum Aktif')) }}</span>
                    </button>
                @endif
                <button type="button" class="btn btn-sm btn-success rounded-pill px-2 py-1 fw-bold shadow-xs d-flex align-items-center gap-1" id="btnBotShareAll" style="font-size: 11px;" title="Kirim Rekap Otomatis via Bot Fonnte (Tanpa Buka WA)">
                    <i class="bi bi-robot"></i> <span>Bot Rekap</span>
                </button>
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-2 py-1 fw-bold shadow-xs d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalAllCreds" style="font-size: 11px;" title="Brankas Akun: Cari & 1-Click Copy Gmail + Password">
                    <i class="bi bi-key-fill text-warning"></i> <span>Copy Akun</span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2 py-1 fw-bold shadow-xs d-flex align-items-center gap-1" id="btnToggleAudioAlarm" title="Alarm Suara Web: Bunyi Beep & Bicara saat KD Siap Panen" style="font-size: 11px;">
                    <i class="bi bi-volume-up-fill" id="iconAudioAlarm"></i> <span id="labelAudioAlarm">Alarm: ON</span>
                </button>
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1 d-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lainnya & Pengaturan" style="font-size: 11px;">
                        <i class="bi bi-sliders"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border small">
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2" id="btnShareAllWA">
                                <i class="bi bi-whatsapp text-success"></i> Manual WA Rekap
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2" id="btnTestAudioAlarm">
                                <i class="bi bi-play-circle text-primary"></i> Tes Bunyi Alarm
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2" id="btnToggleAutoRefresh">
                                <i class="bi bi-arrow-repeat text-secondary me-1"></i> <span id="labelAutoRefresh">Auto Refresh 60d: OFF</span>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2 d-none" id="btnInstallPwa">
                                <i class="bi bi-phone text-primary"></i> Install Aplikasi (PWA)
                            </button>
                        </li>
                        @if($isAdmin)
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <button type="button" class="dropdown-item d-flex align-items-center gap-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalSettingWA">
                                <i class="bi bi-gear-fill text-secondary"></i> Setting Bot WA (Admin)
                            </button>
                        </li>
                        @endif
                    </ul>
                </div>
                <div class="input-group input-group-sm position-relative" style="width: 135px;">
                    <span class="input-group-text bg-light border-end-0 px-2"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="inputSearchKD" name="search_kd_number_no_autofill_{{ time() }}" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other" class="form-control border-start-0 border-end-0 px-1" placeholder="Cari KD...">
                    <button class="btn btn-outline-secondary border-start-0 d-none px-1" type="button" id="btnClearSearchKD" title="Hapus pencarian">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row" id="kd-card-container">
        <!-- Empty State saat filter atau pencarian tidak menemukan KD -->
        <div class="col-12 py-5 text-center text-muted d-none" id="kd-filter-empty">
            <div class="mb-3">
                <i class="bi bi-search fs-1 text-secondary opacity-75" id="empty-state-icon"></i>
            </div>
            <h5 class="fw-bold text-dark" id="empty-state-title">Tidak Ada Kingdom yang Sesuai</h5>
            <p class="small text-muted mb-3 mx-auto" style="max-width: 480px;" id="empty-state-desc">
                Tidak ada data Kingdom yang cocok dengan filter atau pencarian saat ini.
            </p>
            <div class="d-flex justify-content-center gap-2 flex-wrap" id="empty-state-actions">
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3" id="btnResetFilterToAll">
                    <i class="bi bi-grid-fill me-1"></i> Tampilkan Semua KD ({{ count($groupedByKD) }})
                </button>
            </div>
        </div>
        @forelse ($groupedByKD as $kd => $chars)
            @php
                $kdCooldownHours = isset($kingdoms[$kd]) ? (float)$kingdoms[$kd]->cooldown_hours : 4.0;
                $kdCooldownMinutes = (int) round($kdCooldownHours * 60);

                $totalChars = $chars->count();
                $totalAkun = $chars->pluck('game_account_id')->unique()->count();
                $readyCount = 0;
                $maxCooldownEnd = null;

                foreach ($chars as $c) {
                    if (!$c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($kdCooldownMinutes))) {
                        $readyCount++;
                    } else {
                        $end = $c->last_farmed_at->copy()->addMinutes($kdCooldownMinutes);
                        if ($maxCooldownEnd === null || $end->greaterThan($maxCooldownEnd)) {
                            $maxCooldownEnd = $end;
                        }
                    }
                }

                $cooldownText = '';
                if ($maxCooldownEnd) {
                    $sisaMenit = abs((int) round(now()->diffInMinutes($maxCooldownEnd)));
                    $jam = floor($sisaMenit / 60);
                    $menit = $sisaMenit % 60;
                    $cooldownText = ($jam > 0 ? $jam.'j ' : '') . $menit.'m';
                }

                // Ambil statistik per worker untuk KD ini
                $kdStatList = isset($kdStats[$kd]) ? $kdStats[$kd] : collect();
            @endphp

            <div class="col-xl-4 col-lg-6 mb-3 kd-card-wrapper" data-kd="{{ $kd }}" data-has-ready="{{ $readyCount > 0 ? 'true' : 'false' }}">
                <div class="card h-100 mb-0 border-top border-4 {{ $readyCount > 0 ? 'border-danger' : 'border-secondary' }}">
                    <div class="card-header d-flex justify-content-between align-items-center bg-light py-2 px-3 gap-2">
                        <div class="d-flex align-items-center gap-2 text-nowrap">
                            <h6 class="m-0 fw-bold {{ $readyCount > 0 ? 'text-danger' : 'text-secondary' }}" style="font-size: 15px;">
                                <i class="bi bi-geo-alt-fill"></i> KD #{{ $kd }}
                            </h6>
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fw-bold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalCooldownKD{{ $kd }}" title="Ubah Siklus Cooldown KD Ini ({{ $kdCooldownHours }} Jam)">
                                <i class="bi bi-clock-history me-1"></i>{{ $kdCooldownHours }}j
                            </button>
                        </div>
                        <div class="kd-status-badge d-flex align-items-center gap-1 text-nowrap">
                            @php
                                // Diambil dari $kdMuteMap (sudah di-query sekali di controller, bukan per KD)
                                $isKdMuted = $kdMuteMap[$kd] ?? false;
                            @endphp
                            @if($isKdMuted)
                                <button type="button" class="btn btn-xs btn-dark rounded-pill px-2 py-0 fw-bold shadow-xs btn-toggle-mute-kd text-nowrap" data-kd="{{ $kd }}" title="Mode Tidur aktif. Klik untuk Bangunkan / Aktifkan kembali Bot CD untuk KD #{{ $kd }}">
                                    <i class="bi bi-moon-stars-fill text-warning me-1"></i>Tidur
                                </button>
                            @endif
                            @if($readyCount == 0)
                                <span class="badge bg-secondary"><i class="bi bi-lock-fill"></i> Cooldown</span>
                            @else
                                <span class="badge bg-success"><i class="bi bi-unlock-fill"></i> Ready</span>
                            @endif
                        </div>
                    </div>

                    <div class="card-body p-3 d-flex flex-column">
                        @php
                            $currentKd = isset($kingdoms[$kd]) ? $kingdoms[$kd] : null;
                            $isKdLocked = $currentKd ? $currentKd->isLocked() : false;
                            $lockedBy = $currentKd ? $currentKd->getActiveLockHolder() : null;
                            $lockMinsLeft = $currentKd ? $currentKd->getLockMinutesLeft() : 0;
                            $isLockedByMe = ($activeWorker !== null && $lockedBy === $activeWorker);
                        @endphp

                        {{-- Fitur Anti-Tabrakan Akun: Active Session Lock --}}
                        @if($isKdLocked)
                            <div class="alert alert-warning py-1 px-2 mb-2 d-flex justify-content-between align-items-center rounded-2 border-warning shadow-xs" style="font-size: 11px;">
                                <span class="text-truncate me-1 text-dark">
                                    <i class="bi bi-shield-lock-fill text-danger me-1"></i> <b>DIKUNCI:</b> {{ $lockedBy }} ({{ $lockMinsLeft }}m)
                                </span>
                                @if($isLockedByMe || $isAdmin)
                                    <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0 fw-bold btn-toggle-lock text-nowrap" data-kd="{{ $kd }}" title="Buka Kunci KD ini">
                                        <i class="bi bi-unlock"></i> Lepas
                                    </button>
                                @endif
                            </div>
                        @endif

                        @if($readyCount > 0)
                            @php
                                $repliedAt = $currentKd ? $currentKd->replied_at : null;
                                $minsSinceReply = $repliedAt ? abs((int) round(now()->diffInMinutes($repliedAt))) : null;
                            @endphp
                            @if($repliedAt)
                                @if($minsSinceReply < $maxWorkMinutes)
                                    <div class="alert alert-info py-1 px-2 mb-2 d-flex justify-content-between align-items-center rounded-2 border-0 shadow-xs" style="font-size: 11px;">
                                        <span class="text-truncate me-1">
                                            <i class="bi bi-person-check-fill text-primary me-1"></i> Dibalas: <b>{{ $currentKd->replied_by ?: 'Operator' }}</b>
                                        </span>
                                        <span class="badge bg-primary text-white text-nowrap" title="Sisa batas waktu pengerjaan sebelum spam overdue">Tenggat {{ max(0, $maxWorkMinutes - $minsSinceReply) }}m</span>
                                    </div>
                                @else
                                    <div class="alert alert-danger py-1 px-2 mb-2 d-flex justify-content-between align-items-center rounded-2 border-danger shadow-xs" style="font-size: 11px;">
                                        <span class="text-truncate me-1 fw-bold text-danger">
                                            <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> OVERDUE ({{ $minsSinceReply }}m)
                                        </span>
                                        <span class="badge bg-danger text-white text-nowrap">Spam {{ $spamOverdueInterval }}m</span>
                                    </div>
                                @endif
                            @else
                                <div class="alert alert-warning py-1 px-2 mb-2 d-flex justify-content-between align-items-center rounded-2 border-0 shadow-xs" style="font-size: 11px;">
                                    <span class="text-truncate me-1 text-dark">
                                        <i class="bi bi-bell-fill text-warning me-1"></i> Belum Dibalas (Spam {{ $spamUnrepliedInterval }}m)
                                    </span>
                                    <button type="button" class="btn btn-xs btn-outline-dark rounded-pill px-2 py-0 fw-bold btn-ack-kd text-nowrap" data-kd="{{ $kd }}" title="Tandai Anda sedang mengerjakan KD ini">
                                        <i class="bi bi-hand-thumbs-up me-1"></i>OTW
                                    </button>
                                </div>
                            @endif
                        @endif

                        <!-- Ringkasan Padat: Akun, Siap Panen, & Timer Cooldown -->
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2" style="font-size: 13px;">
                            <span class="text-muted">
                                <i class="bi bi-envelope-paper me-1"></i><b>{{ $totalAkun }}</b> Email <span class="text-muted">({{ $totalChars }} Char)</span>
                            </span>
                            <span class="fw-bold {{ $readyCount > 0 ? 'text-success' : 'text-secondary' }} text-nowrap">
                                <i class="bi {{ $readyCount > 0 ? 'bi-check-circle-fill' : 'bi-clock' }} me-1"></i>{{ $readyCount }} Siap
                            </span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2 text-nowrap" style="font-size: 13px;">
                            <span class="fw-bold {{ $cooldownText ? 'text-warning' : 'text-success' }}" data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}">
                                @if($cooldownText)
                                    <i class="bi bi-stopwatch text-warning me-1"></i>Tunggu <b>{{ $cooldownText }}</b>
                                @else
                                    <i class="bi bi-check2-circle me-1"></i>Semua Siap!
                                @endif
                            </span>
                            <button type="button" class="btn btn-outline-info btn-xs py-0 px-2 fw-bold rounded-pill" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalExtendCdKD{{ $kd }}" title="Tambah jeda waktu jika ada kendala molor (+CD)">
                                <i class="bi bi-plus-circle me-1"></i>+CD
                            </button>
                        </div>

                        <!-- REKAP LOG JOKI KD INI (Ringkas) -->
                        <div class="bg-light p-2 rounded mb-2 border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted fw-bold" style="font-size: 11px;">
                                    <i class="bi bi-people-fill text-primary me-1"></i>LOG JOKI
                                </span>
                                @if($isAdmin)
                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none text-muted" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalAdjustKD{{ $kd }}">
                                    <i class="bi bi-sliders me-1"></i>Adjust
                                </button>
                                @endif
                            </div>

                            <div class="row g-2">
                                @forelse($knownWorkers as $wName)
                                    @php
                                        $wStat = $kdStatList->firstWhere('worker_name', $wName);
                                        $wCount = $wStat ? $wStat->farm_count : 0;
                                        $colClass = count($knownWorkers) === 1 ? 'col-12' : 'col-6';
                                    @endphp
                                    <div class="{{ $colClass }}">
                                        <div class="bg-white p-2 rounded border shadow-xs">
                                            <div class="d-flex justify-content-between align-items-center {{ $isAdmin ? 'mb-1' : '' }}">
                                                <span class="text-muted fw-bold text-truncate me-1" style="font-size: 11px;">
                                                    <i class="bi bi-person-fill text-primary"></i> {{ $wName }}
                                                </span>
                                                <span class="fs-4 fw-bold text-primary lh-1 text-nowrap" style="font-size: 1rem !important;">{{ $wCount }}<span class="fs-6 text-muted fw-normal" style="font-size: 0.78rem !important;">x</span></span>
                                            </div>
                                            @if($isAdmin)
                                            <div class="d-flex justify-content-end gap-1">
                                                <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST" class="m-0 form-adjust-log">
                                                    @csrf
                                                    <input type="hidden" name="worker_name" value="{{ $wName }}">
                                                    <input type="hidden" name="action" value="decrement">
                                                    <button type="submit" class="btn btn-xs btn-outline-danger btn-decrement" title="Kurangi 1 (-1)" {{ $wCount <= 0 ? 'disabled' : '' }}>
                                                        -1
                                                    </button>
                                                </form>
                                                <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST" class="m-0 form-adjust-log">
                                                    @csrf
                                                    <input type="hidden" name="worker_name" value="{{ $wName }}">
                                                    <input type="hidden" name="action" value="increment">
                                                    <button type="submit" class="btn btn-xs btn-outline-success btn-increment" title="Tambah 1 (+1)">
                                                        +1
                                                    </button>
                                                </form>
                                                <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST" class="m-0 form-adjust-log" data-confirm="Reset log {{ $wName }} di KD #{{ $kd }} jadi 0?">
                                                    @csrf
                                                    <input type="hidden" name="worker_name" value="{{ $wName }}">
                                                    <input type="hidden" name="action" value="reset">
                                                    <button type="submit" class="btn btn-xs btn-outline-secondary btn-reset" title="Reset ke 0">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </button>
                                                </form>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center text-muted small py-1">
                                        Belum ada operator
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Tombol Aksi Utama + Utility 1 Baris -->
                        <div class="mt-auto d-flex flex-column gap-2">
                            @if($readyCount > 0)
                                <form action="/jadwal/kd/{{ $kd }}/farm" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="worker_name" value="{{ $activeWorker ?? '' }}">
                                    <button type="submit" class="btn btn-danger btn-sm w-100 fw-bold shadow-sm py-2">
                                        <i class="bi bi-lightning-charge-fill me-1"></i>Panen ({{ $readyCount }} Char) &middot; {{ $activeWorker ?: 'Admin (Tanpa +1)' }}
                                    </button>
                                </form>
                            @else
                                <div class="d-flex gap-2">
                                    <button class="btn btn-secondary btn-sm flex-grow-1 fw-bold py-2 text-nowrap" disabled>
                                        <i class="bi bi-clock-history me-1"></i>Cooldown
                                    </button>
                                    {{-- Tombol Get Ready: Force reset cooldown semua char di KD ini --}}
                                    <form action="/jadwal/kd/{{ $kd }}/force-ready" method="POST" class="m-0 form-force-ready">
                                        @csrf
                                        <button type="submit" class="btn btn-warning btn-sm fw-bold px-3 h-100 text-nowrap" title="Selesaikan lebih awal — reset cooldown semua char KD ini jadi siap panen sekarang!">
                                            <i class="bi bi-check2-circle me-1"></i>Get Ready
                                        </button>
                                    </form>
                                </div>
                            @endif

                            <div class="d-flex gap-1 flex-wrap">
                                <button class="btn btn-xs btn-outline-secondary flex-grow-1 py-1 text-nowrap" style="font-size: 11px;" type="button" data-bs-toggle="collapse" data-bs-target="#collapseKD{{ $kd }}" aria-expanded="false">
                                    <i class="bi bi-list-ul me-1"></i>Detail ({{ $totalChars }})
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-dark fw-bold px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalCredsKD{{ $kd }}" title="Data Akun & 1-Click Copy Sandi">
                                    <i class="bi bi-key-fill text-warning"></i><span>Akun</span>
                                </button>
                                @if(!$isKdLocked)
                                    <button type="button" class="btn btn-xs btn-outline-primary fw-bold btn-toggle-lock px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;" data-kd="{{ $kd }}" title="Kunci KD #{{ $kd }} (Saya sedang macul)">
                                        <i class="bi bi-shield-lock"></i><span>Kunci</span>
                                    </button>
                                @elseif($isLockedByMe || $isAdmin)
                                    <button type="button" class="btn btn-xs btn-warning text-dark fw-bold btn-toggle-lock px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;" data-kd="{{ $kd }}" title="Lepas Kunci KD #{{ $kd }}">
                                        <i class="bi bi-unlock-fill"></i><span>Lepas</span>
                                    </button>
                                @else
                                    <button type="button" class="btn btn-xs btn-secondary fw-bold px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;" disabled title="Sedang dikerjakan oleh {{ $lockedBy }}">
                                        <i class="bi bi-lock-fill"></i><span>{{ Str::limit($lockedBy, 6) }}</span>
                                    </button>
                                @endif
                                <button type="button" class="btn btn-xs btn-success fw-bold btn-bot-notify-kd px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;"
                                    data-kd="{{ $kd }}"
                                    title="Kirim Otomatis via Bot Fonnte (Tanpa Buka WhatsApp)">
                                    <i class="bi bi-robot"></i><span>Bot</span>
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-success fw-bold btn-wa-single-kd px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;"
                                    data-kd="{{ $kd }}" 
                                    data-ready="{{ $readyCount }}" 
                                    data-total="{{ $totalChars }}" 
                                    data-cooldown="{{ $cooldownText }}" 
                                    data-cooldown-hours="{{ $kdCooldownHours }}" 
                                    data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}"
                                    data-worker="{{ $activeWorker ?: 'Admin' }}"
                                    title="Buka Chat WhatsApp (Direct WA)">
                                    <i class="bi bi-whatsapp"></i><span>WA</span>
                                </button>
                            </div>

                            <div class="collapse mt-2" id="collapseKD{{ $kd }}">
                                <div class="card card-body bg-light p-2 mb-0 border-0" style="max-height: 220px; overflow-y: auto;">
                                    @foreach($chars as $char)
                                        @php
                                            $charOnCooldown = false;
                                            $charCooldownText = '';
                                            if ($char->last_farmed_at) {
                                                $charEnd = $char->last_farmed_at->copy()->addMinutes($kdCooldownMinutes);
                                                if (now()->lessThan($charEnd)) {
                                                    $charOnCooldown = true;
                                                    $sMenit = now()->diffInMinutes($charEnd);
                                                    $jC = floor($sMenit / 60);
                                                    $mC = $sMenit % 60;
                                                    $charCooldownText = ($jC > 0 ? $jC.'j ' : '') . $mC.'m';
                                                }
                                            }
                                        @endphp
                                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary-subtle small">
                                            <div>
                                                <strong>{{ $char->ign }}</strong>
                                                <div class="text-muted" style="font-size: 11px;">
                                                    @if($char->gameAccount)
                                                        <span class="text-dark">{{ $char->gameAccount->email }}</span>
                                                        @if(($char->gameAccount->status ?: 'aman') !== 'aman')
                                                            @php $cAccMeta = $char->gameAccount->statusMeta(); @endphp
                                                            <span class="badge {{ $cAccMeta['badge'] }} ms-1" style="font-size: 9.5px;" title="{{ $char->gameAccount->status_note ?: $cAccMeta['label'] }}">{{ $cAccMeta['label'] }}</span>
                                                        @endif
                                                        <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1" data-copy="{{ $char->gameAccount->email }}" data-copy-label="Email ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Email">
                                                            <i class="bi bi-clipboard text-primary"></i>
                                                        </button>
                                                        @if($char->gameAccount->password)
                                                            <span class="ms-1 text-secondary">|</span>
                                                            <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1 text-warning fw-bold" data-copy="{{ $char->gameAccount->password }}" data-copy-label="Password ({{ $char->gameAccount->email }})" title="Salin Sandi">
                                                                <i class="bi bi-key-fill"></i> Sandi
                                                            </button>
                                                            <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1 text-dark" data-copy="{{ $char->gameAccount->email }}&#10;{{ $char->gameAccount->password }}" data-copy-label="Email & Sandi ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Email & Sandi sekaligus">
                                                                <i class="bi bi-files"></i>
                                                            </button>
                                                        @endif
                                                    @else
                                                        -
                                                    @endif
                                                    | Farm: <span class="text-primary fw-bold">{{ $char->farm_count }}x</span>
                                                    @if(!empty($char->farmer_stats))
                                                        <span class="text-secondary ms-1">
                                                            (@foreach($char->farmer_stats as $wName => $wCount)
                                                                {{ $wName }}: {{ $wCount }}x{{ !$loop->last ? ', ' : '' }}
                                                            @endforeach)
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div>
                                                @if($charOnCooldown)
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        <span class="badge bg-secondary" style="font-size: 10px;">
                                                            <i class="bi bi-clock"></i> {{ $charCooldownText }}
                                                        </span>
                                                        <button type="button" class="btn btn-xs btn-outline-info rounded-pill px-2 py-0 fw-bold js-open-extend-cd-char" style="font-size: 10px;" data-char-id="{{ $char->id }}" data-char-ign="{{ $char->ign }}" title="Tambah waktu jeda char ini (+CD)">
                                                            +CD
                                                        </button>
                                                        <form action="/akun/char/{{ $char->id }}/force-ready" method="POST" class="d-inline m-0 form-force-ready">
                                                            @csrf
                                                            <button type="submit" class="btn btn-xs btn-warning rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;" title="Reset jeda char ini jadi Siap Panen sekarang!">
                                                                <i class="bi bi-check2"></i> Ready
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <form action="/akun/char/{{ $char->id }}/farm" method="POST" class="d-inline m-0">
                                                        @csrf
                                                        <button type="submit" class="btn btn-xs btn-success rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;" title="Panen Karakter Ini">
                                                            <i class="bi bi-play-fill"></i> Panen
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Atur / Reset Log KD #{{ $kd }} -->
            <div class="modal fade" id="modalAdjustKD{{ $kd }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold"><i class="bi bi-sliders text-primary me-2"></i>Atur & Reset Log KD #{{ $kd }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted small mb-3">Sesuaikan jumlah login jika salah panen, atau reset catatan kerja kembali ke 0.</p>
                            
                            <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">PILIH OPERATOR</label>
                                    <select name="worker_name" class="form-select form-select-sm" required>
                                        @foreach($knownWorkers as $w)
                                            <option value="{{ $w }}">{{ $w }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">AKSI</label>
                                    <select name="action" class="form-select form-select-sm" data-toggle-set-target="#customInputKD{{ $kd }}">
                                        <option value="increment">Tambah 1 (+1)</option>
                                        <option value="decrement">Kurangi 1 (-1)</option>
                                        <option value="reset">Reset Jadi 0</option>
                                        <option value="set">Atur Angka Tertentu (Custom)</option>
                                    </select>
                                </div>
                                <div class="mb-3 d-none" id="customInputKD{{ $kd }}">
                                    <label class="form-label small fw-bold text-muted">JUMLAH BARU</label>
                                    <input type="number" name="custom_count" class="form-control form-control-sm" min="0" placeholder="Contoh: 100">
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="apply_to_chars" value="1" id="applyCheckKD{{ $kd }}" checked>
                                    <label class="form-check-label small text-muted" for="applyCheckKD{{ $kd }}">
                                        Terapkan juga ke masing-masing karakter di KD ini
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                                    <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Atur Cooldown / Waktu Jeda Panen KD #{{ $kd }} -->
            <div class="modal fade" id="modalCooldownKD{{ $kd }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header bg-light py-2">
                            <h6 class="modal-title fw-bold">
                                <i class="bi bi-clock-history text-primary me-1"></i> Jeda Panen KD #{{ $kd }}
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-3">
                            <p class="text-muted small mb-3">
                                Atur siklus jeda waktu hitung mundur panen khusus untuk <b>KD #{{ $kd }}</b>.
                            </p>
                            <form action="/jadwal/kd/{{ $kd }}/set-cooldown" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">WAKTU JEDA (JAM)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.5" min="0.5" max="48" name="cooldown_hours" id="inputCooldownKD{{ $kd }}" class="form-control fw-bold fs-5 text-center text-primary" value="{{ $kdCooldownHours }}" required>
                                        <span class="input-group-text fw-bold">Jam Sekali</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        <button type="button" class="btn btn-xs btn-outline-secondary" data-set-target="#inputCooldownKD{{ $kd }}" data-set-value="1">1 Jam</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" data-set-target="#inputCooldownKD{{ $kd }}" data-set-value="2">2 Jam</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" data-set-target="#inputCooldownKD{{ $kd }}" data-set-value="3">3 Jam</button>
                                        <button type="button" class="btn btn-xs btn-outline-primary fw-bold" data-set-target="#inputCooldownKD{{ $kd }}" data-set-value="4">4 Jam</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" data-set-target="#inputCooldownKD{{ $kd }}" data-set-value="5">5 Jam</button>
                                        <button type="button" class="btn btn-xs btn-outline-secondary" data-set-target="#inputCooldownKD{{ $kd }}" data-set-value="6">6 Jam</button>
                                    </div>
                                </div>
                                <div class="alert alert-info py-2 px-3 small mb-3 border-0 bg-info bg-opacity-10 text-dark">
                                    <i class="bi bi-info-circle me-1 text-primary"></i> <i>Misal diisi 2 jam, maka hitung mundur siap panen KD #{{ $kd }} dihitung 2 jam setelah panen terakhir.</i>
                                </div>

                                @if($isAdmin)
                                <div class="border-top pt-2 mt-2 mb-3">
                                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                                        <input type="hidden" name="is_kd_muted" value="0">
                                        <input class="form-check-input ms-0" type="checkbox" name="is_kd_muted" value="1" id="checkMuteKD{{ $kd }}" {{ $isKdMuted ? 'checked' : '' }} style="cursor: pointer;">
                                        <label class="form-check-label small fw-bold text-dark" for="checkMuteKD{{ $kd }}" style="cursor: pointer;">
                                            <i class="bi bi-moon-stars text-secondary me-1"></i> Matikan CD KD Ini (Mode Tidur)
                                        </label>
                                    </div>
                                    <div class="text-muted small ps-4 mt-1" style="font-size: 11px;">
                                        Bot tidak akan spam WhatsApp khusus untuk KD ini saat jam tidur.
                                    </div>
                                </div>
                                @endif

                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold py-2 shadow-sm">
                                    <i class="bi bi-save me-1"></i> Simpan Jeda KD #{{ $kd }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Tambah Waktu Jeda Saat Ini (Kendala Lapangan / Molor) -->
            <div class="modal fade" id="modalExtendCdKD{{ $kd }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <form action="/jadwal/kd/{{ $kd }}/extend-cooldown" method="POST" class="form-extend-cd">
                            @csrf
                            <div class="modal-header bg-info text-white py-2">
                                <h6 class="modal-title fw-bold">
                                    <i class="bi bi-clock-history me-1"></i> Tambah Waktu Jeda: KD #{{ $kd }}
                                </h6>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-3">
                                <div class="alert alert-info py-2 px-3 small mb-3 border-0 bg-info bg-opacity-10 text-dark">
                                    <i class="bi bi-info-circle-fill text-info me-1"></i>
                                    Gunakan ini jika panen mengalami kendala/molor. Waktu jeda yang sedang berjalan akan <b>ditambah</b> dan <b>hanya berlaku untuk siklus saat ini saja</b>. Setelah panen berikutnya, siklus akan otomatis normal kembali ({{ $kdCooldownHours }} Jam).
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-light rounded border">
                                    <div>
                                        <span class="text-muted small">Status / Sisa Waktu Sekarang:</span>
                                        <div class="fw-bold fs-6 text-dark">{{ $cooldownText ? 'Tunggu ' . $cooldownText : 'Semua Siap Panen' }}</div>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-muted small">Siklus Standar:</span>
                                        <div class="fw-bold text-primary">{{ $kdCooldownHours }} Jam</div>
                                    </div>
                                </div>

                                <!-- Tombol Cepat Menit -->
                                <label class="form-label small fw-bold text-muted mb-1">PILIH CEPAT TAMBAHAN WAKTU:</label>
                                <div class="d-flex gap-1 flex-wrap mb-3">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-quick-minute" data-val="15">+15 Menit</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-quick-minute" data-val="30">+30 Menit</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-quick-minute" data-val="60">+60 Menit (1j)</button>
                                    <button type="button" class="btn btn-sm btn-outline-primary active fw-bold rounded-pill px-3 btn-quick-minute" data-val="80">+80 Menit</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-quick-minute" data-val="90">+90 Menit (1.5j)</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-quick-minute" data-val="120">+120 Menit (2j)</button>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-bold text-muted">ATAU KETIK JUMLAH MENIT:</label>
                                    <div class="input-group">
                                        <input type="number" name="minutes" class="form-control fw-bold fs-5 text-center text-info" value="80" required min="1" max="1440" placeholder="80">
                                        <span class="input-group-text fw-bold">Menit</span>
                                    </div>
                                    <div class="form-text small mt-1" style="font-size: 11px;">
                                        💡 <i>Contoh: Sisa waktu 1.2 jam (~72m) ditambah 80 menit menjadi total ~152 menit.</i>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light p-2 d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-info text-white btn-sm fw-bold px-3">
                                    <i class="bi bi-plus-circle me-1"></i> Terapkan Tambahan Jeda
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal Data Akun & Copy Credentials KD #{{ $kd }} (1-Click Copy) -->
            @include('partials.modal-kd-creds', ['kd' => $kd, 'chars' => $chars])
        @empty
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-3 text-secondary"></i>
                        <h5 class="fw-bold">Belum ada Karakter atau Kingdom</h5>
                        <p class="text-muted mb-3">Silakan tambahkan akun dan karakter terlebih dahulu melalui menu Database Akun.</p>
                        <a href="/akun" class="btn btn-primary"><i class="bi bi-people me-1"></i> Buka Database Akun</a>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Statistik Harian, Mingguan, Bulanan & Target Operator (Ringkas / Collapsible) -->
    @include('partials.operator-recap-card', ['recapStats' => $recapStats, 'recapCollapsible' => true, 'recapCollapseId' => 'collapseJadwalRecapStats'])

    <!-- Modal Pengaturan Bot WhatsApp Otomatis (Fonnte API) -->
    <div class="modal fade" id="modalSettingWA" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white py-2">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-robot me-1"></i> Pengaturan Bot WhatsApp Otomatis (Fonnte)
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <!-- Panduan Singkat Fonnte -->
                    <div class="alert alert-success bg-success-subtle border border-success-subtle py-2 px-3 small mb-3">
                        <div class="fw-bold mb-1"><i class="bi bi-lightning-charge-fill text-success me-1"></i> Cara Pakai Bot Otomatis (100% Gratis):</div>
                        <ol class="ps-3 mb-0" style="font-size: 11px;">
                            <li>Buka & daftar gratis di <a href="https://fonnte.com" target="_blank" rel="noopener noreferrer" class="fw-bold text-success text-decoration-underline">fonnte.com <i class="bi bi-box-arrow-up-right"></i></a>.</li>
                            <li>Scan QR dengan nomor WA Anda (sama seperti buka WhatsApp Web).</li>
                            <li>Salin <b>API Token</b> dari Fonnte dan tempel di bawah ini.</li>
                            <li>Aktifkan <b>Auto-Send</b>: Bot otomatis kirim notif saat KD siap panen tanpa Anda klik manual!</li>
                        </ol>
                    </div>

                    <!-- Input Token Fonnte -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-muted m-0">1. FONNTE API TOKEN</label>
                            <span id="badgeDeviceStatus" class="badge bg-secondary" style="font-size: 10px;">Belum Dicek</span>
                        </div>
                        <!-- Trap browser autofill so it doesn't leak to search bar -->
                        <input type="text" style="display:none" tabindex="-1" autocomplete="username">
                        <input type="password" style="display:none" tabindex="-1" autocomplete="current-password">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-key-fill text-warning"></i></span>
                            <input type="password" id="inputFonnteToken" autocomplete="new-password" class="form-control" placeholder="Tempel Token Fonnte (contoh: a1b2c3d4...)">
                            <button class="btn btn-outline-secondary" type="button" id="btnToggleTokenVisibility" title="Lihat/Sembunyikan Token">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text small" style="font-size: 11px;">
                            Token tersimpan aman di database.
                        </div>
                        <div id="botDeviceHealthBox" class="alert py-2 px-2 mt-2 mb-0 d-none" style="font-size: 11px;"></div>
                    </div>

                    <!-- Input Daftar Backup Token Auto-Failover -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted mb-1">1B. TOKEN CADANGAN / AUTO-FAILOVER (OPSIONAL)</label>
                        <textarea id="inputFonnteBackupTokens" rows="2" class="form-control form-control-sm font-monospace" placeholder="Tempel token cadangan (1 token per baris)..." style="font-size: 12px;"></textarea>
                        <div class="form-text small" style="font-size: 11px;">
                            Jika Token Utama limit/terputus saat mengirim WA, bot otomatis beralih ke Token Cadangan baris paling atas dan menyinkronkan webhook-nya.
                        </div>
                    </div>

                    <!-- Input Nomor WA Tujuan / ID Grup -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-muted m-0">2. NOMOR WA ATAU ID GRUP TUJUAN</label>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 fw-bold" id="btnFetchWAGroups" style="font-size: 11px;">
                                <i class="bi bi-people-fill me-1"></i> Pilih Dari Grup WA
                            </button>
                        </div>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-telephone-fill text-success"></i></span>
                            <input type="text" id="inputSettingWAPhone" class="form-control" placeholder="Contoh: 08123456789 atau 120363xxxx@g.us">
                        </div>
                        
                        <!-- Container List Grup WhatsApp dari Fonnte -->
                        <div id="containerGroupList" class="mt-2 p-2 bg-light border rounded small d-none" style="max-height: 180px; overflow-y: auto;">
                            <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom">
                                <span class="fw-bold text-dark" style="font-size: 11px;"><i class="bi bi-whatsapp text-success me-1"></i>Pilih Grup Tujuan:</span>
                                <button type="button" class="btn-close" style="font-size: 8px;" id="btnCloseGroupList"></button>
                            </div>
                            <div id="groupListItems" class="d-flex flex-column gap-1">
                                <!-- Diisi via Javascript satset.js -->
                            </div>
                        </div>

                        <div class="form-text small" style="font-size: 11px;">
                            Bisa nomor pribadi (<code>08xx</code>), beberapa nomor dipisah koma, atau <b>ID Grup</b> (<code>...120363xxx@g.us</code>).
                        </div>
                    </div>

                    <!-- Switch Auto Send / Mode Tidur -->
                    <div class="card bg-light border-0 p-2 mb-3">
                        <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input ms-0" type="checkbox" role="switch" id="checkAutoNotify" {{ $isAutoNotify ? 'checked' : '' }} style="cursor: pointer; width: 36px; height: 20px;">
                            <label class="form-check-label fw-bold small text-dark" for="checkAutoNotify" id="lblCheckAutoNotify" style="cursor: pointer;">
                                {{ $isAutoNotify ? '🔔 Pengingat Bot CD: AKTIF' : '😴 Mode Tidur: AKTIF (Bot Dimatikan)' }}
                            </label>
                        </div>
                        <div class="text-muted small ps-5 mt-1" style="font-size: 11px;">
                            <b>Keterangan:</b> Saklar ON = Bot aktif kirim pesan WhatsApp saat panen. Saklar OFF = <b>Mode Tidur</b> (Bot istirahat, tidak spam chat saat malam/tidur).
                        </div>
                    </div>

                    <!-- Pengaturan Interval & Batas Waktu Panen -->
                    <div class="card border p-2 mb-3 bg-light">
                        <div class="fw-bold small text-dark mb-2 pb-1 border-bottom">
                            <i class="bi bi-sliders text-primary me-1"></i> ATURAN JEDA SPAM & WAKTU PENGERJAAN
                        </div>

                        <!-- 1. Spam Saat Selesai CD (Belum Dibalas) -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 11px;">
                                1. INTERVAL SPAM SIAP PANEN (BELUM DIBALAS):
                            </label>
                            <div class="input-group input-group-sm mb-1">
                                <input type="number" id="inputSpamUnrepliedInterval" class="form-control text-center fw-bold text-danger" value="{{ $spamUnrepliedInterval ?? 30 }}" min="1" max="1440">
                                <span class="input-group-text fw-bold">Menit Sekali</span>
                            </div>
                            <div class="d-flex gap-1 flex-wrap mb-1">
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-unreplied" data-val="5">5m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-unreplied" data-val="10">10m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-unreplied" data-val="15">15m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-unreplied" data-val="20">20m</button>
                                <button type="button" class="btn btn-xs btn-outline-primary active fw-bold btn-quick-unreplied" data-val="30">30m (Standar)</button>
                            </div>
                            <div class="text-muted" style="font-size: 10px;">
                                Jeda spam bot jika KD sudah siap panen tetapi belum ada yang membalas chat di grup WA.
                            </div>
                        </div>

                        <!-- 2. Batas Waktu Maksimal Ngerjain Setelah Balas OTW -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 11px;">
                                2. BATAS MAKSIMAL WAKTU NGERJAIN (SETELAH BALAS "OTW"):
                            </label>
                            <div class="input-group input-group-sm mb-1">
                                <input type="number" id="inputMaxWorkMinutes" class="form-control text-center fw-bold text-primary" value="{{ $maxWorkMinutes ?? 30 }}" min="1" max="1440">
                                <span class="input-group-text fw-bold">Menit</span>
                            </div>
                            <div class="d-flex gap-1 flex-wrap mb-1">
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-maxwork" data-val="15">15m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-maxwork" data-val="20">20m</button>
                                <button type="button" class="btn btn-xs btn-outline-primary active fw-bold btn-quick-maxwork" data-val="30">30m (Standar)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-maxwork" data-val="45">45m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-maxwork" data-val="60">60m (1 Jam)</button>
                            </div>
                            <div class="text-muted" style="font-size: 10px;">
                                Toleransi waktu bagi joki untuk panen setelah membalas di WA. Bot tidak spam selama periode ini.
                            </div>
                        </div>

                        <!-- 3. Spam Overdue Jika Melewati Batas Waktu -->
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 11px;">
                                3. INTERVAL SPAM OVERDUE (JIKA LEWAT BATAS WAKTU):
                            </label>
                            <div class="input-group input-group-sm mb-1">
                                <input type="number" id="inputSpamOverdueInterval" class="form-control text-center fw-bold text-warning" value="{{ $spamOverdueInterval ?? 15 }}" min="1" max="1440">
                                <span class="input-group-text fw-bold">Menit Sekali</span>
                            </div>
                            <div class="d-flex gap-1 flex-wrap mb-1">
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-overdue" data-val="5">5m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-overdue" data-val="10">10m</button>
                                <button type="button" class="btn btn-xs btn-outline-primary active fw-bold btn-quick-overdue" data-val="15">15m (Standar)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-overdue" data-val="30">30m</button>
                            </div>
                            <div class="text-muted" style="font-size: 10px;">
                                Jika batas waktu ngerjain habis tapi belum diceklis panen di web, bot akan spam tiap berapa menit.
                            </div>
                        </div>

                        <!-- 4. Mode Jam Hening Malam (00:00 - 08:00 WIB) -->
                        <div class="mt-2 pt-2 border-top">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" id="checkQuietHours" {{ ($quietHoursEnabled ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-bold text-dark" for="checkQuietHours" id="lblCheckQuietHours">
                                    🌙 Jam Hening Malam (00:00 - 08:00 WIB)
                                </label>
                            </div>
                            <div class="text-muted" style="font-size: 10px;">
                                Bot otomatis berhenti spam saat jam 12 malam (00:00) dan mulai aktif kembali pukul 08:00 pagi WIB.
                            </div>
                        </div>
                    </div>

                    <!-- Panduan Aturan Spam & Anti-Lupa -->
                    <div class="alert alert-light border small p-2 mb-3 shadow-xs">
                        <div class="fw-bold text-dark mb-1 d-flex align-items-center">
                            <i class="bi bi-shield-check text-success me-1 fs-6"></i> Ringkasan Alur Kerja Bot:
                        </div>
                        <ul class="mb-0 ps-3" style="font-size: 11px;">
                            <li><b>Chat Tunggal (Hemat Token):</b> Notifikasi beberapa KD digabung jadi <b>1 chat WA</b> beserta rincian waktu keterlambatan.</li>
                            <li><b>Siklus CD Bot:</b> Bot langsung memicu spam gabungan saat KD yang paling lama menunggu mencapai batas interval (tidak tertahan KD lain).</li>
                            <li><b>Belum Dibalas:</b> Spam dikirim setiap <b>{{ $spamUnrepliedInterval ?? 30 }} menit sekali</b> (dapat diatur).</li>
                            <li><b>Balas OTW / Siap:</b> Diberi toleransi waktu ngerjain (misal <b>{{ $maxWorkMinutes ?? 30 }} menit</b>) tanpa spam.</li>
                            <li><b>Overdue:</b> Jika lewat batas waktu belum selesai di web, bot otomatis <b>spam tiap {{ $spamOverdueInterval ?? 15 }} menit sekali</b>.</li>
                            <li><b>Jam Hening Malam (00:00 - 08:00 WIB):</b> Spam bot berhenti jam 12 malam dan mulai lagi jam 8 pagi WIB.</li>
                            <li><b>Mode Tidur Manual:</b> Matikan CD di bar atas atau saklar di atas saat tim istirahat (Admin &amp; Operator).</li>
                            <li><b>Kontrol Penuh via WA:</b> Balas <code>!menu</code>, <code>selesai 4180</code>, <code>tambah cd 4180 60m</code>, <code>kunci 4180</code>, <code>!jadwal</code>, <code>!rekap</code>, atau <code>!lapor sventh captcha</code> langsung di grup/DM bot.</li>
                        </ul>
                    </div>

                    <!-- Input Webhook Fonnte untuk Deteksi Balasan -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-muted m-0">3. WEBHOOK FONNTE (DETEKSI BALASAN WA)</label>
                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 fw-bold" id="btnCopyWebhookUrl" style="font-size: 11px;">
                                <i class="bi bi-clipboard me-1"></i> Salin URL
                            </button>
                        </div>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-link-45deg text-info"></i></span>
                            <input type="text" id="inputWebhookUrl" class="form-control" readonly value="{{ url('/api/fonnte/webhook') }}">
                        </div>
                        <div class="form-text small" style="font-size: 11px;">
                            Tempel URL ini di menu <b>Device Settings -> Webhook</b> pada Fonnte & set <b>Auto Read: On</b> agar balasan member grup langsung tercatat otomatis!
                        </div>
                    </div>

                    <!-- Auto-Scheduler Cron 24/7 -->
                    @php
                        $cronMetaInit = $botCronMeta ?? [];
                        $cronStaleInit = $cronMetaInit['is_stale'] ?? true;
                        $cronFailedCard = ($cronMetaInit['last_result_note'] ?? '') === 'failed';
                        $cronCheckedWibInit = $cronMetaInit['checked_at_wib'] ?? '';
                        $cronAgoInit = $cronMetaInit['checked_ago_minutes'] ?? null;
                        $cronSentWibInit = $cronMetaInit['last_sent_at_wib'] ?? '';
                        $cronSentAgoInit = $cronMetaInit['last_sent_ago_minutes'] ?? null;
                        $cronErrInit = $cronMetaInit['last_error'] ?? null;
                    @endphp
                    <div class="card border p-2 mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-muted m-0">4. AUTO-SCHEDULER CRON 24/7 (ANTI TELAT SPAM)</label>
                            <span id="badgeCronStatus" class="badge {{ (!$cronCheckedWibInit || $cronFailedCard) ? 'bg-danger' : ($cronStaleInit ? 'bg-warning text-dark' : 'bg-success') }}" style="font-size: 10px;">
                                @if(!$cronCheckedWibInit)
                                    Belum Pernah Jalan
                                @elseif($cronFailedCard)
                                    Gagal Kirim WA ({{ $cronAgoInit <= 0 ? 'Baru saja' : "{$cronAgoInit}m lalu" }})
                                @elseif($cronStaleInit)
                                    Terlambat ({{ $cronAgoInit }}m lalu)
                                @else
                                    Aktif ({{ $cronAgoInit <= 0 ? 'Baru saja' : "{$cronAgoInit}m lalu" }})
                                @endif
                            </span>
                        </div>
                        <div id="cronStatusDetail" class="text-muted mb-2" style="font-size: 11px;">
                            @if($cronCheckedWibInit)
                                Cek terakhir: <b>{{ $cronCheckedWibInit }}</b> via <b>{{ $cronMetaInit['source'] ?? '-' }}</b> · Spam WA terakhir: <b>{{ $cronSentWibInit ? "{$cronSentWibInit} ({$cronSentAgoInit}m lalu)" : 'Belum ada' }}</b>
                                @if($cronErrInit)
                                    <div class="text-danger fw-semibold mt-1">❌ Error terakhir: {{ $cronErrInit }}</div>
                                @endif
                            @else
                                ⚠️ <b>Scheduler eksternal belum pernah memanggil URL cron.</b> Pasang di <b>cron-job.org</b> agar bot tetap spam 24/7 walau tab browser ditutup.
                            @endif
                        </div>
                        <div class="input-group input-group-sm mb-2">
                            <span class="input-group-text bg-white"><i class="bi bi-clock-history text-primary"></i></span>
                            <input type="text" id="inputCronUrl" class="form-control font-monospace" readonly value="{{ $isAdmin ? ($cronUrl ?? url('/api/bot/cron')) : url('/api/bot/cron') }}" style="font-size: 11px;">
                            <button type="button" class="btn btn-outline-secondary fw-bold" id="btnCopyCronUrl" style="font-size: 11px;">
                                <i class="bi bi-clipboard me-1"></i> Salin
                            </button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="text-muted" style="font-size: 10px; flex: 1;">
                                <b>Penting:</b> GitHub Actions gratis sering menunda jadwal <code>*/5</code> hingga 8–16 jam. Untuk spam konsisten 24/7, pasang URL di atas di <a href="https://cron-job.org" target="_blank" rel="noopener noreferrer" class="fw-bold">cron-job.org</a> tiap <b>5 menit</b>.
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-primary fw-bold py-1 px-2" id="btnRunCronNow">
                                <i class="bi bi-play-fill me-1"></i> Cek Spam Sekarang
                            </button>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="d-flex flex-column gap-2">
                        <button type="button" class="btn btn-primary btn-sm fw-bold py-2 shadow-sm" id="btnSaveBotSettings">
                            <i class="bi bi-save me-1"></i> Simpan Pengaturan Bot
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-success btn-sm flex-grow-1 fw-bold" id="btnTestBotSend">
                                <i class="bi bi-send-check me-1"></i> Tes Kirim Pesan via Bot
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnTestDeviceConn" title="Cek status koneksi WA ke Fonnte">
                                <i class="bi bi-broadcast me-1"></i> Cek Device
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Shared Modal Extend CD Single Char (1 modal dinamis agar HTML ringan & satset) -->
<div class="modal fade" id="modalExtendCdCharShared" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <form action="#" method="POST" class="form-extend-cd" id="formExtendCdCharShared">
                @csrf
                <div class="modal-header bg-info text-white py-2">
                    <h6 class="modal-title fw-bold" style="font-size: 13px;">
                        <i class="bi bi-clock-history me-1"></i> +Jeda: <span id="extendCdCharSharedTitle">-</span>
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <p class="text-muted small mb-2" style="font-size: 11px;">
                        Tambah waktu jeda khusus char ini (hanya untuk siklus ini):
                    </p>
                    <div class="input-group input-group-sm mb-2">
                        <input type="number" name="minutes" id="extendCdCharSharedMinutes" class="form-control text-center fw-bold" value="60" required min="1" max="1440">
                        <span class="input-group-text">Menit</span>
                    </div>
                    <div class="d-flex gap-1 flex-wrap mb-2">
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-minute" data-val="30">+30m</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-minute" data-val="60">+60m</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-minute" data-val="80">+80m</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-minute" data-val="120">+2j</button>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-secondary btn-xs" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-white btn-xs fw-bold">Tambah Jeda</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.modal-all-creds', ['accounts' => $accounts ?? collect()])

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="/js/satset.js?v={{ @filemtime(public_path('js/satset.js')) ?: 1 }}"></script>
<script>
(function() {
    'use strict';

    // 1. AJAX Handler untuk tombol Get Ready (Force Reset Cooldown KD)
    document.querySelectorAll('form.form-force-ready').forEach(form => {
        form.addEventListener('submit', async function(e) {
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';

            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Loading...';
            }

            try {
                const formData = new FormData(form);
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (response.ok && data.success) {
                    sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                    const toast = document.createElement('div');
                    toast.className = 'alert alert-success alert-dismissible position-fixed shadow-lg border-0 fw-bold';
                    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px; font-size: 13px;';
                    toast.innerHTML = `<i class="bi bi-check-circle-fill me-2"></i>${data.message}<button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>`;
                    document.body.appendChild(toast);
                    setTimeout(() => { window.location.reload(); }, 500);
                } else {
                    form.dataset.submitting = 'false';
                    alert(data.message || 'Gagal melakukan Get Ready');
                    if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
                }
            } catch (err) {
                form.dataset.submitting = 'false';
                form.submit();
            }
        });
    });

    // 2. Handler Cepat Menit & AJAX Submit untuk Tambah Waktu Jeda (+CD)
    document.addEventListener('click', function(e) {
        const quickBtn = e.target.closest('.btn-quick-minute');
        if (!quickBtn) return;
        const modal = quickBtn.closest('.modal');
        if (!modal) return;
        const inputMinutes = modal.querySelector('input[name="minutes"]');
        if (inputMinutes) {
            inputMinutes.value = quickBtn.dataset.val;
            modal.querySelectorAll('.btn-quick-minute').forEach(b => {
                b.classList.remove('active', 'btn-outline-primary', 'fw-bold');
                b.classList.add('btn-outline-secondary');
            });
            quickBtn.classList.remove('btn-outline-secondary');
            quickBtn.classList.add('active', 'btn-outline-primary', 'fw-bold');
        }
    });

    document.querySelectorAll('form.form-extend-cd').forEach(form => {
        form.addEventListener('submit', async function(e) {
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';

            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Menyimpan...';
            }

            try {
                const formData = new FormData(form);
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (response.ok && data.success) {
                    sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                    const toast = document.createElement('div');
                    toast.className = 'alert alert-info alert-dismissible position-fixed shadow-lg border-0 fw-bold';
                    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 320px; font-size: 13px;';
                    toast.innerHTML = `<i class="bi bi-clock-history me-2"></i>${data.message}<button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>`;
                    document.body.appendChild(toast);
                    setTimeout(() => { window.location.reload(); }, 600);
                } else {
                    form.dataset.submitting = 'false';
                    alert(data.message || 'Gagal menambah waktu jeda');
                    if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
                }
            } catch (err) {
                form.dataset.submitting = 'false';
                form.submit();
            }
        });
    });

    // 3. AJAX Handler Toggle Cepat Bot CD (Mode Tidur) - Admin & Operator
    const btnToggleBotCD = document.getElementById('btnToggleBotCD');
    if (btnToggleBotCD) {
        btnToggleBotCD.addEventListener('click', async function() {
            if (btnToggleBotCD.disabled) return;
            btnToggleBotCD.disabled = true;
            const origHtml = btnToggleBotCD.innerHTML;
            btnToggleBotCD.innerHTML = '<span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;"></span>';

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch('/bot/toggle-auto-notify', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                    const toast = document.createElement('div');
                    toast.className = 'alert ' + (data.is_auto_notify ? 'alert-success' : 'alert-dark') + ' alert-dismissible position-fixed shadow-lg border-0 fw-bold';
                    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 320px; font-size: 13px;';
                    toast.innerHTML = `<i class="bi ${data.is_auto_notify ? 'bi-bell-fill' : 'bi-moon-stars-fill'} me-2"></i>${data.message}<button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>`;
                    document.body.appendChild(toast);
                    setTimeout(() => { window.location.reload(); }, 600);
                } else {
                    btnToggleBotCD.disabled = false;
                    btnToggleBotCD.innerHTML = origHtml;
                    alert(data.message || 'Gagal mengubah status Bot CD');
                }
            } catch (err) {
                btnToggleBotCD.disabled = false;
                btnToggleBotCD.innerHTML = origHtml;
                alert('Gagal menghubungi server');
            }
        });
    }

    // 6. Restore scroll position after reload (satset UX)
    const savedScroll = sessionStorage.getItem('satset_scroll_pos');
    if (savedScroll) {
        window.scrollTo(0, parseInt(savedScroll, 10));
        sessionStorage.removeItem('satset_scroll_pos');
    }
})();
</script>
<x-rois.command-palette app="rok-db" />
</body>
</html>