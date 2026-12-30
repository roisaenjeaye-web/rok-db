<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Panel Admin — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'admin', 'pageTitle' => 'Panel Admin'])

@php
    $baseExportParams = array_filter([
        'from' => $auditFilters['from'] ?? '',
        'to' => $auditFilters['to'] ?? '',
        'actor' => ($auditFilters['actor'] ?? 'ALL') !== 'ALL' ? $auditFilters['actor'] : '',
        'category' => ($auditFilters['category'] ?? 'ALL') !== 'ALL' ? $auditFilters['category'] : '',
        'only_anomaly' => !empty($auditFilters['only_anomaly']) ? '1' : '',
    ]);
    $rSettings = $recapStats['settings'] ?? [];
    $allKdNumbers = $recapStats['all_kd_numbers'] ?? [];
    $operatorsList = $recapStats['operators'] ?? [];
    $kdMetaByNum = collect($recapStats['kd_recaps'] ?? [])->keyBy('kd_number');
    $payPerMaculVal = (int) ($rSettings['pay_per_macul'] ?? 0);
    $defaultDailyVal = (int) ($rSettings['daily_target_macul'] ?? 6);
    $allBoundPhones = [];
    foreach ($waOperatorConfigs as $opCfg) {
        foreach ($opCfg['phones'] as $bp) {
            $allBoundPhones[] = ['phone' => $bp, 'worker' => $opCfg['name']];
        }
    }
@endphp

<main class="content" id="rois-main-content">
    <section class="rok-hero rok-reveal">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-hero-bg-art" loading="eager">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="rok-hero-title mb-0">Panel Kontrol Admin</h1>
                <span class="badge-role badge-role-admin"><i class="bi bi-shield-check"></i> Otoritas</span>
            </div>
            <p class="rok-hero-sub">Audit aktivitas, export Excel/CSV, target harian operator, payday otomatis, dan identitas bot WA.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-icon btn-rok-ghost btn-satset-refresh" title="Refresh" aria-label="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <a href="{{ route('admin.export', array_merge(['format' => 'xlsx'], $baseExportParams)) }}"
               class="btn btn-sm btn-rok-primary px-3"
               id="btnExportXlsx"
               data-export-base="{{ route('admin.export') }}">
                <i class="bi bi-file-earmark-excel-fill"></i> Export Excel (.xlsx)
            </a>
        </div>
    </section>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- 4 KPI Stats -->
    <div class="row g-3 mb-4 rok-reveal rok-reveal-d1">
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon" style="background: var(--accent-soft); color: var(--accent);"><i class="bi bi-people-fill"></i></div>
                <div><div class="fs-5 fw-bold rok-mono lh-1">{{ $users->count() }}</div><div class="text-muted mt-1 small">Total User</div></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon" style="background: var(--status-warn-soft); color: var(--status-warn);"><i class="bi bi-shield-check"></i></div>
                <div><div class="fs-5 fw-bold rok-mono lh-1">{{ $users->where('is_admin', true)->count() }}</div><div class="text-muted mt-1 small">Admin</div></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon" style="background: var(--status-cool-soft); color: var(--status-cool);"><i class="bi bi-person-badge-fill"></i></div>
                <div><div class="fs-5 fw-bold rok-mono lh-1">{{ $characters->count() }}</div><div class="text-muted mt-1 small">Total Char</div></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon" style="background: var(--status-ready-soft); color: var(--status-ready);"><i class="bi bi-hammer"></i></div>
                <div><div class="fs-5 fw-bold rok-mono lh-1">{{ $characters->sum('farm_count') }}</div><div class="text-muted mt-1 small">Total Macul</div></div>
            </div>
        </div>
    </div>

    <!-- 6-Tab Workspace -->
    <div class="rok-toolbar rok-reveal rok-reveal-d2">
        <div class="rok-segmented nav" role="tablist">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#paneAdminAudit" type="button" role="tab"><i class="bi bi-file-earmark-spreadsheet"></i> Audit &amp; Export</button>
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#paneAdminTarget" type="button" role="tab"><i class="bi bi-bullseye"></i> Target &amp; Rekap</button>
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#paneAdminPayday" type="button" role="tab"><i class="bi bi-cash-stack"></i> Payday</button>
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#paneAdminWa" type="button" role="tab"><i class="bi bi-whatsapp"></i> Identitas WA</button>
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#paneAdminUsers" type="button" role="tab"><i class="bi bi-people"></i> Pengguna</button>
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#paneAdminChars" type="button" role="tab"><i class="bi bi-hammer"></i> Adjust Char</button>
        </div>
    </div>

    <div class="tab-content rok-reveal rok-reveal-d3">
        <!-- TAB 1: AUDIT & EXPORT -->
        <div class="tab-pane fade show active" id="paneAdminAudit" role="tabpanel">
            <div class="card" id="auditSection">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span><i class="bi bi-file-earmark-spreadsheet-fill text-success me-1"></i> Audit Aktivitas &amp; Export CSV</span>
                        <span class="rok-chip">{{ $auditLogsTotal }} Log</span>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-xs btn-rok-ghost dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-filetype-csv"></i> Export CSV
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @foreach(['activity' => 'Log Aktivitas Kronologis', 'summary' => 'Ringkasan Operator & Admin', 'kd_stats' => 'Rekap Macul per KD', 'characters' => 'Detail Karakter (Raw DB)', 'kingdoms' => 'Stok & Status KD', 'salaries' => 'Catatan Gaji', 'orders' => 'Order Kas'] as $dsKey => $dsLbl)
                                <li><a class="dropdown-item btn-export-csv" data-dataset="{{ $dsKey }}" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => $dsKey], $baseExportParams)) }}">{{ $dsLbl }}</a></li>
                            @endforeach
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fw-semibold btn-export-csv" data-dataset="all" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'all'], $baseExportParams)) }}">Semua Data (1 File CSV)</a></li>
                        </ul>
                    </div>
                </div>
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('admin.index') }}#auditSection" id="auditFilterForm" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1">Dari Tanggal</label>
                            <input type="date" name="from" id="auditFilterFrom" value="{{ $auditFilters['from'] ?? '' }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1">Sampai</label>
                            <input type="date" name="to" id="auditFilterTo" value="{{ $auditFilters['to'] ?? '' }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label mb-1">Pelaku</label>
                            <select name="actor" id="auditFilterActor" class="form-select form-select-sm">
                                <option value="ALL">Semua Orang</option>
                                @foreach($auditActors as $actorOpt)
                                    <option value="{{ $actorOpt }}" {{ ($auditFilters['actor'] ?? 'ALL') === $actorOpt ? 'selected' : '' }}>{{ $actorOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1">Kategori</label>
                            <select name="category" id="auditFilterCategory" class="form-select form-select-sm">
                                <option value="ALL">Semua Kategori</option>
                                @foreach($auditCategories as $catOpt)
                                    <option value="{{ $catOpt }}" {{ ($auditFilters['category'] ?? 'ALL') === $catOpt ? 'selected' : '' }}>{{ $catOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3 d-flex align-items-center justify-content-between gap-2">
                            <div class="form-check m-0">
                                <input class="form-check-input" type="checkbox" name="only_anomaly" value="1" id="auditFilterAnomaly" {{ !empty($auditFilters['only_anomaly']) ? 'checked' : '' }}>
                                <label class="form-check-label small text-danger fw-semibold" for="auditFilterAnomaly">Hanya Anomali</label>
                            </div>
                            <div class="d-flex gap-1 ms-auto">
                                <button type="submit" class="btn btn-xs btn-rok-primary px-3">Filter</button>
                                <a href="{{ route('admin.index') }}#auditSection" class="btn btn-xs btn-rok-ghost" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                            </div>
                        </div>
                    </form>

                    <ul class="nav nav-pills mb-3 gap-1" role="tablist">
                        <li class="nav-item"><button class="nav-link active" id="tab-audit-logs-btn" data-bs-toggle="pill" data-bs-target="#tab-audit-logs" type="button">Log Terbaru ({{ $auditLogs->count() }}{{ $auditLogsTotal > 100 ? ' / ' . $auditLogsTotal : '' }})</button></li>
                        <li class="nav-item"><button class="nav-link" id="tab-audit-summary-btn" data-bs-toggle="pill" data-bs-target="#tab-audit-summary" type="button">Ringkasan ({{ count($auditUserSummary) }})</button></li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab-audit-logs">
                            <div class="table-responsive d-none d-md-block border rounded" style="max-height: 420px; overflow-y: auto;">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="sticky-top">
                                        <tr>
                                            <th class="ps-3">Waktu (WIB)</th>
                                            <th>Pelaku</th>
                                            <th>Atas Nama</th>
                                            <th>Kategori &amp; KD</th>
                                            <th>Ringkasan Aksi</th>
                                            <th>Flag</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($auditLogs as $log)
                                            <tr class="{{ $log->anomaly_flag ? 'table-warning' : '' }}">
                                                <td class="ps-3 text-muted text-nowrap rok-mono" style="font-size: 11.5px;">{{ $log->created_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                                                <td>
                                                    <span class="fw-semibold">{{ $log->actor_name }}</span>
                                                    <span class="badge-role {{ $log->actor_role === 'Admin' ? 'badge-role-admin' : 'badge-role-operator' }} ms-1">{{ $log->actor_role }}</span>
                                                </td>
                                                <td>
                                                    @if($log->credited_worker)
                                                        <span class="fw-semibold {{ strcasecmp($log->credited_worker, $log->actor_name) !== 0 ? 'text-danger' : 'text-primary' }}">{{ $log->credited_worker }}</span>
                                                    @else - @endif
                                                </td>
                                                <td class="text-nowrap">
                                                    <span class="rok-chip" style="font-size:10px;">{{ $log->category }}</span>
                                                    @if($log->kd_number)<span class="rok-chip cool ms-1" style="font-size:10px;">#{{ $log->kd_number }}</span>@endif
                                                </td>
                                                <td>
                                                    <div>{{ $log->summary }}</div>
                                                    @if($log->ip_address)<div class="text-muted rok-mono" style="font-size:10.5px;">IP: {{ $log->ip_address }}</div>@endif
                                                </td>
                                                <td>
                                                    @if($log->anomaly_flag)
                                                        <span class="rok-chip alert" style="font-size:10px;">{{ $log->anomaly_flag }}</span>
                                                    @else
                                                        <span class="text-muted small">Normal</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="text-center py-4 text-muted small">Belum ada log aktivitas baru.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-md-none" style="max-height: 400px; overflow-y: auto;">
                                @forelse($auditLogs as $log)
                                    <div class="mobile-card">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div><b>{{ $log->actor_name }}</b> <span class="badge-role {{ $log->actor_role === 'Admin' ? 'badge-role-admin' : 'badge-role-operator' }}">{{ $log->actor_role }}</span></div>
                                            <span class="text-muted rok-mono" style="font-size: 10.5px;">{{ $log->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m H:i') }}</span>
                                        </div>
                                        <div class="small mb-1">{{ $log->summary }}</div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span class="rok-chip" style="font-size:10px;">{{ $log->category }}</span>
                                            @if($log->kd_number)<span class="rok-chip cool" style="font-size:10px;">#{{ $log->kd_number }}</span>@endif
                                            @if($log->anomaly_flag)<span class="rok-chip alert" style="font-size:10px;">{{ $log->anomaly_flag }}</span>@endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-3 text-muted small">Belum ada log aktivitas.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="tab-pane fade" id="tab-audit-summary">
                            <div class="table-responsive border rounded">
                                <table class="table table-hover align-middle mb-0 text-nowrap">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">Nama &amp; Role</th>
                                            <th class="text-center">Aksi</th>
                                            <th class="text-center">Panen</th>
                                            <th class="text-center">Reset CD</th>
                                            <th class="text-center">Adjust</th>
                                            <th class="text-center">Hapus</th>
                                            <th class="text-center">Anomali</th>
                                            <th class="text-center">Macul KD</th>
                                            <th class="text-center">Macul Char</th>
                                            <th class="text-end pe-3">Total Gaji</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($auditUserSummary as $uSum)
                                            <tr>
                                                <td class="ps-3"><b>{{ $uSum['name'] }}</b> <span class="badge-role {{ $uSum['role'] === 'Admin' ? 'badge-role-admin' : 'badge-role-operator' }} ms-1">{{ $uSum['role'] }}</span></td>
                                                <td class="text-center rok-mono">{{ $uSum['total_actions'] }}</td>
                                                <td class="text-center text-success rok-mono">{{ $uSum['panen_actions'] }}</td>
                                                <td class="text-center {{ $uSum['reset_cd_actions'] > 0 ? 'text-danger fw-bold' : 'text-muted' }} rok-mono">{{ $uSum['reset_cd_actions'] }}</td>
                                                <td class="text-center {{ $uSum['adjust_actions'] > 0 ? 'text-warning fw-bold' : 'text-muted' }} rok-mono">{{ $uSum['adjust_actions'] }}</td>
                                                <td class="text-center {{ $uSum['delete_actions'] > 0 ? 'text-danger fw-bold' : 'text-muted' }} rok-mono">{{ $uSum['delete_actions'] }}</td>
                                                <td class="text-center">@if($uSum['anomaly_actions'] > 0)<span class="rok-chip alert">{{ $uSum['anomaly_actions'] }}</span>@else 0 @endif</td>
                                                <td class="text-center fw-bold text-primary rok-mono">{{ $uSum['kd_stat_total'] }}x</td>
                                                <td class="text-center text-secondary rok-mono">{{ $uSum['char_stat_raw_total'] }}x</td>
                                                <td class="text-end pe-3 fw-bold text-success rok-mono">Rp {{ number_format($uSum['salary_total'], 0, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="10" class="text-center py-3 text-muted">Belum ada data</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: TARGET & REKAP WA -->
        <div class="tab-pane fade" id="paneAdminTarget" role="tabpanel">
            <div class="card" id="recapSettingsCard">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span><i class="bi bi-bullseye text-primary me-1"></i> Jatah KD Operator, Gaji &amp; Rekap Malam</span>
                        <span class="rok-chip {{ !empty($rSettings['daily_recap_enabled']) ? 'ready' : '' }}">
                            {{ !empty($rSettings['daily_recap_enabled']) ? 'Auto WA AKTIF' : 'Auto WA MATI' }}
                        </span>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-xs btn-rok-ghost" data-bs-toggle="collapse" data-bs-target="#collapseRecapPreview"><i class="bi bi-eye"></i> Preview WA</button>
                        <form action="{{ route('admin.recapSendNow') }}" method="POST" class="m-0" data-confirm="Kirim rekap pengerjaan operator ke grup WA sekarang?">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-success"><i class="bi bi-whatsapp"></i> Kirim Sekarang</button>
                        </form>
                    </div>
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('admin.recapSettings') }}" method="POST" id="formRecapSettings">
                        @csrf
                        <div class="row g-3 align-items-start mb-3">
                            <div class="col-6 col-md-3">
                                <label class="form-label mb-1">Gaji / 1x Macul (Rp)</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" id="inputPayPerMacul" name="pay_per_macul" class="form-control fw-bold text-success rok-mono" min="0" max="10000000" required value="{{ $payPerMaculVal }}">
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-1">Default Min / Hari</label>
                                <input type="number" id="inputDefaultDaily" name="daily_target_macul" class="form-control form-control-sm fw-bold rok-mono" min="0" max="500" required value="{{ $defaultDailyVal }}">
                                <div class="text-muted mt-1" style="font-size: 11px;">
                                    <b id="defaultWeeklyLabel">{{ $defaultDailyVal * 7 }}</b>/mgg · <b id="defaultMonthlyLabel">{{ $defaultDailyVal * 30 }}</b>/bln
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-1">Jam Kirim (WIB)</label>
                                <select name="daily_recap_hour" class="form-select form-select-sm">
                                    @for($h = 0; $h <= 23; $h++)
                                        <option value="{{ $h }}" {{ ((int) ($rSettings['daily_recap_hour'] ?? 0)) === $h ? 'selected' : '' }}>{{ sprintf('%02d:00', $h) }} WIB</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-6 col-md-5 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-md-3">
                                <div class="d-flex flex-column gap-1">
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" name="daily_recap_enabled" value="1" id="chkDailyRecapEnabled" {{ !empty($rSettings['daily_recap_enabled']) ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="chkDailyRecapEnabled">Auto Kirim saat CD Berhenti</label>
                                    </div>
                                    <div class="d-flex gap-3 small">
                                        <label class="form-check-label"><input class="form-check-input me-1" type="checkbox" name="recap_include_weekly" value="1" {{ !empty($rSettings['recap_include_weekly']) ? 'checked' : '' }}>+ Mingguan</label>
                                        <label class="form-check-label"><input class="form-check-input me-1" type="checkbox" name="recap_include_monthly" value="1" {{ !empty($rSettings['recap_include_monthly']) ? 'checked' : '' }}>+ Bulanan</label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-sm btn-rok-primary px-3 ms-auto"><i class="bi bi-save"></i> Simpan Semua</button>
                            </div>
                        </div>

                        <div class="rok-drawer-section mb-0">
                            <div class="rok-drawer-label">Matriks Jatah KD &amp; Minimal Macul/Hari Per Operator</div>
                            @forelse($operatorsList as $op)
                                @php
                                    $opName = $op['name'];
                                    $assignedMap = $op['assigned_kd_map'] ?? [];
                                    $hasCustom = !empty($op['has_custom_assignments']);
                                    $opDailyTarget = (int) ($op['daily_target'] ?? 0);
                                @endphp
                                <div class="border rounded-3 p-3 mb-2 op-matrix-card" style="background: rgba(18,24,38,0.8);" data-op-name="{{ $opName }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <b>{{ $opName }}</b>
                                            <span class="badge op-mode-badge {{ $hasCustom ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                                                {{ $hasCustom ? count($assignedMap) . ' KD Khusus' : 'Ikut Default' }}
                                            </span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 rok-mono" style="font-size: 11px;">
                                            <span class="rok-chip">Hr: <b class="op-calc-daily">{{ $opDailyTarget }}x</b></span>
                                            <span class="rok-chip cool">Mgg: <b class="op-calc-weekly">{{ $op['weekly_target'] ?? ($opDailyTarget * 7) }}x</b></span>
                                            <span class="rok-chip">Bln: <b class="op-calc-monthly">{{ $op['monthly_target'] ?? ($opDailyTarget * 30) }}x</b></span>
                                            <span class="rok-chip ready">Potensi: <b class="op-calc-salary">Rp {{ number_format((int)($op['daily_target_salary'] ?? 0), 0, ',', '.') }}</b></span>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($allKdNumbers as $kdN)
                                            @php $val = (int) ($assignedMap[$kdN] ?? 0); @endphp
                                            <div class="border rounded p-1 text-center op-kd-box {{ $val > 0 ? 'border-primary bg-primary-subtle' : '' }}" style="width: 90px;">
                                                <div class="fw-bold {{ $val > 0 ? 'text-primary' : 'text-muted' }}" style="font-size: 10.5px;">KD #{{ $kdN }}</div>
                                                <input type="number" name="op_kd_targets[{{ $opName }}][{{ $kdN }}]" value="{{ $val }}" min="0" max="500" class="form-control form-control-sm text-center fw-bold mt-1 py-0 op-kd-input rok-mono" style="height: 26px;">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-3 text-muted small">Belum ada akun Operator terdaftar.</div>
                            @endforelse
                        </div>
                    </form>
                    <div class="collapse mt-3" id="collapseRecapPreview">
                        <pre class="border rounded-3 p-3 mb-0 small" style="background: var(--bg-deep); white-space: pre-wrap; font-family: inherit;">{{ $recapPreviewText ?? '' }}</pre>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: PAYDAY -->
        <div class="tab-pane fade" id="paneAdminPayday" role="tabpanel">
            <div class="card" id="paydayBox">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-cash-stack text-success me-1"></i> Catat Payday Gaji Otomatis</span>
                    <span class="rok-chip ready rok-mono">Rp {{ number_format($payPerMaculVal, 0, ',', '.') }} / macul</span>
                </div>
                <div class="card-body p-4">
                    @if($payPerMaculVal > 0)
                        <form action="{{ route('admin.payday') }}" method="POST" data-confirm="Catat transaksi Payday ini langsung ke Buku Gaji (/stok)?" class="row g-3 align-items-end">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label">Operator</label>
                                <select name="worker_name" class="form-select">
                                    <option value="ALL">Semua Operator ({{ count($operatorsList) }})</option>
                                    @foreach($operatorsList as $op)
                                        <option value="{{ $op['name'] }}">{{ $op['name'] }} (Hr: {{ $op['daily_macul'] ?? 0 }}x | Mgg: {{ $op['weekly_macul'] ?? 0 }}x)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Periode Hitung</label>
                                <select name="period" class="form-select">
                                    <option value="week">Minggu Ini (Rp {{ number_format($recapStats['totals']['weekly_salary'] ?? 0, 0, ',', '.') }})</option>
                                    <option value="day">Hari Ini (Rp {{ number_format($recapStats['totals']['daily_salary'] ?? 0, 0, ',', '.') }})</option>
                                    <option value="yesterday">Kemarin (Rp {{ number_format($recapStats['totals']['yesterday_salary'] ?? 0, 0, ',', '.') }})</option>
                                    <option value="month">Bulan Ini (Rp {{ number_format($recapStats['totals']['monthly_salary'] ?? 0, 0, ',', '.') }})</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Catatan Payday (Opsional)</label>
                                <input type="text" name="custom_note" class="form-control" placeholder="Gajian Minggu #1">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-rok-primary w-100 py-2">Bukukan</button>
                            </div>
                        </form>
                    @else
                        <div class="text-muted small">Isi terlebih dahulu <b>Gaji / 1x Macul (Rp)</b> di tab <b>Target &amp; Rekap</b>.</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- TAB 4: IDENTITAS WA -->
        <div class="tab-pane fade" id="paneAdminWa" role="tabpanel">
            <div class="card" id="waIdentityBox">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-whatsapp text-success me-1"></i> Identitas Operator WhatsApp</span>
                    <span class="rok-chip cool">Anti-Ketukar Orang</span>
                </div>
                <div class="card-body p-3">
                    <form action="{{ route('admin.waIdentities') }}" method="POST" class="mb-3">
                        @csrf
                        <input type="hidden" name="mode" value="save_all">
                        <div class="row g-3">
                            @foreach($waOperatorConfigs as $opCfg)
                                <div class="col-md-6">
                                    <div class="rok-drawer-section h-100 mb-0">
                                        <div class="d-flex justify-content-between mb-2">
                                            <b>{{ $opCfg['name'] }}</b>
                                            <span class="text-muted small">{{ $opCfg['email'] }}</span>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label mb-1">Alias / Nama Profil WA</label>
                                            <input type="text" name="aliases[{{ $opCfg['name'] }}]" value="{{ $opCfg['aliases_str'] }}" class="form-control form-control-sm" placeholder="Rois, Boss">
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label mb-1">Tambah Nomor WA</label>
                                            <input type="text" name="add_phones[{{ $opCfg['name'] }}]" class="form-control form-control-sm rok-mono" placeholder="08xxx / 628xxx">
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                            @forelse($opCfg['phones'] as $boundPhone)
                                                <span class="rok-chip ready rok-mono">+{{ $boundPhone }}</span>
                                            @empty
                                                <span class="text-muted small">Belum tertaut</span>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-sm btn-rok-primary px-3"><i class="bi bi-save"></i> Simpan Alias &amp; Nomor WA</button>
                        </div>
                    </form>

                    @if(!empty($allBoundPhones))
                        <div class="border-top pt-3 mb-3">
                            <div class="rok-drawer-label">Lepas Tautan Nomor</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($allBoundPhones as $bpItem)
                                    <form action="{{ route('admin.waIdentities') }}" method="POST" class="d-inline m-0" data-confirm="Lepas nomor +{{ $bpItem['phone'] }} dari {{ $bpItem['worker'] }}?">
                                        @csrf
                                        <input type="hidden" name="mode" value="unbind_phone">
                                        <input type="hidden" name="phone" value="{{ $bpItem['phone'] }}">
                                        <button type="submit" class="btn btn-xs btn-rok-ghost">
                                            <span class="rok-mono">+{{ $bpItem['phone'] }}</span> → <b>{{ $bpItem['worker'] }}</b> <i class="bi bi-x-circle text-danger"></i>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(!empty($waSeenList))
                        <div class="border-top pt-3">
                            <div class="rok-drawer-label">Kontak WA Terdeteksi ({{ count($waSeenList) }})</div>
                            <div class="table-responsive border rounded">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr><th>Nama / Nomor</th><th>Chat Terakhir</th><th>Status</th><th class="text-end">Tautkan</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach($waSeenList as $seen)
                                            <tr>
                                                <td><b>{{ $seen['raw_name'] }}</b><div class="text-muted small rok-mono">{{ $seen['phone'] !== '' ? '+' . $seen['phone'] : '-' }}</div></td>
                                                <td class="text-truncate" style="max-width: 240px;">{{ $seen['last_message'] ?: '-' }}</td>
                                                <td><span class="rok-chip {{ $seen['matched'] ? 'ready' : 'warn' }}">{{ $seen['matched'] ? $seen['resolved_worker'] : 'Belum Tertaut' }}</span></td>
                                                <td class="text-end">
                                                    @if($seen['phone'] !== '')
                                                        <form action="{{ route('admin.waIdentities') }}" method="POST" class="d-inline-flex gap-1 m-0">
                                                            @csrf
                                                            <input type="hidden" name="mode" value="quick_bind">
                                                            <input type="hidden" name="phone" value="{{ $seen['phone'] }}">
                                                            <select name="worker_name" class="form-select form-select-sm py-0" style="width: auto;">
                                                                @foreach($waOperatorConfigs as $opOpt)
                                                                    <option value="{{ $opOpt['name'] }}">{{ $opOpt['name'] }}</option>
                                                                @endforeach
                                                            </select>
                                                            <button type="submit" class="btn btn-xs btn-rok-primary">Tautkan</button>
                                                        </form>
                                                    @else
                                                        <span class="text-muted small">Pakai Alias</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- TAB 5: PENGGUNA -->
        <div class="tab-pane fade" id="paneAdminUsers" role="tabpanel">
            <div class="card overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-people text-primary me-1"></i> Manajemen Pengguna</span>
                    <span class="rok-chip">{{ $users->count() }} Akun</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr><th class="ps-4">#</th><th>Nama &amp; Email</th><th>Status</th><th>Bergabung</th><th class="text-end pe-4">Aksi</th></tr>
                            </thead>
                            <tbody>
                                @forelse($users as $i => $user)
                                    <tr class="{{ $user->id === auth()->id() ? 'table-warning' : '' }}">
                                        <td class="ps-4 text-muted rok-mono">{{ $i + 1 }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold {{ $user->is_admin ? 'user-avatar-admin' : 'user-avatar-op' }}" style="width:34px;height:34px;">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                                                <div>
                                                    <div class="fw-semibold">{{ $user->name }} @if($user->id === auth()->id())<span class="rok-chip gold ms-1" style="font-size:10px;">Kamu</span>@endif</div>
                                                    <div class="text-muted small">{{ $user->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge-role {{ $user->is_admin ? 'badge-role-admin' : 'badge-role-operator' }}">{{ $user->is_admin ? 'Admin' : 'Operator' }}</span></td>
                                        <td class="text-muted small">{{ $user->created_at ? $user->created_at->diffForHumans() : '-' }}</td>
                                        <td class="text-end pe-4">
                                            @if($user->id !== auth()->id())
                                                <div class="dropdown d-inline-block">
                                                    <button type="button" class="btn btn-xs btn-icon btn-rok-ghost" style="width:28px;height:28px;" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li><button type="button" class="dropdown-item js-reset-password-btn" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}"><i class="bi bi-key-fill text-warning"></i> Reset Sandi</button></li>
                                                        <li>
                                                            <form action="/admin/user/{{ $user->id }}/toggle-admin" method="POST" class="m-0" data-confirm="Ubah role {{ $user->name }}?">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item"><i class="bi bi-shield-plus text-primary"></i> {{ $user->is_admin ? 'Jadikan Operator' : 'Jadikan Admin' }}</button>
                                                            </form>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form action="/admin/user/{{ $user->id }}/delete" method="POST" class="m-0" data-confirm="Yakin hapus user {{ $user->name }}?">
                                                                @csrf
                                                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash"></i> Hapus User</button>
                                                            </form>
                                                        </li>
                                                    </ul>
                                                </div>
                                            @else
                                                <span class="text-muted small"><i class="bi bi-lock"></i> Utama</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada user terdaftar</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 6: ADJUST CHAR -->
        <div class="tab-pane fade" id="paneAdminChars" role="tabpanel">
            <div class="card" id="adminCharSection" data-workers="{{ json_encode($workers) }}">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-hammer text-success me-1"></i> Adjust Macul Karakter ({{ $characters->count() }})</span>
                    <div class="input-group input-group-sm" style="max-width: 240px;">
                        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" id="filterCharInput" class="form-control border-start-0" placeholder="IGN atau Nomor KD…" onkeyup="filterCharacters(this.value)">
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tabel-macul">
                            <thead>
                                <tr><th class="ps-4">IGN Karakter</th><th>KD</th><th>Total</th><th>Detail Operator</th><th class="text-end pe-4">Aksi</th></tr>
                            </thead>
                            <tbody>
                                @forelse($characters as $char)
                                <tr id="char-row-{{ $char->id }}" class="char-item" data-ign="{{ strtolower($char->ign) }}" data-kd="{{ $char->kd_number }}">
                                    <td class="ps-4">
                                        <div class="fw-bold">{{ $char->ign }}</div>
                                        <div class="text-muted small">{{ $char->gameAccount->email ?? '-' }}</div>
                                    </td>
                                    <td><span class="rok-chip cool rok-mono">#{{ $char->kd_number }}</span></td>
                                    <td class="rok-mono fw-bold text-success"><span id="total-{{ $char->id }}">{{ $char->farm_count }}</span>x</td>
                                    <td>
                                        @forelse(($char->farmer_stats ?? []) as $worker => $cnt)
                                            @if($cnt > 0)<span class="farm-pill">{{ $worker }}: <b class="text-primary">{{ $cnt }}x</b></span>@endif
                                        @empty
                                            <span class="text-muted small">-</span>
                                        @endforelse
                                    </td>
                                    <td class="text-end pe-4">
                                        <button type="button" class="btn btn-xs btn-rok-ghost js-adjust-btn"
                                                data-char-id="{{ $char->id }}"
                                                data-char-ign="{{ $char->ign }}"
                                                data-farmer-stats="{{ json_encode($char->farmer_stats ?? []) }}">
                                            <i class="bi bi-sliders"></i> Adjust
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada karakter terdaftar</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Modal Adjust Macul -->
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-hammer text-success me-1"></i> Adjust Macul: <span id="modal-char-name"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3" id="modal-body-content"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-rok-ghost w-100" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-key-fill text-warning me-1"></i> Reset Sandi User</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formResetPassword" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">Ganti password untuk: <strong id="resetTargetUser"></strong></p>
                    <label class="form-label">Password Baru</label>
                    <input type="text" name="password" class="form-control form-control-sm" required minlength="6" placeholder="Minimal 6 karakter">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-rok-ghost" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-rok-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.rok-shell-scripts')

<script>
const adjustModal = new bootstrap.Modal(document.getElementById('adjustModal'));

function showAdjustModal(charId, charName, farmerStats, allWorkers) {
    document.getElementById('modal-char-name').textContent = charName;
    const workers = [...new Set([...Object.keys(farmerStats), ...allWorkers])];
    let html = '';
    if (workers.length === 0) {
        html = `<div class="text-center py-3 text-muted small">Belum ada operator joki terdaftar.</div>`;
    }
    workers.forEach(worker => {
        const current = farmerStats[worker] ?? 0;
        const key = worker.replace(/\s/g, '_');
        const escW = window.RokUX ? window.RokUX.escapeText(worker) : worker;
        html += `
        <div class="rok-drawer-section">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <b class="small">${escW}</b>
                <span class="rok-chip ready" id="badge-${charId}-${key}">${current}x Macul</span>
            </div>
            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-xs btn-outline-danger" onclick="doAdjust(${charId}, ${JSON.stringify(worker)}, 'decrement', 0)">-1</button>
                    <button type="button" class="btn btn-xs btn-outline-success" onclick="doAdjust(${charId}, ${JSON.stringify(worker)}, 'increment', 0)">+1</button>
                    <button type="button" class="btn btn-xs btn-rok-ghost" onclick="if(confirm('Reset macul?')) doAdjust(${charId}, ${JSON.stringify(worker)}, 'reset', 0)"><i class="bi bi-arrow-counterclockwise"></i></button>
                </div>
                <div class="input-group input-group-sm" style="width:120px;">
                    <input type="number" id="set-input-${charId}-${key}" class="form-control text-center rok-mono" value="${current}" min="0">
                    <button type="button" class="btn btn-rok-primary" onclick="setFarm(${charId}, ${JSON.stringify(worker)})">Set</button>
                </div>
            </div>
        </div>`;
    });
    document.getElementById('modal-body-content').innerHTML = html;
    adjustModal.show();
}

function doAdjust(charId, worker, action, count) {
    fetch(`/admin/char/${charId}/adjust-farm`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        body: JSON.stringify({ action, worker, count })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            const key = worker.replace(/\s/g, '_');
            const badge = document.getElementById(`badge-${charId}-${key}`);
            if (badge) badge.textContent = (data.farmer_stats[worker] ?? 0) + 'x Macul';
            const input = document.getElementById(`set-input-${charId}-${key}`);
            if (input) input.value = data.farmer_stats[worker] ?? 0;
            const total = document.getElementById(`total-${charId}`);
            if (total) total.textContent = data.farm_count;
            if (window.Satset?.toast) window.Satset.toast(data.message, 'success');
        } else if (window.Satset?.toast) window.Satset.toast('Gagal update!', 'danger');
    }).catch(() => window.Satset?.toast && window.Satset.toast('Terjadi error!', 'danger'));
}

function setFarm(charId, worker) {
    const key = worker.replace(/\s/g, '_');
    doAdjust(charId, worker, 'set', parseInt(document.getElementById(`set-input-${charId}-${key}`)?.value || '0', 10));
}

function showResetPasswordModal(userId, userName) {
    document.getElementById('formResetPassword').action = `/admin/user/${userId}/reset-password`;
    document.getElementById('resetTargetUser').textContent = userName;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('resetPasswordModal')).show();
}

function filterCharacters(keyword) {
    const q = keyword.toLowerCase().trim();
    document.querySelectorAll('.char-item').forEach(el => {
        const match = (el.getAttribute('data-ign') || '').includes(q) || (el.getAttribute('data-kd') || '').includes(q);
        el.style.display = match ? '' : 'none';
    });
}

function syncAuditExportUrls() {
    const params = new URLSearchParams();
    const fromVal = document.getElementById('auditFilterFrom')?.value || '';
    const toVal = document.getElementById('auditFilterTo')?.value || '';
    const actorVal = document.getElementById('auditFilterActor')?.value || 'ALL';
    const catVal = document.getElementById('auditFilterCategory')?.value || 'ALL';
    if (fromVal) params.set('from', fromVal);
    if (toVal) params.set('to', toVal);
    if (actorVal !== 'ALL') params.set('actor', actorVal);
    if (catVal !== 'ALL') params.set('category', catVal);
    if (document.getElementById('auditFilterAnomaly')?.checked) params.set('only_anomaly', '1');

    const baseUrl = document.getElementById('btnExportXlsx')?.getAttribute('data-export-base') || '/admin/export';
    const xlsxBtn = document.getElementById('btnExportXlsx');
    if (xlsxBtn) { const p = new URLSearchParams(params); p.set('format', 'xlsx'); xlsxBtn.href = baseUrl + '?' + p.toString(); }
    document.querySelectorAll('.btn-export-csv').forEach(link => {
        const p = new URLSearchParams(params); p.set('format', 'csv'); p.set('dataset', link.getAttribute('data-dataset') || 'activity');
        link.href = baseUrl + '?' + p.toString();
    });
}
['auditFilterFrom', 'auditFilterTo', 'auditFilterActor', 'auditFilterCategory', 'auditFilterAnomaly'].forEach(id => {
    document.getElementById(id)?.addEventListener('change', syncAuditExportUrls);
});
syncAuditExportUrls();

function formatRp(num) { return 'Rp ' + Math.max(0, Math.round(num || 0)).toLocaleString('id-ID'); }
function syncOperatorRecapProjections() {
    const rate = Math.max(0, parseInt(document.getElementById('inputPayPerMacul')?.value || '0', 10) || 0);
    const defaultDaily = Math.max(0, parseInt(document.getElementById('inputDefaultDaily')?.value || '0', 10) || 0);
    const wDef = document.getElementById('defaultWeeklyLabel');
    const mDef = document.getElementById('defaultMonthlyLabel');
    if (wDef) wDef.textContent = (defaultDaily * 7).toLocaleString('id-ID');
    if (mDef) mDef.textContent = (defaultDaily * 30).toLocaleString('id-ID');

    document.querySelectorAll('.op-matrix-card').forEach(card => {
        let sumDaily = 0, activeKdCount = 0;
        card.querySelectorAll('.op-kd-input').forEach(inp => {
            const val = Math.max(0, parseInt(inp.value || '0', 10) || 0);
            const box = inp.closest('.op-kd-box');
            if (val > 0) { sumDaily += val; activeKdCount++; box?.classList.add('border-primary', 'bg-primary-subtle'); }
            else { box?.classList.remove('border-primary', 'bg-primary-subtle'); }
        });
        const eff = activeKdCount > 0 ? sumDaily : defaultDaily;
        const badge = card.querySelector('.op-mode-badge');
        if (badge) badge.textContent = activeKdCount > 0 ? `${activeKdCount} KD Khusus` : 'Ikut Default';
        card.querySelector('.op-calc-daily').textContent = eff + 'x';
        card.querySelector('.op-calc-weekly').textContent = (eff * 7) + 'x';
        card.querySelector('.op-calc-monthly').textContent = (eff * 30) + 'x';
        card.querySelector('.op-calc-salary').textContent = formatRp(eff * rate);
    });
}
document.getElementById('inputPayPerMacul')?.addEventListener('input', syncOperatorRecapProjections);
document.getElementById('inputDefaultDaily')?.addEventListener('input', syncOperatorRecapProjections);
document.querySelectorAll('.op-kd-input').forEach(inp => inp.addEventListener('input', syncOperatorRecapProjections));

document.addEventListener('click', (e) => {
    const resetBtn = e.target.closest('.js-reset-password-btn');
    if (resetBtn) { showResetPasswordModal(resetBtn.dataset.userId, resetBtn.dataset.userName || ''); return; }
    const adjustBtn = e.target.closest('.js-adjust-btn');
    if (adjustBtn) {
        let allWorkers = [], stats = {};
        try { allWorkers = JSON.parse(document.getElementById('adminCharSection')?.dataset.workers || '[]'); } catch (err) {}
        try { stats = JSON.parse(adjustBtn.dataset.farmerStats || '{}'); } catch (err) {}
        showAdjustModal(adjustBtn.dataset.charId, adjustBtn.dataset.charIgn || '', stats, allWorkers);
    }
});
</script>
</body>
</html>
