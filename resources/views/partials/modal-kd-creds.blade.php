@php
    $accGroups = $chars->groupBy('game_account_id');
@endphp
<div class="modal fade" id="modalCredsKD{{ $kd }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow cred-search-scope" id="kdCredScope{{ $kd }}">
            <div class="modal-header bg-dark text-white py-2">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="modal-title fw-bold mb-0" style="font-size: 14px;">
                        <i class="bi bi-key-fill text-warning me-1"></i> Data Akun & Sandi KD #{{ $kd }}
                    </h6>
                    <span class="badge bg-secondary cred-visible-count" style="font-size: 10px;">{{ $accGroups->count() }} Akun</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <p class="text-muted small mb-0" style="font-size: 12px;">
                        <i class="bi bi-lightning-charge-fill text-warning"></i> Klik tombol <b>Salin</b> untuk copy Gmail atau Password langsung ke clipboard!
                    </p>
                    @if($accGroups->count() > 0)
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-dark fw-bold btn-copy-all-creds" data-target-list="#kdCredScope{{ $kd }}" data-format="pipe" title="Salin semua Gmail & Password di KD #{{ $kd }}">
                                <i class="bi bi-clipboard-check me-1"></i> Salin Semua
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary fw-bold btn-copy-all-creds" data-target-list="#kdCredScope{{ $kd }}" data-format="tab" title="Salin format Tab untuk Excel / Sheets">
                                <i class="bi bi-table me-1"></i> Excel
                            </button>
                        </div>
                    @endif
                </div>

                @if($accGroups->count() > 3)
                    <div class="input-group input-group-sm mb-3">
                        <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" class="form-control input-search-creds" data-target-list="#kdCredScope{{ $kd }}" placeholder="Cari Gmail, IGN, atau catatan...">
                    </div>
                @endif

                <div class="d-flex flex-column gap-2">
                    @forelse($accGroups as $accId => $cList)
                        @php
                            $acc = $cList->first()->gameAccount;
                            $searchStr = $acc
                                ? strtolower($acc->email . ' ' . ($acc->notes ?? '') . ' ' . $cList->pluck('ign')->implode(' '))
                                : '';
                        @endphp
                        <div class="card border p-3 bg-light rounded-3 shadow-xs mb-0 cred-account-item"
                             data-search="{{ $searchStr }}"
                             data-email="{{ $acc->email ?? '' }}"
                             data-password="{{ $acc->password ?? '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-1">
                                <div class="d-flex align-items-center gap-1 text-truncate" style="max-width: 70%;">
                                    <span class="fw-bold text-dark text-truncate" style="font-size: 13px;">
                                        <i class="bi bi-envelope-at-fill text-primary me-1"></i> {{ $acc ? $acc->email : 'Tanpa Email' }}
                                    </span>
                                    @if($acc && ($acc->status ?: 'aman') !== 'aman')
                                        @php $accMeta = $acc->statusMeta(); @endphp
                                        <span class="badge {{ $accMeta['badge'] }}" style="font-size: 10px;" title="{{ $acc->status_note ?: $accMeta['label'] }}">
                                            <i class="bi {{ $accMeta['icon'] }}"></i> {{ $accMeta['label'] }}
                                        </span>
                                    @endif
                                </div>
                                @if($acc)
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-copy-cred fw-semibold"
                                            data-copy="{{ $acc->email }}"
                                            data-copy-label="Email ({{ $acc->email }})"
                                            title="Salin Email">
                                        <i class="bi bi-clipboard me-1"></i> Salin Email
                                    </button>
                                @endif
                            </div>

                            @if($acc && !empty($acc->password))
                                <div class="d-flex justify-content-between align-items-center mb-2 bg-white p-2 rounded border flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-1 text-truncate" style="font-size: 12px; max-width: 100%;">
                                        <span class="text-muted"><i class="bi bi-key-fill text-warning me-1"></i> Sandi:</span>
                                        <code class="text-dark fw-bold" id="maskKdPass{{ $kd }}_{{ $acc->id }}" data-real-pass="{{ $acc->password }}" data-revealed="0">••••••••</code>
                                        <button type="button" class="btn btn-link btn-xs p-0 text-secondary btn-toggle-mask-pass" data-mask-target="maskKdPass{{ $kd }}_{{ $acc->id }}" title="Tampilkan / Sembunyikan Sandi">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    <div class="d-flex gap-1 ms-auto">
                                        <button type="button" class="btn btn-xs btn-warning text-dark fw-bold py-1 px-2 btn-copy-cred"
                                                data-copy="{{ $acc->password }}"
                                                data-copy-label="Password ({{ $acc->email }})"
                                                title="Salin Password">
                                            <i class="bi bi-key me-1"></i> Salin Sandi
                                        </button>
                                        <button type="button" class="btn btn-xs btn-dark fw-bold py-1 px-2 btn-copy-cred"
                                                data-copy="{{ $acc->email }}&#10;{{ $acc->password }}"
                                                data-copy-label="Email & Sandi ({{ $acc->email }})"
                                                title="Salin Email + Sandi (2 baris)">
                                            <i class="bi bi-files me-1"></i> Email + Sandi
                                        </button>
                                    </div>
                                </div>
                            @elseif($acc)
                                <div class="d-flex justify-content-between align-items-center mb-2 bg-white p-2 rounded border">
                                    <span class="text-muted small" style="font-size: 11px;">
                                        <i class="bi bi-exclamation-circle text-secondary me-1"></i> Password belum diisi
                                    </span>
                                    <a href="/akun" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 10px;">
                                        <i class="bi bi-pencil me-1"></i> Isi di Akun
                                    </a>
                                </div>
                            @endif

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 small text-muted" style="font-size: 11px;">
                                <div>
                                    <i class="bi bi-person-badge me-1"></i> Char:
                                    @foreach($cList as $ch)
                                        <span class="badge bg-white text-dark border me-1">{{ $ch->ign }}</span>
                                    @endforeach
                                </div>
                                @if($acc && $acc->notes)
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 10px;">
                                        <i class="bi bi-sticky me-1"></i>{{ $acc->notes }}
                                    </span>
                                @endif
                            </div>

                            @if($acc)
                                <div class="d-flex justify-content-between align-items-center gap-2 pt-2 mt-2 border-top">
                                    <span class="text-muted" style="font-size: 11px;">Laporkan Status Akun:</span>
                                    <form action="/akun/{{ $acc->id }}/status" method="POST" class="m-0 d-inline">
                                        @csrf
                                        <select name="status" onchange="this.form.submit()" class="form-select form-select-sm py-0 fw-semibold" style="width: auto; font-size: 11px;">
                                            @foreach(\App\Models\GameAccount::STATUS_LABELS as $stKey => $stLabel)
                                                <option value="{{ $stKey }}" {{ ($acc->status ?: 'aman') === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center text-muted small py-3">Tidak ada akun terhubung di KD ini</div>
                    @endforelse
                    <div class="text-center text-muted small py-3 d-none cred-empty-state">
                        <i class="bi bi-search me-1"></i> Tidak ada akun yang cocok dengan pencarian.
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light p-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
