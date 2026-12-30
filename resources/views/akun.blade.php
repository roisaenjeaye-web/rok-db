<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Database Akun — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'akun', 'pageTitle' => 'Akun & Farm'])

@php $isAdmin = $isAdmin ?? false; @endphp

<main class="content" id="rois-main-content">
<div id="akunContentRoot" data-existing-emails="{{ json_encode($accounts->mapWithKeys(fn($a) => [strtolower(trim($a->email)) => $a->id])) }}">
    <!-- Hero Banner -->
    <section class="rok-hero rok-reveal">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-hero-bg-art" loading="eager">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <h1 class="rok-hero-title mb-0">Database Akun &amp; Karakter</h1>
                @if($isAdmin)
                    <span class="badge-role badge-role-admin"><i class="bi bi-shield-lock-fill"></i> Admin</span>
                @endif
            </div>
            <p class="rok-hero-sub">Kelola akun Gmail, status kesehatan akun, dan suntik karakter massal dalam satu workspace bersih.</p>
            <div class="rok-hero-meta">
                <span class="rok-hero-stat-pill"><i class="bi bi-envelope-paper text-primary"></i> <b>{{ $accounts->count() }}</b> Akun Gmail</span>
                <span class="rok-hero-stat-pill"><i class="bi bi-people text-success"></i> <b>{{ $characters->count() }}</b> Karakter</span>
                <span class="rok-hero-stat-pill"><i class="bi bi-globe2 text-info"></i> <b>{{ $groupedByKD->count() }}</b> Kingdom</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-rok-ghost" data-bs-toggle="modal" data-bs-target="#modalAllCreds">
                <i class="bi bi-key-fill text-primary"></i> Brankas Akun
            </button>
            <button type="button" class="btn btn-sm btn-icon btn-rok-ghost btn-satset-refresh" title="Refresh" aria-label="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <button type="button" class="btn btn-sm btn-rok-primary px-3" data-bs-toggle="offcanvas" data-bs-target="#drawerTambahAkun">
                <i class="bi bi-plus-lg"></i> Tambah Akun / Char
            </button>
        </div>
    </section>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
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

    <!-- Full-Width Workspace Tabs -->
    <div class="rok-toolbar rok-reveal rok-reveal-d1">
        <div class="rok-segmented nav" role="tablist">
            <button class="nav-link active" id="tab-akun-kd-btn" data-bs-toggle="pill" data-bs-target="#tabAkunKd" type="button" role="tab">
                <i class="bi bi-grid-fill"></i> Per Kingdom ({{ $groupedByKD->count() }})
            </button>
            <button class="nav-link" id="tab-akun-all-btn" data-bs-toggle="pill" data-bs-target="#tabAkunAll" type="button" role="tab">
                <i class="bi bi-envelope-paper-fill"></i> Semua Akun Gmail ({{ $accounts->count() }})
            </button>
        </div>

        <a href="/jadwal" class="btn btn-sm btn-rok-ghost">
            <i class="bi bi-alarm"></i> Ke Jadwal Farm
        </a>
    </div>

    <div class="tab-content rok-reveal rok-reveal-d2">
        <!-- TAB 1: PER KINGDOM -->
        <div class="tab-pane fade show active" id="tabAkunKd" role="tabpanel">
            <div class="row g-3">
                @forelse ($groupedByKD as $kd => $kdChars)
                    @php
                        $kdCooldownHours = isset($kingdoms[$kd]) ? (float)$kingdoms[$kd]->cooldown_hours : 4.0;
                        $kdCooldownMinutes = (int) round($kdCooldownHours * 60);
                        $totalChars = $kdChars->count();
                        $totalAkun = $kdChars->pluck('game_account_id')->unique()->count();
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

                    <div class="col-xl-4 col-lg-6 kd-card-wrapper" data-kd="{{ $kd }}" data-has-ready="{{ $readyCount > 0 ? 'true' : 'false' }}">
                        <article class="rok-kd-card {{ $readyCount > 0 ? 'is-ready' : 'is-cooldown' }}">
                            <div class="rok-kd-header">
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="rok-kd-num m-0">KD #{{ $kd }}</h6>
                                    <span class="rok-chip gold"><i class="bi bi-clock-history"></i>{{ $kdCooldownHours }}j</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 kd-status-badge">
                                    @if($readyCount == 0)
                                        <span class="rok-chip cool">Cooldown</span>
                                    @else
                                        <span class="rok-chip ready">Ready</span>
                                    @endif
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-icon btn-rok-ghost" style="width:28px;height:28px;" data-bs-toggle="dropdown" aria-label="Aksi lain KD #{{ $kd }}">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <button type="button" class="dropdown-item btn-bot-notify-kd" data-kd="{{ $kd }}">
                                                    <i class="bi bi-robot text-success"></i> Kirim Bot WA
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item btn-wa-single-kd"
                                                    data-kd="{{ $kd }}"
                                                    data-ready="{{ $readyCount }}"
                                                    data-total="{{ $totalChars }}"
                                                    data-cooldown="{{ $cooldownText }}"
                                                    data-cooldown-hours="{{ $kdCooldownHours }}"
                                                    data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}"
                                                    data-worker="{{ $activeWorker ?: 'Admin' }}">
                                                    <i class="bi bi-whatsapp text-success"></i> Buka Chat WA Manual
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="rok-kd-body">
                                <div class="rok-kd-metrics">
                                    <div class="rok-kd-metric">
                                        <div class="rok-kd-metric-lbl">Total Akun</div>
                                        <div class="rok-kd-metric-val">{{ $totalAkun }} Email · {{ $totalChars }} Char</div>
                                    </div>
                                    <div class="rok-kd-metric">
                                        <div class="rok-kd-metric-lbl">Status Panen</div>
                                        <div class="rok-kd-metric-val rok-mono">
                                            <span class="{{ $cooldownText ? 'text-warning' : 'text-success' }}" data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}">
                                                {{ $cooldownText ? 'Tunggu ' . $cooldownText : 'Semua Siap!' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-auto d-flex flex-column gap-2">
                                    @if($readyCount > 0)
                                        <form action="/jadwal/kd/{{ $kd }}/farm" method="POST" class="m-0">
                                            @csrf
                                            <input type="hidden" name="worker_name" value="{{ $activeWorker ?? '' }}">
                                            <button type="submit" class="btn btn-rok-primary btn-sm w-100 py-2">
                                                <i class="bi bi-lightning-charge-fill"></i>
                                                Panen Serentak ({{ $readyCount }} Char){{ $isAdmin && empty($activeWorker) ? ' · Tanpa +1' : '' }}
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-secondary btn-sm w-100 py-2" disabled>
                                            <i class="bi bi-clock-history"></i> Sedang Cooldown
                                        </button>
                                    @endif

                                    <div class="d-flex gap-2">
                                        <button class="btn btn-xs btn-rok-ghost flex-grow-1 py-1" type="button" data-bs-toggle="collapse" data-bs-target="#collapseKD{{ $kd }}">
                                            <i class="bi bi-list-ul"></i> Detail ({{ $totalChars }})
                                        </button>
                                        <button type="button" class="btn btn-xs btn-rok-ghost flex-grow-1 py-1" data-bs-toggle="modal" data-bs-target="#modalCredsKD{{ $kd }}">
                                            <i class="bi bi-key-fill text-primary"></i> Akun
                                        </button>
                                    </div>

                                    <div class="collapse mt-1" id="collapseKD{{ $kd }}">
                                        <div class="p-2 rounded-3 border" style="background: rgba(7,10,16,0.68); max-height: 280px; overflow-y: auto;">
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
                                                <div class="p-2 rounded border mb-2" style="background: rgba(18,24,38,0.8);">
                                                    <div class="d-flex justify-content-between align-items-center gap-1 mb-2 pb-1 border-bottom flex-wrap">
                                                        <div class="text-truncate d-flex align-items-center gap-1" style="font-size: 11.5px; max-width: 72%;">
                                                            <b class="text-truncate">{{ $acc->email ?? 'Akun' }}</b>
                                                            @if($acc && ($acc->status ?: 'aman') !== 'aman')
                                                                @php $accMeta = $acc->statusMeta(); @endphp
                                                                <span class="badge {{ $accMeta['badge'] }}" style="font-size: 9.5px;">{{ $accMeta['label'] }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1">
                                                            @if($acc)
                                                                <button type="button" class="btn btn-xs btn-rok-ghost py-0 px-1 btn-copy-cred" data-copy="{{ $acc->email }}" data-copy-label="Email ({{ $acc->email }})" data-copy-compact title="Salin Email"><i class="bi bi-clipboard"></i></button>
                                                                @if($acc->password)
                                                                    <button type="button" class="btn btn-xs btn-rok-ghost py-0 px-1 btn-copy-cred text-warning" data-copy="{{ $acc->password }}" data-copy-label="Password ({{ $acc->email }})" data-copy-compact title="Salin Sandi"><i class="bi bi-key"></i></button>
                                                                @endif
                                                                <button type="button" class="btn btn-xs btn-rok-ghost py-0 px-1" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $acc->id }}" title="Edit Akun"><i class="bi bi-pencil"></i></button>
                                                            @endif
                                                            @if($canBulkFarm && $acc)
                                                                <form action="/akun/char-bulk/farm" method="POST" class="m-0 d-inline">
                                                                    @csrf
                                                                    <input type="hidden" name="game_account_id" value="{{ $acc->id }}">
                                                                    <input type="hidden" name="kd_number" value="{{ $kd }}">
                                                                    <button type="submit" class="btn btn-xs btn-outline-success py-0 px-1" title="Panen semua char email ini">
                                                                        <i class="bi bi-check2-all"></i>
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
                                                            <div class="d-flex justify-content-between align-items-center px-2 py-1 rounded" style="background: rgba(11,15,23,0.55); font-size: 12px;">
                                                                <div class="text-truncate me-2">
                                                                    <span class="fw-semibold">{{ $char->ign }}</span>
                                                                    <span class="text-muted ms-1" style="font-size: 11px;">({{ $char->farm_count }}x)</span>
                                                                </div>
                                                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                                    @if($charOnCooldown)
                                                                        <span class="rok-chip cool rok-mono" style="font-size: 10px; padding: 2px 6px;">{{ $charCooldownText }}</span>
                                                                    @else
                                                                        <form action="/akun/char/{{ $char->id }}/farm" method="POST" class="m-0 d-inline">
                                                                            @csrf
                                                                            <button type="submit" class="btn btn-xs btn-success py-0 px-2">Selesai</button>
                                                                        </form>
                                                                    @endif
                                                                    <div class="dropdown d-inline">
                                                                        <button class="btn btn-xs btn-rok-ghost border-0 py-0 px-1" type="button" data-bs-toggle="dropdown" aria-label="Menu char {{ $char->ign }}">
                                                                            <i class="bi bi-three-dots-vertical"></i>
                                                                        </button>
                                                                        <ul class="dropdown-menu dropdown-menu-end" style="min-width: 170px;">
                                                                            <li>
                                                                                <button type="button" class="dropdown-item js-open-adjust-char" data-char-id="{{ $char->id }}" data-char-ign="{{ $char->ign }}">
                                                                                    <i class="bi bi-sliders text-info"></i> Atur Log / Jeda
                                                                                </button>
                                                                            </li>
                                                                            <li>
                                                                                <button type="button" class="dropdown-item js-open-edit-char" data-char-id="{{ $char->id }}" data-char-ign="{{ $char->ign }}" data-char-kd="{{ $char->kd_number }}" data-char-acc-id="{{ $char->game_account_id }}">
                                                                                    <i class="bi bi-pencil-square text-warning"></i> Edit Karakter
                                                                                </button>
                                                                            </li>
                                                                            @if($isAdmin)
                                                                            <li><hr class="dropdown-divider my-1"></li>
                                                                            <li>
                                                                                <form action="/akun/char/{{ $char->id }}/hapus" method="POST" class="m-0" data-confirm="Yakin hapus karakter {{ $char->ign }}?">
                                                                                    @csrf
                                                                                    <button type="submit" class="dropdown-item text-danger">
                                                                                        <i class="bi bi-trash"></i> Hapus Karakter
                                                                                    </button>
                                                                                </form>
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
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="rok-empty-state">
                            @include('partials.rok-icons-svg', ['name' => 'empty-vault'])
                            <h5 class="fw-bold mb-1">Belum Ada Karakter di Kingdom Manapun</h5>
                            <p class="text-muted small mb-3 mx-auto" style="max-width: 440px;">Tambahkan akun Gmail lalu suntikkan karakter ke kingdom lewat drawer di kanan atas.</p>
                            <button type="button" class="btn btn-sm btn-rok-primary px-4" data-bs-toggle="offcanvas" data-bs-target="#drawerTambahAkun">
                                <i class="bi bi-plus-lg"></i> Tambah Akun / Char
                            </button>
                        </div>
                    </div>
                @endforelse
            </div>

            @if(isset($unassignedAccounts) && $unassignedAccounts->count() > 0)
                <div class="card mt-4" style="border-color: rgba(230, 180, 80, 0.35);">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-exclamation-circle-fill text-warning me-1"></i> Akun Belum Memiliki Karakter ({{ $unassignedAccounts->count() }})</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-2">
                            @foreach($unassignedAccounts as $uAcc)
                                <div class="col-md-6">
                                    <div class="p-2 px-3 rounded-3 border d-flex justify-content-between align-items-center gap-2" style="background: rgba(11,15,23,0.5);">
                                        <div class="text-truncate">
                                            <div class="fw-bold small text-truncate">{{ $uAcc->email }}</div>
                                            <div class="text-muted small" style="font-size: 11px;">
                                                @if($uAcc->password)
                                                    <span id="maskUnassignedPass{{ $uAcc->id }}" data-real-pass="{{ $uAcc->password }}" data-revealed="0">••••••</span>
                                                    <button type="button" class="btn btn-xs btn-link p-0 text-secondary btn-toggle-mask-pass ms-1" data-mask-target="maskUnassignedPass{{ $uAcc->id }}"><i class="bi bi-eye"></i></button>
                                                @else
                                                    Password kosong
                                                @endif
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <button type="button" class="btn btn-xs btn-rok-ghost" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $uAcc->id }}">Edit</button>
                                            <form action="/akun/{{ $uAcc->id }}/hapus" method="POST" class="m-0 d-inline" data-confirm="Yakin ingin menghapus akun {{ $uAcc->email }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-danger"><i class="bi bi-trash"></i></button>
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

        <!-- TAB 2: SEMUA AKUN GMAIL -->
        <div class="tab-pane fade" id="tabAkunAll" role="tabpanel">
            <div class="card cred-search-scope" id="listKelolaAkun">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-person-lines-fill text-primary me-1"></i> Kelola Semua Akun Gmail (<span class="cred-visible-count">{{ $accounts->count() }} Akun</span>)</span>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="input-group input-group-sm" style="width: 240px;">
                            <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control border-start-0 input-search-creds" data-target-list="#listKelolaAkun" placeholder="Cari Gmail, KD, atau catatan…">
                        </div>
                        @if($accounts->count() > 0)
                            <button type="button" class="btn btn-xs btn-rok-primary btn-copy-all-creds" data-target-list="#listKelolaAkun" data-format="pipe">
                                <i class="bi bi-files"></i> Salin Semua
                            </button>
                        @endif
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="row g-2">
                        @forelse($accounts as $acc)
                            @php
                                $accSearch = strtolower($acc->email . ' ' . ($acc->notes ?? '') . ' ' . $acc->characters->pluck('kd_number')->unique()->map(fn($k) => 'kd ' . $k . ' #' . $k)->implode(' ') . ' ' . $acc->characters->pluck('ign')->implode(' '));
                                $accMeta = $acc->statusMeta();
                            @endphp
                            <div class="col-md-6 col-xl-4 cred-account-item"
                                 data-search="{{ $accSearch }}"
                                 data-email="{{ $acc->email }}"
                                 data-password="{{ $acc->password ?? '' }}">
                                <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between" style="background: rgba(11,15,23,0.5);">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <div class="fw-bold small text-truncate">{{ $acc->email }}</div>
                                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1" style="font-size: 11px;">
                                                <span class="rok-chip cool" style="font-size: 10px;">{{ $acc->characters->count() }} Char</span>
                                                @if(($acc->status ?: 'aman') !== 'aman')
                                                    <span class="badge {{ $accMeta['badge'] }}" style="font-size: 9.5px;">{{ $accMeta['label'] }}</span>
                                                @endif
                                                @if($acc->notes)
                                                    <span class="rok-chip" style="font-size: 10px;">{{ $acc->notes }}</span>
                                                @endif
                                            </div>
                                            @if($acc->password)
                                                <div class="mt-2 d-flex align-items-center gap-1 small text-muted">
                                                    <code class="rok-mono px-2 py-0 rounded border" style="background: var(--surface-2); color: var(--ink);" id="maskSideAccPass{{ $acc->id }}" data-real-pass="{{ $acc->password }}" data-revealed="0">••••••</code>
                                                    <button type="button" class="btn btn-xs btn-rok-ghost py-0 px-1 btn-toggle-mask-pass" data-mask-target="maskSideAccPass{{ $acc->id }}"><i class="bi bi-eye"></i></button>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-icon btn-rok-ghost" style="width:28px;height:28px;" data-bs-toggle="dropdown" aria-label="Aksi akun {{ $acc->email }}">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $acc->id }}">
                                                        <i class="bi bi-pencil-square text-primary"></i> Edit &amp; Kelola Char
                                                    </button>
                                                </li>
                                                <li>
                                                    <button type="button" class="dropdown-item btn-copy-cred" data-copy="{{ $acc->email }}" data-copy-label="Email ({{ $acc->email }})">
                                                        <i class="bi bi-clipboard"></i> Salin Email
                                                    </button>
                                                </li>
                                                @if($acc->password)
                                                <li>
                                                    <button type="button" class="dropdown-item btn-copy-cred" data-copy="{{ $acc->password }}" data-copy-label="Password ({{ $acc->email }})">
                                                        <i class="bi bi-key text-warning"></i> Salin Sandi
                                                    </button>
                                                </li>
                                                @endif
                                                <li><hr class="dropdown-divider my-1"></li>
                                                <li>
                                                    <form action="/akun/{{ $acc->id }}/hapus" method="POST" class="m-0" data-confirm="Yakin ingin menghapus akun {{ $acc->email }} beserta SEMUA karakternya?">
                                                        @csrf
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="bi bi-trash"></i> Hapus Akun
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    @if($acc->password)
                                    <div class="mt-3 pt-2 border-top d-flex gap-2">
                                        <button type="button" class="btn btn-xs btn-rok-ghost flex-grow-1 btn-copy-cred" data-copy="{{ $acc->email }}&#10;{{ $acc->password }}" data-copy-label="Email &amp; Sandi ({{ $acc->email }})">
                                            <i class="bi bi-files"></i> Salin Email &amp; Sandi
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="rok-empty-state py-4">
                                    @include('partials.rok-icons-svg', ['name' => 'empty-vault'])
                                    <div class="fw-bold mb-1">Belum Ada Akun Gmail</div>
                                    <button type="button" class="btn btn-sm btn-rok-primary mt-2" data-bs-toggle="offcanvas" data-bs-target="#drawerTambahAkun">Tambah Akun Sekarang</button>
                                </div>
                            </div>
                        @endforelse
                    </div>
                    <div class="text-center py-4 text-muted small d-none cred-empty-state">Tidak ada akun yang cocok.</div>
                </div>
            </div>
        </div>
    </div>
</div>
</main>

<!-- Slide-Over Drawer: Tambah Akun & Suntik Char Massal -->
<div class="offcanvas offcanvas-end rok-drawer" tabindex="-1" id="drawerTambahAkun" aria-labelledby="drawerTambahAkunLabel">
    <div class="offcanvas-header">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0" id="drawerTambahAkunLabel"><i class="bi bi-person-plus-fill text-primary me-2"></i>Tambah Akun / Char</h5>
            <div class="text-muted small">Input Gmail baru atau suntik karakter massal</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-3">
        <div class="rok-segmented nav w-100 mb-3" role="tablist">
            <button class="nav-link active flex-fill justify-content-center" data-bs-toggle="pill" data-bs-target="#drawerPaneGmail" type="button">1. Akun Gmail</button>
            <button class="nav-link flex-fill justify-content-center" data-bs-toggle="pill" data-bs-target="#drawerPaneChar" type="button">2. Suntik Char</button>
        </div>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="drawerPaneGmail">
                <form action="/akun/tambah" method="POST" id="formAddGmailAccount">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="inputAddGmail">Email Gmail</label>
                        <input type="email" id="inputAddGmail" class="form-control input-check-dup-email @error('email') is-invalid @enderror" data-current-id="" name="email" value="{{ old('email') }}" required placeholder="rois@gmail.com" autocomplete="off">
                        <div class="invalid-feedback small fw-semibold {{ $errors->has('email') ? 'd-block' : 'd-none' }}" data-dup-feedback>
                            {{ $errors->first('email') ?: 'Gmail ini sudah terdaftar dan tidak bisa diinput ulang.' }}
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password (Opsional)</label>
                        <input type="text" class="form-control" name="password" placeholder="Password akun">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Catatan (Opsional)</label>
                        <input type="text" class="form-control" name="notes" value="{{ old('notes') }}" placeholder="Bind Lilith, dll">
                    </div>
                    <button type="submit" class="btn btn-rok-primary w-100 py-2" id="btnSubmitAddGmail" data-default-html='<i class="bi bi-plus-circle me-1"></i> Simpan Akun'>
                        <i class="bi bi-plus-circle"></i> Simpan Akun
                    </button>
                </form>
            </div>

            <div class="tab-pane fade" id="drawerPaneChar">
                <form action="/akun/tambah-char" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Pilih Akun Gmail</label>
                        <select class="form-select" name="game_account_id" required>
                            <option value="">-- Pilih Email --</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->email }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">KD Char</label>
                            <div class="input-group">
                                <span class="input-group-text">#</span>
                                <input type="number" class="form-control rok-mono" name="kd_number" required placeholder="2357">
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jumlah Char</label>
                            <input type="number" class="form-control rok-mono" name="jumlah" required min="1" value="1">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">IGN (Opsional)</label>
                        <input type="text" class="form-control" name="ign" placeholder="Misal: Farm KD 2359">
                    </div>
                    <button type="submit" class="btn btn-rok-primary w-100 py-2">
                        <i class="bi bi-rocket-takeoff"></i> Suntik Char
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODALS EDIT AKUN GMAIL & KARAKTER -->
@foreach($accounts as $acc)
    <div class="modal fade" id="modalEditAcc{{ $acc->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-person-gear text-primary me-1"></i> Edit Akun &amp; Karakter</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <form action="/akun/{{ $acc->id }}/update" method="POST" id="formEditAcc{{ $acc->id }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label">Email Akun Gmail</label>
                            <div class="input-group input-group-sm">
                                <input type="email" id="editAccEmail{{ $acc->id }}" name="email" value="{{ $acc->email }}" required class="form-control input-check-dup-email" data-current-id="{{ $acc->id }}" autocomplete="off">
                                <button type="button" class="btn btn-rok-ghost btn-copy-cred" data-copy-target="#editAccEmail{{ $acc->id }}" data-copy-label="Email ({{ $acc->email }})" data-copy-compact><i class="bi bi-clipboard"></i></button>
                            </div>
                            <div class="invalid-feedback small fw-semibold d-none" data-dup-feedback>Gmail ini sudah digunakan akun lain.</div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label">Password (Opsional)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="editAccPass{{ $acc->id }}" name="password" value="{{ $acc->password }}" class="form-control" placeholder="Password">
                                    <button type="button" class="btn btn-rok-ghost btn-copy-cred" data-copy-target="#editAccPass{{ $acc->id }}" data-copy-label="Password ({{ $acc->email }})" data-copy-compact><i class="bi bi-key text-warning"></i></button>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Catatan</label>
                                <input type="text" name="notes" value="{{ $acc->notes }}" class="form-control form-control-sm">
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Status Kesehatan</label>
                                <select name="status" class="form-select form-select-sm">
                                    @foreach(\App\Models\GameAccount::STATUS_LABELS as $stKey => $stLabel)
                                        <option value="{{ $stKey }}" {{ ($acc->status ?: 'aman') === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Info Kendala</label>
                                <input type="text" name="status_note" value="{{ $acc->status_note }}" class="form-control form-control-sm" placeholder="Kena verify, dll">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            @if($acc->password)
                                <button type="button" class="btn btn-xs btn-rok-ghost btn-copy-cred" data-copy="{{ $acc->email }}&#10;{{ $acc->password }}" data-copy-label="Email &amp; Sandi ({{ $acc->email }})">
                                    <i class="bi bi-files"></i> Salin Keduanya
                                </button>
                            @else
                                <div></div>
                            @endif
                            <button type="submit" class="btn btn-sm btn-rok-primary px-3"><i class="bi bi-save"></i> Simpan Akun</button>
                        </div>
                    </form>

                    <div class="border-top pt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold"><i class="bi bi-people-fill text-primary me-1"></i> Karakter ({{ $acc->characters->count() }})</span>
                        </div>
                        @if($acc->characters->count() > 0)
                            <div class="d-flex flex-column gap-2" style="max-height: 240px; overflow-y: auto;">
                                @foreach($acc->characters as $c)
                                    <div class="border rounded p-2 d-flex justify-content-between align-items-center" style="background: rgba(11,15,23,0.5);">
                                        <div class="me-2 text-truncate">
                                            <div class="fw-bold small text-truncate">{{ $c->ign }}</div>
                                            <div class="text-muted" style="font-size: 11px;">
                                                <span class="rok-chip cool" style="font-size: 10px;">KD #{{ $c->kd_number }}</span>
                                                <span class="ms-1">Farm: <b class="text-success">{{ $c->farm_count }}x</b></span>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1 flex-shrink-0">
                                            <button type="button" class="btn btn-xs btn-rok-ghost js-open-edit-char"
                                                    data-char-id="{{ $c->id }}"
                                                    data-char-ign="{{ $c->ign }}"
                                                    data-char-kd="{{ $c->kd_number }}"
                                                    data-char-acc-id="{{ $c->game_account_id }}"
                                                    data-reopen-modal="#modalEditAcc{{ $acc->id }}">Edit</button>
                                            @if($isAdmin)
                                            <form action="/akun/char/{{ $c->id }}/hapus" method="POST" class="m-0 d-inline" data-reopen-modal="#modalEditAcc{{ $acc->id }}" data-confirm="Yakin hapus karakter {{ $c->ign }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-xs btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-3 text-muted small rounded border" style="background: rgba(11,15,23,0.4);">Belum ada karakter terhubung.</div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-rok-ghost w-100" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<!-- Shared Modals Edit & Adjust Char -->
<div class="modal fade" id="modalEditCharShared" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i> Edit Karakter: <span id="editCharSharedTitle">-</span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="#" method="POST" id="formUpdateCharShared">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label">IGN / Nama Char</label>
                        <input type="text" name="ign" id="editCharSharedIgn" required class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nomor KD</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">#</span>
                            <input type="number" name="kd_number" id="editCharSharedKd" required class="form-control rok-mono">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Pindah ke Akun Gmail</label>
                        <select name="game_account_id" id="editCharSharedAcc" class="form-select form-select-sm" required>
                            @foreach($accounts as $a)
                                <option value="{{ $a->id }}">{{ $a->email }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>
            <div class="modal-footer d-flex justify-content-between">
                @if($isAdmin)
                <form action="#" method="POST" class="m-0" id="formDeleteCharShared" data-reopen-modal="" data-confirm="Yakin hapus karakter ini permanen?">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash-fill"></i> Hapus</button>
                </form>
                @else
                <div></div>
                @endif
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-rok-ghost btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="formUpdateCharShared" class="btn btn-rok-primary btn-sm">Simpan</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalAdjustCharShared" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-sliders text-primary me-1"></i> Atur Log &amp; Jeda: <span id="adjustCharSharedTitle">-</span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="#" method="POST" id="formAdjustCharShared">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label">Operator Joki</label>
                        <select name="worker_name" class="form-select form-select-sm">
                            @foreach($knownWorkers as $w)
                                <option value="{{ $w }}" {{ ($activeWorker ?? '') === $w ? 'selected' : '' }}>{{ $w }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Aksi Pengaturan</label>
                        <select name="action" id="adjustCharSharedAction" class="form-select form-select-sm" data-toggle-set-target="#customInputCharShared">
                            <option value="reset_cooldown">Reset Jeda (Siap Panen Sekarang)</option>
                            <option value="decrement">Kurangi Log 1 (-1)</option>
                            <option value="reset">Reset Log Jadi 0</option>
                            <option value="set">Atur Angka Tertentu</option>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="customInputCharShared">
                        <label class="form-label">Jumlah Log Baru</label>
                        <input type="number" name="custom_count" class="form-control form-control-sm" min="0" placeholder="50">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-rok-ghost btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-rok-primary btn-sm">Terapkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($groupedByKD as $kd => $kdChars)
    @include('partials.modal-kd-creds', ['kd' => $kd, 'chars' => $kdChars])
@endforeach

@include('partials.modal-all-creds', ['accounts' => $accounts])
@include('partials.rok-shell-scripts')

<script>
document.addEventListener('DOMContentLoaded', function() {
    const reopen = sessionStorage.getItem('satset_reopen_modal');
    if (reopen) {
        sessionStorage.removeItem('satset_reopen_modal');
        const modalEl = document.querySelector(reopen);
        if (modalEl) new bootstrap.Modal(modalEl).show();
    }

    @if($errors->any())
        const drawerEl = document.getElementById('drawerTambahAkun');
        if (drawerEl && window.bootstrap) {
            bootstrap.Offcanvas.getOrCreateInstance(drawerEl).show();
        }
    @endif

    let existingEmailsMap = {};
    try {
        existingEmailsMap = JSON.parse(document.getElementById('akunContentRoot')?.dataset.existingEmails || '{}');
    } catch (e) { existingEmailsMap = {}; }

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
                if (!submitBtn.dataset.defaultHtml) submitBtn.dataset.defaultHtml = submitBtn.innerHTML;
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
                if (submitBtn.dataset.defaultHtml) submitBtn.innerHTML = submitBtn.dataset.defaultHtml;
            }
        }
        return isDuplicate;
    }

    document.querySelectorAll('.input-check-dup-email').forEach(function(input) {
        input.addEventListener('input', function() { syncEmailDuplicateState(input); });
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
</body>
</html>
