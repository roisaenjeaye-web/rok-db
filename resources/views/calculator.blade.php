<!DOCTYPE html>
<html lang="id" data-app="rok-db" class="dark" data-theme="dark" data-bs-theme="dark">
<head>
    @include('partials.rok-shell-head', ['title' => 'Kalkulator Pajak Trading Post — RoK Joki'])
</head>
<body class="rois-theme-app rois-has-ecobar rois-shell-body" data-app="rok-db">
<a href="#rois-main-content" class="rois-skip-link">Lewati ke konten utama</a>

@include('partials.rok-sidebar', ['activeNav' => 'kalkulator', 'pageTitle' => 'Kalkulator Joki'])

<main class="content" id="rois-main-content">
    <section class="rok-hero rok-reveal">
        <img src="/img/citadel-backdrop.jpg" alt="" class="rok-hero-bg-art" loading="eager">
        <div>
            <h1 class="rok-hero-title">Kalkulator Pajak Trading Post</h1>
            <p class="rok-hero-sub">Hitung potongan pajak RSS secara real-time, mendukung rumus cell seperti <code>10+10+10</code> dan paste format WA.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-icon btn-rok-ghost btn-satset-refresh" title="Refresh" aria-label="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <a href="/stok" class="btn btn-sm btn-rok-ghost">
                <i class="bi bi-box-seam"></i> Buka Stok
            </a>
        </div>
    </section>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error') || $errors->any())
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            {{ session('error') ?? 'Terjadi kesalahan input pada formulir kalkulator.' }}
            @if($errors->any())
                <ul class="mb-0 mt-1 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 rok-reveal rok-reveal-d1">
        <!-- Panel Input Kiri -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-sliders text-primary me-1"></i> Parameter Kalkulasi</span>
                    <span class="rok-chip gold">Live</span>
                </div>
                <div class="card-body p-4">
                    <form action="/kalkulator/hitung" method="POST" id="calcForm">
                        @csrf
                        @php $selectedMode = old('calc_mode', session('calc_mode', 'deduct_tax')); @endphp

                        <div class="mb-3">
                            <label class="form-label">Mode Kalkulasi</label>
                            <div class="d-flex flex-column gap-2">
                                <label class="mode-card d-flex align-items-start gap-2 {{ $selectedMode == 'deduct_tax' ? 'active' : '' }}" for="mode_deduct">
                                    <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="calc_mode" id="mode_deduct" value="deduct_tax" {{ $selectedMode == 'deduct_tax' ? 'checked' : '' }} onchange="updateModeUI()">
                                    <div>
                                        <div class="fw-bold small">Potong Pajak Langsung</div>
                                        <div class="text-muted" style="font-size: 11px;">Kirim 100M &minus; Pajak 20% → Terima 80M</div>
                                    </div>
                                </label>
                                <label class="mode-card d-flex align-items-start gap-2 {{ $selectedMode == 'target_net' ? 'active' : '' }}" for="mode_target">
                                    <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="calc_mode" id="mode_target" value="target_net" {{ $selectedMode == 'target_net' ? 'checked' : '' }} onchange="updateModeUI()">
                                    <div>
                                        <div class="fw-bold small">Target Diterima Bersih</div>
                                        <div class="text-muted" style="font-size: 11px;">Terima 100M bersih → Wajib kirim 125M</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Collapsible Paste WA -->
                        <div class="mb-3">
                            <button class="btn btn-xs btn-rok-ghost w-100 justify-content-between" type="button" data-bs-toggle="collapse" data-bs-target="#collapseWaPaste">
                                <span><i class="bi bi-whatsapp text-success me-1"></i> Paste Format Hitung WA (Opsional)</span>
                                <i class="bi bi-chevron-down"></i>
                            </button>
                            <div class="collapse mt-2" id="collapseWaPaste">
                                <textarea id="waPasteCalcBox" rows="3" class="form-control form-control-sm font-monospace" placeholder="f 2+2+3+5+6&#10;w 2 +4&#10;s 1+3&#10;g 3+5" oninput="applyWaPasteToCalc(this.value)"></textarea>
                            </div>
                        </div>

                        <!-- 4 Input RSS dengan SVG Custom -->
                        <div class="mb-3">
                            <label class="form-label" id="label_rss_input">Input Jumlah RSS (M)</label>
                            <div class="d-flex flex-column gap-2">
                                @foreach(['food' => 'Food', 'wood' => 'Wood', 'stone' => 'Stone', 'gold' => 'Gold'] as $rKey => $rLabel)
                                    <div class="input-group">
                                        <span class="input-group-text gap-2" style="width: 108px;">
                                            @include('partials.rok-icons-svg', ['name' => $rKey])
                                            <span class="fw-semibold">{{ $rLabel }}</span>
                                        </span>
                                        <input type="text" inputmode="text" autocomplete="off" class="form-control rss-input rok-mono fw-semibold" name="{{ $rKey }}" id="input_{{ $rKey }}" placeholder="0 atau 10+10+10" value="{{ old($rKey, session('results.' . $rKey . '.raw', session('results.' . $rKey . '.input', ''))) }}" oninput="calculateRealtime()" onkeydown="handleEnterCalculate(event, this)">
                                        <span class="input-group-text rok-mono fw-bold rss-badge-preview" id="badge_preview_{{ $rKey }}" onclick="applyEvaluatedValue('{{ $rKey }}')" style="cursor: pointer; min-width: 56px; justify-content: center;">M</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Pajak TP (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.1" class="form-control rok-mono" name="tax" id="input_tax" value="{{ old('tax', session('tax', 8)) }}" required oninput="calculateRealtime()">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Harga / 1M (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control rok-mono" name="price_per_m" id="input_price" placeholder="2500" value="{{ old('price_per_m', session('price_per_m', '')) }}" oninput="calculateRealtime()">
                                </div>
                            </div>
                        </div>

                        <!-- Sinkron KD (Opsional) -->
                        <div class="rok-drawer-section mb-3">
                            <label class="form-label mb-1">Nomor Kingdom / KD (Opsional)</label>
                            <div class="input-group input-group-sm mb-2">
                                <span class="input-group-text">#</span>
                                <input type="number" class="form-control rok-mono" name="kd_number" id="input_kd" placeholder="2359" value="{{ old('kd_number', session('kd_number', '')) }}" oninput="toggleKdActionUI()">
                            </div>
                            @php $selectedAction = old('stock_action', session('stock_action', 'add')); @endphp
                            <select class="form-select form-select-sm" name="stock_action">
                                <option value="add" {{ $selectedAction == 'add' ? 'selected' : '' }}>Tambahkan ke Stok KD (Default)</option>
                                <option value="set" {{ $selectedAction == 'set' ? 'selected' : '' }}>Timpa Total Stok KD</option>
                                <option value="deduct" {{ $selectedAction == 'deduct' ? 'selected' : '' }}>Kurangi dari Stok KD</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-rok-primary w-100 py-2">
                            <i class="bi bi-calculator-fill"></i> Hitung Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Panel Live Receipt Kanan -->
        <div class="col-lg-7">
            @php
                $hasSessionResult = session('result');
                $sessGross = (float) (session('total_gross', 0));
                $sessNet = (float) (session('total_net', 0));
                $netPct = $sessGross > 0 ? min(100, round(($sessNet / $sessGross) * 100, 1)) : 92;
                $taxPct = max(0, 100 - $netPct);
            @endphp
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-receipt text-primary me-2"></i>Hasil Kalkulasi &amp; Tagihan</span>
                    <div id="badge_mode_display">
                        @if($hasSessionResult)
                            <span class="rok-chip {{ session('calc_mode') === 'deduct_tax' ? 'gold' : 'cool' }}">
                                {{ session('calc_mode') === 'deduct_tax' ? 'Potong Pajak' : 'Target Bersih' }}
                            </span>
                        @else
                            <span class="rok-chip" id="js_badge_mode">Live Preview</span>
                        @endif
                    </div>
                </div>

                <div class="card-body p-4 d-flex flex-column">
                    <div id="stock_status_alert">
                        @if($hasSessionResult && session('saved_to_dashboard'))
                            <div class="alert alert-success d-flex justify-content-between align-items-center mb-3">
                                <span><b>Berhasil masuk stok KD #{{ session('kd_number') }}.</b></span>
                                <a href="/stok" class="btn btn-xs btn-success">Buka Stok</a>
                            </div>
                        @elseif($hasSessionResult)
                            <div class="alert alert-secondary small mb-3">Mode simulasi: Nomor KD kosong sehingga stok tidak berubah.</div>
                        @else
                            <div class="alert alert-secondary small mb-3" id="js_kd_preview_note">
                                Ketik angka atau rumus di kiri untuk melihat kalkulasi real-time.
                            </div>
                        @endif
                    </div>

                    <!-- 4 Tabular Totals -->
                    <div class="row g-2 mb-3 text-center">
                        <div class="col-6 col-md-3">
                            <div class="rok-kpi p-3">
                                <div class="rok-kpi-label justify-content-center mb-1" id="lbl_stat_input">Total Input</div>
                                <div class="rok-kpi-val fs-5 rok-mono" id="res_total_input">{{ $hasSessionResult ? session('total_gross') : '0' }}<span class="text-muted fw-normal fs-6">M</span></div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="rok-kpi p-3">
                                <div class="rok-kpi-label justify-content-center mb-1">Pajak</div>
                                <div class="rok-kpi-val fs-5 text-danger rok-mono" id="res_total_tax">{{ $hasSessionResult ? session('total_tax') : '0' }}<span class="text-muted fw-normal fs-6">M</span></div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="rok-kpi p-3">
                                <div class="rok-kpi-label justify-content-center mb-1" id="lbl_stat_net">Total Bersih</div>
                                <div class="rok-kpi-val fs-5 text-success rok-mono" id="res_total_net">{{ $hasSessionResult ? session('total_net') : '0' }}<span class="text-muted fw-normal fs-6">M</span></div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="rok-kpi p-3">
                                <div class="rok-kpi-label justify-content-center mb-1">Total Tagihan</div>
                                <div class="rok-kpi-val fs-5 text-primary rok-mono" id="res_total_price">Rp {{ $hasSessionResult ? number_format(session('total_price'), 0, ',', '.') : '0' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Visual Proportion Bar (Net vs Tax) -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Rasio Bersih vs Pajak Trading Post</span>
                            <span class="rok-mono"><span class="text-success" id="bar_net_lbl">{{ $netPct }}%</span> · <span class="text-danger" id="bar_tax_lbl">{{ $taxPct }}%</span></span>
                        </div>
                        <div class="rok-receipt-bar">
                            <div class="rok-receipt-bar-net" id="bar_net_fill" style="width: {{ $netPct }}%;"></div>
                            <div class="rok-receipt-bar-tax" id="bar_tax_fill" style="width: {{ $taxPct }}%;"></div>
                        </div>
                    </div>

                    <div class="table-responsive rounded-3 border mb-4">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tipe RSS</th>
                                    <th class="text-end" id="th_input_col">Input RSS</th>
                                    <th class="text-end">Pajak (<span class="tax-rate-display">{{ $hasSessionResult ? session('tax') : '8' }}</span>%)</th>
                                    <th class="text-end" id="th_net_col">Bersih</th>
                                    <th class="text-end">Est. Harga</th>
                                </tr>
                            </thead>
                            <tbody id="res_tbody">
                                @foreach(['food' => 'Food', 'wood' => 'Wood', 'stone' => 'Stone', 'gold' => 'Gold'] as $key => $label)
                                    @php
                                        $row = session("results.{$key}", ['input' => 0, 'gross' => 0, 'tax' => 0, 'net' => 0, 'subtotal_price' => 0, 'raw' => '']);
                                        $rawStr = (string) ($row['raw'] ?? '');
                                        $hasFormula = !empty($rawStr) && preg_match('/[\+\-\*\/]/', $rawStr);
                                    @endphp
                                    <tr id="tr_{{ $key }}">
                                        <td><span class="rok-res-pill">@include('partials.rok-icons-svg', ['name' => $key]) {{ $label }}</span></td>
                                        <td class="text-end rok-mono" id="td_{{ $key }}_input">
                                            @if($row['input'] > 0)
                                                {{ $row['input'] }}M
                                                @if($hasFormula)<div class="text-muted" style="font-size: 11px;">({{ $rawStr }})</div>@endif
                                            @else - @endif
                                        </td>
                                        <td class="text-end text-danger rok-mono" id="td_{{ $key }}_tax">{{ $row['tax'] > 0 ? $row['tax'].'M' : '-' }}</td>
                                        <td class="text-end fw-bold text-success rok-mono" id="td_{{ $key }}_net">{{ $row['net'] > 0 ? $row['net'].'M' : '-' }}</td>
                                        <td class="text-end rok-mono" id="td_{{ $key }}_price">{{ $row['subtotal_price'] > 0 ? 'Rp '.number_format($row['subtotal_price'], 0, ',', '.') : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold" style="background: var(--surface-2);">
                                    <td>TOTAL</td>
                                    <td class="text-end rok-mono" id="tf_total_input">{{ $hasSessionResult ? session('total_gross').'M' : '-' }}</td>
                                    <td class="text-end text-danger rok-mono" id="tf_total_tax">{{ $hasSessionResult ? session('total_tax').'M' : '-' }}</td>
                                    <td class="text-end text-success rok-mono" id="tf_total_net">{{ $hasSessionResult ? session('total_net').'M' : '-' }}</td>
                                    <td class="text-end text-primary rok-mono" id="tf_total_price">{{ $hasSessionResult && session('total_price') > 0 ? 'Rp '.number_format(session('total_price'), 0, ',', '.') : '-' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-auto d-flex flex-column gap-3">
                        <button type="button" class="btn btn-outline-success w-100 py-2" onclick="copyWhatsAppFormat()">
                            <i class="bi bi-whatsapp"></i> Salin Format Chat WhatsApp
                        </button>

                        @if($hasSessionResult && session('total_net') > 0)
                            <div class="rok-drawer-section mb-0">
                                <div class="rok-drawer-label">Catat Transaksi ke Buku Kas</div>
                                <form action="/kalkulator/simpan" method="POST" class="row g-2 align-items-center">
                                    @csrf
                                    <input type="hidden" name="rss_type" value="{{ session('rss_type_label', 'Paket FWSG') }}">
                                    <input type="hidden" name="rss_breakdown" value='@json(session("breakdown_gross"))'>
                                    <input type="hidden" name="amount_requested" value="{{ session('total_net') }}">
                                    <input type="hidden" name="amount_to_send" value="{{ session('total_gross') }}">
                                    <input type="hidden" name="tax_percentage" value="{{ session('tax') }}">
                                    <input type="hidden" name="total_price" value="{{ session('total_price') }}">

                                    <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="buyer_name" required placeholder="IGN Pembeli"></div>
                                    <div class="col-md-3"><input type="number" class="form-control form-control-sm rok-mono" name="kd_number" required placeholder="KD" value="{{ session('kd_number') }}"></div>
                                    <div class="col-md-4"><button type="submit" class="btn btn-sm btn-rok-primary w-100">Simpan ke Kas</button></div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

@include('partials.rok-shell-scripts')

<script>
    function updateModeUI() {
        const isDeduct = document.getElementById('mode_deduct').checked;
        document.querySelectorAll('.mode-card').forEach(el => el.classList.remove('active'));
        if (isDeduct) {
            document.querySelector("label[for='mode_deduct']").classList.add('active');
            document.getElementById('label_rss_input').innerText = 'TOTAL RSS DIKIRIM DARI FARM (M)';
            document.getElementById('lbl_stat_input').innerText = 'Total Dikirim';
            document.getElementById('lbl_stat_net').innerText = 'Diterima Bersih';
            document.getElementById('th_input_col').innerText = 'Total Kirim';
            document.getElementById('th_net_col').innerText = 'Bersih';
        } else {
            document.querySelector("label[for='mode_target']").classList.add('active');
            document.getElementById('label_rss_input').innerText = 'TARGET RSS DITERIMA BERSIH (M)';
            document.getElementById('lbl_stat_input').innerText = 'Wajib Dikirim';
            document.getElementById('lbl_stat_net').innerText = 'Target Bersih';
            document.getElementById('th_input_col').innerText = 'Wajib Kirim';
            document.getElementById('th_net_col').innerText = 'Target';
        }
        calculateRealtime();
    }

    function toggleKdActionUI() {
        const kdVal = document.getElementById('input_kd').value.trim();
        const kdNote = document.getElementById('js_kd_preview_note');
        if (!kdNote) return;
        if (kdVal) {
            kdNote.textContent = `Nomor KD #${kdVal} terisi. Saat klik Hitung, hasil bersih masuk ke Stok KD #${kdVal}.`;
            kdNote.className = 'alert alert-success small mb-3';
        } else {
            kdNote.textContent = 'Mode simulasi: KD kosong, hasil tidak mengubah stok dashboard.';
            kdNote.className = 'alert alert-secondary small mb-3';
        }
    }

    function parseMathExpression(val) {
        if (!val) return 0;
        if (typeof val === 'number') return val;
        let str = String(val).trim().replace(/^=\s*/, '').replace(/,/g, '.').replace(/[^0-9+\-*/.()]/g, '').replace(/[+\-*/]+$/, '').trim();
        if (!str) return 0;
        try {
            const evaluated = Function('"use strict"; return (' + str + ')')();
            return (typeof evaluated === 'number' && isFinite(evaluated)) ? Math.max(0, evaluated) : 0;
        } catch (e) {
            return Math.max(0, str.split('+').reduce((s, p) => s + (parseFloat(p.trim()) || 0), 0));
        }
    }

    function applyEvaluatedValue(res) {
        const inputEl = document.getElementById('input_' + res);
        if (!inputEl) return;
        const raw = (inputEl.value || '').trim();
        if (/[\+\-\*\/]/.test(raw)) {
            const val = parseMathExpression(raw);
            if (val > 0) {
                inputEl.value = Math.round(val * 100) / 100;
                calculateRealtime();
            }
        }
    }

    function handleEnterCalculate(event, inputEl) {
        if (event.key === 'Enter') {
            event.preventDefault();
            const raw = (inputEl.value || '').trim();
            if (/[\+\-\*\/]/.test(raw)) {
                const val = parseMathExpression(raw);
                if (val > 0) inputEl.value = Math.round(val * 100) / 100;
            }
            calculateRealtime();
        }
    }

    function calculateRealtime() {
        const isDeduct = document.getElementById('mode_deduct').checked;
        const taxVal = parseFloat(document.getElementById('input_tax').value) || 0;
        const taxRate = taxVal / 100;
        const pricePerM = parseFloat(document.getElementById('input_price').value) || 0;

        document.querySelectorAll('.tax-rate-display').forEach(el => el.innerText = taxVal);

        let totalGross = 0, totalTax = 0, totalNet = 0;

        ['food', 'wood', 'stone', 'gold'].forEach(res => {
            const inputEl = document.getElementById('input_' + res);
            const rawVal = inputEl ? (inputEl.value || '').trim() : '';
            const hasFormula = /[\+\-\*\/]/.test(rawVal);
            const val = parseMathExpression(rawVal);

            const badge = document.getElementById('badge_preview_' + res);
            if (badge) {
                if (hasFormula && val > 0) {
                    const disp = Math.round(val * 100) / 100;
                    badge.innerText = '= ' + disp + 'M';
                    badge.style.color = '#2dd4a8';
                } else {
                    badge.innerText = 'M';
                    badge.style.color = '';
                }
            }

            let gross = 0, tax = 0, net = 0;
            if (val > 0) {
                if (isDeduct) {
                    gross = val;
                    tax = gross * taxRate;
                    net = gross - tax;
                } else {
                    net = val;
                    gross = taxRate >= 1 ? net : (net / (1 - taxRate));
                    tax = gross - net;
                }
            }
            totalGross += gross; totalTax += tax; totalNet += net;
            const subPrice = net * pricePerM;

            const tdInput = document.getElementById('td_' + res + '_input');
            const tdTax = document.getElementById('td_' + res + '_tax');
            const tdNet = document.getElementById('td_' + res + '_net');
            const tdPrice = document.getElementById('td_' + res + '_price');

            if (tdInput) {
                if (val > 0) {
                    tdInput.textContent = val.toFixed(2) + 'M' + (hasFormula ? ` (${rawVal})` : '');
                } else tdInput.textContent = '-';
            }
            if (tdTax) tdTax.textContent = tax > 0 ? tax.toFixed(2) + 'M' : '-';
            if (tdNet) tdNet.textContent = net > 0 ? net.toFixed(2) + 'M' : '-';
            if (tdPrice) tdPrice.textContent = subPrice > 0 ? 'Rp ' + Math.round(subPrice).toLocaleString('id-ID') : '-';
        });

        const totalPrice = Math.round(totalNet * pricePerM);
        document.getElementById('res_total_input').innerHTML = totalGross.toFixed(2) + '<span class="fs-6 text-muted fw-normal">M</span>';
        document.getElementById('res_total_tax').innerHTML = totalTax.toFixed(2) + '<span class="fs-6 text-muted fw-normal">M</span>';
        document.getElementById('res_total_net').innerHTML = totalNet.toFixed(2) + '<span class="fs-6 text-muted fw-normal">M</span>';
        document.getElementById('res_total_price').textContent = 'Rp ' + totalPrice.toLocaleString('id-ID');

        document.getElementById('tf_total_input').textContent = totalGross > 0 ? totalGross.toFixed(2) + 'M' : '-';
        document.getElementById('tf_total_tax').textContent = totalTax > 0 ? totalTax.toFixed(2) + 'M' : '-';
        document.getElementById('tf_total_net').textContent = totalNet > 0 ? totalNet.toFixed(2) + 'M' : '-';
        document.getElementById('tf_total_price').textContent = totalPrice > 0 ? 'Rp ' + totalPrice.toLocaleString('id-ID') : '-';

        const netPct = totalGross > 0 ? Math.min(100, Math.round((totalNet / totalGross) * 1000) / 10) : Math.max(0, 100 - taxVal);
        const taxPct = Math.round((100 - netPct) * 10) / 10;
        const nFill = document.getElementById('bar_net_fill');
        const tFill = document.getElementById('bar_tax_fill');
        if (nFill) nFill.style.width = netPct + '%';
        if (tFill) tFill.style.width = taxPct + '%';
        document.getElementById('bar_net_lbl').textContent = netPct + '%';
        document.getElementById('bar_tax_lbl').textContent = taxPct + '%';
    }

    function applyWaPasteToCalc(text) {
        const aliasMap = { f: 'food', food: 'food', w: 'wood', wood: 'wood', s: 'stone', stone: 'stone', g: 'gold', gold: 'gold' };
        const found = { food: [], wood: [], stone: [], gold: [] };
        const normalized = String(text || '').replace(/\s+(?=(?:f|food|w|wood|s|stone|g|gold)\s*[:=]?\s*\d)/gi, '\n');

        normalized.split(/\r?\n/).forEach(rawLine => {
            const m = rawLine.trim().match(/^(f|food|w|wood|s|stone|g|gold)\s*[:=]?\s*([0-9]+(?:[.,][0-9]+)?(?:\s*[\+\-\*\/]\s*[0-9]+(?:[.,][0-9]+)?)*)\s*m?$/i);
            if (m) {
                const key = aliasMap[m[1].toLowerCase()];
                if (key) found[key].push(m[2].replace(/\s+/g, ''));
            }
        });

        let anyMatch = false;
        ['food', 'wood', 'stone', 'gold'].forEach(k => {
            if (found[k].length > 0) {
                anyMatch = true;
                const el = document.getElementById('input_' + k);
                if (el) el.value = found[k].join('+');
            }
        });
        if (anyMatch) calculateRealtime();
    }
</script>
</body>
</html>
