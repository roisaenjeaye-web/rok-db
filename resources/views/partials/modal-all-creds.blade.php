<div class="modal fade" id="modalAllCreds" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content cred-search-scope" id="allCredsScope">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="bi bi-key-fill text-primary me-1"></i> Brankas Akun — Gmail &amp; Password
                    </h6>
                    <span class="rok-chip gold cred-visible-count">{{ isset($accounts) ? $accounts->count() : 0 }} Akun</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-3">
                <div class="rok-toolbar mb-3">
                    <div class="input-group input-group-sm flex-grow-1" style="min-width: 200px;">
                        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control border-start-0 input-search-creds" data-target-list="#allCredsScope" placeholder="Cari Gmail, nomor KD, IGN char, atau catatan…">
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                        <button type="button" class="btn btn-xs btn-rok-primary btn-copy-all-creds" data-target-list="#allCredsScope" data-format="pipe" title="Salin semua akun yang tampil (Email | Password)">
                            <i class="bi bi-clipboard-check"></i> Salin Semua
                        </button>
                        <button type="button" class="btn btn-xs btn-rok-ghost btn-copy-all-creds" data-target-list="#allCredsScope" data-format="tab" title="Salin format Tab untuk Excel / Sheets">
                            <i class="bi bi-table"></i> Excel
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
                            $accMeta = $acc->statusMeta();
                        @endphp
                        <div class="p-3 rounded-3 border cred-account-item"
                             style="background: rgba(11, 15, 23, 0.55);"
                             data-search="{{ $searchStr }}"
                             data-email="{{ $acc->email }}"
                             data-password="{{ $acc->password ?? '' }}">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="overflow-hidden flex-grow-1" style="min-width: 210px;">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold text-truncate" style="font-size: 13.5px;">
                                            <i class="bi bi-envelope-fill text-primary me-1"></i>{{ $acc->email }}
                                        </span>
                                        @if(($acc->status ?: 'aman') !== 'aman')
                                            <span class="badge {{ $accMeta['badge'] }}" style="font-size: 10px;" title="{{ $acc->status_note ?: $accMeta['label'] }}">
                                                <i class="bi {{ $accMeta['icon'] }} me-1"></i>{{ $accMeta['label'] }}
                                            </span>
                                        @endif
                                        @if($acc->notes)
                                            <span class="rok-chip" style="font-size: 10px;">{{ $acc->notes }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-2 d-flex align-items-center flex-wrap gap-2" style="font-size: 12px;">
                                        @if(!empty($acc->password))
                                            <code class="px-2 py-1 rounded border rok-mono" style="background: rgba(24,33,51,0.85); color: var(--ink);" id="maskAllPass{{ $acc->id }}" data-real-pass="{{ $acc->password }}" data-revealed="0">••••••••</code>
                                            <button type="button" class="btn btn-xs btn-rok-ghost btn-toggle-mask-pass" data-mask-target="maskAllPass{{ $acc->id }}" title="Tampilkan / Sembunyikan Password">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        @else
                                            <span class="text-muted small">Password belum diisi</span>
                                        @endif

                                        @foreach($kdList as $kdNum)
                                            <span class="rok-chip cool" style="font-size: 10px;">KD #{{ $kdNum }}</span>
                                        @endforeach
                                        @if($acc->characters->isEmpty())
                                            <span class="rok-chip" style="font-size: 10px;">0 Char</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-1 flex-wrap ms-auto">
                                    <button type="button" class="btn btn-xs btn-rok-ghost btn-copy-cred"
                                            data-copy="{{ $acc->email }}"
                                            data-copy-label="Email ({{ $acc->email }})">
                                        <i class="bi bi-clipboard"></i> Email
                                    </button>
                                    @if(!empty($acc->password))
                                        <button type="button" class="btn btn-xs btn-outline-warning btn-copy-cred"
                                                data-copy="{{ $acc->password }}"
                                                data-copy-label="Password ({{ $acc->email }})">
                                            <i class="bi bi-key"></i> Sandi
                                        </button>
                                        <button type="button" class="btn btn-xs btn-rok-primary btn-copy-cred"
                                                data-copy="{{ $acc->email }}&#10;{{ $acc->password }}"
                                                data-copy-label="Email &amp; Password ({{ $acc->email }})">
                                            <i class="bi bi-files"></i> Keduanya
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="rok-empty-state py-4">
                            @include('partials.rok-icons-svg', ['name' => 'empty-vault'])
                            <div class="fw-bold mb-1">Brankas Akun Masih Kosong</div>
                            <div class="text-muted small mb-3">Tambahkan akun Gmail terlebih dahulu di menu Database Akun.</div>
                            <a href="/akun" class="btn btn-xs btn-rok-primary">Buka Database Akun</a>
                        </div>
                    @endforelse

                    <div class="text-center text-muted py-4 small d-none cred-empty-state">
                        <i class="bi bi-search fs-4 d-block mb-1 opacity-50"></i>
                        Tidak ada akun yang cocok dengan kata kunci pencarian.
                    </div>
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-between">
                <a href="/akun" class="btn btn-sm btn-rok-ghost">
                    <i class="bi bi-pencil-square"></i> Kelola / Edit Akun
                </a>
                <button type="button" class="btn btn-sm btn-rok-primary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
