<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Buku Kas & Riwayat Pengiriman - RoK Joki Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/mobile.css">
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#141d2b">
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
    </style>
    <link rel="stylesheet" href="/css/soft-theme.css?v=20261228v2">
    <script src="https://instant.page/5.2.0" type="module" integrity="sha384-jnZyxPjiCGnKDdQRvtnynQt35ypydvQSTmbVYTu29Mtxu5VEVPvyFMDZTnQMrndN"></script>
    <link rel="stylesheet" href="/shared/rois-tokens.css?v=20261228v2">
    <link rel="stylesheet" href="/shared/rois-bootstrap-bridge.css?v=20261228v2">
    <link rel="stylesheet" href="/css/rois-design-system.css?v=20261228v2">
    <script>(function(){try{var t=localStorage.getItem('rois_theme');if(!t&&window.matchMedia&&window.matchMedia('(prefers-color-scheme:dark)').matches)t='dark';if(t==='dark'){document.documentElement.classList.add('dark');document.documentElement.dataset.theme='dark';}}catch(e){}})();</script>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="rois-theme-app rois-has-ecobar">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>
<x-rois.eco-bar active="stok" />

<div class="sidebar">
    <div>
        <div class="brand"><i class="bi bi-shield-shaded"></i> RoK<span>Joki</span></div>
        <a href="/stok"><i class="bi bi-box-seam"></i> Dashboard Stok</a>
        <a href="/kalkulator"><i class="bi bi-calculator"></i> Kalkulator Pajak</a>
        <a href="/riwayat" class="active"><i class="bi bi-journal-text"></i> Buku Kas</a>
        <a href="/akun"><i class="bi bi-people"></i> Database Akun</a>
        <a href="/jadwal"><i class="bi bi-alarm"></i> Jadwal Farm (KD)</a>
        @if(auth()->check() && auth()->user()->isAdmin())
        <a href="/admin" style="color:#ffc107;"><i class="bi bi-shield-lock"></i> Panel Admin</a>
        @endif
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
        <form action="{{ route('logout') }}" method="POST" class="m-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger w-100 py-1" style="font-size: 11px;">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </div>
    @endauth
</div>

@php
    $totalKas = $orders->where('status', 'completed')->sum('total_price');
    $pendingOrders = $orders->where('status', 'pending');
    $completedOrders = $orders->where('status', 'completed');
    $kingdoms = $kingdoms ?? collect();
@endphp

<div class="content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-journal-text text-primary me-2"></i>Buku Kas & Pengiriman RSS</h3>
            <p class="text-muted small mb-0">Kelola order penjualan RSS, perhitungan pajak trading post, dan pemotongan stok otomatis</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm btn-satset-refresh d-flex align-items-center" title="Refresh Data Terbaru">
                <i class="bi bi-arrow-clockwise me-1"></i><span class="d-none d-sm-inline">Refresh</span>
            </button>
            <button type="button" class="btn btn-primary fw-bold shadow-sm d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahPesanan">
                <i class="bi bi-plus-circle-fill"></i> <span>Catat Order RSS</span>
            </button>
            <a href="/kalkulator" class="btn btn-outline-secondary btn-sm d-flex align-items-center">
                <i class="bi bi-calculator me-1"></i> Kalkulator Pajak
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Quick Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-sm-6">
            <div class="card bg-white border-0 shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 11px;">TOTAL PENDAPATAN (LUNAS)</div>
                        <div class="fs-5 fw-bold text-success mb-0 mt-1">Rp {{ number_format($totalKas, 0, ',', '.') }}</div>
                    </div>
                    <div class="bg-success-subtle text-success p-2 px-3 rounded-circle">
                        <i class="bi bi-wallet2 fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="card bg-white border-0 shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 11px;">PESANAN PENDING (OTW)</div>
                        <div class="fs-5 fw-bold text-warning mb-0 mt-1">{{ $pendingOrders->count() }} <span class="text-muted fw-normal" style="font-size: 13px;">Order</span></div>
                    </div>
                    <div class="bg-warning-subtle text-warning p-2 px-3 rounded-circle">
                        <i class="bi bi-hourglass-split fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-sm-12">
            <div class="card bg-white border-0 shadow-sm p-3 h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted fw-bold" style="font-size: 11px;">PESANAN SELESAI (SUKSES)</div>
                        <div class="fs-5 fw-bold text-primary mb-0 mt-1">{{ $completedOrders->count() }} <span class="text-muted fw-normal" style="font-size: 13px;">Order</span></div>
                    </div>
                    <div class="bg-primary-subtle text-primary p-2 px-3 rounded-circle">
                        <i class="bi bi-check2-all fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Pesanan -->
    <div class="card bg-white border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <span class="fw-bold text-dark"><i class="bi bi-cash-stack me-1 text-primary"></i> Semua Transaksi & Pengiriman</span>
            <span class="badge bg-secondary-subtle text-secondary border">Total {{ $orders->count() }} Catatan</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0 text-nowrap">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-4">TANGGAL</th>
                            <th>PEMBELI</th>
                            <th>TUJUAN</th>
                            <th>PESANAN</th>
                            <th>TAGIHAN (RP)</th>
                            <th>STATUS</th>
                            <th class="text-center pe-4">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse ($orders as $order)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $order->created_at->format('d M Y, H:i') }}</td>
                            <td class="fw-bold">{{ $order->buyer_name }}</td>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary px-2">#{{ $order->kd_number }}</span></td>
                            <td>
                                <div><span class="fw-bold text-dark">{{ $order->amount_requested }}M</span> <span class="badge bg-light text-dark border">{{ strtoupper($order->rss_type) }}</span></div>
                                <div class="small text-danger"><i class="bi bi-arrow-right-short"></i> Kirim Kotor: <b>{{ $order->amount_to_send }}M</b> (Pajak {{ $order->tax_percentage }}%)</div>
                            </td>
                            <td class="fw-bold text-success">Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
                            <td>
                                @if($order->status == 'pending')
                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Pending (OTW)</span>
                                @else
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Selesai (Lunas)</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <div class="d-flex justify-content-center align-items-center gap-1">
                                    @if($order->status == 'pending')
                                        <form action="/riwayat/{{ $order->id }}/selesai" method="POST" data-confirm="Tandai selesai? Stok {{ $order->rss_type }} di KD #{{ $order->kd_number }} akan otomatis dipotong {{ $order->amount_to_send }}M." class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary shadow-sm"><i class="bi bi-check2-all me-1"></i> Lunas &amp; Potong</button>
                                        </form>
                                    @else
                                        <form action="/riwayat/{{ $order->id }}/batal-lunas" method="POST" data-confirm="Batalkan status lunas pesanan {{ $order->buyer_name }}? Stok {{ $order->amount_to_send }}M di KD #{{ $order->kd_number }} akan dikembalikan." class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning text-dark" title="Batalkan Lunas &amp; Kembalikan Stok"><i class="bi bi-arrow-counterclockwise me-1"></i> Batal Lunas</button>
                                        </form>
                                    @endif
                                    <form action="/riwayat/{{ $order->id }}/hapus" method="POST" data-confirm="Hapus riwayat pesanan {{ $order->buyer_name }} ini?" class="m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Pesanan"><i class="bi bi-trash-fill"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-1 d-block mb-2"></i> Belum ada riwayat pesanan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Pesanan / Order RSS -->
<div class="modal fade" id="modalTambahPesanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form action="/kalkulator/simpan" method="POST" id="formTambahOrder">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-cart-plus me-2"></i>Catat Order Pengiriman RSS</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Nama Pembeli (Buyer)</label>
                            <input type="text" name="buyer_name" class="form-control" placeholder="Contoh: Sultan RoK / Budi" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Kingdom Tujuan / Asal RSS</label>
                            <select name="kd_number" id="order_kd_number" class="form-select" required>
                                <option value="">-- Pilih Kingdom --</option>
                                @foreach($kingdoms as $k)
                                    <option value="{{ $k->kd_number }}" data-food="{{ $k->food }}" data-wood="{{ $k->wood }}" data-stone="{{ $k->stone }}" data-gold="{{ $k->gold }}">
                                        KD #{{ $k->kd_number }} (F: {{ $k->food }}M | W: {{ $k->wood }}M | S: {{ $k->stone }}M | G: {{ $k->gold }}M)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <input type="radio" class="btn-check" name="order_input_mode" id="modeOrderSingle" value="single" checked>
                                <label class="btn btn-outline-primary fw-semibold" for="modeOrderSingle">1 Tipe RSS Biasa</label>
                                <input type="radio" class="btn-check" name="order_input_mode" id="modeOrderPaket" value="paket">
                                <label class="btn btn-outline-success fw-semibold" for="modeOrderPaket">
                                    <i class="bi bi-whatsapp me-1"></i>Paste Format WA (f / w / s / g)
                                </label>
                            </div>
                        </div>

                        <div class="col-12 d-none" id="boxOrderWaPaste">
                            <div class="p-3 bg-light rounded border">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <label class="form-label fw-bold small m-0 text-dark">Paste Hitungan Pengiriman WA</label>
                                    <div class="form-check form-switch m-0 small">
                                        <input class="form-check-input" type="checkbox" id="chkWaGrossMode" checked>
                                        <label class="form-check-label text-muted" for="chkWaGrossMode" style="font-size: 11px;">Angka = Kirim Kotor (Potong Pajak)</label>
                                    </div>
                                </div>
                                <textarea id="orderWaPasteBox" rows="4" class="form-control form-control-sm font-monospace bg-white mb-2" placeholder="f 2+2+3+5+6+8+9&#10;w 2 +4&#10;s 1+3&#10;g 3+5" style="font-size: 12px;"></textarea>
                                <div class="d-flex flex-wrap gap-1" id="orderWaPreviewBadges" style="font-size: 11px;">
                                    <span class="badge bg-white text-muted border">Belum ada angka F/W/S/G</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6" id="wrapSingleRssType">
                            <label class="form-label fw-bold small">Tipe Resource (RSS)</label>
                            <select name="rss_type" id="order_rss_type" class="form-select" required>
                                <option value="Food">🌾 Food (Makanan)</option>
                                <option value="Wood">🪵 Wood (Kayu)</option>
                                <option value="Stone">🪨 Stone (Batu)</option>
                                <option value="Gold">🪙 Gold (Emas)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Jumlah Bersih Diterima Buyer (M)</label>
                            <div class="input-group">
                                <input type="number" step="any" min="0.1" name="amount_requested" id="order_amount_requested" class="form-control fw-bold" placeholder="100" required>
                                <span class="input-group-text">Juta (M)</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Pajak Trading Post (%)</label>
                            <div class="input-group mb-1">
                                <input type="number" step="0.1" min="0" max="50" name="tax_percentage" id="order_tax_percentage" class="form-control fw-bold" value="8" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <div class="d-flex gap-1 flex-wrap">
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-tax" data-tax="8">8% (Maks)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-tax" data-tax="10">10%</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-tax" data-tax="15">15%</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-tax" data-tax="20">20%</button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Harga per 1M RSS (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="price_per_m" id="order_price_per_m" class="form-control fw-bold" value="2000" step="100">
                            </div>
                        </div>

                        <!-- Hidden fields to submit calculation -->
                        <input type="hidden" name="amount_to_send" id="hidden_amount_to_send" value="0">
                        <input type="hidden" name="total_price" id="hidden_total_price" value="0">
                        <input type="hidden" name="rss_type" id="hidden_paket_rss_type" value="Paket FWSG" disabled>
                        <input type="hidden" name="rss_breakdown" id="hidden_rss_breakdown" value="" disabled>

                        <!-- Kalkulasi Real-time Card -->
                        <div class="col-12 mt-3">
                            <div class="card bg-light border p-3">
                                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-calculator-fill text-primary me-1"></i>Ringkasan Pengiriman & Tagihan</h6>
                                <div class="row g-2">
                                    <div class="col-sm-4">
                                        <div class="text-muted small">Bersih Diterima Buyer:</div>
                                        <div class="fw-bold fs-6 text-dark" id="calc_net_rss">0 M</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="text-muted small">Wajib Kirim (Kotor):</div>
                                        <div class="fw-bold fs-6 text-danger" id="calc_gross_rss">0 M</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="text-muted small">Total Tagihan (Rp):</div>
                                        <div class="fw-bold fs-6 text-success" id="calc_total_bill">Rp 0</div>
                                    </div>
                                </div>
                                <div class="small text-muted mt-2 border-top pt-2">
                                    <i class="bi bi-info-circle me-1"></i> Saat order ditandai <b>Lunas</b>, stok KD tujuan akan otomatis terpotong sesuai jumlah <b>Wajib Kirim (Kotor)</b>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="bi bi-save me-1"></i> Simpan Pesanan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="/js/satset.js?v={{ @filemtime(public_path('js/satset.js')) ?: 1 }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const netInput = document.getElementById('order_amount_requested');
        const taxInput = document.getElementById('order_tax_percentage');
        const priceInput = document.getElementById('order_price_per_m');
        const hiddenToSend = document.getElementById('hidden_amount_to_send');
        const hiddenPrice = document.getElementById('hidden_total_price');
        const singleRssSelect = document.getElementById('order_rss_type');
        const wrapSingleRss = document.getElementById('wrapSingleRssType');
        const boxWaPaste = document.getElementById('boxOrderWaPaste');
        const waPasteBox = document.getElementById('orderWaPasteBox');
        const chkWaGross = document.getElementById('chkWaGrossMode');
        const waBadges = document.getElementById('orderWaPreviewBadges');
        const hiddenPaketType = document.getElementById('hidden_paket_rss_type');
        const hiddenBreakdown = document.getElementById('hidden_rss_breakdown');
        const modeSingleRadio = document.getElementById('modeOrderSingle');
        const modePaketRadio = document.getElementById('modeOrderPaket');

        const calcNet = document.getElementById('calc_net_rss');
        const calcGross = document.getElementById('calc_gross_rss');
        const calcBill = document.getElementById('calc_total_bill');

        function evalMathText(str) {
            let s = String(str || '').trim().replace(/^=\s*/, '').replace(/,/g, '.').replace(/\s+/g, '').replace(/[^0-9+\-*/.()]/g, '').replace(/[+\-*/]+$/, '');
            if (!s) return 0;
            try {
                const v = Function('"use strict"; return (' + s + ')')();
                return (typeof v === 'number' && isFinite(v)) ? Math.max(0, Math.round(v * 100) / 100) : 0;
            } catch (e) { return 0; }
        }

        function parseWaBox() {
            const aliasMap = { f: 'food', food: 'food', w: 'wood', wood: 'wood', s: 'stone', stone: 'stone', g: 'gold', gold: 'gold' };
            const sums = { food: 0, wood: 0, stone: 0, gold: 0 };
            const norm = String(waPasteBox?.value || '').replace(/\s+(?=(?:f|food|w|wood|s|stone|g|gold)\s*[:=]?\s*\d)/gi, '\n');
            norm.split(/\r?\n/).forEach(raw => {
                const m = raw.trim().match(/^(f|food|w|wood|s|stone|g|gold)\s*[:=]?\s*([0-9]+(?:[.,][0-9]+)?(?:\s*[\+\-\*\/]\s*[0-9]+(?:[.,][0-9]+)?)*)\s*m?$/i);
                if (m) {
                    const k = aliasMap[m[1].toLowerCase()];
                    if (k) sums[k] = Math.round((sums[k] + evalMathText(m[2])) * 100) / 100;
                }
            });
            return sums;
        }

        function toggleInputMode() {
            const isPaket = modePaketRadio && modePaketRadio.checked;
            if (boxWaPaste) boxWaPaste.classList.toggle('d-none', !isPaket);
            if (wrapSingleRss) wrapSingleRss.classList.toggle('d-none', isPaket);
            if (singleRssSelect) singleRssSelect.disabled = isPaket;
            if (hiddenPaketType) hiddenPaketType.disabled = !isPaket;
            if (hiddenBreakdown) hiddenBreakdown.disabled = !isPaket;
            if (netInput) netInput.readOnly = isPaket;
            recalculate();
        }

        function recalculate() {
            const tax = parseFloat(taxInput.value) || 0;
            const pricePerM = parseFloat(priceInput.value) || 0;
            const isPaket = modePaketRadio && modePaketRadio.checked;

            let net = 0;
            let gross = 0;

            if (isPaket) {
                const sums = parseWaBox();
                const taxDec = Math.max(0, Math.min(99.9, tax)) / 100;
                const isGrossInput = !chkWaGross || chkWaGross.checked;
                const grossMap = { food: 0, wood: 0, stone: 0, gold: 0 };
                const shortLbls = { food: 'F', wood: 'W', stone: 'S', gold: 'G' };
                const activeTags = [];

                ['food', 'wood', 'stone', 'gold'].forEach(k => {
                    const v = sums[k] || 0;
                    if (v > 0) {
                        if (isGrossInput) {
                            grossMap[k] = v;
                            gross += v;
                            net += v * (1 - taxDec);
                        } else {
                            const gVal = taxDec >= 1 ? v : (v / (1 - taxDec));
                            grossMap[k] = Math.round(gVal * 100) / 100;
                            gross += grossMap[k];
                            net += v;
                        }
                        activeTags.push(`<span class="badge bg-white text-dark border">${shortLbls[k]}: <b>${grossMap[k]}M</b></span>`);
                    }
                });

                net = Math.round(net * 100) / 100;
                gross = Math.round(gross * 100) / 100;
                netInput.value = net > 0 ? net : '';

                const labelParts = ['food', 'wood', 'stone', 'gold'].filter(k => grossMap[k] > 0).map(k => shortLbls[k] + ':' + grossMap[k]);
                if (hiddenPaketType) hiddenPaketType.value = labelParts.length > 0 ? labelParts.join(' ') : 'Paket FWSG';
                if (hiddenBreakdown) hiddenBreakdown.value = JSON.stringify(grossMap);
                if (waBadges) {
                    waBadges.innerHTML = activeTags.length > 0
                        ? activeTags.join('') + `<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Total Kirim: ${gross}M</span>`
                        : '<span class="badge bg-white text-muted border">Belum ada angka F/W/S/G</span>';
                }
            } else {
                net = parseFloat(netInput.value) || 0;
                if (tax < 100 && tax >= 0) {
                    gross = net / (1 - (tax / 100));
                } else {
                    gross = net;
                }
                gross = Math.round(gross * 100) / 100;
            }

            const total = Math.round(net * pricePerM);

            hiddenToSend.value = gross;
            hiddenPrice.value = total;

            calcNet.textContent = net.toLocaleString('id-ID') + ' M';
            calcGross.textContent = gross.toLocaleString('id-ID') + ' M (Pajak ' + tax + '%)';
            calcBill.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        modeSingleRadio?.addEventListener('change', toggleInputMode);
        modePaketRadio?.addEventListener('change', toggleInputMode);
        waPasteBox?.addEventListener('input', recalculate);
        chkWaGross?.addEventListener('change', recalculate);
        netInput.addEventListener('input', recalculate);
        taxInput.addEventListener('input', recalculate);
        priceInput.addEventListener('input', recalculate);

        document.querySelectorAll('.btn-quick-tax').forEach(btn => {
            btn.addEventListener('click', function () {
                taxInput.value = this.getAttribute('data-tax');
                recalculate();
            });
        });

        toggleInputMode();
    });
</script>
<x-rois.command-palette app="rok-db" />
</body>
</html>
