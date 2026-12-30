<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Jadwal Farm — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'jadwal', 'pageTitle' => 'Jadwal Panen'])

@php
    $isAdmin = $isAdmin ?? false;
    $activeWorker = $activeWorker ?? (auth()->check() && !auth()->user()->isAdmin() ? auth()->user()->name : null);

    $totalKdCount = count($groupedByKD);
    $readyKdCount = 0;
    $cooldownKdCount = 0;
    $kdSummaries = [];

    foreach ($groupedByKD as $kd => $chars) {
        $kdCooldownHours = isset($kingdoms[$kd]) ? (float)$kingdoms[$kd]->cooldown_hours : 4.0;
        $kdCooldownMinutes = (int) round($kdCooldownHours * 60);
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
        if ($readyCount > 0) $readyKdCount++; else $cooldownKdCount++;
        $kdSummaries[$kd] = [
            'cooldown_hours' => $kdCooldownHours,
            'cooldown_minutes' => $kdCooldownMinutes,
            'ready_count' => $readyCount,
            'max_cooldown_end' => $maxCooldownEnd,
            'cooldown_text' => $cooldownText,
        ];
    }

    $snap = $botDeviceSnapshot ?? [];
    $snapQuota = $snap['quota'] ?? null;
    $snapConnected = $snap['connected'] ?? null;
    $snapInvalid = !empty($snap['invalid_token']);
    $quotaNumeric = is_numeric($snapQuota) ? (int) $snapQuota : null;
    $cronFailedInit = ($botCronMeta['last_result_note'] ?? '') === 'failed';
    $cronStaleWarn = ($botCronMeta['is_stale'] ?? false) || $cronFailedInit;
    $botAlertState = (!$isAutoNotify) ? 'muted' : (($snapInvalid || $snapConnected === false || $quotaNumeric === 0 || $cronFailedInit) ? 'alert' : ($cronStaleWarn ? 'warn' : 'ready'));
@endphp

<main class="content" id="rois-main-content">
    <!-- Hero Command Banner with 3D Tactical Radar -->
    <section class="rok-hero rok-reveal">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-hero-bg-art" loading="eager">

        <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width: 240px;">
            <div class="rok-radar-shell" title="Radar Status Kingdom Aktif">
                <canvas data-citadel-3d="radar" data-ready-count="{{ $readyKdCount }}" data-total-count="{{ $totalKdCount }}"></canvas>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <h1 class="rok-hero-title mb-0">Jadwal Farm</h1>
                    @if($isAdmin)
                        <span class="badge-role badge-role-admin"><i class="bi bi-shield-lock-fill"></i> Admin</span>
                    @endif
                </div>
                <p class="rok-hero-sub">Pantau cooldown real-time dan panen serentak per kingdom tanpa kebanjiran tombol.</p>
                <div class="rok-hero-meta">
                    <span class="rok-hero-stat-pill">
                        <span class="rok-pulse-dot {{ $readyKdCount > 0 ? 'ready' : 'muted' }}"></span>
                        <b>{{ $readyKdCount }}</b> Siap Panen
                    </span>
                    <span class="rok-hero-stat-pill">
                        <span class="rok-pulse-dot cool"></span>
                        <b>{{ $cooldownKdCount }}</b> Cooldown
                    </span>
                    <span class="rok-hero-stat-pill">
                        <i class="bi bi-globe2 text-primary"></i>
                        <b>{{ $totalKdCount }}</b> Total KD
                    </span>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-rok-ghost" data-bs-toggle="offcanvas" data-bs-target="#drawerBotControl">
                <span class="rok-pulse-dot {{ $botAlertState }}"></span>
                <span>Kontrol Bot</span>
            </button>
            <button type="button" class="btn btn-sm btn-icon btn-rok-ghost btn-satset-refresh" title="Refresh Data Terbaru" aria-label="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <button type="button" class="btn btn-sm btn-rok-primary px-3" data-bs-toggle="modal" data-bs-target="#modalAllCreds">
                <i class="bi bi-key-fill"></i>
                <span>Brankas Akun</span>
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

    <!-- Compact Single-Row Filter Bar -->
    <div class="rok-toolbar rok-reveal rok-reveal-d1">
        <div class="rok-segmented" role="tablist" aria-label="Filter status kingdom">
            <button type="button" class="rok-filter-btn btn-filter-kd active" data-filter="all">
                <i class="bi bi-grid-fill"></i> Semua ({{ $totalKdCount }})
            </button>
            <button type="button" class="rok-filter-btn btn-filter-kd" data-filter="ready">
                <i class="bi bi-lightning-charge-fill"></i> Siap Panen ({{ $readyKdCount }})
            </button>
            <button type="button" class="rok-filter-btn btn-filter-kd" data-filter="cooldown">
                <i class="bi bi-clock-history"></i> Cooldown ({{ $cooldownKdCount }})
            </button>
        </div>

        <div class="input-group input-group-sm ms-auto" style="max-width: 240px;">
            <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
            <input type="search" id="inputSearchKD" name="search_kd_number_no_autofill_{{ time() }}" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other" class="form-control border-start-0 border-end-0" placeholder="Cari nomor KD…">
            <button class="btn btn-rok-ghost border-start-0 d-none px-2" type="button" id="btnClearSearchKD" title="Hapus pencarian" aria-label="Hapus pencarian">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </div>

    <!-- Grid Kartu Kingdom (Progressive Disclosure) -->
    <div class="row g-3 rok-reveal rok-reveal-d2" id="kd-card-container">
        <!-- Empty State saat filter/pencarian tidak cocok -->
        <div class="col-12 d-none" id="kd-filter-empty">
            <div class="rok-empty-state">
                @include('partials.rok-icons-svg', ['name' => 'empty-radar'])
                <i class="bi bi-search d-none" id="empty-state-icon"></i>
                <h5 class="fw-bold mb-1" id="empty-state-title">Tidak Ada Kingdom yang Sesuai</h5>
                <p class="small text-muted mb-3 mx-auto" style="max-width: 460px;" id="empty-state-desc">
                    Tidak ada data Kingdom yang cocok dengan filter atau pencarian saat ini.
                </p>
                <div class="d-flex justify-content-center gap-2 flex-wrap" id="empty-state-actions">
                    <button type="button" class="btn btn-sm btn-rok-primary px-3" id="btnResetFilterToAll">
                        <i class="bi bi-grid-fill"></i> Tampilkan Semua KD ({{ $totalKdCount }})
                    </button>
                </div>
            </div>
        </div>

        @forelse ($groupedByKD as $kd => $chars)
            @php
                $meta = $kdSummaries[$kd];
                $kdCooldownHours = $meta['cooldown_hours'];
                $kdCooldownMinutes = $meta['cooldown_minutes'];
                $readyCount = $meta['ready_count'];
                $maxCooldownEnd = $meta['max_cooldown_end'];
                $cooldownText = $meta['cooldown_text'];

                $totalChars = $chars->count();
                $totalAkun = $chars->pluck('game_account_id')->unique()->count();
                $kdStatList = isset($kdStats[$kd]) ? $kdStats[$kd] : collect();
                $isKdMuted = $kdMuteMap[$kd] ?? false;

                $currentKd = isset($kingdoms[$kd]) ? $kingdoms[$kd] : null;
                $isKdLocked = $currentKd ? $currentKd->isLocked() : false;
                $lockedBy = $currentKd ? $currentKd->getActiveLockHolder() : null;
                $lockMinsLeft = $currentKd ? $currentKd->getLockMinutesLeft() : 0;
                $isLockedByMe = ($activeWorker !== null && $lockedBy === $activeWorker);
                $repliedAt = $currentKd ? $currentKd->replied_at : null;
                $minsSinceReply = $repliedAt ? abs((int) round(now()->diffInMinutes($repliedAt))) : null;
            @endphp

            <div class="col-xl-4 col-lg-6 kd-card-wrapper" data-kd="{{ $kd }}" data-has-ready="{{ $readyCount > 0 ? 'true' : 'false' }}">
                <article class="rok-kd-card {{ $readyCount > 0 ? 'is-ready' : 'is-cooldown' }}">
                    <div class="rok-kd-header">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <input type="checkbox" class="rok-kd-select js-kd-select" value="{{ $kd }}" aria-label="Pilih KD #{{ $kd }}">
                            <h6 class="rok-kd-num m-0 text-nowrap">KD #{{ $kd }}</h6>
                            <button type="button" class="rok-chip gold border-0" data-bs-toggle="modal" data-bs-target="#modalCooldownKD{{ $kd }}" title="Ubah siklus cooldown ({{ $kdCooldownHours }} jam)" style="cursor: pointer;">
                                <i class="bi bi-clock-history"></i>{{ $kdCooldownHours }}j
                            </button>
                        </div>

                        <div class="d-flex align-items-center gap-2 kd-status-badge">
                            @if($isKdMuted)
                                <button type="button" class="rok-chip warn border-0 btn-toggle-mute-kd" data-kd="{{ $kd }}" title="Mode Tidur aktif — klik untuk bangunkan Bot CD KD #{{ $kd }}" style="cursor: pointer;"><i class="bi bi-moon-stars-fill"></i>Tidur</button>
                            @endif
                            @if($readyCount == 0)
                                <span class="rok-chip cool"><span class="rok-pulse-dot cool" style="width:6px;height:6px;box-shadow:none;"></span>Cooldown</span>
                            @else
                                <span class="rok-chip ready"><span class="rok-pulse-dot ready" style="width:6px;height:6px;"></span>Ready</span>
                            @endif

                            <!-- Contextual Overflow Menu (...) -->
                            <div class="dropdown">
                                <button type="button" class="btn btn-icon btn-rok-ghost" style="width: 28px; height: 28px;" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Aksi lain KD #{{ $kd }}">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" style="min-width: 215px;">
                                    @if(!$isKdLocked)
                                        <li>
                                            <button type="button" class="dropdown-item btn-toggle-lock" data-kd="{{ $kd }}">
                                                <i class="bi bi-shield-lock text-primary"></i> Kunci Sesi KD
                                            </button>
                                        </li>
                                    @elseif($isLockedByMe || $isAdmin)
                                        <li>
                                            <button type="button" class="dropdown-item btn-toggle-lock" data-kd="{{ $kd }}">
                                                <i class="bi bi-unlock-fill text-warning"></i> Lepas Kunci ({{ $lockedBy }})
                                            </button>
                                        </li>
                                    @endif

                                    @if($readyCount > 0 && !$repliedAt)
                                        <li>
                                            <button type="button" class="dropdown-item btn-ack-kd" data-kd="{{ $kd }}">
                                                <i class="bi bi-hand-thumbs-up text-info"></i> Tandai Saya OTW
                                            </button>
                                        </li>
                                    @endif

                                    <li>
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalExtendCdKD{{ $kd }}">
                                            <i class="bi bi-plus-circle text-info"></i> Tambah Jeda (+CD)
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalCooldownKD{{ $kd }}">
                                            <i class="bi bi-clock-history text-primary"></i> Atur Siklus CD ({{ $kdCooldownHours }}j)
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item btn-toggle-mute-kd" data-kd="{{ $kd }}">
                                            <i class="bi {{ $isKdMuted ? 'bi-sun-fill text-warning' : 'bi-moon-stars text-secondary' }}"></i> {{ $isKdMuted ? 'Bangunkan Bot CD' : 'Mode Tidur KD' }}
                                        </button>
                                    </li>

                                    <li><hr class="dropdown-divider my-1"></li>

                                    <li>
                                        <button type="button" class="dropdown-item btn-bot-notify-kd" data-kd="{{ $kd }}">
                                            <i class="bi bi-robot text-success"></i> Kirim Bot WA (Fonnte)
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

                                    @if($isAdmin)
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalAdjustKD{{ $kd }}">
                                            <i class="bi bi-sliders text-warning"></i> Adjust Log Joki
                                        </button>
                                    </li>
                                    @endif
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="rok-kd-body">
                        @if($isKdLocked)
                            <div class="rok-notice-bar lock">
                                <span class="text-truncate"><i class="bi bi-shield-lock-fill me-1"></i>Dikunci: <b>{{ $lockedBy }}</b> ({{ $lockMinsLeft }}m)</span>
                                @if($isLockedByMe || $isAdmin)
                                    <button type="button" class="btn btn-xs btn-outline-warning btn-toggle-lock" data-kd="{{ $kd }}">Lepas</button>
                                @endif
                            </div>
                        @endif

                        @if($readyCount > 0)
                            @if($repliedAt)
                                @if($minsSinceReply < $maxWorkMinutes)
                                    <div class="rok-notice-bar working">
                                        <span class="text-truncate"><i class="bi bi-person-check-fill me-1"></i>Dikerjakan: <b>{{ $currentKd->replied_by ?: 'Operator' }}</b></span>
                                        <span class="rok-mono small">{{ max(0, $maxWorkMinutes - $minsSinceReply) }}m</span>
                                    </div>
                                @else
                                    <div class="rok-notice-bar overdue">
                                        <span class="text-truncate"><i class="bi bi-exclamation-triangle-fill me-1"></i>Overdue ({{ $minsSinceReply }}m)</span>
                                        <span class="rok-mono small">Spam {{ $spamOverdueInterval }}m</span>
                                    </div>
                                @endif
                            @else
                                <div class="rok-notice-bar unreplied">
                                    <span class="text-truncate"><i class="bi bi-bell-fill me-1"></i>Belum dibalas (Spam {{ $spamUnrepliedInterval }}m)</span>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-ack-kd" data-kd="{{ $kd }}">OTW</button>
                                </div>
                            @endif
                        @endif

                        <!-- Core Metrics -->
                        <div class="rok-kd-metrics">
                            <div class="rok-kd-metric">
                                <div class="rok-kd-metric-lbl">Akun &amp; Karakter</div>
                                <div class="rok-kd-metric-val">
                                    {{ $totalAkun }} Email <span class="text-muted fw-normal">· {{ $totalChars }} Char</span>
                                </div>
                            </div>
                            <div class="rok-kd-metric">
                                <div class="rok-kd-metric-lbl">Countdown Terlama</div>
                                <div class="rok-kd-metric-val rok-mono">
                                    <span class="{{ $cooldownText ? 'text-warning' : 'text-success' }}" data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}">
                                        @if($cooldownText)
                                            Tunggu <b>{{ $cooldownText }}</b>
                                        @else
                                            <i class="bi bi-check2-circle me-1"></i>Semua Siap!
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Compact Operator Log Chips + Optional Admin Quick Adjust -->
                        <div class="p-2 rounded-3 border" style="background: rgba(11, 15, 23, 0.42);">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted fw-bold" style="font-size: 10.5px; letter-spacing: 0.05em;">LOG JOKI</span>
                                @if($isAdmin)
                                    <button type="button" class="btn btn-link p-0 text-decoration-none text-muted small" style="font-size: 11px;" data-bs-toggle="collapse" data-bs-target="#quickAdjKD{{ $kd }}">
                                        <i class="bi bi-sliders me-1"></i>Kelola
                                    </button>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap gap-1">
                                @forelse($knownWorkers as $wName)
                                    @php
                                        $wStat = $kdStatList->firstWhere('worker_name', $wName);
                                        $wCount = $wStat ? $wStat->farm_count : 0;
                                    @endphp
                                    <span class="rok-chip tabular-num">
                                        <i class="bi bi-person text-primary"></i>
                                        <span>{{ $wName }}:</span>
                                        <b class="text-primary">{{ $wCount }}x</b>
                                    </span>
                                @empty
                                    <span class="text-muted small">Belum ada operator</span>
                                @endforelse
                            </div>

                            @if($isAdmin && count($knownWorkers) > 0)
                                <div class="collapse mt-2" id="quickAdjKD{{ $kd }}">
                                    <div class="row g-2">
                                        @foreach($knownWorkers as $wName)
                                            @php
                                                $wStat = $kdStatList->firstWhere('worker_name', $wName);
                                                $wCount = $wStat ? $wStat->farm_count : 0;
                                            @endphp
                                            <div class="{{ count($knownWorkers) === 1 ? 'col-12' : 'col-6' }}">
                                                <div class="bg-white p-2 rounded border">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <span class="text-muted fw-bold text-truncate small" style="font-size: 11px;">{{ $wName }}</span>
                                                        <span class="fs-4 fw-bold text-primary lh-1" style="font-size: 0.95rem !important;">{{ $wCount }}<span class="fs-6 text-muted fw-normal" style="font-size: 0.72rem !important;">x</span></span>
                                                    </div>
                                                    <div class="d-flex justify-content-end gap-1">
                                                        <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST" class="m-0 form-adjust-log">
                                                            @csrf
                                                            <input type="hidden" name="worker_name" value="{{ $wName }}">
                                                            <input type="hidden" name="action" value="decrement">
                                                            <button type="submit" class="btn btn-xs btn-outline-danger btn-decrement" title="Kurangi 1 (-1)" {{ $wCount <= 0 ? 'disabled' : '' }}>-1</button>
                                                        </form>
                                                        <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST" class="m-0 form-adjust-log">
                                                            @csrf
                                                            <input type="hidden" name="worker_name" value="{{ $wName }}">
                                                            <input type="hidden" name="action" value="increment">
                                                            <button type="submit" class="btn btn-xs btn-outline-success btn-increment" title="Tambah 1 (+1)">+1</button>
                                                        </form>
                                                        <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST" class="m-0 form-adjust-log" data-confirm="Reset log {{ $wName }} di KD #{{ $kd }} jadi 0?">
                                                            @csrf
                                                            <input type="hidden" name="worker_name" value="{{ $wName }}">
                                                            <input type="hidden" name="action" value="reset">
                                                            <button type="submit" class="btn btn-xs btn-outline-secondary btn-reset" title="Reset ke 0"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- 1 Primary CTA + 2 Quiet Secondary Triggers -->
                        <div class="mt-auto d-flex flex-column gap-2">
                            @if($readyCount > 0)
                                <form action="/jadwal/kd/{{ $kd }}/farm" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="worker_name" value="{{ $activeWorker ?? '' }}">
                                    <button type="submit" class="btn btn-rok-primary btn-sm w-100 py-2">
                                        <i class="bi bi-lightning-charge-fill"></i>
                                        <span>Panen {{ $readyCount }} Char · {{ $activeWorker ?: 'Admin (Tanpa +1)' }}</span>
                                    </button>
                                </form>
                            @else
                                <form action="/jadwal/kd/{{ $kd }}/force-ready" method="POST" class="m-0 form-force-ready">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-warning btn-sm w-100 py-2" title="Selesaikan lebih awal — reset cooldown semua char KD ini">
                                        <i class="bi bi-check2-circle"></i>
                                        <span>Get Ready Sekarang</span>
                                    </button>
                                </form>
                            @endif

                            <div class="d-flex gap-2">
                                <button class="btn btn-xs btn-rok-ghost flex-grow-1 py-1" type="button" data-bs-toggle="collapse" data-bs-target="#collapseKD{{ $kd }}" aria-expanded="false">
                                    <i class="bi bi-list-ul"></i> Detail ({{ $totalChars }})
                                </button>
                                <button type="button" class="btn btn-xs btn-rok-ghost flex-grow-1 py-1" data-bs-toggle="modal" data-bs-target="#modalCredsKD{{ $kd }}">
                                    <i class="bi bi-key-fill text-primary"></i> Akun
                                </button>
                            </div>

                            <!-- Collapsible Character List -->
                            <div class="collapse mt-1" id="collapseKD{{ $kd }}">
                                <div class="p-2 rounded-3 border" style="background: rgba(7, 10, 16, 0.65); max-height: 240px; overflow-y: auto;">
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
                                        <div class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom small">
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-truncate">{{ $char->ign }}</div>
                                                <div class="text-muted text-truncate" style="font-size: 11px;">
                                                    @if($char->gameAccount)
                                                        <span>{{ $char->gameAccount->email }}</span>
                                                        @if(($char->gameAccount->status ?: 'aman') !== 'aman')
                                                            @php $cAccMeta = $char->gameAccount->statusMeta(); @endphp
                                                            <span class="badge {{ $cAccMeta['badge'] }} ms-1" style="font-size: 9.5px;">{{ $cAccMeta['label'] }}</span>
                                                        @endif
                                                        <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1" data-copy="{{ $char->gameAccount->email }}" data-copy-label="Email ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Email"><i class="bi bi-clipboard text-primary"></i></button>
                                                        @if($char->gameAccount->password)
                                                            <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1 text-warning" data-copy="{{ $char->gameAccount->password }}" data-copy-label="Password ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Sandi"><i class="bi bi-key-fill"></i></button>
                                                        @endif
                                                    @else
                                                        -
                                                    @endif
                                                    · <span class="text-primary fw-semibold">{{ $char->farm_count }}x</span>
                                                </div>
                                            </div>
                                            <div class="flex-shrink-0">
                                                @if($charOnCooldown)
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        <span class="rok-chip cool rok-mono" style="font-size: 10px; padding: 2px 7px;">{{ $charCooldownText }}</span>
                                                        <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 js-open-extend-cd-char" data-char-id="{{ $char->id }}" data-char-ign="{{ $char->ign }}" title="Tambah jeda">+CD</button>
                                                        <form action="/akun/char/{{ $char->id }}/force-ready" method="POST" class="d-inline m-0 form-force-ready">
                                                            @csrf
                                                            <button type="submit" class="btn btn-xs btn-outline-warning py-0 px-2" title="Force Ready">Ready</button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <form action="/akun/char/{{ $char->id }}/farm" method="POST" class="d-inline m-0">
                                                        @csrf
                                                        <button type="submit" class="btn btn-xs btn-success py-0 px-2"><i class="bi bi-play-fill"></i>Panen</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Modal Atur / Reset Log KD #{{ $kd }} -->
            <div class="modal fade" id="modalAdjustKD{{ $kd }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold"><i class="bi bi-sliders text-primary me-2"></i>Atur &amp; Reset Log KD #{{ $kd }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-3">
                            <p class="text-muted small mb-3">Sesuaikan jumlah login jika salah panen, atau reset catatan kerja kembali ke 0.</p>
                            <form action="/jadwal/kd/{{ $kd }}/adjust-log" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Pilih Operator</label>
                                    <select name="worker_name" class="form-select form-select-sm" required>
                                        @foreach($knownWorkers as $w)
                                            <option value="{{ $w }}">{{ $w }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Aksi</label>
                                    <select name="action" class="form-select form-select-sm" data-toggle-set-target="#customInputKD{{ $kd }}">
                                        <option value="increment">Tambah 1 (+1)</option>
                                        <option value="decrement">Kurangi 1 (-1)</option>
                                        <option value="reset">Reset Jadi 0</option>
                                        <option value="set">Atur Angka Tertentu (Custom)</option>
                                    </select>
                                </div>
                                <div class="mb-3 d-none" id="customInputKD{{ $kd }}">
                                    <label class="form-label">Jumlah Baru</label>
                                    <input type="number" name="custom_count" class="form-control form-control-sm" min="0" placeholder="Contoh: 100">
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="apply_to_chars" value="1" id="applyCheckKD{{ $kd }}" checked>
                                    <label class="form-check-label small text-muted" for="applyCheckKD{{ $kd }}">
                                        Terapkan juga ke masing-masing karakter di KD ini
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-rok-primary btn-sm w-100">
                                    <i class="bi bi-check2-circle"></i> Simpan Perubahan
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Atur Cooldown KD #{{ $kd }} -->
            <div class="modal fade" id="modalCooldownKD{{ $kd }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold"><i class="bi bi-clock-history text-primary me-1"></i> Jeda Panen KD #{{ $kd }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-3">
                            <form action="/jadwal/kd/{{ $kd }}/set-cooldown" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Waktu Jeda (Jam)</label>
                                    <div class="input-group">
                                        <input type="number" step="0.5" min="0.5" max="48" name="cooldown_hours" id="inputCooldownKD{{ $kd }}" class="form-control fw-bold fs-5 text-center text-primary rok-mono" value="{{ $kdCooldownHours }}" required>
                                        <span class="input-group-text">Jam</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        @foreach([1,2,3,4,5,6] as $hOpt)
                                            <button type="button" class="btn btn-xs {{ $hOpt === 4 ? 'btn-outline-primary' : 'btn-outline-secondary' }}" data-set-target="#inputCooldownKD{{ $kd }}" data-set-value="{{ $hOpt }}">{{ $hOpt }}j</button>
                                        @endforeach
                                    </div>
                                </div>
                                @if($isAdmin)
                                <div class="border-top pt-2 mt-2 mb-3">
                                    <div class="form-check form-switch m-0">
                                        <input type="hidden" name="is_kd_muted" value="0">
                                        <input class="form-check-input" type="checkbox" name="is_kd_muted" value="1" id="checkMuteKD{{ $kd }}" {{ $isKdMuted ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="checkMuteKD{{ $kd }}">Mode Tidur KD Ini</label>
                                    </div>
                                    <div class="text-muted small mt-1" style="font-size: 11px;">Bot tidak spam WA khusus KD ini saat jam tidur.</div>
                                </div>
                                @endif
                                <button type="submit" class="btn btn-rok-primary btn-sm w-100 py-2">
                                    <i class="bi bi-save"></i> Simpan Jeda KD #{{ $kd }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Extend CD KD #{{ $kd }} -->
            <div class="modal fade" id="modalExtendCdKD{{ $kd }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form action="/jadwal/kd/{{ $kd }}/extend-cooldown" method="POST" class="form-extend-cd">
                            @csrf
                            <div class="modal-header">
                                <h6 class="modal-title fw-bold"><i class="bi bi-clock-history text-info me-1"></i> Tambah Waktu Jeda: KD #{{ $kd }}</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-3">
                                <div class="alert alert-info py-2 px-3 small mb-3">
                                    Hanya berlaku untuk siklus berjalan ini. Setelah panen berikutnya kembali ke <b>{{ $kdCooldownHours }} Jam</b>.
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3 p-2 rounded border" style="background: rgba(11,15,23,0.5);">
                                    <div>
                                        <span class="text-muted small">Sisa Sekarang</span>
                                        <div class="fw-bold">{{ $cooldownText ? 'Tunggu ' . $cooldownText : 'Semua Siap Panen' }}</div>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-muted small">Siklus Standar</span>
                                        <div class="fw-bold text-primary">{{ $kdCooldownHours }} Jam</div>
                                    </div>
                                </div>
                                <label class="form-label">Pilih Cepat Tambahan Waktu</label>
                                <div class="d-flex gap-1 flex-wrap mb-3">
                                    @foreach([15 => '+15m', 30 => '+30m', 60 => '+60m', 80 => '+80m', 90 => '+90m', 120 => '+2j'] as $mVal => $mLbl)
                                        <button type="button" class="btn btn-sm {{ $mVal === 80 ? 'btn-outline-primary active fw-bold' : 'btn-outline-secondary' }} rounded-pill px-3 btn-quick-minute" data-val="{{ $mVal }}">{{ $mLbl }}</button>
                                    @endforeach
                                </div>
                                <label class="form-label">Atau Ketik Jumlah Menit</label>
                                <div class="input-group">
                                    <input type="number" name="minutes" class="form-control fw-bold fs-5 text-center text-info rok-mono" value="80" required min="1" max="1440">
                                    <span class="input-group-text">Menit</span>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-rok-ghost btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-rok-primary btn-sm px-3">Terapkan Tambahan Jeda</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @include('partials.modal-kd-creds', ['kd' => $kd, 'chars' => $chars])
        @empty
            <div class="col-12">
                <div class="rok-empty-state">
                    @include('partials.rok-icons-svg', ['name' => 'empty-citadel'])
                    <h5 class="fw-bold mb-1">Belum Ada Kingdom Terdaftar</h5>
                    <p class="text-muted small mb-3 mx-auto" style="max-width: 440px;">
                        Tambahkan akun Gmail dan karakter farm terlebih dahulu untuk mengaktifkan jadwal panen otomatis.
                    </p>
                    <a href="/akun" class="btn btn-sm btn-rok-primary px-4">
                        <i class="bi bi-people"></i> Buka Database Akun
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Statistik & Grafik (Collapsible) -->
    <div class="mt-4">
        @include('partials.operator-recap-card', ['recapStats' => $recapStats, 'recapCollapsible' => true, 'recapCollapseId' => 'collapseJadwalRecapStats'])
    </div>
</main>

<!-- Floating Bulk Action Bar -->
<div class="rok-bulk-bar" id="rokBulkBar" role="region" aria-label="Aksi massal KD terpilih">
    <span class="rok-chip gold"><i class="bi bi-check2-square"></i><span id="rokBulkCount">0 KD dipilih</span></span>
    <button type="button" class="btn btn-xs btn-rok-primary" id="rokBulkCopyWa">
        <i class="bi bi-whatsapp"></i> Salin Rekap WA
    </button>
    <button type="button" class="btn btn-xs btn-rok-ghost" id="rokBulkToggleDetails">
        <i class="bi bi-arrows-expand"></i> Detail
    </button>
    <button type="button" class="btn btn-xs btn-outline-danger" id="rokBulkClear">
        <i class="bi bi-x-lg"></i>
    </button>
</div>

<!-- Slide-Over Drawer: Kontrol Bot WA & Utilitas -->
<div class="offcanvas offcanvas-end rok-drawer" tabindex="-1" id="drawerBotControl" aria-labelledby="drawerBotControlLabel">
    <div class="offcanvas-header">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0" id="drawerBotControlLabel"><i class="bi bi-robot text-primary me-2"></i>Kontrol Bot &amp; Utilitas</h5>
            <div class="text-muted small">Semua kontrol cepat tanpa memenuhi toolbar utama</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-3">
        <!-- Status Bot CD & Kuota -->
        <div class="rok-drawer-section">
            <div class="rok-drawer-label">Status Otomatisasi</div>
            <div class="d-flex flex-column gap-2">
                <button type="button" class="btn btn-sm {{ $isAutoNotify ? 'btn-success' : 'btn-dark' }} w-100 justify-content-between" id="btnToggleBotCD" data-active="{{ $isAutoNotify ? '1' : '0' }}">
                    <span><i class="bi {{ $isAutoNotify ? 'bi-bell-fill' : 'bi-moon-stars-fill' }} me-1"></i> {{ $isAutoNotify ? 'Bot CD: AKTIF' : 'Bot CD: TIDUR' }}</span>
                    <span class="small opacity-75">Klik ubah</span>
                </button>

                @if(!empty($snap))
                    <div class="p-2 rounded border d-flex justify-content-between align-items-center small" style="background: rgba(18,24,38,0.85);">
                        <span>
                            <i class="bi bi-whatsapp text-success me-1"></i>
                            {{ $snapInvalid ? 'Token Invalid' : ($snapConnected === false ? 'WA Terputus' : 'Kuota WA: ' . ($snapQuota ?? '-')) }}
                        </span>
                        <span class="text-muted" style="font-size: 11px;">{{ $snap['checked_at'] ?? '-' }}</span>
                    </div>
                @endif

                @if($isAdmin && $isAutoNotify && $cronStaleWarn)
                    <div class="alert {{ $cronFailedInit ? 'alert-danger' : 'alert-warning' }} py-2 px-3 small mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <b>{{ $cronFailedInit ? 'Cron WA Gagal' : ('Cron ' . (isset($botCronMeta['checked_ago_minutes']) ? $botCronMeta['checked_ago_minutes'] . 'm lalu' : 'Belum Aktif')) }}</b>
                        <div class="mt-1 opacity-75" style="font-size: 11px;">Cek terakhir: {{ $botCronMeta['checked_at_wib'] ?: 'Belum pernah' }}</div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Pengiriman Rekap WA -->
        <div class="rok-drawer-section">
            <div class="rok-drawer-label">Kirim Rekap WhatsApp</div>
            <div class="d-flex flex-column gap-2">
                <button type="button" class="btn btn-sm btn-rok-primary w-100 justify-content-between" id="btnBotShareAll">
                    <span><i class="bi bi-robot me-1"></i> Kirim Bot Rekap Otomatis</span>
                    <i class="bi bi-send"></i>
                </button>
                <button type="button" class="btn btn-sm btn-rok-ghost w-100 justify-content-between" id="btnShareAllWA">
                    <span><i class="bi bi-whatsapp text-success me-1"></i> Buka Rekap WA Manual</span>
                    <i class="bi bi-box-arrow-up-right small"></i>
                </button>
            </div>
        </div>

        <!-- Alarm & Browser -->
        <div class="rok-drawer-section">
            <div class="rok-drawer-label">Alarm &amp; Utilitas Browser</div>
            <div class="d-flex flex-column gap-2">
                <button type="button" class="btn btn-sm btn-outline-success w-100 justify-content-between" id="btnToggleAudioAlarm">
                    <span><i class="bi bi-volume-up-fill me-1" id="iconAudioAlarm"></i> <span id="labelAudioAlarm">Alarm: ON</span></span>
                    <span class="small opacity-75">Toggle</span>
                </button>
                <button type="button" class="btn btn-sm btn-rok-ghost w-100 justify-content-start" id="btnTestAudioAlarm">
                    <i class="bi bi-play-circle text-primary me-1"></i> Tes Bunyi Alarm &amp; Notifikasi
                </button>
                <button type="button" class="btn btn-sm btn-rok-ghost w-100 justify-content-start" id="btnToggleAutoRefresh">
                    <i class="bi bi-arrow-repeat text-secondary me-1"></i> <span id="labelAutoRefresh">Auto Refresh 60d: OFF</span>
                </button>
                <button type="button" class="btn btn-sm btn-rok-ghost w-100 justify-content-start d-none" id="btnInstallPwa">
                    <i class="bi bi-phone text-primary me-1"></i> Install Aplikasi (PWA)
                </button>
            </div>
        </div>

        @if($isAdmin)
        <div class="rok-drawer-section mb-0">
            <div class="rok-drawer-label">Konfigurasi Admin</div>
            <button type="button" class="btn btn-sm btn-outline-primary w-100 justify-content-between" data-bs-dismiss="offcanvas" data-bs-toggle="modal" data-bs-target="#modalSettingWA">
                <span><i class="bi bi-gear-fill me-1"></i> Setting Bot WA (Fonnte)</span>
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
        @endif
    </div>
</div>

<!-- Modal Pengaturan Bot WhatsApp Otomatis (Fonnte API) -->
<div class="modal fade" id="modalSettingWA" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-robot text-primary me-1"></i> Pengaturan Bot WhatsApp Otomatis (Fonnte)
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="alert alert-success py-2 px-3 small mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-lightning-charge-fill me-1"></i> Cara Pakai Bot Otomatis:</div>
                    <ol class="ps-3 mb-0" style="font-size: 11.5px;">
                        <li>Daftar di <a href="https://fonnte.com" target="_blank" rel="noopener noreferrer" class="fw-bold text-success text-decoration-underline">fonnte.com</a> &amp; scan QR dengan nomor WA.</li>
                        <li>Salin <b>API Token</b> lalu tempel di bawah.</li>
                        <li>Aktifkan <b>Auto-Send</b> dan pasang URL Cron di cron-job.org tiap 5 menit.</li>
                    </ol>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label m-0">1. Fonnte API Token</label>
                        <span id="badgeDeviceStatus" class="badge bg-secondary" style="font-size: 10px;">Belum Dicek</span>
                    </div>
                    <input type="text" style="display:none" tabindex="-1" autocomplete="username">
                    <input type="password" style="display:none" tabindex="-1" autocomplete="current-password">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-key-fill text-warning"></i></span>
                        <input type="password" id="inputFonnteToken" autocomplete="new-password" class="form-control" placeholder="Tempel Token Fonnte…">
                        <button class="btn btn-rok-ghost" type="button" id="btnToggleTokenVisibility" title="Lihat/Sembunyikan Token"><i class="bi bi-eye"></i></button>
                    </div>
                    <div id="botDeviceHealthBox" class="alert py-2 px-2 mt-2 mb-0 d-none" style="font-size: 11px;"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label mb-1">1B. Token Cadangan / Auto-Failover (Opsional)</label>
                    <textarea id="inputFonnteBackupTokens" rows="2" class="form-control form-control-sm font-monospace" placeholder="1 token per baris…" style="font-size: 12px;"></textarea>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label m-0">2. Nomor WA atau ID Grup Tujuan</label>
                        <button type="button" class="btn btn-xs btn-outline-primary" id="btnFetchWAGroups"><i class="bi bi-people-fill"></i> Pilih Grup WA</button>
                    </div>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-telephone-fill text-success"></i></span>
                        <input type="text" id="inputSettingWAPhone" class="form-control" placeholder="08123456789 atau 120363xxxx@g.us">
                    </div>
                    <div id="containerGroupList" class="mt-2 p-2 border rounded small d-none" style="background: rgba(11,15,23,0.6); max-height: 180px; overflow-y: auto;">
                        <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom">
                            <span class="fw-bold small">Pilih Grup Tujuan:</span>
                            <button type="button" class="btn-close" style="font-size: 9px;" id="btnCloseGroupList"></button>
                        </div>
                        <div id="groupListItems" class="d-flex flex-column gap-1"></div>
                    </div>
                </div>

                <div class="rok-drawer-section">
                    <div class="form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="checkAutoNotify" {{ $isAutoNotify ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold small" for="checkAutoNotify" id="lblCheckAutoNotify">
                            {{ $isAutoNotify ? '🔔 Pengingat Bot CD: AKTIF' : '😴 Mode Tidur: AKTIF (Bot Dimatikan)' }}
                        </label>
                    </div>
                </div>

                <div class="rok-drawer-section">
                    <div class="rok-drawer-label">Aturan Jeda Spam &amp; Waktu Pengerjaan</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label mb-1">Unreplied (Menit)</label>
                            <input type="number" id="inputSpamUnrepliedInterval" class="form-control form-control-sm text-center fw-bold rok-mono" value="{{ $spamUnrepliedInterval ?? 30 }}" min="1" max="1440">
                            <div class="d-flex gap-1 flex-wrap mt-1">
                                @foreach([5,10,15,30] as $v)
                                    <button type="button" class="btn btn-xs {{ $v === 30 ? 'btn-outline-primary active fw-bold' : 'btn-outline-secondary' }} btn-quick-unreplied" data-val="{{ $v }}">{{ $v }}m</button>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Batas OTW (Menit)</label>
                            <input type="number" id="inputMaxWorkMinutes" class="form-control form-control-sm text-center fw-bold rok-mono" value="{{ $maxWorkMinutes ?? 30 }}" min="1" max="1440">
                            <div class="d-flex gap-1 flex-wrap mt-1">
                                @foreach([15,30,45,60] as $v)
                                    <button type="button" class="btn btn-xs {{ $v === 30 ? 'btn-outline-primary active fw-bold' : 'btn-outline-secondary' }} btn-quick-maxwork" data-val="{{ $v }}">{{ $v }}m</button>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Overdue (Menit)</label>
                            <input type="number" id="inputSpamOverdueInterval" class="form-control form-control-sm text-center fw-bold rok-mono" value="{{ $spamOverdueInterval ?? 15 }}" min="1" max="1440">
                            <div class="d-flex gap-1 flex-wrap mt-1">
                                @foreach([5,10,15,30] as $v)
                                    <button type="button" class="btn btn-xs {{ $v === 15 ? 'btn-outline-primary active fw-bold' : 'btn-outline-secondary' }} btn-quick-overdue" data-val="{{ $v }}">{{ $v }}m</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" id="checkQuietHours" {{ ($quietHoursEnabled ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="checkQuietHours" id="lblCheckQuietHours">🌙 Jam Hening Malam (00:00 – 08:00 WIB)</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label m-0">3. Webhook Fonnte</label>
                        <button type="button" class="btn btn-xs btn-rok-ghost" id="btnCopyWebhookUrl"><i class="bi bi-clipboard"></i> Salin URL</button>
                    </div>
                    <input type="text" id="inputWebhookUrl" class="form-control form-control-sm font-monospace" readonly value="{{ url('/api/fonnte/webhook') }}">
                </div>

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
                <div class="rok-drawer-section mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label m-0">4. Auto-Scheduler Cron 24/7</label>
                        <span id="badgeCronStatus" class="badge {{ (!$cronCheckedWibInit || $cronFailedCard) ? 'bg-danger' : ($cronStaleInit ? 'bg-warning text-dark' : 'bg-success') }}" style="font-size: 10px;">
                            @if(!$cronCheckedWibInit) Belum Pernah Jalan
                            @elseif($cronFailedCard) Gagal Kirim WA ({{ $cronAgoInit <= 0 ? 'Baru saja' : "{$cronAgoInit}m lalu" }})
                            @elseif($cronStaleInit) Terlambat ({{ $cronAgoInit }}m lalu)
                            @else Aktif ({{ $cronAgoInit <= 0 ? 'Baru saja' : "{$cronAgoInit}m lalu" }})
                            @endif
                        </span>
                    </div>
                    <div id="cronStatusDetail" class="text-muted mb-2" style="font-size: 11px;">
                        @if($cronCheckedWibInit)
                            Cek terakhir: <b>{{ $cronCheckedWibInit }}</b> via <b>{{ $cronMetaInit['source'] ?? '-' }}</b> · Spam WA terakhir: <b>{{ $cronSentWibInit ? "{$cronSentWibInit} ({$cronSentAgoInit}m lalu)" : 'Belum ada' }}</b>
                            @if($cronErrInit)<div class="text-danger fw-semibold mt-1">Error: {{ $cronErrInit }}</div>@endif
                        @else
                            Pasang URL cron di cron-job.org tiap 5 menit agar bot tetap jalan walau browser ditutup.
                        @endif
                    </div>
                    <div class="input-group input-group-sm mb-2">
                        <input type="text" id="inputCronUrl" class="form-control font-monospace" readonly value="{{ $isAdmin ? ($cronUrl ?? url('/api/bot/cron')) : url('/api/bot/cron') }}" style="font-size: 11px;">
                        <button type="button" class="btn btn-rok-ghost" id="btnCopyCronUrl"><i class="bi bi-clipboard"></i> Salin</button>
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-primary" id="btnRunCronNow"><i class="bi bi-play-fill"></i> Cek Spam Sekarang</button>
                </div>

                <div class="d-flex flex-column gap-2">
                    <button type="button" class="btn btn-rok-primary btn-sm w-100 py-2" id="btnSaveBotSettings">
                        <i class="bi bi-save"></i> Simpan Pengaturan Bot
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-success btn-sm flex-grow-1" id="btnTestBotSend">
                            <i class="bi bi-send-check"></i> Tes Kirim Pesan via Bot
                        </button>
                        <button type="button" class="btn btn-rok-ghost btn-sm" id="btnTestDeviceConn">
                            <i class="bi bi-broadcast"></i> Cek Device
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Shared Modal Extend CD Single Char -->
<div class="modal fade" id="modalExtendCdCharShared" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form action="#" method="POST" class="form-extend-cd" id="formExtendCdCharShared">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" style="font-size: 13.5px;"><i class="bi bi-clock-history text-info me-1"></i> +Jeda: <span id="extendCdCharSharedTitle">-</span></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <p class="text-muted small mb-2">Tambah jeda khusus karakter ini (hanya siklus berjalan):</p>
                    <div class="input-group input-group-sm mb-2">
                        <input type="number" name="minutes" id="extendCdCharSharedMinutes" class="form-control text-center fw-bold rok-mono" value="60" required min="1" max="1440">
                        <span class="input-group-text">Menit</span>
                    </div>
                    <div class="d-flex gap-1 flex-wrap">
                        @foreach([30 => '+30m', 60 => '+60m', 80 => '+80m', 120 => '+2j'] as $mVal => $mLbl)
                            <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-minute" data-val="{{ $mVal }}">{{ $mLbl }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-rok-ghost btn-xs" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-rok-primary btn-xs">Tambah Jeda</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.modal-all-creds', ['accounts' => $accounts ?? collect()])
@include('partials.rok-shell-scripts', ['includeChartJs' => true])

<script>
(function() {
    'use strict';

    document.querySelectorAll('form.form-force-ready').forEach(form => {
        form.addEventListener('submit', async function(e) {
            if (form.dataset.submitting === 'true') { e.preventDefault(); return; }
            form.dataset.submitting = 'true';
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Memproses…';
            }
            try {
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (response.ok && data.success) {
                    sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                    if (window.Satset?.toast) window.Satset.toast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 450);
                } else {
                    form.dataset.submitting = 'false';
                    if (window.Satset?.toast) window.Satset.toast(data.message || 'Gagal melakukan Get Ready', 'danger');
                    if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
                }
            } catch (err) {
                form.dataset.submitting = 'false';
                form.submit();
            }
        });
    });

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
            if (form.dataset.submitting === 'true') { e.preventDefault(); return; }
            form.dataset.submitting = 'true';
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…';
            }
            try {
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (response.ok && data.success) {
                    sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                    if (window.Satset?.toast) window.Satset.toast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 550);
                } else {
                    form.dataset.submitting = 'false';
                    if (window.Satset?.toast) window.Satset.toast(data.message || 'Gagal menambah waktu jeda', 'danger');
                    if (btn) { btn.disabled = false; btn.innerHTML = originalHtml; }
                }
            } catch (err) {
                form.dataset.submitting = 'false';
                form.submit();
            }
        });
    });

    const btnToggleBotCD = document.getElementById('btnToggleBotCD');
    if (btnToggleBotCD) {
        btnToggleBotCD.addEventListener('click', async function() {
            if (btnToggleBotCD.disabled) return;
            btnToggleBotCD.disabled = true;
            const origHtml = btnToggleBotCD.innerHTML;
            btnToggleBotCD.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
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
                    if (window.Satset?.toast) window.Satset.toast(data.message, 'success');
                    setTimeout(() => window.location.reload(), 550);
                } else {
                    btnToggleBotCD.disabled = false;
                    btnToggleBotCD.innerHTML = origHtml;
                    if (window.Satset?.toast) window.Satset.toast(data.message || 'Gagal mengubah status Bot CD', 'danger');
                }
            } catch (err) {
                btnToggleBotCD.disabled = false;
                btnToggleBotCD.innerHTML = origHtml;
                if (window.Satset?.toast) window.Satset.toast('Gagal menghubungi server', 'danger');
            }
        });
    }
})();
</script>
</body>
</html>
