{{-- Unified with /shared/rois-tokens.css (Obsidian Zinc Dark + Crisp Zinc Light + Indigo) --}}
@once
<style>
    .gen {
        --gen-bg: var(--rois-bg);
        --gen-card: var(--rois-surface-1);
        --gen-line: var(--rois-border);
        --gen-fg: var(--rois-text);
        --gen-dim: var(--rois-text-muted);
        --gen-accent: var(--rois-accent);
        --gen-ok: var(--rois-ok);
        --gen-warn: var(--rois-warn);
        --gen-bad: var(--rois-danger);
        color: var(--gen-fg);
        font-family: var(--rois-font-sans);
        font-size: 14px;
        line-height: 1.48;
    }

    .gen * { box-sizing: border-box; }

    .gen-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; justify-content: space-between; margin-bottom: 18px; }
    .gen-title { font-size: 22px; font-weight: 800; letter-spacing: -.025em; margin: 0; color: var(--rois-text); }
    .gen-sub { color: var(--gen-dim); font-size: 12.5px; margin-top: 4px; }

    .gen-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 6px 12px; border-radius: var(--rois-radius-sm); cursor: pointer;
        background: var(--rois-surface-2); color: var(--gen-fg);
        border: 1px solid var(--rois-border-strong); font-size: 12.5px; font-weight: 600;
        font-family: var(--rois-font-sans);
        transition: background .15s var(--rois-ease), border-color .15s var(--rois-ease), color .15s var(--rois-ease);
    }
    .gen-btn:hover { background: var(--rois-surface-3); border-color: var(--rois-accent-border); }
    .gen-btn.is-active { background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); border-color: var(--rois-accent); color: #fff; box-shadow: var(--rois-accent-glow); }
    .gen-btn.is-danger { color: var(--rois-danger-text); border-color: var(--rois-danger-border); background: var(--rois-danger-bg); }
    .gen-btn.is-ok { color: var(--rois-ok-text); border-color: var(--rois-ok-border); background: var(--rois-ok-bg); }
    .gen-btn[disabled] { opacity: .45; cursor: not-allowed; }

    .gen-grid { display: grid; gap: 14px; }
    .gen-kpi { grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
    .gen-cols { grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); align-items: start; }
    @media (max-width: 980px) { .gen-cols { grid-template-columns: minmax(0, 1fr); } }

    .gen-card {
        background: var(--rois-surface-1); border: 1px solid var(--rois-border);
        border-radius: var(--rois-radius-md); padding: 16px; min-width: 0;
        box-shadow: var(--rois-shadow-card);
        transition: border-color .15s var(--rois-ease);
    }
    .gen-card:hover { border-color: var(--rois-border-strong); }
    .gen-card-h { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
    .gen-card-t { font-size: 11px; text-transform: uppercase; letter-spacing: .07em; color: var(--gen-dim); font-weight: 700; }

    .gen-kpi-v { font-size: 26px; font-weight: 800; letter-spacing: -.025em; font-family: var(--rois-font-mono); font-variant-numeric: tabular-nums; }
    .gen-kpi-l { color: var(--gen-dim); font-size: 12px; margin-top: 2px; }
    .gen-kpi-note { font-size: 11.5px; margin-top: 6px; color: var(--rois-text-subtle); }

    .gen-node-h { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .gen-node-name { font-weight: 700; font-size: 14.5px; }
    .gen-node-meta { color: var(--gen-dim); font-size: 11.5px; margin-top: 1px; font-family: var(--rois-font-mono); }

    .gen-pill {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 2.5px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; letter-spacing: .04em; border: 1px solid transparent;
    }
    .gen-pill::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: currentColor; }
    .gen-pill.ok { color: var(--rois-ok-text); background: var(--rois-ok-bg); border-color: var(--rois-ok-border); }
    .gen-pill.warn { color: var(--rois-warn-text); background: var(--rois-warn-bg); border-color: var(--rois-warn-border); }
    .gen-pill.bad { color: var(--rois-danger-text); background: var(--rois-danger-bg); border-color: var(--rois-danger-border); }
    .gen-pill.dim { color: var(--rois-text-muted); background: var(--rois-surface-2); border-color: var(--rois-border); }

    .gen-bar { position: relative; height: 6px; border-radius: 999px; background: var(--rois-surface-3); overflow: hidden; }
    .gen-bar > span { position: absolute; inset: 0 auto 0 0; border-radius: 999px; background: var(--rois-accent); }
    .gen-bar.ok > span { background: var(--rois-ok); }
    .gen-bar.warn > span { background: var(--rois-warn); }
    .gen-bar.bad > span { background: var(--rois-danger); }

    .gen-metric { display: grid; grid-template-columns: 58px 1fr 48px; gap: 8px; align-items: center; margin-top: 8px; }
    .gen-metric-k { color: var(--gen-dim); font-size: 11.5px; }
    .gen-metric-v { text-align: right; font-family: var(--rois-font-mono); font-variant-numeric: tabular-nums; font-size: 12px; }

    .gen-spark { width: 100%; height: 46px; display: block; margin-top: 6px; }
    .gen-spark path.line { fill: none; stroke: var(--rois-accent-2); stroke-width: 1.5; vector-effect: non-scaling-stroke; }
    .gen-spark path.area { fill: url(#genSparkFill); opacity: .5; stroke: none; }

    .gen-list { display: flex; flex-direction: column; gap: 9px; }
    .gen-item { border: 1px solid var(--rois-border); border-radius: var(--rois-radius-sm); padding: 11px 12px; background: var(--rois-surface-2); }
    .gen-item-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
    .gen-item-t { font-weight: 650; font-size: 13px; }
    .gen-item-d { color: var(--gen-dim); font-size: 11.5px; margin-top: 3px; }
    .gen-item-actions { display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap; }

    .gen-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .gen-table th { text-align: left; color: var(--gen-dim); font-weight: 700; font-size: 10.5px; text-transform: uppercase; letter-spacing: .06em; padding: 0 8px 8px 0; }
    .gen-table td { padding: 8px 8px 8px 0; border-top: 1px solid var(--rois-border); vertical-align: top; }
    .gen-num { font-family: var(--rois-font-mono); font-variant-numeric: tabular-nums; }

    .gen-flash { margin-bottom: 12px; padding: 10px 13px; border-radius: var(--rois-radius-sm); font-size: 12.5px; border: 1px solid var(--rois-ok-border); background: var(--rois-ok-bg); color: var(--rois-ok-text); }
    .gen-flash.err { border-color: var(--rois-danger-border); background: var(--rois-danger-bg); color: var(--rois-danger-text); }

    .gen-empty { color: var(--gen-dim); font-size: 12.5px; padding: 10px 0; }
    .gen-foot { color: var(--rois-text-subtle); font-size: 11.5px; margin-top: 14px; display: flex; flex-wrap: wrap; gap: 10px 18px; }
    .gen-mono { font-family: var(--rois-font-mono); font-size: 11.5px; font-variant-numeric: tabular-nums; }
</style>
@endonce
