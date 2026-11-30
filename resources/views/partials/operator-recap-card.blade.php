@php
    $recap = $recapStats ?? [];
    $settings = $recap['settings'] ?? [];
    $periods = $recap['periods'] ?? [];
    $kdRecaps = $recap['kd_recaps'] ?? [];
    $operators = $recap['operators'] ?? [];
    $totals = $recap['totals'] ?? [];
    $payRate = (int) ($settings['pay_per_macul'] ?? 0);
    $collapsible = !empty($recapCollapsible);
    $collapseId = $recapCollapseId ?? 'collapseOperatorRecapStats';
    $uid = $collapseId . '_tabs';
    $isAdminView = auth()->check() && auth()->user()->isAdmin();
@endphp

<div class="card shadow-sm border-0 mb-3" id="operatorRecapCard">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-bold text-dark">
                <i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Statistik, Target &amp; Estimasi Gaji
            </span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                {{ $periods['day_label'] ?? date('d M Y') }}
            </span>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                Hari Ini: {{ $totals['daily_macul'] ?? 0 }}x / {{ $totals['daily_target_team'] ?? 0 }}x ({{ $totals['daily_pct'] ?? 0 }}%)
            </span>
            @if($payRate > 0)
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle fw-semibold">
                    <i class="bi bi-cash-coin text-success me-1"></i>Est. Gaji Hr Ini: Rp {{ number_format($totals['daily_salary'] ?? 0, 0, ',', '.') }}
                </span>
            @endif
            <span class="badge bg-secondary-subtle text-secondary border d-none d-sm-inline-block">
                Mgg: {{ $totals['weekly_macul'] ?? 0 }}x · Bln: {{ $totals['monthly_macul'] ?? 0 }}x
            </span>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($isAdminView)
                <a href="/admin#recapSettingsCard" class="btn btn-xs btn-outline-primary text-nowrap" title="Atur Jatah KD Operator &amp; Tarif Gaji Macul">
                    <i class="bi bi-sliders me-1"></i>Atur Target &amp; Gaji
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
            <!-- 4 KPI Ringkas: Total 1 Hari, Mingguan (x7), Bulanan (x30), Tarif & All-Time -->
            <div class="row g-2 mb-3">
                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold" style="font-size: 11px;">TOTAL 1 HARI</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $totals['daily_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['daily_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['daily_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="progress mt-1" style="height: 5px;">
                            <div class="progress-bar bg-primary" style="width: {{ min(100, $totals['daily_pct'] ?? 0) }}%;"></div>
                        </div>
                        <div class="mt-1" style="font-size: 11px;">
                            @if($payRate > 0)
                                <span class="text-success fw-semibold">Gaji: Rp {{ number_format($totals['daily_salary'] ?? 0, 0, ',', '.') }}</span>
                                <span class="text-muted">/ Rp {{ number_format($totals['daily_target_salary'] ?? 0, 0, ',', '.') }}</span>
                            @else
                                <span class="text-muted">{{ $periods['day_label'] ?? 'Hari Ini' }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold" style="font-size: 11px;">MINGGU INI (&times;7)</span>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $totals['weekly_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['weekly_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['weekly_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="progress mt-1" style="height: 5px;">
                            <div class="progress-bar bg-info" style="width: {{ min(100, $totals['weekly_pct'] ?? 0) }}%;"></div>
                        </div>
                        <div class="mt-1" style="font-size: 11px;">
                            @if($payRate > 0)
                                <span class="text-success fw-semibold">Est: Rp {{ number_format($totals['weekly_salary'] ?? 0, 0, ',', '.') }}</span>
                            @else
                                <span class="text-muted">{{ $periods['week_label'] ?? '' }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold" style="font-size: 11px;">BULAN INI (&times;30)</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $totals['monthly_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['monthly_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['monthly_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="progress mt-1" style="height: 5px;">
                            <div class="progress-bar bg-success" style="width: {{ min(100, $totals['monthly_pct'] ?? 0) }}%;"></div>
                        </div>
                        <div class="mt-1" style="font-size: 11px;">
                            @if($payRate > 0)
                                <span class="text-success fw-semibold">Est: Rp {{ number_format($totals['monthly_salary'] ?? 0, 0, ',', '.') }}</span>
                            @else
                                <span class="text-muted">{{ $periods['month_label'] ?? '' }}</span>
                            @endif
                        </div>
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
                        <div class="text-muted mt-2" style="font-size: 11px;">
                            Total DB: <b>{{ number_format($totals['alltime_macul'] ?? 0, 0, ',', '.') }}x</b> macul
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs: Per Operator & Jatah KD / Per KD -->
            <ul class="nav nav-pills mb-2 gap-1" id="{{ $uid }}" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active py-1 px-3 small fw-semibold" data-bs-toggle="pill" data-bs-target="#{{ $uid }}_op" type="button" role="tab">
                        <i class="bi bi-people-fill me-1"></i>Per Operator &amp; Jatah KD ({{ count($operators) }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-1 px-3 small fw-semibold" data-bs-toggle="pill" data-bs-target="#{{ $uid }}_kd" type="button" role="tab">
                        <i class="bi bi-globe2 me-1"></i>Rekap Per KD ({{ count($kdRecaps) }})
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: PER OPERATOR & JATAH KD + ESTIMASI GAJI -->
                <div class="tab-pane fade show active" id="{{ $uid }}_op" role="tabpanel">
                    <div class="table-responsive d-none d-md-block border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">OPERATOR</th>
                                    <th>RINCIAN JATAH KD HARI INI</th>
                                    <th style="min-width: 145px;">1 HARI</th>
                                    <th style="min-width: 125px;">MINGGU (&times;7)</th>
                                    <th style="min-width: 125px;">BULAN (&times;30)</th>
                                    <th style="min-width: 165px;">EST. GAJI (KALAU LAKU)</th>
                                    <th class="text-end pe-3">TOTAL DB</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($operators as $op)
                                    <tr>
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
                                                                @if($item['achieved'])
                                                                    <i class="bi bi-check-circle-fill ms-1"></i>
                                                                @endif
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
                                        <td>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <span><b class="{{ $op['daily_achieved'] ? 'text-success' : 'text-dark' }}">{{ $op['daily_macul'] }}x</b> <span class="text-muted">/ {{ $op['daily_target'] }}x</span></span>
                                                <span class="fw-bold {{ $op['daily_achieved'] ? 'text-success' : 'text-primary' }}">{{ $op['daily_pct'] }}%</span>
                                            </div>
                                            <div class="progress mt-1" style="height: 5px;">
                                                <div class="progress-bar {{ $op['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ min(100, $op['daily_pct']) }}%;"></div>
                                            </div>
                                            @if($op['daily_achieved'])
                                                <span class="text-success fw-semibold" style="font-size: 10.5px;">Target tercapai</span>
                                            @elseif($op['daily_target'] > 0)
                                                <span class="text-muted" style="font-size: 10.5px;">Kurang {{ max(0, $op['daily_target'] - $op['daily_macul']) }}x</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="small"><b>{{ $op['weekly_macul'] }}x</b> <span class="text-muted">/ {{ $op['weekly_target'] }}x</span></div>
                                            <div class="progress mt-1" style="height: 4px;">
                                                <div class="progress-bar bg-info" style="width: {{ min(100, $op['weekly_pct']) }}%;"></div>
                                            </div>
                                            <span class="text-muted" style="font-size: 10.5px;">{{ $op['weekly_pct'] }}%</span>
                                        </td>
                                        <td>
                                            <div class="small"><b>{{ $op['monthly_macul'] }}x</b> <span class="text-muted">/ {{ $op['monthly_target'] }}x</span></div>
                                            <div class="progress mt-1" style="height: 4px;">
                                                <div class="progress-bar bg-success" style="width: {{ min(100, $op['monthly_pct']) }}%;"></div>
                                            </div>
                                            <span class="text-muted" style="font-size: 10.5px;">{{ $op['monthly_pct'] }}%</span>
                                        </td>
                                        <td>
                                            @if($payRate > 0)
                                                <div class="fw-bold text-success small">
                                                    Rp {{ number_format($op['daily_salary'] ?? 0, 0, ',', '.') }}
                                                    <span class="text-muted fw-normal" style="font-size: 10.5px;">/ Rp {{ number_format($op['daily_target_salary'] ?? 0, 0, ',', '.') }}</span>
                                                </div>
                                                <div class="text-muted" style="font-size: 10.5px;">
                                                    Mgg: Rp {{ number_format($op['weekly_salary'] ?? 0, 0, ',', '.') }} · Bln: Rp {{ number_format($op['monthly_salary'] ?? 0, 0, ',', '.') }}
                                                </div>
                                            @else
                                                <span class="text-muted" style="font-size: 11px;">Tarif belum diset</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 fw-bold text-secondary">
                                            {{ number_format($op['alltime_macul'] ?? 0, 0, ',', '.') }}x
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-3 text-muted small">Belum ada operator terdaftar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile View: Per Operator & Jatah KD -->
                    <div class="d-md-none">
                        @forelse($operators as $op)
                            <div class="mobile-card">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <span class="fw-bold text-dark">{{ $op['name'] }}</span>
                                        <span class="badge ms-1 {{ $op['daily_achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-dark border border-warning-subtle' }}">
                                            {{ $op['daily_achieved'] ? 'Tercapai' : $op['daily_pct'] . '%' }}
                                        </span>
                                    </div>
                                    @if($payRate > 0)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">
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
                                                    KD #{{ $item['kd_number'] }}: {{ $item['daily_actual'] }}x{{ !empty($item['is_extra']) ? ' (Ekstra)' : '' }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                <div class="row g-1 text-center mb-1" style="font-size: 11px;">
                                    <div class="col-4 bg-light rounded p-1 border">
                                        <div class="text-muted">Hari Ini</div>
                                        <div class="fw-bold text-dark">{{ $op['daily_macul'] }}/{{ $op['daily_target'] }}x</div>
                                    </div>
                                    <div class="col-4 bg-light rounded p-1 border">
                                        <div class="text-muted">Minggu (&times;7)</div>
                                        <div class="fw-bold text-dark">{{ $op['weekly_macul'] }}/{{ $op['weekly_target'] }}x</div>
                                    </div>
                                    <div class="col-4 bg-light rounded p-1 border">
                                        <div class="text-muted">Bulan (&times;30)</div>
                                        <div class="fw-bold text-dark">{{ $op['monthly_macul'] }}/{{ $op['monthly_target'] }}x</div>
                                    </div>
                                </div>

                                @if($payRate > 0)
                                    <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 11px;">
                                        <span>Target/hr: <b class="text-success">Rp {{ number_format($op['daily_target_salary'] ?? 0, 0, ',', '.') }}</b></span>
                                        <span>Bln: <b>Rp {{ number_format($op['monthly_salary'] ?? 0, 0, ',', '.') }}</b></span>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-3 text-muted small">Belum ada operator terdaftar.</div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 2: REKAP PER KD -->
                <div class="tab-pane fade" id="{{ $uid }}_kd" role="tabpanel">
                    <div class="table-responsive d-none d-md-block border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">KINGDOM</th>
                                    <th style="min-width: 150px;">1 HARI (VS TARGET)</th>
                                    <th>OPERATOR HARI INI</th>
                                    <th style="min-width: 120px;">MINGGU (&times;7)</th>
                                    <th style="min-width: 120px;">BULAN (&times;30)</th>
                                    @if($payRate > 0)
                                        <th>EST. GAJI HR INI</th>
                                    @endif
                                    <th class="text-end pe-3">TOTAL DB</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($kdRecaps as $kr)
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold text-dark text-nowrap">
                                                KD #{{ $kr['kd_number'] }}
                                                @if($kr['is_muted'])
                                                    <span class="badge bg-dark text-warning ms-1">Tidur</span>
                                                @endif
                                            </div>
                                            <div class="text-muted" style="font-size: 11px;">{{ $kr['char_count'] }} Char · Jeda {{ $kr['cooldown_hours'] }}j</div>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <span><b class="{{ $kr['daily_achieved'] ? 'text-success' : 'text-dark' }}">{{ $kr['daily_macul'] }}x</b> <span class="text-muted">/ {{ $kr['daily_target'] }}x</span></span>
                                                <span class="fw-bold {{ $kr['daily_achieved'] ? 'text-success' : 'text-primary' }}">{{ $kr['daily_pct'] }}%</span>
                                            </div>
                                            <div class="progress mt-1" style="height: 5px;">
                                                <div class="progress-bar {{ $kr['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ min(100, $kr['daily_pct']) }}%;"></div>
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
                                        <td>
                                            <div class="small"><b>{{ $kr['weekly_macul'] }}x</b> <span class="text-muted">/ {{ $kr['weekly_target'] }}x</span></div>
                                            <div class="progress mt-1" style="height: 4px;">
                                                <div class="progress-bar bg-info" style="width: {{ min(100, $kr['weekly_pct']) }}%;"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small"><b>{{ $kr['monthly_macul'] }}x</b> <span class="text-muted">/ {{ $kr['monthly_target'] }}x</span></div>
                                            <div class="progress mt-1" style="height: 4px;">
                                                <div class="progress-bar bg-success" style="width: {{ min(100, $kr['monthly_pct']) }}%;"></div>
                                            </div>
                                        </td>
                                        @if($payRate > 0)
                                            <td class="fw-semibold text-success small">
                                                Rp {{ number_format($kr['daily_salary'] ?? 0, 0, ',', '.') }}
                                            </td>
                                        @endif
                                        <td class="text-end pe-3 fw-bold text-secondary">
                                            {{ number_format($kr['alltime_macul'] ?? 0, 0, ',', '.') }}x
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $payRate > 0 ? 7 : 6 }}" class="text-center py-3 text-muted small">Belum ada data kingdom.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile View: Per KD -->
                    <div class="d-md-none">
                        @forelse($kdRecaps as $kr)
                            <div class="mobile-card">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark">
                                        KD #{{ $kr['kd_number'] }}
                                        @if($kr['is_muted'])
                                            <span class="badge bg-dark text-warning ms-1">Tidur</span>
                                        @endif
                                    </span>
                                    <span class="badge {{ $kr['daily_achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' }}">
                                        {{ $kr['daily_macul'] }}/{{ $kr['daily_target'] }}x ({{ $kr['daily_pct'] }}%)
                                    </span>
                                </div>
                                @if(!empty($kr['daily_by_operator']))
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        @foreach($kr['daily_by_operator'] as $opName => $cnt)
                                            <span class="badge bg-light text-dark border">{{ $opName }}: {{ $cnt }}x</span>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                                    <span>Mgg: <b>{{ $kr['weekly_macul'] }}/{{ $kr['weekly_target'] }}x</b></span>
                                    <span>Bln: <b>{{ $kr['monthly_macul'] }}/{{ $kr['monthly_target'] }}x</b></span>
                                    @if($payRate > 0)
                                        <span class="text-success fw-semibold">Rp {{ number_format($kr['daily_salary'] ?? 0, 0, ',', '.') }}</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-3 text-muted small">Belum ada data kingdom.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="text-muted mt-2 d-flex flex-wrap justify-content-between gap-1" style="font-size: 11px;">
                <span>
                    <i class="bi bi-clock me-1"></i>Rekap otomatis ke WhatsApp setiap pukul <b>{{ sprintf('%02d:00', $settings['daily_recap_hour'] ?? 0) }} WIB</b> saat CD berhenti.
                </span>
                <span>
                    Mingguan = Min. Harian &times; 7 · Bulanan = Min. Harian &times; 30 · Estimasi gaji dari tarif per 1x macul.
                </span>
            </div>
        </div>
    </div>
</div>
