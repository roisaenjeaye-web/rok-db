@include('general.partials.styles')

@php
    $d = $summary;
    $hasData = ! empty($d);
    $openIncidents = (int) ($d['incidents_open'] ?? 0);
    $critical = (int) ($d['incidents_critical'] ?? 0);
@endphp

<a href="{{ route('general.dashboard') }}" class="gen-card gen-widget-link" style="display:flex;flex-direction:column;align-items:stretch;text-decoration:none;color:inherit">
    <div class="gen-card-h" style="margin-bottom:8px">
        <div class="gen-card-t">Server &amp; AI</div>
        @if ($openIncidents > 0)
            <span class="gen-pill {{ $critical > 0 ? 'bad' : 'warn' }}">{{ $openIncidents }} insiden</span>
        @else
            <span class="gen-pill ok">sehat</span>
        @endif
    </div>

    @if (! $hasData)
        <div class="gen-empty">Data belum tersedia — jalankan general-push.</div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(78px,1fr));gap:10px">
            <div>
                <div class="gen-kpi-v" style="font-size:19px">{{ $d['nodes_up'] ?? 0 }}<span style="font-size:12px;color:var(--gen-dim)">/{{ $d['nodes_total'] ?? 0 }}</span></div>
                <div class="gen-kpi-l">node</div>
            </div>
            <div>
                <div class="gen-kpi-v" style="font-size:19px;color:{{ ($d['max_disk'] ?? 0) >= 80 ? 'var(--gen-bad)' : 'inherit' }}">{{ $d['max_disk'] ?? 0 }}%</div>
                <div class="gen-kpi-l">disk</div>
            </div>
            <div>
                <div class="gen-kpi-v" style="font-size:19px">{{ $d['containers_running'] ?? 0 }}<span style="font-size:12px;color:var(--gen-dim)">/{{ $d['containers_total'] ?? 0 }}</span></div>
                <div class="gen-kpi-l">container</div>
            </div>
            <div>
                <div class="gen-kpi-v" style="font-size:19px;color:{{ ($d['ai_down'] ?? 0) > 0 ? 'var(--gen-warn)' : 'inherit' }}">{{ ($d['ai_total'] ?? 0) - ($d['ai_down'] ?? 0) }}<span style="font-size:12px;color:var(--gen-dim)">/{{ $d['ai_total'] ?? 0 }}</span></div>
                <div class="gen-kpi-l">AI</div>
            </div>
        </div>

        <div class="gen-item-d" style="margin-top:9px">
            Push terakhir:
            {{ $d['last_push'] ? \Illuminate\Support\Carbon::parse($d['last_push'])->diffForHumans() : 'belum pernah' }}
        </div>
    @endif
</a>