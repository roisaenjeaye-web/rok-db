@php
    $recap = $recapStats ?? [];
    $settings = $recap['settings'] ?? [];
    $periods = $recap['periods'] ?? [];
    $operators = $recap['operators'] ?? [];
    $totals = $recap['totals'] ?? [];
    $dailyByKd = $recap['daily_by_kd'] ?? [];
    $collapsible = !empty($recapCollapsible);
    $collapseId = $recapCollapseId ?? 'collapseOperatorRecapStats';
    $isAdminView = auth()->check() && auth()->user()->isAdmin();
@endphp

<div class="card shadow-sm border-0 mb-3" id="operatorRecapCard">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-bold text-dark">
                <i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Statistik & Target Pengerjaan Operator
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
                <a href="/admin#recapSettingsCard" class="btn btn-xs btn-outline-primary text-nowrap" title="Atur Target Harian/Mingguan/Bulanan & Rekap Jam 12 Malam">
                    <i class="bi bi-sliders me-1"></i>Atur Target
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

            @if(!empty($dailyByKd))
                <div class="d-flex flex-wrap align-items-center gap-1 mb-3 p-2 bg-light rounded border">
                    <span class="text-muted fw-bold me-1" style="font-size: 11px;"><i class="bi bi-geo-alt-fill text-primary me-1"></i>RINCIAN PER KD HARI INI:</span>
                    @foreach($dailyByKd as $kdNum => $kdCnt)
                        <span class="badge bg-white text-dark border">KD #{{ $kdNum }}: <b class="text-primary">{{ $kdCnt }}x</b></span>
                    @endforeach
                </div>
            @endif

            <!-- Statistik Detail Per Operator (Desktop Table) -->
            <div class="table-responsive d-none d-md-block border rounded">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">OPERATOR</th>
                            <th>1 HARI &amp; RINCIAN KD</th>
                            <th style="width: 170px;">TARGET HARIAN</th>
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
                                <td>
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 11.5px;">
                                        <span class="fw-semibold {{ $op['daily_achieved'] ? 'text-success' : 'text-dark' }}">
                                            {{ $op['daily_macul'] }} / {{ $op['daily_target'] }}x
                                        </span>
                                        <span class="badge {{ $op['daily_achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }}">
                                            {{ $op['daily_achieved'] ? 'Tercapai' : $op['daily_pct'] . '%' }}
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 5px;">
                                        <div class="progress-bar {{ $op['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ min(100, $op['daily_pct']) }}%;"></div>
                                    </div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="fw-semibold text-dark">{{ $op['weekly_macul'] }}</span>
                                    <span class="text-muted">/ {{ $op['weekly_target'] }}x</span>
                                    <div class="text-muted" style="font-size: 11px;">{{ $op['weekly_pct'] }}%</div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="fw-semibold text-dark">{{ $op['monthly_macul'] }}</span>
                                    <span class="text-muted">/ {{ $op['monthly_target'] }}x</span>
                                    <div class="text-muted" style="font-size: 11px;">{{ $op['monthly_pct'] }}%</div>
                                </td>
                                <td class="text-end pe-3 fw-bold text-success">{{ $op['alltime_macul'] }}x</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">Belum ada operator joki terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="d-md-none d-flex flex-column gap-2">
                @forelse($operators as $op)
                    <div class="border rounded p-2 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-dark">{{ $op['name'] }}</span>
                            <span class="badge {{ $op['daily_achieved'] ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }}">
                                Hari Ini: {{ $op['daily_macul'] }} / {{ $op['daily_target'] }}x ({{ $op['daily_pct'] }}%)
                            </span>
                        </div>
                        <div class="progress mb-2" style="height: 5px;">
                            <div class="progress-bar {{ $op['daily_achieved'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ min(100, $op['daily_pct']) }}%;"></div>
                        </div>
                        @if(!empty($op['daily_kds']))
                            <div class="d-flex flex-wrap gap-1 mb-1">
                                @foreach($op['daily_kds'] as $kdN => $kdC)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">KD #{{ $kdN }}: {{ $kdC }}x</span>
                                @endforeach
                            </div>
                        @endif
                        <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                            <span>Minggu: <b class="text-dark">{{ $op['weekly_macul'] }}/{{ $op['weekly_target'] }}x</b></span>
                            <span>Bulan: <b class="text-dark">{{ $op['monthly_macul'] }}/{{ $op['monthly_target'] }}x</b></span>
                            <span>All-Time: <b class="text-success">{{ $op['alltime_macul'] }}x</b></span>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-2 text-muted small">Belum ada operator terdaftar.</div>
                @endforelse
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top text-muted" style="font-size: 11.5px;">
                <span>
                    <i class="bi bi-moon-stars me-1 text-primary"></i>
                    Rekap WA Malam: <b>{{ !empty($settings['daily_recap_enabled']) ? 'AKTIF' : 'MATI' }}</b>
                    (Pukul {{ sprintf('%02d:00', $settings['daily_recap_hour'] ?? 0) }} WIB)
                    &middot; Target: {{ $settings['daily_target_macul'] ?? 10 }}x/hari, {{ $settings['weekly_target_macul'] ?? 70 }}x/minggu, {{ $settings['monthly_target_macul'] ?? 300 }}x/bulan
                </span>
                @if(!empty($settings['daily_recap_last_sent_at']))
                    <span>Rekap terakhir dikirim: <b>{{ $settings['daily_recap_last_sent_at'] }}</b></span>
                @endif
            </div>
        </div>
    </div>
</div>
