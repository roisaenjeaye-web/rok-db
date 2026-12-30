<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@if(!empty($includeChartJs))
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endif
<script src="/js/satset.js?v={{ @filemtime(public_path('js/satset.js')) ?: 1 }}"></script>
<script src="/js/rok-citadel-3d.js?v={{ @filemtime(public_path('js/rok-citadel-3d.js')) ?: 1 }}"></script>
<script src="/js/rok-ux.js?v={{ @filemtime(public_path('js/rok-ux.js')) ?: 1 }}"></script>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m4"></script>
