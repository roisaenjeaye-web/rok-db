<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rois General — Pusat Monitoring Ekosistem ROIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/rois-design-system.css">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
    @livewireStyles
    @include('general.partials.styles')
    @stack('styles')
    <style>
        .rois-eco-bar {
            background: rgb(var(--rois-surface));
            border-bottom: 1px solid rgb(var(--rois-border));
        }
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
    </style>
</head>
<body class="rois-theme-app">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

<nav class="rois-eco-bar sticky-top" aria-label="Navigasi Ekosistem ROIS">
    <div class="container-fluid px-3 px-lg-4 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2" style="max-width: 1360px;">
        <div class="d-flex flex-wrap align-items-center gap-1">
            <a href="/eco" class="rois-eco-link"><i class="bi bi-grid-1x2-fill me-1"></i>Eco Hub</a>
            <a href="/general" class="rois-eco-link active"><i class="bi bi-activity me-1"></i>Rois General</a>
            <a href="/operations" class="rois-eco-link"><i class="bi bi-sliders2 me-1"></i>Operations V3</a>
            <a href="/stok" class="rois-eco-link"><i class="bi bi-box-seam me-1"></i>Stok RoK</a>
            <a href="/admin" class="rois-eco-link"><i class="bi bi-shield-lock me-1"></i>Admin</a>
            <a href="http://31.58.231.46:8082/dashboard" target="_blank" rel="noopener" class="rois-eco-link"><i class="bi bi-kanban me-1"></i>rois-os</a>
            <a href="https://email-aja.vercel.app" target="_blank" rel="noopener" class="rois-eco-link"><i class="bi bi-envelope-paper me-1"></i>email-aja</a>
            <a href="/developer" class="rois-eco-link"><i class="bi bi-code-slash me-1"></i>Developer</a>
            <a href="/help" class="rois-eco-link"><i class="bi bi-question-circle me-1"></i>Help</a>
        </div>
        <button type="button" class="rois-sidebar-theme-btn m-0" style="width:auto;" onclick="window.roisToggleTheme ? window.roisToggleTheme() : (function(){var d=document.documentElement.classList.toggle('dark');document.documentElement.dataset.theme=d?'dark':'light';try{localStorage.setItem('rois_theme',d?'dark':'light');}catch(e){}})()" aria-label="Ganti Tema Terang atau Gelap">
            <i class="bi bi-circle-half"></i> Ganti Tema
        </button>
    </div>
</nav>

<main id="rois-main-content" class="container-fluid px-3 px-lg-4 py-4" style="max-width: 1360px;">
    {{ $slot }}
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@livewireScripts
<x-rois.command-palette app="rok-db" />
</body>
</html>
