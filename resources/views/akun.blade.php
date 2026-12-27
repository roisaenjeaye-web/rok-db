<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Database Akun - RoK Joki</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/mobile.css">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#141d2b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <style>
        body { background-color: var(--rois-bg); font-family: var(--rois-font-sans); overflow-x: hidden; }
        .sidebar { min-height: 100vh; width: 250px; background-color: #212529; position: fixed; top: 0; left: 0; padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); display: flex; flex-direction: column; justify-content: space-between; z-index: 100; }
        .sidebar .brand { color: #fff; font-size: 22px; font-weight: 700; text-align: center; margin-bottom: 30px; letter-spacing: 1px; }
        .sidebar .brand span { color: #0d6efd; }
        .sidebar a { color: #adb5bd; text-decoration: none; padding: 12px 20px; display: block; font-weight: 500; transition: 0.3s; margin-bottom: 5px; }
        .sidebar a:hover, .sidebar a.active { background-color: #0d6efd; color: #fff; border-radius: 0 25px 25px 0; margin-right: 20px; }
        .sidebar a i { margin-right: 10px; font-size: 1.1rem; }
        .content { margin-left: 250px; padding: 30px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); margin-bottom: 20px; }
        .card-header { background-color: #fff; border-bottom: 1px solid #edf2f9; font-weight: 600; border-radius: 10px 10px 0 0 !important; padding: 15px 20px; }
        .btn-xs { padding: 0.15rem 0.4rem; font-size: 0.75rem; line-height: 1.2; border-radius: 0.2rem; }
    </style>
    <link rel="stylesheet" href="/css/soft-theme.css?v=20261228v2">
    <script src="https://instant.page/5.2.0" type="module" integrity="sha384-jnZyxPjiCGnKDdQRvtnynQt35ypydvQSTmbVYTu29Mtxu5VEVPvyFMDZTnQMrndN"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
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
        <a href="/akun" class="active"><i class="bi bi-people"></i> Database Akun</a>
        <a href="/jadwal"><i class="bi bi-alarm"></i> Jadwal Farm (KD)</a>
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

<div class="content" id="akunContentRoot" data-existing-emails="{{ json_encode($accounts->mapWithKeys(fn($a) => [strtolower(trim($a->email)) => $a->id])) }}">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark m-0">Database Akun &amp; Karakter</h3>
            <p class="text-muted small mb-0">Kelola akun Gmail, suntik karakter massal, dan monitoring per Kingdom</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($isAdmin)
                <span class="badge bg-danger px-2 py-1" style="font-size: 11px;" title="Anda login sebagai Admin">
                    <i class="bi bi-shield-lock-fill me-1"></i>Admin
                </span>
            @endif
            <button type="button" class="btn btn-outline-secondary btn-sm btn-satset-refresh" title="Refresh Data Terbaru">
                <i class="bi bi-arrow-clockwise me-1"></i><span class="d-none d-sm-inline">Refresh</span>
            </button>
            <button type="button" class="btn btn-dark btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalAllCreds" title="Cari & 1-Click Copy Gmail + Password">
                <i class="bi bi-key-fill text-warning me-1"></i> Copy Akun
            </button>
            <a href="/jadwal" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-alarm me-1"></i> Ke Jadwal Farm
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Terjadi kesalahan input:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <!-- Kolom Form (Tambah Akun & Suntik Char) -->
        <div class="col-lg-4 order-2 order-lg-1">
            <div class="card mb-4 shadow-sm">
                <div class="card-header text-primary"><i class="bi bi-google me-1"></i> 1. Tambah Akun Gmail</div>
                <div class="card-body p-4">
                    <form action="/akun/tambah" method="POST" id="formAddGmailAccount">
                        @csrf
                        <div class="mb-3">
                            <input type="email" id="inputAddGmail" class="form-control input-check-dup-email @error('email') is-invalid @enderror" data-current-id="" name="email" value="{{ old('email') }}" required placeholder="Email (Contoh: rois@gmail.com)" autocomplete="off">
                            <div class="invalid-feedback small fw-semibold {{ $errors->has('email') ? 'd-block' : 'd-none' }}" data-dup-feedback>
                                {{ $errors->first('email') ?: 'Gmail ini sudah terdaftar dan tidak bisa diinput ulang.' }}
                            </div>
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="password" placeholder="Password (Opsional)">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control" name="notes" value="{{ old('notes') }}" placeholder="Catatan (Bind Lilith, dll)">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold" id="btnSubmitAddGmail" data-default-html='<i class="bi bi-plus-circle me-1"></i> Simpan Akun'><i class="bi bi-plus-circle me-1"></i> Simpan Akun</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header text-success"><i class="bi bi-person-plus-fill me-1"></i> 2. Suntik Char Massal</div>
                <div class="card-body p-4">
                    <form action="/akun/tambah-char" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">PILIH AKUN GMAIL</label>
                            <select class="form-select" name="game_account_id" required aria-label="Pilih Akun Game">
                                <option value="">-- Pilih Email --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->email }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">KD CHAR</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">#</span>
                                    <input type="number" class="form-control" name="kd_number" required placeholder="2357">
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">JML CHAR</label>
                                <input type="number" class="form-control" name="jumlah" required min="1" value="1" aria-label="Jumlah Karakter">
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-muted small fw-bold">IGN (OPSIONAL)</label>
                            <input type="text" class="form-control" name="ign" placeholder="Misal: Farm KD 2359">
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-bold"><i class="bi bi-rocket-takeoff me-1"></i> Suntik Char</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm mb-4 cred-search-scope" id="listKelolaAkun">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
                    <span class="text-dark fw-bold small"><i class="bi bi-person-lines-fill text-primary me-1"></i> 3. Kelola Akun Gmail (<span class="cred-visible-count">{{ $accounts->count() }} Akun</span>)</span>
                    <div class="d-flex align-items-center gap-1">
                        @if($accounts->count() > 0)
                            <button type="button" class="btn btn-xs btn-dark btn-copy-all-creds" data-target-list="#listKelolaAkun" data-format="pipe" title="Salin semua Gmail & Password">
                                <i class="bi bi-files"></i> Salin Semua
                            </button>
                        @endif
                        <button class="btn btn-xs btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAllAccounts" aria-label="Tampilkan atau sembunyikan semua akun">
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    </div>
                </div>
                <div class="collapse show" id="collapseAllAccounts">
                    <div class="px-2 pt-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="search" class="form-control border-start-0 input-search-creds" data-target-list="#listKelolaAkun" placeholder="Cari Gmail, KD, atau catatan...">
                        </div>
                    </div>
                    <div class="card-body p-2" style="max-height: 380px; overflow-y: auto;">
                        @forelse($accounts as $acc)
                            @php
                                $accSearch = strtolower($acc->email . ' ' . ($acc->notes ?? '') . ' ' . $acc->characters->pluck('kd_number')->unique()->map(fn($k) => 'kd ' . $k . ' #' . $k)->implode(' ') . ' ' . $acc->characters->pluck('ign')->implode(' '));
                            @endphp
                            <div class="p-2 border rounded bg-white mb-2 shadow-xs cred-account-item"
                                 data-search="{{ $accSearch }}"
                                 data-email="{{ $acc->email }}"
                                 data-password="{{ $acc->password ?? '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="text-truncate" style="max-width: 72%;">
                                        <div class="fw-bold small text-truncate text-dark d-flex align-items-center gap-1">
                                            <span class="text-truncate">{{ $acc->email }}</span>
                                            @php $accMeta = $acc->statusMeta(); @endphp
                                            @if(($acc->status ?: 'aman') !== 'aman')
                                                <span class="badge {{ $accMeta['badge'] }}" style="font-size: 9.5px;" title="{{ $acc->status_note ?: $accMeta['label'] }}">{{ $accMeta['label'] }}</span>
                                            @endif
                                        </div>
                                        <div class="text-muted d-flex flex-wrap align-items-center gap-1" style="font-size: 11px;">
                                            @if($acc->password)
                                                <i class="bi bi-key text-warning"></i>
                                                <span id="maskSideAccPass{{ $acc->id }}" data-real-pass="{{ $acc->password }}" data-revealed="0">••••••</span>
                                                <button type="button" class="btn btn-link btn-xs p-0 text-secondary btn-toggle-mask-pass" data-mask-target="maskSideAccPass{{ $acc->id }}" title="Lihat Password"><i class="bi bi-eye"></i></button>
                                                <span>|</span>
                                            @endif
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10.5px;">{{ $acc->characters->count() }} Char</span>
                                            @if($acc->notes)
                                                <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 10.5px;">{{ $acc->notes }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <button type="button" class="btn btn-xs btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $acc->id }}" title="Edit Akun & Kelola Karakter">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form action="/akun/{{ $acc->id }}/hapus" method="POST" class="m-0 d-inline" data-confirm="Yakin ingin menghapus akun {{ $acc->email }} beserta SEMUA karakternya? Data tidak bisa dikembalikan!">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus Akun">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-2 pt-1 border-top">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-copy-cred"
                                            data-copy="{{ $acc->email }}"
                                            data-copy-label="Email ({{ $acc->email }})"
                                            title="Salin Email">
                                        <i class="bi bi-clipboard me-1"></i>Email
                                    </button>
                                    @if($acc->password)
                                        <button type="button" class="btn btn-xs btn-outline-warning text-dark py-0 px-2 btn-copy-cred"
                                                data-copy="{{ $acc->password }}"
                                                data-copy-label="Password ({{ $acc->email }})"
                                                title="Salin Password">
                                            <i class="bi bi-key me-1"></i>Sandi
                                        </button>
                                        <button type="button" class="btn btn-xs btn-dark py-0 px-2 btn-copy-cred ms-auto"
                                                data-copy="{{ $acc->email }}&#10;{{ $acc->password }}"
                                                data-copy-label="Email & Sandi ({{ $acc->email }})"
                                                title="Salin Email & Password sekaligus">
                                            <i class="bi bi-files me-1"></i>Dua-duanya
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-3 text-muted small">Belum ada akun terdaftar</div>
                        @endforelse
                        <div class="text-center py-3 text-muted small d-none cred-empty-state">Tidak ada akun yang cocok</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Data Akun & Char Dikategorikan per KD (Format Card Ringkas seperti Jadwal) -->
        <div class="col-lg-8 order-1 order-lg-2 mb-4 mb-lg-0">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark m-0"><i class="bi bi-grid-fill text-primary me-2"></i>Daftar Akun per Kingdom</h5>
                <span class="badge bg-secondary-subtle text-secondary border">Total: {{ $groupedByKD->count() }} Kingdom</span>
            </div>

            <div class="row g-3">
                @forelse ($groupedByKD as $kd => $kdChars)
                    @php
                        $kdCooldownHours = isset($kingdoms[$kd]) ? (float)$kingdoms[$kd]->cooldown_hours : 4.0;
                        $kdCooldownMinutes = (int) round($kdCooldownHours * 60);

                        $totalChars = $kdChars->count();
                        $uniqueAccs = $kdChars->pluck('game_account_id')->unique();
                        $totalAkun = $uniqueAccs->count();
                        $readyCount = 0;
                        $maxCooldownEnd = null;

                        foreach ($kdChars as $c) {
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
                            $sisaMenit = now()->diffInMinutes($maxCooldownEnd);
                            $jam = floor($sisaMenit / 60);
                            $menit = $sisaMenit % 60;
                            $cooldownText = ($jam > 0 ? $jam.'j ' : '') . $menit.'m';
                        }

                        $accountsInKd = $kdChars->groupBy('game_account_id');
                    @endphp

                    <div class="col-md-6 mb-2 kd-card-wrapper" data-kd="{{ $kd }}" data-has-ready="{{ $readyCount > 0 ? 'true' : 'false' }}">
                        <div class="card h-100 border-top border-4 {{ $readyCount > 0 ? 'border-danger' : 'border-secondary' }} shadow-sm">
                            <div class="card-header d-flex justify-content-between align-items-center bg-light py-2">
                                <div class="d-flex align-items-center gap-2 text-nowrap">
                                    <h6 class="m-0 fw-bold {{ $readyCount > 0 ? 'text-danger' : 'text-secondary' }}" style="font-size: 15px;">
                                        <i class="bi bi-geo-alt-fill"></i> KD #{{ $kd }}
                                    </h6>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1" style="font-size: 11px;">
                                        <i class="bi bi-clock-history me-1"></i>{{ $kdCooldownHours }}j
                                    </span>
                                </div>
                                <div class="kd-status-badge text-nowrap">
                                    @if($readyCount == 0)
                                        <span class="badge bg-secondary"><i class="bi bi-lock-fill"></i> Cooldown</span>
                                    @else
                                        <span class="badge bg-success"><i class="bi bi-unlock-fill"></i> Ready</span>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="card-body d-flex flex-column p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2" style="font-size: 13px;">
                                    <span class="text-muted fw-semibold"><i class="bi bi-envelope-paper me-1"></i>Total Akun</span>
                                    <span class="fw-bold">{{ $totalAkun }} Email <span class="text-muted fw-normal">({{ $totalChars }} Char)</span></span>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2" style="font-size: 13px;">
                                    <span class="text-muted fw-semibold"><i class="bi bi-check-circle-fill text-success me-1"></i>Siap Panen</span>
                                    <span class="fw-bold text-success">{{ $readyCount }} Char</span>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3" style="font-size: 13px;">
                                    <span class="text-muted fw-semibold"><i class="bi bi-stopwatch-fill text-warning me-1"></i>Jeda Terlama</span>
                                    <span class="fw-bold {{ $cooldownText ? 'text-warning' : 'text-success' }}" data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}">
                                        {{ $cooldownText ? 'Tunggu ' . $cooldownText : 'Semua Siap!' }}
                                    </span>
                                </div>

                                <!-- Tombol Aksi & Rincian -->
                                <div class="d-flex flex-column gap-2 mt-auto">
                                    @if($readyCount > 0)
                                        <form action="/jadwal/kd/{{ $kd }}/farm" method="POST" class="m-0">
                                            @csrf
                                            <input type="hidden" name="worker_name" value="{{ $activeWorker ?? '' }}">
                                            <button type="submit" class="btn btn-danger btn-sm w-100 fw-bold shadow-sm py-2">
                                                <i class="bi bi-lightning-charge-fill me-1"></i> Panen Serentak ({{ $readyCount }} Char){{ $isAdmin && empty($activeWorker) ? ' · Tanpa +1' : '' }}
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-secondary btn-sm w-100 fw-bold py-2" disabled>
                                            <i class="bi bi-clock-history me-1"></i> Sedang Cooldown
                                        </button>
                                    @endif

                                    <div class="d-flex gap-1">
                                        <button class="btn btn-xs btn-outline-secondary flex-grow-1 py-1 text-nowrap" style="font-size: 11px;" type="button" data-bs-toggle="collapse" data-bs-target="#collapseKD{{ $kd }}" aria-expanded="false">
                                            <i class="bi bi-list-ul me-1"></i> Detail ({{ $totalChars }})
                                        </button>
                                        <button type="button" class="btn btn-xs btn-outline-dark fw-bold px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalCredsKD{{ $kd }}" title="Data Akun & 1-Click Copy Gmail / Sandi">
                                            <i class="bi bi-key-fill text-warning"></i> <span>Akun</span>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-success fw-bold btn-bot-notify-kd px-2 py-1 d-flex align-items-center gap-1 text-nowrap" style="font-size: 11px;"
                                            data-kd="{{ $kd }}"
                                            title="Kirim Otomatis via Bot Fonnte (Tanpa Buka WhatsApp)">
                                            <i class="bi bi-robot"></i> <span>Bot</span>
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
                                            <i class="bi bi-whatsapp"></i> <span style="font-size: 11px;">WA</span>
                                        </button>
                                    </div>

                                    <!-- Collapse Rincian Akun & Karakter di KD ini -->
                                    <div class="collapse mt-2" id="collapseKD{{ $kd }}">
                                        <div class="card card-body bg-light p-2 mb-0 border" style="max-height: 260px; overflow-y: auto;">
                                            @foreach($accountsInKd as $accId => $charsOfAcc)
                                                @php
                                                    $acc = $charsOfAcc->first()->gameAccount;
                                                    $canBulkFarm = false;
                                                    foreach($charsOfAcc as $c) {
                                                        if(!$c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($kdCooldownMinutes))) {
                                                            $canBulkFarm = true;
                                                            break;
                                                        }
                                                    }
                                                @endphp
                                                <div class="bg-white border rounded p-2 mb-2 shadow-xs">
                                                    <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom flex-wrap gap-1">
                                                        <div class="text-truncate me-1 d-flex align-items-center gap-1 flex-wrap" style="font-size: 11px;">
                                                            <b class="text-dark"><i class="bi bi-envelope-fill text-primary me-1"></i> {{ $acc->email ?? 'Akun' }}</b>
                                                            @if($acc)
                                                                @php $accMeta = $acc->statusMeta(); @endphp
                                                                <span class="badge {{ $accMeta['badge'] }}" style="font-size: 9.5px;" title="{{ $acc->status_note ?: $accMeta['label'] }}">
                                                                    <i class="bi {{ $accMeta['icon'] }}"></i> {{ $accMeta['label'] }}
                                                                </span>
                                                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1" data-copy="{{ $acc->email }}" data-copy-label="Email ({{ $acc->email }})" data-copy-compact title="Salin Email">
                                                                    <i class="bi bi-clipboard text-primary"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-link text-primary p-0 ms-1" style="font-size: 11px; text-decoration: none;" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $acc->id }}" title="Edit Akun & Status">
                                                                    <i class="bi bi-pencil-square"></i>
                                                                </button>
                                                            @endif
                                                            @if($acc && $acc->password)
                                                                <span class="ms-1 text-muted">
                                                                    <i class="bi bi-key-fill text-warning"></i>
                                                                    <span id="maskKdAccPass{{ $kd }}_{{ $acc->id }}" data-real-pass="{{ $acc->password }}" data-revealed="0">••••••</span>
                                                                    <button type="button" class="btn btn-xs btn-link p-0 text-secondary btn-toggle-mask-pass" data-mask-target="maskKdAccPass{{ $kd }}_{{ $acc->id }}" title="Tampilkan Password"><i class="bi bi-eye"></i></button>
                                                                </span>
                                                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none text-muted ms-1 small btn-copy-cred" data-copy="{{ $acc->password }}" data-copy-label="Password ({{ $acc->email }})" data-copy-compact title="Salin Sandi">
                                                                    <i class="bi bi-key text-warning"></i> <i class="bi bi-clipboard text-secondary" style="font-size: 9px;"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none text-dark ms-1 btn-copy-cred" data-copy="{{ $acc->email }}&#10;{{ $acc->password }}" data-copy-label="Email & Sandi ({{ $acc->email }})" data-copy-compact title="Salin Email & Sandi sekaligus">
                                                                    <i class="bi bi-files"></i>
                                                                </button>
                                                            @endif
                                                            @if($acc && $acc->notes)
                                                                <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 10.5px;">{{ $acc->notes }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1">
                                                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 10.5px;">{{ $charsOfAcc->count() }} Char</span>
                                                            @if($canBulkFarm && $acc)
                                                                <form action="/akun/char-bulk/farm" method="POST" class="m-0 d-inline">
                                                                    @csrf
                                                                    <input type="hidden" name="game_account_id" value="{{ $acc->id }}">
                                                                    <input type="hidden" name="kd_number" value="{{ $kd }}">
                                                                    <button type="submit" class="btn btn-xs btn-outline-success px-1" title="Panen semua char email ini di KD #{{ $kd }}">
                                                                        <i class="bi bi-check2-all"></i> Selesai
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div class="d-flex flex-column gap-1">
                                                        @foreach($charsOfAcc as $char)
                                                            @php
                                                                $charOnCooldown = false;
                                                                $charCooldownText = '';
                                                                if($char->last_farmed_at) {
                                                                    $charEnd = $char->last_farmed_at->copy()->addMinutes($kdCooldownMinutes);
                                                                    if(now()->lessThan($charEnd)) {
                                                                        $charOnCooldown = true;
                                                                        $sisaMenitChar = now()->diffInMinutes($charEnd);
                                                                        $jChar = floor($sisaMenitChar / 60);
                                                                        $mChar = $sisaMenitChar % 60;
                                                                        $charCooldownText = ($jChar > 0 ? $jChar.'j ' : '') . $mChar.'m';
                                                                    }
                                                                }
                                                            @endphp
                                                            <div class="d-flex justify-content-between align-items-center bg-light rounded px-2 py-1" style="font-size: 12px;">
                                                                <div>
                                                                    <span class="fw-semibold text-dark">{{ $char->ign }}</span>
                                                                    <span class="text-muted ms-1" style="font-size: 11px;">(Log: {{ $char->farm_count }}x)</span>
                                                                </div>
                                                                <div class="d-flex align-items-center gap-1">
                                                                    @if($charOnCooldown)
                                                                        <span class="badge bg-secondary" style="font-size: 10.5px;">
                                                                            <i class="bi bi-clock-history"></i> {{ $charCooldownText }}
                                                                        </span>
                                                                    @else
                                                                        <form action="/akun/char/{{ $char->id }}/farm" method="POST" class="m-0 d-inline">
                                                                            @csrf
                                                                            <button type="submit" class="btn btn-xs btn-success py-0 px-2" style="font-size: 11px;">
                                                                                <i class="bi bi-check2"></i> Selesai
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                    <!-- Tombol Cepat Edit & Hapus Char 1 per 1 -->
                                                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark py-0 px-1 js-open-edit-char"
                                                                            data-char-id="{{ $char->id }}"
                                                                            data-char-ign="{{ $char->ign }}"
                                                                            data-char-kd="{{ $char->kd_number }}"
                                                                            data-char-acc-id="{{ $char->game_account_id }}"
                                                                            title="Edit Karakter">
                                                                        <i class="bi bi-pencil"></i>
                                                                    </button>
                                                                    @if($isAdmin)
                                                                    <form action="/akun/char/{{ $char->id }}/hapus" method="POST" class="m-0 d-inline" data-confirm="⚠️ Yakin hapus karakter {{ $char->ign }} dari KD #{{ $char->kd_number }}?">
                                                                        @csrf
                                                                        <button type="submit" class="btn btn-xs btn-outline-danger py-0 px-1" title="Hapus Karakter">
                                                                            <i class="bi bi-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                    @endif
                                                                    <div class="dropdown d-inline">
                                                                        <button class="btn btn-xs btn-outline-secondary border-0 py-0 px-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Aksi Char">
                                                                            <i class="bi bi-three-dots-vertical"></i>
                                                                        </button>
                                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 py-1" style="font-size: 12px; min-width: 170px;">
                                                                            <li>
                                                                                <button type="button" class="dropdown-item py-1 js-open-adjust-char"
                                                                                        data-char-id="{{ $char->id }}"
                                                                                        data-char-ign="{{ $char->ign }}">
                                                                                    <i class="bi bi-sliders text-primary me-2"></i> Atur Log / Jeda
                                                                                </button>
                                                                            </li>
                                                                            <li>
                                                                                <button type="button" class="dropdown-item py-1 js-open-edit-char"
                                                                                        data-char-id="{{ $char->id }}"
                                                                                        data-char-ign="{{ $char->ign }}"
                                                                                        data-char-kd="{{ $char->kd_number }}"
                                                                                        data-char-acc-id="{{ $char->game_account_id }}">
                                                                                    <i class="bi bi-pencil-square text-warning me-2"></i> Edit Karakter
                                                                                </button>
                                                                            </li>
                                                                            <li><hr class="dropdown-divider my-1"></li>
                                                                            @if($isAdmin)
                                                                            <li>
                                                                                <form action="/akun/char/{{ $char->id }}/hapus" method="POST" class="m-0" data-confirm="Yakin hapus karakter {{ $char->ign }}?">
                                                                                    @csrf
                                                                                    <button type="submit" class="dropdown-item text-danger py-1">
                                                                                        <i class="bi bi-trash me-2"></i> Hapus Karakter
                                                                                    </button>
                                                                                </form>
                                                                            </li>
                                                                            @else
                                                                            <li>
                                                                                <span class="dropdown-item text-muted py-1" style="cursor: default; font-size: 12px;">
                                                                                    <i class="bi bi-lock-fill me-2 text-secondary"></i> Hapus (Admin Only)
                                                                                </span>
                                                                            </li>
                                                                            @endif
                                                                        </ul>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-3 text-secondary"></i>
                                <h5 class="fw-bold">Belum Ada Karakter di Kingdom Manapun</h5>
                                <p class="text-muted small">Tambahkan akun Gmail dan suntikkan karakter ke Kingdom melalui panel di sebelah kiri.</p>
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Daftar Akun yang Belum Memiliki Char -->
            @if(isset($unassignedAccounts) && $unassignedAccounts->count() > 0)
                <div class="card border-top border-4 border-warning shadow-sm mt-3 mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
                        <span class="fw-bold text-dark small">
                            <i class="bi bi-exclamation-circle-fill text-warning me-1"></i> Akun Gmail Belum Memiliki Karakter ({{ $unassignedAccounts->count() }})
                        </span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2">
                            @foreach($unassignedAccounts as $uAcc)
                                <div class="col-md-6">
                                    <div class="p-2 border rounded bg-light d-flex justify-content-between align-items-center gap-2">
                                        <div class="text-truncate">
                                            <div class="fw-bold small text-truncate d-flex align-items-center gap-1">
                                                <span class="text-truncate">{{ $uAcc->email }}</span>
                                                @php $uMeta = $uAcc->statusMeta(); @endphp
                                                @if(($uAcc->status ?: 'aman') !== 'aman')
                                                    <span class="badge {{ $uMeta['badge'] }}" style="font-size: 9.5px;">{{ $uMeta['label'] }}</span>
                                                @endif
                                            </div>
                                            <div class="text-muted d-flex align-items-center gap-1" style="font-size: 11px;">
                                                <i class="bi bi-key text-warning"></i>
                                                @if($uAcc->password)
                                                    <span id="maskUnassignedPass{{ $uAcc->id }}" data-real-pass="{{ $uAcc->password }}" data-revealed="0">••••••</span>
                                                    <button type="button" class="btn btn-xs btn-link p-0 text-secondary btn-toggle-mask-pass" data-mask-target="maskUnassignedPass{{ $uAcc->id }}" title="Lihat Password"><i class="bi bi-eye"></i></button>
                                                @else
                                                    <span>Kosong</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" class="btn btn-xs btn-outline-primary btn-copy-cred" data-copy="{{ $uAcc->email }}" data-copy-label="Email ({{ $uAcc->email }})" data-copy-compact title="Salin Email">
                                                <i class="bi bi-clipboard"></i>
                                            </button>
                                            @if($uAcc->password)
                                                <button type="button" class="btn btn-xs btn-outline-warning text-dark btn-copy-cred" data-copy="{{ $uAcc->password }}" data-copy-label="Password ({{ $uAcc->email }})" data-copy-compact title="Salin Sandi">
                                                    <i class="bi bi-key"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-dark btn-copy-cred" data-copy="{{ $uAcc->email }}&#10;{{ $uAcc->password }}" data-copy-label="Email & Sandi ({{ $uAcc->email }})" data-copy-compact title="Salin Email & Sandi">
                                                    <i class="bi bi-files"></i>
                                                </button>
                                            @endif
                                            <button type="button" class="btn btn-xs btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $uAcc->id }}" title="Edit Akun">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="/akun/{{ $uAcc->id }}/hapus" method="POST" class="m-0 d-inline" data-confirm="Yakin ingin menghapus akun {{ $uAcc->email }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus Akun">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- MODALS EDIT AKUN GMAIL & KARAKTER -->
@foreach($accounts as $acc)
    <div class="modal fade" id="modalEditAcc{{ $acc->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white py-2">
                    <h6 class="modal-title fw-bold">
                        <i class="bi bi-person-gear me-1"></i> Edit Akun & Karakter
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <!-- Form Update Akun -->
                    <form action="/akun/{{ $acc->id }}/update" method="POST" id="formEditAcc{{ $acc->id }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-muted">EMAIL AKUN GMAIL</label>
                            <div class="input-group input-group-sm">
                                <input type="email" id="editAccEmail{{ $acc->id }}" name="email" value="{{ $acc->email }}" required class="form-control input-check-dup-email" data-current-id="{{ $acc->id }}" autocomplete="off">
                                <button type="button" class="btn btn-outline-primary btn-copy-cred" data-copy-target="#editAccEmail{{ $acc->id }}" data-copy-label="Email ({{ $acc->email }})" data-copy-compact title="Salin Email">
                                    <i class="bi bi-clipboard"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback small fw-semibold d-none" data-dup-feedback>
                                Gmail ini sudah digunakan akun lain.
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted">PASSWORD (OPSIONAL)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="editAccPass{{ $acc->id }}" name="password" value="{{ $acc->password }}" class="form-control" placeholder="Password">
                                    <button type="button" class="btn btn-outline-warning text-dark btn-copy-cred" data-copy-target="#editAccPass{{ $acc->id }}" data-copy-label="Password ({{ $acc->email }})" data-copy-compact title="Salin Password">
                                        <i class="bi bi-key"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted">CATATAN</label>
                                <input type="text" name="notes" value="{{ $acc->notes }}" class="form-control form-control-sm" placeholder="Catatan">
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted">STATUS KESEHATAN AKUN</label>
                                <select name="status" class="form-select form-select-sm fw-semibold">
                                    @foreach(\App\Models\GameAccount::STATUS_LABELS as $stKey => $stLabel)
                                        <option value="{{ $stKey }}" {{ ($acc->status ?: 'aman') === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted">INFO KENDALA (OPSIONAL)</label>
                                <input type="text" name="status_note" value="{{ $acc->status_note }}" class="form-control form-control-sm" placeholder="Misal: Kena verify / tunggu admin">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            @if($acc->password)
                                <button type="button" class="btn btn-sm btn-dark fw-bold btn-copy-cred" data-copy="{{ $acc->email }}&#10;{{ $acc->password }}" data-copy-label="Email & Sandi ({{ $acc->email }})">
                                    <i class="bi bi-files me-1"></i> Salin Email & Sandi
                                </button>
                            @else
                                <div></div>
                            @endif
                            <button type="submit" class="btn btn-sm btn-primary fw-bold px-3">
                                <i class="bi bi-save me-1"></i> Simpan Info Akun
                            </button>
                        </div>
                    </form>

                    <!-- Section Daftar Karakter dalam Akun Ini (Bisa Edit & Hapus 1 per 1) -->
                    <div class="border-top pt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-dark">
                                <i class="bi bi-people-fill text-primary me-1"></i> Karakter di Akun Ini ({{ $acc->characters->count() }})
                            </span>
                            <span class="badge bg-light text-muted border" style="font-size: 10px;">Hapus / Edit 1 per 1</span>
                        </div>

                        @if($acc->characters->count() > 0)
                            <div class="d-flex flex-column gap-2" style="max-height: 280px; overflow-y: auto;">
                                @foreach($acc->characters as $c)
                                    <div class="border rounded p-2 bg-light d-flex justify-content-between align-items-center">
                                        <div class="me-2 text-truncate">
                                            <div class="fw-bold text-dark small text-truncate">{{ $c->ign }}</div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 10.5px;">KD #{{ $c->kd_number }}</span>
                                                <span class="ms-1">Farm: <b class="text-success">{{ $c->farm_count }}x</b></span>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <!-- Tombol Edit Char -->
                                            <button type="button" class="btn btn-xs btn-outline-warning text-dark px-2 js-open-edit-char"
                                                    data-char-id="{{ $c->id }}"
                                                    data-char-ign="{{ $c->ign }}"
                                                    data-char-kd="{{ $c->kd_number }}"
                                                    data-char-acc-id="{{ $c->game_account_id }}"
                                                    data-reopen-modal="#modalEditAcc{{ $acc->id }}"
                                                    title="Edit IGN / Pindah KD">
                                                <i class="bi bi-pencil-fill me-1"></i> Edit
                                            </button>
                                            <!-- Tombol Hapus Char 1 per 1 -->
                                            @if($isAdmin)
                                            <form action="/akun/char/{{ $c->id }}/hapus" method="POST" class="m-0 d-inline"
                                                  data-reopen-modal="#modalEditAcc{{ $acc->id }}"
                                                  data-confirm="⚠️ Yakin hapus karakter {{ $c->ign }} dari KD #{{ $c->kd_number }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-danger px-2" title="Hapus Karakter Ini">
                                                    <i class="bi bi-trash-fill me-1"></i> Hapus
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-3 text-muted small bg-light rounded border">
                                <i class="bi bi-inbox d-block mb-1 text-secondary opacity-50 fs-5"></i>
                                Belum ada karakter yang terhubung ke email ini.
                            </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-sm btn-secondary w-100" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<!-- SHARED MODALS EDIT & ADJUST LOG CHAR (1 modal dinamis agar HTML ringan & satset) -->
<div class="modal fade" id="modalEditCharShared" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-2">
                <h6 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-warning me-1"></i> Edit Karakter: <span id="editCharSharedTitle">-</span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="#" method="POST" id="formUpdateCharShared">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-muted">IGN / NAMA CHAR</label>
                        <input type="text" name="ign" id="editCharSharedIgn" required class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-muted">NOMOR KD</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">#</span>
                            <input type="number" name="kd_number" id="editCharSharedKd" required class="form-control">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-muted">PINDAH KE AKUN GMAIL</label>
                        <select name="game_account_id" id="editCharSharedAcc" class="form-select form-select-sm" required>
                            @foreach($accounts as $a)
                                <option value="{{ $a->id }}">{{ $a->email }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>
            <div class="modal-footer bg-light p-2 d-flex justify-content-between">
                @if($isAdmin)
                <form action="#" method="POST" class="m-0" id="formDeleteCharShared"
                      data-reopen-modal=""
                      data-confirm="⚠️ Yakin hapus karakter ini permanen?">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Karakter Ini">
                        <i class="bi bi-trash-fill me-1"></i> Hapus Karakter
                    </button>
                </form>
                @else
                <div></div>
                @endif
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formUpdateCharShared" class="btn btn-primary btn-sm fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAdjustCharShared" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-2">
                <h6 class="modal-title fw-bold text-primary"><i class="bi bi-sliders me-1"></i> Atur Log &amp; Jeda: <span id="adjustCharSharedTitle">-</span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="#" method="POST" id="formAdjustCharShared">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">OPERATOR JOKI</label>
                        <select name="worker_name" class="form-select form-select-sm">
                            @foreach($knownWorkers as $w)
                                <option value="{{ $w }}" {{ ($activeWorker ?? '') === $w ? 'selected' : '' }}>{{ $w }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">AKSI PENGATURAN</label>
                        <select name="action" id="adjustCharSharedAction" class="form-select form-select-sm" data-toggle-set-target="#customInputCharShared">
                            <option value="reset_cooldown">✨ Reset Jeda (Langsung Jadikan Siap Panen)</option>
                            <option value="decrement">Kurangi Log 1 (-1)</option>
                            <option value="reset">Reset Log Jadi 0</option>
                            <option value="set">Atur Angka Tertentu (Custom Log)</option>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="customInputCharShared">
                        <label class="form-label small fw-bold text-muted">JUMLAH LOG BARU</label>
                        <input type="number" name="custom_count" class="form-control form-control-sm" min="0" placeholder="Contoh: 50">
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold"><i class="bi bi-check-circle me-1"></i> Terapkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($groupedByKD as $kd => $kdChars)
    @include('partials.modal-kd-creds', ['kd' => $kd, 'chars' => $kdChars])
@endforeach

@include('partials.modal-all-creds', ['accounts' => $accounts])

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/satset.js?v={{ @filemtime(public_path('js/satset.js')) ?: 1 }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reopen = sessionStorage.getItem('satset_reopen_modal');
    if (reopen) {
        sessionStorage.removeItem('satset_reopen_modal');
        const modalEl = document.querySelector(reopen);
        if (modalEl) {
            new bootstrap.Modal(modalEl).show();
        }
    }

    // Validasi realtime agar Gmail yang sudah terdaftar tidak bisa diinput ulang
    let existingEmailsMap = {};
    try {
        existingEmailsMap = JSON.parse(document.getElementById('akunContentRoot')?.dataset.existingEmails || '{}');
    } catch (e) {
        existingEmailsMap = {};
    }

    function syncEmailDuplicateState(input) {
        const form = input.closest('form');
        const wrapper = input.closest('.mb-3, .mb-2') || form;
        const feedback = wrapper ? wrapper.querySelector('[data-dup-feedback]') : null;
        const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
        const val = input.value.trim().toLowerCase();
        const currentId = input.dataset.currentId || '';
        const ownerId = val ? existingEmailsMap[val] : undefined;
        const isDuplicate = Boolean(ownerId && String(ownerId) !== String(currentId));

        if (isDuplicate) {
            const msg = `Gmail ${val} sudah terdaftar dan tidak bisa diinput ulang.`;
            input.classList.add('is-invalid');
            input.setCustomValidity(msg);
            if (feedback) {
                feedback.textContent = msg;
                feedback.classList.remove('d-none');
                feedback.classList.add('d-block');
            }
            if (submitBtn) {
                if (!submitBtn.dataset.defaultHtml) {
                    submitBtn.dataset.defaultHtml = submitBtn.innerHTML;
                }
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="bi bi-slash-circle me-1"></i> Gmail Sudah Ada';
            }
        } else {
            input.classList.remove('is-invalid');
            input.setCustomValidity('');
            if (feedback) {
                feedback.classList.add('d-none');
                feedback.classList.remove('d-block');
            }
            if (submitBtn) {
                submitBtn.disabled = false;
                if (submitBtn.dataset.defaultHtml) {
                    submitBtn.innerHTML = submitBtn.dataset.defaultHtml;
                }
            }
        }
        return isDuplicate;
    }

    document.querySelectorAll('.input-check-dup-email').forEach(function(input) {
        input.addEventListener('input', function() {
            syncEmailDuplicateState(input);
        });
        if (input.value) {
            const initialVal = input.value.trim().toLowerCase();
            const initialOwner = existingEmailsMap[initialVal];
            if (initialOwner && String(initialOwner) !== String(input.dataset.currentId || '')) {
                syncEmailDuplicateState(input);
            }
        }
        const form = input.closest('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (syncEmailDuplicateState(input)) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    input.reportValidity();
                }
            }, true);
        }
    });
});
</script>
<x-rois.command-palette app="rok-db" />
</body>
</html>