@extends('layouts.dasher')

@section('title', 'Kalkulator Pajak Trading Post - RoK Joki Admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-calculator-fill text-primary"></i> Kalkulator Pajak Trading Post
            </h4>
            <p class="text-muted small mb-0">Hitung potongan pajak RSS (Food, Wood, Stone, Gold) dan sinkronisasi ke Dashboard Stok</p>
        </div>
        <a href="/stok" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-box-seam me-1"></i> Buka Dashboard Stok
        </a>
    </div>

    <div class="row g-4">
        <!-- Kolom Form Input Kalkulator -->
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header bg-white text-primary d-flex justify-content-between align-items-center py-3">
                    <span><i class="bi bi-sliders me-1"></i> Parameter Kalkulasi</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Auto Sync</span>
                </div>
                <div class="card-body p-3 p-md-4">
                    <form action="/kalkulator/hitung" method="POST" id="calcForm">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">PILIH MODE KALKULASI</label>
                            @php
                                $selectedMode = old('calc_mode', session('calc_mode', 'deduct_tax'));
                            @endphp

                            <div class="d-flex flex-column gap-2">
                                <label class="mode-card d-flex align-items-start {{ $selectedMode == 'deduct_tax' ? 'active' : '' }}" for="mode_deduct">
                                    <input class="form-check-input mt-1 me-2" type="radio" name="calc_mode" id="mode_deduct" value="deduct_tax" {{ $selectedMode == 'deduct_tax' ? 'checked' : '' }} onchange="updateModeUI()">
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;">Total RSS - Pajak (Potong Pajak Langsung)</div>
                                        <div class="text-muted" style="font-size: 11px;">Contoh: Kirim <b>100M</b> - Pajak 20% ➔ Diterima <b>80M</b> (Pajak 20M)</div>
                                    </div>
                                </label>

                                <label class="mode-card d-flex align-items-start {{ $selectedMode == 'target_net' ? 'active' : '' }}" for="mode_target">
                                    <input class="form-check-input mt-1 me-2" type="radio" name="calc_mode" id="mode_target" value="target_net" {{ $selectedMode == 'target_net' ? 'checked' : '' }} onchange="updateModeUI()">
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;">Target Diterima Bersih (Pajak Ditanggung Pengirim)</div>
                                        <div class="text-muted" style="font-size: 11px;">Contoh: Target Terima <b>100M</b> Bersih ➔ Wajib Kirim <b>125M</b> (Pajak 25M)</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                                <label class="form-label text-muted small fw-bold m-0" id="label_rss_input">INPUT JUMLAH RSS (M)</label>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 11px;">
                                    <i class="bi bi-calculator me-1"></i>Bisa hitung di cell (misal: <code>10+10+10</code>)
                                </span>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold" style="width: 105px;">🌽 Food</span>
                                    <input type="text" inputmode="text" autocomplete="off" class="form-control rss-input font-monospace fw-bold" name="food" id="input_food" placeholder="0 (contoh: 10+10+10)" value="{{ old('food', session('results.food.raw', session('results.food.input', ''))) }}" oninput="calculateRealtime()" onkeydown="handleEnterCalculate(event, this)">
                                    <span class="input-group-text bg-light fw-bold rss-badge-preview" id="badge_preview_food" onclick="applyEvaluatedValue('food')" title="Klik untuk menerapkan hasil kalkulasi ke cell" style="cursor: pointer; min-width: 48px; justify-content: center;">M</span>
                                </div>

                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold" style="width: 105px;">🪵 Wood</span>
                                    <input type="text" inputmode="text" autocomplete="off" class="form-control rss-input font-monospace fw-bold" name="wood" id="input_wood" placeholder="0 (contoh: 10+10+10)" value="{{ old('wood', session('results.wood.raw', session('results.wood.input', ''))) }}" oninput="calculateRealtime()" onkeydown="handleEnterCalculate(event, this)">
                                    <span class="input-group-text bg-light fw-bold rss-badge-preview" id="badge_preview_wood" onclick="applyEvaluatedValue('wood')" title="Klik untuk menerapkan hasil kalkulasi ke cell" style="cursor: pointer; min-width: 48px; justify-content: center;">M</span>
                                </div>

                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold" style="width: 105px;">🪨 Stone</span>
                                    <input type="text" inputmode="text" autocomplete="off" class="form-control rss-input font-monospace fw-bold" name="stone" id="input_stone" placeholder="0 (contoh: 10+10+10)" value="{{ old('stone', session('results.stone.raw', session('results.stone.input', ''))) }}" oninput="calculateRealtime()" onkeydown="handleEnterCalculate(event, this)">
                                    <span class="input-group-text bg-light fw-bold rss-badge-preview" id="badge_preview_stone" onclick="applyEvaluatedValue('stone')" title="Klik untuk menerapkan hasil kalkulasi ke cell" style="cursor: pointer; min-width: 48px; justify-content: center;">M</span>
                                </div>

                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold" style="width: 105px;">🪙 Gold</span>
                                    <input type="text" inputmode="text" autocomplete="off" class="form-control rss-input font-monospace fw-bold" name="gold" id="input_gold" placeholder="0 (contoh: 10+10+10)" value="{{ old('gold', session('results.gold.raw', session('results.gold.input', ''))) }}" oninput="calculateRealtime()" onkeydown="handleEnterCalculate(event, this)">
                                    <span class="input-group-text bg-light fw-bold rss-badge-preview" id="badge_preview_gold" onclick="applyEvaluatedValue('gold')" title="Klik untuk menerapkan hasil kalkulasi ke cell" style="cursor: pointer; min-width: 48px; justify-content: center;">M</span>
                                </div>
                            </div>
                            <div class="form-text small text-muted mt-1" style="font-size: 11px;">
                                💡 <i>Ketik rumus/penjumlahan langsung di kotak cell (misal <code>10+10+10</code>). Tekan <b>Enter</b> untuk menyederhanakan cell jadi angka total.</i>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">PAJAK TP (%)</label>
                                <div class="input-group">
                                    <input type="number" step="0.1" class="form-control" name="tax" id="input_tax" value="{{ old('tax', session('tax', 8)) }}" required oninput="calculateRealtime()">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small fw-bold">HARGA / 1M (OPSIONAL)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control" name="price_per_m" id="input_price" placeholder="2500" value="{{ old('price_per_m', session('price_per_m', '')) }}" oninput="calculateRealtime()">
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-light rounded-3 border border-dashed mb-3">
                            <div class="mb-2">
                                <label class="form-label text-dark small fw-bold mb-1">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i> NOMOR KINGDOM / KD (OPSIONAL)
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white">#</span>
                                    <input type="number" class="form-control bg-white" name="kd_number" id="input_kd" placeholder="Contoh: 2359" value="{{ old('kd_number', session('kd_number', '')) }}" oninput="toggleKdActionUI()">
                                </div>
                                <div class="form-text small text-muted mt-1" style="font-size: 11px;">
                                    <i class="bi bi-info-circle text-primary"></i> Jika KD diisi (contoh: <code>2359</code>), hasil bersih RSS <b>langsung masuk ke Dashboard Stok</b>.
                                </div>
                            </div>

                            <div class="mt-2" id="box_stock_action">
                                <label class="form-label text-muted small fw-bold mb-1" style="font-size: 11px;">AKSI KE STOK KD</label>
                                @php $selectedAction = old('stock_action', session('stock_action', 'add')); @endphp
                                <select class="form-select form-select-sm" name="stock_action">
                                    <option value="add" {{ $selectedAction == 'add' ? 'selected' : '' }}>➕ Tambahkan ke Stok KD saat ini (Default)</option>
                                    <option value="set" {{ $selectedAction == 'set' ? 'selected' : '' }}>🔄 Timpa / Update Total Stok KD</option>
                                    <option value="deduct" {{ $selectedAction == 'deduct' ? 'selected' : '' }}>➖ Kurangi dari Stok KD (Jika terjual/dikirim keluar)</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                            <i class="bi bi-calculator-fill me-2"></i> Hitung Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Kolom Hasil Kalkulasi & Ringkasan -->
        <div class="col-lg-7">
            @php
                $hasSessionResult = session('result');
            @endphp

            <div class="card border-top border-4 {{ $hasSessionResult && session('saved_to_dashboard') ? 'border-success' : 'border-primary' }}">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="fw-bold m-0 text-dark">
                        <i class="bi bi-receipt text-primary me-2"></i>Hasil Kalkulasi & Tagihan
                    </h5>
                    <div id="badge_mode_display">
                        @if($hasSessionResult)
                            @if(session('calc_mode') === 'deduct_tax')
                                <span class="badge bg-primary-subtle text-primary border">Mode: Total RSS - Pajak</span>
                            @else
                                <span class="badge bg-info-subtle text-info-emphasis border">Mode: Target Diterima Bersih</span>
                            @endif
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border" id="js_badge_mode">Live Preview</span>
                        @endif
                    </div>
                </div>

                <div class="card-body p-3 p-md-4">
                    <div id="stock_status_alert">
                        @if($hasSessionResult)
                            @if(session('saved_to_dashboard'))
                                <div class="alert alert-success d-flex justify-content-between align-items-center border-0 shadow-xs mb-4">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-check-circle-fill fs-4 me-3 text-success"></i>
                                        <div>
                                            <div class="fw-bold">Berhasil Masuk ke Dashboard Stok!</div>
                                            <div class="small">Stok untuk <b>KD #{{ session('kd_number') }}</b> otomatis diperbarui di database.</div>
                                        </div>
                                    </div>
                                    <a href="/stok" class="btn btn-sm btn-success fw-bold text-nowrap">
                                        <i class="bi bi-box-seam me-1"></i> Buka Stok
                                    </a>
                                </div>
                            @else
                                <div class="alert alert-secondary d-flex align-items-center border-0 shadow-xs mb-4 text-muted small">
                                    <i class="bi bi-info-circle-fill fs-5 me-2 text-secondary"></i>
                                    <div>
                                        <b>Mode Simulasi Hitung Saja:</b> Nomor KD tidak diisi, sehingga hasil kalkulasi ini <b>tidak masuk ke dashboard manapun</b>.
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="alert alert-light border d-flex align-items-center mb-4 text-muted small" id="js_kd_preview_note">
                                <i class="bi bi-info-circle me-2 text-primary"></i>
                                <span>Ketik angka di formulir kiri untuk melihat simulasi kalkulasi secara instan.</span>
                            </div>
                        @endif
                    </div>

                    <div class="row g-2 mb-4 text-center">
                        <div class="col-6 col-md-3">
                            <div class="bg-light p-3 rounded-3 border">
                                <div class="text-muted small fw-bold" id="lbl_stat_input">TOTAL INPUT</div>
                                <div class="fs-4 fw-bold text-dark mt-1" id="res_total_input">
                                    {{ $hasSessionResult ? session('total_gross') : '0' }}<span class="fs-6 text-muted fw-normal">M</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="bg-light p-3 rounded-3 border">
                                <div class="text-muted small fw-bold">POTONGAN PAJAK</div>
                                <div class="fs-4 fw-bold text-danger mt-1" id="res_total_tax">
                                    {{ $hasSessionResult ? session('total_tax') : '0' }}<span class="fs-6 text-muted fw-normal">M</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="bg-light p-3 rounded-3 border">
                                <div class="text-muted small fw-bold" id="lbl_stat_net">TOTAL BERSIH</div>
                                <div class="fs-4 fw-bold text-success mt-1" id="res_total_net">
                                    {{ $hasSessionResult ? session('total_net') : '0' }}<span class="fs-6 text-muted fw-normal">M</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="bg-light p-3 rounded-3 border">
                                <div class="text-muted small fw-bold">TOTAL TAGIHAN</div>
                                <div class="fs-5 fw-bold text-primary mt-1" id="res_total_price">
                                    Rp {{ $hasSessionResult ? number_format(session('total_price'), 0, ',', '.') : '0' }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-hover table-centered mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>TIPE RSS</th>
                                    <th class="text-end" id="th_input_col">INPUT RSS</th>
                                    <th class="text-end">PAJAK (<span class="tax-rate-display">{{ $hasSessionResult ? session('tax') : '8' }}</span>%)</th>
                                    <th class="text-end" id="th_net_col">BERSIH DITERIMA</th>
                                    <th class="text-end">EST. HARGA (RP)</th>
                                </tr>
                            </thead>
                            <tbody id="res_tbody">
                                @php
                                    $resNames = [
                                        'food' => ['icon' => '🌽', 'name' => 'Food'],
                                        'wood' => ['icon' => '🪵', 'name' => 'Wood'],
                                        'stone' => ['icon' => '🪨', 'name' => 'Stone'],
                                        'gold' => ['icon' => '🪙', 'name' => 'Gold'],
                                    ];
                                @endphp

                                @foreach($resNames as $key => $meta)
                                    @php
                                        $row = session("results.{$key}", ['input' => 0, 'gross' => 0, 'tax' => 0, 'net' => 0, 'subtotal_price' => 0, 'raw' => '']);
                                        $rawStr = (string) ($row['raw'] ?? '');
                                        $hasFormula = !empty($rawStr) && preg_match('/[\+\-\*\/]/', $rawStr);
                                    @endphp
                                    <tr id="tr_{{ $key }}">
                                        <td class="fw-bold">{{ $meta['icon'] }} {{ $meta['name'] }}</td>
                                        <td class="text-end" id="td_{{ $key }}_input">
                                            @if($row['input'] > 0)
                                                <span>{{ $row['input'] }}M</span>
                                                @if($hasFormula)
                                                    <div class="text-muted small" style="font-size: 11px;">({{ $rawStr }})</div>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="text-end text-danger" id="td_{{ $key }}_tax">{{ $row['tax'] > 0 ? $row['tax'].'M' : '-' }}</td>
                                        <td class="text-end fw-bold text-success" id="td_{{ $key }}_net">{{ $row['net'] > 0 ? $row['net'].'M' : '-' }}</td>
                                        <td class="text-end" id="td_{{ $key }}_price">{{ $row['subtotal_price'] > 0 ? 'Rp '.number_format($row['subtotal_price'], 0, ',', '.') : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td>TOTAL GABUNGAN</td>
                                    <td class="text-end" id="tf_total_input">{{ $hasSessionResult ? session('total_gross').'M' : '-' }}</td>
                                    <td class="text-end text-danger" id="tf_total_tax">{{ $hasSessionResult ? session('total_tax').'M' : '-' }}</td>
                                    <td class="text-end text-success" id="tf_total_net">{{ $hasSessionResult ? session('total_net').'M' : '-' }}</td>
                                    <td class="text-end text-primary" id="tf_total_price">{{ $hasSessionResult && session('total_price') > 0 ? 'Rp '.number_format(session('total_price'), 0, ',', '.') : '-' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mb-3">
                        <button type="button" class="btn btn-success w-100 fw-bold py-2 d-flex align-items-center justify-content-center gap-2" onclick="copyWhatsAppFormat()">
                            <i class="bi bi-whatsapp fs-5"></i>
                            <span>Salin Format Chat WhatsApp (Siap Kirim)</span>
                        </button>
                    </div>

                    @if($hasSessionResult && session('total_net') > 0)
                        <div class="card bg-light border p-3">
                            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-journal-plus me-1 text-primary"></i> Opsional: Catat Transaksi ke Buku Kas</h6>
                            <form action="/kalkulator/simpan" method="POST" class="row g-2 align-items-center">
                                @csrf
                                <input type="hidden" name="rss_type" value="Paket FWSG">
                                <input type="hidden" name="amount_requested" value="{{ session('total_net') }}">
                                <input type="hidden" name="amount_to_send" value="{{ session('total_gross') }}">
                                <input type="hidden" name="tax_percentage" value="{{ session('tax') }}">
                                <input type="hidden" name="total_price" value="{{ session('total_price') }}">

                                <div class="col-md-5">
                                    <input type="text" class="form-control form-control-sm bg-white" name="buyer_name" required placeholder="IGN Pembeli / Keterangan">
                                </div>
                                <div class="col-md-3">
                                    <input type="number" class="form-control form-control-sm bg-white" name="kd_number" required placeholder="KD" value="{{ session('kd_number') }}">
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-sm btn-warning w-100 fw-bold text-dark">
                                        <i class="bi bi-sd-card-fill me-1"></i> Simpan ke Kas
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function updateModeUI() {
        const isDeduct = document.getElementById('mode_deduct').checked;
        document.querySelectorAll('.mode-card').forEach(el => el.classList.remove('active'));
        if (isDeduct) {
            document.querySelector("label[for='mode_deduct']").classList.add('active');
            document.getElementById('label_rss_input').innerText = 'TOTAL RSS DIKIRIM DARI FARM (M)';
            document.getElementById('lbl_stat_input').innerText = 'TOTAL DIKIRIM';
            document.getElementById('lbl_stat_net').innerText = 'DITERIMA BERSIH';
            document.getElementById('th_input_col').innerText = 'TOTAL KIRIM';
            document.getElementById('th_net_col').innerText = 'DITERIMA BERSIH';
        } else {
            document.querySelector("label[for='mode_target']").classList.add('active');
            document.getElementById('label_rss_input').innerText = 'TARGET RSS DITERIMA BERSIH (M)';
            document.getElementById('lbl_stat_input').innerText = 'WAJIB DIKIRIM';
            document.getElementById('lbl_stat_net').innerText = 'TARGET BERSIH';
            document.getElementById('th_input_col').innerText = 'WAJIB KIRIM';
            document.getElementById('th_net_col').innerText = 'TARGET BERSIH';
        }
        calculateRealtime();
    }

    function toggleKdActionUI() {
        const kdVal = document.getElementById('input_kd').value.trim();
        const kdNote = document.getElementById('js_kd_preview_note');
        if (kdNote) {
            if (kdVal) {
                kdNote.innerHTML = `<i class="bi bi-check-circle text-success me-2"></i> Nomor KD <b>#${kdVal}</b> terisi. Saat diklik 'Hitung', hasil bersih otomatis <b>MASUK ke Dashboard Stok KD #${kdVal}</b>.`;
                kdNote.className = "alert alert-success border border-success-subtle d-flex align-items-center mb-4 small";
            } else {
                kdNote.innerHTML = `<i class="bi bi-info-circle text-primary me-2"></i> Mode simulasi: KD kosong, hasil <b>tidak akan masuk ke dashboard manapun</b>.`;
                kdNote.className = "alert alert-light border d-flex align-items-center mb-4 text-muted small";
            }
        }
    }

    function parseMathExpression(val) {
        if (window.parseRssMath) return window.parseRssMath(val);
        const n = parseFloat(val);
        return isNaN(n) ? 0 : Math.max(0, n);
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
                if (val > 0) {
                    inputEl.value = Math.round(val * 100) / 100;
                }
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

        const resources = ['food', 'wood', 'stone', 'gold'];
        let totalGross = 0;
        let totalTax = 0;
        let totalNet = 0;

        resources.forEach(res => {
            const inputEl = document.getElementById('input_' + res);
            const rawVal = inputEl ? (inputEl.value || '').trim() : '';
            const hasFormula = /[\+\-\*\/]/.test(rawVal);
            const val = parseMathExpression(rawVal);

            const badge = document.getElementById('badge_preview_' + res);
            if (badge) {
                if (hasFormula && val > 0) {
                    const disp = (Math.round(val * 100) / 100);
                    badge.innerText = '= ' + disp + 'M';
                    badge.className = 'input-group-text bg-success text-white fw-bold rss-badge-preview shadow-xs';
                    badge.title = 'Hasil: ' + disp + 'M (Klik atau tekan Enter untuk menyederhanakan)';
                } else {
                    badge.innerText = 'M';
                    badge.className = 'input-group-text bg-light fw-bold rss-badge-preview';
                    badge.title = 'Satuan Juta (M)';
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

            totalGross += gross;
            totalTax += tax;
            totalNet += net;
            const subPrice = net * pricePerM;

            const tdInput = document.getElementById('td_' + res + '_input');
            const tdTax = document.getElementById('td_' + res + '_tax');
            const tdNet = document.getElementById('td_' + res + '_net');
            const tdPrice = document.getElementById('td_' + res + '_price');

            if (tdInput) {
                if (val > 0) {
                    const disp = val.toFixed(2) + 'M';
                    if (hasFormula) {
                        const escapedRaw = rawVal.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        tdInput.innerHTML = `<span>${disp}</span><div class="text-muted small" style="font-size: 11px;">(${escapedRaw})</div>`;
                    } else {
                        tdInput.innerText = disp;
                    }
                } else {
                    tdInput.innerText = '-';
                }
            }
            if (tdTax) tdTax.innerText = tax > 0 ? tax.toFixed(2) + 'M' : '-';
            if (tdNet) tdNet.innerText = net > 0 ? net.toFixed(2) + 'M' : '-';
            if (tdPrice) tdPrice.innerText = subPrice > 0 ? 'Rp ' + Math.round(subPrice).toLocaleString('id-ID') : '-';
        });

        const totalPrice = Math.round(totalNet * pricePerM);
        const resInput = document.getElementById('res_total_input');
        const resTax = document.getElementById('res_total_tax');
        const resNet = document.getElementById('res_total_net');
        const resPrice = document.getElementById('res_total_price');

        if (resInput) resInput.innerHTML = totalGross.toFixed(2) + '<span class="fs-6 text-muted fw-normal">M</span>';
        if (resTax) resTax.innerHTML = totalTax.toFixed(2) + '<span class="fs-6 text-muted fw-normal">M</span>';
        if (resNet) resNet.innerHTML = totalNet.toFixed(2) + '<span class="fs-6 text-muted fw-normal">M</span>';
        if (resPrice) resPrice.innerText = 'Rp ' + totalPrice.toLocaleString('id-ID');

        const tfInput = document.getElementById('tf_total_input');
        const tfTax = document.getElementById('tf_total_tax');
        const tfNet = document.getElementById('tf_total_net');
        const tfPrice = document.getElementById('tf_total_price');

        if (tfInput) tfInput.innerText = totalGross > 0 ? totalGross.toFixed(2) + 'M' : '-';
        if (tfTax) tfTax.innerText = totalTax > 0 ? totalTax.toFixed(2) + 'M' : '-';
        if (tfNet) tfNet.innerText = totalNet > 0 ? totalNet.toFixed(2) + 'M' : '-';
        if (tfPrice) tfPrice.innerText = totalPrice > 0 ? 'Rp ' + totalPrice.toLocaleString('id-ID') : '-';
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateModeUI();
        toggleKdActionUI();
    });
</script>
@endpush
