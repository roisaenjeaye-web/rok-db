<!DOCTYPE html>
<html lang="id" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Operations Center V3 — ROIS Ecosystem</title>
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
@include('partials.rok-sidebar', ['activeNav' => 'admin', 'pageTitle' => 'Operations (Admin)'])
<div class="rois-shell-main">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<div class="container py-4" id="rois-main-content" style="max-width: 1180px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 pb-3 border-bottom">
        <div>
            <h1 class="h3 fw-bold mb-1">ROIS V3 — Operations &amp; Maturity Center</h1>
            <p class="text-secondary mb-0 small">Human Approval Center, Disaster Recovery, Performance Intelligence, Data Quality (Read-Only), &amp; Data Portability.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="rois-sidebar-theme-btn m-0" style="width:auto;" onclick="window.roisToggleTheme ? window.roisToggleTheme() : document.documentElement.classList.toggle('dark')" aria-label="Ganti Tema Terang atau Gelap">
                <i class="bi bi-circle-half"></i> Ganti Tema
            </button>
            <a href="/stok" class="btn btn-outline-primary btn-sm">Stok RoK</a>
            <a href="/help" class="btn btn-outline-secondary btn-sm">Help</a>
            <a href="/developer" class="btn btn-outline-secondary btn-sm">Developer Portal</a>
        </div>
    </div>

    @if(session('v3_msg'))
        <div class="alert alert-success py-2 small">{{ session('v3_msg') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 fw-bold mb-0">Disaster Recovery</h2>
                    <span class="rois-status-badge {{ ($backup['tar_integrity_ok'] ?? false) ? 'rois-status-healthy' : 'rois-status-warning' }}">
                        {{ ($backup['tar_integrity_ok'] ?? false) ? 'healthy' : 'warning' }}
                    </span>
                </div>
                <div class="small">
                    <div>Arsip Terbaru: <code>{{ $backup['latest_archive'] ?? 'N/A' }}</code></div>
                    <div>RPO / RTO Target: <strong>{{ $backup['rpo_target'] ?? '24h' }} / {{ $backup['rto_target'] ?? '30m' }}</strong></div>
                    <div>Total Ukuran Backup: <strong>{{ $backup['total_dir_mb'] ?? 0 }} MB</strong> ({{ $backup['daily_archive_count'] ?? 0 }} arsip harian)</div>
                    <div>Offsite Sync: <strong>{{ ($backup['offsite_sync_configured'] ?? false) ? 'Aktif' : 'Belum dikonfigurasi' }}</strong></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 fw-bold mb-0">Performance Intelligence</h2>
                    <span class="rois-status-badge rois-status-healthy">measured</span>
                </div>
                <div class="small">
                    <div>CPU Load (1m/5m): <strong>{{ $perf['cpu_load']['1m'] ?? '-' }} / {{ $perf['cpu_load']['5m'] ?? '-' }}</strong></div>
                    <div>RAM Terpakai: <strong>{{ $perf['ram_mb']['used'] ?? '-' }} / {{ $perf['ram_mb']['total'] ?? '-' }} MB</strong></div>
                    <div>Disk Terpakai: <strong>{{ $perf['disk_gb']['used_pct'] ?? '-' }}%</strong> (sisa {{ $perf['disk_gb']['free'] ?? '-' }} GB)</div>
                    <div>Latensi Health (`rok-db` / `rois-os`): <strong>{{ $perf['endpoints']['rok_db']['latency_ms'] ?? '-' }} ms / {{ $perf['endpoints']['rois_os']['latency_ms'] ?? '-' }} ms</strong></div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card p-3 h-100">
                <h2 class="h6 fw-bold mb-2">Data Portability</h2>
                <p class="small text-secondary mb-3">Ekspor data operasional tanpa mengubah struktur relasi.</p>
                <div class="d-grid gap-2">
                    <a href="/operations/export/json" class="btn btn-outline-primary btn-sm"><i class="bi bi-download me-1"></i> Unduh Snapshot JSON</a>
                    <a href="/admin/export" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Panel Admin</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card p-3 mb-4">
        <h2 class="h6 fw-bold mb-3">Human Approval Center (Operasi Berisiko)</h2>
        <div class="table-responsive" tabindex="0" aria-label="Antrean Persetujuan Manusia">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Aksi</th>
                        <th>Risiko</th>
                        <th>Status</th>
                        <th>Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($approvals as $apr)
                    <tr>
                        <td><code>{{ $apr['id'] }}</code></td>
                        <td>
                            <div class="fw-semibold">{{ $apr['title'] }}</div>
                            <div class="small text-secondary">{{ $apr['details'] ?? '' }}</div>
                        </td>
                        <td><span class="rois-status-badge {{ ($apr['risk'] ?? '') === 'high' ? 'rois-status-error' : 'rois-status-warning' }}">{{ $apr['risk'] ?? 'medium' }}</span></td>
                        <td><span class="rois-status-badge {{ $apr['status'] === 'approved' ? 'rois-status-healthy' : ($apr['status'] === 'rejected' ? 'rois-status-error' : 'rois-status-pending') }}">{{ $apr['status'] }}</span></td>
                        <td>
                            @if($apr['status'] === 'pending')
                            <div class="d-flex gap-1">
                                <form method="POST" action="/operations/approvals/{{ $apr['id'] }}/approve" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-outline-success">Approve</button>
                                </form>
                                <form method="POST" action="/operations/approvals/{{ $apr['id'] }}/reject" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-outline-danger">Reject</button>
                                </form>
                            </div>
                            @else
                            <span class="small text-secondary">Diputuskan</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-secondary py-3">Belum ada antrean persetujuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-bold mb-0">Data Quality Engine (Read-Only Audit)</h2>
            <span class="small text-secondary">Dicek: {{ $dq['checked_at'] ?? '-' }}</span>
        </div>
        <div class="table-responsive" tabindex="0" aria-label="Hasil Audit Kualitas Data">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Aturan</th>
                        <th>Temuan</th>
                        <th>Status</th>
                        <th>Usulan Perbaikan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(($dq['findings'] ?? []) as $f)
                    <tr>
                        <td><code>{{ $f['rule'] }}</code></td>
                        <td class="rois-tabular fw-bold">{{ $f['count'] }}</td>
                        <td><span class="rois-status-badge rois-status-{{ $f['severity'] }}">{{ $f['severity'] }}</span></td>
                        <td class="small">{{ $f['suggestion'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m4"></script>
</body>
</html>
