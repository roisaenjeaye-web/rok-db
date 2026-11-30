@extends('layouts.dasher')

@section('title', 'Ternak Farm - RoK Joki Admin')

@php $isAdmin = $isAdmin ?? false; @endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-people-fill text-primary"></i> Manajemen Akun & Karakter (Ternak)
            </h4>
            <p class="text-muted small mb-0">Kelola akun Gmail, suntik karakter massal, dan monitoring per Kingdom</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($isAdmin)
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" style="font-size: 11px;">
                    <i class="bi bi-shield-lock-fill me-1"></i>Admin
                </span>
            @endif
            <button type="button" class="btn btn-dark btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalAllCreds" title="Cari & 1-Click Copy Gmail + Password">
                <i class="bi bi-key-fill text-warning me-1"></i> Copy Akun
            </button>
            <a href="/jadwal" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-alarm me-1"></i> Ke Jadwal Farm
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Form (Tambah Akun, Suntik Char & List Gmail) -->
        <div class="col-lg-4 order-2 order-lg-1">
            <div class="card mb-4">
                <div class="card-header bg-white text-primary py-3">
                    <i class="bi bi-google me-1"></i> 1. Tambah Akun Gmail
                </div>
                <div class="card-body p-3">
                    <form action="/akun/tambah" method="POST">
                        @csrf
                        <div class="mb-3">
                            <input type="email" class="form-control form-control-sm" name="email" required placeholder="Email (Contoh: rois@gmail.com)">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control form-control-sm" name="password" placeholder="Password (Opsional)">
                        </div>
                        <div class="mb-3">
                            <input type="text" class="form-control form-control-sm" name="notes" placeholder="Catatan (Bind Lilith, dll)">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold py-2">
                            <i class="bi bi-plus-circle me-1"></i> Simpan Akun
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-white text-success py-3">
                    <i class="bi bi-person-plus-fill me-1"></i> 2. Suntik Char Massal
                </div>
                <div class="card-body p-3">
                    <form action="/akun/tambah-char" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">PILIH AKUN GMAIL</label>
                            <select class="form-select form-select-sm" name="game_account_id" required>
                                <option value="">-- Pilih Email --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->email }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">KD CHAR</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light">#</span>
                                    <input type="number" class="form-control" name="kd_number" required placeholder="2357">
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">JML CHAR</label>
                                <input type="number" class="form-control form-control-sm" name="jumlah" required min="1" value="1">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">IGN (OPSIONAL)</label>
                            <input type="text" class="form-control form-control-sm" name="ign" placeholder="Misal: Farm KD 2359">
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100 fw-bold py-2">
                            <i class="bi bi-rocket-takeoff me-1"></i> Suntik Char
                        </button>
                    </form>
                </div>
            </div>

            <div class="card mb-4 cred-search-scope" id="listKelolaAkun">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-2 px-3">
                    <span class="text-dark fw-bold small"><i class="bi bi-person-lines-fill text-primary me-1"></i> 3. Kelola Akun Gmail (<span class="cred-visible-count">{{ $accounts->count() }} Akun</span>)</span>
                    <div class="d-flex align-items-center gap-1">
                        @if($accounts->count() > 0)
                            <button type="button" class="btn btn-xs btn-dark btn-copy-all-creds" data-target-list="#listKelolaAkun" data-format="pipe" title="Salin semua Gmail & Password">
                                <i class="bi bi-files"></i> Salin Semua
                            </button>
                        @endif
                        <button class="btn btn-xs btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAllAccounts">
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
                    <div class="card-body p-2" style="max-height: 400px; overflow-y: auto;">
                        @forelse($accounts as $acc)
                            @php
                                $accSearch = strtolower($acc->email . ' ' . ($acc->notes ?? '') . ' ' . $acc->characters->pluck('kd_number')->unique()->map(fn($k) => 'kd ' . $k . ' #' . $k)->implode(' ') . ' ' . $acc->characters->pluck('ign')->implode(' '));
                            @endphp
                            <div class="p-2 border rounded-3 bg-white mb-2 shadow-xs cred-account-item"
                                 data-search="{{ $accSearch }}"
                                 data-email="{{ $acc->email }}"
                                 data-password="{{ $acc->password ?? '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="text-truncate" style="max-width: 72%;">
                                        <div class="fw-bold small text-truncate text-dark">{{ $acc->email }}</div>
                                        <div class="text-muted" style="font-size: 11px;">
                                            @if($acc->password)
                                                <i class="bi bi-key text-warning"></i> <span class="user-select-all">{{ $acc->password }}</span> |
                                            @endif
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 9px;">{{ $acc->characters->count() }} Char</span>
                                            @if($acc->notes)
                                                <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 9px;">{{ $acc->notes }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                        <button type="button" class="btn btn-xs btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $acc->id }}" title="Edit Akun & Kelola Karakter">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <form action="/akun/{{ $acc->id }}/hapus" method="POST" class="m-0 d-inline" onsubmit="return confirm('Yakin ingin menghapus akun {{ $acc->email }} beserta SEMUA karakternya? Data tidak bisa dikembalikan!');">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus Akun">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1 mt-2 pt-1 border-top border-dashed">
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

        <!-- Kolom Data Akun & Char Dikategorikan per KD -->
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

                    <div class="col-md-6 kd-card-wrapper" data-kd="{{ $kd }}" data-has-ready="{{ $readyCount > 0 ? 'true' : 'false' }}">
                        <div class="card rok-card-hover h-100 border-top border-4 {{ $readyCount > 0 ? 'border-danger' : 'border-secondary' }}">
                            <div class="card-header d-flex justify-content-between align-items-center bg-light py-2 px-3">
                                <div class="d-flex align-items-center gap-2">
                                    <h5 class="m-0 fw-bold {{ $readyCount > 0 ? 'text-danger' : 'text-secondary' }}">
                                        <i class="bi bi-geo-alt-fill"></i> KD #{{ $kd }}
                                    </h5>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1" style="font-size: 10px;">
                                        <i class="bi bi-clock-history me-1"></i>Jeda {{ $kdCooldownHours }} Jam
                                    </span>
                                </div>
                                <div class="kd-status-badge">
                                    @if($readyCount == 0)
                                        <span class="badge bg-secondary"><i class="bi bi-lock-fill"></i> All Cooldown</span>
                                    @else
                                        <span class="badge bg-success"><i class="bi bi-unlock-fill"></i> Ready</span>
                                    @endif
                                </div>
                            </div>

                            <div class="card-body d-flex flex-column p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom border-dashed pb-2">
                                    <span class="text-muted small fw-bold"><i class="bi bi-envelope-paper me-1"></i>TOTAL AKUN</span>
                                    <span class="fw-bold fs-6">{{ $totalAkun }} Email <span class="text-muted fw-normal">({{ $totalChars }} Char)</span></span>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-2 border-bottom border-dashed pb-2">
                                    <span class="text-muted small fw-bold"><i class="bi bi-check-circle-fill text-success me-1"></i>SIAP PANEN</span>
                                    <span class="fw-bold fs-6 text-success">{{ $readyCount }} Char</span>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted small fw-bold"><i class="bi bi-stopwatch-fill text-warning me-1"></i>JEDA TERLAMA</span>
                                    <span class="fw-bold fs-6 {{ $cooldownText ? 'text-warning' : 'text-success' }}" data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}">
                                        {{ $cooldownText ? 'Tunggu ' . $cooldownText : 'Semua Siap!' }}
                                    </span>
                                </div>

                                <div class="d-flex flex-column gap-2 mt-auto">
                                    @if($readyCount > 0)
                                        <form action="/jadwal/kd/{{ $kd }}/farm" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-danger w-100 fw-bold py-2">
                                                <i class="bi bi-lightning-charge-fill me-1"></i> Panen Serentak ({{ $readyCount }} Char)
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-secondary w-100 fw-bold py-2" disabled>
                                            <i class="bi bi-clock-history me-1"></i> Sedang Cooldown
                                        </button>
                                    @endif

                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-outline-secondary flex-grow-1 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseKD{{ $kd }}" aria-expanded="false">
                                            <i class="bi bi-list-ul me-1"></i> Rincian Char ({{ $totalChars }})
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-dark fw-bold px-2 py-2 d-flex align-items-center gap-1 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalCredsKD{{ $kd }}" title="Data Akun & 1-Click Copy Gmail / Sandi">
                                            <i class="bi bi-key-fill text-warning"></i> <span style="font-size: 11px;">Akun</span>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-success fw-bold btn-bot-notify-kd px-2 py-2 d-flex align-items-center gap-1 shadow-xs"
                                            data-kd="{{ $kd }}"
                                            title="Kirim Otomatis via Bot Fonnte (Tanpa Buka WhatsApp)">
                                            <i class="bi bi-robot"></i> <span style="font-size: 11px;">Bot</span>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success fw-bold btn-wa-single-kd px-2 py-2 d-flex align-items-center gap-1"
                                            data-kd="{{ $kd }}"
                                            data-ready="{{ $readyCount }}"
                                            data-total="{{ $totalChars }}"
                                            data-cooldown="{{ $cooldownText }}"
                                            data-cooldown-hours="{{ $kdCooldownHours }}"
                                            data-target-time="{{ $maxCooldownEnd ? $maxCooldownEnd->timestamp : 0 }}"
                                            data-worker="{{ $activeWorker ?? '' }}"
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
                                                    <div class="d-flex justify-content-between align-items-center mb-1 pb-1 border-bottom border-dashed">
                                                        <div class="text-truncate me-1" style="font-size: 11px;">
                                                            <b class="text-dark"><i class="bi bi-envelope-fill text-primary me-1"></i> {{ $acc->email ?? 'Akun' }}</b>
                                                            @if($acc)
                                                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1" data-copy="{{ $acc->email }}" data-copy-label="Email ({{ $acc->email }})" data-copy-compact title="Salin Email">
                                                                    <i class="bi bi-clipboard text-primary"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-link text-primary p-0 ms-1" style="font-size: 11px; text-decoration: none;" data-bs-toggle="modal" data-bs-target="#modalEditAcc{{ $acc->id }}" title="Edit Akun Gmail">
                                                                    <i class="bi bi-pencil-square"></i>
                                                                </button>
                                                            @endif
                                                            @if($acc && $acc->password)
                                                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none text-muted ms-1 small btn-copy-cred" data-copy="{{ $acc->password }}" data-copy-label="Password ({{ $acc->email }})" title="Salin Sandi">
                                                                    <i class="bi bi-key-fill text-warning"></i> {{ $acc->password }} <i class="bi bi-clipboard text-secondary" style="font-size: 9px;"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none text-dark ms-1 btn-copy-cred" data-copy="{{ $acc->email }}&#10;{{ $acc->password }}" data-copy-label="Email & Sandi ({{ $acc->email }})" data-copy-compact title="Salin Email & Sandi sekaligus">
                                                                    <i class="bi bi-files"></i>
                                                                </button>
                                                            @endif
                                                            @if($acc && $acc->notes)
                                                                <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 9px;">{{ $acc->notes }}</span>
                                                            @endif
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1">
                                                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 9px;">{{ $charsOfAcc->count() }} Char</span>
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
                                                            <div class="d-flex justify-content-between align-items-center bg-light rounded px-2 py-1" style="font-size: 11px;">
                                                                <div>
                                                                    <span class="fw-semibold text-dark">{{ $char->ign }}</span>
                                                                    <span class="text-muted ms-1" style="font-size: 10px;">(Log: {{ $char->farm_count }}x)</span>
                                                                </div>
                                                                <div class="d-flex align-items-center gap-1">
                                                                    @if($charOnCooldown)
                                                                        <span class="badge bg-secondary" style="font-size: 9px;">
                                                                            <i class="bi bi-clock-history"></i> {{ $charCooldownText }}
                                                                        </span>
                                                                    @else
                                                                        <form action="/akun/char/{{ $char->id }}/farm" method="POST" class="m-0 d-inline">
                                                                            @csrf
                                                                            <button type="submit" class="btn btn-xs btn-success py-0 px-2" style="font-size: 9px;">
                                                                                <i class="bi bi-check2"></i> Selesai
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark py-0 px-1" data-bs-toggle="modal" data-bs-target="#modalEditChar{{ $char->id }}" title="Edit Karakter">
                                                                        <i class="bi bi-pencil"></i>
                                                                    </button>
                                                                    @if($isAdmin)
                                                                        <form action="/akun/char/{{ $char->id }}/hapus" method="POST" class="m-0 d-inline" onsubmit="return confirm('⚠️ Yakin hapus karakter {{ $char->ign }} dari KD #{{ $char->kd_number }}?');">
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
                                                                                <button type="button" class="dropdown-item py-1" data-bs-toggle="modal" data-bs-target="#modalAdjustChar{{ $char->id }}">
                                                                                    <i class="bi bi-sliders text-primary me-2"></i> Atur Log / Jeda
                                                                                </button>
                                                                            </li>
                                                                            <li>
                                                                                <button type="button" class="dropdown-item py-1" data-bs-toggle="modal" data-bs-target="#modalEditChar{{ $char->id }}">
                                                                                    <i class="bi bi-pencil-square text-warning me-2"></i> Edit Karakter
                                                                                </button>
                                                                            </li>
                                                                            <li><hr class="dropdown-divider my-1"></li>
                                                                            @if($isAdmin)
                                                                                <li>
                                                                                    <form action="/akun/char/{{ $char->id }}/hapus" method="POST" class="m-0" onsubmit="return confirm('Yakin hapus karakter {{ $char->ign }}?');">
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
                        <div class="card">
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
                <div class="card border-top border-4 border-warning mt-4 mb-4">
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
                                            <div class="fw-bold small text-truncate text-dark">{{ $uAcc->email }}</div>
                                            <div class="text-muted" style="font-size: 11px;"><i class="bi bi-key text-warning"></i> {{ $uAcc->password ?: 'Kosong' }}</div>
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
                                            <form action="/akun/{{ $uAcc->id }}/hapus" method="POST" class="m-0 d-inline" onsubmit="return confirm('Yakin ingin menghapus akun {{ $uAcc->email }}?');">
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
@endsection

@push('modals')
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
                        <form action="/akun/{{ $acc->id }}/update" method="POST" id="formEditAcc{{ $acc->id }}">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-muted">EMAIL AKUN GMAIL</label>
                                <div class="input-group input-group-sm">
                                    <input type="email" id="editAccEmail{{ $acc->id }}" name="email" value="{{ $acc->email }}" required class="form-control">
                                    <button type="button" class="btn btn-outline-primary btn-copy-cred" data-copy-target="#editAccEmail{{ $acc->id }}" data-copy-label="Email ({{ $acc->email }})" data-copy-compact title="Salin Email">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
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

                        <div class="border-top border-dashed pt-3">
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
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 9px;">KD #{{ $c->kd_number }}</span>
                                                    <span class="ms-1">Farm: <b class="text-success">{{ $c->farm_count }}x</b></span>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                <button type="button" class="btn btn-xs btn-outline-warning text-dark px-2"
                                                        data-bs-toggle="modal" data-bs-target="#modalEditChar{{ $c->id }}"
                                                        title="Edit IGN / Pindah KD">
                                                    <i class="bi bi-pencil-fill me-1"></i> Edit
                                                </button>
                                                @if($isAdmin)
                                                    <form action="/akun/char/{{ $c->id }}/hapus" method="POST" class="m-0 d-inline"
                                                          onsubmit="sessionStorage.setItem('satset_reopen_modal', '#modalEditAcc{{ $acc->id }}'); return confirm('⚠️ Yakin hapus karakter {{ $c->ign }} dari KD #{{ $c->kd_number }}?');">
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

    @foreach($characters as $char)
        <div class="modal fade" id="modalEditChar{{ $char->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-light py-2">
                        <h6 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-warning me-1"></i> Edit Karakter: {{ $char->ign }}</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="/akun/char/{{ $char->id }}/update" method="POST" id="formUpdateChar{{ $char->id }}">
                        @csrf
                        <div class="modal-body p-3">
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-muted">IGN / NAMA CHAR</label>
                                <input type="text" name="ign" value="{{ $char->ign }}" required class="form-control form-control-sm">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-muted">NOMOR KD</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">#</span>
                                    <input type="number" name="kd_number" value="{{ $char->kd_number }}" required class="form-control">
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-muted">PINDAH KE AKUN GMAIL</label>
                                <select name="game_account_id" class="form-select form-select-sm" required>
                                    @foreach($accounts as $a)
                                        <option value="{{ $a->id }}" {{ $char->game_account_id == $a->id ? 'selected' : '' }}>
                                            {{ $a->email }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>
                    <div class="modal-footer bg-light p-2 d-flex justify-content-between">
                        @if($isAdmin)
                            <form action="/akun/char/{{ $char->id }}/hapus" method="POST" class="m-0"
                                  onsubmit="sessionStorage.setItem('satset_reopen_modal', '#modalEditAcc{{ $char->game_account_id }}'); return confirm('⚠️ Yakin hapus karakter {{ $char->ign }} permanen?');">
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
                            <button type="submit" form="formUpdateChar{{ $char->id }}" class="btn btn-primary btn-sm fw-bold">
                                <i class="bi bi-save me-1"></i> Simpan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalAdjustChar{{ $char->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-light py-2">
                        <h6 class="modal-title fw-bold text-primary"><i class="bi bi-sliders me-1"></i> Atur Log & Jeda: {{ $char->ign }}</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="/akun/char/{{ $char->id }}/adjust-log" method="POST">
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
                                <select name="action" class="form-select form-select-sm" onchange="document.getElementById('customInputChar{{ $char->id }}').classList.toggle('d-none', this.value !== 'set')">
                                    <option value="reset_cooldown">✨ Reset Jeda (Langsung Jadikan Siap Panen)</option>
                                    <option value="decrement">Kurangi Log 1 (-1)</option>
                                    <option value="reset">Reset Log Jadi 0</option>
                                    <option value="set">Atur Angka Tertentu (Custom Log)</option>
                                </select>
                            </div>
                            <div class="mb-3 d-none" id="customInputChar{{ $char->id }}">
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
    @endforeach

    @foreach($groupedByKD as $kd => $kdChars)
        @include('partials.modal-kd-creds', ['kd' => $kd, 'chars' => $kdChars])
    @endforeach

    @include('partials.modal-all-creds', ['accounts' => $accounts])
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reopen = sessionStorage.getItem('satset_reopen_modal');
    if (reopen) {
        sessionStorage.removeItem('satset_reopen_modal');
        const modalEl = document.querySelector(reopen);
        if (modalEl && window.bootstrap) {
            new bootstrap.Modal(modalEl).show();
        }
    }
});
</script>
@endpush
