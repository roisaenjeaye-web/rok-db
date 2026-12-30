/* ROK-DB Studio UX Engine: Dark-Default Theme Sync, Chart.js Contrast, 3D Tilt, Spotlight & Form Safety */
(function () {
  'use strict';

  var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var isCoarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

  function applyTheme(theme) {
    var dark = theme !== 'light';
    var el = document.documentElement;
    el.classList.toggle('dark', dark);
    el.dataset.theme = dark ? 'dark' : 'light';
    el.dataset.bsTheme = dark ? 'dark' : 'light';
    try { localStorage.setItem('rois_theme', dark ? 'dark' : 'light'); } catch (e) {}
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', dark ? '#070a10' : '#f8fafd');
    syncCharts(dark);
    updateThemeIcons(dark);
    try { window.dispatchEvent(new CustomEvent('rois:theme-changed', { detail: { dark: dark } })); } catch (e) {}
  }

  function updateThemeIcons(dark) {
    document.querySelectorAll('[data-theme-icon]').forEach(function (el) {
      el.className = dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    });
  }

  function syncCharts(dark) {
    if (typeof window.Chart === 'undefined') return;
    var textColor = dark ? '#9ba5bc' : '#475569';
    var gridColor = dark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.08)';
    window.Chart.defaults.color = textColor;
    window.Chart.defaults.borderColor = gridColor;
    try {
      var instances = window.Chart.instances;
      if (!instances) return;
      var list = Array.isArray(instances) ? instances : Object.values(instances);
      list.forEach(function (ch) {
        if (!ch || !ch.options) return;
        if (ch.options.scales) {
          Object.keys(ch.options.scales).forEach(function (k) {
            var sc = ch.options.scales[k];
            if (!sc) return;
            sc.ticks = Object.assign({}, sc.ticks, { color: textColor });
            sc.grid = Object.assign({}, sc.grid, { color: gridColor });
          });
        }
        if (ch.options.plugins && ch.options.plugins.legend) {
          ch.options.plugins.legend.labels = Object.assign({}, ch.options.plugins.legend.labels, { color: textColor });
        }
        if (typeof ch.update === 'function') ch.update('none');
      });
    } catch (e) {}
  }

  window.roisToggleTheme = function () {
    var dark = !document.documentElement.classList.contains('dark');
    applyTheme(dark ? 'dark' : 'light');
  };
  window.toggleRoisTheme = window.roisToggleTheme;

  window.rokToast = function (message, tone) {
    var stack = document.getElementById('rokToastStack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'rokToastStack';
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }
    var item = document.createElement('div');
    item.className = 'rok-toast-item';
    var dotColor = tone === 'error' ? '#f87171' : (tone === 'warn' ? '#fbbf24' : '#34d399');
    var dot = document.createElement('span');
    dot.style.cssText = 'width:8px;height:8px;border-radius:50%;flex-shrink:0;background:' + dotColor;
    var text = document.createElement('span');
    text.textContent = String(message || '');
    item.appendChild(dot);
    item.appendChild(text);
    stack.appendChild(item);
    setTimeout(function () {
      item.style.opacity = '0';
      item.style.transform = 'translateY(6px)';
      item.style.transition = 'opacity 200ms, transform 200ms';
      setTimeout(function () { item.remove(); }, 220);
    }, 3200);
  };

  function initHeroSpotlight() {
    if (prefersReduced || isCoarse) return;
    document.querySelectorAll('.rs-studio-hero').forEach(function (hero) {
      hero.addEventListener('pointermove', function (e) {
        var r = hero.getBoundingClientRect();
        hero.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        hero.style.setProperty('--my', (e.clientY - r.top) + 'px');
      }, { passive: true });
    });
  }

  function initTiltCards() {
    if (prefersReduced || isCoarse) return;
    document.querySelectorAll('.rs-tilt').forEach(function (card) {
      card.addEventListener('pointermove', function (e) {
        var r = card.getBoundingClientRect();
        if (!r.width || !r.height) return;
        var x = (e.clientX - r.left) / r.width - 0.5;
        var y = (e.clientY - r.top) / r.height - 0.5;
        card.style.transform = 'perspective(900px) rotateX(' + (-y * 4.5).toFixed(2) + 'deg) rotateY(' + (x * 4.5).toFixed(2) + 'deg)';
      }, { passive: true });
      card.addEventListener('pointerleave', function () {
        card.style.transform = '';
      }, { passive: true });
    });
  }

  function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var targetId = btn.getAttribute('data-toggle-pw');
        var input = document.getElementById(targetId);
        if (!input) return;
        var showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        var icon = btn.querySelector('i');
        if (icon) icon.className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';
        btn.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
      });
    });
  }

  function init3DSwitchers() {
    document.querySelectorAll('.rs-3d-switcher').forEach(function (bar) {
      var targetSel = bar.getAttribute('data-3d-target');
      var canvas = targetSel ? document.querySelector(targetSel) : bar.parentElement.querySelector('canvas[data-rois-3d]');
      if (!canvas) return;
      bar.querySelectorAll('button[data-shape]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var shape = btn.getAttribute('data-shape');
          bar.querySelectorAll('button[data-shape]').forEach(function (b) {
            b.classList.toggle('is-active', b === btn);
          });
          if (typeof canvas._roisSetShape === 'function') {
            canvas._roisSetShape(shape);
          } else {
            canvas.setAttribute('data-rois-3d', shape);
            if (window.RoisWebGL3D && typeof window.RoisWebGL3D.mount === 'function') {
              window.RoisWebGL3D.mount(canvas);
            }
          }
        });
      });
    });
  }

  function initSafeSubmitLock() {
    document.addEventListener('submit', function (e) {
      var form = e.target;
      if (!form || form.tagName !== 'FORM') return;
      if (e.defaultPrevented) return;
      if (form.classList.contains('form-adjust-log') || form.hasAttribute('data-no-lock') || form.hasAttribute('data-ajax')) return;
      var btn = form.querySelector('button[type="submit"]:not([disabled])');
      if (!btn || btn.dataset.rokLocked === '1') return;
      setTimeout(function () {
        if (e.defaultPrevented) return;
        btn.dataset.rokLocked = '1';
        btn.dataset.rokOrigHtml = btn.innerHTML;
        btn.disabled = true;
        btn.style.opacity = '0.72';
        setTimeout(function () {
          btn.disabled = false;
          btn.style.opacity = '';
          btn.dataset.rokLocked = '0';
        }, 4500);
      }, 20);
    });
  }

  function boot() {
    var dark = document.documentElement.classList.contains('dark');
    updateThemeIcons(dark);
    try { window.dispatchEvent(new CustomEvent('rois:theme-changed', { detail: { dark: dark } })); } catch (e) {}
    syncCharts(dark);
    setTimeout(function () { syncCharts(document.documentElement.classList.contains('dark')); }, 600);
    initHeroSpotlight();
    initTiltCards();
    initPasswordToggles();
    init3DSwitchers();
    initSafeSubmitLock();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
