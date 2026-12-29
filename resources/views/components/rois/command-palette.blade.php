@props(['app' => 'rok-db'])
@php
    $isAdmin = auth()->check() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin();
    $items = [
        ['label' => 'Stok Kingdom', 'meta' => 'Operasional · /stok', 'url' => '/stok'],
        ['label' => 'Kalkulator Pajak (19% / 8%)', 'meta' => 'Operasional · /kalkulator', 'url' => '/kalkulator'],
        ['label' => 'Riwayat Order & Kas', 'meta' => 'Operasional · /riwayat', 'url' => '/riwayat'],
        ['label' => 'Database Akun & Farm', 'meta' => 'Operasional · /akun', 'url' => '/akun'],
        ['label' => 'Jadwal Panen & Bot WA', 'meta' => 'Operasional · /jadwal', 'url' => '/jadwal'],
        ['label' => 'Panduan Operasional', 'meta' => 'Bantuan · /help', 'url' => '/help'],
    ];
    if ($isAdmin) {
        $items[] = ['label' => 'Panel Admin & Rekap Gaji', 'meta' => 'Admin · /admin', 'url' => '/admin'];
        $items[] = ['label' => 'Kembali ke rois-os', 'meta' => 'Owner Only', 'url' => 'http://31.58.231.46:8082/dashboard'];
        $items[] = ['label' => 'Command Center', 'meta' => 'Owner Only', 'url' => 'http://31.58.231.46:8082/command'];
    }
@endphp

<div id="roisCmdBackdrop" class="rois-cmd-backdrop" role="dialog" aria-modal="true" aria-labelledby="roisCmdLabel">
    <div class="rois-cmd-dialog">
        <div class="rois-cmd-input-wrap">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path>
            </svg>
            <input id="roisCmdInput" type="text" class="rois-cmd-input" placeholder="Cari halaman atau ganti tema..." aria-label="Cari perintah atau halaman" />
            <span id="roisCmdLabel" class="rois-cmd-kbd">Esc</span>
        </div>
        <div id="roisCmdList" class="rois-cmd-list" role="listbox"></div>
    </div>
</div>

<script>
(function () {
    const items = @json($items);
    items.push({ label: 'Ganti Tema (Gelap / Terang)', meta: 'Tampilan', action: 'theme' });
    const backdrop = document.getElementById('roisCmdBackdrop');
    const input = document.getElementById('roisCmdInput');
    const list = document.getElementById('roisCmdList');
    let selectedIdx = 0;
    let filtered = items.slice();
    let lastTrigger = null;

    function runItem(item) {
        closePalette();
        if (item.action === 'theme') {
            if (typeof window.roisToggleTheme === 'function') window.roisToggleTheme();
            return;
        }
        if (item.url) window.location.href = item.url;
    }
    function render() {
        list.innerHTML = '';
        if (!filtered.length) {
            const empty = document.createElement('div');
            empty.className = 'rois-cmd-meta';
            empty.style.padding = '16px 12px';
            empty.textContent = 'Tidak ada menu yang cocok.';
            list.appendChild(empty);
            return;
        }
        filtered.forEach((item, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'rois-cmd-item';
            btn.setAttribute('role', 'option');
            btn.setAttribute('aria-selected', idx === selectedIdx ? 'true' : 'false');
            const left = document.createElement('span');
            left.textContent = item.label;
            const right = document.createElement('span');
            right.className = 'rois-cmd-meta';
            right.textContent = item.meta;
            btn.appendChild(left);
            btn.appendChild(right);
            btn.addEventListener('click', () => runItem(item));
            list.appendChild(btn);
        });
    }
    function openPalette() {
        if (!backdrop) return;
        lastTrigger = document.activeElement;
        backdrop.classList.add('open');
        input.value = '';
        filtered = items.slice();
        selectedIdx = 0;
        render();
        setTimeout(() => input.focus(), 10);
    }
    function closePalette() {
        if (!backdrop) return;
        backdrop.classList.remove('open');
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            try { lastTrigger.focus(); } catch (e) {}
        }
    }
    window.roisOpenCmdPalette = openPalette;
    window.roisCloseCmdPalette = closePalette;
    if (input) {
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            filtered = items.filter(it => (it.label + ' ' + it.meta).toLowerCase().includes(q));
            selectedIdx = 0;
            render();
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); selectedIdx = Math.min(selectedIdx + 1, Math.max(0, filtered.length - 1)); render(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); selectedIdx = Math.max(0, selectedIdx - 1); render(); }
            else if (e.key === 'Enter' && filtered[selectedIdx]) { e.preventDefault(); runItem(filtered[selectedIdx]); }
            else if (e.key === 'Escape') { e.preventDefault(); closePalette(); }
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', (e) => { if (e.target === backdrop) closePalette(); });
    }
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (backdrop && backdrop.classList.contains('open')) closePalette(); else openPalette();
        } else if (e.key === 'Escape' && backdrop && backdrop.classList.contains('open')) {
            e.preventDefault();
            closePalette();
        }
    });
})();
</script>
