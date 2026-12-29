<!DOCTYPE html>
<html lang="id" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — RoK Joki</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261229v3">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v6">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m3">
    <link rel="stylesheet" href="/shared/rois-motion.css?v=20261229a2">
    <script>try{if(localStorage.getItem("rois_sidebar_collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
</head>
<body class="rois-theme-app rois-shell-body" data-app="rok-db">
@include('partials.rok-sidebar', ['activeNav' => 'stok', 'pageTitle' => 'Ringkasan'])
<div class="rois-shell-main">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<div class="container py-4" id="rois-main-content" style="max-width: 1120px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard Operasional RoK Joki</h1>
            <p class="text-secondary mb-0 small">Ringkasan real-time kingdom, akun game, karakter farm, dan antrean order (WIB).</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-rois.status-badge status="healthy" label="TiDB Connected" />
            <button type="button" class="rois-sidebar-theme-btn m-0" style="width:auto;" onclick="window.roisToggleTheme ? window.roisToggleTheme() : document.documentElement.classList.toggle('dark')" aria-label="Ganti Tema Terang atau Gelap">
                <i class="bi bi-circle-half"></i> Ganti Tema
            </button>
            <a href="/stok" class="btn btn-primary btn-sm">Buka Stok &amp; Akun</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-secondary fw-semibold">Kingdom Aktif</div>
                <div class="rois-tabular fs-3 fw-bold mt-1">{{ \App\Models\Kingdom::count() }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-secondary fw-semibold">Akun Game</div>
                <div class="rois-tabular fs-3 fw-bold mt-1">{{ \App\Models\GameAccount::count() }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-secondary fw-semibold">Karakter Farm</div>
                <div class="rois-tabular fs-3 fw-bold mt-1">{{ \App\Models\Character::count() }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card p-3 h-100">
                <div class="small text-secondary fw-semibold">Order Pending</div>
                <div class="rois-tabular fs-3 fw-bold mt-1">{{ \App\Models\Order::where('status', 'pending')->count() }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-4"><a href="/stok" class="card p-3 text-decoration-none h-100"><div class="fw-bold">Dashboard Stok</div><div class="small text-secondary mt-1">Monitor stok Food, Wood, Stone, Gold per KD.</div></a></div>
        <div class="col-md-4"><a href="/admin" class="card p-3 text-decoration-none h-100"><div class="fw-bold">Panel Admin &amp; FIFO</div><div class="small text-secondary mt-1">Kelola antrean order, audit log &amp; bot WhatsApp.</div></a></div>
        <div class="col-md-4"><a href="/general" class="card p-3 text-decoration-none h-100"><div class="fw-bold"><i class="bi bi-activity me-1"></i>Rois General</div><div class="small text-secondary mt-1">Monitoring node VPS, container, metrik &amp; insiden live.</div></a></div>
        <div class="col-md-4"><a href="/operations" class="card p-3 text-decoration-none h-100"><div class="fw-bold">Operations Center V3</div><div class="small text-secondary mt-1">Approvals, DR backup, Perf &amp; Data Quality.</div></a></div>
        <div class="col-md-4"><a href="https://email-aja.vercel.app" target="_blank" rel="noopener" class="card p-3 text-decoration-none h-100"><div class="fw-bold"><i class="bi bi-envelope-paper me-1"></i>email-aja</div><div class="small text-secondary mt-1">Aplikasi email automation &amp; finder (Vercel).</div></a></div>
    </div>
</div>
</div>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m4"></script>
</body>
</html>
