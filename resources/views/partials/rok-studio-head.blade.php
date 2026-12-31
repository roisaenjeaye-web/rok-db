{{-- ROK-DB Editorial Telemetry Head v4: Light Blueprint Default + Cobalt Carbon CSS + WebGL 3D & Telemetry Lab --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@600;700;800&display=swap" rel="stylesheet">
<script>
(function () {
    try {
        var t = localStorage.getItem('rois_theme');
        t = (t === 'light' || t === 'dark') ? t : 'light';
        var el = document.documentElement;
        el.classList.toggle('dark', t === 'dark');
        el.dataset.theme = t;
        el.dataset.bsTheme = t;
    } catch (e) {
        document.documentElement.classList.remove('dark');
        document.documentElement.dataset.theme = 'light';
        document.documentElement.dataset.bsTheme = 'light';
    }
})();
</script>
<link rel="stylesheet" href="/css/rok-studio.css?v=20261231v4">
<link rel="stylesheet" href="/css/rok-telemetry-v2.css?v=20261231v3">
<script defer src="/js/rok-webgl-3d.js?v=20261231v4"></script>
<script defer src="/js/rok-ux.js?v=20261231v1"></script>
<script defer src="/js/rok-telemetry-lab.js?v=20261231v4"></script>
