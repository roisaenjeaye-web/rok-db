@extends('layouts.dasher')

@section('title', 'Jadwal Farm - RoK Joki Admin')

@php
    $isAdmin = $isAdmin ?? false;
    $activeWorker = $activeWorker ?? (auth()->check() && !auth()->user()->isAdmin() ? auth()->user()->name : ($knownWorkers[0] ?? 'Operator'));
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-alarm-fill text-primary"></i> Jadwal Farm
            </h4>
            <p class="text-muted small mb-0">
                Pantau & panen serentak akun farm multi-operator
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">Joki Aktif: {{ $activeWorker }}</span>
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($isAdmin)
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" style="font-size: 11px;">
                    <i class="bi bi-shield-lock-fill me-1"></i>Admin
                </span>
            @endif
            <button type="button" class="btn btn-dark btn-sm fw-semibold d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalAllCreds" title="Brankas Akun: Cari & 1-Click Copy Gmail + Password">
                <i class="bi bi-key-fill text-warning"></i> <span>Copy Akun</span>
            </button>
            <a href="/akun" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-people me-1"></i> <span class="d-none d-sm-inline">Database </span>Akun
            </a>
        </div>
    </div>

    <!-- Filter, Pencarian & Kontrol Bot -->
    <div class="card mb-4">
        <div class="card-body p-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-1 overflow-auto py-1" style="white-space: nowrap;">
                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 py-1 btn-filter-kd active" data-filter="all" style="font-size: 12px;">
                    <i class="bi bi-grid-fill me-1"></i> Semua ({{ count($groupedByKD) }})
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 btn-filter-kd" data-filter="ready" style="font-size: 12px;">
                    <i class="bi bi-lightning-charge-fill me-1"></i> Siap Panen Saja
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 btn-filter-kd" data-filter="cooldown" style="font-size: 12px;">
                    <i class="bi bi-clock-history me-1"></i> Sedang Cooldown
                </button>
            </div>

            <div class="d-flex align-items-center gap-1 ms-auto flex-wrap">
                <div class="input-group input-group-sm position-relative" style="min-width: 140px; max-width: 190px;">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" id="inputSearchKD" name="search_kd_number_no_autofill_{{ time() }}" autocomplete="new-password" autocorrect="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-form-type="other" class="form-control border-start-0 border-end-0" placeholder="Cari KD #...">
                    <button class="btn btn-outline-secondary border-start-0 d-none" type="button" id="btnClearSearchKD" title="Hapus pencarian">
                        <i class="bi bi-x"></i>
                    </button>
                </div>

                <button type="button" class="btn btn-sm {{ $isAutoNotify ? 'btn-success' : 'btn-dark' }} rounded-pill px-3 py-1 fw-bold shadow-xs d-flex align-items-center gap-1" id="btnToggleBotCD" data-active="{{ $isAutoNotify ? '1' : '0' }}" title="{{ $isAutoNotify ? 'Klik untuk Matikan CD (Mode Tidur) — Bot tidak akan spam WA' : 'Klik untuk Aktifkan CD Kembali' }}" style="font-size: 11px;">
                    <i class="bi {{ $isAutoNotify ? 'bi-bell-fill text-warning' : 'bi-moon-stars-fill text-warning' }}"></i>
                    <span>{{ $isAutoNotify ? 'CD: AKTIF' : 'CD: TIDUR' }}</span>
                </button>

                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 py-1 fw-bold shadow-xs d-flex align-items-center gap-1" id="btnBotShareAll" style="font-size: 11.5px;" title="Kirim Rekap Otomatis via Bot Fonnte (Tanpa Buka WA)">
                    <i class="bi bi-robot"></i> <span>Bot Rekap</span>
                </button>

                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2 py-1 fw-bold shadow-xs d-flex align-items-center gap-1" id="btnToggleAudioAlarm" title="Alarm Suara Web: Bunyi Beep & Bicara saat KD Siap Panen" style="font-size: 11px;">
                    <i class="bi bi-volume-up-fill" id="iconAudioAlarm"></i> <span id="labelAudioAlarm">Alarm: ON</span>
                </button>

                @if($isAdmin)
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 30px; height: 30px; font-size: 13px;" data-bs-toggle="modal" data-bs-target="#modalSettingWA" title="Pengaturan Bot WA Fonnte (Admin Only)">
                        <i class="bi bi-gear-fill"></i>
                    </button>
                @endif

                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Alat Lainnya" style="font-size: 11px;">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-1" style="font-size: 12.5px; min-width: 190px;">
                        <li>
                            <button type="button" class="dropdown-item rounded d-flex align-items-center gap-2 py-2" id="btnShareAllWA">
                                <i class="bi bi-whatsapp text-success"></i> <span>Manual WA Rekap</span>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item rounded d-flex align-items-center gap-2 py-2" id="btnTestAudioAlarm">
                                <i class="bi bi-play-circle text-warning"></i> <span>Tes Bunyi Alarm</span>
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item rounded d-flex align-items-center gap-2 py-2 d-none" id="btnInstallPwa">
                                <i class="bi bi-phone text-primary"></i> <span>Install App (PWA)</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3" id="kd-card-container">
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

                $kdStatList = isset($kdStats[$kd]) ? $kdStats[$kd] : collect();
                $isKdMuted = $kdMuteMap[$kd] ?? false;

                $currentKd = isset($kingdoms[$kd]) ? $kingdoms[$kd] : null;
                $isKdLocked = $currentKd ? $currentKd->isLocked() : false;
                $lockedBy = $currentKd ? $currentKd->getActiveLockHolder() : null;
                $lockMinsLeft = $currentKd ? $currentKd->getLockMinutesLeft() : 0;
                $isLockedByMe = ($lockedBy === $activeWorker);
            @endphp

            <div class="col-xl-4 col-lg-6 kd-card-wrapper" data-kd="{{ $kd }}" data-has-ready="{{ $readyCount > 0 ? 'true' : 'false' }}">
                <div class="card rok-card-hover h-100 border-top border-4 {{ $readyCount > 0 ? 'border-danger' : 'border-secondary' }}">
                    <div class="card-header d-flex justify-content-between align-items-center bg-light py-2 px-3">
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="m-0 fw-bold {{ $readyCount > 0 ? 'text-danger' : 'text-secondary' }}">
                                <i class="bi bi-geo-alt-fill"></i> KD #{{ $kd }}
                            </h5>
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fw-bold" data-bs-toggle="modal" data-bs-target="#modalCooldownKD{{ $kd }}" title="Ubah Waktu Jeda KD Ini">
                                <i class="bi bi-clock-history me-1"></i>{{ $kdCooldownHours }}j
                            </button>
                        </div>
                        <div class="kd-status-badge d-flex align-items-center gap-1">
                            @if($isKdMuted)
                                <button type="button" class="btn btn-xs btn-dark rounded-pill px-2 py-0 fw-bold shadow-xs btn-toggle-mute-kd" data-kd="{{ $kd }}" title="Mode Tidur aktif. Klik untuk Bangunkan / Aktifkan kembali Bot CD untuk KD #{{ $kd }}">
                                    <i class="bi bi-moon-stars-fill text-warning me-1"></i>Tidur
                                </button>
                            @endif
                            @if($readyCount == 0)
                                <span class="badge bg-secondary"><i class="bi bi-lock-fill"></i> All Cooldown</span>
                            @else
                                <span class="badge bg-success"><i class="bi bi-unlock-fill"></i> Ready</span>
                            @endif
                        </div>
                    </div>

                    <div class="card-body d-flex flex-column p-3">
                        {{-- Active Session Lock --}}
                        @if($isKdLocked)
                            <div class="alert alert-warning py-1 px-2 mb-2 d-flex justify-content-between align-items-center rounded-2 border-warning shadow-xs" style="font-size: 11px;">
                                <span class="text-truncate me-1 text-dark">
                                    <i class="bi bi-shield-lock-fill text-danger me-1"></i> <b>KUNCI AKTIF:</b> {{ $lockedBy }} ({{ $lockMinsLeft }}m)
                                </span>
                                @if($isLockedByMe || $isAdmin)
                                    <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0 fw-bold btn-toggle-lock" data-kd="{{ $kd }}" title="Buka Kunci KD ini">
                                        <i class="bi bi-unlock"></i> Lepas
                                    </button>
                                @endif
                            </div>
                        @endif

                        {{-- Status Bot Reply / Overdue --}}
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
                                        <span class="badge bg-primary text-white" title="Sisa batas waktu pengerjaan sebelum spam overdue">Tenggat {{ max(0, $maxWorkMinutes - $minsSinceReply) }}m</span>
                                    </div>
                                @else
                                    <div class="alert alert-danger py-1 px-2 mb-2 d-flex justify-content-between align-items-center rounded-2 border-danger shadow-xs" style="font-size: 11px;">
                                        <span class="text-truncate me-1 fw-bold text-danger">
                                            <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i> OVERDUE ({{ $minsSinceReply }}m)! Belum diceklis
                                        </span>
                                        <span class="badge bg-danger text-white">Spam {{ $spamOverdueInterval }}m</span>
                                    </div>
                                @endif
                            @else
                                <div class="alert alert-warning py-1 px-2 mb-2 d-flex justify-content-between align-items-center rounded-2 border-0 shadow-xs" style="font-size: 11px;">
                                    <span class="text-truncate me-1 text-dark">
                                        <i class="bi bi-bell-fill text-warning me-1"></i> Belum Dibalas (Spam {{ $spamUnrepliedInterval }}m)
                                    </span>
                                    <button type="button" class="btn btn-xs btn-outline-dark rounded-pill px-2 py-0 fw-bold btn-ack-kd" data-kd="{{ $kd }}" title="Tandai Anda sedang mengerjakan KD ini">
                                        <i class="bi bi-hand-thumbs-up me-1"></i>Saya OTW
                                    </button>
                                </div>
                            @endif
                        @endif

                        <div class="d-flex justify-content-between align-items-center mb-2 border-bottom border-dashed pb-2">
                            <span class="text-muted small fw-bold"><i class="bi bi-envelope-paper me-1"></i>TOTAL AKUN</span>
                            <span class="fw-bold fs-6">{{ $totalAkun }} Email <span class="text-muted fw-normal">({{ $totalChars }} Char)</span></span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2 border-bottom border-dashed pb-2">
                            <span class="text-muted small fw-bold"><i class="bi bi-check-circle-fill text-success me-1"></i>SIAP PANEN</span>
                            <span class="fw-bold fs-6 text-success">{{ $readyCount }} Char</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2 border-bottom border-dashed pb-2">
                            <span class="text-muted small fw-bold"><i class="bi bi-hourglass-split text-info me-1"></i>SIKLUS PANEN</span>
                            <span class="fw-bold fs-6 text-primary">
                                Tiap {{ $kdCooldownHours }} Jam
                                <button type="button" class="btn btn-link btn-xs p-0 text-decoration-none ms-1" data-bs-toggle="modal" data-bs-target="#modalCooldownKD{{ $kd }}">
                                    <i class="bi bi-pencil-square"></i> Ubah
                                </button>
                            </span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted small fw-bold"><i class="bi bi-stopwatch-fill text-warning me-1"></i>JEDA TERLAMA</span>
                            <div class="d-flex align-items-center gap-1">
                                <span class="fw-bold fs-6 {{ $cooldownText ? 'text-warning' : 'text-success' }}" data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}">
                                    {{ $cooldownText ? 'Tunggu ' . $cooldownText : 'Semua Siap!' }}
                                </span>
                                <button type="button" class="btn btn-outline-info btn-xs py-0 px-2 fw-bold rounded-pill text-decoration-none shadow-xs" style="font-size: 11px;" data-bs-toggle="modal" data-bs-target="#modalExtendCdKD{{ $kd }}" title="Tambah jeda kendala molor (+CD)">
                                    <i class="bi bi-clock-history"></i> +CD
                                </button>
                            </div>
                        </div>

                        <!-- REKAP LOG JOKI KD INI -->
                        <div class="bg-light p-2 px-3 rounded-3 mb-3 border border-dashed">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small fw-bold">
                                    <i class="bi bi-people-fill text-primary me-1"></i> LOG JOKI KD #{{ $kd }}
                                </span>
                                @if($isAdmin)
                                    <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none small text-muted" data-bs-toggle="modal" data-bs-target="#modalAdjustKD{{ $kd }}">
                                        <i class="bi bi-sliders"></i> Log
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
                                        <div class="bg-white p-2 rounded border text-center shadow-xs">
                                            <div class="text-muted small fw-bold text-truncate"><i class="bi bi-person-fill text-primary"></i> {{ $wName }}</div>
                                            <div class="fs-4 fw-bold text-primary my-1">{{ $wCount }}<span class="fs-6 text-muted fw-normal">x</span></div>
                                            @if($isAdmin)
                                                <div class="d-flex justify-content-center gap-1">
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
                                            @else
                                                <div class="text-muted small py-1" style="font-size: 11px;">
                                                    <i class="bi bi-shield-check text-success me-1"></i> Terverifikasi
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center text-muted small py-2">
                                        Belum ada operator terdaftar
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Tombol Aksi Utama -->
                        <div class="d-flex flex-column gap-2 mt-auto">
                            @if($readyCount > 0)
                                <form action="/jadwal/kd/{{ $kd }}/farm" method="POST" class="m-0">
                                    @csrf
                                    <input type="hidden" name="worker_name" value="{{ $activeWorker }}">
                                    <button type="submit" class="btn btn-danger w-100 fw-bold shadow-sm py-2">
                                        <i class="bi bi-lightning-charge-fill me-1"></i> Panen Serentak ({{ $readyCount }} Char)
                                        <span class="d-block text-white-50 small fw-normal" style="font-size: 11px;">Joki: <b>{{ $activeWorker }}</b></span>
                                    </button>
                                </form>
                            @else
                                <div class="d-flex gap-2">
                                    <button class="btn btn-secondary flex-grow-1 fw-bold" disabled>
                                        <i class="bi bi-clock-history me-1"></i> Sedang Cooldown
                                        @if($cooldownText)
                                            <span class="d-block small fw-normal text-white-50" style="font-size: 11px;">Tunggu {{ $cooldownText }} lagi</span>
                                        @endif
                                    </button>
                                    <form action="/jadwal/kd/{{ $kd }}/force-ready" method="POST" class="m-0 form-force-ready">
                                        @csrf
                                        <button type="submit" class="btn btn-warning fw-bold px-3 h-100 text-dark" title="Selesaikan lebih awal — reset cooldown semua char KD ini jadi siap panen sekarang!">
                                            <i class="bi bi-check2-circle me-1"></i>Get Ready
                                        </button>
                                    </form>
                                </div>
                            @endif

                            <div class="d-flex gap-1 flex-wrap">
                                <button class="btn btn-sm btn-outline-secondary flex-grow-1" type="button" data-bs-toggle="collapse" data-bs-target="#collapseKD{{ $kd }}" aria-expanded="false">
                                    <i class="bi bi-list-ul me-1"></i> Rincian ({{ $totalChars }})
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-2 py-1 d-flex align-items-center gap-1 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalCredsKD{{ $kd }}" title="Data Akun & 1-Click Copy Gmail / Sandi">
                                    <i class="bi bi-key-fill text-warning"></i> <span style="font-size: 11px;">Akun</span>
                                </button>
                                @if(!$isKdLocked)
                                    <button type="button" class="btn btn-sm btn-outline-primary fw-bold btn-toggle-lock px-2 py-1 d-flex align-items-center gap-1 shadow-xs" data-kd="{{ $kd }}" title="Kunci KD #{{ $kd }} (Saya sedang macul)">
                                        <i class="bi bi-shield-lock"></i> <span style="font-size: 11px;">Kunci</span>
                                    </button>
                                @elseif($isLockedByMe || $isAdmin)
                                    <button type="button" class="btn btn-sm btn-warning text-dark fw-bold btn-toggle-lock px-2 py-1 d-flex align-items-center gap-1 shadow-xs" data-kd="{{ $kd }}" title="Lepas Kunci KD #{{ $kd }}">
                                        <i class="bi bi-unlock-fill"></i> <span style="font-size: 11px;">Lepas</span>
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-secondary fw-bold px-2 py-1 d-flex align-items-center gap-1" disabled title="Sedang dikerjakan oleh {{ $lockedBy }}">
                                        <i class="bi bi-lock-fill"></i> <span style="font-size: 11px;">{{ Str::limit($lockedBy, 7) }}</span>
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-success fw-bold btn-bot-notify-kd px-2 py-1 d-flex align-items-center gap-1 shadow-xs"
                                    data-kd="{{ $kd }}"
                                    title="Kirim Otomatis via Bot Fonnte (Tanpa Buka WhatsApp)">
                                    <i class="bi bi-robot"></i> <span style="font-size: 11px;">Bot</span>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success fw-bold btn-wa-single-kd px-2 py-1 d-flex align-items-center gap-1"
                                    data-kd="{{ $kd }}"
                                    data-ready="{{ $readyCount }}"
                                    data-total="{{ $totalChars }}"
                                    data-cooldown="{{ $cooldownText }}"
                                    data-cooldown-hours="{{ $kdCooldownHours }}"
                                    data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}"
                                    data-worker="{{ $activeWorker }}"
                                    title="Buka Chat WhatsApp (Direct WA)">
                                    <i class="bi bi-whatsapp"></i> <span style="font-size: 11px;">WA</span>
                                </button>
                            </div>

                            <div class="collapse mt-2" id="collapseKD{{ $kd }}">
                                <div class="card card-body bg-light p-2 mb-0 border" style="max-height: 220px; overflow-y: auto;">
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
                                        <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-dashed small">
                                            <div>
                                                <strong>{{ $char->ign }}</strong>
                                                <div class="text-muted" style="font-size: 11px;">
                                                    @if($char->gameAccount)
                                                        <span class="text-dark">{{ $char->gameAccount->email }}</span>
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
                                                        <button type="button" class="btn btn-xs btn-outline-info rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;" data-bs-toggle="modal" data-bs-target="#modalExtendCdChar{{ $char->id }}" title="Tambah waktu jeda char ini (+CD)">
                                                            +CD
                                                        </button>
                                                        <form action="/akun/char/{{ $char->id }}/force-ready" method="POST" class="d-inline m-0 form-force-ready">
                                                            @csrf
                                                            <button type="submit" class="btn btn-xs btn-warning text-dark rounded-pill px-2 py-0 fw-bold" style="font-size: 10px;" title="Reset jeda char ini jadi Siap Panen sekarang!">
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
        @empty
            <div class="col-12">
                <div class="card">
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
@endsection

@push('modals')
    @foreach ($groupedByKD as $kd => $chars)
        @php
            $kdCooldownHours = isset($kingdoms[$kd]) ? (float)$kingdoms[$kd]->cooldown_hours : 4.0;
            $kdCooldownMinutes = (int) round($kdCooldownHours * 60);
            $maxCooldownEnd = null;
            foreach ($chars as $c) {
                if ($c->last_farmed_at) {
                    $end = $c->last_farmed_at->copy()->addMinutes($kdCooldownMinutes);
                    if (now()->lessThan($end) && ($maxCooldownEnd === null || $end->greaterThan($maxCooldownEnd))) {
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
            $isKdMuted = $kdMuteMap[$kd] ?? false;
        @endphp

        {{-- Modals Extend CD Per Char --}}
        @foreach($chars as $char)
            <div class="modal fade" id="modalExtendCdChar{{ $char->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-sm">
                    <div class="modal-content border-0 shadow">
                        <form action="/akun/char/{{ $char->id }}/extend-cooldown" method="POST" class="form-extend-cd">
                            @csrf
                            <div class="modal-header bg-info text-white py-2">
                                <h6 class="modal-title fw-bold" style="font-size: 13px;">
                                    <i class="bi bi-clock-history me-1"></i> +Jeda: {{ $char->ign }}
                                </h6>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-3">
                                <p class="text-muted small mb-2" style="font-size: 11px;">
                                    Tambah waktu jeda khusus char ini (hanya untuk siklus ini):
                                </p>
                                <div class="input-group input-group-sm mb-2">
                                    <input type="number" name="minutes" class="form-control text-center fw-bold" value="60" required min="1" max="1440">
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
        @endforeach

        {{-- Modal Atur / Reset Log KD --}}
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
                                <select name="action" class="form-select form-select-sm" onchange="document.getElementById('customInputKD{{ $kd }}').classList.toggle('d-none', this.value !== 'set')">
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

        {{-- Modal Atur Cooldown KD --}}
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
                                    @foreach([1, 2, 3, 4, 5, 6] as $hr)
                                        <button type="button" class="btn btn-xs {{ $hr === 4 ? 'btn-outline-primary fw-bold' : 'btn-outline-secondary' }}" onclick="document.getElementById('inputCooldownKD{{ $kd }}').value = {{ $hr }};">{{ $hr }} Jam</button>
                                    @endforeach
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

        {{-- Modal Tambah Waktu Jeda (+CD) --}}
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

        @include('partials.modal-kd-creds', ['kd' => $kd, 'chars' => $chars])
    @endforeach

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
                    <div class="alert alert-success bg-success-subtle border border-success-subtle py-2 px-3 small mb-3">
                        <div class="fw-bold mb-1"><i class="bi bi-lightning-charge-fill text-success me-1"></i> Cara Pakai Bot Otomatis (100% Gratis):</div>
                        <ol class="ps-3 mb-0" style="font-size: 11px;">
                            <li>Buka & daftar gratis di <a href="https://fonnte.com" target="_blank" class="fw-bold text-success text-decoration-underline">fonnte.com <i class="bi bi-box-arrow-up-right"></i></a>.</li>
                            <li>Scan QR dengan nomor WA Anda (sama seperti buka WhatsApp Web).</li>
                            <li>Salin <b>API Token</b> dari Fonnte dan tempel di bawah ini.</li>
                            <li>Aktifkan <b>Auto-Send</b>: Bot otomatis kirim notif saat KD siap panen tanpa Anda klik manual!</li>
                        </ol>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-muted m-0">1. FONNTE API TOKEN</label>
                            <span id="badgeDeviceStatus" class="badge bg-secondary" style="font-size: 10px;">Belum Dicek</span>
                        </div>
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

                        <div id="containerGroupList" class="mt-2 p-2 bg-light border rounded small d-none" style="max-height: 180px; overflow-y: auto;">
                            <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom">
                                <span class="fw-bold text-dark" style="font-size: 11px;"><i class="bi bi-whatsapp text-success me-1"></i>Pilih Grup Tujuan:</span>
                                <button type="button" class="btn-close" style="font-size: 8px;" id="btnCloseGroupList"></button>
                            </div>
                            <div id="groupListItems" class="d-flex flex-column gap-1"></div>
                        </div>

                        <div class="form-text small" style="font-size: 11px;">
                            Bisa nomor pribadi (<code>08xx</code>), beberapa nomor dipisah koma, atau <b>ID Grup</b> (<code>...120363xxx@g.us</code>).
                        </div>
                    </div>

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

                    <div class="card border p-2 mb-3 bg-light">
                        <div class="fw-bold small text-dark mb-2 pb-1 border-bottom">
                            <i class="bi bi-sliders text-primary me-1"></i> ATURAN JEDA SPAM & WAKTU PENGERJAAN
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 11px;">
                                1. INTERVAL SPAM SIAP PANEN (BELUM DIBALAS):
                            </label>
                            <div class="input-group input-group-sm mb-1">
                                <input type="number" id="inputSpamUnrepliedInterval" class="form-control text-center fw-bold text-danger" value="{{ $spamUnrepliedInterval ?? 30 }}" min="1" max="1440">
                                <span class="input-group-text fw-bold">Menit Sekali</span>
                            </div>
                            <div class="d-flex gap-1 flex-wrap mb-1">
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-unreplied" data-val="10">10m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-unreplied" data-val="15">15m</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-unreplied" data-val="20">20m</button>
                                <button type="button" class="btn btn-xs btn-outline-primary active fw-bold btn-quick-unreplied" data-val="30">30m (Standar)</button>
                            </div>
                            <div class="text-muted" style="font-size: 10px;">
                                Jeda spam bot jika KD sudah siap panen tetapi belum ada yang membalas chat di grup WA.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1" style="font-size: 11px;">
                                2. BATAS MAKSIMAL WAKTU NGERJAIN (SETELAH BALAS "OTW"):
                            </label>
                            <div class="input-group input-group-sm mb-1">
                                <input type="number" id="inputMaxWorkMinutes" class="form-control text-center fw-bold text-primary" value="30" min="1" max="1440">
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

                    <div class="alert alert-light border small p-2 mb-3 shadow-xs">
                        <div class="fw-bold text-dark mb-1 d-flex align-items-center">
                            <i class="bi bi-shield-check text-success me-1 fs-6"></i> Ringkasan Alur Kerja Bot:
                        </div>
                        <ul class="mb-0 ps-3" style="font-size: 11px;">
                            <li><b>Chat Tunggal (Hemat Token):</b> Notifikasi beberapa KD digabung jadi <b>1 chat WA</b> beserta rincian waktu keterlambatan.</li>
                            <li><b>Siklus CD Bot:</b> Waktu jeda spam bot otomatis <b>mengikuti KD yang paling baru</b> selesai jeda/overdue.</li>
                            <li><b>Belum Dibalas:</b> Spam dikirim setiap <b>{{ $spamUnrepliedInterval ?? 30 }} menit sekali</b> (dapat diatur).</li>
                            <li><b>Balas OTW / Siap:</b> Diberi toleransi waktu ngerjain (misal <b>{{ $maxWorkMinutes ?? 30 }} menit</b>) tanpa spam.</li>
                            <li><b>Overdue:</b> Jika lewat batas waktu belum selesai di web, bot otomatis <b>spam tiap {{ $spamOverdueInterval ?? 15 }} menit sekali</b>.</li>
                            <li><b>Jam Hening Malam (00:00 - 08:00 WIB):</b> Spam bot berhenti jam 12 malam dan mulai lagi jam 8 pagi WIB.</li>
                            <li><b>Mode Tidur Manual:</b> Matikan CD di bar atas atau saklar di atas saat tim istirahat (Admin & Operator).</li>
                        </ul>
                    </div>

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

    @include('partials.modal-all-creds', ['accounts' => $accounts ?? collect()])
@endpush
