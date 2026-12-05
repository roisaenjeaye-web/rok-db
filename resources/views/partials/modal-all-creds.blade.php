<div class="modal fade" id="modalAllCreds" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow cred-search-scope" id="allCredsScope">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="modal-title fw-bold mb-0" style="font-size: 15px;">
                        <i class="bi bi-key-fill text-warning me-1"></i> Brankas Akun — Copy Gmail & Password
                    </h6>
                    <span class="badge bg-primary cred-visible-count" style="font-size: 11px;">{{ isset($accounts) ? $accounts->count() : 0 }} Akun</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-3">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 bg-light p-2 rounded border">
                    <div class="input-group input-group-sm flex-grow-1" style="min-width: 220px;">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" class="form-control border-start-0 input-search-creds" data-target-list="#allCredsScope" placeholder="Cari Gmail, nomor KD (misal 2359), IGN char, atau catatan...">
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                        <button type="button" class="btn btn-sm btn-dark fw-bold btn-copy-all-creds" data-target-list="#allCredsScope" data-format="pipe" title="Salin semua akun yang tampil (Email | Password)">
                            <i class="bi bi-clipboard-check me-1"></i> Salin Semua
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary fw-bold btn-copy-all-creds" data-target-list="#allCredsScope" data-format="tab" title="Salin format Tab untuk paste ke Excel / Google Sheets">
                            <i class="bi bi-table me-1"></i> Excel
                        </button>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2">
                    @forelse(($accounts ?? collect()) as $acc)
                        @php
                            $kdList = $acc->characters->pluck('kd_number')->unique()->sort()->values();
                            $ignList = $acc->characters->pluck('ign')->values();
                            $kdTokens = $kdList->map(fn($k) => 'kd ' . $k . ' #' . $k)->implode(' ');
                            $searchStr = strtolower($acc->email . ' ' . ($acc->notes ?? '') . ' ' . $kdTokens . ' ' . $ignList->implode(' '));
                        @endphp
                        <div class="card border bg-white p-2 px-3 rounded-3 shadow-xs mb-0 cred-account-item"
                             data-search="{{ $searchStr }}"
                             data-email="{{ $acc->email }}"
                             data-password="{{ $acc->password ?? '' }}">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="overflow-hidden" style="min-width: 210px; flex: 1 1 260px;">
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <span class="fw-bold text-dark text-truncate" style="font-size: 13px;">
                                            <i class="bi bi-envelope-fill text-primary me-1"></i>{{ $acc->email }}
                                        </span>
                                        @php $accMeta = $acc->statusMeta(); @endphp
                                        @if(($acc->status ?: 'aman') !== 'aman')
                                            <span class="badge {{ $accMeta['badge'] }}" style="font-size: 10px;" title="{{ $acc->status_note ?: $accMeta['label'] }}">
                                                <i class="bi {{ $accMeta['icon'] }} me-1"></i>{{ $accMeta['label'] }}
                                            </span>
                                        @endif
                                        @if($acc->notes)
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-normal" style="font-size: 10px;">
                                                {{ $acc->notes }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-1 d-flex align-items-center flex-wrap gap-1" style="font-size: 11.5px;">
                                        @if(!empty($acc->password))
                                            <span class="text-muted"><i class="bi bi-key-fill text-warning"></i></span>
                                            <code class="bg-light px-2 py-0 rounded border text-dark fw-bold" id="maskAllPass{{ $acc->id }}" data-real-pass="{{ $acc->password }}" data-revealed="0">••••••••</code>
                                            <button type="button" class="btn btn-link btn-xs p-0 text-secondary btn-toggle-mask-pass" data-mask-target="maskAllPass{{ $acc->id }}" title="Tampilkan / Sembunyikan Password">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        @else
                                            <span class="badge bg-light text-muted border fw-normal" style="font-size: 10px;">Password belum diisi</span>
                                        @endif

                                        @foreach($kdList as $kdNum)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 9.5px;">KD #{{ $kdNum }}</span>
                                        @endforeach
                                        @if($acc->characters->isEmpty())
                                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 9.5px;">0 Char</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-1 flex-wrap ms-auto">
                                    <button type="button" class="btn btn-xs btn-outline-primary fw-semibold py-1 px-2 btn-copy-cred"
                                            data-copy="{{ $acc->email }}"
                                            data-copy-label="Email ({{ $acc->email }})"
                                            title="Salin Gmail">
                                        <i class="bi bi-clipboard me-1"></i> Email
                                    </button>
                                    @if(!empty($acc->password))
                                        <button type="button" class="btn btn-xs btn-warning text-dark fw-bold py-1 px-2 btn-copy-cred"
                                                data-copy="{{ $acc->password }}"
                                                data-copy-label="Password ({{ $acc->email }})"
                                                title="Salin Password">
                                            <i class="bi bi-key me-1"></i> Sandi
                                        </button>
                                        <button type="button" class="btn btn-xs btn-dark fw-bold py-1 px-2 btn-copy-cred"
                                                data-copy="{{ $acc->email }}&#10;{{ $acc->password }}"
                                                data-copy-label="Email & Password ({{ $acc->email }})"
                                                title="Salin Email & Password sekaligus (2 baris)">
                                            <i class="bi bi-files me-1"></i> Dua-duanya
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 small">
                            <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                            Belum ada akun Gmail terdaftar. Tambahkan di menu <a href="/akun">Database Akun</a>.
                        </div>
                    @endforelse

                    <div class="text-center text-muted py-4 small d-none cred-empty-state">
                        <i class="bi bi-search fs-4 d-block mb-1 opacity-50"></i>
                        Tidak ada akun yang cocok dengan kata kunci pencarian.
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <a href="/akun" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="bi bi-pencil-square me-1"></i> Kelola / Edit Akun
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
