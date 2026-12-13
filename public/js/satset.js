/**
 * Satset & Anti-Lag Interactive Button Engine
 * - Responsif instan saat tombol diklik (tanpa jeda/freeze)
 * - Mencegah double-click / spam request
 * - Dynamic AJAX execution untuk panen, log joki (-1 / reset), dan farm char
 * - Menjaga posisi scroll halaman (tidak meloncat ke atas)
 * - 100% aman tanpa mengubah logika dan tampilan web
 */

(function () {
    'use strict';

    // 1. Pulihkan posisi scroll jika ada reload sebelumnya
    document.addEventListener('DOMContentLoaded', function () {
        const savedScroll = sessionStorage.getItem('satset_scroll_pos');
        if (savedScroll !== null) {
            window.scrollTo({
                top: parseInt(savedScroll, 10),
                behavior: 'instant'
            });
            sessionStorage.removeItem('satset_scroll_pos');
        }

        initMobileNavigation();
        initLiveCountdowns();
        initKdFilters();
        initSatsetButtons();
        initWhatsAppReminders();
        initAudioAlarmEngine();
        init1ClickCopyEngine();
        initActiveSessionLock();
        initPwaInstallation();
        initRefreshEngine();
        initDeclarativeUiHelpers();
    });

    // Inisialisasi Tampilan Mobile Responsif (HP-Friendly)
    function initMobileNavigation() {
        // 1. Injeksi mobile.css jika belum ada
        if (!document.getElementById('rok-mobile-css')) {
            const link = document.createElement('link');
            link.id = 'rok-mobile-css';
            link.rel = 'stylesheet';
            link.href = '/css/mobile.css';
            document.head.appendChild(link);
        }

        const sidebar = document.querySelector('.sidebar');
        if (!sidebar) return;

        const path = window.location.pathname;

        // 2. Buat Top Header Mobile jika belum ada
        if (!document.querySelector('.mobile-header')) {
            const header = document.createElement('div');
            header.className = 'mobile-header';
            header.innerHTML = `
                <div class="brand m-0">
                    <i class="bi bi-shield-shaded text-primary me-1"></i>RoK<span>Joki</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button class="btn btn-sm text-white p-1 px-2 border-0 btn-satset-refresh" type="button" aria-label="Refresh halaman" title="Refresh Data Terbaru">
                        <i class="bi bi-arrow-clockwise fs-5"></i>
                    </button>
                    <button class="btn btn-sm text-white p-1 px-2 border-0" id="btnToggleMobileSidebar" type="button" aria-label="Toggle menu">
                        <i class="bi bi-list fs-3"></i>
                    </button>
                </div>
            `;
            document.body.insertBefore(header, document.body.firstChild);

            header.querySelector('#btnToggleMobileSidebar').addEventListener('click', toggleSidebar);
        }

        // 3. Buat Backdrop untuk menutup sidebar
        let backdrop = document.querySelector('.sidebar-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'sidebar-backdrop d-none';
            document.body.appendChild(backdrop);
            backdrop.addEventListener('click', closeSidebar);
        }

        function toggleSidebar() {
            const isOpen = sidebar.classList.contains('show');
            if (isOpen) {
                closeSidebar();
            } else {
                sidebar.classList.add('show');
                backdrop.classList.remove('d-none');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeSidebar() {
            sidebar.classList.remove('show');
            backdrop.classList.add('d-none');
            document.body.style.overflow = '';
        }

        sidebar.querySelectorAll('a').forEach(a => {
            a.addEventListener('click', closeSidebar);
        });

        // 4. Buat Bottom Navigation Bar (5 Menu Utama Joki)
        if (!document.querySelector('.mobile-bottom-nav')) {
            const bottomNav = document.createElement('div');
            bottomNav.className = 'mobile-bottom-nav';

            const items = [
                { href: '/stok', icon: 'bi-box-seam', label: 'Stok' },
                { href: '/kalkulator', icon: 'bi-calculator', label: 'Kalkulator' },
                { href: '/jadwal', icon: 'bi-alarm', label: 'Jadwal' },
                { href: '/akun', icon: 'bi-people', label: 'Akun' },
                { href: '/riwayat', icon: 'bi-journal-text', label: 'Kas' }
            ];

            bottomNav.innerHTML = items.map(item => {
                const isActive = (path === item.href) || (item.href === '/stok' && (path === '/' || path === ''));
                return `
                    <a href="${item.href}" class="${isActive ? 'active' : ''}">
                        <i class="bi ${item.icon}"></i>
                        <span>${item.label}</span>
                    </a>
                `;
            }).join('');

            document.body.appendChild(bottomNav);
        }
    }

    // Helper Escape HTML
    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Helper Toast Notification (Non-intrusive)
    function showSatsetToast(message, type = 'success') {
        let container = document.getElementById('satset-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'satset-toast-container';
            container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 99999; display: flex; flex-direction: column; gap: 8px; pointer-events: none;';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `alert alert-${type === 'success' ? 'success' : 'danger'} shadow border-0 py-2 px-3 m-0 d-flex align-items-center gap-2`;
        toast.style.cssText = 'pointer-events: auto; min-width: 260px; max-width: 420px; font-size: 13px; font-weight: 500; border-radius: 8px; animation: satsetFadeIn 0.2s ease-out;';
        toast.innerHTML = `
            <i class="bi ${type === 'success' ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger'} fs-6"></i>
            <div class="flex-grow-1">${message}</div>
            <button type="button" class="btn-close btn-close-sm" style="font-size: 10px;"></button>
        `;

        toast.querySelector('.btn-close').addEventListener('click', () => toast.remove());
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 2800);
    }

    // Tambahkan CSS animation keyframes
    if (!document.getElementById('satset-styles')) {
        const style = document.createElement('style');
        style.id = 'satset-styles';
        style.textContent = `
            @keyframes satsetFadeIn {
                from { opacity: 0; transform: translateY(-10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            @keyframes satsetSpin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
            .satset-spin {
                display: inline-block;
                animation: satsetSpin 0.65s linear infinite;
            }
            .btn-satset-loading {
                opacity: 0.75 !important;
                pointer-events: none !important;
                cursor: wait !important;
            }
        `;
        document.head.appendChild(style);
    }

    function initSatsetButtons() {
        // A. Intercept Form Adjust Log (-1 / +1 / Reset) di Jadwal -> Instan Tanpa Reload
        document.querySelectorAll('form[action*="/adjust-log"]').forEach(form => {
            if (form.dataset.satsetBound) return;
            form.dataset.satsetBound = 'true';

            form.addEventListener('submit', async function (e) {
                if (form.dataset.submitting === 'true') {
                    e.preventDefault();
                    return;
                }
                form.dataset.submitting = 'true';

                // Konfirmasi aman via data-confirm
                const confirmMsg = form.getAttribute('data-confirm');
                if (confirmMsg && !window.confirm(confirmMsg)) {
                    form.dataset.submitting = 'false';
                    e.preventDefault();
                    return;
                }

                e.preventDefault();
                const btn = form.querySelector('button[type="submit"]');
                const originalHtml = btn ? btn.innerHTML : '';
                if (btn) {
                    btn.classList.add('btn-satset-loading');
                    btn.disabled = true;
                }

                try {
                    const formData = new FormData(form);
                    const targetUrl = form.getAttribute('action') || (typeof form.action === 'string' ? form.action : form.attributes.action.value);
                    const response = await fetch(targetUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    if (response.ok && data.success) {
                        showSatsetToast(data.message, 'success');

                        // Perbarui angka langsung di card jika ada
                        const parentBox = form.closest('.bg-white.p-2');
                        if (parentBox && typeof data.farm_count !== 'undefined') {
                            const countEl = parentBox.querySelector('.fs-4.fw-bold');
                            if (countEl) {
                                countEl.innerHTML = `${data.farm_count}<span class="fs-6 text-muted fw-normal">x</span>`;
                            }
                            // Atur tombol -1 disabled jika sudah 0, dan hidupkan jika > 0
                            const decBtn = parentBox.querySelector('button.btn-decrement, button[title*="Kurangi"]');
                            if (decBtn) {
                                decBtn.disabled = (data.farm_count <= 0);
                            }
                        } else {
                            // Jika dari modal custom, reload halaman tapi pertahankan scroll
                            sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                            window.location.reload();
                        }
                    } else {
                        showSatsetToast(data.message || 'Gagal memproses permintaan', 'danger');
                    }
                } catch (err) {
                    // Fallback jika fetch bermasalah: submit form secara normal
                    HTMLFormElement.prototype.submit.call(form);
                    return;
                } finally {
                    form.dataset.submitting = 'false';
                    if (btn) {
                        btn.classList.remove('btn-satset-loading');
                        btn.innerHTML = originalHtml;
                        const parentBox = form.closest('.bg-white.p-2');
                        if (btn.classList.contains('btn-decrement') && parentBox) {
                            const currentNum = parseInt(parentBox.querySelector('.fs-4.fw-bold')?.innerText || '0', 10);
                            btn.disabled = (currentNum <= 0);
                        } else if (!btn.classList.contains('btn-decrement')) {
                            btn.disabled = false;
                        }
                    }
                }
            });
        });

        // B. Intercept Form Panen Serentak (/jadwal/kd/{kd}/farm)
        document.querySelectorAll('form[action*="/jadwal/kd/"][action*="/farm"]').forEach(form => {
            if (form.dataset.satsetBound) return;
            form.dataset.satsetBound = 'true';

            form.addEventListener('submit', async function (e) {
                if (form.dataset.submitting === 'true') {
                    e.preventDefault();
                    return;
                }
                form.dataset.submitting = 'true';

                e.preventDefault();
                const btn = form.querySelector('button[type="submit"]');
                const originalHtml = btn ? btn.innerHTML : '';
                if (btn) {
                    btn.classList.add('btn-satset-loading');
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memanen...';
                }

                try {
                    const formData = new FormData(form);
                    const targetUrl = form.getAttribute('action') || (typeof form.action === 'string' ? form.action : form.attributes.action.value);
                    const response = await fetch(targetUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    if (response.ok && data.success) {
                        showSatsetToast(data.message, 'success');
                        // Simpan scroll dan reload cepat agar status cooldown semua char terupdate
                        sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                        window.location.reload();
                    } else {
                        form.dataset.submitting = 'false';
                        showSatsetToast(data.message || 'Gagal panen', 'danger');
                        if (btn) {
                            btn.classList.remove('btn-satset-loading');
                            btn.innerHTML = originalHtml;
                            btn.disabled = false;
                        }
                    }
                } catch (err) {
                    form.dataset.submitting = 'false';
                    HTMLFormElement.prototype.submit.call(form);
                }
            });
        });

        // B2. Intercept Form Atur Jeda Macul (/jadwal/kd/{kd}/set-cooldown)
        document.querySelectorAll('form[action*="/set-cooldown"]').forEach(form => {
            if (form.dataset.satsetBound) return;
            form.dataset.satsetBound = 'true';

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = form.querySelector('button[type="submit"]');
                const originalHtml = btn ? btn.innerHTML : '';
                if (btn) {
                    btn.classList.add('btn-satset-loading');
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
                }

                try {
                    const formData = new FormData(form);
                    const targetUrl = form.getAttribute('action') || (typeof form.action === 'string' ? form.action : form.attributes.action.value);
                    const response = await fetch(targetUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    if (response.ok && data.success) {
                        showSatsetToast(data.message, 'success');
                        sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                        window.location.reload();
                    } else {
                        showSatsetToast(data.message || 'Gagal menyimpan jeda', 'danger');
                        if (btn) {
                            btn.classList.remove('btn-satset-loading');
                            btn.innerHTML = originalHtml;
                            btn.disabled = false;
                        }
                    }
                } catch (err) {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });
        });

        // C. Intercept Tombol "Selesai" Char (/akun/char/{id}/farm dan /akun/char-bulk/farm)
        document.querySelectorAll('form[action*="/akun/char/"][action*="/farm"], form[action*="/akun/char-bulk/farm"]').forEach(form => {
            if (form.dataset.satsetBound) return;
            form.dataset.satsetBound = 'true';

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                const btn = form.querySelector('button[type="submit"]');
                const originalHtml = btn ? btn.innerHTML : '';
                if (btn) {
                    btn.classList.add('btn-satset-loading');
                    btn.disabled = true;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
                }

                try {
                    const formData = new FormData(form);
                    const targetUrl = form.getAttribute('action') || (typeof form.action === 'string' ? form.action : form.attributes.action.value);
                    const response = await fetch(targetUrl, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();
                    if (response.ok && data.success) {
                        showSatsetToast(data.message, 'success');
                        // Simpan posisi scroll & reload agar card dan rincian cooldown sinkron sempurna
                        sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                        window.location.reload();
                    } else {
                        showSatsetToast(data.message || 'Gagal panen char', 'danger');
                        if (btn) {
                            btn.classList.remove('btn-satset-loading');
                            btn.innerHTML = originalHtml;
                            btn.disabled = false;
                        }
                    }
                } catch (err) {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });
        });

        // D. Anti-Double Click & Indikator Loading untuk Semua Form Lainnya
        document.querySelectorAll('form').forEach(form => {
            if (form.dataset.satsetBound) return;
            // Abaikan form logout atau kalkulator realtime
            const action = form.getAttribute('action') || '';
            if (action === '/logout' || action.includes('/kalkulator')) return;

            form.dataset.satsetBound = 'true';
            form.addEventListener('submit', function () {
                // Jangan disable jika validasi form HTML5 belum lengkap
                if (form.checkValidity && !form.checkValidity()) {
                    return;
                }

                const btn = form.querySelector('button[type="submit"]');
                if (btn && !btn.classList.contains('btn-satset-loading')) {
                    btn.classList.add('btn-satset-loading');
                    // Simpan scroll jika nanti reload
                    sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                    const text = btn.innerText.trim();
                    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> ${text}`;
                }
            });
        });
    }

    // 2. Real-time Ticking Countdown Timer (Otomatis update detik & unlock jika siap)
    function initLiveCountdowns() {
        const timerEls = document.querySelectorAll('span[data-target-time]');
        if (timerEls.length === 0) return;

        function updateTimers() {
            const now = Math.floor(Date.now() / 1000);

            timerEls.forEach(el => {
                const targetTime = parseInt(el.getAttribute('data-target-time'), 10);
                if (!targetTime || targetTime <= 0) return;

                const diff = targetTime - now;
                if (diff <= 0) {
                    el.innerHTML = '<span class="text-success fw-bold"><i class="bi bi-unlock-fill"></i> Semua Siap!</span>';
                    el.classList.remove('text-warning');
                    el.classList.add('text-success');

                    // Update parent card if exists
                    const cardWrapper = el.closest('.kd-card-wrapper');
                    if (cardWrapper && cardWrapper.getAttribute('data-has-ready') !== 'true') {
                        cardWrapper.setAttribute('data-has-ready', 'true');
                        const badge = cardWrapper.querySelector('.kd-status-badge');
                        if (badge) {
                            badge.innerHTML = '<span class="badge bg-success"><i class="bi bi-unlock-fill"></i> Ready</span>';
                        }
                    }

                    // Alert toast & audio alarm jika timer baru saja selesai di browser yang aktif
                    if (el.dataset.wasCountdown === 'true' && !el.dataset.hasAlerted) {
                        el.dataset.hasAlerted = 'true';
                        const kd = cardWrapper ? cardWrapper.getAttribute('data-kd') : '';
                        if (kd) {
                            showSatsetToast(`🔔 <b>KD #${kd} SUDAH SIAP PANEN!</b> <button type="button" class="btn btn-xs btn-success rounded-pill ms-2 text-white fw-bold px-2" onclick="window.Satset.sendSingleKdWA('${kd}')"><i class="bi bi-whatsapp"></i> WA</button>`, 'success');
                            if (window.triggerKdReadyAlarm) {
                                window.triggerKdReadyAlarm(kd);
                            }
                            if (window.SatsetTriggerHeartbeat) {
                                window.SatsetTriggerHeartbeat();
                            }
                        }
                    }
                } else {
                    el.dataset.wasCountdown = 'true';
                    const hours = Math.floor(diff / 3600);
                    const minutes = Math.floor((diff % 3600) / 60);
                    const seconds = diff % 60;

                    const hStr = hours > 0 ? `${hours}j ` : '';
                    const mStr = `${minutes}m `;
                    const sStr = `${seconds < 10 ? '0' : ''}${seconds}d`;

                    el.innerHTML = `<i class="bi bi-stopwatch text-warning me-1"></i>Tunggu <b>${hStr}${mStr}${sStr}</b>`;
                }
            });
        }

        updateTimers();
        setInterval(updateTimers, 1000);
    }

    // 3. Quick Filter & Search Bar untuk KD di Jadwal & Akun
    function initKdFilters() {
        const filterBtns = document.querySelectorAll('.btn-filter-kd');
        const searchInput = document.getElementById('inputSearchKD');
        const clearSearchBtn = document.getElementById('btnClearSearchKD');
        const cards = document.querySelectorAll('.kd-card-wrapper');
        const emptyState = document.getElementById('kd-filter-empty');
        const emptyIcon = document.getElementById('empty-state-icon');
        const emptyTitle = document.getElementById('empty-state-title');
        const emptyDesc = document.getElementById('empty-state-desc');
        const resetFilterBtn = document.getElementById('btnResetFilterToAll');

        if (cards.length === 0) return;

        let activeFilter = 'all';

        // Bersihkan otomatis jika browser mengautofill email ke input cari KD
        function sanitizeSearchInput() {
            if (!searchInput) return;
            const val = (searchInput.value || '').trim();
            if (val.includes('@') || val.includes('.com') || val.includes('.net') || val.includes('.org') || (isNaN(val.replace('#', '')) && val.length > 5)) {
                searchInput.value = '';
                if (clearSearchBtn) clearSearchBtn.classList.add('d-none');
                applyFilters();
            }
        }
        sanitizeSearchInput();
        [50, 150, 300, 600, 1200, 2000].forEach(ms => setTimeout(sanitizeSearchInput, ms));
        if (searchInput) {
            searchInput.addEventListener('change', sanitizeSearchInput);
        }

        function updateFilterButtonStyles() {
            filterBtns.forEach(btn => {
                const filter = btn.getAttribute('data-filter');
                btn.classList.remove('active', 'btn-dark', 'btn-danger', 'btn-secondary', 'btn-outline-dark', 'btn-outline-danger', 'btn-outline-secondary');

                if (filter === activeFilter) {
                    btn.classList.add('active');
                    if (filter === 'all') btn.classList.add('btn-dark');
                    else if (filter === 'ready') btn.classList.add('btn-danger');
                    else if (filter === 'cooldown') btn.classList.add('btn-secondary');
                } else {
                    if (filter === 'all') btn.classList.add('btn-outline-secondary');
                    else if (filter === 'ready') btn.classList.add('btn-outline-danger');
                    else if (filter === 'cooldown') btn.classList.add('btn-outline-secondary');
                }
            });
        }

        function applyFilters() {
            let visibleCount = 0;
            const currentSearch = searchInput ? searchInput.value.trim().toLowerCase().replace('#', '') : '';

            // Tampilkan tombol silang jika ada teks pencarian
            if (clearSearchBtn) {
                if (currentSearch.length > 0) {
                    clearSearchBtn.classList.remove('d-none');
                } else {
                    clearSearchBtn.classList.add('d-none');
                }
            }

            cards.forEach(card => {
                const kdNum = (card.getAttribute('data-kd') || '').toLowerCase();
                const hasReady = card.getAttribute('data-has-ready') === 'true';

                let matchFilter = true;
                if (activeFilter === 'ready') {
                    matchFilter = hasReady;
                } else if (activeFilter === 'cooldown') {
                    matchFilter = !hasReady;
                }

                let matchSearch = true;
                if (currentSearch) {
                    matchSearch = kdNum.includes(currentSearch);
                }

                if (matchFilter && matchSearch) {
                    card.classList.remove('d-none');
                    visibleCount++;
                } else {
                    card.classList.add('d-none');
                }
            });

            // Handle Banner Kosong (Empty State) jika tidak ada kartu yang cocok
            if (emptyState) {
                if (visibleCount === 0) {
                    emptyState.classList.remove('d-none');
                    if (currentSearch) {
                        if (emptyIcon) emptyIcon.className = 'bi bi-search fs-1 text-secondary opacity-75';
                        if (emptyTitle) emptyTitle.innerText = `Tidak ada Kingdom yang cocok dengan "${currentSearch}"`;
                        if (emptyDesc) emptyDesc.innerText = 'Pastikan nomor Kingdom yang dicari benar (contoh: 2359 atau 3868).';
                    } else if (activeFilter === 'ready') {
                        if (emptyIcon) emptyIcon.className = 'bi bi-clock-history fs-1 text-warning opacity-75';
                        if (emptyTitle) emptyTitle.innerText = 'Semua Kingdom Sedang Masa Jeda (Cooldown)';
                        if (emptyDesc) emptyDesc.innerText = 'Belum ada akun farm yang siap panen saat ini. Silakan klik tombol di bawah untuk melihat KD yang sedang cooldown atau semua KD.';
                    } else if (activeFilter === 'cooldown') {
                        if (emptyIcon) emptyIcon.className = 'bi bi-check-circle fs-1 text-success opacity-75';
                        if (emptyTitle) emptyTitle.innerText = 'Tidak Ada Kingdom yang Sedang Cooldown';
                        if (emptyDesc) emptyDesc.innerText = 'Semua Kingdom sudah siap panen!';
                    }
                } else {
                    emptyState.classList.add('d-none');
                }
            }
        }

        window.Satset = window.Satset || {};
        window.Satset.setFilter = function (filter) {
            activeFilter = filter;
            updateFilterButtonStyles();
            applyFilters();
        };

        window.Satset.clearSearch = function () {
            if (searchInput) {
                searchInput.value = '';
            }
            if (clearSearchBtn) {
                clearSearchBtn.classList.add('d-none');
            }
            applyFilters();
        };

        filterBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                activeFilter = this.getAttribute('data-filter') || 'all';
                updateFilterButtonStyles();
                applyFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', window.Satset.clearSearch);
        }

        if (resetFilterBtn) {
            resetFilterBtn.addEventListener('click', function () {
                window.Satset.clearSearch();
                window.Satset.setFilter('all');
            });
        }

        // Terapkan filter awal
        updateFilterButtonStyles();
        applyFilters();
    }

    // Helper parse nilai / rumus matematika RSS cell (contoh: "10+10+10" -> 30)
    function parseRssMath(val) {
        if (!val) return 0;
        if (typeof val === 'number') return val;
        let str = String(val).trim().replace(/^=\s*/, '').replace(/,/g, '.');
        str = str.replace(/[^0-9+\-*/.()]/g, '');
        if (!str) return 0;
        str = str.replace(/[+\-*/]+$/, '').trim();
        if (!str) return 0;
        try {
            const evaluated = Function('"use strict"; return (' + str + ')')();
            return (typeof evaluated === 'number' && isFinite(evaluated)) ? Math.max(0, evaluated) : 0;
        } catch (e) {
            const parts = str.split('+');
            let sum = 0;
            for (const p of parts) {
                const n = parseFloat(p.trim());
                if (!isNaN(n)) sum += n;
            }
            return Math.max(0, sum);
        }
    }
    window.parseRssMath = parseRssMath;

    // 4. Salin Format Pesanan WhatsApp Profesional (1-Click)
    window.copyWhatsAppFormat = function () {
        const kd = document.getElementById('input_kd') ? document.getElementById('input_kd').value.trim() : '';
        const foodRaw = document.getElementById('input_food') ? document.getElementById('input_food').value : '';
        const woodRaw = document.getElementById('input_wood') ? document.getElementById('input_wood').value : '';
        const stoneRaw = document.getElementById('input_stone') ? document.getElementById('input_stone').value : '';
        const goldRaw = document.getElementById('input_gold') ? document.getElementById('input_gold').value : '';

        const food = parseRssMath(foodRaw);
        const wood = parseRssMath(woodRaw);
        const stone = parseRssMath(stoneRaw);
        const gold = parseRssMath(goldRaw);
        const tax = parseFloat(document.getElementById('input_tax') ? document.getElementById('input_tax').value : 0) || 8;
        const pricePerM = parseFloat(document.getElementById('input_price') ? document.getElementById('input_price').value : 0) || 0;

        const totalGross = food + wood + stone + gold;
        if (totalGross <= 0) {
            showSatsetToast('Silakan isi jumlah RSS terlebih dahulu di kalkulator!', 'danger');
            return;
        }

        const isDeduct = document.getElementById('mode_deduct') ? document.getElementById('mode_deduct').checked : true;
        let totalNet = 0;
        let taxAmount = 0;

        if (isDeduct) {
            taxAmount = totalGross * (tax / 100);
            totalNet = totalGross - taxAmount;
        } else {
            const taxFactor = (1 - (tax / 100));
            const neededGross = taxFactor > 0 ? (totalGross / taxFactor) : totalGross;
            taxAmount = neededGross - totalGross;
            totalNet = totalGross;
        }

        const totalPrice = pricePerM > 0 ? Math.round(totalNet * pricePerM) : 0;

        let rssList = [];
        if (food > 0) {
            const note = /[\+\-\*\/]/.test(foodRaw) ? ` _(${foodRaw.trim()})_` : '';
            rssList.push(`  🌽 Food: ${food.toFixed(2)}M${note}`);
        }
        if (wood > 0) {
            const note = /[\+\-\*\/]/.test(woodRaw) ? ` _(${woodRaw.trim()})_` : '';
            rssList.push(`  🪵 Wood: ${wood.toFixed(2)}M${note}`);
        }
        if (stone > 0) {
            const note = /[\+\-\*\/]/.test(stoneRaw) ? ` _(${stoneRaw.trim()})_` : '';
            rssList.push(`  🪨 Stone: ${stone.toFixed(2)}M${note}`);
        }
        if (gold > 0) {
            const note = /[\+\-\*\/]/.test(goldRaw) ? ` _(${goldRaw.trim()})_` : '';
            rssList.push(`  🪙 Gold: ${gold.toFixed(2)}M${note}`);
        }

        let text = `👑 *DETAIL PESANAN RSS RoK* 👑\n`;
        text += `-----------------------------------\n`;
        if (kd) text += `📍 *Kingdom*: #${kd}\n`;
        text += `📦 *Rincian RSS*:\n${rssList.join('\n')}\n`;
        text += `-----------------------------------\n`;
        text += `📊 *Total Kirim*: ${isDeduct ? totalGross.toFixed(2) : (totalGross + taxAmount).toFixed(2)}M\n`;
        text += `🛡️ *Pajak TP*: ${tax}%\n`;
        text += `✅ *Bersih Diterima*: ${totalNet.toFixed(2)}M\n`;
        if (totalPrice > 0) {
            text += `💰 *Total Biaya*: Rp ${totalPrice.toLocaleString('id-ID')}\n`;
        }
        text += `-----------------------------------\n`;
        text += `🚀 *Status*: Siap Kirim / Diproses\n`;
        text += `Terima kasih sudah order! 🙏`;

        navigator.clipboard.writeText(text).then(() => {
            showSatsetToast('✅ Format WhatsApp berhasil disalin! Tinggal tempel (paste) di chat pembeli.', 'success');
        }).catch(() => {
            // Fallback manual copy
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            showSatsetToast('✅ Format WhatsApp disalin ke clipboard!', 'success');
        });
    };

    // 5. Fitur Pengingat WhatsApp Direct (Satset)
    function sendDirectWhatsApp(message, targetPhone = null) {
        let phone = targetPhone !== null ? targetPhone : (localStorage.getItem('rok_wa_phone') || '');
        let cleanPhone = phone.replace(/[^0-9]/g, '');
        if (cleanPhone.startsWith('08')) {
            cleanPhone = '628' + cleanPhone.substring(2);
        }

        const waUrl = cleanPhone
            ? `https://api.whatsapp.com/send?phone=${cleanPhone}&text=${encodeURIComponent(message)}`
            : `https://api.whatsapp.com/send?text=${encodeURIComponent(message)}`;

        window.open(waUrl, '_blank');
    }

    function getDashboardPublicUrl() {
        if (window.location.origin.includes('localhost') || window.location.origin.includes('127.0.0.1')) {
            return 'https://rok-db.vercel.app/jadwal';
        }
        return window.location.origin + '/jadwal';
    }

    function formatSingleKdWaMessage(kd, readyCount, totalChars, targetTime, cooldownHours, workerName) {
        const nowSec = Math.floor(Date.now() / 1000);
        const isReady = (!targetTime || targetTime <= nowSec || readyCount > 0);
        const currentUrl = getDashboardPublicUrl();
        const cdNum = parseFloat(cooldownHours) || 4;
        const cdStr = Number.isInteger(cdNum) ? cdNum : cdNum.toFixed(1);

        let text = '';
        if (isReady) {
            text += `🚨 *PANGGILAN PANEN FARM RoK* 🚨\n`;
            text += `━━━━━━━━━━━━━━━━━\n`;
            text += `🏰 *Kingdom:* KD #${kd}\n`;
            text += `✅ *Status:* SUDAH SIAP PANEN!\n`;
            text += `👥 *Total Char:* ${readyCount || totalChars} Char Siap\n`;
            text += `⏱️ *Siklus:* Tiap ${cdStr} Jam\n`;
            text += `@all\n`;
            text += `━━━━━━━━━━━━━━━━━\n`;
            text += `🔗 *Buka Dashboard:* ${currentUrl}\n`;
            text += `_Pesan otomatis dari Bot RoK Joki. Yuk gas macul sekarang!_ 🌾🚜`;
        } else {
            const diff = targetTime - nowSec;
            const hours = Math.floor(diff / 3600);
            const minutes = Math.floor((diff % 3600) / 60);
            const sisaStr = (hours > 0 ? `${hours} Jam ` : '') + `${minutes} Menit`;

            const targetDate = new Date(targetTime * 1000);
            const jamSelesai = targetDate.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';

            text += `🔔 *PENGINGAT JADWAL FARM RoK* 🔔\n`;
            text += `━━━━━━━━━━━━━━━━━\n`;
            text += `🏰 *Kingdom:* KD #${kd}\n`;
            text += `⏳ *Status:* Sedang Masa Jeda (Cooldown)\n`;
            text += `⏱️ *Sisa Waktu:* ${sisaStr} lagi\n`;
            text += `🎯 *Estimasi Siap:* pk ${jamSelesai}\n`;
            text += `👥 *Target Char:* ${totalChars} Char\n`;
            text += `⏱️ *Siklus:* Tiap ${cdStr} Jam\n`;
            text += `@all\n`;
            text += `━━━━━━━━━━━━━━━━━\n`;
            text += `🔗 *Buka Dashboard:* ${currentUrl}\n`;
            text += `_Pesan dari Bot RoK Joki. Set alarm jam ${jamSelesai}!_ ⏰`;
        }
        return text;
    }

    function formatAllKdWaMessage() {
        const cards = document.querySelectorAll('.kd-card-wrapper');
        const nowSec = Math.floor(Date.now() / 1000);
        const nowStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' WIB';
        const currentUrl = getDashboardPublicUrl();
        
        let readyList = [];
        let cooldownList = [];

        cards.forEach(card => {
            const kd = card.getAttribute('data-kd');
            const btnWa = card.querySelector('.btn-wa-single-kd');
            let ready = 0;
            let total = 0;
            let targetTime = 0;

            if (btnWa) {
                ready = parseInt(btnWa.getAttribute('data-ready'), 10) || 0;
                total = parseInt(btnWa.getAttribute('data-total'), 10) || 0;
                targetTime = parseInt(btnWa.getAttribute('data-target-time'), 10) || 0;
            }

            const isReady = (!targetTime || targetTime <= nowSec || ready > 0);
            if (isReady) {
                readyList.push(`• *KD #${kd}*: ${ready || total} Char Siap Panen!`);
            } else {
                const diff = targetTime - nowSec;
                const hours = Math.floor(diff / 3600);
                const minutes = Math.floor((diff % 3600) / 60);
                const sisaStr = (hours > 0 ? `${hours}j ` : '') + `${minutes}m`;
                const targetDate = new Date(targetTime * 1000);
                const jamSelesai = targetDate.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                cooldownList.push(`• *KD #${kd}*: Tunggu ${sisaStr} (pk ${jamSelesai})`);
            }
        });

        let text = `📋 *REKAP PENGINGAT JADWAL FARM RoK* 📋\n`;
        text += `🗓️ *Waktu:* ${nowStr}\n`;
        text += `━━━━━━━━━━━━━━━━━\n\n`;

        if (readyList.length > 0) {
            text += `🟢 *SIAP PANEN (READY - ${readyList.length} KD):*\n`;
            text += readyList.join('\n') + `\n\n`;
        } else {
            text += `🟢 *SIAP PANEN:* (Semua KD sedang masa jeda)\n\n`;
        }

        if (cooldownList.length > 0) {
            text += `⏳ *SEDANG JEDA (COOLDOWN - ${cooldownList.length} KD):*\n`;
            text += cooldownList.join('\n') + `\n\n`;
        }

        text += `@all\n`;
        text += `━━━━━━━━━━━━━━━━━\n`;
        text += `🔗 *Buka Dashboard:* ${currentUrl}\n`;
        text += `_Update langsung dari RoK Joki Admin Satset!_ 🌾🚜`;

        return text;
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
               document.querySelector('input[name="_token"]')?.value || '';
    }

    function initWhatsAppReminders() {
        // A. Handle tombol Manual WA per KD (buka chat WA langsung)
        document.querySelectorAll('.btn-wa-single-kd').forEach(btn => {
            if (btn.dataset.waBound) return;
            btn.dataset.waBound = 'true';

            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const kd = btn.getAttribute('data-kd');
                const ready = parseInt(btn.getAttribute('data-ready'), 10) || 0;
                const total = parseInt(btn.getAttribute('data-total'), 10) || 0;
                const targetTime = parseInt(btn.getAttribute('data-target-time'), 10) || 0;
                const cooldownHours = btn.getAttribute('data-cooldown-hours') || '4.0';
                const worker = btn.getAttribute('data-worker') || 'Rois';

                const msg = formatSingleKdWaMessage(kd, ready, total, targetTime, cooldownHours, worker);
                sendDirectWhatsApp(msg);
                showSatsetToast(`✅ Membuka WhatsApp Pengingat KD #${kd}...`, 'success');
            });
        });

        // B. Handle tombol 1-Click Bot WA per KD (Kirim via Bot Fonnte tanpa buka WA)
        document.querySelectorAll('.btn-bot-notify-kd').forEach(btn => {
            if (btn.dataset.botBound) return;
            btn.dataset.botBound = 'true';

            btn.addEventListener('click', async function (e) {
                e.preventDefault();
                const kd = btn.getAttribute('data-kd');
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width: 12px; height: 12px;"></span>';
                btn.disabled = true;

                try {
                    const res = await fetch(`/bot/notify-kd/${kd}`, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        showSatsetToast(`🤖 <b>Sukses!</b> Pengingat KD #${kd} otomatis terkirim via Bot WA!`, 'success');
                    } else {
                        showSatsetToast(data.message || 'Gagal mengirim via Bot WA', 'danger');
                        // Jika token belum diset, buka modal setting
                        if (data.message && data.message.includes('Token')) {
                            const modalEl = document.getElementById('modalSettingWA');
                            if (modalEl && window.bootstrap) new bootstrap.Modal(modalEl).show();
                        }
                    }
                } catch (err) {
                    showSatsetToast('Gagal menghubungi server bot', 'danger');
                } finally {
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }
            });
        });

        // C. Handle tombol Rekap Manual WA di Header
        const btnShareAll = document.getElementById('btnShareAllWA');
        if (btnShareAll && !btnShareAll.dataset.waBound) {
            btnShareAll.dataset.waBound = 'true';
            btnShareAll.addEventListener('click', function () {
                const msg = formatAllKdWaMessage();
                sendDirectWhatsApp(msg);
                showSatsetToast('✅ Membuka WhatsApp Rekap Semua KD...', 'success');
            });
        }

        // D. Handle tombol Rekap Bot WA Otomatis di Header
        const btnBotShareAll = document.getElementById('btnBotShareAll');
        if (btnBotShareAll && !btnBotShareAll.dataset.botBound) {
            btnBotShareAll.dataset.botBound = 'true';
            btnBotShareAll.addEventListener('click', async function () {
                const originalHtml = btnBotShareAll.innerHTML;
                btnBotShareAll.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengirim...';
                btnBotShareAll.disabled = true;

                try {
                    const res = await fetch('/bot/notify-all', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        showSatsetToast('🤖 <b>Sukses!</b> Rekap semua KD berhasil dikirim otomatis oleh Bot WA Fonnte!', 'success');
                    } else {
                        showSatsetToast(data.message || 'Gagal mengirim rekap bot', 'danger');
                    }
                } catch (err) {
                    showSatsetToast('Gagal menghubungi server bot', 'danger');
                } finally {
                    btnBotShareAll.innerHTML = originalHtml;
                    btnBotShareAll.disabled = false;
                }
            });
        }

        // E. Handle Modal Pengaturan Bot WhatsApp (Fonnte API)
        const modalEl = document.getElementById('modalSettingWA');
        if (modalEl) {
            const inputToken = document.getElementById('inputFonnteToken');
            const inputBackupTokens = document.getElementById('inputFonnteBackupTokens');
            const inputPhone = document.getElementById('inputSettingWAPhone');
            const checkAuto = document.getElementById('checkAutoNotify');
            const inputUnreplied = document.getElementById('inputSpamUnrepliedInterval');
            const inputMaxWork = document.getElementById('inputMaxWorkMinutes');
            const inputOverdue = document.getElementById('inputSpamOverdueInterval');
            const badgeStatus = document.getElementById('badgeDeviceStatus');
            const btnToggleEye = document.getElementById('btnToggleTokenVisibility');
            const btnSave = document.getElementById('btnSaveBotSettings');
            const btnTestSend = document.getElementById('btnTestBotSend');
            const btnTestConn = document.getElementById('btnTestDeviceConn');
            const inputWebhook = document.getElementById('inputWebhookUrl');
            const btnCopyWebhook = document.getElementById('btnCopyWebhookUrl');
            const inputCronUrl = document.getElementById('inputCronUrl');
            const btnCopyCronUrl = document.getElementById('btnCopyCronUrl');
            const btnRunCronNow = document.getElementById('btnRunCronNow');
            const cronStatusBadge = document.getElementById('badgeCronStatus');
            const cronStatusDetail = document.getElementById('cronStatusDetail');

            function renderCronStatus(meta) {
                if (!cronStatusBadge || !cronStatusDetail) return;
                if (!meta || !meta.checked_at_wib) {
                    cronStatusBadge.className = 'badge bg-danger';
                    cronStatusBadge.textContent = 'Belum Pernah Jalan';
                    cronStatusDetail.innerHTML = '⚠️ <b>Scheduler eksternal belum pernah memanggil URL cron.</b> Pasang di <b>cron-job.org</b> agar bot tetap spam 24/7 walau tab browser ditutup.';
                    return;
                }
                const ago = meta.checked_ago_minutes;
                const stale = !!meta.is_stale;
                const isFailed = meta.last_result_note === 'failed';
                if (isFailed) {
                    cronStatusBadge.className = 'badge bg-danger';
                    cronStatusBadge.textContent = `Gagal Kirim WA (${ago <= 0 ? 'Baru saja' : `${ago}m lalu`})`;
                } else {
                    cronStatusBadge.className = stale ? 'badge bg-warning text-dark' : 'badge bg-success';
                    cronStatusBadge.textContent = stale
                        ? `Terlambat (${ago}m lalu)`
                        : `Aktif (${ago <= 0 ? 'Baru saja' : `${ago}m lalu`})`;
                }
                const sentTxt = meta.last_sent_at_wib
                    ? `${meta.last_sent_at_wib} (${meta.last_sent_ago_minutes}m lalu)`
                    : 'Belum ada';
                const errLine = meta.last_error
                    ? `<div class="text-danger fw-semibold mt-1">❌ Error terakhir: ${escapeHtml(meta.last_error)}</div>`
                    : '';
                cronStatusDetail.innerHTML = `Cek terakhir: <b>${escapeHtml(meta.checked_at_wib)}</b> via <b>${escapeHtml(meta.source || '-')}</b> · Spam WA terakhir: <b>${escapeHtml(sentTxt)}</b>${errLine}`;
            }

            function syncQuickBtns(selector, val) {
                document.querySelectorAll(selector).forEach(b => {
                    if (parseInt(b.dataset.val, 10) === parseInt(val, 10)) {
                        b.classList.remove('btn-outline-secondary');
                        b.classList.add('active', 'btn-outline-primary', 'fw-bold');
                    } else {
                        b.classList.remove('active', 'btn-outline-primary', 'fw-bold');
                        b.classList.add('btn-outline-secondary');
                    }
                });
            }

            // Quick button click listeners
            document.addEventListener('click', function(e) {
                const bUnreplied = e.target.closest('.btn-quick-unreplied');
                if (bUnreplied && inputUnreplied) {
                    inputUnreplied.value = bUnreplied.dataset.val;
                    syncQuickBtns('.btn-quick-unreplied', bUnreplied.dataset.val);
                }
                const bMaxWork = e.target.closest('.btn-quick-maxwork');
                if (bMaxWork && inputMaxWork) {
                    inputMaxWork.value = bMaxWork.dataset.val;
                    syncQuickBtns('.btn-quick-maxwork', bMaxWork.dataset.val);
                }
                const bOverdue = e.target.closest('.btn-quick-overdue');
                if (bOverdue && inputOverdue) {
                    inputOverdue.value = bOverdue.dataset.val;
                    syncQuickBtns('.btn-quick-overdue', bOverdue.dataset.val);
                }
            });

            function bindInputCopy(btn, input, msg) {
                if (!btn || !input) return;
                btn.addEventListener('click', function () {
                    const urlVal = input.value;
                    const done = () => showSatsetToast(msg, 'success');
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(urlVal).then(done).catch(() => {
                            input.select();
                            document.execCommand('copy');
                            done();
                        });
                    } else {
                        input.select();
                        document.execCommand('copy');
                        done();
                    }
                });
            }

            bindInputCopy(btnCopyWebhook, inputWebhook, '📋 <b>URL Webhook disalin!</b> Tempel di dashboard Fonnte menu Webhook.');
            bindInputCopy(btnCopyCronUrl, inputCronUrl, '📋 <b>URL Cron disalin!</b> Pasang interval 5 menit di cron-job.org.');

            if (btnRunCronNow) {
                btnRunCronNow.addEventListener('click', async function () {
                    const origHtml = btnRunCronNow.innerHTML;
                    btnRunCronNow.disabled = true;
                    btnRunCronNow.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengecek...';
                    try {
                        const res = await fetch('/bot/check-auto-notify?source=manual', {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (data.cron_meta) renderCronStatus(data.cron_meta);
                        if (res.ok && data.success !== false && data.notified_count > 0) {
                            showSatsetToast(`🔔 <b>Spam terkirim!</b> ${data.notified_count} KD dinotifikasi ke WhatsApp.`, 'success');
                        } else if (res.ok && data.auto_enabled === false) {
                            showSatsetToast('😴 Bot sedang dalam Mode Tidur (Auto-Notify dimatikan).', 'danger');
                        } else if (res.ok && data.quiet_hours) {
                            showSatsetToast('🌙 Bot sedang dalam Jam Hening Malam (00:00 - 08:00 WIB).', 'info');
                        } else if (res.ok && data.throttled) {
                            showSatsetToast('⏳ Notifikasi bot baru saja dikirim dalam 90 detik terakhir.', 'info');
                        } else if (res.ok && data.success !== false) {
                            showSatsetToast(`✅ Dicek: belum ada KD yang jatuh tempo spam (Unreplied: ${data.unreplied_count || 0}, Overdue: ${data.overdue_count || 0}).`, 'success');
                        } else {
                            const errMsg = (data.device_health && data.device_health.message) ? data.device_health.message : (data.message || 'Gagal menjalankan pengecekan spam');
                            showSatsetToast(`❌ <b>Bot Gagal:</b> ${escapeHtml(errMsg)}`, 'danger');
                        }
                    } catch (e) {
                        showSatsetToast('Gagal menghubungi server bot', 'danger');
                    } finally {
                        btnRunCronNow.disabled = false;
                        btnRunCronNow.innerHTML = origHtml;
                    }
                });
            }

            async function loadBotSettings() {
                try {
                    const res = await fetch('/bot/settings', {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.success) {
                        if (inputToken) inputToken.value = data.fonnte_token || '';
                        if (inputBackupTokens) inputBackupTokens.value = data.fonnte_backup_tokens || '';
                        if (inputPhone) inputPhone.value = data.target_phone || '';
                        if (checkAuto) {
                            checkAuto.checked = !!data.is_auto_notify;
                            const lblAuto = document.getElementById('lblCheckAutoNotify');
                            if (lblAuto) {
                                lblAuto.innerHTML = checkAuto.checked ? '🔔 Pengingat Bot CD: AKTIF' : '😴 Mode Tidur: AKTIF (Bot Dimatikan)';
                            }
                        }
                        if (inputWebhook && data.webhook_url) inputWebhook.value = data.webhook_url;
                        if (inputCronUrl && data.cron_url) inputCronUrl.value = data.cron_url;
                        renderCronStatus(data.bot_cron_meta || null);

                        if (inputUnreplied && data.spam_unreplied_interval) {
                            inputUnreplied.value = data.spam_unreplied_interval;
                            syncQuickBtns('.btn-quick-unreplied', data.spam_unreplied_interval);
                        }
                        if (inputMaxWork && data.max_work_minutes) {
                            inputMaxWork.value = data.max_work_minutes;
                            syncQuickBtns('.btn-quick-maxwork', data.max_work_minutes);
                        }
                        if (inputOverdue && data.spam_overdue_interval) {
                            inputOverdue.value = data.spam_overdue_interval;
                            syncQuickBtns('.btn-quick-overdue', data.spam_overdue_interval);
                        }

                        const checkQuiet = document.getElementById('checkQuietHours');
                        if (checkQuiet && typeof data.quiet_hours_enabled !== 'undefined') {
                            checkQuiet.checked = !!data.quiet_hours_enabled;
                        }

                        if (data.target_phone) {
                            localStorage.setItem('rok_wa_phone', data.target_phone);
                        }

                        if (data.fonnte_token) {
                            checkDeviceStatusDirect(data.fonnte_token);
                        }
                    }
                } catch (e) {
                    console.log('Load bot settings error', e);
                }
            }

            window.satsetRenderCronStatus = renderCronStatus;

            async function checkDeviceStatusDirect(tokenVal, showToastOnResult = false) {
                if (!badgeStatus) return;
                const healthBox = document.getElementById('botDeviceHealthBox');
                badgeStatus.className = 'badge bg-warning text-dark';
                badgeStatus.textContent = 'Mengecek...';
                if (healthBox) healthBox.classList.add('d-none');

                try {
                    const res = await fetch('/bot/test-connection', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ fonnte_token: tokenVal })
                    });
                    const data = await res.json();
                    const quotaStr = (typeof data.quota !== 'undefined' && data.quota !== null) ? data.quota : '-';
                    const pkgStr = data.package || '-';
                    const msgCount = (typeof data.messages !== 'undefined') ? data.messages : '-';
                    const expStr = data.expired || '-';

                    if (data.success) {
                        badgeStatus.className = 'badge bg-success';
                        badgeStatus.innerHTML = `<i class="bi bi-check-circle-fill"></i> Aktif (${data.name || data.device || 'WA'}) • Kuota: ${quotaStr}`;
                        if (healthBox) {
                            healthBox.className = 'alert alert-success py-2 px-2 mt-2 mb-0';
                            healthBox.innerHTML = `✅ <b>WA Terhubung (${data.device || '-'})</b> | Paket: <b>${pkgStr}</b> | Sisa Kuota: <b>${quotaStr}</b> | Terpakai: ${msgCount} | Exp: ${expStr}`;
                        }
                        if (showToastOnResult) showSatsetToast(`✅ Perangkat WA terhubung aktif (Sisa kuota: ${quotaStr})`, 'success');
                    } else if (data.api_valid) {
                        const isDisconn = data.connected === false;
                        const isQuotaZero = data.quota_empty === true;
                        badgeStatus.className = isDisconn ? 'badge bg-danger' : 'badge bg-warning text-dark';

                        if (isDisconn && isQuotaZero) {
                            badgeStatus.innerHTML = `<i class="bi bi-x-octagon-fill"></i> Disconnect & Kuota Habis (0)`;
                        } else if (isDisconn) {
                            badgeStatus.innerHTML = `<i class="bi bi-wifi-off"></i> Terputus (Disconnect)`;
                        } else {
                            badgeStatus.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i> Kuota Habis (0)`;
                        }

                        if (healthBox) {
                            healthBox.className = 'alert alert-danger py-2 px-2 mt-2 mb-0';
                            healthBox.innerHTML = `⚠️ <b>Bot Tidak Bisa Kirim Pesan!</b><br>${data.message || 'Periksa koneksi WA atau kuota di Fonnte.'}<br><span class="text-muted">Device: ${data.device || '-'} | Status: <b>${data.status || '-'}</b> | Paket: <b>${pkgStr}</b> | Sisa Kuota: <b>${quotaStr}</b> | Terpakai: ${msgCount} | Exp: ${expStr}</span>`;
                        }
                        if (showToastOnResult) showSatsetToast(`⚠️ ${data.message || 'Bot bermasalah!'}`, 'danger');
                    } else {
                        badgeStatus.className = 'badge bg-danger';
                        badgeStatus.textContent = 'Token Salah / Belum Terhubung';
                        if (healthBox) {
                            healthBox.className = 'alert alert-danger py-2 px-2 mt-2 mb-0';
                            healthBox.textContent = `❌ ${data.message || 'Token Fonnte tidak valid atau perangkat belum terhubung.'}`;
                        }
                        if (showToastOnResult) showSatsetToast(`❌ ${data.message || 'Token tidak valid'}`, 'danger');
                    }
                } catch (e) {
                    badgeStatus.className = 'badge bg-secondary';
                    badgeStatus.textContent = 'Offline';
                }
            }

            modalEl.addEventListener('show.bs.modal', loadBotSettings);

            if (checkAuto) {
                checkAuto.addEventListener('change', function () {
                    const lblAuto = document.getElementById('lblCheckAutoNotify');
                    if (lblAuto) {
                        lblAuto.innerHTML = this.checked ? '🔔 Pengingat Bot CD: AKTIF' : '😴 Mode Tidur: AKTIF (Bot Dimatikan)';
                    }
                });
            }

            if (btnToggleEye && inputToken) {
                btnToggleEye.addEventListener('click', function () {
                    const isPass = inputToken.type === 'password';
                    inputToken.type = isPass ? 'text' : 'password';
                    btnToggleEye.innerHTML = isPass ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
                });
            }

            if (btnSave) {
                btnSave.addEventListener('click', async function () {
                    const tokenVal = inputToken ? inputToken.value.trim() : '';
                    const backupTokensVal = inputBackupTokens ? inputBackupTokens.value.trim() : '';
                    const phoneVal = inputPhone ? inputPhone.value.trim() : '';
                    const isAutoVal = checkAuto ? checkAuto.checked : true;
                    const unrepliedVal = inputUnreplied ? parseInt(inputUnreplied.value, 10) : 30;
                    const maxWorkVal = inputMaxWork ? parseInt(inputMaxWork.value, 10) : 30;
                    const overdueVal = inputOverdue ? parseInt(inputOverdue.value, 10) : 15;
                    const checkQuiet = document.getElementById('checkQuietHours');
                    const quietVal = checkQuiet ? checkQuiet.checked : true;

                    btnSave.disabled = true;
                    btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';

                    try {
                        const res = await fetch('/bot/settings', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                fonnte_token: tokenVal,
                                fonnte_backup_tokens: backupTokensVal,
                                target_phone: phoneVal,
                                is_auto_notify: isAutoVal,
                                spam_unreplied_interval: unrepliedVal,
                                max_work_minutes: maxWorkVal,
                                spam_overdue_interval: overdueVal,
                                quiet_hours_enabled: quietVal
                            })
                        });
                        const data = await res.json();
                        if (data.success) {
                            if (phoneVal) localStorage.setItem('rok_wa_phone', phoneVal);
                            showSatsetToast('✅ Pengaturan Bot WhatsApp Fonnte berhasil disimpan!', 'success');
                            if (tokenVal) checkDeviceStatusDirect(tokenVal);
                        } else {
                            showSatsetToast(data.message || 'Gagal menyimpan pengaturan bot', 'danger');
                        }
                    } catch (e) {
                        showSatsetToast('Gagal menghubungi server', 'danger');
                    } finally {
                        btnSave.disabled = false;
                        btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Simpan Pengaturan Bot';
                    }
                });
            }

            if (btnTestConn) {
                btnTestConn.addEventListener('click', function () {
                    const tokenVal = inputToken ? inputToken.value.trim() : '';
                    if (!tokenVal) {
                        showSatsetToast('Silakan isi Token Fonnte terlebih dahulu!', 'danger');
                        return;
                    }
                    checkDeviceStatusDirect(tokenVal, true);
                });
            }

            const btnFetchGroups = document.getElementById('btnFetchWAGroups');
            const containerGroupList = document.getElementById('containerGroupList');
            const groupListItems = document.getElementById('groupListItems');
            const btnCloseGroupList = document.getElementById('btnCloseGroupList');

            if (btnCloseGroupList && containerGroupList) {
                btnCloseGroupList.addEventListener('click', () => {
                    containerGroupList.classList.add('d-none');
                });
            }

            if (btnFetchGroups) {
                btnFetchGroups.addEventListener('click', async function () {
                    const tokenVal = inputToken ? inputToken.value.trim() : '';
                    if (!tokenVal) {
                        showSatsetToast('Silakan isi Token Fonnte terlebih dahulu!', 'danger');
                        return;
                    }

                    const origHtml = btnFetchGroups.innerHTML;
                    btnFetchGroups.disabled = true;
                    btnFetchGroups.innerHTML = '<span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;"></span> Memuat...';

                    try {
                        const res = await fetch('/bot/get-groups', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ fonnte_token: tokenVal })
                        });
                        const data = await res.json();

                        if (res.ok && data.success && data.groups && data.groups.length > 0) {
                            if (groupListItems) {
                                groupListItems.innerHTML = '';
                                data.groups.forEach(g => {
                                    const row = document.createElement('div');
                                    row.className = 'd-flex justify-content-between align-items-center p-1 bg-white border rounded';
                                    row.style.cursor = 'pointer';
                                    row.innerHTML = `
                                        <div class="overflow-hidden me-2" style="max-width: 75%;">
                                            <div class="fw-bold text-dark text-truncate" style="font-size: 11px;">${g.name || 'Grup Tanpa Nama'}</div>
                                            <div class="text-muted" style="font-size: 9px; font-family: monospace;">${g.id}</div>
                                        </div>
                                        <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 fw-bold" style="font-size: 10px;">Pilih</button>
                                    `;
                                    row.addEventListener('click', () => {
                                        if (inputPhone) {
                                            inputPhone.value = g.id;
                                            showSatsetToast(`✅ ID Grup "${g.name}" terpilih! Klik "Simpan Pengaturan Bot".`, 'success');
                                            if (containerGroupList) containerGroupList.classList.add('d-none');
                                        }
                                    });
                                    groupListItems.appendChild(row);
                                });
                            }
                            if (containerGroupList) containerGroupList.classList.remove('d-none');
                            showSatsetToast(`✅ Ditemukan ${data.groups.length} grup WhatsApp! Silakan klik untuk memilih.`, 'success');
                        } else {
                            showSatsetToast(data.message || 'Tidak ada grup ditemukan atau belum tersinkron di Fonnte.', 'warning');
                        }
                    } catch (e) {
                        showSatsetToast('Gagal mengambil daftar grup dari server', 'danger');
                    } finally {
                        btnFetchGroups.disabled = false;
                        btnFetchGroups.innerHTML = origHtml;
                    }
                });
            }


            if (btnTestSend) {
                btnTestSend.addEventListener('click', async function () {
                    const tokenVal = inputToken ? inputToken.value.trim() : '';
                    const phoneVal = inputPhone ? inputPhone.value.trim() : '';

                    if (!phoneVal) {
                        showSatsetToast('Silakan isi Nomor WhatsApp Tujuan terlebih dahulu!', 'danger');
                        return;
                    }

                    btnTestSend.disabled = true;
                    btnTestSend.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengirim...';

                    try {
                        const res = await fetch('/bot/test-send', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                fonnte_token: tokenVal,
                                target_phone: phoneVal
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            showSatsetToast('🤖 <b>Berhasil!</b> Pesan tes telah terkirim ke WhatsApp tujuan via Bot Fonnte!', 'success');
                        } else {
                            showSatsetToast(data.message || 'Gagal mengirim pesan tes via Fonnte', 'danger');
                        }
                    } catch (e) {
                        showSatsetToast('Gagal mengirim pesan tes', 'danger');
                    } finally {
                        btnTestSend.disabled = false;
                        btnTestSend.innerHTML = '<i class="bi bi-send-check me-1"></i> Tes Kirim Pesan via Bot';
                    }
                });
            }
        }

        // F. Auto-Notify Heartbeat (Otomatis kirim saat tab terbuka & KD selesai jeda tanpa klik apapun)
        // - Interval 60 detik (server guard 2 menit cegah duplikat dari multiple tab)
        // - Pause otomatis saat tab tersembunyi (hemat kuota Fonnte)
        // - Langsung cek ulang saat tab aktif kembali setelah >= 8 menit tidak aktif
        let lastAutoNotifyBeatAt = 0;

        async function runAutoNotifyHeartbeat(force = false) {
            if (typeof navigator !== 'undefined' && navigator.onLine === false) return;
            const csrf = getCsrfToken();
            if (!csrf) return;
            const nowMs = Date.now();
            const minGapMs = force === true
                ? 15000
                : (document.visibilityState === 'hidden' ? 115000 : 50000);
            if (lastAutoNotifyBeatAt > 0 && (nowMs - lastAutoNotifyBeatAt) < minGapMs) {
                return;
            }
            lastAutoNotifyBeatAt = nowMs;

            try {
                const res = await fetch('/bot/check-auto-notify', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.cron_meta && typeof window.satsetRenderCronStatus === 'function') {
                    window.satsetRenderCronStatus(data.cron_meta);
                }
                if (data.notified_count > 0) {
                    window._satsetBotErrShown = false;
                    if (data.bundled) {
                        showSatsetToast(`🤖 <b>[Bot WA Fonnte]</b> Chat pengingat gabungan (${data.notified_count} KD) berhasil dikirim ke grup WhatsApp!`, 'success');
                    } else {
                        data.notified_kds.forEach(item => {
                            if (item.type === 'spam_10m_unreplied' || item.type === 'spam_5m_unreplied' || item.type === 'spam_unreplied') {
                                showSatsetToast(`⚠️ <b>[Bot WA Fonnte]</b> Spam Pengingat #${item.reminder_count} terkirim untuk KD #${item.kd} (${item.ready_count} char) karena belum dibalas!`, 'warning');
                            } else if (item.type === 'spam_5m_overdue' || item.type === 'spam_overdue') {
                                showSatsetToast(`🔥 <b>[Bot WA Fonnte]</b> Spam Overdue #${item.reminder_count} terkirim untuk KD #${item.kd} (> 30m belum diceklis)!`, 'danger');
                            } else {
                                showSatsetToast(`🤖 <b>[Bot WA Fonnte]</b> Pengingat KD #${item.kd} (${item.ready_count} char siap) otomatis terkirim ke WhatsApp!`, 'success');
                            }
                        });
                    }
                } else if (data.success === false && !window._satsetBotErrShown) {
                    window._satsetBotErrShown = true;
                    const errDetail = (data.device_health && data.device_health.message)
                        ? data.device_health.message
                        : (data.message || (data.errors && data.errors[0] && data.errors[0].error) || 'Gagal mengirim pesan WA via Fonnte.');
                    showSatsetToast(`⚠️ <b>[Bot WA Mati]</b> ${escapeHtml(errDetail)}`, 'danger');
                }
            } catch (e) {
                // Background check, abaikan jika offline
            }
        }

        // Listener Tombol "Saya OTW / Tandai Sudah Dibalas" pada kartu KD
        document.addEventListener('click', async function (e) {
            const btn = e.target.closest('.btn-ack-kd');
            if (!btn) return;
            const kd = btn.getAttribute('data-kd');
            if (!kd) return;

            btn.disabled = true;
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;"></span>';

            try {
                const res = await fetch(`/bot/acknowledge-kd/${kd}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    showSatsetToast(`👍 <b>[KD #${kd}]</b> Berhasil ditandai sedang dikerjakan! Waktu 30 menit dimulai.`, 'success');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showSatsetToast(data.message || 'Gagal menandai KD', 'danger');
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            } catch (err) {
                showSatsetToast('Gagal memproses tanda OTW', 'danger');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });

        // Listener 1-Klik Bangunkan / Matikan CD per KD (Admin Only)
        document.addEventListener('click', async function (e) {
            const btn = e.target.closest('.btn-toggle-mute-kd');
            if (!btn) return;
            const kd = btn.getAttribute('data-kd');
            if (!kd || btn.disabled) return;

            btn.disabled = true;
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" style="width: 10px; height: 10px;"></span>';

            try {
                const res = await fetch(`/jadwal/kd/${kd}/toggle-pause-cd`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    showSatsetToast(data.message, 'success');
                    setTimeout(() => location.reload(), 800);
                } else {
                    showSatsetToast(data.message || 'Gagal mengubah status tidur KD', 'danger');
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            } catch (err) {
                showSatsetToast('Gagal menghubungi server', 'danger');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });

        // Jalankan pengecekan heartbeat:
        // - Pertama: 5 detik setelah halaman terbuka
        // - Selanjutnya: tiap 60 detik (server guard 2 menit cegah duplikat)
        setTimeout(runAutoNotifyHeartbeat, 5000);
        setInterval(runAutoNotifyHeartbeat, 60000);

        // Cek ulang segera saat tab aktif kembali setelah >= 8 menit tersembunyi
        let tabHiddenAt = null;
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') {
                tabHiddenAt = Date.now();
            } else if (document.visibilityState === 'visible') {
                const hiddenMs = tabHiddenAt ? (Date.now() - tabHiddenAt) : 0;
                if (hiddenMs >= 8 * 60 * 1000) {
                    runAutoNotifyHeartbeat();
                }
                tabHiddenAt = null;
            }
        });

        // Ekspor fungsi trigger heartbeat langsung saat timer 00:00
        window.SatsetTriggerHeartbeat = function () {
            return runAutoNotifyHeartbeat(true);
        };
    }

    // ==========================================
    // 7. Web Audio Alarm Engine (Beep + Speech)
    // ==========================================
    let webAudioCtx = null;

    function getWebAudioContext() {
        if (!webAudioCtx) {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            if (AudioContextClass) {
                webAudioCtx = new AudioContextClass();
            }
        }
        if (webAudioCtx && webAudioCtx.state === 'suspended') {
            webAudioCtx.resume();
        }
        return webAudioCtx;
    }

    function playChimeBeep() {
        try {
            const ctx = getWebAudioContext();
            if (!ctx) return;

            // 3-tone bright chime: C5 (523.25Hz), E5 (659.25Hz), G5 (783.99Hz)
            const tones = [523.25, 659.25, 783.99];
            tones.forEach((freq, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                const startTime = ctx.currentTime + idx * 0.16;

                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, startTime);

                gain.gain.setValueAtTime(0, startTime);
                gain.gain.linearRampToValueAtTime(0.35, startTime + 0.03);
                gain.gain.exponentialRampToValueAtTime(0.001, startTime + 0.38);

                osc.connect(gain);
                gain.connect(ctx.destination);

                osc.start(startTime);
                osc.stop(startTime + 0.42);
            });
        } catch (e) {
            console.warn('[AudioAlarm] Error playing chime:', e);
        }
    }

    function speakAlert(text) {
        if ('speechSynthesis' in window) {
            try {
                window.speechSynthesis.cancel();
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'id-ID';
                utterance.rate = 1.05;
                utterance.pitch = 1.1;
                utterance.volume = 1.0;
                window.speechSynthesis.speak(utterance);
            } catch (e) {
                console.warn('[AudioAlarm] Error speaking text:', e);
            }
        }
    }

    function sendBrowserPushNotification(title, body) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;
        try {
            if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
                navigator.serviceWorker.ready.then((reg) => {
                    reg.showNotification(title, {
                        body,
                        icon: '/icon-192.png',
                        badge: '/icon-192.png',
                        tag: 'rok-kd-ready',
                        renotify: true
                    });
                }).catch(() => {});
            } else {
                const n = new Notification(title, { body, icon: '/icon-192.png', tag: 'rok-kd-ready' });
                n.onclick = () => { window.focus(); n.close(); };
            }
        } catch (e) {}
    }

    function requestBrowserNotificationPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().catch(() => {});
        }
    }

    function triggerKdReadyAlarm(kd) {
        const isEnabled = localStorage.getItem('rok_web_alarm_enabled') !== '0'; // default true
        if (!isEnabled) return;

        playChimeBeep();
        sendBrowserPushNotification(`🌾 KD #${kd} Siap Panen!`, `Bot alarm browser: Kingdom #${kd} sudah selesai jeda dan siap dipanen sekarang.`);
        setTimeout(() => {
            speakAlert(`Kingdom ${kd} sudah siap dipanen!`);
        }, 550);
    }
    window.triggerKdReadyAlarm = triggerKdReadyAlarm;

    function initAudioAlarmEngine() {
        const toggleBtn = document.getElementById('btnToggleAudioAlarm');
        const testBtn = document.getElementById('btnTestAudioAlarm');
        const iconEl = document.getElementById('iconAudioAlarm');
        const labelEl = document.getElementById('labelAudioAlarm');

        if (!toggleBtn) return;

        function updateAlarmUI() {
            const isEnabled = localStorage.getItem('rok_web_alarm_enabled') !== '0';
            if (iconEl) {
                iconEl.className = isEnabled ? 'bi bi-volume-up-fill' : 'bi bi-volume-mute-fill text-secondary';
            }
            if (labelEl) {
                labelEl.textContent = isEnabled ? 'Alarm: ON' : 'Alarm: OFF';
            }
            toggleBtn.className = isEnabled
                ? 'btn btn-sm btn-outline-warning rounded-pill px-2 py-1 fw-bold shadow-xs d-flex align-items-center gap-1'
                : 'btn btn-sm btn-outline-secondary rounded-pill px-2 py-1 fw-bold shadow-xs d-flex align-items-center gap-1';
        }

        updateAlarmUI();

        toggleBtn.addEventListener('click', function () {
            getWebAudioContext(); // user gesture unlocks audio
            const currentlyEnabled = localStorage.getItem('rok_web_alarm_enabled') !== '0';
            const newState = currentlyEnabled ? '0' : '1';
            localStorage.setItem('rok_web_alarm_enabled', newState);
            if (newState === '1') {
                requestBrowserNotificationPermission();
            }
            updateAlarmUI();
            showSatsetToast(newState === '1' ? '🔊 Alarm Suara & Notif Browser diaktifkan!' : '🔇 Alarm Suara Browser dimatikan', 'success');
        });

        if (testBtn) {
            testBtn.addEventListener('click', function () {
                getWebAudioContext();
                requestBrowserNotificationPermission();
                playChimeBeep();
                sendBrowserPushNotification('🔔 Tes Notifikasi RoK Joki', 'Notifikasi browser aktif sebagai cadangan bila Bot WA limit.');
                setTimeout(() => {
                    speakAlert('Tes bunyi alarm. Kingdom sembilan puluh siap panen!');
                }, 550);
                showSatsetToast('🎵 Menjalankan tes alarm suara & notifikasi browser...', 'success');
            });
        }

        // 1-Click Toggle Reveal Password Masked (••••••••) di Brankas Akun & Jadwal
        document.addEventListener('click', function (e) {
            const btnMask = e.target.closest('.btn-toggle-mask-pass');
            if (!btnMask) return;
            const targetId = btnMask.getAttribute('data-mask-target');
            const span = targetId ? document.getElementById(targetId) : btnMask.previousElementSibling;
            if (!span) return;
            const realVal = span.getAttribute('data-real-pass') || '';
            const revealed = span.getAttribute('data-revealed') === '1';
            if (revealed) {
                span.textContent = '••••••••';
                span.setAttribute('data-revealed', '0');
                btnMask.innerHTML = '<i class="bi bi-eye"></i>';
            } else {
                span.textContent = realVal;
                span.setAttribute('data-revealed', '1');
                btnMask.innerHTML = '<i class="bi bi-eye-slash"></i>';
            }
        });
    }

    // ==========================================
    // 8. 1-Click Copy Credentials Engine (Gmail & Password)
    // ==========================================
    function copyTextToClipboard(text, anchorEl, onSuccess, onError) {
        const container = (anchorEl && anchorEl.closest('.modal')) || document.body;

        function fallbackCopy() {
            const el = document.createElement('textarea');
            el.value = text;
            el.setAttribute('readonly', '');
            el.style.cssText = 'position:fixed;top:0;left:-9999px;opacity:0;';
            container.appendChild(el);
            el.focus();
            el.select();
            el.setSelectionRange(0, text.length);
            let copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (err) {
                copied = false;
            }
            container.removeChild(el);
            if (copied) {
                if (onSuccess) onSuccess();
            } else {
                if (onError) onError();
            }
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                if (onSuccess) onSuccess();
            }).catch(fallbackCopy);
        } else {
            fallbackCopy();
        }
    }

    function applyButtonCopiedState(btn, compactMode = false) {
        if (!btn.dataset.origHtml) {
            btn.dataset.origHtml = btn.innerHTML;
        }
        btn.innerHTML = compactMode
            ? '<i class="bi bi-check2 text-success"></i>'
            : '<i class="bi bi-check2 text-success"></i> Disalin!';
        clearTimeout(btn._copyResetTimer);
        btn._copyResetTimer = setTimeout(() => {
            if (btn.dataset.origHtml) {
                btn.innerHTML = btn.dataset.origHtml;
            }
        }, 1600);
    }

    function init1ClickCopyEngine() {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-copy-cred, [data-copy], [data-copy-target]');
            if (!btn) return;

            let textToCopy = btn.getAttribute('data-copy');
            const targetSelector = btn.getAttribute('data-copy-target');
            if ((textToCopy === null || textToCopy === '') && targetSelector) {
                const targetEl = document.querySelector(targetSelector);
                if (targetEl) {
                    textToCopy = ('value' in targetEl) ? targetEl.value : targetEl.textContent;
                }
            }
            if (!textToCopy) {
                showSatsetToast('Data masih kosong, tidak ada yang disalin.', 'danger');
                return;
            }

            e.preventDefault();
            e.stopPropagation();

            const label = btn.getAttribute('data-copy-label');
            const isMultiLine = textToCopy.includes('\n') || textToCopy.includes('\t');
            const compactMode = btn.hasAttribute('data-copy-compact');

            copyTextToClipboard(
                textToCopy,
                btn,
                () => {
                    applyButtonCopiedState(btn, compactMode);
                    if (label) {
                        showSatsetToast(`📋 <b>${escapeHtml(label)}</b> berhasil disalin!`, 'success');
                    } else if (isMultiLine) {
                        const parts = textToCopy.split(/\r?\n|\t/).filter(Boolean);
                        showSatsetToast(`📋 Berhasil menyalin <b>${parts.length > 1 ? 'Email & Password' : parts.length + ' baris'}</b> ke clipboard!`, 'success');
                    } else {
                        showSatsetToast(`📋 Disalin ke clipboard: <b>${escapeHtml(textToCopy)}</b>`, 'success');
                    }
                },
                () => {
                    showSatsetToast('Gagal menyalin otomatis. Silakan salin manual.', 'danger');
                }
            );
        });

        // Live search akun Gmail / Password / KD / IGN di modal & daftar akun
        document.addEventListener('input', function (e) {
            const input = e.target.closest('.input-search-creds');
            if (!input) return;

            const containerSelector = input.getAttribute('data-target-list');
            const scopeEl = containerSelector ? document.querySelector(containerSelector) : input.closest('.cred-search-scope');
            if (!scopeEl) return;

            const q = (input.value || '').trim().toLowerCase();
            const items = scopeEl.querySelectorAll('.cred-account-item');
            let visible = 0;

            items.forEach(item => {
                const hay = (item.getAttribute('data-search') || item.textContent || '').toLowerCase();
                const match = !q || hay.includes(q);
                item.classList.toggle('d-none', !match);
                if (match) visible++;
            });

            const emptyEl = scopeEl.querySelector('.cred-empty-state');
            if (emptyEl) {
                emptyEl.classList.toggle('d-none', visible > 0);
            }
            const countBadge = scopeEl.querySelector('.cred-visible-count');
            if (countBadge) {
                countBadge.textContent = `${visible} Akun`;
            }
        });

        // Salin semua akun Gmail & Password yang sedang tampil
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-copy-all-creds');
            if (!btn) return;

            e.preventDefault();
            e.stopPropagation();

            const containerSelector = btn.getAttribute('data-target-list');
            const format = btn.getAttribute('data-format') || 'pipe';
            const scopeEl = containerSelector ? document.querySelector(containerSelector) : btn.closest('.cred-search-scope');
            if (!scopeEl) return;

            const lines = [];
            scopeEl.querySelectorAll('.cred-account-item:not(.d-none)').forEach(item => {
                const email = item.getAttribute('data-email') || '';
                const pass = item.getAttribute('data-password') || '';
                if (!email) return;
                if (format === 'tab') {
                    lines.push(pass ? `${email}\t${pass}` : email);
                } else {
                    lines.push(pass ? `${email} | ${pass}` : email);
                }
            });

            if (lines.length === 0) {
                showSatsetToast('Tidak ada akun yang tampil untuk disalin.', 'danger');
                return;
            }

            copyTextToClipboard(
                lines.join('\n'),
                btn,
                () => {
                    applyButtonCopiedState(btn, false);
                    showSatsetToast(`📋 Berhasil menyalin <b>${lines.length} akun</b> (Gmail & Password)!`, 'success');
                },
                () => {
                    showSatsetToast('Gagal menyalin daftar akun.', 'danger');
                }
            );
        });
    }

    // ==========================================
    // 9. Active Session Lock (Anti-Tabrakan)
    // ==========================================
    function initActiveSessionLock() {
        document.addEventListener('click', async function (e) {
            const btn = e.target.closest('.btn-toggle-lock');
            if (!btn) return;

            const kd = btn.getAttribute('data-kd');
            if (!kd) return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            btn.disabled = true;
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

            try {
                const res = await fetch(`/jadwal/kd/${kd}/toggle-lock`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({})
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    showSatsetToast(data.message, 'success');
                    sessionStorage.setItem('satset_scroll_pos', window.scrollY);
                    setTimeout(() => window.location.reload(), 300);
                } else if (res.status === 409) {
                    showSatsetToast(data.message || '⚠️ KD sedang dikerjakan operator lain!', 'danger');
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                } else {
                    showSatsetToast(data.message || 'Gagal mengubah status kunci', 'danger');
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            } catch (err) {
                showSatsetToast('Gagal terhubung ke server', 'danger');
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });
    }

    // ==========================================
    // 10. PWA Service Worker & Install Prompt
    // ==========================================
    function initPwaInstallation() {
        // 1. Register Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').then((reg) => {
                    // Service worker successfully registered
                }).catch((err) => {
                    console.warn('[PWA] Service worker registration failed:', err);
                });
            });
        }

        // 2. Handle beforeinstallprompt for Add to Home Screen button
        let deferredPrompt = null;
        const installBtn = document.getElementById('btnInstallPwa');

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            if (installBtn) {
                installBtn.classList.remove('d-none');
            }
        });

        if (installBtn) {
            installBtn.addEventListener('click', async () => {
                if (!deferredPrompt) {
                    showSatsetToast('💡 Untuk install di HP/Browser: Klik menu titik tiga browser lalu pilih "Tambahkan ke Layar Utama" / "Install App".', 'info');
                    return;
                }
                deferredPrompt.prompt();
                const choice = await deferredPrompt.userChoice;
                if (choice.outcome === 'accepted') {
                    showSatsetToast('🎉 Aplikasi RoK Joki berhasil dipasang ke Layar Utama!', 'success');
                    installBtn.classList.add('d-none');
                }
                deferredPrompt = null;
            });
        }

        window.addEventListener('appinstalled', () => {
            if (installBtn) installBtn.classList.add('d-none');
            showSatsetToast('🎉 Aplikasi RoK Joki siap digunakan dari Layar Utama!', 'success');
        });
    }

    // ==========================================
    // 11. Fitur Refresh Halaman & Auto-Refresh Cerdas
    // ==========================================
    function performSatsetRefresh(triggerBtn) {
        if (triggerBtn) {
            triggerBtn.disabled = true;
            const icon = triggerBtn.querySelector('i.bi-arrow-clockwise');
            if (icon) icon.classList.add('satset-spin');
        }

        // Simpan posisi scroll & collapse statistik yang terbuka (jika ada)
        sessionStorage.setItem('satset_scroll_pos', window.scrollY);
        const openCollapse = document.querySelector('#collapseJadwalRecapStats.show');
        if (openCollapse) {
            sessionStorage.setItem('satset_restore_recap_open', '1');
        } else {
            sessionStorage.removeItem('satset_restore_recap_open');
        }

        const activeTab = document.querySelector('#auditSection .nav-link.active, #operatorRecapCard .nav-link.active');
        if (activeTab && activeTab.getAttribute('data-bs-target')) {
            sessionStorage.setItem('satset_restore_tab', activeTab.getAttribute('data-bs-target'));
        }

        window.location.reload();
    }

    function initRefreshEngine() {
        // Pulihkan collapse / tab aktif setelah refresh
        if (sessionStorage.getItem('satset_restore_recap_open') === '1') {
            sessionStorage.removeItem('satset_restore_recap_open');
            const el = document.getElementById('collapseJadwalRecapStats');
            if (el) el.classList.add('show');
        }
        const savedTab = sessionStorage.getItem('satset_restore_tab');
        if (savedTab) {
            sessionStorage.removeItem('satset_restore_tab');
            const tabBtn = document.querySelector(`[data-bs-target="${savedTab}"]`);
            if (tabBtn && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                new bootstrap.Tab(tabBtn).show();
            }
        }

        // Klik tombol .btn-satset-refresh di mana saja
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-satset-refresh');
            if (!btn) return;
            e.preventDefault();
            performSatsetRefresh(btn);
        });

        // Auto-Refresh Opsional (60 detik) — aman, pause otomatis saat modal terbuka atau sedang mengetik
        const autoToggleBtn = document.getElementById('btnToggleAutoRefresh');
        const autoLabelEl = document.getElementById('labelAutoRefresh');
        let autoTimer = null;

        function syncAutoRefreshUI() {
            const enabled = localStorage.getItem('rok_auto_refresh') === '1';
            if (autoLabelEl) {
                autoLabelEl.textContent = enabled ? 'Auto Refresh 60d: ON' : 'Auto Refresh 60d: OFF';
            }
            if (autoToggleBtn) {
                const icon = autoToggleBtn.querySelector('i');
                if (icon) {
                    icon.className = enabled ? 'bi bi-arrow-repeat text-success me-1' : 'bi bi-arrow-repeat text-secondary me-1';
                }
            }
            if (autoTimer) {
                clearInterval(autoTimer);
                autoTimer = null;
            }
            if (enabled) {
                autoTimer = setInterval(function () {
                    if (document.hidden) return;
                    if (document.querySelector('.modal.show')) return;
                    const activeEl = document.activeElement;
                    if (activeEl && ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeEl.tagName)) return;
                    performSatsetRefresh(document.querySelector('.btn-satset-refresh'));
                }, 60000);
            }
        }

        if (autoToggleBtn) {
            autoToggleBtn.addEventListener('click', function () {
                const currently = localStorage.getItem('rok_auto_refresh') === '1';
                localStorage.setItem('rok_auto_refresh', currently ? '0' : '1');
                syncAutoRefreshUI();
                showSatsetToast(currently ? '⏸️ Auto Refresh 60 detik dimatikan.' : '🔄 Auto Refresh tiap 60 detik diaktifkan!', 'success');
            });
        }

        syncAutoRefreshUI();
    }

    // Declarative HTML helpers (pengganti inline onsubmit/onclick/onchange dengan Blade)
    function initDeclarativeUiHelpers() {
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.dataset.satsetBound === 'true') return;

            const confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg && !window.confirm(confirmMsg)) {
                e.preventDefault();
                e.stopPropagation();
                return;
            }

            const reopenModal = form.getAttribute('data-reopen-modal');
            if (reopenModal) {
                sessionStorage.setItem('satset_reopen_modal', reopenModal);
            }
        }, true);

        document.addEventListener('click', function (e) {
            const confirmBtn = e.target.closest('button[data-confirm], [data-confirm-click]');
            if (confirmBtn) {
                const msg = confirmBtn.getAttribute('data-confirm') || confirmBtn.getAttribute('data-confirm-click');
                if (msg && !window.confirm(msg)) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }
            }

            const setter = e.target.closest('[data-set-target][data-set-value]');
            if (setter) {
                const targetEl = document.querySelector(setter.getAttribute('data-set-target'));
                if (targetEl) {
                    targetEl.value = setter.getAttribute('data-set-value') ?? '';
                }
            }
        });

        document.addEventListener('change', function (e) {
            const toggleSelect = e.target.closest('[data-toggle-set-target]');
            if (toggleSelect) {
                const targetEl = document.querySelector(toggleSelect.getAttribute('data-toggle-set-target'));
                if (targetEl) {
                    targetEl.classList.toggle('d-none', toggleSelect.value !== 'set');
                }
            }
        });

        // Shared Character & Cooldown Modals (mengganti ratusan modal duplikat di /akun & /jadwal)
        function showSharedModal(triggerEl, modalEl) {
            if (!(window.bootstrap && bootstrap.Modal && modalEl)) return;
            const parentModal = triggerEl ? triggerEl.closest('.modal.show') : null;
            if (parentModal) {
                bootstrap.Modal.getOrCreateInstance(parentModal).hide();
            }
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        document.addEventListener('click', function (e) {
            const editBtn = e.target.closest('.js-open-edit-char');
            if (editBtn) {
                const charId = editBtn.getAttribute('data-char-id') || '';
                const ign = editBtn.getAttribute('data-char-ign') || '';
                const kd = editBtn.getAttribute('data-char-kd') || '';
                const accId = editBtn.getAttribute('data-char-acc-id') || '';
                const reopen = editBtn.getAttribute('data-reopen-modal') || `#modalEditAcc${accId}`;

                const modalEl = document.getElementById('modalEditCharShared');
                if (!modalEl) return;

                const titleEl = document.getElementById('editCharSharedTitle');
                const formUpdate = document.getElementById('formUpdateCharShared');
                const ignEl = document.getElementById('editCharSharedIgn');
                const kdEl = document.getElementById('editCharSharedKd');
                const accEl = document.getElementById('editCharSharedAcc');
                const formDel = document.getElementById('formDeleteCharShared');

                if (titleEl) titleEl.textContent = ign;
                if (formUpdate) formUpdate.setAttribute('action', `/akun/char/${charId}/update`);
                if (ignEl) ignEl.value = ign;
                if (kdEl) kdEl.value = kd;
                if (accEl) accEl.value = accId;
                if (formDel) {
                    formDel.setAttribute('action', `/akun/char/${charId}/hapus`);
                    formDel.setAttribute('data-reopen-modal', reopen);
                    formDel.setAttribute('data-confirm', `⚠️ Yakin hapus karakter ${ign} permanen?`);
                }

                showSharedModal(editBtn, modalEl);
                return;
            }

            const adjBtn = e.target.closest('.js-open-adjust-char');
            if (adjBtn) {
                const charId = adjBtn.getAttribute('data-char-id') || '';
                const ign = adjBtn.getAttribute('data-char-ign') || '';
                const modalEl = document.getElementById('modalAdjustCharShared');
                if (!modalEl) return;

                const titleEl = document.getElementById('adjustCharSharedTitle');
                const formEl = document.getElementById('formAdjustCharShared');
                const actionEl = document.getElementById('adjustCharSharedAction');
                const customBox = document.getElementById('customInputCharShared');

                if (titleEl) titleEl.textContent = ign;
                if (formEl) formEl.setAttribute('action', `/akun/char/${charId}/adjust-log`);
                if (actionEl) actionEl.value = 'reset_cooldown';
                if (customBox) customBox.classList.add('d-none');

                showSharedModal(adjBtn, modalEl);
                return;
            }

            const cdBtn = e.target.closest('.js-open-extend-cd-char');
            if (cdBtn) {
                const charId = cdBtn.getAttribute('data-char-id') || '';
                const ign = cdBtn.getAttribute('data-char-ign') || '';
                const modalEl = document.getElementById('modalExtendCdCharShared');
                if (!modalEl) return;

                const titleEl = document.getElementById('extendCdCharSharedTitle');
                const formEl = document.getElementById('formExtendCdCharShared');
                const minsEl = document.getElementById('extendCdCharSharedMinutes');

                if (titleEl) titleEl.textContent = ign;
                if (formEl) {
                    formEl.setAttribute('action', `/akun/char/${charId}/extend-cooldown`);
                    formEl.dataset.submitting = 'false';
                }
                if (minsEl) minsEl.value = '60';

                showSharedModal(cdBtn, modalEl);
            }
        });
    }

    // Ekspor helper global jika dipanggil manual
    window.Satset = {
        toast: showSatsetToast,
        copyText: copyTextToClipboard,
        copyWA: window.copyWhatsAppFormat,
        sendWA: sendDirectWhatsApp,
        sendSingleKdWA: function (kd) {
            const card = document.querySelector(`.kd-card-wrapper[data-kd="${kd}"]`);
            if (!card) return;
            const btn = card.querySelector('.btn-wa-single-kd');
            if (btn) btn.click();
        },
        sendSingleKdBot: function (kd) {
            const card = document.querySelector(`.kd-card-wrapper[data-kd="${kd}"]`);
            if (!card) return;
            const btn = card.querySelector('.btn-bot-notify-kd');
            if (btn) btn.click();
        },
        sendAllWA: function () {
            const btn = document.getElementById('btnShareAllWA');
            if (btn) btn.click();
        },
        sendAllBot: function () {
            const btn = document.getElementById('btnBotShareAll');
            if (btn) btn.click();
        },
        refresh: function () {
            performSatsetRefresh(document.querySelector('.btn-satset-refresh'));
        }
    };
})();
