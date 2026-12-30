@php
    $recap = $recapStats ?? [];
    $settings = $recap['settings'] ?? [];
    $periods = $recap['periods'] ?? [];
    $comparisons = $recap['comparisons'] ?? [];
    $trendDaily = $recap['trend_daily'] ?? [];
    $kdRecaps = $recap['kd_recaps'] ?? [];
    $operators = $recap['operators'] ?? [];
    $totals = $recap['totals'] ?? [];
    $payRate = (int) ($settings['pay_per_macul'] ?? 0);
    $collapsible = !empty($recapCollapsible);
    $collapseId = $recapCollapseId ?? 'collapseOperatorRecapStats';
    $uid = $collapseId . '_tabs';
    $cardUid = $collapseId . '_card';
    $isAdminView = auth()->check() && auth()->user()->isAdmin();

    $dayComp = $comparisons['day'] ?? ['current' => 0, 'previous' => 0, 'delta' => 0, 'delta_pct' => 0, 'trend' => 'same'];
    $weekComp = $comparisons['week'] ?? ['current' => 0, 'previous' => 0, 'delta' => 0, 'delta_pct' => 0, 'trend' => 'same'];
    $monthComp = $comparisons['month'] ?? ['current' => 0, 'previous' => 0, 'delta' => 0, 'delta_pct' => 0, 'trend' => 'same'];

    $formatDelta = function (array $comp, string $prefix = '') {
        $d = (int) ($comp['delta'] ?? 0);
        $pct = (float) ($comp['delta_pct'] ?? 0);
        if ($d > 0) {
            return ['cls' => 'bg-success-subtle text-success border border-success-subtle', 'text' => trim($prefix . ' ▲ +' . $d . 'x (+' . $pct . '%)')];
        }
        if ($d < 0) {
            return ['cls' => 'bg-danger-subtle text-danger border border-danger-subtle', 'text' => trim($prefix . ' ▼ ' . $d . 'x (' . $pct . '%)')];
        }
        return ['cls' => 'bg-secondary-subtle text-secondary border', 'text' => trim($prefix . ' = 0x (0%)')];
    };

    $dayDeltaBadge = $formatDelta($dayComp, 'vs Kemarin');
    $weekDeltaBadge = $formatDelta($weekComp, 'vs Mgg Lalu');
    $monthDeltaBadge = $formatDelta($monthComp, 'vs Bln Lalu');

    $chartPayload = [
        'payRate' => $payRate,
        'periods' => $periods,
        'operators' => array_values(array_map(fn($op) => [
            'name' => $op['name'],
            'daily' => (int) ($op['daily_macul'] ?? 0),
            'yesterday' => (int) ($op['yesterday_macul'] ?? 0),
            'weekly' => (int) ($op['weekly_macul'] ?? 0),
            'last_week' => (int) ($op['last_week_macul'] ?? 0),
            'monthly' => (int) ($op['monthly_macul'] ?? 0),
            'last_month' => (int) ($op['last_month_macul'] ?? 0),
            'daily_target' => (int) ($op['daily_target'] ?? 0),
        ], $operators)),
        'kds' => array_values(array_map(fn($kr) => [
            'kd_number' => (int) $kr['kd_number'],
            'label' => 'KD #' . $kr['kd_number'],
            'daily' => (int) ($kr['daily_macul'] ?? 0),
            'yesterday' => (int) ($kr['yesterday_macul'] ?? 0),
            'weekly' => (int) ($kr['weekly_macul'] ?? 0),
            'last_week' => (int) ($kr['last_week_macul'] ?? 0),
            'monthly' => (int) ($kr['monthly_macul'] ?? 0),
            'last_month' => (int) ($kr['last_month_macul'] ?? 0),
            'daily_target' => (int) ($kr['daily_target'] ?? 0),
        ], $kdRecaps)),
        'trend' => $trendDaily,
    ];
@endphp

<div class="card shadow-sm border-0 mb-3 recap-analytics-root" id="{{ $cardUid }}" data-collapse-id="{{ $collapseId }}" data-recap-card="1" data-recap-payload="{{ json_encode($chartPayload) }}">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-bold text-dark">
                <i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Statistik, Diagram &amp; Perbandingan
            </span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                {{ $periods['day_label'] ?? date('d M Y') }}
            </span>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                Hari Ini: {{ $totals['daily_macul'] ?? 0 }}x / {{ $totals['daily_target_team'] ?? 0 }}x ({{ $totals['daily_pct'] ?? 0 }}%)
            </span>
            <span class="badge {{ $dayDeltaBadge['cls'] }} d-none d-sm-inline-block">
                {{ $dayDeltaBadge['text'] }} ({{ $totals['yesterday_macul'] ?? 0 }}x)
            </span>
            @if($payRate > 0)
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle fw-semibold">
                    <i class="bi bi-cash-coin text-success me-1"></i>Est. Gaji: Rp {{ number_format($totals['daily_salary'] ?? 0, 0, ',', '.') }}
                </span>
            @endif
        </div>

        <div class="d-flex align-items-center gap-1 flex-wrap">
            <button type="button" class="btn btn-xs btn-outline-primary text-nowrap recap-btn-toggle-config" title="Atur apa saja yang ditampilkan (Diagram, Tabel, Perbandingan, Filter KD/Operator)">
                <i class="bi bi-sliders2 me-1"></i>Atur Tampilan
            </button>
            @if($isAdminView)
                <a href="/admin#recapSettingsCard" class="btn btn-xs btn-outline-secondary text-nowrap" title="Atur Jatah KD Operator &amp; Tarif Gaji Macul">
                    <i class="bi bi-gear me-1"></i>Target &amp; Gaji
                </a>
            @endif
            @if($collapsible)
                <button class="btn btn-xs btn-outline-secondary text-nowrap" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="false">
                    <i class="bi bi-chevron-down me-1"></i>Statistik
                </button>
            @endif
        </div>
    </div>

    <div class="{{ $collapsible ? 'collapse' : '' }}" id="{{ $collapseId }}">
        <div class="card-body p-3">

            <!-- PANEL PENGATURAN TAMPILAN KUSTOM ("Atur mau nampilin apa apa aja") -->
            <div class="border rounded bg-light p-2 px-3 mb-3 d-none recap-config-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                    <span class="fw-bold text-dark small">
                        <i class="bi bi-toggles2 text-primary me-1"></i>Atur Tampilan Statistik, Diagram &amp; Tabel (Tersimpan Otomatis)
                    </span>
                    <button type="button" class="btn btn-xs btn-outline-danger recap-btn-reset-config">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Default
                    </button>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold text-muted mb-1" style="font-size: 10.5px;">TATA LETAK</label>
                        <select class="form-select form-select-sm recap-cfg-select" data-cfg-key="layout">
                            <option value="both">Diagram + Tabel</option>
                            <option value="chart">Diagram Saja</option>
                            <option value="table">Tabel Saja</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold text-muted mb-1" style="font-size: 10.5px;">BENTUK DIAGRAM</label>
                        <select class="form-select form-select-sm recap-cfg-select" data-cfg-key="chartType">
                            <option value="bar">Batang (Bar)</option>
                            <option value="line">Garis (Line)</option>
                            <option value="doughnut">Donat (Proporsi)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold text-muted mb-1" style="font-size: 10.5px;">DATA / PERBANDINGAN</label>
                        <select class="form-select form-select-sm recap-cfg-select" data-cfg-key="periodMode">
                            <option value="day_comp">Hari Ini vs Kemarin</option>
                            <option value="week_comp">Minggu Ini vs Minggu Kemarin</option>
                            <option value="month_comp">Bulan Ini vs Bulan Kemarin</option>
                            <option value="trend_7">Tren 7 Hari Terakhir</option>
                            <option value="trend_14">Tren 14 Hari Terakhir</option>
                            <option value="trend_30">Tren 30 Hari Terakhir</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold text-muted mb-1" style="font-size: 10.5px;">KELOMPOKKAN</label>
                        <select class="form-select form-select-sm recap-cfg-select" data-cfg-key="groupBy">
                            <option value="operator">Per Operator</option>
                            <option value="kd">Per KD</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label fw-bold text-muted mb-1" style="font-size: 10.5px;">METRIK NILAI</label>
                        <select class="form-select form-select-sm recap-cfg-select" data-cfg-key="metric">
                            <option value="count">Jumlah Macul (x)</option>
                            <option value="salary">Estimasi Gaji (Rp)</option>
                        </select>
                    </div>
                </div>

                <!-- Checklist Komponen & Kolom -->
                <div class="border-top pt-2 mb-2">
                    <div class="text-muted fw-bold mb-1" style="font-size: 10.5px;">KOMPONEN &amp; KOLOM YANG DITAMPILKAN:</div>
                    <div class="d-flex flex-wrap gap-3 small">
                        <label class="form-check-label">
                            <input type="checkbox" class="form-check-input me-1 recap-cfg-check" data-cfg-key="showKpi" checked>Kartu Ringkasan (KPI)
                        </label>
                        <label class="form-check-label">
                            <input type="checkbox" class="form-check-input me-1 recap-cfg-check" data-cfg-key="colCompare" checked>Perbandingan Kemarin/Mgg/Bln Lalu
                        </label>
                        <label class="form-check-label">
                            <input type="checkbox" class="form-check-input me-1 recap-cfg-check" data-cfg-key="colTarget" checked>Target &amp; Progress
                        </label>
                        <label class="form-check-label">
                            <input type="checkbox" class="form-check-input me-1 recap-cfg-check" data-cfg-key="colSalary" checked>Estimasi Gaji (Rp)
                        </label>
                        <label class="form-check-label">
                            <input type="checkbox" class="form-check-input me-1 recap-cfg-check" data-cfg-key="colAllTime" checked>Total DB (All-Time)
                        </label>
                        <label class="form-check-label">
                            <input type="checkbox" class="form-check-input me-1 recap-cfg-check" data-cfg-key="hideEmptyRows">Sembunyikan Baris 0 Aktivitas
                        </label>
                    </div>
                </div>

                <!-- Filter Spesifik Operator & KD -->
                <div class="row g-2 border-top pt-2">
                    <div class="col-12 col-lg-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted fw-bold" style="font-size: 10.5px;">FILTER OPERATOR (DIAGRAM &amp; TABEL):</span>
                            <button type="button" class="btn btn-link p-0 text-decoration-none recap-filter-all-ops" style="font-size: 11px;">Pilih Semua</button>
                        </div>
                        <div class="d-flex flex-wrap gap-1 recap-filter-ops-wrap">
                            @foreach($operators as $op)
                                <label class="badge bg-white text-dark border py-1 px-2 fw-normal d-inline-flex align-items-center gap-1" style="cursor: pointer;">
                                    <input type="checkbox" class="form-check-input m-0 recap-filter-op" value="{{ $op['name'] }}" checked>
                                    <span>{{ $op['name'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-12 col-lg-7">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted fw-bold" style="font-size: 10.5px;">FILTER KINGDOM (DIAGRAM &amp; TABEL):</span>
                            <button type="button" class="btn btn-link p-0 text-decoration-none recap-filter-all-kds" style="font-size: 11px;">Pilih Semua</button>
                        </div>
                        <div class="d-flex flex-wrap gap-1 recap-filter-kds-wrap">
                            @foreach($kdRecaps as $kr)
                                <label class="badge bg-white text-dark border py-1 px-2 fw-normal d-inline-flex align-items-center gap-1" style="cursor: pointer;">
                                    <input type="checkbox" class="form-check-input m-0 recap-filter-kd" value="{{ $kr['kd_number'] }}" checked>
                                    <span>#{{ $kr['kd_number'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1. KARTU RINGKASAN & PERBANDINGAN KPI -->
            <div class="row g-2 mb-3 recap-section-kpi">
                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <span class="text-muted fw-bold" style="font-size: 11px;">HARI INI vs KEMARIN</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $totals['daily_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['daily_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['daily_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1 recap-col-compare">
                            <span class="badge {{ $dayDeltaBadge['cls'] }}" style="font-size: 10.5px;">
                                {{ $dayDeltaBadge['text'] }}
                            </span>
                            <span class="text-muted" style="font-size: 10.5px;">Kemarin: <b>{{ $totals['yesterday_macul'] ?? 0 }}x</b></span>
                        </div>
                        <div class="progress mt-1 recap-col-target" style="height: 4px;">
                            <div class="progress-bar bg-primary" data-progress-width="{{ min(100, $totals['daily_pct'] ?? 0) }}"></div>
                        </div>
                        @if($payRate > 0)
                            <div class="mt-1 recap-col-salary" style="font-size: 11px;">
                                <span class="text-success fw-semibold">Rp {{ number_format($totals['daily_salary'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-muted">/ Rp {{ number_format($totals['daily_target_salary'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <span class="text-muted fw-bold" style="font-size: 11px;">MINGGU INI (&times;7)</span>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $totals['weekly_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['weekly_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['weekly_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1 recap-col-compare">
                            <span class="badge {{ $weekDeltaBadge['cls'] }}" style="font-size: 10.5px;">
                                {{ $weekDeltaBadge['text'] }}
                            </span>
                            <span class="text-muted" style="font-size: 10.5px;">Mgg Lalu: <b>{{ $totals['last_week_macul'] ?? 0 }}x</b></span>
                        </div>
                        <div class="progress mt-1 recap-col-target" style="height: 4px;">
                            <div class="progress-bar bg-info" data-progress-width="{{ min(100, $totals['weekly_pct'] ?? 0) }}"></div>
                        </div>
                        @if($payRate > 0)
                            <div class="mt-1 recap-col-salary" style="font-size: 11px;">
                                <span class="text-success fw-semibold">Est: Rp {{ number_format($totals['weekly_salary'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center gap-1">
                            <span class="text-muted fw-bold" style="font-size: 11px;">BULAN INI (&times;30)</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $totals['monthly_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['monthly_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['monthly_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1 recap-col-compare">
                            <span class="badge {{ $monthDeltaBadge['cls'] }}" style="font-size: 10.5px;">
                                {{ $monthDeltaBadge['text'] }}
                            </span>
                            <span class="text-muted" style="font-size: 10.5px;">Bln Lalu: <b>{{ $totals['last_month_macul'] ?? 0 }}x</b></span>
                        </div>
                        <div class="progress mt-1 recap-col-target" style="height: 4px;">
                            <div class="progress-bar bg-success" data-progress-width="{{ min(100, $totals['monthly_pct'] ?? 0) }}"></div>
                        </div>
                        @if($payRate > 0)
                            <div class="mt-1 recap-col-salary" style="font-size: 11px;">
                                <span class="text-success fw-semibold">Est: Rp {{ number_format($totals['monthly_salary'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold" style="font-size: 11px;">TARIF &amp; ALL-TIME DB</span>
                            <span class="badge bg-secondary-subtle text-secondary border">Live</span>
                        </div>
                        @if($payRate > 0)
                            <div class="fs-5 fw-bold text-success mt-1">
                                Rp {{ number_format($payRate, 0, ',', '.') }} <span class="text-muted fw-normal" style="font-size: 11px;">/macul</span>
                            </div>
                        @else
                            <div class="fs-5 fw-bold text-dark mt-1">
                                {{ number_format($totals['alltime_macul'] ?? 0, 0, ',', '.') }}x
                            </div>
                        @endif
                        <div class="text-muted mt-2 recap-col-alltime" style="font-size: 11px;">
                            Total DB: <b>{{ number_format($totals['alltime_macul'] ?? 0, 0, ',', '.') }}x</b> macul
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. SECTION DIAGRAM INTERAKTIF -->
            <div class="border rounded bg-white p-2 px-3 mb-3 recap-section-chart">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="fw-bold text-dark small">
                            <i class="bi bi-graph-up-arrow text-primary me-1"></i>Diagram Statistik
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle recap-chart-subtitle" style="font-size: 11px;">
                            Hari Ini vs Kemarin
                        </span>
                    </div>

                    <!-- Quick Controls right above diagram -->
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <div class="btn-group btn-group-sm" role="group" aria-label="Pilih periode diagram">
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-period active" data-period="day_comp">Hr Ini vs Kemarin</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-period" data-period="week_comp">Mgg Ini vs Lalu</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-period" data-period="month_comp">Bln Ini vs Lalu</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-period" data-period="trend_7">7H</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-period" data-period="trend_14">14H</button>
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-period" data-period="trend_30">30H</button>
                        </div>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Kelompok diagram">
                            <button type="button" class="btn btn-xs btn-outline-primary recap-quick-group active" data-group="operator">Operator</button>
                            <button type="button" class="btn btn-xs btn-outline-primary recap-quick-group" data-group="kd">KD</button>
                        </div>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Tipe diagram">
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-type active" data-type="bar" title="Diagram Batang"><i class="bi bi-bar-chart-fill"></i></button>
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-type" data-type="line" title="Diagram Garis"><i class="bi bi-graph-up"></i></button>
                            <button type="button" class="btn btn-xs btn-outline-secondary recap-quick-type" data-type="doughnut" title="Diagram Donat"><i class="bi bi-pie-chart-fill"></i></button>
                        </div>
                    </div>
                </div>

                <div class="position-relative" style="height: 260px;">
                    <canvas class="recap-chart-canvas"></canvas>
                </div>
                <div class="text-muted text-center small mt-1 d-none recap-chart-fallback">
                    Memuat diagram...
                </div>
            </div>

            <!-- 3. SECTION TABEL STATISTIK & PERBANDINGAN -->
            <div class="recap-section-table">
                <ul class="nav nav-pills mb-2 gap-1" id="{{ $uid }}" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active py-1 px-3 small fw-semibold" data-bs-toggle="pill" data-bs-target="#{{ $uid }}_op" type="button" role="tab">
                            <i class="bi bi-people-fill me-1"></i>Per Operator &amp; Jatah KD (<span class="recap-count-ops">{{ count($operators) }}</span>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3 small fw-semibold" data-bs-toggle="pill" data-bs-target="#{{ $uid }}_comp" type="button" role="tab">
                            <i class="bi bi-arrow-left-right me-1"></i>Tabel Perbandingan Periode
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link py-1 px-3 small fw-semibold" data-bs-toggle="pill" data-bs-target="#{{ $uid }}_kd" type="button" role="tab">
                            <i class="bi bi-globe2 me-1"></i>Rekap Per KD (<span class="recap-count-kds">{{ count($kdRecaps) }}</span>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- TAB 1: PER OPERATOR & JATAH KD -->
                    <div class="tab-pane fade show active" id="{{ $uid }}_op" role="tabpanel">
                        <div class="table-responsive d-none d-md-block border rounded">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">OPERATOR</th>
                                        <th>RINCIAN JATAH KD HARI INI</th>
                                        <th class="recap-col-target" style="min-width: 145px;">1 HARI</th>
                                        <th class="recap-col-compare" style="min-width: 145px;">vs KEMARIN &amp; MGG LALU</th>
                                        <th class="recap-col-target" style="min-width: 115px;">MINGGU (&times;7)</th>
                                        <th class="recap-col-target" style="min-width: 115px;">BULAN (&times;30)</th>
                                        @if($payRate > 0)
                                            <th class="recap-col-salary" style="min-width: 155px;">EST. GAJI (KALAU LAKU)</th>
                                        @endif
                                        <th class="text-end pe-3 recap-col-alltime">TOTAL DB</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($operators as $op)
                                        @php
                                            $opDComp = $formatDelta($op['day_comp'] ?? [], 'Kmr');
                                            $opWComp = $formatDelta($op['week_comp'] ?? [], 'Mgg');
                                            $hasAnyActivity = ((int)($op['daily_macul'] ?? 0) + (int)($op['yesterday_macul'] ?? 0) + (int)($op['weekly_macul'] ?? 0) + (int)($op['last_week_macul'] ?? 0) + (int)($op['monthly_macul'] ?? 0) + (int)($op['last_month_macul'] ?? 0)) > 0;
                                        @endphp
                                        <tr class="recap-row-op" data-op-name="{{ $op['name'] }}" data-has-activity="{{ $hasAnyActivity ? '1' : '0' }}">
                                            <td class="ps-3">
                                                <div class="fw-bold text-dark">{{ $op['name'] }}</div>
                                                <span class="badge {{ !empty($op['has_custom_assignments']) ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary border' }}" style="font-size: 10px;">
                                                    {{ !empty($op['has_custom_assignments']) ? count($op['assigned_kd_map'] ?? []) . ' KD Khusus' : 'Target Default' }}
                                                </span>
                                            </td>
                                            <td>
                                                @if(!empty($op['kd_items']))
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($op['kd_items'] as $item)
                                                            @if($item['daily_target'] > 0)
                                                                <span class="badge {{ $item['achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-dark border' }}">
                                                                    KD #{{ $item['kd_number'] }}: <b>{{ $item['daily_actual'] }}/{{ $item['daily_target'] }}x</b>
                                                                    @if($item['achieved'])<i class="bi bi-check-circle-fill ms-1"></i>@endif
                                                                </span>
                                                            @else
                                                                <span class="badge bg-secondary-subtle text-secondary border">
                                                                    KD #{{ $item['kd_number'] }}: {{ $item['daily_actual'] }}x{{ !empty($item['is_extra']) ? ' (Ekstra)' : '' }}
                                                                </span>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-muted small">Belum ada aktivitas / jatah KD</span>
                                                @endif
                                            </td>
                                            <td class="recap-col-target">
                                                <div class="d-flex justify-content-between align-items-center small">
                                                    <span><b class="{{ $op['daily_achieved'] ? 'text-success' : 'text-dark' }}">{{ $op['daily_macul'] }}x</b> <span class="text-muted">/ {{ $op['daily_target'] }}x</span></span>
                                                    <span class="fw-bold {{ $op['daily_achieved'] ? 'text-success' : 'text-primary' }}">{{ $op['daily_pct'] }}%</span>
                                                </div>
                                                <div class="progress mt-1" style="height: 5px;">
                                                    <div class="progress-bar {{ $op['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" data-progress-width="{{ min(100, $op['daily_pct']) }}"></div>
                                                </div>
                                            </td>
                                            <td class="recap-col-compare">
                                                <div class="d-flex flex-column gap-1" style="font-size: 11px;">
                                                    <div>
                                                        <span class="badge {{ $opDComp['cls'] }}">{{ $opDComp['text'] }}</span>
                                                        <span class="text-muted ms-1">({{ $op['yesterday_macul'] ?? 0 }}x)</span>
                                                    </div>
                                                    <div>
                                                        <span class="badge {{ $opWComp['cls'] }}">{{ $opWComp['text'] }}</span>
                                                        <span class="text-muted ms-1">({{ $op['last_week_macul'] ?? 0 }}x)</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="recap-col-target">
                                                <div class="small"><b>{{ $op['weekly_macul'] }}x</b> <span class="text-muted">/ {{ $op['weekly_target'] }}x</span></div>
                                                <div class="progress mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-info" data-progress-width="{{ min(100, $op['weekly_pct']) }}"></div>
                                                </div>
                                                <span class="text-muted" style="font-size: 10.5px;">{{ $op['weekly_pct'] }}%</span>
                                            </td>
                                            <td class="recap-col-target">
                                                <div class="small"><b>{{ $op['monthly_macul'] }}x</b> <span class="text-muted">/ {{ $op['monthly_target'] }}x</span></div>
                                                <div class="progress mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-success" data-progress-width="{{ min(100, $op['monthly_pct']) }}"></div>
                                                </div>
                                                <span class="text-muted" style="font-size: 10.5px;">{{ $op['monthly_pct'] }}%</span>
                                            </td>
                                            @if($payRate > 0)
                                                <td class="recap-col-salary">
                                                    <div class="fw-bold text-success small">
                                                        Rp {{ number_format($op['daily_salary'] ?? 0, 0, ',', '.') }}
                                                        <span class="text-muted fw-normal" style="font-size: 10.5px;">/ Rp {{ number_format($op['daily_target_salary'] ?? 0, 0, ',', '.') }}</span>
                                                    </div>
                                                    <div class="text-muted" style="font-size: 10.5px;">
                                                        Mgg: Rp {{ number_format($op['weekly_salary'] ?? 0, 0, ',', '.') }} · Bln: Rp {{ number_format($op['monthly_salary'] ?? 0, 0, ',', '.') }}
                                                    </div>
                                                </td>
                                            @endif
                                            <td class="text-end pe-3 fw-bold text-secondary recap-col-alltime">
                                                {{ number_format($op['alltime_macul'] ?? 0, 0, ',', '.') }}x
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-center py-3 text-muted small">Belum ada operator terdaftar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile View: Per Operator -->
                        <div class="d-md-none">
                            @forelse($operators as $op)
                                @php
                                    $opDComp = $formatDelta($op['day_comp'] ?? [], 'vs Kmr');
                                    $hasAnyActivity = ((int)($op['daily_macul'] ?? 0) + (int)($op['yesterday_macul'] ?? 0) + (int)($op['weekly_macul'] ?? 0) + (int)($op['last_week_macul'] ?? 0) + (int)($op['monthly_macul'] ?? 0) + (int)($op['last_month_macul'] ?? 0)) > 0;
                                @endphp
                                <div class="mobile-card recap-row-op" data-op-name="{{ $op['name'] }}" data-has-activity="{{ $hasAnyActivity ? '1' : '0' }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div>
                                            <span class="fw-bold text-dark">{{ $op['name'] }}</span>
                                            <span class="badge ms-1 {{ $opDComp['cls'] }} recap-col-compare">{{ $opDComp['text'] }}</span>
                                        </div>
                                        @if($payRate > 0)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold recap-col-salary">
                                                Rp {{ number_format($op['daily_salary'] ?? 0, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </div>
                                    @if(!empty($op['kd_items']))
                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                            @foreach($op['kd_items'] as $item)
                                                @if($item['daily_target'] > 0)
                                                    <span class="badge {{ $item['achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-dark border' }}">
                                                        KD #{{ $item['kd_number'] }}: {{ $item['daily_actual'] }}/{{ $item['daily_target'] }}x
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary border">
                                                        KD #{{ $item['kd_number'] }}: {{ $item['daily_actual'] }}x
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="row g-1 text-center mb-1 recap-col-target" style="font-size: 11px;">
                                        <div class="col-4 bg-light rounded p-1 border">
                                            <div class="text-muted">Hari Ini (Kmr: {{ $op['yesterday_macul'] ?? 0 }})</div>
                                            <div class="fw-bold text-dark">{{ $op['daily_macul'] }}/{{ $op['daily_target'] }}x</div>
                                        </div>
                                        <div class="col-4 bg-light rounded p-1 border">
                                            <div class="text-muted">Mgg (Lalu: {{ $op['last_week_macul'] ?? 0 }})</div>
                                            <div class="fw-bold text-dark">{{ $op['weekly_macul'] }}/{{ $op['weekly_target'] }}x</div>
                                        </div>
                                        <div class="col-4 bg-light rounded p-1 border">
                                            <div class="text-muted">Bln (Lalu: {{ $op['last_month_macul'] ?? 0 }})</div>
                                            <div class="fw-bold text-dark">{{ $op['monthly_macul'] }}/{{ $op['monthly_target'] }}x</div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-3 text-muted small">Belum ada operator terdaftar.</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- TAB 2: TABEL PERBANDINGAN PERIODE (Hari Ini vs Kemarin, Minggu Ini vs Lalu, Bulan Ini vs Lalu) -->
                    <div class="tab-pane fade" id="{{ $uid }}_comp" role="tabpanel">
                        <!-- Perbandingan Per Operator -->
                        <div class="recap-comp-table-ops">
                            <div class="table-responsive border rounded">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">OPERATOR</th>
                                            <th>HARI INI vs KEMARIN</th>
                                            <th>SELISIH HARIAN</th>
                                            <th>MINGGU INI vs LALU</th>
                                            <th>SELISIH MINGGUAN</th>
                                            <th>BULAN INI vs LALU</th>
                                            <th class="pe-3">SELISIH BULANAN</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($operators as $op)
                                            @php
                                                $dC = $formatDelta($op['day_comp'] ?? []);
                                                $wC = $formatDelta($op['week_comp'] ?? []);
                                                $mC = $formatDelta($op['month_comp'] ?? []);
                                                $hasAnyActivity = ((int)($op['daily_macul'] ?? 0) + (int)($op['yesterday_macul'] ?? 0) + (int)($op['weekly_macul'] ?? 0) + (int)($op['last_week_macul'] ?? 0) + (int)($op['monthly_macul'] ?? 0) + (int)($op['last_month_macul'] ?? 0)) > 0;
                                            @endphp
                                            <tr class="recap-row-op" data-op-name="{{ $op['name'] }}" data-has-activity="{{ $hasAnyActivity ? '1' : '0' }}">
                                                <td class="ps-3 fw-bold text-dark">{{ $op['name'] }}</td>
                                                <td><b>{{ $op['daily_macul'] ?? 0 }}x</b> <span class="text-muted">vs {{ $op['yesterday_macul'] ?? 0 }}x</span></td>
                                                <td><span class="badge {{ $dC['cls'] }}">{{ $dC['text'] }}</span></td>
                                                <td><b>{{ $op['weekly_macul'] ?? 0 }}x</b> <span class="text-muted">vs {{ $op['last_week_macul'] ?? 0 }}x</span></td>
                                                <td><span class="badge {{ $wC['cls'] }}">{{ $wC['text'] }}</span></td>
                                                <td><b>{{ $op['monthly_macul'] ?? 0 }}x</b> <span class="text-muted">vs {{ $op['last_month_macul'] ?? 0 }}x</span></td>
                                                <td class="pe-3"><span class="badge {{ $mC['cls'] }}">{{ $mC['text'] }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="table-light fw-bold">
                                        <tr>
                                            <td class="ps-3">TOTAL TIM</td>
                                            <td>{{ $totals['daily_macul'] ?? 0 }}x <span class="text-muted fw-normal">vs {{ $totals['yesterday_macul'] ?? 0 }}x</span></td>
                                            <td><span class="badge {{ $dayDeltaBadge['cls'] }}">{{ $formatDelta($dayComp)['text'] }}</span></td>
                                            <td>{{ $totals['weekly_macul'] ?? 0 }}x <span class="text-muted fw-normal">vs {{ $totals['last_week_macul'] ?? 0 }}x</span></td>
                                            <td><span class="badge {{ $weekDeltaBadge['cls'] }}">{{ $formatDelta($weekComp)['text'] }}</span></td>
                                            <td>{{ $totals['monthly_macul'] ?? 0 }}x <span class="text-muted fw-normal">vs {{ $totals['last_month_macul'] ?? 0 }}x</span></td>
                                            <td class="pe-3"><span class="badge {{ $monthDeltaBadge['cls'] }}">{{ $formatDelta($monthComp)['text'] }}</span></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- Perbandingan Per KD (tampil otomatis saat kelompok = Per KD, atau bisa langsung dilihat) -->
                        <div class="recap-comp-table-kds d-none">
                            <div class="table-responsive border rounded">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">KINGDOM</th>
                                            <th>HARI INI vs KEMARIN</th>
                                            <th>SELISIH HARIAN</th>
                                            <th>MINGGU INI vs LALU</th>
                                            <th>SELISIH MINGGUAN</th>
                                            <th>BULAN INI vs LALU</th>
                                            <th class="pe-3">SELISIH BULANAN</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($kdRecaps as $kr)
                                            @php
                                                $dC = $formatDelta($kr['day_comp'] ?? []);
                                                $wC = $formatDelta($kr['week_comp'] ?? []);
                                                $mC = $formatDelta($kr['month_comp'] ?? []);
                                                $hasAnyKdActivity = ((int)($kr['daily_macul'] ?? 0) + (int)($kr['yesterday_macul'] ?? 0) + (int)($kr['weekly_macul'] ?? 0) + (int)($kr['last_week_macul'] ?? 0) + (int)($kr['monthly_macul'] ?? 0) + (int)($kr['last_month_macul'] ?? 0)) > 0;
                                            @endphp
                                            <tr class="recap-row-kd" data-kd-number="{{ $kr['kd_number'] }}" data-has-activity="{{ $hasAnyKdActivity ? '1' : '0' }}">
                                                <td class="ps-3 fw-bold text-dark">KD #{{ $kr['kd_number'] }}</td>
                                                <td><b>{{ $kr['daily_macul'] ?? 0 }}x</b> <span class="text-muted">vs {{ $kr['yesterday_macul'] ?? 0 }}x</span></td>
                                                <td><span class="badge {{ $dC['cls'] }}">{{ $dC['text'] }}</span></td>
                                                <td><b>{{ $kr['weekly_macul'] ?? 0 }}x</b> <span class="text-muted">vs {{ $kr['last_week_macul'] ?? 0 }}x</span></td>
                                                <td><span class="badge {{ $wC['cls'] }}">{{ $wC['text'] }}</span></td>
                                                <td><b>{{ $kr['monthly_macul'] ?? 0 }}x</b> <span class="text-muted">vs {{ $kr['last_month_macul'] ?? 0 }}x</span></td>
                                                <td class="pe-3"><span class="badge {{ $mC['cls'] }}">{{ $mC['text'] }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: REKAP PER KD -->
                    <div class="tab-pane fade" id="{{ $uid }}_kd" role="tabpanel">
                        <div class="table-responsive d-none d-md-block border rounded">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">KINGDOM</th>
                                        <th class="recap-col-target" style="min-width: 145px;">1 HARI (VS TARGET)</th>
                                        <th class="recap-col-compare" style="min-width: 145px;">vs KEMARIN &amp; MGG LALU</th>
                                        <th>OPERATOR HARI INI</th>
                                        <th class="recap-col-target" style="min-width: 115px;">MINGGU (&times;7)</th>
                                        <th class="recap-col-target" style="min-width: 115px;">BULAN (&times;30)</th>
                                        @if($payRate > 0)
                                            <th class="recap-col-salary">EST. GAJI HR INI</th>
                                        @endif
                                        <th class="text-end pe-3 recap-col-alltime">TOTAL DB</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($kdRecaps as $kr)
                                        @php
                                            $kdDC = $formatDelta($kr['day_comp'] ?? [], 'Kmr');
                                            $kdWC = $formatDelta($kr['week_comp'] ?? [], 'Mgg');
                                            $hasAnyKdActivity = ((int)($kr['daily_macul'] ?? 0) + (int)($kr['yesterday_macul'] ?? 0) + (int)($kr['weekly_macul'] ?? 0) + (int)($kr['last_week_macul'] ?? 0) + (int)($kr['monthly_macul'] ?? 0) + (int)($kr['last_month_macul'] ?? 0)) > 0;
                                        @endphp
                                        <tr class="recap-row-kd" data-kd-number="{{ $kr['kd_number'] }}" data-has-activity="{{ $hasAnyKdActivity ? '1' : '0' }}">
                                            <td class="ps-3">
                                                <div class="fw-bold text-dark text-nowrap">
                                                    KD #{{ $kr['kd_number'] }}
                                                    @if($kr['is_muted'])
                                                        <span class="badge bg-dark text-warning ms-1">Tidur</span>
                                                    @endif
                                                </div>
                                                <div class="text-muted" style="font-size: 11px;">{{ $kr['char_count'] }} Char · Jeda {{ $kr['cooldown_hours'] }}j</div>
                                            </td>
                                            <td class="recap-col-target">
                                                <div class="d-flex justify-content-between align-items-center small">
                                                    <span><b class="{{ $kr['daily_achieved'] ? 'text-success' : 'text-dark' }}">{{ $kr['daily_macul'] }}x</b> <span class="text-muted">/ {{ $kr['daily_target'] }}x</span></span>
                                                    <span class="fw-bold {{ $kr['daily_achieved'] ? 'text-success' : 'text-primary' }}">{{ $kr['daily_pct'] }}%</span>
                                                </div>
                                                <div class="progress mt-1" style="height: 5px;">
                                                    <div class="progress-bar {{ $kr['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" data-progress-width="{{ min(100, $kr['daily_pct']) }}"></div>
                                                </div>
                                            </td>
                                            <td class="recap-col-compare">
                                                <div class="d-flex flex-column gap-1" style="font-size: 11px;">
                                                    <div>
                                                        <span class="badge {{ $kdDC['cls'] }}">{{ $kdDC['text'] }}</span>
                                                        <span class="text-muted ms-1">({{ $kr['yesterday_macul'] ?? 0 }}x)</span>
                                                    </div>
                                                    <div>
                                                        <span class="badge {{ $kdWC['cls'] }}">{{ $kdWC['text'] }}</span>
                                                        <span class="text-muted ms-1">({{ $kr['last_week_macul'] ?? 0 }}x)</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                @if(!empty($kr['daily_by_operator']))
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($kr['daily_by_operator'] as $opName => $cnt)
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $opName }}: {{ $cnt }}x</span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td class="recap-col-target">
                                                <div class="small"><b>{{ $kr['weekly_macul'] }}x</b> <span class="text-muted">/ {{ $kr['weekly_target'] }}x</span></div>
                                                <div class="progress mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-info" data-progress-width="{{ min(100, $kr['weekly_pct']) }}"></div>
                                                </div>
                                            </td>
                                            <td class="recap-col-target">
                                                <div class="small"><b>{{ $kr['monthly_macul'] }}x</b> <span class="text-muted">/ {{ $kr['monthly_target'] }}x</span></div>
                                                <div class="progress mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-success" data-progress-width="{{ min(100, $kr['monthly_pct']) }}"></div>
                                                </div>
                                            </td>
                                            @if($payRate > 0)
                                                <td class="fw-semibold text-success small recap-col-salary">
                                                    Rp {{ number_format($kr['daily_salary'] ?? 0, 0, ',', '.') }}
                                                </td>
                                            @endif
                                            <td class="text-end pe-3 fw-bold text-secondary recap-col-alltime">
                                                {{ number_format($kr['alltime_macul'] ?? 0, 0, ',', '.') }}x
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-center py-3 text-muted small">Belum ada data kingdom.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile View: Per KD -->
                        <div class="d-md-none">
                            @forelse($kdRecaps as $kr)
                                @php
                                    $kdDC = $formatDelta($kr['day_comp'] ?? [], 'vs Kmr');
                                    $hasAnyKdActivity = ((int)($kr['daily_macul'] ?? 0) + (int)($kr['yesterday_macul'] ?? 0) + (int)($kr['weekly_macul'] ?? 0) + (int)($kr['last_week_macul'] ?? 0) + (int)($kr['monthly_macul'] ?? 0) + (int)($kr['last_month_macul'] ?? 0)) > 0;
                                @endphp
                                <div class="mobile-card recap-row-kd" data-kd-number="{{ $kr['kd_number'] }}" data-has-activity="{{ $hasAnyKdActivity ? '1' : '0' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-dark">
                                            KD #{{ $kr['kd_number'] }}
                                            @if($kr['is_muted'])
                                                <span class="badge bg-dark text-warning ms-1">Tidur</span>
                                            @endif
                                        </span>
                                        <span class="badge {{ $kdDC['cls'] }} recap-col-compare">{{ $kdDC['text'] }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                                        <span class="recap-col-target">Hr: <b>{{ $kr['daily_macul'] }}/{{ $kr['daily_target'] }}x</b> (Kmr: {{ $kr['yesterday_macul'] ?? 0 }}x)</span>
                                        <span class="recap-col-target">Mgg: <b>{{ $kr['weekly_macul'] }}/{{ $kr['weekly_target'] }}x</b></span>
                                        @if($payRate > 0)
                                            <span class="text-success fw-semibold recap-col-salary">Rp {{ number_format($kr['daily_salary'] ?? 0, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-3 text-muted small">Belum ada data kingdom.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-muted mt-2 d-flex flex-wrap justify-content-between gap-1" style="font-size: 11px;">
                <span>
                    <i class="bi bi-clock me-1"></i>Rekap WA otomatis setiap <b>{{ sprintf('%02d:00', $settings['daily_recap_hour'] ?? 0) }} WIB</b>.
                </span>
                <span>
                    Kemarin: {{ $periods['yesterday_label'] ?? '-' }} · Mgg Lalu: {{ $periods['last_week_label'] ?? '-' }} · Bln Lalu: {{ $periods['last_month_label'] ?? '-' }}
                </span>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const STORAGE_KEY = 'rok_recap_ui_v1';

    const DEFAULT_CFG = {
        layout: 'both',
        chartType: 'bar',
        periodMode: 'day_comp',
        groupBy: 'operator',
        metric: 'count',
        showKpi: true,
        colCompare: true,
        colTarget: true,
        colSalary: true,
        colAllTime: true,
        hideEmptyRows: false,
        selectedOps: null, // null = semua operator tampil (termasuk operator baru)
        selectedKds: null  // null = semua KD tampil (termasuk KD baru)
    };

    function loadConfig() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return Object.assign({}, DEFAULT_CFG);
            const parsed = JSON.parse(raw);
            return Object.assign({}, DEFAULT_CFG, parsed);
        } catch (e) {
            return Object.assign({}, DEFAULT_CFG);
        }
    }

    function isOpSelected(cfg, name) {
        return cfg.selectedOps === null || (Array.isArray(cfg.selectedOps) && cfg.selectedOps.includes(name));
    }

    function isKdSelected(cfg, kdStr) {
        return cfg.selectedKds === null || (Array.isArray(cfg.selectedKds) && cfg.selectedKds.includes(String(kdStr)));
    }

    function saveConfig(cfg) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(cfg));
        } catch (e) {}
    }

    function ensureChartJs(cb) {
        if (typeof window.Chart !== 'undefined') {
            cb();
            return;
        }
        const existing = document.querySelector('script[data-rok-chartjs]');
        if (existing) {
            existing.addEventListener('load', cb, { once: true });
            return;
        }
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js';
        s.setAttribute('data-rok-chartjs', '1');
        s.onload = cb;
        document.head.appendChild(s);
    }

    function initCard(root) {
        if (!root || root.dataset.recapBound === '1') return;
        root.dataset.recapBound = '1';

        let PAYLOAD = {};
        try {
            PAYLOAD = JSON.parse(root.getAttribute('data-recap-payload') || '{}');
        } catch (e) {
            PAYLOAD = {};
        }

        root.querySelectorAll('.progress-bar[data-progress-width]').forEach((bar) => {
            const w = Math.max(0, Math.min(100, parseFloat(bar.getAttribute('data-progress-width') || '0') || 0));
            bar.style.width = `${w}%`;
        });

        const collapseId = root.dataset.collapseId;
        const collapseEl = collapseId ? document.getElementById(collapseId) : null;
        const configPanel = root.querySelector('.recap-config-panel');
        const btnToggleConfig = root.querySelector('.recap-btn-toggle-config');
        const btnResetConfig = root.querySelector('.recap-btn-reset-config');
        const canvas = root.querySelector('.recap-chart-canvas');
        const subtitleEl = root.querySelector('.recap-chart-subtitle');

        let cfg = loadConfig();
        let chartInstance = null;

        const PALETTE = ['#d4a853', '#2dd4a8', '#60a5fa', '#a78bfa', '#f06a6a', '#38bdf8', '#e6b450', '#818cf8', '#34d399', '#fb923c'];
        const CHART_TEXT = '#94a3b8';
        const CHART_GRID = 'rgba(148, 163, 184, 0.12)';

        function formatMetricVal(val) {
            if (cfg.metric === 'salary' && PAYLOAD.payRate > 0) {
                return 'Rp ' + Math.round(val).toLocaleString('id-ID');
            }
            return Math.round(val).toLocaleString('id-ID') + 'x';
        }

        function toMetric(countVal) {
            if (cfg.metric === 'salary' && PAYLOAD.payRate > 0) {
                return countVal * PAYLOAD.payRate;
            }
            return countVal;
        }

        function syncControlsFromCfg() {
            root.querySelectorAll('.recap-cfg-select').forEach(sel => {
                const k = sel.dataset.cfgKey;
                if (k && cfg[k] !== undefined) sel.value = cfg[k];
            });
            root.querySelectorAll('.recap-cfg-check').forEach(chk => {
                const k = chk.dataset.cfgKey;
                if (k && cfg[k] !== undefined) chk.checked = !!cfg[k];
            });
            root.querySelectorAll('.recap-filter-op').forEach(chk => {
                chk.checked = isOpSelected(cfg, chk.value);
            });
            root.querySelectorAll('.recap-filter-kd').forEach(chk => {
                chk.checked = isKdSelected(cfg, chk.value);
            });
            root.querySelectorAll('.recap-quick-period').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.period === cfg.periodMode);
            });
            root.querySelectorAll('.recap-quick-group').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.group === cfg.groupBy);
            });
            root.querySelectorAll('.recap-quick-type').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.type === cfg.chartType);
            });
        }

        function applyDomVisibility() {
            const kpiSec = root.querySelector('.recap-section-kpi');
            const chartSec = root.querySelector('.recap-section-chart');
            const tableSec = root.querySelector('.recap-section-table');

            if (kpiSec) kpiSec.classList.toggle('d-none', !cfg.showKpi);
            if (chartSec) chartSec.classList.toggle('d-none', cfg.layout === 'table');
            if (tableSec) tableSec.classList.toggle('d-none', cfg.layout === 'chart');

            root.querySelectorAll('.recap-col-compare').forEach(el => el.classList.toggle('d-none', !cfg.colCompare));
            root.querySelectorAll('.recap-col-target').forEach(el => el.classList.toggle('d-none', !cfg.colTarget));
            root.querySelectorAll('.recap-col-salary').forEach(el => el.classList.toggle('d-none', !cfg.colSalary));
            root.querySelectorAll('.recap-col-alltime').forEach(el => el.classList.toggle('d-none', !cfg.colAllTime));

            // Switch table Perbandingan Periode between Operator and KD matching grouping
            const compOps = root.querySelector('.recap-comp-table-ops');
            const compKds = root.querySelector('.recap-comp-table-kds');
            if (compOps && compKds) {
                compOps.classList.toggle('d-none', cfg.groupBy === 'kd');
                compKds.classList.toggle('d-none', cfg.groupBy !== 'kd');
            }

            let visibleOps = 0;
            root.querySelectorAll('.recap-row-op').forEach(row => {
                const opName = row.dataset.opName;
                const hasAct = row.dataset.hasActivity === '1';
                const show = isOpSelected(cfg, opName) && (!cfg.hideEmptyRows || hasAct);
                row.classList.toggle('d-none', !show);
                if (show && row.tagName === 'TR' && row.closest('.tab-pane')?.id?.endsWith('_op')) {
                    visibleOps++;
                }
            });

            let visibleKds = 0;
            root.querySelectorAll('.recap-row-kd').forEach(row => {
                const kdVal = row.dataset.kdNumber;
                const hasAct = row.dataset.hasActivity === '1';
                const show = isKdSelected(cfg, kdVal) && (!cfg.hideEmptyRows || hasAct);
                row.classList.toggle('d-none', !show);
                if (show && row.tagName === 'TR' && row.closest('.tab-pane')?.id?.endsWith('_kd')) {
                    visibleKds++;
                }
            });

            const cntOps = root.querySelector('.recap-count-ops');
            const cntKds = root.querySelector('.recap-count-kds');
            if (cntOps) cntOps.textContent = visibleOps;
            if (cntKds) cntKds.textContent = visibleKds;
        }

        function buildChartConfig() {
            const p = PAYLOAD.periods || {};
            const filteredOps = PAYLOAD.operators.filter(o => isOpSelected(cfg, o.name));
            const filteredKds = PAYLOAD.kds.filter(k => {
                const okSel = isKdSelected(cfg, String(k.kd_number));
                if (!okSel) return false;
                if (!cfg.hideEmptyRows) return true;
                return (k.daily + k.yesterday + k.weekly + k.last_week + k.monthly + k.last_month) > 0;
            });

            const items = cfg.groupBy === 'kd' ? filteredKds : filteredOps;
            const labels = items.map(it => cfg.groupBy === 'kd' ? it.label : it.name);

            const periodMeta = {
                day_comp: { title: `Hari Ini (${p.day_label || '-'}) vs Kemarin (${p.yesterday_label || '-'})`, curKey: 'daily', prevKey: 'yesterday', curLbl: 'Hari Ini', prevLbl: 'Kemarin' },
                week_comp: { title: `Minggu Ini vs Minggu Kemarin (${p.last_week_label || '-'})`, curKey: 'weekly', prevKey: 'last_week', curLbl: 'Minggu Ini', prevLbl: 'Minggu Kemarin' },
                month_comp: { title: `Bulan Ini (${p.month_label || '-'}) vs Bulan Kemarin (${p.last_month_label || '-'})`, curKey: 'monthly', prevKey: 'last_month', curLbl: 'Bulan Ini', prevLbl: 'Bulan Kemarin' },
                trend_7: { title: 'Tren Pengerjaan Harian — 7 Hari Terakhir', days: 7 },
                trend_14: { title: 'Tren Pengerjaan Harian — 14 Hari Terakhir', days: 14 },
                trend_30: { title: 'Tren Pengerjaan Harian — 30 Hari Terakhir', days: 30 }
            }[cfg.periodMode] || { title: 'Hari Ini vs Kemarin', curKey: 'daily', prevKey: 'yesterday', curLbl: 'Hari Ini', prevLbl: 'Kemarin' };

            if (subtitleEl) {
                const metricText = (cfg.metric === 'salary' && PAYLOAD.payRate > 0) ? 'Estimasi Gaji (Rp)' : 'Jumlah Macul (x)';
                subtitleEl.textContent = `${periodMeta.title} · ${metricText}`;
            }

            // Mode Donat (Proporsi pada periode sekarang)
            if (cfg.chartType === 'doughnut') {
                const curKey = periodMeta.curKey || 'daily';
                const curLbl = periodMeta.curLbl || 'Total Periode';
                let dVals;
                if (periodMeta.days) {
                    const slice = (PAYLOAD.trend || []).slice(-periodMeta.days);
                    dVals = items.map(it => {
                        let sum = 0;
                        slice.forEach(d => {
                            if (cfg.groupBy === 'kd') sum += (d.by_kd?.[it.kd_number] || 0);
                            else sum += (d.by_operator?.[it.name] || 0);
                        });
                        return toMetric(sum);
                    });
                } else {
                    dVals = items.map(it => toMetric(it[curKey] || 0));
                }

                return {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{
                            label: curLbl,
                            data: dVals,
                            backgroundColor: labels.map((_, idx) => PALETTE[idx % PALETTE.length]),
                            borderWidth: 2,
                            borderColor: '#121826'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'right', labels: { color: CHART_TEXT, boxWidth: 12, font: { size: 11 } } },
                            tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${formatMetricVal(ctx.parsed)}` } }
                        }
                    }
                };
            }

            // Mode Tren Harian (7 / 14 / 30 Hari)
            if (periodMeta.days) {
                const slice = (PAYLOAD.trend || []).slice(-periodMeta.days);
                const tLabels = slice.map(d => d.label);
                const chartJsType = cfg.chartType === 'line' ? 'line' : 'bar';
                const datasets = [];

                if (cfg.groupBy === 'operator') {
                    filteredOps.forEach((op, idx) => {
                        const color = PALETTE[idx % PALETTE.length];
                        datasets.push({
                            label: op.name,
                            data: slice.map(d => toMetric(d.by_operator?.[op.name] || 0)),
                            borderColor: color,
                            backgroundColor: chartJsType === 'line' ? color + '22' : color + 'cc',
                            borderWidth: 2,
                            tension: 0.3,
                            fill: false,
                            borderRadius: chartJsType === 'bar' ? 4 : 0
                        });
                    });
                } else {
                    // Per KD in trend: show filtered KDs sum vs individual lines (top KDs or filtered <= 6, else total)
                    if (filteredKds.length <= 6) {
                        filteredKds.forEach((kr, idx) => {
                            const color = PALETTE[idx % PALETTE.length];
                            datasets.push({
                                label: kr.label,
                                data: slice.map(d => toMetric(d.by_kd?.[kr.kd_number] || 0)),
                                borderColor: color,
                                backgroundColor: chartJsType === 'line' ? color + '22' : color + 'cc',
                                borderWidth: 2,
                                tension: 0.3,
                                fill: false,
                                borderRadius: chartJsType === 'bar' ? 4 : 0
                            });
                        });
                    } else {
                        datasets.push({
                            label: 'Total KD Terpilih',
                            data: slice.map(d => toMetric(filteredKds.reduce((acc, kr) => acc + (d.by_kd?.[kr.kd_number] || 0), 0))),
                            borderColor: '#d4a853',
                            backgroundColor: chartJsType === 'line' ? 'rgba(212,168,83,0.16)' : 'rgba(212,168,83,0.82)',
                            borderWidth: 2,
                            tension: 0.3,
                            fill: true,
                            borderRadius: 4
                        });
                    }
                }

                // Garis target tim harian sebagai patokan
                const targetSum = filteredOps.reduce((s, o) => s + (o.daily_target || 0), 0);
                if (cfg.groupBy === 'operator' && targetSum > 0 && filteredOps.length > 0) {
                    datasets.push({
                        label: 'Target Harian Tim',
                        data: slice.map(() => toMetric(targetSum)),
                        type: 'line',
                        borderColor: '#2dd4a8',
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        fill: false
                    });
                }

                return {
                    type: chartJsType,
                    data: { labels: tLabels, datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'top', labels: { color: CHART_TEXT, boxWidth: 12, font: { size: 11 } } },
                            tooltip: { callbacks: { label: ctx => ` ${ctx.dataset.label}: ${formatMetricVal(ctx.parsed.y)}` } }
                        },
                        scales: {
                            y: { beginAtZero: true, grid: { color: CHART_GRID }, ticks: { color: CHART_TEXT, font: { size: 11 }, callback: v => formatMetricVal(v) } },
                            x: { grid: { color: 'transparent' }, ticks: { color: CHART_TEXT, font: { size: 11 } } }
                        }
                    }
                };
            }

            // Mode Perbandingan Periode (Hari Ini vs Kemarin / Minggu Ini vs Kemarin / Bulan Ini vs Kemarin)
            const curVals = items.map(it => toMetric(it[periodMeta.curKey] || 0));
            const prevVals = items.map(it => toMetric(it[periodMeta.prevKey] || 0));
            const chartJsType = cfg.chartType === 'line' ? 'line' : 'bar';

            const datasets = [
                {
                    label: periodMeta.curLbl,
                    data: curVals,
                    backgroundColor: chartJsType === 'line' ? 'rgba(212, 168, 83, 0.16)' : 'rgba(212, 168, 83, 0.85)',
                    borderColor: '#d4a853',
                    borderWidth: 2,
                    borderRadius: 5,
                    tension: 0.25,
                    fill: chartJsType === 'line'
                },
                {
                    label: periodMeta.prevLbl,
                    data: prevVals,
                    backgroundColor: chartJsType === 'line' ? 'rgba(139, 155, 180, 0.14)' : 'rgba(96, 165, 250, 0.45)',
                    borderColor: '#60a5fa',
                    borderWidth: 2,
                    borderRadius: 5,
                    tension: 0.25,
                    fill: false
                }
            ];

            if (periodMeta.curKey === 'daily' && cfg.colTarget) {
                datasets.push({
                    label: 'Target Harian',
                    data: items.map(it => toMetric(it.daily_target || 0)),
                    type: 'line',
                    borderColor: '#2dd4a8',
                    borderDash: [4, 4],
                    borderWidth: 2,
                    pointRadius: 3,
                    fill: false
                });
            }

            return {
                type: chartJsType,
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'top', labels: { color: CHART_TEXT, boxWidth: 12, font: { size: 11 } } },
                        tooltip: { callbacks: { label: ctx => ` ${ctx.dataset.label}: ${formatMetricVal(ctx.parsed.y)}` } }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: CHART_GRID }, ticks: { color: CHART_TEXT, font: { size: 11 }, callback: v => formatMetricVal(v) } },
                        x: { grid: { color: 'transparent' }, ticks: { color: CHART_TEXT, font: { size: 11 } } }
                    }
                }
            };
        }

        function renderChart() {
            if (!canvas || cfg.layout === 'table') return;
            if (collapseEl && collapseEl.classList.contains('collapse') && !collapseEl.classList.contains('show')) return;

            ensureChartJs(() => {
                if (chartInstance) {
                    chartInstance.destroy();
                    chartInstance = null;
                }
                const chartCfg = buildChartConfig();
                chartInstance = new window.Chart(canvas.getContext('2d'), chartCfg);
            });
        }

        function refreshAll() {
            syncControlsFromCfg();
            applyDomVisibility();
            renderChart();
            saveConfig(cfg);
        }

        // Event bindings
        btnToggleConfig?.addEventListener('click', () => {
            if (!configPanel) return;
            const willOpen = configPanel.classList.contains('d-none');
            configPanel.classList.toggle('d-none', !willOpen);
            btnToggleConfig.classList.toggle('btn-primary', willOpen);
            btnToggleConfig.classList.toggle('btn-outline-primary', !willOpen);
        });

        btnResetConfig?.addEventListener('click', () => {
            cfg = Object.assign({}, DEFAULT_CFG);
            refreshAll();
        });

        root.querySelectorAll('.recap-cfg-select').forEach(sel => {
            sel.addEventListener('change', () => {
                cfg[sel.dataset.cfgKey] = sel.value;
                refreshAll();
            });
        });

        root.querySelectorAll('.recap-cfg-check').forEach(chk => {
            chk.addEventListener('change', () => {
                cfg[chk.dataset.cfgKey] = chk.checked;
                refreshAll();
            });
        });

        root.querySelectorAll('.recap-quick-period').forEach(btn => {
            btn.addEventListener('click', () => {
                cfg.periodMode = btn.dataset.period;
                refreshAll();
            });
        });

        root.querySelectorAll('.recap-quick-group').forEach(btn => {
            btn.addEventListener('click', () => {
                cfg.groupBy = btn.dataset.group;
                refreshAll();
            });
        });

        root.querySelectorAll('.recap-quick-type').forEach(btn => {
            btn.addEventListener('click', () => {
                cfg.chartType = btn.dataset.type;
                refreshAll();
            });
        });

        root.querySelectorAll('.recap-filter-op').forEach(chk => {
            chk.addEventListener('change', () => {
                const all = Array.from(root.querySelectorAll('.recap-filter-op'));
                const checked = all.filter(el => el.checked).map(el => el.value);
                cfg.selectedOps = checked.length === all.length ? null : checked;
                refreshAll();
            });
        });

        root.querySelectorAll('.recap-filter-kd').forEach(chk => {
            chk.addEventListener('change', () => {
                const all = Array.from(root.querySelectorAll('.recap-filter-kd'));
                const checked = all.filter(el => el.checked).map(el => el.value);
                cfg.selectedKds = checked.length === all.length ? null : checked;
                refreshAll();
            });
        });

        root.querySelector('.recap-filter-all-ops')?.addEventListener('click', () => {
            cfg.selectedOps = null;
            refreshAll();
        });

        root.querySelector('.recap-filter-all-kds')?.addEventListener('click', () => {
            cfg.selectedKds = null;
            refreshAll();
        });

        if (collapseEl) {
            collapseEl.addEventListener('shown.bs.collapse', () => {
                renderChart();
            });
        }

        refreshAll();
    }

    function bootRecapCards() {
        document.querySelectorAll('[data-recap-card]:not([data-recap-bound])').forEach((root) => {
            initCard(root);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootRecapCards);
    } else {
        bootRecapCards();
    }
})();
</script>
