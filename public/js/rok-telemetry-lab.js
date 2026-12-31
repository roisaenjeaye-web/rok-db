/* ROK-DB Editorial Telemetry Lab v4 — Live Kingdom Vault Topology, Speedometer Gauges & Quick Command Strip */
(function () {
  'use strict';

    if (typeof CanvasRenderingContext2D !== 'undefined' && !CanvasRenderingContext2D.prototype.roundRect) {
    CanvasRenderingContext2D.prototype.roundRect = function (x, y, w, h, r) {
      var rad = typeof r === 'number' ? r : (Array.isArray(r) ? r[0] : 0);
      this.moveTo(x + rad, y);
      this.arcTo(x + w, y, x + w, y + h, rad);
      this.arcTo(x + w, y + h, x, y + h, rad);
      this.arcTo(x, y + h, x, y, rad);
      this.arcTo(x, y, x + w, y, rad);
      this.closePath();
      return this;
    };
  }

  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function isDark() {
    return document.documentElement.classList.contains('dark');
  }

  /* ==================== 1. LIVE WIB CLOCK ==================== */
  function startWibClock() {
    var els = document.querySelectorAll('[data-wib-clock]');
    if (!els.length) return;
    function tick() {
      var txt = new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour12: false });
      els.forEach(function (el) { el.textContent = txt + ' WIB'; });
    }
    tick();
    setInterval(tick, 1000);
  }

  /* ==================== 2. LIVE KINGDOM VAULT TOPOLOGY CANVAS (Panel 01) ==================== */
  function mountVaultTopology() {
    var canvas = document.getElementById('rokVaultTopology');
    if (!canvas || canvas.dataset.rtMounted === '1') return;
    canvas.dataset.rtMounted = '1';
    var ctx = canvas.getContext('2d');
    if (!ctx) return;

    var cfg = { kingdoms: [], pendingOrders: 0, totalFarm: 0 };
    try { cfg = JSON.parse(canvas.getAttribute('data-topo-config') || '{}'); } catch (_) {}
    var kds = Array.isArray(cfg.kingdoms) ? cfg.kingdoms : [];

    var clusters = [
      { id: 'stok', label: 'kingdoms/', color: '#1d4ed8', darkColor: '#60a5fa', angle: -2.12, dist: 0.30, count: Math.max(4, Math.min(18, kds.length || 8)), url: '#tabelStokKingdom', meta: (kds.length || 0) + ' KD Vault' },
      { id: 'jadwal', label: 'panen/', color: '#059669', darkColor: '#34d399', angle: -0.72, dist: 0.33, count: Math.max(4, Math.min(16, Math.round((cfg.totalFarm || 12) / 4) + 4)), url: '/jadwal', meta: (cfg.totalFarm || 0) + 'x Macul' },
      { id: 'kalkulator', label: 'pajak-19%/', color: '#0284c7', darkColor: '#22d3ee', angle: 0.42, dist: 0.34, count: 6, url: '/kalkulator', meta: 'Trading Post Calc' },
      { id: 'riwayat', label: 'orders/', color: '#d97706', darkColor: '#fbbf24', angle: 2.38, dist: 0.31, count: Math.max(3, Math.min(14, (cfg.pendingOrders || 1) + 4)), url: '/riwayat', meta: (cfg.pendingOrders || 0) + ' Pending FIFO' },
      { id: 'akun', label: 'farms/', color: '#64748b', darkColor: '#94a3b8', angle: 1.56, dist: 0.33, count: 6, url: '/akun', meta: 'Akun & Char' }
    ];

    var satellites = [];
    clusters.forEach(function (cl, ci) {
      for (var i = 0; i < cl.count; i++) {
        satellites.push({
          ci: ci,
          ang: (Math.PI * 2 * i) / cl.count + ci * 0.45,
          rad: 17 + ((i * 13) % 26),
          spd: (0.004 + (i % 4) * 0.0014) * (i % 2 === 0 ? 1 : -1),
          size: 2.2 + (i % 3) * 0.9
        });
      }
    });

    var packets = [];
    var pulseCount = 0;
    var hoverCluster = -1;
    var mx = -999, my = -999;

    for (var p = 0; p < 9; p++) {
      packets.push({ ci: p % clusters.length, t: (p * 0.13) % 1, dir: p % 3 === 0 ? -1 : 1, spd: 0.015 + (p % 4) * 0.003 });
    }

    canvas.addEventListener('pointermove', function (e) {
      var r = canvas.getBoundingClientRect();
      mx = e.clientX - r.left;
      my = e.clientY - r.top;
    }, { passive: true });
    canvas.addEventListener('pointerleave', function () { mx = -999; my = -999; hoverCluster = -1; }, { passive: true });
    canvas.addEventListener('click', function () {
      if (hoverCluster >= 0 && clusters[hoverCluster]) {
        var u = clusters[hoverCluster].url;
        if (u.startsWith('#')) {
          var target = document.querySelector(u);
          if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
          window.location.href = u;
        }
      }
    });

    var statsEl = document.getElementById('rokTopoStats');

    function draw(now) {
      var rect = canvas.getBoundingClientRect();
      if (rect.width < 10 || rect.height < 10) return;
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      var w = Math.round(rect.width), h = Math.round(rect.height);
      if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
      }
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, w, h);

      var dark = isDark();
      var compact = w < 480;
      var cx = w * (compact ? 0.50 : 0.57);
      var cy = h * 0.52;
      var t = now * 0.001;

      hoverCluster = -1;
      var cPos = clusters.map(function (cl, idx) {
        var rx = cx + Math.cos(cl.angle + (REDUCED ? 0 : Math.sin(t * 0.35 + idx) * 0.04)) * (w * (compact ? cl.dist * 0.96 : cl.dist));
        var ry = cy + Math.sin(cl.angle + (REDUCED ? 0 : Math.cos(t * 0.3 + idx) * 0.05)) * (h * 0.34);
        rx = Math.max(54, Math.min(w - 54, rx));
        ry = Math.max(36, Math.min(h - 36, ry));
        if (Math.hypot(mx - rx, my - ry) < 46) hoverCluster = idx;
        return { x: rx, y: ry, col: dark ? cl.darkColor : cl.color };
      });
      canvas.style.cursor = hoverCluster >= 0 ? 'pointer' : 'default';

      // Spokes
      cPos.forEach(function (pt, idx) {
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.lineTo(pt.x, pt.y);
        ctx.strokeStyle = hoverCluster === idx ? pt.col : (dark ? 'rgba(148,163,184,0.18)' : 'rgba(15,23,42,0.12)');
        ctx.lineWidth = hoverCluster === idx ? 1.8 : 1;
        ctx.stroke();
      });

      // Satellites
      satellites.forEach(function (s) {
        if (!REDUCED) s.ang += s.spd;
        var base = cPos[s.ci];
        var sx = base.x + Math.cos(s.ang) * s.rad;
        var sy = base.y + Math.sin(s.ang) * (s.rad * 0.72);
        ctx.beginPath();
        ctx.moveTo(base.x, base.y);
        ctx.lineTo(sx, sy);
        ctx.strokeStyle = dark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.08)';
        ctx.lineWidth = 0.7;
        ctx.stroke();
        ctx.beginPath();
        ctx.arc(sx, sy, s.size, 0, Math.PI * 2);
        ctx.fillStyle = base.col + (hoverCluster === s.ci ? 'ee' : '88');
        ctx.fill();
      });

      // Packets
      packets.forEach(function (pk) {
        if (!REDUCED) pk.t += pk.spd;
        if (pk.t >= 1) { pk.t = 0; pk.ci = Math.floor(Math.random() * clusters.length); pulseCount++; }
        var base = cPos[pk.ci];
        var u = pk.dir > 0 ? pk.t : (1 - pk.t);
        ctx.beginPath();
        ctx.arc(cx + (base.x - cx) * u, cy + (base.y - cy) * u, 3, 0, Math.PI * 2);
        ctx.fillStyle = base.col;
        ctx.fill();
      });

      // Cluster pills
      ctx.font = '600 10.5px "JetBrains Mono", monospace';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      cPos.forEach(function (pt, idx) {
        var label = clusters[idx].label;
        var tw = ctx.measureText(label).width + 14;
        var th = 20;
        ctx.beginPath();
        ctx.roundRect(pt.x - tw / 2, pt.y - th / 2, tw, th, 6);
        ctx.fillStyle = dark ? '#0e131e' : '#ffffff';
        ctx.fill();
        ctx.strokeStyle = hoverCluster === idx ? pt.col : (dark ? 'rgba(148,163,184,0.3)' : 'rgba(15,23,42,0.18)');
        ctx.lineWidth = hoverCluster === idx ? 1.5 : 1;
        ctx.stroke();
        ctx.fillStyle = hoverCluster === idx ? pt.col : (dark ? '#e2e8f0' : '#0f172a');
        ctx.fillText(label, pt.x, pt.y + 0.5);
      });

      // Center Vault Hub
      var pulse = REDUCED ? 0 : Math.sin(t * 2.4) * 3;
      ctx.beginPath();
      ctx.arc(cx, cy, 24 + pulse, 0, Math.PI * 2);
      ctx.fillStyle = dark ? 'rgba(59,130,246,0.16)' : 'rgba(29,78,216,0.11)';
      ctx.fill();
      ctx.beginPath();
      ctx.arc(cx, cy, 17, 0, Math.PI * 2);
      ctx.fillStyle = dark ? '#2563eb' : '#1d4ed8';
      ctx.fill();
      ctx.fillStyle = '#ffffff';
      ctx.font = '800 11px "Urbanist", "Plus Jakarta Sans", sans-serif';
      ctx.fillText('R', cx, cy + 0.5);

      var hubTag = 'rok-db · vault';
      ctx.font = '600 9.5px "JetBrains Mono", monospace';
      var htw = ctx.measureText(hubTag).width + 12;
      ctx.beginPath();
      ctx.roundRect(cx - htw / 2, cy + 22, htw, 17, 5);
      ctx.fillStyle = dark ? '#151c2b' : '#ffffff';
      ctx.fill();
      ctx.strokeStyle = dark ? 'rgba(96,165,250,0.45)' : 'rgba(29,78,216,0.35)';
      ctx.lineWidth = 1;
      ctx.stroke();
      ctx.fillStyle = dark ? '#93c5fd' : '#1d4ed8';
      ctx.fillText(hubTag, cx, cy + 30.5);

      if (statsEl) {
        var totalNodes = satellites.length + clusters.length + 1;
        if (hoverCluster >= 0 && clusters[hoverCluster]) {
          var hc = clusters[hoverCluster];
          statsEl.textContent = hc.label + ' · ' + hc.meta + ' · klik untuk buka';
        } else {
          statsEl.textContent = 'nodes ' + totalNodes + ' · kds ' + kds.length + ' · sync ' + pulseCount;
        }
      }
    }

    draw(performance.now());
    function loop(now) {
      if (!document.hidden && canvas.isConnected) draw(REDUCED ? now * 0.45 : now);
      requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);
    window.addEventListener('rois:theme-changed', function () { draw(performance.now()); });
  }

  /* ==================== 3. ANALOG SPEEDOMETER GAUGES (Zero-Collision Below-Pivot) ==================== */
  var gauges = {};
  function mountGauge(canvasId, initVal, unit, label, invertColor) {
    var canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    var ctx = canvas.getContext('2d');
    if (!ctx) return null;
    var val = Math.max(0, Math.min(100, Number(initVal) || 0));

    function render() {
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      var w = 180, h = 128;
      if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
      }
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, w, h);

      var dark = isDark();
      var cx = w / 2, cy = 72, r = 56;
      var startA = Math.PI * 0.86, endA = Math.PI * 2.14;
      var totalTicks = 28;

      for (var i = 0; i <= totalTicks; i++) {
        var frac = i / totalTicks;
        var a = startA + (endA - startA) * frac;
        var active = frac <= (val / 100);
        var col;
        if (invertColor) {
          // Higher is better (Margin %, Stock Readiness %)
          col = frac < 0.30 ? (dark ? '#fb7185' : '#e11d48')
              : frac < 0.65 ? (dark ? '#fbbf24' : '#d97706')
              : (dark ? '#34d399' : '#059669');
        } else {
          col = frac < 0.55 ? (dark ? '#34d399' : '#059669')
              : frac < 0.80 ? (dark ? '#fbbf24' : '#d97706')
              : (dark ? '#fb7185' : '#e11d48');
        }
        var inner = i % 7 === 0 ? r - 11 : r - 7;
        ctx.beginPath();
        ctx.moveTo(cx + Math.cos(a) * inner, cy + Math.sin(a) * inner);
        ctx.lineTo(cx + Math.cos(a) * r, cy + Math.sin(a) * r);
        ctx.strokeStyle = active ? col : (dark ? 'rgba(148,163,184,0.22)' : 'rgba(15,23,42,0.14)');
        ctx.lineWidth = i % 7 === 0 ? 2.4 : 1.5;
        ctx.lineCap = 'round';
        ctx.stroke();
      }

      var na = startA + (endA - startA) * (val / 100);
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.lineTo(cx + Math.cos(na) * (r - 15), cy + Math.sin(na) * (r - 15));
      ctx.strokeStyle = dark ? '#f1f5f9' : '#0f172a';
      ctx.lineWidth = 2.4;
      ctx.lineCap = 'round';
      ctx.stroke();

      ctx.beginPath();
      ctx.arc(cx, cy, 4.5, 0, Math.PI * 2);
      ctx.fillStyle = dark ? '#60a5fa' : '#1d4ed8';
      ctx.fill();

      ctx.fillStyle = dark ? '#f1f5f9' : '#0f172a';
      ctx.font = '800 19px "Urbanist", "Plus Jakarta Sans", sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(val.toFixed(1) + unit, cx, cy + 25);

      ctx.fillStyle = dark ? '#94a3b8' : '#64748b';
      ctx.font = '600 9.5px "JetBrains Mono", monospace';
      ctx.fillText(label, cx, cy + 41);
    }

    render();
    gauges[canvasId] = { redraw: render };
    return gauges[canvasId];
  }

  /* ==================== 4. PANEL 00 QUICK COMMAND & KD FINDER ==================== */
  function initCommandStrip() {
    var form = document.getElementById('rokQuickCmdForm');
    if (!form) return;
    var input = document.getElementById('rokQuickCmdInput');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = (input && input.value ? input.value : '').trim();
      var low = q.toLowerCase();
      if (!q) {
        if (window.roisOpenCmdPalette) window.roisOpenCmdPalette();
        return;
      }
      if (/kalk|hitung|pajak|19/.test(low)) { window.location.href = '/kalkulator'; return; }
      if (/jadw|panen|farm|cd|cooldown|bulk/.test(low)) { window.location.href = '/jadwal'; return; }
      if (/akun|char|karakter/.test(low)) { window.location.href = '/akun'; return; }
      if (/riw|order|fifo|queue|antre/.test(low)) { window.location.href = '/riwayat'; return; }
      if (/help|panduan|bantu/.test(low)) { window.location.href = '/help'; return; }
      if (/admin|payday/.test(low) && document.querySelector('a[href="/admin"]')) {
        window.location.href = '/admin'; return;
      }
      // Match a KD number directly on the page (e.g. "3452" or "#3452" or "kd 3452")
      var numMatch = low.match(/\d{3,5}/);
      if (numMatch) {
        var kdNum = numMatch[0];
        var rows = document.querySelectorAll('tr, .kd-card-wrapper, .card');
        for (var i = 0; i < rows.length; i++) {
          var txt = (rows[i].textContent || '');
          if (txt.indexOf(kdNum) !== -1 && (rows[i].tagName === 'TR' || rows[i].classList.contains('kd-card-wrapper'))) {
            rows[i].scrollIntoView({ behavior: 'smooth', block: 'center' });
            rows[i].classList.add('rok-kd-flash');
            setTimeout((function (el) { return function () { el.classList.remove('rok-kd-flash'); }; })(rows[i]), 2400);
            if (window.rokToast) window.rokToast('Menemukan KD #' + kdNum, 'ok');
            return;
          }
        }
      }
      if (window.roisOpenCmdPalette) window.roisOpenCmdPalette();
    });
  }

  function boot() {
    startWibClock();
    mountVaultTopology();
    initCommandStrip();

    var mEl = document.getElementById('rokMarginGauge');
    var sEl = document.getElementById('rokStockGauge');
    if (mEl) mountGauge('rokMarginGauge', parseFloat(mEl.dataset.init || '0'), '%', 'PROFIT MARGIN', true);
    if (sEl) mountGauge('rokStockGauge', parseFloat(sEl.dataset.init || '0'), '%', 'KD READY RATIO', true);

    window.addEventListener('rois:theme-changed', function () {
      Object.values(gauges).forEach(function (g) { if (g && g.redraw) g.redraw(); });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
