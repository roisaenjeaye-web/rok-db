{{-- Gaya mandiri (tanpa CDN/Tailwind build): aman di produksi & tidak bocor ke halaman lain. --}}
@once
<style>
    .gen {
        --gen-bg: #0b1020;
        --gen-card: rgba(255, 255, 255, .04);
        --gen-line: rgba(148, 163, 184, .18);
        --gen-fg: #e2e8f0;
        --gen-dim: #94a3b8;
        --gen-accent: {{ config('general.ui.accent', '#6366f1') }};
        --gen-ok: #22c55e;
        --gen-warn: #f59e0b;
        --gen-bad: #ef4444;
        color: var(--gen-fg);
        font-size: 14px;
        line-height: 1.45;
    }

    .gen * { box-sizing: border-box; }

    .gen-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; justify-content: space-between; margin-bottom: 18px; }
    .gen-title { font-size: 22px; font-weight: 700; letter-spacing: -.01em; margin: 0; }
    .gen-sub { color: var(--gen-dim); font-size: 12.5px; margin-top: 4px; }

    .gen-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 6px 11px; border-radius: 9px; cursor: pointer;
        background: var(--gen-card); color: var(--gen-fg);
        border: 1px solid var(--gen-line); font-size: 12.5px; font-weight: 600;
        transition: background .15s ease, border-color .15s ease;
    }
    .gen-btn:hover { background: rgba(255, 255, 255, .09); border-color: rgba(148, 163, 184, .4); }
    .gen-btn.is-active { background: var(--gen-accent); border-color: var(--gen-accent); color: #fff; }
    .gen-btn.is-danger { color: #fecaca; border-color: rgba(239, 68, 68, .45); }
    .gen-btn.is-ok { color: #bbf7d0; border-color: rgba(34, 197, 94, .45); }
    .gen-btn[disabled] { opacity: .45; cursor: not-allowed; }

    .gen-grid { display: grid; gap: 14px; }
    .gen-kpi { grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); }
    .gen-cols { grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); align-items: start; }
    @media (max-width: 980px) { .gen-cols { grid-template-columns: minmax(0, 1fr); } }

    .gen-card {
        background: var(--gen-card); border: 1px solid var(--gen-line);
        border-radius: 14px; padding: 14px 15px; min-width: 0;
    }
    .gen-card-h { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
    .gen-card-t { font-size: 12px; text-transform: uppercase; letter-spacing: .07em; color: var(--gen-dim); font-weight: 700; }

    .gen-kpi-v { font-size: 26px; font-weight: 750; letter-spacing: -.02em; }
    .gen-kpi-l { color: var(--gen-dim); font-size: 12px; margin-top: 2px; }
    .gen-kpi-note { font-size: 11.5px; margin-top: 6px; color: var(--gen-dim); }

    .gen-node-h { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .gen-node-name { font-weight: 700; font-size: 14.5px; }
    .gen-node-meta { color: var(--gen-dim); font-size: 11.5px; margin-top: 1px; }

    .gen-pill {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;
        text-transform: uppercase; letter-spacing: .04em;
    }
    .gen-pill::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: currentColor; }
    .gen-pill.ok { color: #4ade80; background: rgba(34, 197, 94, .12); }
    .gen-pill.warn { color: #fbbf24; background: rgba(245, 158, 11, .14); }
    .gen-pill.bad { color: #f87171; background: rgba(239, 68, 68, .14); }
    .gen-pill.dim { color: #94a3b8; background: rgba(148, 163, 184, .12); }

    .gen-bar { position: relative; height: 6px; border-radius: 999px; background: rgba(148, 163, 184, .16); overflow: hidden; }
    .gen-bar > span { position: absolute; inset: 0 auto 0 0; border-radius: 999px; background: var(--gen-accent); }
    .gen-bar.ok > span { background: var(--gen-ok); }
    .gen-bar.warn > span { background: var(--gen-warn); }
    .gen-bar.bad > span { background: var(--gen-bad); }

    .gen-metric { display: grid; grid-template-columns: 58px 1fr 48px; gap: 8px; align-items: center; margin-top: 8px; }
    .gen-metric-k { color: var(--gen-dim); font-size: 11.5px; }
    .gen-metric-v { text-align: right; font-variant-numeric: tabular-nums; font-size: 12px; }

    .gen-spark { width: 100%; height: 46px; display: block; margin-top: 6px; }
    .gen-spark path.line { fill: none; stroke: var(--gen-accent); stroke-width: 1.4; vector-effect: non-scaling-stroke; }
    .gen-spark path.area { fill: url(#genSparkFill); opacity: .5; stroke: none; }

    .gen-list { display: flex; flex-direction: column; gap: 9px; }
    .gen-item { border: 1px solid var(--gen-line); border-radius: 11px; padding: 10px 11px; background: rgba(15, 23, 42, .35); }
    .gen-item-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
    .gen-item-t { font-weight: 650; font-size: 13px; }
    .gen-item-d { color: var(--gen-dim); font-size: 11.5px; margin-top: 3px; }
    .gen-item-actions { display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap; }

    .gen-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .gen-table th { text-align: left; color: var(--gen-dim); font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; padding: 0 8px 7px 0; }
    .gen-table td { padding: 7px 8px 7px 0; border-top: 1px solid var(--gen-line); vertical-align: top; }
    .gen-num { font-variant-numeric: tabular-nums; }

    .gen-flash { margin-bottom: 12px; padding: 9px 12px; border-radius: 10px; font-size: 12.5px; border: 1px solid rgba(34, 197, 94, .4); background: rgba(34, 197, 94, .1); color: #bbf7d0; }
    .gen-flash.err { border-color: rgba(239, 68, 68, .4); background: rgba(239, 68, 68, .1); color: #fecaca; }

    .gen-empty { color: var(--gen-dim); font-size: 12.5px; padding: 10px 0; }
    .gen-foot { color: var(--gen-dim); font-size: 11.5px; margin-top: 14px; display: flex; flex-wrap: wrap; gap: 10px 18px; }
    .gen-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11.5px; }

    .gen-badge {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px;
        font-size: 11px; font-weight: 750; line-height: 1;
        background: rgba(239, 68, 68, .18); color: #fca5a5; border: 1px solid rgba(239, 68, 68, .35);
    }
    .gen-badge.is-calm { background: rgba(34, 197, 94, .14); color: #86efac; border-color: rgba(34, 197, 94, .3); }
    .gen-widget-link { display: flex; align-items: center; gap: 10px; text-decoration: none; color: inherit; }
    .gen-widget-link:hover .gen-kpi-v { color: var(--gen-accent); }
</style>
@endonce
