/**
 * RoK Joki — Progressive Disclosure & UX Engine
 * - Command Palette (Ctrl+K / Cmd+K) with XSS-safe DOM rendering
 * - Floating Bulk Action Bar for selected KD cards
 * - URL Hash -> Bootstrap Tab Sync (/admin#paydayBox, /admin#recapSettingsCard, etc.)
 * - Password visibility toggle on Auth pages
 * - Local client-side search/filter helpers (Buku Kas, etc.)
 */
(function () {
    'use strict';

    function escapeText(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function toast(msg, type) {
        if (window.Satset && typeof window.Satset.toast === 'function') {
            window.Satset.toast(msg, type || 'success');
        }
    }

    // ------------------------------------------------------------------
    // 1. Command Palette (Ctrl+K)
    // ------------------------------------------------------------------
    function initCommandPalette() {
        // ROIS ecosystem shell provides <x-rois.command-palette> (#roisCmdBackdrop).
        // Route .js-open-cmd triggers to it and avoid duplicate Ctrl+K listeners.
        if (document.getElementById('roisCmdBackdrop')) {
            document.addEventListener('click', (e) => {
                if (e.target.closest('.js-open-cmd')) {
                    e.preventDefault();
                    if (typeof window.roisOpenCmdPalette === 'function') {
                        window.roisOpenCmdPalette();
                    }
                }
            });
            return;
        }

        const modalEl = document.getElementById('rokCmdModal');
        const inputEl = document.getElementById('rokCmdInput');
        const listEl = document.getElementById('rokCmdResults');
        if (!modalEl || !inputEl || !listEl) return;

        let activeIndex = 0;
        let currentItems = [];

        function getAllCommands() {
            const items = [
                { group: 'Navigasi', icon: 'bi-alarm', label: 'Jadwal Farm (KD)', hint: '/jadwal', action: () => { window.location.href = '/jadwal'; } },
                { group: 'Navigasi', icon: 'bi-box-seam', label: 'Dashboard Stok & Gaji', hint: '/stok', action: () => { window.location.href = '/stok'; } },
                { group: 'Navigasi', icon: 'bi-people', label: 'Database Akun & Char', hint: '/akun', action: () => { window.location.href = '/akun'; } },
                { group: 'Navigasi', icon: 'bi-calculator', label: 'Kalkulator Pajak Trading Post', hint: '/kalkulator', action: () => { window.location.href = '/kalkulator'; } },
                { group: 'Navigasi', icon: 'bi-journal-text', label: 'Buku Kas & Riwayat Order', hint: '/riwayat', action: () => { window.location.href = '/riwayat'; } }
            ];

            if (document.querySelector('.sidebar a[href="/admin"]')) {
                items.push({ group: 'Navigasi', icon: 'bi-shield-lock', label: 'Panel Kontrol Admin', hint: '/admin', action: () => { window.location.href = '/admin'; } });
                items.push({ group: 'Navigasi', icon: 'bi-cash-stack', label: 'Admin: Payday Otomatis', hint: '#paydayBox', action: () => { window.location.href = '/admin#paydayBox'; } });
            }

            // Contextual Quick Actions on current page
            if (document.getElementById('modalAllCreds')) {
                items.push({
                    group: 'Aksi Cepat',
                    icon: 'bi-key-fill',
                    label: 'Buka Brankas Akun (Copy Gmail & Sandi)',
                    hint: 'Modal',
                    action: () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAllCreds')).show()
                });
            }
            if (document.getElementById('drawerBotControl')) {
                items.push({
                    group: 'Aksi Cepat',
                    icon: 'bi-robot',
                    label: 'Buka Panel Kontrol Bot WA & Utilitas',
                    hint: 'Drawer',
                    action: () => bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('drawerBotControl')).show()
                });
            }
            if (document.getElementById('drawerTambahAkun')) {
                items.push({
                    group: 'Aksi Cepat',
                    icon: 'bi-person-plus-fill',
                    label: 'Tambah Akun Gmail / Suntik Char',
                    hint: 'Drawer',
                    action: () => bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('drawerTambahAkun')).show()
                });
            }
            if (document.getElementById('drawerTambahKd')) {
                items.push({
                    group: 'Aksi Cepat',
                    icon: 'bi-plus-circle-fill',
                    label: 'Tambah KD Manual',
                    hint: 'Drawer',
                    action: () => bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('drawerTambahKd')).show()
                });
            }
            if (document.getElementById('modalTambahPesanan')) {
                items.push({
                    group: 'Aksi Cepat',
                    icon: 'bi-cart-plus',
                    label: 'Catat Order RSS Baru',
                    hint: 'Modal',
                    action: () => bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambahPesanan')).show()
                });
            }
            if (document.getElementById('btnToggleAudioAlarm')) {
                items.push({
                    group: 'Aksi Cepat',
                    icon: 'bi-volume-up-fill',
                    label: 'Toggle Alarm Suara Browser',
                    hint: 'ON/OFF',
                    action: () => document.getElementById('btnToggleAudioAlarm')?.click()
                });
            }
            items.push({
                group: 'Aksi Cepat',
                icon: 'bi-arrow-clockwise',
                label: 'Refresh Data Halaman',
                hint: 'Reload',
                action: () => {
                    if (window.Satset && typeof window.Satset.refresh === 'function') window.Satset.refresh();
                    else window.location.reload();
                }
            });

            // Dynamic KD jump items from active page
            document.querySelectorAll('.kd-card-wrapper[data-kd]').forEach(card => {
                const kd = card.getAttribute('data-kd');
                if (!kd) return;
                const ready = card.getAttribute('data-has-ready') === 'true';
                items.push({
                    group: 'Lompat ke Kingdom',
                    icon: ready ? 'bi-lightning-charge-fill' : 'bi-clock-history',
                    label: `KD #${kd}`,
                    hint: ready ? 'Ready' : 'Cooldown',
                    action: () => {
                        card.classList.remove('d-none');
                        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        const inner = card.querySelector('.rok-kd-card, .card') || card;
                        inner.classList.remove('rok-highlight-pulse');
                        void inner.offsetWidth;
                        inner.classList.add('rok-highlight-pulse');
                    }
                });
            });

            return items;
        }

        function render(query) {
            const q = String(query || '').trim().toLowerCase();
            const all = getAllCommands();
            currentItems = all.filter(it => !q || `${it.label} ${it.group} ${it.hint}`.toLowerCase().includes(q));
            activeIndex = 0;

            listEl.innerHTML = '';
            if (currentItems.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'text-center py-4 text-muted small';
                empty.textContent = `Tidak ada perintah atau KD yang cocok dengan "${query}".`;
                listEl.appendChild(empty);
                return;
            }

            let lastGroup = '';
            currentItems.forEach((it, idx) => {
                if (it.group !== lastGroup) {
                    lastGroup = it.group;
                    const gEl = document.createElement('div');
                    gEl.className = 'rok-cmd-group';
                    gEl.textContent = it.group;
                    listEl.appendChild(gEl);
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'rok-cmd-item' + (idx === activeIndex ? ' active' : '');
                btn.dataset.cmdIdx = String(idx);

                const left = document.createElement('span');
                left.className = 'd-flex align-items-center gap-2';
                const ico = document.createElement('i');
                ico.className = `bi ${it.icon}`;
                const lbl = document.createElement('span');
                lbl.textContent = it.label;
                left.appendChild(ico);
                left.appendChild(lbl);

                const hint = document.createElement('span');
                hint.className = 'rok-kbd';
                hint.textContent = it.hint;

                btn.appendChild(left);
                btn.appendChild(hint);
                btn.addEventListener('mouseenter', () => {
                    activeIndex = idx;
                    syncActive();
                });
                btn.addEventListener('click', () => runItem(idx));
                listEl.appendChild(btn);
            });
        }

        function syncActive() {
            listEl.querySelectorAll('.rok-cmd-item').forEach((el, i) => {
                el.classList.toggle('active', i === activeIndex);
                if (i === activeIndex) {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function runItem(idx) {
            const item = currentItems[idx];
            if (!item) return;
            const inst = bootstrap.Modal.getInstance(modalEl);
            if (inst) inst.hide();
            setTimeout(() => item.action(), 80);
        }

        function openPalette() {
            if (!(window.bootstrap && bootstrap.Modal)) return;
            const inst = bootstrap.Modal.getOrCreateInstance(modalEl);
            inst.show();
        }

        modalEl.addEventListener('show.bs.modal', () => {
            inputEl.value = '';
            render('');
        });
        modalEl.addEventListener('shown.bs.modal', () => {
            inputEl.focus();
        });

        inputEl.addEventListener('input', () => render(inputEl.value));
        inputEl.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (currentItems.length) {
                    activeIndex = (activeIndex + 1) % currentItems.length;
                    syncActive();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (currentItems.length) {
                    activeIndex = (activeIndex - 1 + currentItems.length) % currentItems.length;
                    syncActive();
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                runItem(activeIndex);
            }
        });

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                openPalette();
            }
        });

        document.addEventListener('click', (e) => {
            if (e.target.closest('.js-open-cmd')) {
                e.preventDefault();
                openPalette();
            }
        });
    }

    // ------------------------------------------------------------------
    // 2. Floating Bulk Action Bar (KD Selection)
    // ------------------------------------------------------------------
    function initBulkBar() {
        const bar = document.getElementById('rokBulkBar');
        const countEl = document.getElementById('rokBulkCount');
        if (!bar || !countEl) return;

        function getSelectedChecks() {
            return Array.from(document.querySelectorAll('.js-kd-select:checked'));
        }

        function sync() {
            const checked = getSelectedChecks();
            document.querySelectorAll('.js-kd-select').forEach(chk => {
                const card = chk.closest('.rok-kd-card');
                if (card) card.classList.toggle('is-selected', chk.checked);
            });
            countEl.textContent = `${checked.length} KD dipilih`;
            bar.classList.toggle('show', checked.length > 0);
        }

        document.addEventListener('change', (e) => {
            if (e.target.matches('.js-kd-select')) sync();
        });

        document.getElementById('rokBulkClear')?.addEventListener('click', () => {
            document.querySelectorAll('.js-kd-select:checked').forEach(chk => { chk.checked = false; });
            sync();
        });

        document.getElementById('rokBulkToggleDetails')?.addEventListener('click', () => {
            const checked = getSelectedChecks();
            if (!checked.length || !(window.bootstrap && bootstrap.Collapse)) return;
            const targets = checked
                .map(c => document.getElementById(`collapseKD${c.value}`))
                .filter(Boolean);
            const shouldOpen = targets.some(t => !t.classList.contains('show'));
            targets.forEach(t => {
                const inst = bootstrap.Collapse.getOrCreateInstance(t, { toggle: false });
                shouldOpen ? inst.show() : inst.hide();
            });
        });

        document.getElementById('rokBulkCopyWa')?.addEventListener('click', () => {
            const checked = getSelectedChecks();
            if (!checked.length) return;
            const lines = ['*REKAP KINGDOM TERPILIH (RoK Joki)*', '━━━━━━━━━━━━━━━━━'];
            checked.forEach(chk => {
                const card = chk.closest('.kd-card-wrapper');
                const btnWa = card ? card.querySelector('.btn-wa-single-kd') : null;
                const kd = chk.value;
                const ready = btnWa ? parseInt(btnWa.getAttribute('data-ready') || '0', 10) : 0;
                const total = btnWa ? parseInt(btnWa.getAttribute('data-total') || '0', 10) : 0;
                const cd = btnWa ? (btnWa.getAttribute('data-cooldown') || '') : '';
                if (ready > 0) {
                    lines.push(`• *KD #${kd}*: ${ready}/${total} char siap panen`);
                } else {
                    lines.push(`• *KD #${kd}*: Cooldown${cd ? ` (${cd})` : ''}`);
                }
            });
            const text = lines.join('\n');
            if (window.Satset && typeof window.Satset.copyText === 'function') {
                window.Satset.copyText(
                    text,
                    bar,
                    () => toast(`Rekap WA untuk <b>${checked.length} KD</b> disalin ke clipboard.`, 'success'),
                    () => toast('Gagal menyalin rekap WA.', 'danger')
                );
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => toast('Rekap WA disalin.', 'success'));
            }
        });
    }

    // ------------------------------------------------------------------
    // 3. URL Hash -> Bootstrap Tab Sync (Deep Links)
    // ------------------------------------------------------------------
    function initHashTabSync() {
        function activateFromHash() {
            const rawHash = (window.location.hash || '').replace(/^#/, '');
            if (!rawHash) return;
            const target = document.getElementById(rawHash);
            if (!target) return;

            const pane = target.closest('.tab-pane') || (target.classList.contains('tab-pane') ? target : null);
            if (pane && pane.id && window.bootstrap && bootstrap.Tab) {
                const trigger = document.querySelector(`[data-bs-toggle="tab"][data-bs-target="#${pane.id}"], [data-bs-toggle="pill"][data-bs-target="#${pane.id}"]`);
                if (trigger) {
                    bootstrap.Tab.getOrCreateInstance(trigger).show();
                }
            }
            setTimeout(() => {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 120);
        }

        activateFromHash();
        window.addEventListener('hashchange', activateFromHash);
    }

    // ------------------------------------------------------------------
    // 4. Password Toggle (Auth Pages) & Buku Kas Client-Side Filter
    // ------------------------------------------------------------------
    function initUtilityInteractions() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-toggle-password');
            if (!btn) return;
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : btn.parentElement?.querySelector('input');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });

        // Order Ledger filter & search (/riwayat)
        const orderSearch = document.getElementById('rokOrderSearch');
        const orderFilters = document.querySelectorAll('.js-order-filter');
        if (orderSearch || orderFilters.length > 0) {
            let statusFilter = 'all';
            function applyOrderFilter() {
                const q = (orderSearch?.value || '').trim().toLowerCase();
                let visible = 0;
                document.querySelectorAll('.js-order-row').forEach(row => {
                    const st = row.getAttribute('data-status') || '';
                    const hay = (row.getAttribute('data-search') || '').toLowerCase();
                    const ok = (statusFilter === 'all' || st === statusFilter) && (!q || hay.includes(q));
                    row.classList.toggle('d-none', !ok);
                    if (ok) visible++;
                });
                const empty = document.getElementById('rokOrderFilterEmpty');
                if (empty) empty.classList.toggle('d-none', visible > 0);
            }
            orderFilters.forEach(btn => {
                btn.addEventListener('click', () => {
                    statusFilter = btn.getAttribute('data-filter') || 'all';
                    orderFilters.forEach(b => b.classList.toggle('active', b === btn));
                    applyOrderFilter();
                });
            });
            orderSearch?.addEventListener('input', applyOrderFilter);
        }

        // Remove .rok-is-loading shimmer states smoothly after load
        document.querySelectorAll('.rok-is-loading').forEach(el => {
            el.classList.remove('rok-is-loading');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initCommandPalette();
        initBulkBar();
        initHashTabSync();
        initUtilityInteractions();
    });

    window.RokUX = { escapeText };
})();
