<!DOCTYPE html>
<html lang="id" class="dark" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Operasional — RoK Joki</title>
    <script>(function(){try{var t=localStorage.getItem('rois_theme');t=(t==='light'||t==='dark')?t:'dark';document.documentElement.classList.toggle('dark',t==='dark');document.documentElement.dataset.theme=t;document.documentElement.dataset.bsTheme=t;}catch(e){}})();</script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v4">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261229v3">
</head>
<body class="rois-shell-body" data-app="rok-db">
@include('partials.rok-sidebar', ['activeNav' => 'help', 'pageTitle' => 'Panduan Operasional'])
<main class="rois-shell-main">
    <div class="container-fluid py-4 px-3 px-lg-4" style="max-width: 920px;">
        <div class="mb-4">
            <h1 class="h4 fw-bold mb-1">Panduan Operasional RoK Joki</h1>
            <p class="text-secondary small mb-0">Alur kerja harian operator untuk stok, kalkulator pajak 19%, akun farm, dan jadwal panen.</p>
        </div>
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">Alur Kerja Cepat</div>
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
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Tips &amp; Pintasan</div>
            <div class="card-body small">
                <ul class="mb-0 ps-3 d-grid gap-2">
                    <li>Tekan <code>Ctrl+K</code> untuk mencari cepat antar menu operasional RoK Joki.</li>
                    <li>Gunakan tombol toggle di pojok kiri atas untuk membuka/menutup sidebar.</li>
                    <li>Gunakan tombol <strong>Ganti Tema</strong> di bagian bawah sidebar untuk beralih Dark / Light Mode.</li>
                </ul>
            </div>
        </div>
    </div>
</main>
<x-rois.command-palette app="rok-db" />
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/shared/rois-shell.js?v=20261229m1"></script>
</body>
</html>
