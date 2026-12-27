<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Panel Admin - RoK Joki</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/mobile.css">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#141d2b">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <style>
        body { background-color: var(--rois-bg); font-family: var(--rois-font-sans); overflow-x: hidden; }
        .sidebar { min-height: 100vh; width: 250px; background-color: #212529; position: fixed; top: 0; left: 0; padding-top: 20px; box-shadow: 2px 0 5px rgba(0,0,0,0.1); display: flex; flex-direction: column; justify-content: space-between; z-index: 100; }
        .sidebar .brand { color: #fff; font-size: 22px; font-weight: 700; text-align: center; margin-bottom: 30px; letter-spacing: 1px; }
        .sidebar .brand span { color: #0d6efd; }
        .sidebar a { color: #adb5bd; text-decoration: none; padding: 12px 20px; display: block; font-weight: 500; transition: 0.3s; margin-bottom: 5px; }
        .sidebar a:hover, .sidebar a.active { background-color: #0d6efd; color: #fff; border-radius: 0 25px 25px 0; margin-right: 20px; }
        .sidebar a i { margin-right: 10px; font-size: 1.1rem; }
        .content { margin-left: 250px; padding: 30px; }
        .card { border: none; border-radius: 10px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075); margin-bottom: 20px; }
        .card-header { background-color: #fff; border-bottom: 1px solid #edf2f9; font-weight: 600; border-radius: 10px 10px 0 0 !important; padding: 15px 20px; }
        .btn-xs { padding: 0.15rem 0.4rem; font-size: 0.75rem; line-height: 1.2; border-radius: 0.2rem; }

        /* Stat Cards Minimalist */
        .stat-box {
            background: #fcfdfe;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            margin-bottom: 14px;
        }
        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .badge-role {
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .badge-role-admin { background: #fbf4e4; color: #8c5c12; border: 1px solid #edd5a3; }
        .badge-role-operator { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
        .user-avatar-admin { background-color: #d49a3a; }
        .user-avatar-op { background-color: #64748b; }

        /* Mobile Card User & Character */
        .mobile-card {
            background: #fcfdfe;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 10px;
            transition: 0.15s;
        }
        .mobile-card:hover {
            border-color: #cbd5e1;
        }

        .farm-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 16px;
            margin: 2px 2px 2px 0;
        }

        @media (max-width: 991.98px) {
            .stat-box { padding: 10px 12px; }
            .stat-icon { width: 36px; height: 36px; font-size: 16px; }
        }
    </style>
    <link rel="stylesheet" href="/css/soft-theme.css?v=20261228v2">
    <script src="https://instant.page/5.2.0" type="module" integrity="sha384-jnZyxPjiCGnKDdQRvtnynQt35ypydvQSTmbVYTu29Mtxu5VEVPvyFMDZTnQMrndN"></script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
</head>
<body class="rois-theme-app rois-has-ecobar">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<x-rois.eco-bar active="admin" />

<!-- Sidebar Menu (Desktop) -->
<div class="sidebar">
    <div>
        <div class="brand"><i class="bi bi-shield-shaded"></i> RoK<span>Joki</span></div>
        <a href="/stok"><i class="bi bi-box-seam"></i> Dashboard Stok</a>
        <a href="/kalkulator"><i class="bi bi-calculator"></i> Kalkulator Pajak</a>
        <a href="/riwayat"><i class="bi bi-journal-text"></i> Buku Kas</a>
        <a href="/akun"><i class="bi bi-people"></i> Database Akun</a>
        <a href="/jadwal"><i class="bi bi-alarm"></i> Jadwal Farm (KD)</a>
        <a href="/admin" class="active" style="color:#dfb15b;"><i class="bi bi-shield-lock"></i> Panel Admin</a>
        <div class="px-3 pt-3 pb-1 text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.08em; color: rgb(var(--rois-text-muted));">Ekosistem ROIS</div>
        @if(auth()->check() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin())
        <a href="/eco"><i class="bi bi-grid-1x2-fill"></i> Eco Hub</a>
        <a href="/general"><i class="bi bi-activity"></i> Rois General</a>
        @endif
        <a href="/operations"><i class="bi bi-sliders2"></i> Operations V3</a>
        <a href="http://31.58.231.46:8082/dashboard"><i class="bi bi-kanban"></i> rois-os Hub</a>
        <a href="https://email-aja.vercel.app" target="_blank" rel="noopener"><i class="bi bi-envelope-paper"></i> email-aja</a>
        <a href="/developer"><i class="bi bi-code-slash"></i> Developer Portal</a>
        <a href="/help"><i class="bi bi-question-circle"></i> Help Center</a>

    </div>
    @auth
    <div class="p-3 border-top border-secondary-subtle">
        <div class="d-flex align-items-center mb-2">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 34px; height: 34px; font-size: 14px;">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="text-truncate">
                <div class="text-white fw-bold small text-truncate">{{ auth()->user()->name }}</div>
                <div class="text-secondary text-truncate" style="font-size: 11px;">{{ auth()->user()->email }}</div>
            </div>
        </div>
        <button type="button" class="rois-sidebar-theme-btn" onclick="window.roisToggleTheme ? window.roisToggleTheme() : (function(){var d=document.documentElement.classList.toggle('dark');document.documentElement.dataset.theme=d?'dark':'light';try{localStorage.setItem('rois_theme',d?'dark':'light');}catch(e){}})()" aria-label="Ganti Tema Terang atau Gelap">
            <i class="bi bi-circle-half"></i> Ganti Tema
        </button>
        <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger w-100 py-1" style="font-size: 11px;">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </div>
    @endauth
</div>

<!-- Main Content -->
<div class="content">

    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark m-0">Panel Kontrol Admin</h3>
            <p class="text-muted small mb-0">Kelola pengguna, hak akses admin, dan penyesuaian log macul karakter</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary px-2 py-1" style="font-size: 11px;">
                <i class="bi bi-people me-1"></i> {{ $users->count() }} User
            </span>
            <button type="button" class="btn btn-outline-secondary btn-sm btn-satset-refresh" title="Refresh Data Terbaru">
                <i class="bi bi-arrow-clockwise me-1"></i><span class="d-none d-sm-inline">Refresh</span>
            </button>
            <a href="/stok" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-seam me-1"></i> Dashboard Stok
            </a>
        </div>
    </div>

    <!-- Alert Flash -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm py-2 px-3 small mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-6"></i>
            {{ session('success') }}
            <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm py-2 px-3 small mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-6"></i>
            {{ session('error') }}
            <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Simple Modern Stats Row (HP & Desktop Friendly) -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold text-dark lh-1">{{ $users->count() }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Total User</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-shield-check"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold text-dark lh-1">{{ $users->where('is_admin', true)->count() }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Admin</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-person-badge-fill"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold text-dark lh-1">{{ $characters->count() }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Total Char</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-box">
                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-hammer"></i>
                </div>
                <div>
                    <div class="fs-5 fw-bold text-dark lh-1">{{ $characters->sum('farm_count') }}</div>
                    <div class="text-muted mt-1" style="font-size: 11px;">Total Macul</div>
                </div>
            </div>
        </div>
    </div>

    <!-- CARD AUDIT & EXPORT (Anti-Kecurangan: Operator + Admin) -->
    @php
        $baseExportParams = array_filter([
            'from' => $auditFilters['from'] ?? '',
            'to' => $auditFilters['to'] ?? '',
            'actor' => ($auditFilters['actor'] ?? 'ALL') !== 'ALL' ? $auditFilters['actor'] : '',
            'category' => ($auditFilters['category'] ?? 'ALL') !== 'ALL' ? $auditFilters['category'] : '',
            'only_anomaly' => !empty($auditFilters['only_anomaly']) ? '1' : '',
        ]);
    @endphp
    <div class="card mb-3" id="auditSection">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="fw-bold text-dark">
                    <i class="bi bi-file-earmark-spreadsheet-fill text-success me-1"></i> Audit Aktivitas & Export Data
                </span>
                <span class="badge bg-secondary-subtle text-secondary border">{{ $auditLogsTotal }} Log</span>
            </div>
            <div class="d-flex align-items-center gap-1 flex-wrap">
                <a href="{{ route('admin.export', array_merge(['format' => 'xlsx'], $baseExportParams)) }}"
                   class="btn btn-sm btn-success fw-semibold d-inline-flex align-items-center gap-1"
                   id="btnExportXlsx"
                   data-export-base="{{ route('admin.export') }}"
                   title="Download Excel 7-Sheet (Log Aktivitas, Ringkasan Semua Orang, Rekap Macul KD, Detail Char, Stok KD, Gaji, Order)">
                    <i class="bi bi-file-earmark-excel-fill"></i>
                    <span>Export Excel (.xlsx)</span>
                </a>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-primary dropdown-toggle fw-semibold d-inline-flex align-items-center gap-1"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-filetype-csv"></i>
                        <span>Export CSV</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border small">
                        <li><a class="dropdown-item btn-export-csv" data-dataset="activity" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'activity'], $baseExportParams)) }}"><i class="bi bi-list-check me-2 text-primary"></i>Log Aktivitas Kronologis</a></li>
                        <li><a class="dropdown-item btn-export-csv" data-dataset="summary" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'summary'], $baseExportParams)) }}"><i class="bi bi-people me-2 text-success"></i>Ringkasan Operator & Admin</a></li>
                        <li><a class="dropdown-item btn-export-csv" data-dataset="kd_stats" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'kd_stats'], $baseExportParams)) }}"><i class="bi bi-hammer me-2 text-warning"></i>Rekap Macul per KD</a></li>
                        <li><a class="dropdown-item btn-export-csv" data-dataset="characters" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'characters'], $baseExportParams)) }}"><i class="bi bi-person-badge me-2 text-info"></i>Detail Karakter (Raw DB)</a></li>
                        <li><a class="dropdown-item btn-export-csv" data-dataset="kingdoms" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'kingdoms'], $baseExportParams)) }}"><i class="bi bi-box-seam me-2 text-secondary"></i>Stok & Status KD</a></li>
                        <li><a class="dropdown-item btn-export-csv" data-dataset="salaries" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'salaries'], $baseExportParams)) }}"><i class="bi bi-wallet2 me-2 text-success"></i>Catatan Gaji</a></li>
                        <li><a class="dropdown-item btn-export-csv" data-dataset="orders" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'orders'], $baseExportParams)) }}"><i class="bi bi-journal-text me-2 text-danger"></i>Order Kas</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item fw-semibold btn-export-csv" data-dataset="all" href="{{ route('admin.export', array_merge(['format' => 'csv', 'dataset' => 'all'], $baseExportParams)) }}"><i class="bi bi-collection me-2 text-dark"></i>Semua Data (1 File CSV)</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="card-body p-3">
            <!-- Filter Audit -->
            <form method="GET" action="{{ route('admin.index') }}#auditSection" id="auditFilterForm" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                <div class="col-6 col-md-2">
                    <label class="form-label fw-bold text-muted mb-1">DARI TANGGAL</label>
                    <input type="date" name="from" id="auditFilterFrom" aria-label="Tanggal Mulai" value="{{ $auditFilters['from'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-bold text-muted mb-1">SAMPAI</label>
                    <input type="date" name="to" id="auditFilterTo" aria-label="Tanggal Akhir" value="{{ $auditFilters['to'] ?? '' }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label fw-bold text-muted mb-1">PELAKU (OPERATOR / ADMIN)</label>
                    <select name="actor" id="auditFilterActor" class="form-select form-select-sm" aria-label="Actor">
                        <option value="ALL">Semua Orang (Operator + Admin)</option>
                        @foreach($auditActors as $actorOpt)
                            <option value="{{ $actorOpt }}" {{ ($auditFilters['actor'] ?? 'ALL') === $actorOpt ? 'selected' : '' }}>{{ $actorOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-bold text-muted mb-1">KATEGORI</label>
                    <select name="category" id="auditFilterCategory" class="form-select form-select-sm" aria-label="Category">
                        <option value="ALL">Semua Kategori</option>
                        @foreach($auditCategories as $catOpt)
                            <option value="{{ $catOpt }}" {{ ($auditFilters['category'] ?? 'ALL') === $catOpt ? 'selected' : '' }}>{{ $catOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="form-check m-0">
                        <input class="form-check-input" type="checkbox" name="only_anomaly" value="1" id="auditFilterAnomaly" {{ !empty($auditFilters['only_anomaly']) ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold text-danger" for="auditFilterAnomaly" title="Tampilkan aksi sensitif: Get Ready / Reset Cooldown, Adjust Manual, Hapus Data, Admin Panen, atau Beda Worker">
                            Hanya Anomali
                        </label>
                    </div>
                    <div class="d-flex gap-1 ms-auto">
                        <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        <a href="{{ route('admin.index') }}#auditSection" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>

            <!-- Tabs Audit: Log Aktivitas & Ringkasan per Orang -->
            <ul class="nav nav-pills nav-sm mb-3 gap-1" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active py-1 px-3 small fw-semibold" id="tab-audit-logs-btn" data-bs-toggle="pill" data-bs-target="#tab-audit-logs" type="button" role="tab">
                        <i class="bi bi-clock-history me-1"></i>Log Aktivitas Terbaru ({{ $auditLogs->count() }}{{ $auditLogsTotal > 100 ? ' / ' . $auditLogsTotal : '' }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-1 px-3 small fw-semibold" id="tab-audit-summary-btn" data-bs-toggle="pill" data-bs-target="#tab-audit-summary" type="button" role="tab">
                        <i class="bi bi-person-lines-fill me-1"></i>Ringkasan Operator & Admin ({{ count($auditUserSummary) }})
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: LOG AKTIVITAS -->
                <div class="tab-pane fade show active" id="tab-audit-logs" role="tabpanel">
                    <!-- Desktop Table -->
                    <div class="table-responsive d-none d-md-block border rounded" style="max-height: 390px; overflow-y: auto;" tabindex="0" aria-label="Tabel Log Aktivitas">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="ps-3">WAKTU (WIB)</th>
                                    <th>PELAKU LOGIN</th>
                                    <th>ATAS NAMA</th>
                                    <th>KATEGORI & KD</th>
                                    <th>RINGKASAN AKSI</th>
                                    <th>INDIKASI / FLAG</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($auditLogs as $log)
                                    <tr class="{{ $log->anomaly_flag ? 'table-warning bg-opacity-25' : '' }}">
                                        <td class="ps-3 text-muted text-nowrap" style="font-size: 11.5px;">
                                            {{ $log->created_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i:s') }}
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $log->actor_name }}</span>
                                            @if($log->actor_role === 'Admin')
                                                <span class="badge-role badge-role-admin ms-1">Admin</span>
                                            @else
                                                <span class="badge-role badge-role-operator ms-1">{{ $log->actor_role }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($log->credited_worker)
                                                <span class="fw-semibold {{ strcasecmp($log->credited_worker, $log->actor_name) !== 0 ? 'text-danger' : 'text-primary' }}">
                                                    {{ $log->credited_worker }}
                                                </span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge bg-secondary-subtle text-secondary border">{{ $log->category }}</span>
                                            @if($log->kd_number)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">KD #{{ $log->kd_number }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="text-dark">{{ $log->summary }}</div>
                                            @if($log->ip_address)
                                                <div class="text-muted" style="font-size: 11px;">IP: {{ $log->ip_address }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($log->anomaly_flag)
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $log->anomaly_flag }}
                                                </span>
                                            @else
                                                <span class="text-muted" style="font-size: 11px;">Normal</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="bi bi-clipboard-check d-block fs-4 mb-1 opacity-50"></i>
                                            Belum ada log aktivitas baru sejak fitur audit diaktifkan (silakan cek tab <b>Ringkasan</b> atau <b>Export Excel/CSV</b> untuk data macul, karakter, stok, gaji, & order historis).
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Log Cards -->
                    <div class="d-md-none" style="max-height: 390px; overflow-y: auto;">
                        @forelse($auditLogs as $log)
                            <div class="mobile-card {{ $log->anomaly_flag ? 'border-warning' : '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div>
                                        <span class="fw-bold text-dark">{{ $log->actor_name }}</span>
                                        <span class="badge-role {{ $log->actor_role === 'Admin' ? 'badge-role-admin' : 'badge-role-operator' }} ms-1">{{ $log->actor_role }}</span>
                                    </div>
                                    <span class="text-muted text-nowrap" style="font-size: 11px;">{{ $log->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m H:i') }}</span>
                                </div>
                                <div class="small text-dark mb-1">{{ $log->summary }}</div>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <span class="badge bg-secondary-subtle text-secondary border">{{ $log->category }}</span>
                                    @if($log->kd_number)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">KD #{{ $log->kd_number }}</span>
                                    @endif
                                    @if($log->anomaly_flag)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $log->anomaly_flag }}</span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-3 text-muted small">
                                Belum ada log aktivitas baru; gunakan tombol <b>Export Excel / CSV</b> di atas untuk melihat seluruh rekap database historis.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 2: RINGKASAN SEMUA ORANG (OPERATOR + ADMIN) -->
                <div class="tab-pane fade" id="tab-audit-summary" role="tabpanel">
                    <div class="table-responsive border rounded">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">NAMA & ROLE</th>
                                    <th class="text-center">AKSI LOG</th>
                                    <th class="text-center">PANEN</th>
                                    <th class="text-center" title="Get Ready / Reset Cooldown">RESET CD</th>
                                    <th class="text-center">ADJUST +/-</th>
                                    <th class="text-center">HAPUS</th>
                                    <th class="text-center">ANOMALI</th>
                                    <th class="text-center">MACUL KD (DB)</th>
                                    <th class="text-center">MACUL CHAR (RAW)</th>
                                    <th class="text-end pe-3">TOTAL GAJI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($auditUserSummary as $uSum)
                                    <tr>
                                        <td class="ps-3">
                                            <span class="fw-bold text-dark">{{ $uSum['name'] }}</span>
                                            <span class="badge-role {{ $uSum['role'] === 'Admin' ? 'badge-role-admin' : 'badge-role-operator' }} ms-1">{{ $uSum['role'] }}</span>
                                        </td>
                                        <td class="text-center fw-semibold">{{ $uSum['total_actions'] }}</td>
                                        <td class="text-center text-success fw-semibold">{{ $uSum['panen_actions'] }}</td>
                                        <td class="text-center {{ $uSum['reset_cd_actions'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">{{ $uSum['reset_cd_actions'] }}</td>
                                        <td class="text-center {{ $uSum['adjust_actions'] > 0 ? 'text-warning fw-bold' : 'text-muted' }}">{{ $uSum['adjust_actions'] }}</td>
                                        <td class="text-center {{ $uSum['delete_actions'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">{{ $uSum['delete_actions'] }}</td>
                                        <td class="text-center">
                                            @if($uSum['anomaly_actions'] > 0)
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $uSum['anomaly_actions'] }}</span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                        <td class="text-center fw-bold text-primary">{{ $uSum['kd_stat_total'] }}x</td>
                                        <td class="text-center fw-bold text-secondary">{{ $uSum['char_stat_raw_total'] }}x</td>
                                        <td class="text-end pe-3 fw-bold text-success">Rp {{ number_format($uSum['salary_total'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="text-center py-3 text-muted">Belum ada data</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CARD JATAH KD OPERATOR, TARIF GAJI/MACUL & PENGATURAN REKAP JAM 12 MALAM -->
    @php
        $rSettings = $recapStats['settings'] ?? [];
        $allKdNumbers = $recapStats['all_kd_numbers'] ?? [];
        $operatorsList = $recapStats['operators'] ?? [];
        $kdMetaByNum = collect($recapStats['kd_recaps'] ?? [])->keyBy('kd_number');
        $payPerMaculVal = (int) ($rSettings['pay_per_macul'] ?? 0);
        $defaultDailyVal = (int) ($rSettings['daily_target_macul'] ?? 6);
    @endphp
    <div class="card mb-3" id="recapSettingsCard">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-dark">
                    <i class="bi bi-bullseye text-primary me-1"></i> Jatah KD Operator, Gaji &amp; Rekap Jam 12 Malam
                </span>
                <span class="badge {{ !empty($rSettings['daily_recap_enabled']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                    {{ !empty($rSettings['daily_recap_enabled']) ? 'Auto WA 00:00 AKTIF' : 'Auto WA MATI' }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-xs btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#collapseRecapPreview">
                    <i class="bi bi-eye me-1"></i>Preview Pesan WA
                </button>
                <form action="{{ route('admin.recapSendNow') }}" method="POST" class="m-0 d-inline" onsubmit="return confirm('Kirim rekap pengerjaan operator per jatah KD & estimasi gaji hari ini ke grup WhatsApp sekarang?');">
                    @csrf
                    <button type="submit" class="btn btn-xs btn-success fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i>Kirim Rekap Sekarang
                    </button>
                </form>
            </div>
        </div>

        <div class="card-body p-3">
            <form action="{{ route('admin.recapSettings') }}" method="POST" id="formRecapSettings">
                @csrf
                <div class="row g-2 align-items-start mb-3">
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold text-muted mb-1">GAJI / 1x MACUL (RP)</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold bg-light">Rp</span>
                            <input type="number" id="inputPayPerMacul" name="pay_per_macul" class="form-control form-control-sm fw-bold text-success" min="0" max="10000000" step="1" required value="{{ $payPerMaculVal }}" aria-label="Inputpaypermacul">
                        </div>
                        <div class="text-muted mt-1" style="font-size: 11px;">Dihitung otomatis sebagai est. gaji "kalau laku" di rekap</div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold text-muted mb-1">DEFAULT MIN / HARI</label>
                        <input type="number" id="inputDefaultDaily" name="daily_target_macul" class="form-control form-control-sm fw-bold" min="0" max="500" required value="{{ $defaultDailyVal }}" aria-label="Inputdefaultdaily">
                        <div class="text-muted mt-1" style="font-size: 11px;">
                            Auto: <b id="defaultWeeklyLabel">{{ $defaultDailyVal * 7 }}</b>/mgg · <b id="defaultMonthlyLabel">{{ $defaultDailyVal * 30 }}</b>/bln
                        </div>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold text-muted mb-1">JAM KIRIM (WIB)</label>
                        <select name="daily_recap_hour" class="form-select form-select-sm fw-semibold" aria-label="Daily Recap Hour">
                            @for($h = 0; $h <= 23; $h++)
                                <option value="{{ $h }}" {{ ((int) ($rSettings['daily_recap_hour'] ?? 0)) === $h ? 'selected' : '' }}>
                                    {{ sprintf('%02d:00', $h) }} WIB{{ $h === 0 ? ' (Jam 12 Malam)' : '' }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-6 col-md-5 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-md-3">
                        <div class="d-flex flex-column gap-1">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" name="daily_recap_enabled" value="1" id="chkDailyRecapEnabled" {{ !empty($rSettings['daily_recap_enabled']) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="chkDailyRecapEnabled">Auto Kirim saat CD Berhenti</label>
                            </div>
                            <div class="d-flex gap-3 small">
                                <label class="form-check-label">
                                    <input class="form-check-input me-1" type="checkbox" name="recap_include_weekly" value="1" {{ !empty($rSettings['recap_include_weekly']) ? 'checked' : '' }}>+ Mingguan (&times;7)
                                </label>
                                <label class="form-check-label">
                                    <input class="form-check-input me-1" type="checkbox" name="recap_include_monthly" value="1" {{ !empty($rSettings['recap_include_monthly']) ? 'checked' : '' }}>+ Bulanan (&times;30)
                                </label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3 ms-auto">
                            <i class="bi bi-save me-1"></i>Simpan Semua
                        </button>
                    </div>
                </div>

                <!-- Atur Jatah KD & Minimal Macul Harian Per Operator -->
                <div class="border rounded bg-light p-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 px-1">
                        <span class="fw-bold text-dark small">
                            <i class="bi bi-person-gear text-primary me-1"></i>Jatah KD &amp; Minimal Macul/Hari Per Operator
                        </span>
                        <span class="text-muted" style="font-size: 11px;">
                            Isi minimal macul/hari di KD yg dipegang (<b>0</b> = tdk dipegang). Seminggu (&times;7), Sebulan (&times;30) &amp; Gaji dihitung otomatis!
                        </span>
                    </div>

                    @forelse($operatorsList as $op)
                        @php
                            $opName = $op['name'];
                            $assignedMap = $op['assigned_kd_map'] ?? [];
                            $hasCustom = !empty($op['has_custom_assignments']);
                            $opDailyTarget = (int) ($op['daily_target'] ?? 0);
                            $opWeeklyTarget = (int) ($op['weekly_target'] ?? ($opDailyTarget * 7));
                            $opMonthlyTarget = (int) ($op['monthly_target'] ?? ($opDailyTarget * 30));
                            $opSalaryTarget = (int) ($op['daily_target_salary'] ?? 0);
                        @endphp
                        <div class="bg-white border rounded mb-2 p-2 op-matrix-card" data-op-name="{{ $opName }}">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-dark">
                                        <i class="bi bi-person-badge text-primary me-1"></i>{{ $opName }}
                                    </span>
                                    <span class="badge op-mode-badge {{ $hasCustom ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                                        {{ $hasCustom ? count($assignedMap) . ' KD Khusus' : 'Ikut Default' }}
                                    </span>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 11.5px;">
                                    <span class="badge bg-light text-dark border">
                                        Min/Hari: <b class="op-calc-daily">{{ $opDailyTarget }}x</b>
                                    </span>
                                    <span class="badge bg-light text-dark border">
                                        Minggu (&times;7): <b class="op-calc-weekly text-primary">{{ $opWeeklyTarget }}x</b>
                                    </span>
                                    <span class="badge bg-light text-dark border">
                                        Bulan (&times;30): <b class="op-calc-monthly text-primary">{{ $opMonthlyTarget }}x</b>
                                    </span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        Potensi Gaji/Hr: <b class="op-calc-salary">Rp {{ number_format($opSalaryTarget, 0, ',', '.') }}</b>
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                @foreach($allKdNumbers as $kdN)
                                    @php
                                        $val = (int) ($assignedMap[$kdN] ?? 0);
                                        $kMeta = $kdMetaByNum->get($kdN);
                                        $isKdMuted = !empty($kMeta['is_muted']);
                                    @endphp
                                    <div class="border rounded p-1 text-center op-kd-box {{ $val > 0 ? 'border-primary bg-primary-subtle' : 'bg-light' }}" style="width: 92px;">
                                        <div class="fw-bold text-nowrap {{ $val > 0 ? 'text-primary' : 'text-muted' }}" style="font-size: 11px;">
                                            KD #{{ $kdN }}@if($isKdMuted) <span class="text-warning" title="Bot sedang Tidur">&#9679;</span>@endif
                                        </div>
                                        <input type="number"
                                               name="op_kd_targets[{{ $opName }}][{{ $kdN }}]"
                                               value="{{ $val }}"
                                               min="0" max="500"
                                               class="form-control form-control-sm text-center fw-bold mt-1 py-0 op-kd-input"
                                               style="height: 26px; font-size: 12px;"
                                               title="Target minimal harian {{ $opName }} di KD #{{ $kdN }} (0 = tidak dipegang)" aria-label="Target harian {{ $opName }} di KD {{ $kdN }}">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-3 text-muted small">
                            Belum ada akun Operator terdaftar. Tambahkan user Operator terlebih dahulu untuk mengatur jatah KD.
                        </div>
                    @endforelse
                </div>
            </form>

            @if(!empty($rSettings['daily_recap_last_sent_at']))
                <div class="text-muted mt-2" style="font-size: 11px;">
                    <i class="bi bi-check-circle text-success me-1"></i>Rekap WA terakhir terkirim: <b>{{ $rSettings['daily_recap_last_sent_at'] }}</b> (Periode tgl: {{ $rSettings['daily_recap_last_sent_date'] ?: '-' }})
                </div>
            @endif

            <div class="collapse mt-3" id="collapseRecapPreview">
                <pre class="bg-light border rounded p-3 mb-0 small" style="white-space: pre-wrap; font-family: inherit; font-size: 12px;">{{ $recapPreviewText ?? '' }}</pre>
            </div>
        </div>
    </div>

    <!-- CARD PAYDAY OTOMATIS (CATAT GAJI DARI REKAP MACUL KE BUKU GAJI) -->
    <div class="card mb-3" id="paydayBox">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
            <span class="fw-bold text-dark">
                <i class="bi bi-cash-stack text-success me-1"></i> Catat Payday Gaji Otomatis (Dari Hasil Macul)
            </span>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                Tarif Aktif: Rp {{ number_format($payPerMaculVal, 0, ',', '.') }} / macul
            </span>
        </div>
        <div class="card-body p-3">
            @if($payPerMaculVal > 0)
                <form action="{{ route('admin.payday') }}" method="POST" onsubmit="return confirm('Catat transaksi Payday ini langsung ke Buku Gaji (/stok)?');" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold text-muted mb-1">OPERATOR</label>
                        <select name="worker_name" class="form-select form-select-sm fw-semibold" aria-label="Worker Name">
                            <option value="ALL">Semua Operator ({{ count($operatorsList) }})</option>
                            @foreach($operatorsList as $op)
                                <option value="{{ $op['name'] }}">{{ $op['name'] }} (Hr: {{ $op['daily_macul'] ?? 0 }}x | Mgg: {{ $op['weekly_macul'] ?? 0 }}x)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold text-muted mb-1">PERIODE HITUNG</label>
                        <select name="period" class="form-select form-select-sm fw-semibold" aria-label="Period">
                            <option value="week">Minggu Ini (Est. Tim: Rp {{ number_format($recapStats['totals']['weekly_salary'] ?? 0, 0, ',', '.') }})</option>
                            <option value="day">Hari Ini (Est. Tim: Rp {{ number_format($recapStats['totals']['daily_salary'] ?? 0, 0, ',', '.') }})</option>
                            <option value="yesterday">Kemarin (Est. Tim: Rp {{ number_format($recapStats['totals']['yesterday_salary'] ?? 0, 0, ',', '.') }})</option>
                            <option value="month">Bulan Ini (Est. Tim: Rp {{ number_format($recapStats['totals']['monthly_salary'] ?? 0, 0, ',', '.') }})</option>
                        </select>
                    </div>
                    <div class="col-8 col-md-4">
                        <label class="form-label fw-bold text-muted mb-1">CATATAN PAYDAY (OPSIONAL)</label>
                        <input type="text" name="custom_note" class="form-control form-control-sm" placeholder="Contoh: Gajian Minggu #1" aria-label="Custom Note">
                    </div>
                    <div class="col-4 col-md-2">
                        <button type="submit" class="btn btn-sm btn-success fw-bold w-100">
                            <i class="bi bi-check2-circle me-1"></i>Bukukan
                        </button>
                    </div>
                </form>
            @else
                <div class="text-muted small mb-0">
                    <i class="bi bi-info-circle text-primary me-1"></i>Isi terlebih dahulu <b>GAJI / 1x MACUL (RP)</b> di pengaturan atas untuk memakai Payday otomatis.
                </div>
            @endif
        </div>
    </div>

    <!-- CARD IDENTITAS OPERATOR WHATSAPP (ANTI-KETUKAR ORANG) -->
    <div class="card mb-3" id="waIdentityBox">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 py-2">
            <span class="fw-bold text-dark">
                <i class="bi bi-whatsapp text-success me-1"></i> Identitas Operator WhatsApp (Anti-Ketukar Orang)
            </span>
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                Bisa pakai !saya di WA atau atur di sini
            </span>
        </div>
        <div class="card-body p-3">
            <div class="alert alert-light border small py-2 px-3 mb-3 text-muted">
                <i class="bi bi-shield-check text-success me-1"></i>
                Bot membedakan operator dari <b>Nomor WA Tertaut</b> (paling akurat), lalu <b>Nama / Alias WA</b>, lalu kecocokan unik email akun.
                Jika pengirim WA belum dikenali sama sekali, bot akan meminta tautan <code>!saya NamaOperator</code> dan <b>tidak akan asal masuk ke Therta</b>.
            </div>

            <form action="{{ route('admin.waIdentities') }}" method="POST" class="mb-3">
                @csrf
                <input type="hidden" name="mode" value="save_all">
                <div class="row g-2">
                    @foreach($waOperatorConfigs as $opCfg)
                        <div class="col-12 col-md-6">
                            <div class="border rounded p-2 px-3 bg-light h-100">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold text-dark small"><i class="bi bi-person-badge text-primary me-1"></i> {{ $opCfg['name'] }}</span>
                                    <span class="text-muted" style="font-size: 11px;">{{ $opCfg['email'] }}</span>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-bold text-muted mb-1" style="font-size: 10.5px;">ALIAS / NAMA PROFIL WA (pisah koma)</label>
                                    <input type="text" name="aliases[{{ $opCfg['name'] }}]" value="{{ $opCfg['aliases_str'] }}" class="form-control form-control-sm" placeholder="Contoh: Rois, Boss" aria-label="Alias WA {{ $opCfg['name'] }}">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-bold text-muted mb-1" style="font-size: 10.5px;">TAMBAH NOMOR WA MANUAL</label>
                                    <input type="text" name="add_phones[{{ $opCfg['name'] }}]" class="form-control form-control-sm" placeholder="08xxx / 628xxx (opsional)" aria-label="Nomor HP WA {{ $opCfg['name'] }}">
                                </div>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <span class="text-muted me-1" style="font-size: 11px;">Tertaut:</span>
                                    @forelse($opCfg['phones'] as $boundPhone)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1">
                                            +{{ $boundPhone }}
                                        </span>
                                    @empty
                                        <span class="text-muted fst-italic" style="font-size: 11px;">Belum ada nomor</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex justify-content-end mt-2">
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan Alias &amp; Nomor WA
                    </button>
                </div>
            </form>

            @php
                $allBoundPhones = [];
                foreach ($waOperatorConfigs as $opCfg) {
                    foreach ($opCfg['phones'] as $bp) {
                        $allBoundPhones[] = ['phone' => $bp, 'worker' => $opCfg['name']];
                    }
                }
            @endphp

            @if(!empty($allBoundPhones))
                <div class="border-top pt-2 mb-3">
                    <div class="fw-bold text-muted mb-1" style="font-size: 11px;">KELOLA NOMOR TERTAUT SAAT INI:</div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($allBoundPhones as $bpItem)
                            <form action="{{ route('admin.waIdentities') }}" method="POST" class="d-inline m-0" data-confirm="Lepas tautan nomor +{{ $bpItem['phone'] }} dari {{ $bpItem['worker'] }}?">
                                @csrf
                                <input type="hidden" name="mode" value="unbind_phone">
                                <input type="hidden" name="phone" value="{{ $bpItem['phone'] }}">
                                <button type="submit" class="btn btn-xs btn-outline-success d-inline-flex align-items-center gap-1" title="Klik untuk melepas tautan">
                                    <span>+{{ $bpItem['phone'] }} → <b>{{ $bpItem['worker'] }}</b></span>
                                    <i class="bi bi-x-circle text-danger"></i>
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!empty($waSeenList))
                <div class="border-top pt-2">
                    <div class="fw-bold text-muted mb-2" style="font-size: 11px;">KONTAK WA TERDETEKSI DARI CHAT ({{ count($waSeenList) }}):</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                            <thead class="table-light text-muted">
                                <tr>
                                    <th>NAMA / NOMOR WA</th>
                                    <th>CHAT TERAKHIR</th>
                                    <th>DETEKSI BOT</th>
                                    <th class="text-end">TAUTKAN CEPAT</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($waSeenList as $seen)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $seen['raw_name'] }}</div>
                                            <div class="text-muted" style="font-size: 11px;">{{ $seen['phone'] !== '' ? '+' . $seen['phone'] : 'Nomor tidak dikirim webhook' }}</div>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 240px;">{{ $seen['last_message'] ?: '-' }}</div>
                                            <div class="text-muted" style="font-size: 10.5px;">{{ $seen['last_seen_at'] }}</div>
                                        </td>
                                        <td>
                                            @if($seen['matched'])
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    {{ $seen['resolved_worker'] }} ({{ $seen['via'] }})
                                                </span>
                                            @else
                                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                                                    Belum Tertaut
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($seen['phone'] !== '')
                                                <form action="{{ route('admin.waIdentities') }}" method="POST" class="d-inline-flex gap-1 align-items-center m-0">
                                                    @csrf
                                                    <input type="hidden" name="mode" value="quick_bind">
                                                    <input type="hidden" name="phone" value="{{ $seen['phone'] }}">
                                                    <select name="worker_name" class="form-select form-select-sm py-0" style="width: auto; font-size: 11.5px;" aria-label="Worker Name">
                                                        @foreach($waOperatorConfigs as $opOpt)
                                                            <option value="{{ $opOpt['name'] }}" {{ $seen['matched'] && $seen['resolved_worker'] === $opOpt['name'] ? 'selected' : '' }}>{{ $opOpt['name'] }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn btn-xs btn-outline-primary fw-semibold">Tautkan</button>
                                                </form>
                                            @else
                                                <span class="text-muted" style="font-size: 11px;">Gunakan Alias WA</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- CARD 1: Manajemen Pengguna -->
    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between py-2">
            <span class="small fw-bold text-dark">
                <i class="bi bi-people text-primary me-1"></i> Manajemen Pengguna
            </span>
            <span class="badge bg-secondary-subtle text-secondary border small">{{ $users->count() }} Akun</span>
        </div>
        
        <div class="card-body p-2 p-md-0">
            <!-- Tampilan Desktop (Tabel Rapi) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-3" style="width: 40px;">#</th>
                            <th>NAMA & EMAIL</th>
                            <th>STATUS</th>
                            <th>BERGABUNG</th>
                            <th class="text-center" style="width: 240px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $i => $user)
                        <tr class="{{ $user->id === auth()->id() ? 'table-warning bg-opacity-25' : '' }}">
                            <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold {{ $user->is_admin ? 'user-avatar-admin' : 'user-avatar-op' }}"
                                         style="width:32px;height:32px;font-size:13px;">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">
                                            {{ $user->name }}
                                            @if($user->id === auth()->id())
                                                <span class="badge bg-warning text-dark ms-1" style="font-size: 10px;">Kamu</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: 11px;">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($user->is_admin)
                                    <span class="badge-role badge-role-admin"><i class="bi bi-shield-fill-check"></i> Admin</span>
                                @else
                                    <span class="badge-role badge-role-operator"><i class="bi bi-person"></i> Operator</span>
                                @endif
                            </td>
                            <td><span class="text-muted" style="font-size: 11px;">{{ $user->created_at ? $user->created_at->diffForHumans() : '-' }}</span></td>
                            <td class="text-center">
                                @if($user->id !== auth()->id())
                                    <div class="d-flex gap-1 justify-content-center">
                                        <!-- Reset Password -->
                                        <button type="button" class="btn btn-xs btn-outline-warning text-dark js-reset-password-btn"
                                                title="Reset Sandi"
                                                data-user-id="{{ $user->id }}"
                                                data-user-name="{{ $user->name }}">
                                            <i class="bi bi-key-fill me-1"></i> Sandi
                                        </button>
                                        <!-- Toggle Admin -->
                                        <form action="/admin/user/{{ $user->id }}/toggle-admin" method="POST" class="d-inline m-0"
                                              data-confirm="Ubah status {{ $user->name }} jadi {{ $user->is_admin ? 'Operator' : 'Admin' }}?">
                                            @csrf
                                            <button type="submit" class="btn btn-xs {{ $user->is_admin ? 'btn-outline-secondary' : 'btn-outline-primary' }}">
                                                <i class="bi {{ $user->is_admin ? 'bi-person-dash' : 'bi-shield-plus' }}"></i>
                                                {{ $user->is_admin ? 'Jadikan Op' : 'Jadikan Admin' }}
                                            </button>
                                        </form>
                                        <!-- Hapus User -->
                                        <form action="/admin/user/{{ $user->id }}/delete" method="POST" class="d-inline m-0"
                                              data-confirm="⚠️ Yakin hapus user {{ $user->name }}? Aksi ini tidak bisa dibatalkan!">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger" aria-label="Hapus Item">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-muted small" style="font-size: 11px;"><i class="bi bi-lock me-1"></i> Akun Utama</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-3 text-muted">Belum ada user terdaftar</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Mobile (Card List Praktis & Ramah Jari HP) -->
            <div class="d-md-none">
                @forelse($users as $user)
                <div class="mobile-card {{ $user->id === auth()->id() ? 'border-warning' : '' }}">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold {{ $user->is_admin ? 'user-avatar-admin' : 'user-avatar-op' }}"
                                 style="width:36px;height:36px;font-size:14px;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 14px;">
                                    {{ $user->name }}
                                    @if($user->id === auth()->id())
                                        <span class="badge bg-warning text-dark ms-1" style="font-size: 10.5px;">Kamu</span>
                                    @endif
                                </div>
                                <div class="text-muted small" style="font-size: 11px;">{{ $user->email }}</div>
                            </div>
                        </div>
                        <div>
                            @if($user->is_admin)
                                <span class="badge-role badge-role-admin"><i class="bi bi-shield-fill-check"></i> Admin</span>
                            @else
                                <span class="badge-role badge-role-operator"><i class="bi bi-person"></i> Operator</span>
                            @endif
                        </div>
                    </div>

                    @if($user->id !== auth()->id())
                    <div class="d-flex gap-1 pt-2 border-top mt-2">
                        <button type="button" class="btn btn-sm btn-outline-warning text-dark flex-grow-1 fw-semibold py-1 js-reset-password-btn"
                                style="font-size: 11px;"
                                data-user-id="{{ $user->id }}"
                                data-user-name="{{ $user->name }}">
                            <i class="bi bi-key-fill me-1"></i> Reset Sandi
                        </button>
                        <form action="/admin/user/{{ $user->id }}/toggle-admin" method="POST" class="d-inline m-0 flex-grow-1"
                              data-confirm="Ubah status {{ $user->name }} jadi {{ $user->is_admin ? 'Operator' : 'Admin' }}?">
                            @csrf
                            <button type="submit" class="btn btn-sm {{ $user->is_admin ? 'btn-outline-secondary' : 'btn-outline-primary' }} w-100 fw-semibold py-1"
                                    style="font-size: 11px;">
                                <i class="bi {{ $user->is_admin ? 'bi-person-dash' : 'bi-shield-plus' }} me-1"></i>
                                {{ $user->is_admin ? 'Jadikan Op' : 'Jadikan Admin' }}
                            </button>
                        </form>
                        <form action="/admin/user/{{ $user->id }}/delete" method="POST" class="d-inline m-0"
                              data-confirm="⚠️ Yakin hapus user {{ $user->name }}?">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                    @else
                    <div class="text-muted small text-center pt-2 border-top mt-2" style="font-size: 11px;">
                        <i class="bi bi-lock me-1"></i> Akun aktif kamu saat ini
                    </div>
                    @endif
                </div>
                @empty
                <div class="text-center py-3 text-muted small">Belum ada user terdaftar</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- CARD 2: Adjust Macul Karakter -->
    <div class="card mb-4" id="adminCharSection" data-workers="{{ json_encode($workers) }}">
        <div class="card-header py-2">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small fw-bold text-dark">
                    <i class="bi bi-hammer text-success me-1"></i> Adjust Macul Karakter
                </span>
                <span class="badge bg-success-subtle text-success border border-success-subtle small">{{ $characters->count() }} Char</span>
            </div>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="filterCharInput" class="form-control border-start-0 border-end-0" placeholder="Ketik IGN atau Nomor KD..." onkeyup="filterCharacters(this.value)" aria-label="Filtercharinput">
                <button class="btn btn-outline-secondary border-start-0" type="button" onclick="document.getElementById('filterCharInput').value=''; filterCharacters('');" title="Hapus pencarian">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        </div>

        <div class="card-body p-2 p-md-0">
            <!-- Tampilan Desktop (Tabel Rapi) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0" id="tabel-macul" style="font-size: 13px;">
                    <thead class="table-light text-muted">
                        <tr>
                            <th class="ps-3">IGN KARAKTER</th>
                            <th style="width: 90px;">KD</th>
                            <th style="width: 120px;">TOTAL MACUL</th>
                            <th>DETAIL PER OPERATOR JOKI</th>
                            <th class="text-center" style="width: 100px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($characters as $char)
                        <tr id="char-row-{{ $char->id }}" class="char-item" data-ign="{{ strtolower($char->ign) }}" data-kd="{{ $char->kd_number }}">
                            <td class="ps-3">
                                <div class="fw-bold text-dark">{{ $char->ign }}</div>
                                <div class="text-muted small" style="font-size: 11px;">
                                    {{ $char->gameAccount->email ?? '-' }}
                                    @if($char->gameAccount)
                                        <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1" data-copy="{{ $char->gameAccount->email }}" data-copy-label="Email ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Email"><i class="bi bi-clipboard text-primary"></i></button>
                                        @if($char->gameAccount->password)
                                            <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1 text-warning" data-copy="{{ $char->gameAccount->password }}" data-copy-label="Password ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Sandi"><i class="bi bi-key-fill"></i></button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">KD #{{ $char->kd_number }}</span>
                            </td>
                            <td>
                                <span class="fw-bold text-success fs-6" id="total-{{ $char->id }}">{{ $char->farm_count }}</span>x Macul
                            </td>
                            <td>
                                @if(!empty($char->farmer_stats))
                                    @foreach($char->farmer_stats as $worker => $cnt)
                                        @if($cnt > 0)
                                        <span class="farm-pill">
                                            <i class="bi bi-person text-secondary"></i> {{ $worker }}: <strong class="text-primary">{{ $cnt }}x</strong>
                                        </span>
                                        @endif
                                    @endforeach
                                @else
                                    <span class="text-muted fst-italic small" style="font-size: 11px;">Belum ada log</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-xs btn-outline-success fw-semibold js-adjust-btn"
                                        data-char-id="{{ $char->id }}"
                                        data-char-ign="{{ $char->ign }}"
                                        data-farmer-stats="{{ json_encode($char->farmer_stats ?? []) }}">
                                    <i class="bi bi-pencil-square me-1"></i> Adjust
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada karakter terdaftar</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Mobile (Card List Super Ringkas & Nyaman di Layar HP) -->
            <div class="d-md-none" id="mobile-char-list">
                @forelse($characters as $char)
                <div class="mobile-card char-item" data-ign="{{ strtolower($char->ign) }}" data-kd="{{ $char->kd_number }}">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">{{ $char->ign }}</div>
                            <div class="text-muted" style="font-size: 11px;">
                                {{ $char->gameAccount->email ?? '-' }}
                                @if($char->gameAccount)
                                    <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1" data-copy="{{ $char->gameAccount->email }}" data-copy-label="Email ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Email"><i class="bi bi-clipboard text-primary"></i></button>
                                    @if($char->gameAccount->password)
                                        <button type="button" class="btn btn-xs btn-link p-0 text-decoration-none btn-copy-cred ms-1 text-warning" data-copy="{{ $char->gameAccount->password }}" data-copy-label="Password ({{ $char->gameAccount->email }})" data-copy-compact title="Salin Sandi"><i class="bi bi-key-fill"></i></button>
                                    @endif
                                @endif
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1" style="font-size: 11px;">KD #{{ $char->kd_number }}</span>
                            <span class="badge bg-success text-white fw-bold" id="total-mob-{{ $char->id }}" style="font-size: 11px;">{{ $char->farm_count }}x</span>
                        </div>
                    </div>

                    <!-- Breakdown Workers -->
                    <div class="mb-2">
                        @if(!empty($char->farmer_stats))
                            @foreach($char->farmer_stats as $worker => $cnt)
                                @if($cnt > 0)
                                <span class="farm-pill">
                                    <i class="bi bi-person text-secondary"></i> {{ $worker }}: <b class="text-primary">{{ $cnt }}x</b>
                                </span>
                                @endif
                            @endforeach
                        @else
                            <span class="text-muted fst-italic" style="font-size: 11px;">Belum ada riwayat macul</span>
                        @endif
                    </div>

                    <!-- Tombol Adjust Thumb-Friendly -->
                    <button type="button" class="btn btn-sm btn-outline-success w-100 fw-bold py-1 js-adjust-btn" style="font-size: 12px;"
                            data-char-id="{{ $char->id }}"
                            data-char-ign="{{ $char->ign }}"
                            data-farmer-stats="{{ json_encode($char->farmer_stats ?? []) }}">
                        <i class="bi bi-sliders me-1"></i> Atur / Adjust Log Macul
                    </button>
                </div>
                @empty
                <div class="text-center py-3 text-muted small">Belum ada karakter terdaftar</div>
                @endforelse
            </div>
        </div>
    </div>

</div><!-- /.content -->

<!-- Modal Adjust Macul (Tetap Menggunakan ID & Struktur yang Sama Persis) -->
<div class="modal fade" id="adjustModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-hammer me-1"></i> Adjust Macul: <span id="modal-char-name"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3" id="modal-body-content">
                <!-- diisi via JS -->
            </div>
            <div class="modal-footer p-2 bg-light">
                <button type="button" class="btn btn-sm btn-secondary w-100" data-bs-dismiss="modal">Selesai / Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-key-fill me-1"></i> Reset Sandi User</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formResetPassword" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">Ganti password untuk user: <strong id="resetTargetUser" class="text-dark"></strong></p>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-muted">PASSWORD BARU</label>
                        <input type="text" name="password" class="form-control form-control-sm" required minlength="6" placeholder="Minimal 6 karakter" value="password123" aria-label="Password">
                    </div>
                </div>
                <div class="modal-footer p-2 bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning fw-bold"><i class="bi bi-check-circle me-1"></i> Simpan Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/satset.js?v={{ @filemtime(public_path('js/satset.js')) ?: 1 }}"></script>
<script>
const adjustModal = new bootstrap.Modal(document.getElementById('adjustModal'));

function showAdjustModal(charId, charName, farmerStats, allWorkers) {
    document.getElementById('modal-char-name').textContent = charName;

    // Gabungkan worker yang sudah ada di stats + semua user terdaftar
    const workerSet = new Set([...Object.keys(farmerStats), ...allWorkers]);
    const workers = [...workerSet];

    let html = `<div class="mb-2 text-muted small" style="font-size: 11px;"><i class="bi bi-info-circle me-1"></i> Gunakan tombol +/- atau ketik angka custom untuk mengatur hitungan panen joki.</div>`;

    if (workers.length === 0) {
        html += `<div class="text-center py-3 text-muted small">Belum ada operator joki terdaftar.</div>`;
    }

    workers.forEach(worker => {
        const current = farmerStats[worker] ?? 0;
        const key = worker.replace(/\s/g,'_');
        html += `
        <div class="border rounded p-2 mb-2 bg-light">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="fw-bold small text-dark"><i class="bi bi-person-fill text-primary me-1"></i> ${worker}</span>
                <span class="badge bg-success" id="badge-${charId}-${key}">${current}x Macul</span>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-1 flex-wrap">
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-outline-danger btn-sm px-2 py-1" onclick="doAdjust(${charId}, '${worker}', 'decrement', 0)" title="Kurangi 1">
                        <i class="bi bi-dash"></i> 1
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm px-2 py-1" onclick="doAdjust(${charId}, '${worker}', 'increment', 0)" title="Tambah 1">
                        <i class="bi bi-plus"></i> 1
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm px-2 py-1" title="Reset ke 0" onclick="if(confirm('Reset macul ${worker} untuk char ini?')) doAdjust(${charId}, '${worker}', 'reset', 0)">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                </div>
                <div class="input-group input-group-sm" style="width:115px;">
                    <input type="number" id="set-input-${charId}-${key}"
                           class="form-control text-center px-1" value="${current}" min="0" placeholder="0" aria-label="Set-Input-${Charid}-${Key}">
                    <button type="button" class="btn btn-primary px-2" onclick="setFarm(${charId}, '${worker}')">Set</button>
                </div>
            </div>
        </div>`;
    });

    document.getElementById('modal-body-content').innerHTML = html;
    adjustModal.show();
}

function doAdjust(charId, worker, action, count) {
    fetch(`/admin/char/${charId}/adjust-farm`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({ action, worker, count })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const key = worker.replace(/\s/g, '_');
            const badge = document.getElementById(`badge-${charId}-${key}`);
            if (badge) badge.textContent = (data.farmer_stats[worker] ?? 0) + 'x Macul';

            const input = document.getElementById(`set-input-${charId}-${key}`);
            if (input) input.value = data.farmer_stats[worker] ?? 0;

            // Update total di tabel & card mobile
            const total = document.getElementById(`total-${charId}`);
            if (total) total.textContent = data.farm_count;
            const totalMob = document.getElementById(`total-mob-${charId}`);
            if (totalMob) totalMob.textContent = data.farm_count + 'x';

            showToast(data.message, 'success');
        } else {
            showToast('Gagal update!', 'danger');
        }
    })
    .catch(() => showToast('Terjadi error!', 'danger'));
}

function setFarm(charId, worker) {
    const key = worker.replace(/\s/g, '_');
    const input = document.getElementById(`set-input-${charId}-${key}`);
    const count = parseInt(input?.value || '0');
    doAdjust(charId, worker, 'set', count);
}

function showToast(msg, type) {
    const t = document.createElement('div');
    t.className = `alert alert-${type} alert-dismissible fade show position-fixed bottom-0 end-0 m-3 shadow`;
    t.style.zIndex = '9999';
    t.innerHTML = msg + `<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 3000);
}

function showResetPasswordModal(userId, userName) {
    document.getElementById('formResetPassword').action = `/admin/user/${userId}/reset-password`;
    document.getElementById('resetTargetUser').innerText = userName;
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}

function filterCharacters(keyword) {
    const q = keyword.toLowerCase().trim();
    document.querySelectorAll('.char-item').forEach(el => {
        const ign = el.getAttribute('data-ign') || '';
        const kd = el.getAttribute('data-kd') || '';
        if (ign.includes(q) || kd.includes(q)) {
            el.style.display = '';
        } else {
            el.style.display = 'none';
        }
    });
}

// Sinkronkan filter tanggal/pelaku/kategori/anomali dengan tombol Export Excel & CSV tanpa submit form
function syncAuditExportUrls() {
    const params = new URLSearchParams();
    const fromVal = document.getElementById('auditFilterFrom')?.value || '';
    const toVal = document.getElementById('auditFilterTo')?.value || '';
    const actorVal = document.getElementById('auditFilterActor')?.value || 'ALL';
    const catVal = document.getElementById('auditFilterCategory')?.value || 'ALL';
    const anomalyChecked = document.getElementById('auditFilterAnomaly')?.checked;

    if (fromVal) params.set('from', fromVal);
    if (toVal) params.set('to', toVal);
    if (actorVal && actorVal !== 'ALL') params.set('actor', actorVal);
    if (catVal && catVal !== 'ALL') params.set('category', catVal);
    if (anomalyChecked) params.set('only_anomaly', '1');

    const baseUrl = document.getElementById('btnExportXlsx')?.getAttribute('data-export-base') || '/admin/export';
    const xlsxBtn = document.getElementById('btnExportXlsx');
    if (xlsxBtn) {
        const p = new URLSearchParams(params);
        p.set('format', 'xlsx');
        xlsxBtn.href = baseUrl + '?' + p.toString();
    }
    document.querySelectorAll('.btn-export-csv').forEach(link => {
        const p = new URLSearchParams(params);
        p.set('format', 'csv');
        p.set('dataset', link.getAttribute('data-dataset') || 'activity');
        link.href = baseUrl + '?' + p.toString();
    });
}

['auditFilterFrom', 'auditFilterTo', 'auditFilterActor', 'auditFilterCategory', 'auditFilterAnomaly'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('change', syncAuditExportUrls);
});
syncAuditExportUrls();

// Kalkulasi real-time target mingguan (x7), bulanan (x30) & potensi gaji/hari saat admin mengubah input
function formatRp(num) {
    return 'Rp ' + Math.max(0, Math.round(num || 0)).toLocaleString('id-ID');
}

function syncOperatorRecapProjections() {
    const rate = Math.max(0, parseInt(document.getElementById('inputPayPerMacul')?.value || '0', 10) || 0);
    const defaultDaily = Math.max(0, parseInt(document.getElementById('inputDefaultDaily')?.value || '0', 10) || 0);

    const wDef = document.getElementById('defaultWeeklyLabel');
    const mDef = document.getElementById('defaultMonthlyLabel');
    if (wDef) wDef.textContent = (defaultDaily * 7).toLocaleString('id-ID');
    if (mDef) mDef.textContent = (defaultDaily * 30).toLocaleString('id-ID');

    document.querySelectorAll('.op-matrix-card').forEach(card => {
        let sumDaily = 0;
        let activeKdCount = 0;

        card.querySelectorAll('.op-kd-input').forEach(inp => {
            const val = Math.max(0, parseInt(inp.value || '0', 10) || 0);
            const box = inp.closest('.op-kd-box');
            const label = box ? box.querySelector('div') : null;
            if (val > 0) {
                sumDaily += val;
                activeKdCount++;
                if (box) {
                    box.classList.add('border-primary', 'bg-primary-subtle');
                    box.classList.remove('bg-light');
                }
                if (label) {
                    label.classList.add('text-primary');
                    label.classList.remove('text-muted');
                }
            } else {
                if (box) {
                    box.classList.remove('border-primary', 'bg-primary-subtle');
                    box.classList.add('bg-light');
                }
                if (label) {
                    label.classList.remove('text-primary');
                    label.classList.add('text-muted');
                }
            }
        });

        const hasCustom = activeKdCount > 0;
        const effectiveDaily = hasCustom ? sumDaily : defaultDaily;
        const effectiveWeekly = effectiveDaily * 7;
        const effectiveMonthly = effectiveDaily * 30;
        const salaryTarget = effectiveDaily * rate;

        const modeBadge = card.querySelector('.op-mode-badge');
        if (modeBadge) {
            modeBadge.textContent = hasCustom ? `${activeKdCount} KD Khusus` : 'Ikut Default';
            modeBadge.className = 'badge op-mode-badge ' + (hasCustom
                ? 'bg-primary-subtle text-primary border border-primary-subtle'
                : 'bg-secondary-subtle text-secondary border');
        }

        const elDaily = card.querySelector('.op-calc-daily');
        const elWeekly = card.querySelector('.op-calc-weekly');
        const elMonthly = card.querySelector('.op-calc-monthly');
        const elSalary = card.querySelector('.op-calc-salary');

        if (elDaily) elDaily.textContent = effectiveDaily + 'x';
        if (elWeekly) elWeekly.textContent = effectiveWeekly + 'x';
        if (elMonthly) elMonthly.textContent = effectiveMonthly + 'x';
        if (elSalary) elSalary.textContent = formatRp(salaryTarget);
    });
}

document.getElementById('inputPayPerMacul')?.addEventListener('input', syncOperatorRecapProjections);
document.getElementById('inputDefaultDaily')?.addEventListener('input', syncOperatorRecapProjections);
document.querySelectorAll('.op-kd-input').forEach(inp => {
    inp.addEventListener('input', syncOperatorRecapProjections);
});

document.addEventListener('click', (e) => {
    const resetBtn = e.target.closest('.js-reset-password-btn');
    if (resetBtn) {
        showResetPasswordModal(resetBtn.dataset.userId, resetBtn.dataset.userName || '');
        return;
    }

    const adjustBtn = e.target.closest('.js-adjust-btn');
    if (adjustBtn) {
        const container = document.getElementById('adminCharSection');
        let allWorkers = [];
        let stats = {};
        try {
            allWorkers = JSON.parse(container?.dataset.workers || '[]');
        } catch (err) {
            allWorkers = [];
        }
        try {
            stats = JSON.parse(adjustBtn.dataset.farmerStats || '{}');
        } catch (err) {
            stats = {};
        }
        showAdjustModal(adjustBtn.dataset.charId, adjustBtn.dataset.charIgn || '', stats, allWorkers);
    }
});
</script>
<x-rois.command-palette app="rok-db" />
</body>
</html>
