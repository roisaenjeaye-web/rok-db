@php
    $recap = $recapStats ?? [];
    $settings = $recap['settings'] ?? [];
    $periods = $recap['periods'] ?? [];
    $kdRecaps = $recap['kd_recaps'] ?? [];
    $operators = $recap['operators'] ?? [];
    $totals = $recap['totals'] ?? [];
    $collapsible = !empty($recapCollapsible);
    $collapseId = $recapCollapseId ?? 'collapseOperatorRecapStats';
    $uid = $collapseId . '_tabs';
    $isAdminView = auth()->check() && auth()->user()->isAdmin();
@endphp

<div class="card shadow-sm border-0 mb-3" id="operatorRecapCard">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-bold text-dark">
                <i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Statistik &amp; Target Pengerjaan per KD
            </span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                {{ $periods['day_label'] ?? date('d M Y') }}
            </span>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                Hari Ini: {{ $totals['daily_macul'] ?? 0 }}x / Target {{ $totals['daily_target_team'] ?? 0 }}x ({{ $totals['daily_pct'] ?? 0 }}%)
            </span>
            <span class="badge bg-secondary-subtle text-secondary border d-none d-sm-inline-block">
                Minggu: {{ $totals['weekly_macul'] ?? 0 }}x · Bulan: {{ $totals['monthly_macul'] ?? 0 }}x
            </span>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if($isAdminView)
                <a href="/admin#recapSettingsCard" class="btn btn-xs btn-outline-primary text-nowrap" title="Atur Target per KD & Rekap Jam 12 Malam">
                    <i class="bi bi-sliders me-1"></i>Atur Target KD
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
            <!-- 4 KPI Ringkas: 1 Hari, Mingguan, Bulanan, Total DB -->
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
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold" style="font-size: 11px;">MINGGU INI</span>
                            <span class="badge bg-info-subtle text-info border border-info-subtle">{{ $totals['weekly_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['weekly_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['weekly_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="progress mt-1" style="height: 5px;">
                            <div class="progress-bar bg-info" style="width: {{ min(100, $totals['weekly_pct'] ?? 0) }}%;"></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold" style="font-size: 11px;">BULAN INI</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $totals['monthly_pct'] ?? 0 }}%</span>
                        </div>
                        <div class="fs-5 fw-bold text-dark mt-1">
                            {{ $totals['monthly_macul'] ?? 0 }}x <span class="text-muted fw-normal" style="font-size: 12px;">/ {{ $totals['monthly_target_team'] ?? 0 }}x</span>
                        </div>
                        <div class="progress mt-1" style="height: 5px;">
                            <div class="progress-bar bg-success" style="width: {{ min(100, $totals['monthly_pct'] ?? 0) }}%;"></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="bg-light p-2 px-3 rounded border h-100 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted fw-bold" style="font-size: 11px;">AKUMULASI DB</span>
                            <span class="badge bg-secondary-subtle text-secondary border">All-Time</span>
                        </div>
                        <div class="fs-5 fw-bold text-success mt-1">{{ $totals['alltime_macul'] ?? 0 }}x</div>
                        <div class="text-muted" style="font-size: 11px;">Total macul KD tercatat</div>
                    </div>
                </div>
            </div>

            <!-- Nav Tabs: Per KD (Target Beda per KD) & Per Operator -->
            <ul class="nav nav-pills nav-sm mb-2 gap-1" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active py-1 px-3 small fw-semibold" data-bs-toggle="pill" data-bs-target="#{{ $uid }}_kd" type="button" role="tab">
                        <i class="bi bi-geo-alt-fill me-1"></i>Per KD (Target Masing-Masing)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-1 px-3 small fw-semibold" data-bs-toggle="pill" data-bs-target="#{{ $uid }}_op" type="button" role="tab">
                        <i class="bi bi-people-fill me-1"></i>Per Operator ({{ count($operators) }})
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: REKAP PER KD -->
                <div class="tab-pane fade show active" id="{{ $uid }}_kd" role="tabpanel">
                    <div class="table-responsive d-none d-md-block border rounded">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">KINGDOM</th>
                                    <th>1 HARI &amp; OPERATOR</th>
                                    <th style="width: 175px;">TARGET HARIAN KD</th>
                                    <th class="text-center">MINGGUAN</th>
                                    <th class="text-center">BULANAN</th>
                                    <th class="text-end pe-3">TOTAL DB</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($kdRecaps as $k)
                                    <tr class="{{ $k['is_muted'] ? 'opacity-75' : '' }}">
                                        <td class="ps-3 text-nowrap">
                                            <span class="fw-bold text-dark">KD #{{ $k['kd_number'] }}</span>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">{{ $k['cooldown_hours'] }}j</span>
                                            @if($k['is_muted'])
                                                <span class="badge bg-dark text-warning ms-1"><i class="bi bi-moon-stars-fill me-1"></i>Tidur</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap align-items-center gap-1">
                                                <span class="fw-bold text-primary me-1">{{ $k['daily_macul'] }}x</span>
                                                @if(!empty($k['daily_by_operator']))
                                                    @foreach($k['daily_by_operator'] as $opN => $opC)
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $opN }}: {{ $opC }}x</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted fst-italic" style="font-size: 11.5px;">0x hari ini</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            @if($k['daily_target'] > 0)
                                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 11.5px;">
                                                    <span class="fw-semibold {{ $k['daily_achieved'] ? 'text-success' : 'text-dark' }}">
                                                        {{ $k['daily_macul'] }} / {{ $k['daily_target'] }}x
                                                    </span>
                                                    <span class="badge {{ $k['daily_achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }}">
                                                        {{ $k['daily_achieved'] ? 'Tercapai' : $k['daily_pct'] . '%' }}
                                                    </span>
                                                </div>
                                                <div class="progress" style="height: 5px;">
                                                    <div class="progress-bar {{ $k['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ min(100, $k['daily_pct']) }}%;"></div>
                                                </div>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border">Target 0 (Off/Tidur)</span>
                                            @endif
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <span class="fw-semibold text-dark">{{ $k['weekly_macul'] }}</span>
                                            <span class="text-muted">/ {{ $k['weekly_target'] }}x</span>
                                            @if($k['weekly_target'] > 0)
                                                <div class="text-muted" style="font-size: 11px;">{{ $k['weekly_pct'] }}%</div>
                                            @endif
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <span class="fw-semibold text-dark">{{ $k['monthly_macul'] }}</span>
                                            <span class="text-muted">/ {{ $k['monthly_target'] }}x</span>
                                            @if($k['monthly_target'] > 0)
                                                <div class="text-muted" style="font-size: 11px;">{{ $k['monthly_pct'] }}%</div>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 fw-bold text-success">{{ $k['alltime_macul'] }}x</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-3 text-muted">Belum ada data Kingdom.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Per KD Cards -->
                    <div class="d-md-none d-flex flex-column gap-2">
                        @forelse($kdRecaps as $k)
                            <div class="border rounded p-2 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div>
                                        <span class="fw-bold text-dark">KD #{{ $k['kd_number'] }}</span>
                                        @if($k['is_muted'])
                                            <span class="badge bg-dark text-warning ms-1">Tidur</span>
                                        @endif
                                    </div>
                                    @if($k['daily_target'] > 0)
                                        <span class="badge {{ $k['daily_achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }}">
                                            1 Hari: {{ $k['daily_macul'] }} / {{ $k['daily_target'] }}x ({{ $k['daily_pct'] }}%)
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border">Target 0</span>
                                    @endif
                                </div>
                                @if($k['daily_target'] > 0)
                                    <div class="progress mb-2" style="height: 5px;">
                                        <div class="progress-bar {{ $k['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ min(100, $k['daily_pct']) }}%;"></div>
                                    </div>
                                @endif
                                @if(!empty($k['daily_by_operator']))
                                    <div class="d-flex flex-wrap gap-1 mb-1">
                                        @foreach($k['daily_by_operator'] as $opN => $opC)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $opN }}: {{ $opC }}x</span>
                                        @endforeach
                                    </div>
                                @endif
                                <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                                    <span>Minggu: <b class="text-dark">{{ $k['weekly_macul'] }}/{{ $k['weekly_target'] }}x</b></span>
                                    <span>Bulan: <b class="text-dark">{{ $k['monthly_macul'] }}/{{ $k['monthly_target'] }}x</b></span>
                                    <span>All-Time: <b class="text-success">{{ $k['alltime_macul'] }}x</b></span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-2 text-muted small">Belum ada data Kingdom.</div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 2: REKAP PER OPERATOR -->
                <div class="tab-pane fade" id="{{ $uid }}_op" role="tabpanel">
                    <div class="table-responsive border rounded">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">OPERATOR</th>
                                    <th>1 HARI &amp; RINCIAN KD</th>
                                    <th class="text-center">MINGGUAN</th>
                                    <th class="text-center">BULANAN</th>
                                    <th class="text-end pe-3">TOTAL DB</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($operators as $op)
                                    <tr>
                                        <td class="ps-3 fw-bold text-dark">{{ $op['name'] }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap align-items-center gap-1">
                                                <span class="fw-bold text-primary me-1">{{ $op['daily_macul'] }}x</span>
                                                @if(!empty($op['daily_kds']))
                                                    @foreach($op['daily_kds'] as $kdN => $kdC)
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">KD #{{ $kdN }}: {{ $kdC }}x</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted fst-italic" style="font-size: 11.5px;">Belum ada panen hari ini</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center fw-semibold text-dark">{{ $op['weekly_macul'] }}x</td>
                                        <td class="text-center fw-semibold text-dark">{{ $op['monthly_macul'] }}x</td>
                                        <td class="text-end pe-3 fw-bold text-success">{{ $op['alltime_macul'] }}x</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-3 text-muted">Belum ada operator terdaftar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top text-muted" style="font-size: 11.5px;">
                <span>
                    <i class="bi bi-moon-stars me-1 text-primary"></i>
                    Rekap WA Malam: <b>{{ !empty($settings['daily_recap_enabled']) ? 'AKTIF' : 'MATI' }}</b>
                    (Pukul {{ sprintf('%02d:00', $settings['daily_recap_hour'] ?? 0) }} WIB)
                    &middot; Default Target: {{ $settings['daily_target_macul'] ?? 6 }}x/hari (per KD bisa diatur berbeda)
                </span>
                @if(!empty($settings['daily_recap_last_sent_at']))
                    <span>Rekap terakhir dikirim: <b>{{ $settings['daily_recap_last_sent_at'] }}</b></span>
                @endif
            </div>
        </div>
    </div>
</div>
