<!DOCTYPE html>
<html lang="id" data-app="rok-db">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Stok KD #{{ $kingdom->kd_number }} - RoK Joki Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: var(--rois-bg); font-family: var(--rois-font-sans); overflow-x: hidden; }
        .sidebar { min-height: 100vh; width: 250px; background-color: #212529; position: fixed; top: 0; left: 0; padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); display: flex; flex-direction: column; justify-content: space-between; z-index: 100; }
        .card { border: none; border-radius: 10px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); margin-bottom: 20px; }
        .card-header { background-color: #fff; border-bottom: 1px solid #edf2f9; font-weight: 600; border-radius: 10px 10px 0 0 !important; padding: 15px 20px; }
    </style>
    <link rel="stylesheet" href="/css/soft-theme.css?v=20261228v2">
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
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
@include('partials.rok-sidebar', ['activeNav' => 'stok', 'pageTitle' => 'Edit Kingdom'])

<div class="content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark m-0">Edit Stok Kingdom <span class="text-primary">#{{ $kingdom->kd_number }}</span></h3>
        <a href="/stok" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Terjadi kesalahan input:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header text-primary"><i class="bi bi-pencil-square me-1"></i> Form Update Stok Farm</div>
                <div class="card-body p-4">
                    <form action="/stok/{{ $kingdom->id }}/update" method="POST">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">NOMOR KINGDOM (PERMANEN)</label>
                                <input type="text" class="form-control bg-light" value="#{{ $kingdom->kd_number }}" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">⏱️ WAKTU JEDA PANEN (JAM)</label>
                                <div class="input-group">
                                    <input type="number" step="0.5" min="0.5" max="48" class="form-control fw-bold" name="cooldown_hours" value="{{ old('cooldown_hours', $kingdom->cooldown_hours ?? 4.0) }}" required>
                                    <span class="input-group-text">Jam Sekali</span>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🌽 STOK FOOD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="food" value="{{ old('food', $kingdom->food) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪵 STOK WOOD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="wood" value="{{ old('wood', $kingdom->wood) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪨 STOK STONE (M)</label>
                                <input type="number" step="0.1" class="form-control" name="stone" value="{{ old('stone', $kingdom->stone) }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">🪙 STOK GOLD (M)</label>
                                <input type="number" step="0.1" class="form-control" name="gold" value="{{ old('gold', $kingdom->gold) }}" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2"><i class="bi bi-save me-2"></i>Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<x-rois.command-palette app="rok-db" />
<script src="/shared/rois-shell.js?v=20261229m4"></script>
</body>
</html>