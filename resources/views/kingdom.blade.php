<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Dashboard Stok & Gaji — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'stok', 'pageTitle' => 'Stok Kingdom'])

@php $isAdmin = $isAdmin ?? false; @endphp

<main class="content" id="rois-main-content">
    <!-- Hero Command Banner -->
    <section class="rok-hero rok-reveal">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-hero-bg-art" loading="eager">
        <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width: 240px;">
            <div class="rok-radar-shell" title="Visualisasi Kingdom Aktif">
                <canvas data-citadel-3d="radar" data-ready-count="{{ $kingdoms->count() }}" data-total-count="{{ max(4, $kingdoms->count()) }}"></canvas>
            </div>
            <div>
                <h1 class="rok-hero-title">Dashboard Stok &amp; Gaji</h1>
                <p class="rok-hero-sub">Ringkasan keuangan order, performa macul operator, dan inventaris RSS setiap kingdom.</p>
                <div class="rok-hero-meta">
                    <span class="rok-hero-stat-pill"><i class="bi bi-globe2 text-primary"></i> <b>{{ $kingdoms->count() }}</b> KD Aktif</span>
                    <span class="rok-hero-stat-pill"><i class="bi bi-hammer text-success"></i> <b>{{ $totalOverallFarm }}x</b> Total Macul</span>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-icon btn-rok-ghost btn-satset-refresh" title="Refresh" aria-label="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <button type="button" class="btn btn-sm btn-rok-primary px-3" data-bs-toggle="offcanvas" data-bs-target="#drawerTambahKd">
                <i class="bi bi-plus-lg"></i> Tambah KD
            </button>
        </div>
    </section>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 mt-1 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- 4 KPI Cards -->
    <div class="row g-3 mb-4 rok-reveal rok-reveal-d1">
        <div class="col-6 col-xl-3">
            <div class="rok-kpi">
                <div class="rok-kpi-label">
                    <span>Omzet Order Lunas</span>
                    <span class="rok-kpi-icon" style="background: var(--accent-soft); color: var(--accent);"><i class="bi bi-wallet2"></i></span>
                </div>
                <div class="rok-kpi-val text-primary">Rp {{ number_format($totalOrderRevenue ?? 0, 0, ',', '.') }}</div>
                <div class="rok-kpi-sub"><a href="/riwayat" class="text-decoration-none text-muted">Pending: <b>{{ $totalPendingOrders ?? 0 }}</b> order →</a></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="rok-kpi">
                <div class="rok-kpi-label">
                    <span>Total Gaji Terinput</span>
                    <span class="rok-kpi-icon" style="background: var(--status-ready-soft); color: var(--status-ready);"><i class="bi bi-cash-coin"></i></span>
                </div>
                <div class="rok-kpi-val text-success">Rp {{ number_format($totalOverallSalary, 0, ',', '.') }}</div>
                <div class="rok-kpi-sub">{{ count($resumeJoki) }} Operator aktif</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="rok-kpi">
                <div class="rok-kpi-label">
                    <span>Profit Bersih</span>
                    <span class="rok-kpi-icon" style="background: var(--status-cool-soft); color: var(--status-cool);"><i class="bi bi-graph-up-arrow"></i></span>
                </div>
                <div class="rok-kpi-val {{ ($netProfit ?? 0) >= 0 ? 'text-info' : 'text-danger' }}">Rp {{ number_format($netProfit ?? 0, 0, ',', '.') }}</div>
                <div class="rok-kpi-sub">Omzet Order &minus; Gaji</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="rok-kpi">
                <div class="rok-kpi-label">
                    <span>Total Panen DB</span>
                    <span class="rok-kpi-icon" style="background: var(--status-warn-soft); color: var(--status-warn);"><i class="bi bi-hammer"></i></span>
                </div>
                <div class="rok-kpi-val">{{ $totalOverallFarm }}x</div>
                <div class="rok-kpi-sub">{{ $kingdoms->count() }} Kingdom tersinkron</div>
            </div>
        </div>
    </div>

    <!-- 3-Tab Workspace -->
    <div class="rok-toolbar rok-reveal rok-reveal-d2">
        <div class="rok-segmented nav" role="tablist">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabStokDb" type="button" role="tab">
                <i class="bi bi-table"></i> Database Stok Farm
            </button>
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabStokGaji" type="button" role="tab">
                <i class="bi bi-wallet2"></i> Gaji &amp; Operator ({{ count($resumeJoki) }})
            </button>
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabStokStats" type="button" role="tab">
                <i class="bi bi-bar-chart-line-fill"></i> Statistik &amp; Grafik
            </button>
        </div>

        @if($isAdmin)
            <div class="d-flex gap-2">
                <a href="/admin#paydayBox" class="btn btn-xs btn-rok-ghost"><i class="bi bi-cash-stack"></i> Payday Otomatis</a>
                <button type="button" class="btn btn-xs btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalTambahGaji">
                    <i class="bi bi-plus-circle"></i> Input Gaji
                </button>
            </div>
        @endif
    </div>

    <div class="tab-content rok-reveal rok-reveal-d3">
        <!-- TAB 1: DATABASE STOK -->
        <div class="tab-pane fade show active" id="tabStokDb" role="tabpanel">
            <div class="card overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-table text-primary me-2"></i>Database Stok Farm</span>
                    <span class="rok-chip ready">{{ $kingdoms->count() }} KD Terdaftar</span>
                </div>
                <div class="card-body p-0">
                    <!-- Desktop Table -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Kingdom</th>
                                    <th>Jeda Macul</th>
                                    <th><span class="rok-res-pill">@include('partials.rok-icons-svg', ['name' => 'food']) Food</span></th>
                                    <th><span class="rok-res-pill">@include('partials.rok-icons-svg', ['name' => 'wood']) Wood</span></th>
                                    <th><span class="rok-res-pill">@include('partials.rok-icons-svg', ['name' => 'stone']) Stone</span></th>
                                    <th><span class="rok-res-pill">@include('partials.rok-icons-svg', ['name' => 'gold']) Gold</span></th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($kingdoms as $kd)
                                <tr>
                                    <td class="ps-4">
                                        <span class="rok-chip gold rok-mono">#{{ $kd->kd_number }}</span>
                                    </td>
                                    <td>
                                        <span class="rok-chip cool rok-mono"><i class="bi bi-clock-history"></i>{{ $kd->cooldown_hours ?? 4 }}j</span>
                                    </td>
                                    <td class="rok-mono text-success fw-semibold">{{ $kd->food }}M</td>
                                    <td class="rok-mono fw-semibold" style="color:#d99a62;">{{ $kd->wood }}M</td>
                                    <td class="rok-mono text-secondary fw-semibold">{{ $kd->stone }}M</td>
                                    <td class="rok-mono text-primary fw-semibold">{{ $kd->gold }}M</td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <a href="/stok/{{ $kd->id }}/edit" class="btn btn-xs btn-rok-ghost">Edit</a>
                                            <div class="dropdown">
                                                <button type="button" class="btn btn-xs btn-icon btn-rok-ghost" style="width:28px;height:28px;" data-bs-toggle="dropdown" aria-label="Aksi KD #{{ $kd->kd_number }}">
                                                    <i class="bi bi-three-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li>
                                                        <form action="/stok/{{ $kd->id }}/hapus" method="POST" class="m-0" data-confirm="Hapus KD #{{ $kd->kd_number }} beserta stoknya?">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item text-danger">
                                                                <i class="bi bi-trash"></i> Hapus KD
                                                            </button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="p-4">
                                        <div class="rok-empty-state border-0 bg-transparent py-3">
                                            @include('partials.rok-icons-svg', ['name' => 'empty-citadel'])
                                            <div class="fw-bold mb-1">Belum Ada Data Kingdom</div>
                                            <div class="text-muted small mb-3">Tambahkan kingdom pertama untuk mulai memantau stok RSS.</div>
                                            <button type="button" class="btn btn-sm btn-rok-primary" data-bs-toggle="offcanvas" data-bs-target="#drawerTambahKd">Tambah KD</button>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Cards -->
                    <div class="d-md-none p-3">
                        @forelse ($kingdoms as $kd)
                            <div class="p-3 rounded-3 border mb-2" style="background: rgba(11,15,23,0.5);">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rok-chip gold rok-mono">KD #{{ $kd->kd_number }}</span>
                                        <span class="rok-chip cool rok-mono">{{ $kd->cooldown_hours ?? 4 }}j</span>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <a href="/stok/{{ $kd->id }}/edit" class="btn btn-xs btn-rok-ghost">Edit</a>
                                        <form action="/stok/{{ $kd->id }}/hapus" method="POST" class="m-0" data-confirm="Hapus KD #{{ $kd->kd_number }}?">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <div class="row g-2 text-center rok-mono" style="font-size: 12px;">
                                    <div class="col-3"><div class="p-1 rounded border" style="background: var(--surface);"><div class="text-muted" style="font-size:10px;">Food</div><b class="text-success">{{ $kd->food }}M</b></div></div>
                                    <div class="col-3"><div class="p-1 rounded border" style="background: var(--surface);"><div class="text-muted" style="font-size:10px;">Wood</div><b style="color:#d99a62;">{{ $kd->wood }}M</b></div></div>
                                    <div class="col-3"><div class="p-1 rounded border" style="background: var(--surface);"><div class="text-muted" style="font-size:10px;">Stone</div><b class="text-secondary">{{ $kd->stone }}M</b></div></div>
                                    <div class="col-3"><div class="p-1 rounded border" style="background: var(--surface);"><div class="text-muted" style="font-size:10px;">Gold</div><b class="text-primary">{{ $kd->gold }}M</b></div></div>
                                </div>
                            </div>
                        @empty
                            <div class="rok-empty-state py-4">
                                @include('partials.rok-icons-svg', ['name' => 'empty-citadel'])
                                <div class="fw-bold mb-1">Belum Ada Data Kingdom</div>
                                <button type="button" class="btn btn-sm btn-rok-primary mt-2" data-bs-toggle="offcanvas" data-bs-target="#drawerTambahKd">Tambah KD</button>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: GAJI & OPERATOR -->
        <div class="tab-pane fade" id="tabStokGaji" role="tabpanel">
            <div class="d-flex flex-column gap-2 mb-4">
                @forelse($resumeJoki as $joki)
                    <div class="card p-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rok-avatar" style="width:42px;height:42px;">{{ strtoupper(substr($joki['name'], 0, 1)) }}</div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold fs-6">{{ $joki['name'] }}</span>
                                        <span class="rok-chip gold"><i class="bi bi-hammer"></i>{{ $joki['total_farm'] }}x Macul</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @forelse($joki['kd_breakdown'] as $kdStat)
                                            <span class="rok-chip cool" style="font-size: 10.5px;">KD #{{ $kdStat['kd_number'] }}: <b>{{ $kdStat['count'] }}x</b></span>
                                        @empty
                                            <span class="text-muted small">Belum ada riwayat macul</span>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="text-muted small">Total Gaji Terinput</div>
                                <div class="fs-5 fw-bold text-success rok-mono">Rp {{ number_format($joki['total_salary'], 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="rok-empty-state py-4">
                        @include('partials.rok-icons-svg', ['name' => 'empty-ledger'])
                        <div class="fw-bold mb-1">Belum Ada Operator Terdaftar</div>
                        <div class="text-muted small">Akun Admin tidak dimasukkan sebagai operator joki.</div>
                    </div>
                @endforelse
            </div>

            <div class="card overflow-hidden">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-journal-text text-primary me-1"></i> Riwayat Input Gaji</span>
                    <span class="rok-chip">{{ $salaries->count() }} Data</span>
                </div>
                <div class="card-body p-0">
                    @if($salaries->count() > 0)
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Tanggal</th>
                                        <th>Operator</th>
                                        <th>Keterangan</th>
                                        <th class="text-end">Jumlah Gaji</th>
                                        <th class="text-end pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($salaries as $sal)
                                        <tr>
                                            <td class="ps-4 text-muted">{{ $sal->date ? $sal->date->format('d M Y') : $sal->created_at->format('d M Y') }}</td>
                                            <td><b class="text-primary">{{ $sal->worker_name }}</b></td>
                                            <td>{{ $sal->notes ?: '-' }}</td>
                                            <td class="text-end fw-bold text-success rok-mono">Rp {{ number_format($sal->amount, 0, ',', '.') }}</td>
                                            <td class="text-end pe-4">
                                                @if($isAdmin)
                                                    <div class="dropdown d-inline-block">
                                                        <button type="button" class="btn btn-xs btn-icon btn-rok-ghost" style="width:28px;height:28px;" data-bs-toggle="dropdown" aria-label="Aksi gaji">
                                                            <i class="bi bi-three-dots-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li>
                                                                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalEditGaji{{ $sal->id }}">
                                                                    <i class="bi bi-pencil-fill text-warning"></i> Edit Gaji
                                                                </button>
                                                            </li>
                                                            <li>
                                                                <form action="/gaji/{{ $sal->id }}/hapus" method="POST" class="m-0" data-confirm="Hapus catatan gaji ini?">
                                                                    @csrf
                                                                    <button type="submit" class="dropdown-item text-danger">
                                                                        <i class="bi bi-trash-fill"></i> Hapus
                                                                    </button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                @else
                                                    <i class="bi bi-lock-fill text-muted" title="Admin Only"></i>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="d-md-none p-3">
                            @foreach($salaries as $sal)
                                <div class="mobile-card">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="fw-bold text-primary">{{ $sal->worker_name }}</span>
                                        <span class="fw-bold text-success rok-mono">Rp {{ number_format($sal->amount, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between small text-muted">
                                        <span>{{ $sal->date ? $sal->date->format('d M Y') : $sal->created_at->format('d M Y') }}</span>
                                        <span>{{ $sal->notes ?: '-' }}</span>
                                    </div>
                                    @if($isAdmin)
                                    <div class="d-flex gap-2 justify-content-end pt-2 border-top mt-2">
                                        <button type="button" class="btn btn-xs btn-rok-ghost" data-bs-toggle="modal" data-bs-target="#modalEditGaji{{ $sal->id }}">Edit</button>
                                        <form action="/gaji/{{ $sal->id }}/hapus" method="POST" class="m-0" data-confirm="Hapus catatan gaji ini?">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-outline-danger">Hapus</button>
                                        </form>
                                    </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @foreach($salaries as $sal)
                            <div class="modal fade" id="modalEditGaji{{ $sal->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form action="/gaji/{{ $sal->id }}/update" method="POST">
                                            @csrf
                                            <div class="modal-header">
                                                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i> Edit Catatan Gaji</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-3">
                                                <div class="mb-3">
                                                    <label class="form-label">Operator Joki</label>
                                                    <select class="form-select" name="worker_name" required>
                                                        @forelse($allWorkers as $w)
                                                            <option value="{{ $w }}" {{ $sal->worker_name == $w ? 'selected' : '' }}>{{ $w }}</option>
                                                        @empty
                                                            <option value="{{ $sal->worker_name }}" selected>{{ $sal->worker_name }}</option>
                                                        @endforelse
                                                        @if(!in_array($sal->worker_name, $allWorkers) && !empty($sal->worker_name))
                                                            <option value="{{ $sal->worker_name }}" selected>{{ $sal->worker_name }}</option>
                                                        @endif
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Nominal Gaji (Rp)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">Rp</span>
                                                        <input type="number" class="form-control rok-mono" name="amount" value="{{ (int)$sal->amount }}" required min="0">
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Keterangan</label>
                                                    <input type="text" class="form-control" name="notes" value="{{ $sal->notes }}">
                                                </div>
                                                <div>
                                                    <label class="form-label">Tanggal</label>
                                                    <input type="date" class="form-control" name="date" value="{{ $sal->date ? $sal->date->format('Y-m-d') : $sal->created_at->format('Y-m-d') }}">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-rok-ghost" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-sm btn-rok-primary">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="p-4 text-center text-muted small">Belum ada catatan input gaji.</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- TAB 3: STATISTIK & GRAFIK -->
        <div class="tab-pane fade" id="tabStokStats" role="tabpanel">
            @include('partials.operator-recap-card', ['recapStats' => $recapStats, 'recapCollapsible' => false])
        </div>
    </div>
</main>

<!-- Slide-Over Drawer: Tambah KD Manual -->
<div class="offcanvas offcanvas-end rok-drawer" tabindex="-1" id="drawerTambahKd" aria-labelledby="drawerTambahKdLabel">
    <div class="offcanvas-header">
        <div>
            <h5 class="offcanvas-title fw-bold mb-0" id="drawerTambahKdLabel"><i class="bi bi-plus-circle text-primary me-2"></i>Tambah KD Manual</h5>
            <div class="text-muted small">KD dari Database Akun sebenarnya sudah tersinkron otomatis</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-3">
        <form action="/stok/tambah" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label">Nomor KD</label>
                <div class="input-group">
                    <span class="input-group-text">#</span>
                    <input type="number" class="form-control rok-mono" name="kd_number" required placeholder="3124">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Waktu Jeda Macul (Jam)</label>
                <div class="input-group">
                    <input type="number" step="0.5" min="0.5" max="48" class="form-control rok-mono" name="cooldown_hours" value="4.0">
                    <span class="input-group-text">Jam</span>
                </div>
            </div>
            <div class="row g-2 mb-4">
                <div class="col-6">
                    <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'food']) Food (M)</label>
                    <input type="number" step="0.1" class="form-control rok-mono" name="food" value="0">
                </div>
                <div class="col-6">
                    <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'wood']) Wood (M)</label>
                    <input type="number" step="0.1" class="form-control rok-mono" name="wood" value="0">
                </div>
                <div class="col-6">
                    <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'stone']) Stone (M)</label>
                    <input type="number" step="0.1" class="form-control rok-mono" name="stone" value="0">
                </div>
                <div class="col-6">
                    <label class="form-label d-flex align-items-center gap-1">@include('partials.rok-icons-svg', ['name' => 'gold']) Gold (M)</label>
                    <input type="number" step="0.1" class="form-control rok-mono" name="gold" value="0">
                </div>
            </div>
            <button type="submit" class="btn btn-rok-primary w-100 py-2">
                <i class="bi bi-save"></i> Simpan Stok
            </button>
        </form>
    </div>
</div>

<!-- Modal Tambah Gaji Manual -->
<div class="modal fade" id="modalTambahGaji" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="/gaji/simpan" method="POST">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle text-success me-1"></i> Input Catatan Gaji Joki</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label">Pilih Operator Joki</label>
                        <select class="form-select" name="worker_name" required>
                            @forelse($allWorkers as $w)
                                <option value="{{ $w }}">{{ $w }}</option>
                            @empty
                                <option value="" disabled selected>Belum ada akun operator terdaftar</option>
                            @endforelse
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nominal Gaji (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control rok-mono" name="amount" required min="0" placeholder="500000">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan (Opsional)</label>
                        <input type="text" class="form-control" name="notes" placeholder="Gaji pokok minggu ini">
                    </div>
                    <div>
                        <label class="form-label">Tanggal</label>
                        <input type="date" class="form-control" name="date" value="{{ now()->toDateString() }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-rok-ghost" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-rok-primary">Simpan Gaji</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.rok-shell-scripts', ['includeChartJs' => true])
</body>
</html>
