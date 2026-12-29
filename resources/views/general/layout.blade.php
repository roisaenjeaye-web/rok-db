<!DOCTYPE html>
<html lang="id" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rois General — Pusat Monitoring Ekosistem ROIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261229v3">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
    @livewireStyles
    @include('general.partials.styles')
    @stack('styles')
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
    </style>
    <link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v6">
    <link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m3">
    <link rel="stylesheet" href="/shared/rois-motion.css?v=20261229a1">
    <script>try{if(localStorage.getItem("rois_sidebar_collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
</head>
<body class="rois-theme-app rois-shell-body" data-app="rok-db">
@include('partials.rok-sidebar', ['activeNav' => 'admin', 'pageTitle' => 'Rois General (Admin)'])
<div class="rois-shell-main">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

<main id="rois-main-content" class="container-fluid px-3 px-lg-4 py-4" style="max-width: 1360px;">
    {{ $slot }}
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@livewireScripts
</div>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m3"></script>
</body>
</html>
