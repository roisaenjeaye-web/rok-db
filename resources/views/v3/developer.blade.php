<!DOCTYPE html>
<html lang="id" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Developer Portal — ROIS Ecosystem</title>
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
@include('partials.rok-sidebar', ['activeNav' => 'admin', 'pageTitle' => 'Developer Portal (Admin)'])
<div class="rois-shell-main">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<div class="container py-4" id="rois-main-content" style="max-width: 1120px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
        <div>
            <h1 class="h3 fw-bold mb-1">Developer Portal &amp; Katalog API</h1>
            <p class="text-secondary mb-0 small">Dokumentasi endpoint aktual `rok-db` (:8081), `rois-os` (:8082), dan `9Router` (127.0.0.1:20128/v1).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="rois-sidebar-theme-btn m-0" style="width:auto;" onclick="window.roisToggleTheme ? window.roisToggleTheme() : document.documentElement.classList.toggle('dark')" aria-label="Ganti Tema Terang atau Gelap">
                <i class="bi bi-circle-half"></i> Ganti Tema
            </button>
            <a href="/api/openapi.json" class="btn btn-outline-primary btn-sm"><i class="bi bi-filetype-json me-1"></i> OpenAPI 3.0 JSON</a>
            <a href="/help" class="btn btn-outline-secondary btn-sm">Help Center</a>
            <a href="/operations" class="btn btn-primary btn-sm">Operations Center</a>
        </div>
    </div>

    <div class="card p-3 mb-4">
        <h2 class="h6 fw-bold mb-3">Katalog Endpoint Aktual</h2>
        <div class="table-responsive" tabindex="0" aria-label="Tabel Endpoint API ROIS">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Layanan</th>
                        <th>Method &amp; Path</th>
                        <th>Autentikasi</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td><code>rok-db</code></td><td><code>GET /api/health</code></td><td>Publik</td><td>Status konektivitas DB TiDB &amp; jumlah kingdom/karakter.</td></tr>
                    <tr><td><code>rok-db</code></td><td><code>GET /api/openapi.json</code></td><td>Publik</td><td>Spesifikasi OpenAPI 3.0.3 ekosistem ROIS.</td></tr>
                    <tr><td><code>rok-db</code></td><td><code>GET /admin/export</code></td><td>Session + Admin</td><td>Ekspor data operasional dari Panel Admin.</td></tr>
                    <tr><td><code>rok-db</code></td><td><code>GET /operations/export/json</code></td><td>Session Auth</td><td>Ekspor JSON ringkas (kingdoms, characters, orders) untuk Data Portability.</td></tr>
                    <tr><td><code>rois-os</code></td><td><code>GET http://31.58.231.46:8082/api/health</code></td><td>Publik</td><td>Status layanan productivity &amp; koneksi database.</td></tr>
                    <tr><td><code>9Router</code></td><td><code>POST http://127.0.0.1:20128/v1/chat/completions</code></td><td>Bearer Token</td><td>Gateway AI lokal untuk combo <code>auto-daily</code>, <code>auto-pro</code>, <code>coding-heavy</code>, <code>business-math</code>, <code>vision-free</code>.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h2 class="h6 fw-bold">Autentikasi &amp; Keamanan</h2>
                <p class="small mb-2">Aplikasi web (`rok-db`, `rois-os`) menggunakan session cookie terenkripsi Laravel + CSRF token untuk permintaan `POST`.</p>
                <p class="small mb-0">Gateway `9Router` hanya di-bind ke <code>127.0.0.1:20128</code> dan memerlukan header <code>Authorization: Bearer &lt;token&gt;</code>.</p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h2 class="h6 fw-bold">Kode Error Standar</h2>
                <ul class="small mb-0 ps-3">
                    <li><code>200 OK</code> — Permintaan berhasil diproses.</li>
                    <li><code>401 Unauthorized</code> — Sesi belum login atau Bearer token 9Router tidak valid.</li>
                    <li><code>429 Too Many Requests</code> — Batas RPM/TPM provider tercapai; 9Router melakukan failover combo.</li>
                    <li><code>503 Service Unavailable</code> — Kegagalan koneksi database atau seluruh provider sedang cooldown.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
</div>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m4"></script>
</body>
</html>
