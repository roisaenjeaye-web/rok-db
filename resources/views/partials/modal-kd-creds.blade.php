@php
    $accGroups = $chars->groupBy('game_account_id');
@endphp
<div class="modal fade" id="modalCredsKD{{ $kd }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content cred-search-scope" id="kdCredScope{{ $kd }}">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="bi bi-key-fill text-primary me-1"></i> Akun &amp; Sandi KD #{{ $kd }}
                    </h6>
                    <span class="rok-chip gold cred-visible-count">{{ $accGroups->count() }} Akun</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <p class="text-muted small mb-0">Klik salin untuk copy Gmail atau Password ke clipboard.</p>
                    @if($accGroups->count() > 0)
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-rok-primary btn-copy-all-creds" data-target-list="#kdCredScope{{ $kd }}" data-format="pipe">
                                <i class="bi bi-clipboard-check"></i> Salin Semua
                            </button>
                            <button type="button" class="btn btn-xs btn-rok-ghost btn-copy-all-creds" data-target-list="#kdCredScope{{ $kd }}" data-format="tab">
                                <i class="bi bi-table"></i> Excel
                            </button>
                        </div>
                    @endif
                </div>

                @if($accGroups->count() > 3)
                    <div class="input-group input-group-sm mb-3">
                        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control border-start-0 input-search-creds" data-target-list="#kdCredScope{{ $kd }}" placeholder="Cari Gmail, IGN, atau catatan…">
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
                        <div class="p-3 rounded-3 border cred-account-item"
                             style="background: rgba(11, 15, 23, 0.55);"
                             data-search="{{ $searchStr }}"
                             data-email="{{ $acc->email ?? '' }}"
                             data-password="{{ $acc->password ?? '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2 text-truncate" style="max-width: 70%;">
                                    <span class="fw-bold text-truncate" style="font-size: 13px;">
                                        <i class="bi bi-envelope-at-fill text-primary me-1"></i> {{ $acc ? $acc->email : 'Tanpa Email' }}
                                    </span>
                                    @if($acc && ($acc->status ?: 'aman') !== 'aman')
                                        @php $accMeta = $acc->statusMeta(); @endphp
                                        <span class="badge {{ $accMeta['badge'] }}" style="font-size: 10px;">
                                            <i class="bi {{ $accMeta['icon'] }}"></i> {{ $accMeta['label'] }}
                                        </span>
                                    @endif
                                </div>
                                @if($acc)
                                    <button type="button" class="btn btn-xs btn-rok-ghost btn-copy-cred"
                                            data-copy="{{ $acc->email }}"
                                            data-copy-label="Email ({{ $acc->email }})">
                                        <i class="bi bi-clipboard"></i> Email
                                    </button>
                                @endif
                            </div>

                            @if($acc && !empty($acc->password))
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 rounded border flex-wrap gap-2" style="background: rgba(24,33,51,0.72);">
                                    <div class="d-flex align-items-center gap-2" style="font-size: 12px;">
                                        <code class="fw-bold rok-mono" style="color: var(--ink);" id="maskKdPass{{ $kd }}_{{ $acc->id }}" data-real-pass="{{ $acc->password }}" data-revealed="0">••••••••</code>
                                        <button type="button" class="btn btn-xs btn-rok-ghost btn-toggle-mask-pass" data-mask-target="maskKdPass{{ $kd }}_{{ $acc->id }}" title="Tampilkan / Sembunyikan Sandi">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                    <div class="d-flex gap-1 ms-auto">
                                        <button type="button" class="btn btn-xs btn-outline-warning btn-copy-cred"
                                                data-copy="{{ $acc->password }}"
                                                data-copy-label="Password ({{ $acc->email }})">
                                            <i class="bi bi-key"></i> Sandi
                                        </button>
                                        <button type="button" class="btn btn-xs btn-rok-primary btn-copy-cred"
                                                data-copy="{{ $acc->email }}&#10;{{ $acc->password }}"
                                                data-copy-label="Email &amp; Sandi ({{ $acc->email }})">
                                            <i class="bi bi-files"></i> Keduanya
                                        </button>
                                    </div>
                                </div>
                            @elseif($acc)
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 rounded border" style="background: rgba(24,33,51,0.5);">
                                    <span class="text-muted small">Password belum diisi</span>
                                    <a href="/akun" class="btn btn-xs btn-rok-ghost"><i class="bi bi-pencil"></i> Isi di Akun</a>
                                </div>
                            @endif

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 small text-muted" style="font-size: 11px;">
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <i class="bi bi-person-badge"></i>
                                    @foreach($cList as $ch)
                                        <span class="rok-chip" style="font-size: 10px;">{{ $ch->ign }}</span>
                                    @endforeach
                                </div>
                                @if($acc && $acc->notes)
                                    <span class="rok-chip cool" style="font-size: 10px;">{{ $acc->notes }}</span>
                                @endif
                            </div>

                            @if($acc)
                                <div class="d-flex justify-content-between align-items-center gap-2 pt-2 mt-2 border-top">
                                    <span class="text-muted small">Laporkan Status Akun</span>
                                    <form action="/akun/{{ $acc->id }}/status" method="POST" class="m-0 d-inline">
                                        @csrf
                                        <select name="status" onchange="this.form.submit()" class="form-select form-select-sm py-1" style="width: auto; font-size: 11.5px;">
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
                        Tidak ada akun yang cocok dengan pencarian.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-rok-ghost btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
