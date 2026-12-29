<!DOCTYPE html>
<html lang="id" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ROIS Ecosystem Hub — 1 Portal Terpadu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261229v3">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
    <style>
        .rois-eco-link {
            font-size: 13px;
            font-weight: 600;
            color: rgb(var(--rois-text-secondary));
            text-decoration: none;
            padding: 6px 10px;
            border-radius: 8px;
            white-space: nowrap;
        }
        .rois-eco-link:hover, .rois-eco-link.active {
            background: rgba(var(--rois-primary), 0.12);
            color: rgb(var(--rois-primary));
        }
        .eco-card {
            transition: border-color 0.15s ease, transform 0.15s ease;
        }
        .eco-card:hover {
            border-color: rgb(var(--rois-primary)) !important;
            transform: translateY(-1px);
        }
        .eco-hero {
            background:
                radial-gradient(ellipse 80% 90% at 100% 0%, rgba(var(--rois-primary), 0.10) 0%, transparent 60%),
                rgb(var(--rois-surface));
            border: 1px solid rgb(var(--rois-border));
            border-radius: 16px;
        }
    </style>
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v6">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m3">
    <link rel="stylesheet" href="/shared/rois-motion.css?v=20261229a1">
    <script>try{if(localStorage.getItem("rois_sidebar_collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
</head>
<body class="rois-theme-app rois-shell-body" data-app="rok-db">
@include('partials.rok-sidebar', ['activeNav' => 'admin', 'pageTitle' => 'Eco Hub (Admin)'])
<div class="rois-shell-main">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

<main id="rois-main-content" class="container-fluid px-3 px-lg-4 py-4" style="max-width: 1320px;">
    <!-- Hero -->
    <section class="eco-hero p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h1 class="h3 fw-bold mb-0" style="font-family: var(--rois-font-sans);">ROIS Ecosystem Hub</h1>
                    <x-rois.status-badge status="healthy" label="Online" />
                </div>
                <p class="text-secondary small mb-0">Satu portal terpadu untuk monitoring VPS, RoK Joki, Operations V3, Productivity, Email, dan AI Gateway (WIB · Asia/Jakarta).</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="/general" class="btn btn-primary btn-sm"><i class="bi bi-activity me-1"></i>Buka Rois General</a>
                <a href="/stok" class="btn btn-outline-primary btn-sm"><i class="bi bi-box-seam me-1"></i>Stok RoK</a>
                <a href="/operations" class="btn btn-outline-secondary btn-sm"><i class="bi bi-sliders2 me-1"></i>Operations V3</a>
            </div>
        </div>
    </section>

    <!-- Live KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card eco-card p-3 h-100">
                <div class="small text-secondary fw-semibold">VPS RAM / Disk</div>
                <div class="rois-tabular fs-5 fw-bold mt-1">
                    {{ isset($perf['ram_mb']['used']) ? round($perf['ram_mb']['used']) . ' MB' : ($nodeStats['mem_percent'] !== null ? $nodeStats['mem_percent'] . '%' : '-') }}
                    /
                    {{ $nodeStats['disk_percent'] !== null ? $nodeStats['disk_percent'] . '%' : ($perf['disk_gb']['used_pct'] ?? '-') . '%' }}
                </div>
                <div class="small text-secondary mt-1">CPU Load: <strong>{{ $perf['cpu_load']['1m'] ?? '-' }}</strong> · Snapshot: {{ $nodeStats['snapshots'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card eco-card p-3 h-100">
                <div class="small text-secondary fw-semibold">Insiden Aktif (General)</div>
                <div class="rois-tabular fs-4 fw-bold mt-1">{{ $nodeStats['open_incidents'] }}</div>
                <div class="small text-secondary mt-1">Node aktif: <strong>{{ $nodeStats['nodes'] }}</strong></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card eco-card p-3 h-100">
                <div class="small text-secondary fw-semibold">RoK Joki (Live TiDB)</div>
                <div class="rois-tabular fs-5 fw-bold mt-1">{{ $rok['kingdoms'] }} KD · {{ $rok['characters'] }} Char</div>
                <div class="small text-secondary mt-1">Akun: <strong>{{ $rok['accounts'] }}</strong> · Pending Order: <strong>{{ $rok['pending_orders'] }}</strong></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card eco-card p-3 h-100">
                <div class="small text-secondary fw-semibold">AI Gateway (9Router)</div>
                <div class="rois-tabular fs-5 fw-bold mt-1">{{ $ai['gemini_active'] }} Gemini Key</div>
                <div class="small text-secondary mt-1">Cooldown aktif: <strong>{{ $ai['cooldowns'] }}</strong> · Status: <strong>{{ $ai['ok'] ? 'Sehat' : 'Cek' }}</strong></div>
            </div>
        </div>
    </div>

    <!-- Main Ecosystem Modules Grid -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-4">
            <div class="card eco-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-activity me-1 text-primary"></i>Rois General (Monitoring)</h2>
                        <span class="rois-status-badge {{ $nodeStats['open_incidents'] === 0 ? 'rois-status-healthy' : 'rois-status-warning' }}">
                            {{ $nodeStats['open_incidents'] === 0 ? 'healthy' : $nodeStats['open_incidents'] . ' alert' }}
                        </span>
                    </div>
                    <p class="small text-secondary mb-3">Dashboard Livewire real-time node VPS, container Docker, riwayat cron, snapshot metrik &amp; manajemen insiden.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/general" class="btn btn-primary btn-sm">Buka /general</a>
                    <a href="/general/summary" class="btn btn-outline-secondary btn-sm">JSON Summary</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-4">
            <div class="card eco-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-box-seam me-1 text-primary"></i>rok-db (Operasional RoK)</h2>
                        <span class="rois-status-badge rois-status-healthy">live</span>
                    </div>
                    <p class="small text-secondary mb-3">Stok Food/Wood/Stone/Gold per KD, kalkulator pajak 19% deterministik, buku kas, jadwal farm &amp; panel admin FIFO.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/stok" class="btn btn-primary btn-sm">Stok</a>
                    <a href="/admin" class="btn btn-outline-primary btn-sm">Admin</a>
                    <a href="/kalkulator" class="btn btn-outline-secondary btn-sm">Pajak 19%</a>
                    <a href="/akun" class="btn btn-outline-secondary btn-sm">Akun</a>
                    <a href="/riwayat" class="btn btn-outline-secondary btn-sm">Kas</a>
                    <a href="/jadwal" class="btn btn-outline-secondary btn-sm">Jadwal</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-4">
            <div class="card eco-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-sliders2 me-1 text-primary"></i>Operations Center V3</h2>
                        <span class="rois-status-badge {{ $ops['pending_approvals'] > 0 ? 'rois-status-pending' : 'rois-status-healthy' }}">
                            {{ $ops['pending_approvals'] }} pending
                        </span>
                    </div>
                    <p class="small text-secondary mb-3">Human Approval Center, status backup DR ({{ $ops['backup_ok'] ? 'OK' : 'Cek' }}), Data Quality ({{ $ops['dq_status'] }}), dan ekspor JSON.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/operations" class="btn btn-primary btn-sm">Buka /operations</a>
                    <a href="/operations/export/json" class="btn btn-outline-secondary btn-sm">Export JSON</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-4">
            <div class="card eco-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-kanban me-1 text-primary"></i>rois-os (Productivity Hub)</h2>
                        <span class="rois-status-badge {{ $roisOsOk ? 'rois-status-healthy' : 'rois-status-warning' }}">
                            {{ $roisOsOk ? 'healthy' : 'unreachable' }}
                        </span>
                    </div>
                    <p class="small text-secondary mb-3">Tugas kuliah, jadwal kampus, absensi, cashflow pribadi, budget control &amp; jurnal trading XAUUSD.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="http://31.58.231.46:8082/command" class="btn btn-primary btn-sm me-1">Command Center</a>
                    <a href="http://31.58.231.46:8082/dashboard" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Buka rois-os <i class="bi bi-box-arrow-up-right ms-1"></i></a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-4">
            <div class="card eco-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-envelope-paper me-1 text-primary"></i>email-aja (Email App)</h2>
                        <span class="rois-status-badge rois-status-healthy">vercel</span>
                    </div>
                    <p class="small text-secondary mb-3">Aplikasi email finder, automation &amp; mailer berbasis Node.js/Express 5 (terhubung dari ekosistem ROIS).</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="https://email-aja.vercel.app" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Buka email-aja <i class="bi bi-box-arrow-up-right ms-1"></i></a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-4">
            <div class="card eco-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-bold mb-0"><i class="bi bi-tools me-1 text-primary"></i>Utilities &amp; Dokumentasi</h2>
                        <span class="rois-status-badge rois-status-healthy">ready</span>
                    </div>
                    <p class="small text-secondary mb-3">Kalkulator cepat CalcPro di port 80, katalog API OpenAPI 3.0.3, serta Pusat Bantuan &amp; FAQ berbahasa Indonesia.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/calc/" class="btn btn-outline-primary btn-sm">CalcPro</a>
                    <a href="/developer" class="btn btn-outline-secondary btn-sm">Developer Portal</a>
                    <a href="/help" class="btn btn-outline-secondary btn-sm">Help Center</a>
                    <a href="/api/health" class="btn btn-outline-secondary btn-sm">Health JSON</a>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</div>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m3"></script>
</body>
</html>
