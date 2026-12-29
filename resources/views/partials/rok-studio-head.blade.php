{{-- ROK-DB Unified Studio Head: Dark-Default Sync + Architectural Obsidian CSS + WebGL 3D & UX Engine --}}
<script>
(function () {
    try {
        var t = localStorage.getItem('rois_theme');
        t = (t === 'light' || t === 'dark') ? t : 'dark';
        var el = document.documentElement;
        el.classList.toggle('dark', t === 'dark');
        el.dataset.theme = t;
        el.dataset.bsTheme = t;
    } catch (e) {
        document.documentElement.classList.add('dark');
        document.documentElement.dataset.theme = 'dark';
        document.documentElement.dataset.bsTheme = 'dark';
    }
})();
</script>
<link rel="stylesheet" href="/css/rok-studio.css?v=20261230v3">
<script defer src="/js/rok-webgl-3d.js?v=20261230v1"></script>
<script defer src="/js/rok-ux.js?v=20261230v1"></script>
