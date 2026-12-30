<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Buku Kas & Riwayat Order — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'riwayat', 'pageTitle' => 'Riwayat Order'])

@php
    $totalKas = $orders->where('status', 'completed')->sum('total_price');
    $pendingOrders = $orders->where('status', 'pending');
    $completedOrders = $orders->where('status', 'completed');
    $kingdoms = $kingdoms ?? collect();
@endphp

<main class="content" id="rois-main-content">
    <section class="rok-hero rok-reveal">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-hero-bg-art" loading="eager">
        <div>
            <h1 class="rok-hero-title">Buku Kas &amp; Pengiriman RSS</h1>
            <p class="rok-hero-sub">Kelola order penjualan RSS, hitung pajak otomatis, dan potong stok kingdom saat lunas.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="/kalkulator" class="btn btn-sm btn-rok-ghost">
                <i class="bi bi-calculator"></i> Kalkulator
            </a>
            <button type="button" class="btn btn-sm btn-icon btn-rok-ghost btn-satset-refresh" title="Refresh" aria-label="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <button type="button" class="btn btn-sm btn-rok-primary px-3" data-bs-toggle="modal" data-bs-target="#modalTambahPesanan">
                <i class="bi bi-plus-lg"></i> Catat Order RSS
            </button>
        </div>
    </section>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- 3 KPI Cards -->
    <div class="row g-3 mb-4 rok-reveal rok-reveal-d1">
        <div class="col-md-4 col-sm-6">
            <div class="rok-kpi">
                <div class="rok-kpi-label">
                    <span>Total Pendapatan (Lunas)</span>
                    <span class="rok-kpi-icon" style="background: var(--status-ready-soft); color: var(--status-ready);"><i class="bi bi-wallet2"></i></span>
                </div>
                <div class="rok-kpi-val text-success rok-mono">Rp {{ number_format($totalKas, 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-md-4 col-sm-6">
            <div class="rok-kpi">
                <div class="rok-kpi-label">
                    <span>Pesanan Pending (OTW)</span>
                    <span class="rok-kpi-icon" style="background: var(--status-warn-soft); color: var(--status-warn);"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <div class="rok-kpi-val text-warning rok-mono">{{ $pendingOrders->count() }} <span class="fs-6 fw-normal text-muted">Order</span></div>
            </div>
        </div>
        <div class="col-md-4 col-sm-12">
            <div class="rok-kpi">
                <div class="rok-kpi-label">
                    <span>Pesanan Selesai</span>
                    <span class="rok-kpi-icon" style="background: var(--status-cool-soft); color: var(--status-cool);"><i class="bi bi-check2-all"></i></span>
                </div>
                <div class="rok-kpi-val text-info rok-mono">{{ $completedOrders->count() }} <span class="fs-6 fw-normal text-muted">Order</span></div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="rok-toolbar rok-reveal rok-reveal-d2">
        <div class="rok-segmented">
            <button type="button" class="rok-filter-btn js-order-filter active" data-filter="all">Semua ({{ $orders->count() }})</button>
            <button type="button" class="rok-filter-btn js-order-filter" data-filter="pending">Pending ({{ $pendingOrders->count() }})</button>
            <button type="button" class="rok-filter-btn js-order-filter" data-filter="completed">Lunas ({{ $completedOrders->count() }})</button>
        </div>
        <div class="input-group input-group-sm ms-auto" style="max-width: 250px;">
            <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
            <input type="search" id="rokOrderSearch" class="form-control border-start-0" placeholder="Cari pembeli atau KD…">
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="card overflow-hidden rok-reveal rok-reveal-d3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-cash-stack text-primary me-1"></i> Semua Transaksi &amp; Pengiriman</span>
            <span class="rok-chip">{{ $orders->count() }} Catatan</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0 text-nowrap">
                    <thead>
                        <tr>
                            <th class="ps-4">Tanggal</th>
                            <th>Pembeli</th>
                            <th>Tujuan</th>
                            <th>Pesanan</th>
                            <th>Tagihan</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                        <tr class="js-order-row" data-status="{{ $order->status }}" data-search="{{ strtolower($order->buyer_name . ' ' . $order->kd_number . ' ' . $order->rss_type) }}">
                            <td class="ps-4 text-muted small">{{ $order->created_at->format('d M Y, H:i') }}</td>
                            <td class="fw-bold">{{ $order->buyer_name }}</td>
                            <td><span class="rok-chip gold rok-mono">#{{ $order->kd_number }}</span></td>
                            <td>
                                <div class="rok-mono"><span class="fw-bold">{{ $order->amount_requested }}M</span> <span class="rok-chip" style="font-size:10px;">{{ strtoupper($order->rss_type) }}</span></div>
                                <div class="small text-danger">Kirim: <b>{{ $order->amount_to_send }}M</b> (Pajak {{ $order->tax_percentage }}%)</div>
                            </td>
                            <td class="fw-bold text-success rok-mono">Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
                            <td>
                                @if($order->status == 'pending')
                                    <span class="rok-chip warn"><i class="bi bi-hourglass-split"></i> Pending</span>
                                @else
                                    <span class="rok-chip ready"><i class="bi bi-check-circle"></i> Lunas</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1">
                                    @if($order->status == 'pending')
                                        <form action="/riwayat/{{ $order->id }}/selesai" method="POST" data-confirm="Tandai selesai? Stok {{ $order->rss_type }} di KD #{{ $order->kd_number }} dipotong {{ $order->amount_to_send }}M." class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-xs btn-rok-primary">Lunas &amp; Potong</button>
                                        </form>
                                    @else
                                        <span class="text-muted small me-1">Selesai</span>
                                    @endif

                                    <div class="dropdown">
                                        <button type="button" class="btn btn-xs btn-icon btn-rok-ghost" style="width:28px;height:28px;" data-bs-toggle="dropdown" aria-label="Aksi pesanan {{ $order->buyer_name }}">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if($order->status == 'completed')
                                            <li>
                                                <form action="/riwayat/{{ $order->id }}/batal-lunas" method="POST" data-confirm="Batalkan lunas {{ $order->buyer_name }} dan kembalikan stok {{ $order->amount_to_send }}M?" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item text-warning">
                                                        <i class="bi bi-arrow-counterclockwise"></i> Batal Lunas
                                                    </button>
                                                </form>
                                            </li>
                                            @endif
                                            <li>
                                                <form action="/riwayat/{{ $order->id }}/hapus" method="POST" data-confirm="Hapus riwayat pesanan {{ $order->buyer_name }}?" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item text-danger">
                                                        <i class="bi bi-trash-fill"></i> Hapus Pesanan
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
                                    @include('partials.rok-icons-svg', ['name' => 'empty-ledger'])
                                    <div class="fw-bold mb-1">Belum Ada Riwayat Pesanan</div>
                                    <div class="text-muted small mb-3">Catat order pengiriman RSS pertama agar omzet dan potongan stok otomatis terhitung.</div>
                                    <button type="button" class="btn btn-sm btn-rok-primary" data-bs-toggle="modal" data-bs-target="#modalTambahPesanan">Catat Order RSS</button>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                        <tr id="rokOrderFilterEmpty" class="d-none">
                            <td colspan="7" class="text-center py-4 text-muted small">Tidak ada pesanan yang cocok dengan filter pencarian.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Modal Tambah Pesanan / Order RSS -->
<div class="modal fade" id="modalTambahPesanan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="/kalkulator/simpan" method="POST" id="formTambahOrder">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-cart-plus text-primary me-2"></i>Catat Order Pengiriman RSS</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Pembeli (Buyer)</label>
                            <input type="text" name="buyer_name" class="form-control" placeholder="Contoh: Sultan RoK / Budi" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kingdom Tujuan / Asal RSS</label>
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
                                <label class="btn btn-outline-primary" for="modeOrderSingle">1 Tipe RSS Biasa</label>
                                <input type="radio" class="btn-check" name="order_input_mode" id="modeOrderPaket" value="paket">
                                <label class="btn btn-outline-success" for="modeOrderPaket"><i class="bi bi-whatsapp"></i> Paste Format WA (f/w/s/g)</label>
                            </div>
                        </div>

                        <div class="col-12 d-none" id="boxOrderWaPaste">
                            <div class="rok-drawer-section mb-0">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <label class="form-label m-0">Paste Hitungan Pengiriman WA</label>
                                    <div class="form-check form-switch m-0 small">
                                        <input class="form-check-input" type="checkbox" id="chkWaGrossMode" checked>
                                        <label class="form-check-label text-muted" for="chkWaGrossMode" style="font-size: 11px;">Angka = Kirim Kotor</label>
                                    </div>
                                </div>
                                <textarea id="orderWaPasteBox" rows="3" class="form-control form-control-sm font-monospace mb-2" placeholder="f 2+2+3+5&#10;w 2 +4&#10;s 1+3&#10;g 3+5"></textarea>
                                <div class="d-flex flex-wrap gap-1" id="orderWaPreviewBadges">
                                    <span class="rok-chip">Belum ada angka F/W/S/G</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6" id="wrapSingleRssType">
                            <label class="form-label">Tipe Resource (RSS)</label>
                            <select name="rss_type" id="order_rss_type" class="form-select" required>
                                <option value="Food">Food (Makanan)</option>
                                <option value="Wood">Wood (Kayu)</option>
                                <option value="Stone">Stone (Batu)</option>
                                <option value="Gold">Gold (Emas)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Bersih Diterima Buyer (M)</label>
                            <div class="input-group">
                                <input type="number" step="any" min="0.1" name="amount_requested" id="order_amount_requested" class="form-control fw-bold rok-mono" placeholder="100" required>
                                <span class="input-group-text">M</span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Pajak Trading Post (%)</label>
                            <div class="input-group mb-1">
                                <input type="number" step="0.1" min="0" max="50" name="tax_percentage" id="order_tax_percentage" class="form-control fw-bold rok-mono" value="8" required>
                                <span class="input-group-text">%</span>
                            </div>
                            <div class="d-flex gap-1 flex-wrap">
                                @foreach([8 => '8% (Maks)', 10 => '10%', 15 => '15%', 20 => '20%'] as $tVal => $tLbl)
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-quick-tax" data-tax="{{ $tVal }}">{{ $tLbl }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Harga per 1M RSS (Rp)</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="price_per_m" id="order_price_per_m" class="form-control fw-bold rok-mono" value="2000" step="100">
                            </div>
                        </div>

                        <input type="hidden" name="amount_to_send" id="hidden_amount_to_send" value="0">
                        <input type="hidden" name="total_price" id="hidden_total_price" value="0">
                        <input type="hidden" name="rss_type" id="hidden_paket_rss_type" value="Paket FWSG" disabled>
                        <input type="hidden" name="rss_breakdown" id="hidden_rss_breakdown" value="" disabled>

                        <div class="col-12">
                            <div class="rok-drawer-section mb-0">
                                <div class="rok-drawer-label">Ringkasan Pengiriman &amp; Tagihan</div>
                                <div class="row g-2 rok-mono">
                                    <div class="col-sm-4">
                                        <div class="text-muted small">Bersih Diterima</div>
                                        <div class="fw-bold fs-6" id="calc_net_rss">0 M</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="text-muted small">Wajib Kirim (Kotor)</div>
                                        <div class="fw-bold fs-6 text-danger" id="calc_gross_rss">0 M</div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="text-muted small">Total Tagihan</div>
                                        <div class="fw-bold fs-6 text-success" id="calc_total_bill">Rp 0</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-rok-ghost btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-rok-primary btn-sm px-4"><i class="bi bi-save"></i> Simpan Pesanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.rok-shell-scripts')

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
        let net = 0, gross = 0;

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
                        grossMap[k] = v; gross += v; net += v * (1 - taxDec);
                    } else {
                        const gVal = taxDec >= 1 ? v : (v / (1 - taxDec));
                        grossMap[k] = Math.round(gVal * 100) / 100;
                        gross += grossMap[k]; net += v;
                    }
                    activeTags.push(`<span class="rok-chip">${shortLbls[k]}: <b>${grossMap[k]}M</b></span>`);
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
                    ? activeTags.join('') + `<span class="rok-chip gold">Total Kirim: ${gross}M</span>`
                    : '<span class="rok-chip">Belum ada angka F/W/S/G</span>';
            }
        } else {
            net = parseFloat(netInput.value) || 0;
            gross = (tax < 100 && tax >= 0) ? (net / (1 - (tax / 100))) : net;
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
</body>
</html>
