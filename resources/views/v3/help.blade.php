<!DOCTYPE html>
<html lang="id" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Operasional - RoK Joki</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/mobile.css">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#141d2b">
    <style>
        body { background-color: var(--rois-bg); font-family: var(--rois-font-sans); overflow-x: hidden; }
        .card { border: none; border-radius: 10px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); margin-bottom: 20px; }
        .card-header { background-color: #fff; border-bottom: 1px solid #edf2f9; font-weight: 600; border-radius: 10px 10px 0 0 !important; padding: 15px 20px; }
    </style>
    <link rel="stylesheet" href="/css/soft-theme.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261229v3">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t)t='dark';document.documentElement.classList.toggle('dark',t==='dark');document.documentElement.dataset.theme=t;document.documentElement.dataset.bsTheme=t;}catch(e){}})();</script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v6">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m3">
    <link rel="stylesheet" href="/shared/rois-motion.css?v=20261229a1">
    <script>try{if(localStorage.getItem("rois_sidebar_collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
</head>
<body class="rois-theme-app rois-shell-body" data-app="rok-db">
@include('partials.rok-sidebar', ['activeNav' => 'help', 'pageTitle' => 'Panduan Operasional'])

<div class="content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-question-circle text-primary me-2"></i>Panduan Operasional RoK Joki</h3>
            <p class="text-muted small mb-0">Alur kerja harian operator untuk stok, kalkulator pajak 19%, akun farm, dan jadwal panen</p>
        </div>
        <a href="/stok" class="btn btn-primary btn-sm fw-semibold"><i class="bi bi-boxes me-1"></i>Buka Stok Kingdom</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold"><i class="bi bi-list-check text-primary me-2"></i>Alur Kerja Cepat</div>
                <div class="card-body small">
                    <ol class="mb-0 ps-3 d-grid gap-2">
                        <li><strong>Stok Kingdom:</strong> Cek ketersediaan Food, Wood, Stone, dan Gold per kingdom sebelum menerima order baru.</li>
                        <li><strong>Kalkulator Joki:</strong> Hitung otomatis jumlah RSS yang wajib dikirim dengan pajak 19% (<code>dibutuhkan ÷ 0.81</code>).</li>
                        <li><strong>Riwayat Order:</strong> Pantau order <em>pending</em> dan tandai <em>selesai</em> setelah RSS terkirim.</li>
                        <li><strong>Akun &amp; Farm:</strong> Kelola data akun, status keamanan, dan pencatatan farm karakter.</li>
                        <li><strong>Jadwal Panen:</strong> Klik tanda selesai panen per KD agar cooldown 4 jam (atau kustom) berjalan akurat.</li>
                    </ol>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold"><i class="bi bi-keyboard text-primary me-2"></i>Tips &amp; Pintasan</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3 d-grid gap-2">
                        <li>Tekan <code>Ctrl+K</code> untuk mencari cepat antar menu operasional RoK Joki.</li>
                        <li>Gunakan tombol toggle di pojok kiri atas untuk membuka/menutup sidebar.</li>
                        <li>Di HP, geser layar dari tepi kiri ke kanan untuk membuka menu sidebar dengan cepat.</li>
                        <li>Gunakan tombol <strong>Ganti Tema</strong> di bawah sidebar untuk beralih Dark / Light Mode.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<x-rois.command-palette app="rok-db" />
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/shared/rois-shell.js?v=20261229m3"></script>
</body>
</html>
