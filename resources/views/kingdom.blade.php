<!DOCTYPE html>
<html lang="id" data-theme="light" data-bs-theme="light" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Stok & Gaji Joki - RoK Joki Admin</title>
    <!-- Bootstrap 5 & Icons -->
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
        .card { border: none; border-radius: 10px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); margin-bottom: 20px; }
        .card-header { background-color: #fff; border-bottom: 1px solid #edf2f9; font-weight: 600; border-radius: 10px 10px 0 0 !important; padding: 15px 20px; }
    </style>
    <link rel="stylesheet" href="/css/soft-theme.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261229v3">
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v6">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m3">
<script>try{if(localStorage.getItem("rois_sidebar_collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
    @include('partials.rok-studio-head')
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<!-- Sidebar Menu -->
@include('partials.rok-sidebar', ['activeNav' => 'stok', 'pageTitle' => 'Stok Kingdom'])

<!-- Main Content -->
@php $isAdmin = $isAdmin ?? false; @endphp
<div class="content">
    @php
        $totalFood = (float) $kingdoms->sum('food');
        $totalWood = (float) $kingdoms->sum('wood');
        $totalStone = (float) $kingdoms->sum('stone');
        $totalGold = (float) $kingdoms->sum('gold');
        $totalRssM = $totalFood + $totalWood + $totalStone + $totalGold;
        $stockedKds = $kingdoms->filter(fn($k) => ((float)$k->food + (float)$k->wood + (float)$k->stone + (float)$k->gold) > 0)->count();
        $kdReadyRatio = $kingdoms->count() > 0 ? round(($stockedKds / $kingdoms->count()) * 100, 1) : 0;
        $revNum = (float) ($totalOrderRevenue ?? 0);
        $profitMargin = $revNum > 0 ? max(0, min(100, round((($netProfit ?? 0) / $revNum) * 100, 1))) : 0;
        $topoPayload = [
            'kingdoms' => $kingdoms->map(fn($k) => ['kd' => $k->kd_number, 'rss' => round((float)$k->food + (float)$k->wood + (float)$k->stone + (float)$k->gold, 1)])->values(),
            'pendingOrders' => (int) ($totalPendingOrders ?? 0),
            'totalFarm' => (int) ($totalOverallFarm ?? 0),
        ];
    @endphp

    {{-- MODULE 00: CORNER-BRACKET QUICK COMMAND & KD FINDER --}}
    <section class="rt-cmd-frame" aria-label="Perintah Cepat RoK Joki">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="rt-num-badge">00</span>
                <span class="rs-mono fw-bold" style="font-size:12px;color:var(--rs-ink);">Cari nomor KD, hitung pajak 19%, atau lompat ke jadwal panen dalam 1 detik.</span>
            </div>
            <span class="rt-live-tag">TREASURY LIVE</span>
        </div>

        <form id="rokQuickCmdForm" class="rt-prompt-row" data-no-lock>
            <div class="rt-prompt-input-wrap">
                <span class="rs-mono fw-bold" style="font-size:12px;color:var(--rs-signal);">&gt;</span>
                <input id="rokQuickCmdInput" type="text" placeholder="Ketik nomor KD (mis. 3452) atau tujuan: kalkulator, jadwal, akun, riwayat…" autocomplete="off">
            </div>
            <button type="submit" class="rt-cta-pill flex-shrink-0">→ Buka</button>
        </form>

        <div class="rt-dollar-chips">
            <a href="/kalkulator" class="rt-dollar-chip"><span class="sym">$</span> kalkulator pajak 19%</a>
            <a href="/jadwal" class="rt-dollar-chip"><span class="sym">$</span> super bulk panen</a>
            <a href="/riwayat" class="rt-dollar-chip"><span class="sym">$</span> riwayat order fifo</a>
            <a href="/akun" class="rt-dollar-chip"><span class="sym">$</span> kelola akun &amp; char</a>
            @if($isAdmin)
                <a href="/admin#paydayBox" class="rt-dollar-chip"><span class="sym">$</span> payday &amp; panel admin</a>
            @endif
            <button type="button" class="rt-dollar-chip btn-satset-refresh"><span class="sym">$</span> refresh data</button>
        </div>
    </section>

    {{-- ROK TREASURY EDITORIAL TELEMETRY ENGINE --}}
    <section class="rt-engine-shell" aria-label="RoK Treasury Telemetry Engine">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="rt-engine-banner">
                    <span style="font-size:10px;font-weight:700;letter-spacing:0.06em;">ROK TREASURY ENGINE</span>
                    <span style="font-size:9.5px;opacity:0.82;">LIVE VAULT &amp; OPERATIONS</span>
                </div>
                <div>
                    <h1 class="rt-heading m-0 fw-bold" style="font-size:20px;color:var(--rs-ink);">Setiap Kingdom &amp; stok, terpantau.</h1>
                    <p class="m-0" style="font-size:12px;color:var(--rs-muted);">Sinkronisasi real-time cadangan Food/Wood/Stone/Gold, order FIFO, dan log macul operator.</p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="rs-mono d-inline-flex align-items-center gap-2 rounded-pill border px-3 py-1" style="font-size:11px;font-weight:600;background:var(--rs-surface-1);color:var(--rs-ink);">
                    <span style="width:7px;height:7px;border-radius:50%;background:var(--rs-ok);"></span>
                    <span>SYNC</span>
                    <span style="opacity:.35;">·</span>
                    <span data-wib-clock>--:-- WIB</span>
                </span>
            </div>
        </div>

        {{-- 6-KPI TOP-ACCENTED STRIP (100% REAL DB DATA) --}}
        <div class="rt-kpi-grid mb-3">
            <a href="/riwayat" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#1d4ed8;"></span>
                <div class="rt-kpi-label">OMZET LUNAS</div>
                <div class="rt-kpi-val">Rp {{ number_format($totalOrderRevenue ?? 0, 0, ',', '.') }}</div>
                <div class="rt-kpi-sub">{{ $totalPendingOrders ?? 0 }} order pending</div>
            </a>

            <a href="/riwayat" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:{{ ($netProfit ?? 0) >= 0 ? '#059669' : '#e11d48' }};"></span>
                <div class="rt-kpi-label">PROFIT BERSIH</div>
                <div class="rt-kpi-val" style="color:{{ ($netProfit ?? 0) >= 0 ? 'var(--rs-ok)' : 'var(--rs-danger)' }};">Rp {{ number_format($netProfit ?? 0, 0, ',', '.') }}</div>
                <div class="rt-kpi-sub">margin {{ number_format($profitMargin, 1) }}%</div>
            </a>

            <a href="#resumeGajiBox" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#0284c7;"></span>
                <div class="rt-kpi-label">TOTAL GAJI</div>
                <div class="rt-kpi-val">Rp {{ number_format($totalOverallSalary ?? 0, 0, ',', '.') }}</div>
                <div class="rt-kpi-sub">{{ count($resumeJoki) }} operator joki</div>
            </a>

            <a href="#tabelStokKingdom" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#1d4ed8;"></span>
                <div class="rt-kpi-label">KINGDOM AKTIF</div>
                <div class="rt-kpi-val">{{ $kingdoms->count() }} KD</div>
                <div class="rt-kpi-sub">{{ $stockedKds }} KD berstok</div>
            </a>

            <a href="/jadwal" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#10b981;"></span>
                <div class="rt-kpi-label">TOTAL PANEN DB</div>
                <div class="rt-kpi-val">{{ $totalOverallFarm }}x</div>
                <div class="rt-kpi-sub">akumulasi macul</div>
            </a>

            <a href="#tabelStokKingdom" class="rt-kpi-tile">
                <span class="rt-kpi-cap" style="background:#d97706;"></span>
                <div class="rt-kpi-label">CADANGAN RSS</div>
                <div class="rt-kpi-val">{{ number_format($totalRssM, 1) }}M</div>
                <div class="rt-kpi-sub">F/W/S/G gabungan</div>
            </a>
        </div>

        {{-- ROW 1: PANEL 01 (LIVE VAULT TOPOLOGY) + PANEL 02 ($ tail -f OPS FEED) --}}
        <div class="rt-panel-grid is-top mb-3">
            <div class="rt-panel">
                <div class="rt-panel-head">
                    <div class="d-flex align-items-center gap-2" style="min-width:0;">
                        <span class="rt-num-badge is-soft">01</span>
                        <span class="rs-mono fw-bold" style="font-size:11px;color:var(--rs-ink);">VAULT TOPOLOGY</span>
                        <span class="d-none d-sm-inline text-truncate" style="font-size:11px;color:var(--rs-muted);">peta modul &amp; stok kingdom · klik node</span>
                    </div>
                    <span class="rt-live-tag">LIVE</span>
                </div>
                <div class="rt-topo-stage">
                    <canvas id="rokVaultTopology" data-topo-config='@json($topoPayload)' aria-label="Peta interaktif Kingdom dan modul RoK Joki"></canvas>
                    <div class="rt-topo-legend" aria-hidden="true">
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#1d4ed8;"></i>kingdoms/</span><strong>{{ $kingdoms->count() }} KD</strong></div>
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#059669;"></i>panen/</span><strong>{{ $totalOverallFarm }}x</strong></div>
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#0284c7;"></i>pajak-19%/</span><strong>Calc</strong></div>
                        <div class="rt-topo-legend-row"><span><i class="rt-topo-dot" style="background:#d97706;"></i>orders/</span><strong>{{ $totalPendingOrders ?? 0 }} pend</strong></div>
                    </div>
                    <div id="rokTopoStats" class="rt-topo-footer">kds {{ $kingdoms->count() }} · sync live</div>
                </div>
            </div>

            <div class="rt-panel">
                <div class="rt-panel-head">
                    <div class="d-flex align-items-center gap-2" style="min-width:0;">
                        <span class="rt-num-badge is-soft">02</span>
                        <span class="rs-mono fw-bold" style="font-size:11px;color:var(--rs-ink);">OPERATIONS LOG</span>
                        <span class="d-none d-sm-inline text-truncate" style="font-size:11px;color:var(--rs-muted);">gaji, operator &amp; stok KD</span>
                    </div>
                    <a href="/riwayat" class="rs-mono text-decoration-none fw-semibold" style="font-size:10.5px;color:var(--rs-signal);">Riwayat →</a>
                </div>
                <div class="rt-terminal" role="log">
                    <div class="rt-term-cmd">$ tail -f /var/log/rok-treasury.log</div>
                    @foreach($resumeJoki as $op)
                        <div class="rt-log-line">
                            <span class="rt-log-ts">OP</span>
                            <span class="rt-log-code is-ok">FARM</span>
                            <span class="rt-log-msg">{{ $op['name'] }} · {{ $op['total_farm'] }}x macul · {{ count($op['kd_breakdown']) }} KD</span>
                            <span class="rt-log-lat">Rp {{ number_format($op['total_salary'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    @foreach($salaries->take(6) as $sal)
                        <div class="rt-log-line">
                            <span class="rt-log-ts">{{ $sal->date ? $sal->date->format('d/m') : $sal->created_at->format('d/m') }}</span>
                            <span class="rt-log-code is-info">PAY</span>
                            <span class="rt-log-msg">{{ $sal->worker_name }} · {{ $sal->notes ?: 'Gaji joki' }}</span>
                            <span class="rt-log-lat">Rp {{ number_format($sal->amount, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    @foreach($kingdoms->take(6) as $kItem)
                        @php $kSum = (float)$kItem->food + (float)$kItem->wood + (float)$kItem->stone + (float)$kItem->gold; @endphp
                        <div class="rt-log-line">
                            <span class="rt-log-ts">KD</span>
                            <span class="rt-log-code {{ $kSum > 0 ? 'is-ok' : 'is-warn' }}">#{{ $kItem->kd_number }}</span>
                            <span class="rt-log-msg">F:{{ number_format((float)$kItem->food,1) }} W:{{ number_format((float)$kItem->wood,1) }} S:{{ number_format((float)$kItem->stone,1) }} G:{{ number_format((float)$kItem->gold,1) }}</span>
                            <span class="rt-log-lat">{{ number_format($kSum, 1) }}M</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ROW 2: PANEL 03 (PRECISION GAUGES) + PANEL 04 (RSS TREASURY BREAKDOWN) --}}
        <div class="rt-panel-grid is-bottom">
            <div class="rt-panel">
                <div class="rt-panel-head">
                    <div class="d-flex align-items-center gap-2">
                        <span class="rt-num-badge is-soft">03</span>
                        <span class="rs-mono fw-bold" style="font-size:11px;color:var(--rs-ink);">TREASURY GAUGES</span>
                    </div>
                    <span class="rt-live-tag">ACTIVE</span>
                </div>
                <div class="rt-gauge-wrap">
                    <canvas id="rokMarginGauge" class="rt-gauge-canvas" data-init="{{ $profitMargin }}" aria-label="Meteran Profit Margin"></canvas>
                    <canvas id="rokStockGauge" class="rt-gauge-canvas" data-init="{{ $kdReadyRatio }}" aria-label="Meteran Kesiapan Stok Kingdom"></canvas>
                </div>
            </div>

            <div class="rt-panel">
                <div class="rt-panel-head">
                    <div class="d-flex align-items-center gap-2">
                        <span class="rt-num-badge is-soft">04</span>
                        <span class="rs-mono fw-bold" style="font-size:11px;color:var(--rs-ink);">RESOURCE BREAKDOWN (M)</span>
                    </div>
                    <a href="/kalkulator" class="rs-mono text-decoration-none fw-semibold" style="font-size:10.5px;color:var(--rs-signal);">Kalkulator 19% →</a>
                </div>
                <div class="p-3">
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <div class="rounded-3 border p-3 text-center" style="background:var(--rs-surface-2);">
                                <div class="rs-mono text-uppercase" style="font-size:10px;color:var(--rs-subtle);">FOOD</div>
                                <div class="rt-heading fw-bold mt-1 rois-num" style="font-size:20px;color:#059669;">{{ number_format($totalFood, 1) }}M</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="rounded-3 border p-3 text-center" style="background:var(--rs-surface-2);">
                                <div class="rs-mono text-uppercase" style="font-size:10px;color:var(--rs-subtle);">WOOD</div>
                                <div class="rt-heading fw-bold mt-1 rois-num" style="font-size:20px;color:#0284c7;">{{ number_format($totalWood, 1) }}M</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="rounded-3 border p-3 text-center" style="background:var(--rs-surface-2);">
                                <div class="rs-mono text-uppercase" style="font-size:10px;color:var(--rs-subtle);">STONE</div>
                                <div class="rt-heading fw-bold mt-1 rois-num" style="font-size:20px;color:#64748b;">{{ number_format($totalStone, 1) }}M</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="rounded-3 border p-3 text-center" style="background:var(--rs-surface-2);">
                                <div class="rs-mono text-uppercase" style="font-size:10px;color:var(--rs-subtle);">GOLD</div>
                                <div class="rt-heading fw-bold mt-1 rois-num" style="font-size:20px;color:#d97706;">{{ number_format($totalGold, 1) }}M</div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top" style="font-size:11.5px;color:var(--rs-muted);">
                        <span>Total cadangan siap hitung pajak 19% di Trading Post.</span>
                        <span class="rs-mono fw-bold" style="color:var(--rs-ink);">{{ number_format($totalRssM, 1) }}M RSS</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Card 1: Resume Gaji & Log Macul Joki (Simple List) -->
    <div id="resumeGajiBox" class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center py-3 gap-2 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-dark"><i class="bi bi-wallet2 text-success me-2"></i>Resume Gaji & Log Macul Joki</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                    Total Macul: {{ $totalOverallFarm }}x
                </span>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($isAdmin)
                <a href="/admin#paydayBox" class="btn btn-sm btn-outline-primary fw-semibold" title="Tutup Buku & Catat Gaji Otomatis dari Rekap">
                    <i class="bi bi-cash-stack me-1"></i>Payday Otomatis
                </a>
                <button type="button" class="btn btn-sm btn-success fw-bold px-3" data-bs-toggle="modal" data-bs-target="#modalTambahGaji">
                    <i class="bi bi-plus-circle me-1"></i> Input Gaji Manual
                </button>
                @else
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1" style="font-size: 11px;" title="Fitur ini hanya untuk Admin">
                    <i class="bi bi-lock-fill me-1"></i> Input Gaji (Admin Only)
                </span>
                @endif
            </div>
        </div>

        <div class="card-body p-3">
            <!-- List Simpel per User/Joki -->
            <div class="d-flex flex-column gap-2 mb-3">
                @forelse($resumeJoki as $joki)
                    <div class="p-3 bg-light rounded border d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-xs" style="width: 42px; height: 42px; font-size: 16px;">
                                {{ strtoupper(substr($joki['name'], 0, 1)) }}
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold fs-6 text-dark">{{ $joki['name'] }}</span>
                                    <span class="badge bg-primary-subtle text-primary border px-2">
                                        <i class="bi bi-hammer me-1"></i>{{ $joki['total_farm'] }}x Macul
                                    </span>
                                </div>
                                <div class="text-muted small mt-1">
                                    @if(count($joki['kd_breakdown']) > 0)
                                        <span class="text-secondary fw-semibold">Rincian KD:</span>
                                        @foreach($joki['kd_breakdown'] as $kdStat)
                                            <span class="badge bg-white text-dark border me-1">
                                                KD #{{ $kdStat['kd_number'] }}: <b class="text-primary">{{ $kdStat['count'] }}x</b>
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="text-muted fst-italic" style="font-size: 11px;">Belum ada riwayat macul di KD manapun</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <div class="text-muted small" style="font-size: 11px;">Total Gaji Terinput</div>
                            <div class="fs-5 fw-bold text-success">
                                Rp {{ number_format($joki['total_salary'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-muted small">
                        <i class="bi bi-people display-6 d-block mb-1 text-secondary opacity-50"></i>
                        Belum ada operator joki yang terdaftar. (Akun Admin tidak dimasukkan sebagai joki)
                    </div>
                @endforelse
            </div>

            <!-- Tabel Riwayat Catatan Gaji (Bisa Edit & Delete) -->
            <div class="border rounded bg-white p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark small">
                        <i class="bi bi-journal-text text-primary me-1"></i> Riwayat Input Gaji (Bisa Edit & Hapus)
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary border">{{ $salaries->count() }} Data</span>
                </div>

                @if($salaries->count() > 0)
                    <!-- Desktop Table View -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                            <thead class="table-light">
                                <tr>
                                    <th>TANGGAL</th>
                                    <th>OPERATOR JOKI</th>
                                    <th>KETERANGAN</th>
                                    <th class="text-end">JUMLAH GAJI</th>
                                    <th class="text-center" style="width: 100px;">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($salaries as $sal)
                                    <tr>
                                        <td>{{ $sal->date ? $sal->date->format('d M Y') : $sal->created_at->format('d M Y') }}</td>
                                        <td><b class="text-primary">{{ $sal->worker_name }}</b></td>
                                        <td>{{ $sal->notes ?: '-' }}</td>
                                        <td class="text-end fw-bold text-success">Rp {{ number_format($sal->amount, 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <div class="d-flex gap-1 justify-content-center">
                                                @if($isAdmin)
                                                <button type="button" class="btn btn-xs btn-outline-warning text-dark px-2" data-bs-toggle="modal" data-bs-target="#modalEditGaji{{ $sal->id }}" title="Edit Gaji">
                                                    <i class="bi bi-pencil-fill"></i>
                                                </button>
                                                <form action="/gaji/{{ $sal->id }}/hapus" method="POST" class="m-0 d-inline" onsubmit="return confirm('Hapus catatan gaji ini?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-xs btn-outline-danger px-2" title="Hapus Gaji">
                                                        <i class="bi bi-trash-fill"></i>
                                                    </button>
                                                </form>
                                                @else
                                                <span class="text-muted" style="font-size: 11px;" title="Hanya Admin yang bisa edit/hapus gaji">
                                                    <i class="bi bi-lock-fill"></i>
                                                </span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View (HP-Friendly) -->
                    <div class="d-md-none">
                        @foreach($salaries as $sal)
                            <div class="border rounded-3 p-2 mb-2 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-primary" style="font-size: 13px;">{{ $sal->worker_name }}</span>
                                    <span class="fw-bold text-success" style="font-size: 13px;">Rp {{ number_format($sal->amount, 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center text-muted" style="font-size: 11px;">
                                    <span><i class="bi bi-calendar3 me-1"></i>{{ $sal->date ? $sal->date->format('d M Y') : $sal->created_at->format('d M Y') }}</span>
                                    <span>{{ $sal->notes ?: '-' }}</span>
                                </div>
                                @if($isAdmin)
                                <div class="d-flex gap-1 justify-content-end pt-2 border-top mt-2">
                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark px-2" data-bs-toggle="modal" data-bs-target="#modalEditGaji{{ $sal->id }}" title="Edit Gaji">
                                        <i class="bi bi-pencil-fill me-1"></i> Edit
                                    </button>
                                    <form action="/gaji/{{ $sal->id }}/hapus" method="POST" class="m-0 d-inline" onsubmit="return confirm('Hapus catatan gaji ini?');">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-danger px-2" title="Hapus Gaji">
                                            <i class="bi bi-trash-fill me-1"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <!-- Modal Edit Gaji (Satu untuk Setiap Baris) -->
                    @foreach($salaries as $sal)
                        <div class="modal fade" id="modalEditGaji{{ $sal->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form action="/gaji/{{ $sal->id }}/update" method="POST">
                                        @csrf
                                        <div class="modal-header">
                                            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-warning me-1"></i> Edit Catatan Gaji</h6>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body p-3">
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-bold">PILIH OPERATOR JOKI</label>
                                                <select class="form-select" name="worker_name" required>
                                                    @forelse($allWorkers as $w)
                                                        <option value="{{ $w }}" {{ $sal->worker_name == $w ? 'selected' : '' }}>{{ $w }}</option>
                                                    @empty
                                                        <option value="{{ $sal->worker_name }}" selected>{{ $sal->worker_name }}</option>
                                                    @endforelse
                                                    @if(!in_array($sal->worker_name, $allWorkers) && !empty($sal->worker_name))
                                                        <option value="{{ $sal->worker_name }}" selected>{{ $sal->worker_name }}</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-bold">NOMINAL GAJI (RP)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light">Rp</span>
                                                    <input type="number" class="form-control" name="amount" value="{{ (int)$sal->amount }}" required min="0">
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-bold">KETERANGAN / CATATAN (OPSIONAL)</label>
                                                <input type="text" class="form-control" name="notes" value="{{ $sal->notes }}" placeholder="Misal: Gaji Pokok, Bonus, dll">
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label text-muted small fw-bold">TANGGAL</label>
                                                <input type="date" class="form-control" name="date" value="{{ $sal->date ? $sal->date->format('Y-m-d') : $sal->created_at->format('Y-m-d') }}">
                                            </div>
                                        </div>
                                        <div class="modal-footer p-2">
                                            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-sm btn-warning fw-bold text-dark"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="text-center py-3 text-muted small">
                        Belum ada catatan input gaji. Klik tombol <b>"Input Gaji Manual"</b> di atas untuk menambahkan.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Statistik Harian, Mingguan, Bulanan & Target Operator -->
    @include('partials.operator-recap-card', ['recapStats' => $recapStats, 'recapCollapsible' => false])

    <!-- Row: Database Stok Farm (Auto Sinkron dari Akun & Char) -->
    <div class="row">
        <!-- Kolom Kanan (Di HP Tampil Pertama): Tabel & Card Data Stok Kingdom -->
        <div class="col-xl-8 col-lg-7 order-1 order-lg-2 mb-3 mb-lg-0">
            <div class="card shadow-sm">
                <div class="card-header bg-white text-dark d-flex justify-content-between align-items-center py-3">
                    <span class="fw-bold"><i class="bi bi-table text-primary me-2"></i>Database Stok Farm</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-check-circle me-1"></i>{{ $kingdoms->count() }} KD Terdaftar
                    </span>
                </div>
                <div class="card-body p-0">
                    <!-- Desktop Table -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle m-0">
                            <thead class="table-light text-muted small">
                                <tr>
                                    <th class="ps-4">KINGDOM</th>
                                    <th>JEDA MACUL</th>
                                    <th>FOOD</th>
                                    <th>WOOD</th>
                                    <th>STONE</th>
                                    <th>GOLD</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="border-top-0">
                                @forelse ($kingdoms as $kd)
                                <tr>
                                    <td class="ps-4">
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1" style="font-size: 12px;">#{{ $kd->kd_number }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold">
                                            <i class="bi bi-clock-history me-1"></i>{{ $kd->cooldown_hours ?? 4 }} Jam
                                        </span>
                                    </td>
                                    <td class="fw-medium text-success">{{ $kd->food }}M</td>
                                    <td class="fw-medium text-success">{{ $kd->wood }}M</td>
                                    <td class="fw-medium text-secondary">{{ $kd->stone }}M</td>
                                    <td class="fw-medium text-warning">{{ $kd->gold }}M</td>
                                    <td class="text-center">
                                        <div class="d-flex gap-2 justify-content-center">
                                            <a href="/stok/{{ $kd->id }}/edit" class="btn btn-sm btn-outline-warning text-dark" title="Edit Stok & Jeda"><i class="bi bi-pencil-fill"></i></a>
                                            <form action="/stok/{{ $kd->id }}/hapus" method="POST" data-confirm="Hapus KD #{{ $kd->kd_number }} beserta stoknya?">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash-fill"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i> Belum ada data Kingdom.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card List (Super Clean & Satset di Layar HP) -->
                    <div class="d-md-none p-2">
                        @forelse ($kingdoms as $kd)
                            <div class="border rounded-3 p-3 mb-2 bg-white shadow-xs">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary text-white px-2 py-1" style="font-size: 12px;">KD #{{ $kd->kd_number }}</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold" style="font-size: 11px;">
                                            <i class="bi bi-clock-history me-1"></i>{{ $kd->cooldown_hours ?? 4 }} Jam
                                        </span>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <a href="/stok/{{ $kd->id }}/edit" class="btn btn-sm btn-outline-warning text-dark py-1 px-2" title="Edit Stok & Jeda">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <form action="/stok/{{ $kd->id }}/hapus" method="POST" class="m-0" data-confirm="Hapus KD #{{ $kd->kd_number }} beserta stoknya?">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <div class="row g-1 text-center" style="font-size: 12px;">
                                    <div class="col-3">
                                        <div class="bg-light p-1 rounded border">
                                            <div class="text-muted" style="font-size: 11px;">🌽 Food</div>
                                            <div class="fw-bold text-success">{{ $kd->food }}M</div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="bg-light p-1 rounded border">
                                            <div class="text-muted" style="font-size: 11px;">🪵 Wood</div>
                                            <div class="fw-bold text-success">{{ $kd->wood }}M</div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="bg-light p-1 rounded border">
                                            <div class="text-muted" style="font-size: 11px;">🪨 Stone</div>
                                            <div class="fw-bold text-secondary">{{ $kd->stone }}M</div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <div class="bg-light p-1 rounded border">
                                            <div class="text-muted" style="font-size: 11px;">🪙 Gold</div>
                                            <div class="fw-bold text-warning">{{ $kd->gold }}M</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                <i class="bi bi-inbox fs-2 d-block mb-1 text-secondary opacity-50"></i> Belum ada data Kingdom.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kiri (Di HP Tampil Kedua): Form Tambah / Update KD Manual (Opsional) -->
        <div class="col-xl-4 col-lg-5 order-2 order-lg-1">
            <div class="card shadow-sm">
                <div class="card-header text-primary d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-plus-circle me-1"></i> Input / Tambah KD Manual</span>
                    <span class="badge bg-light text-muted border">Opsional</span>
                </div>
                <div class="card-body p-3 p-md-4">
                    <div class="alert alert-info border-0 p-2 mb-3 small" style="font-size: 11px;">
                        <i class="bi bi-info-circle-fill me-1"></i> <b>Info:</b> Semua KD dari Database Akun otomatis tampil di daftar tanpa perlu input manual. Gunakan form ini hanya jika ingin menambah KD baru secara manual.
                    </div>
                    <form action="/stok/tambah" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">NOMOR KD</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">#</span>
                                <input type="number" class="form-control" name="kd_number" required placeholder="Contoh: 3124">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">⏱️ WAKTU JEDA MACUL (JAM)</label>
                            <div class="input-group">
                                <input type="number" step="0.5" min="0.5" max="48" class="form-control" name="cooldown_hours" value="4.0" placeholder="4.0">
                                <span class="input-group-text">Jam Sekali</span>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🌽 FOOD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="food" value="0" aria-label="Food (M)">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪵 WOOD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="wood" value="0" aria-label="Wood (M)">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪨 STONE (M)</label>
                                <input type="number" step="0.1" class="form-control" name="stone" value="0" aria-label="Stone (M)">
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪙 GOLD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="gold" value="0" aria-label="Gold (M)">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="bi bi-save me-2"></i>Simpan Stok</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Gaji Manual -->
<div class="modal fade" id="modalTambahGaji" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="/gaji/simpan" method="POST">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle text-success me-1"></i> Input Catatan Gaji Joki</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">PILIH OPERATOR JOKI</label>
                        <select class="form-select" name="worker_name" required>
                            @forelse($allWorkers as $w)
                                <option value="{{ $w }}">{{ $w }}</option>
                            @empty
                                <option value="" disabled selected>Belum ada akun operator joki terdaftar</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">NOMINAL GAJI (RP)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">Rp</span>
                            <input type="number" class="form-control" name="amount" required min="0" placeholder="Contoh: 500000">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">KETERANGAN / CATATAN (OPSIONAL)</label>
                        <input type="text" class="form-control" name="notes" placeholder="Misal: Gaji Pokok Minggu Ini / Bonus Order">
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-muted small fw-bold">TANGGAL</label>
                        <input type="date" class="form-control" name="date" value="{{ now()->toDateString() }}">
                    </div>
                </div>
                <div class="modal-footer p-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-success fw-bold"><i class="bi bi-check-circle me-1"></i> Simpan Gaji</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="/js/satset.js?v={{ @filemtime(public_path('js/satset.js')) ?: 1 }}"></script>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m4"></script>
</body>
</html>