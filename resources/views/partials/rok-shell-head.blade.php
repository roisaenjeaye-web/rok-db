<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'RoK Joki — Command Citadel' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<link rel="stylesheet" href="/shared/rois-tokens.css?v=20261229v3">
<link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
<link rel="stylesheet" href="/css/rois-design-system.css?v=20261229v3">
<link rel="stylesheet" href="/shared/rois-shell.css?v=20261229v6">
<link rel="stylesheet" href="/shared/rois-mobile.css?v=20261229m3">
<link rel="stylesheet" href="/shared/rois-motion.css?v=20261229a2">
<link rel="stylesheet" href="/css/soft-theme.css?v={{ @filemtime(public_path('css/soft-theme.css')) ?: 1 }}">
<link rel="stylesheet" href="/css/mobile.css?v={{ @filemtime(public_path('css/mobile.css')) ?: 1 }}" id="rok-mobile-css">
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#0b0f17">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="apple-touch-icon" href="/icon-192.png">
<link rel="icon" type="image/png" sizes="192x192" href="/icon-192.png">
<script>(function(){try{var t=localStorage.getItem('rois_theme');t=(t==='light'||t==='dark')?t:'dark';document.documentElement.classList.toggle('dark',t==='dark');document.documentElement.dataset.theme=t;document.documentElement.dataset.bsTheme=t;}catch(e){}})();</script>
<script>try{if(localStorage.getItem("rois_sidebar_collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
<script src="https://instant.page/5.2.0" type="module" integrity="sha384-jnZyxPjiipYXnSU0ygqeac2q7CVYMbh84q0uHVRRxEtvFPiQYbXWUorga2aqZJ0z"></script>
