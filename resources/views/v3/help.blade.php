<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Bantuan — ROIS Ecosystem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
</head>
<body class="rois-theme-app">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<x-rois.eco-bar active="help" />
<div class="container py-4" id="rois-main-content" style="max-width: 1080px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
        <div>
            <h1 class="h3 fw-bold mb-1">Pusat Bantuan (Help Center)</h1>
            <p class="text-secondary mb-0 small">Panduan penggunaan, FAQ, dan pemecahan masalah ekosistem ROIS (WIB / Asia/Jakarta).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="rois-sidebar-theme-btn m-0" style="width:auto;" onclick="window.roisToggleTheme ? window.roisToggleTheme() : document.documentElement.classList.toggle('dark')" aria-label="Ganti Tema Terang atau Gelap">
                <i class="bi bi-circle-half"></i> Ganti Tema
            </button>
            <a href="/stok" class="btn btn-outline-primary btn-sm">Stok RoK</a>
            <a href="/developer" class="btn btn-outline-secondary btn-sm">Developer Portal</a>
            <a href="/operations" class="btn btn-primary btn-sm">Operations Center</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100 p-3">
                <h2 class="h6 fw-bold"><i class="bi bi-rocket-takeoff me-1"></i> Mulai Cepat</h2>
                <ul class="small mb-0 ps-3">
                    <li>Tekan <code>Ctrl+K</code> (atau <code>Cmd+K</code>) di halaman mana saja untuk membuka Command Palette &amp; pindah antar aplikasi (`rok-db` &harr; `rois-os`).</li>
                    <li>Gunakan tombol <strong>Ganti Tema</strong> di sidebar atau Command Palette untuk beralih antara Light Mode dan Dark Mode.</li>
                    <li>Semua tanggal dan perhitungan pajak 19% memakai zona waktu <code>Asia/Jakarta</code> dan mata uang <code>IDR</code>.</li>
                </ul>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 p-3">
                <h2 class="h6 fw-bold"><i class="bi bi-shield-check me-1"></i> Panduan Admin &amp; Keamanan</h2>
                <ul class="small mb-0 ps-3">
                    <li>Tindakan berisiko tinggi (deploy production, perubahan firewall, rotasi kredensial, penghapusan data) wajib disetujui manusia di <a href="/operations">Operations Center</a>.</li>
                    <li>Ekspor data stok &amp; audit tersedia melalui <a href="/admin/export">Admin Export</a> dan <a href="/operations">Data Portability</a>.</li>
                </ul>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 p-3">
                <h2 class="h6 fw-bold"><i class="bi bi-wrench-adjustable me-1"></i> Pemecahan Masalah</h2>
                <ul class="small mb-0 ps-3">
                    <li><strong>Endpoint lambat / error 503</strong>: cek status DB di <a href="/api/health">/api/health</a>.</li>
                    <li><strong>Rate limit AI (HTTP 429)</strong>: 9Router otomatis memindahkan rute ke model cadangan di combo yang aktif.</li>
                    <li><strong>Tampilan cache lama</strong>: tekan <code>Ctrl+Shift+R</code> untuk memuat ulang CSS terbaru.</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="card p-3">
        <h2 class="h6 fw-bold mb-3">Pertanyaan Umum (FAQ)</h2>
        <div class="accordion" id="faqAcc">
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">Bagaimana perhitungan pajak 19% di Kalkulator RoK?</button>
                </h3>
                <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAcc">
                    <div class="accordion-body small">Sistem mempertahankan aturan pajak 19% deterministik di sisi server agar total kirim resource dan estimasi harga IDR selalu konsisten tanpa bergantung pada LLM.</div>
                </div>
            </div>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">Apakah Data Quality Engine mengubah data produksi secara otomatis?</button>
                </h3>
                <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAcc">
                    <div class="accordion-body small">Tidak. Audit kualitas data berjalan 100% read-only dan hanya menampilkan temuan beserta usulan perbaikan untuk ditinjau admin.</div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<x-rois.command-palette app="rok-db" />
</body>
</html>
