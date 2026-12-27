@php
    $tone = fn ($p) => $p >= 80 ? 'bad' : ($p >= 65 ? 'warn' : 'ok');
    $statusTone = fn ($s) => match ($s) {
        'up' => 'ok',
        'degraded' => 'warn',
        'down' => 'bad',
        'stale' => 'dim',
        default => 'dim',
    };
    $sparkPath = function (array $points): string {
        $values = array_map(fn ($p) => (float) $p['value'], $points);
        $n = count($values);
        if ($n < 2) {
            return '';
        }
        $min = min($values);
        $max = max($values);
        $range = max(0.5, $max - $min);
        $d = '';
        foreach ($values as $i => $v) {
            $x = ($i / ($n - 1)) * 100;
            $y = 26 - (($v - $min) / $range) * 21;
            $d .= ($i === 0 ? 'M' : 'L') . round($x, 2) . ' ' . round($y, 2) . ' ';
        }
        return trim($d);
    };
    $totals = $summary['totals'] ?? [];
    $storage = $summary['storage'] ?? [];
    $window = $summary['window'] ?? [];
@endphp

<div class="gen" wire:poll.{{ $refreshSeconds }}s="refresh">
    @include('general.partials.styles')

    <div class="gen-head">
        <div>
            <h1 class="gen-title">General</h1>
            <div class="gen-sub">
                Operasional server, container, AI, dan cron · pembaruan {{ $refreshSeconds }}s ·
                terakhir {{ \Illuminate\Support\Carbon::parse($summary['generated_at'] ?? now())->diffForHumans() }}
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            @foreach ([1 => '24 jam', 7 => '7 hari', 30 => '30 hari'] as $d => $label)
                <button type="button" class="gen-btn {{ $days === $d ? 'is-active' : '' }}" wire:click="setDays({{ $d }})">{{ $label }}</button>
            @endforeach
            <button type="button" class="gen-btn" wire:click="refresh">↻ Refresh</button>
        </div>
    </div>

    @if ($flash)
        <div class="gen-flash {{ $flashType === 'err' ? 'err' : '' }}">{{ $flash }}</div>
    @endif

    <div class="gen-grid gen-kpi" style="margin-bottom:14px">
        <div class="gen-card">
            <div class="gen-card-t">Node hidup</div>
            <div class="gen-kpi-v">{{ $totals['nodes_up'] ?? 0 }}<span style="font-size:14px;color:var(--gen-dim)">/{{ $totals['nodes'] ?? 0 }}</span></div>
            <div class="gen-kpi-note">{{ $totals['nodes_stale'] ?? 0 }} stale · push terakhir {{ $summary['nodes'][0]['last_seen_human'] ?? 'belum ada' }}</div>
        </div>
        <div class="gen-card">
            <div class="gen-card-t">Container</div>
            <div class="gen-kpi-v">{{ $totals['containers_running'] ?? 0 }}<span style="font-size:14px;color:var(--gen-dim)">/{{ $totals['containers_total'] ?? 0 }}</span></div>
            <div class="gen-kpi-note">Disk maks {{ $totals['max_disk_percent'] ?? 0 }}% · Mem maks {{ $totals['max_mem_percent'] ?? 0 }}%</div>
        </div>
        <div class="gen-card">
            <div class="gen-card-t">Insiden terbuka</div>
            <div class="gen-kpi-v" style="color:{{ ($totals['incidents_critical'] ?? 0) > 0 ? 'var(--gen-bad)' : 'inherit' }}">{{ $totals['incidents_open'] ?? 0 }}</div>
            <div class="gen-kpi-note">{{ $totals['incidents_critical'] ?? 0 }} critical · {{ $window['incidents_total'] ?? 0 }} dalam {{ $days }}h</div>
        </div>
        <div class="gen-card">
            <div class="gen-card-t">Provider AI</div>
            <div class="gen-kpi-v">{{ ($totals['ai_providers'] ?? 0) - ($totals['ai_down'] ?? 0) }}<span style="font-size:14px;color:var(--gen-dim)">/{{ $totals['ai_providers'] ?? 0 }}</span></div>
            <div class="gen-kpi-note">{{ $totals['ai_down'] ?? 0 }} gangguan · 0 token terpakai modul ini</div>
        </div>
    </div>

    <div class="gen-grid gen-cols">
        <div class="gen-grid" style="gap:14px">
            {{-- NODE --}}
            <div class="gen-card">
                <div class="gen-card-h">
                    <div class="gen-card-t">Node</div>
                    <div class="gen-mono">{{ count($summary['nodes'] ?? []) }} terdaftar</div>
                </div>

                @forelse ($summary['nodes'] as $n)
                    @php $t = $statusTone($n['status']); @endphp
                    <div class="gen-item" style="cursor:pointer;{{ $selected === $n['code'] ? 'border-color:var(--gen-accent)' : '' }}"
                         wire:click="selectNode('{{ $n['code'] }}')">
                        <div class="gen-node-h">
                            <div>
                                <div class="gen-node-name">{{ $n['name'] }} <span class="gen-mono" style="color:var(--gen-dim)">· {{ $n['code'] }}</span></div>
                                <div class="gen-node-meta">{{ $n['role'] }} · container {{ $n['containers'][0] }}/{{ $n['containers'][1] }} · load {{ $n['load_1m'] }}</div>
                            </div>
                            <span class="gen-pill {{ $t }}">{{ $n['status'] }}</span>
                        </div>

                        @foreach ([['Disk', $n['disk_percent']], ['Mem', $n['mem_percent']], ['CPU', $n['cpu_percent']]] as [$k, $v])
                            <div class="gen-metric">
                                <div class="gen-metric-k">{{ $k }}</div>
                                <div class="gen-bar {{ $tone($v) }}"><span style="width:{{ max(2, min(100, $v)) }}%"></span></div>
                                <div class="gen-metric-v">{{ $v }}%</div>
                            </div>
                        @endforeach

                        <div class="gen-item-d">Terakhir terlihat: {{ $n['last_seen_human'] ?? 'belum pernah' }}</div>
                    </div>
                @empty
                    <div class="gen-empty">Belum ada node. Jalankan <span class="gen-mono">/opt/hermes/bin/general-push.sh</span> atau tunggu cron 5 menit.</div>
                @endforelse
            </div>

            {{-- TREN --}}
            <div class="gen-card">
                <div class="gen-card-h">
                    <div class="gen-card-t">Tren {{ $selected ?? '-' }} · {{ $days * 24 }}h</div>
                    <div class="gen-mono">disk · mem · cpu</div>
                </div>

                @php
                    $charts = [
                        ['label' => 'Disk %', 'points' => $series['disk'] ?? [], 'color' => '#f59e0b'],
                        ['label' => 'Mem %', 'points' => $series['mem'] ?? [], 'color' => '#6366f1'],
                        ['label' => 'CPU %', 'points' => $series['cpu'] ?? [], 'color' => '#22c55e'],
                    ];
                @endphp

                @foreach ($charts as $chart)
                    @php $path = $sparkPath($chart['points']); @endphp
                    <div style="margin-top:6px">
                        <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--gen-dim)">
                            <span>{{ $chart['label'] }}</span>
                            <span class="gen-mono">
                                @if (count($chart['points']))
                                    {{ end($chart['points'])['value'] }}% · {{ count($chart['points']) }} titik
                                @else
                                    belum ada data
                                @endif
                            </span>
                        </div>
                        @if ($path !== '')
                            <svg class="gen-spark" viewBox="0 0 100 28" preserveAspectRatio="none" role="img" aria-label="grafik {{ $chart['label'] }}">
                                <path class="line" d="{{ $path }}" stroke="{{ $chart['color'] }}"></path>
                            </svg>
                        @endif
                    </div>
                @endforeach

                @if (count($trend))
                    <div class="gen-item-d" style="margin-top:10px">
                        Insiden/hari:
                        @foreach ($trend as $t)
                            <span class="gen-mono" style="margin-right:8px">{{ \Illuminate\Support\Str::substr($t['day'], 5) }}={{ $t['total'] }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- INSIDEN --}}
            <div class="gen-card">
                <div class="gen-card-h">
                    <div class="gen-card-t">Insiden terbuka</div>
                    <div class="gen-mono">{{ count($summary['incidents'] ?? []) }} item</div>
                </div>

                @forelse ($summary['incidents'] as $incident)
                    @php
                        $sev = $incident['severity'];
                        $sevTone = $sev === 'critical' ? 'bad' : ($sev === 'high' ? 'warn' : 'dim');
                    @endphp
                    <div class="gen-item">
                        <div class="gen-item-top">
                            <div>
                                <div class="gen-item-t">{{ $incident['title'] }}</div>
                                <div class="gen-item-d">
                                    <span class="gen-pill {{ $sevTone }}">{{ $sev }}</span>
                                    <span class="gen-pill {{ $incident['status'] === 'ack' ? 'warn' : 'bad' }}">{{ $incident['status'] }}</span>
                                    · {{ $incident['kind'] }} · {{ $incident['node'] ?? 'global' }} · {{ $incident['age_minutes'] }}m · {{ $incident['occurrences'] }}x
                                </div>
                            </div>
                        </div>
                        <div class="gen-item-actions">
                            @if ($incident['status'] !== 'ack')
                                <button type="button" class="gen-btn" wire:click="ack({{ $incident['id'] }})">Ack</button>
                            @endif
                            <button type="button" class="gen-btn is-ok" wire:click="resolve({{ $incident['id'] }})"
                                    wire:confirm="Tutup insiden ini?">Resolve</button>
                        </div>
                    </div>
                @empty
                    <div class="gen-empty">Tidak ada insiden terbuka. 🎉</div>
                @endforelse
            </div>
        </div>

        <div class="gen-grid" style="gap:14px">
            {{-- AI --}}
            <div class="gen-card">
                <div class="gen-card-h">
                    <div class="gen-card-t">Provider AI</div>
                    <div class="gen-mono">snapshot lokal</div>
                </div>
                @forelse ($summary['ai'] as $p)
                    @php $pt = $statusTone($p['status'] === 'ok' ? 'up' : ($p['status'] === 'degraded' ? 'degraded' : ($p['status'] === 'unknown' ? 'stale' : 'down'))); @endphp
                    <div style="margin-bottom:10px">
                        <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                            <div>
                                <div class="gen-item-t">{{ $p['name'] ?? $p['code'] }}</div>
                                <div class="gen-item-d">{{ $p['model'] ?? $p['code'] }} · {{ $p['latency_ms'] ?? '-' }}ms</div>
                            </div>
                            <span class="gen-pill {{ $pt }}">{{ $p['status'] }}</span>
                        </div>
                        <div class="gen-metric">
                            <div class="gen-metric-k">Kuota</div>
                            <div class="gen-bar {{ $tone($p['quota_percent']) }}"><span style="width:{{ max(2, min(100, $p['quota_percent'])) }}%"></span></div>
                            <div class="gen-metric-v">{{ $p['quota_percent'] }}%</div>
                        </div>
                    </div>
                @empty
                    <div class="gen-empty">Belum ada provider terdaftar.</div>
                @endforelse
            </div>

            {{-- CRON --}}
            <div class="gen-card">
                <div class="gen-card-h">
                    <div class="gen-card-t">Cron 24 jam</div>
                    <div class="gen-mono">{{ count($cron) }} job</div>
                </div>
                @if (count($cron))
                    <table class="gen-table">
                        <thead><tr><th>Job</th><th>Status</th><th class="gen-num">Gagal</th></tr></thead>
                        <tbody>
                        @foreach ($cron as $row)
                            <tr>
                                <td>
                                    <div>{{ $row['job'] }}</div>
                                    <div class="gen-item-d">{{ $row['runs'] }}x · {{ $row['duration_ms'] }}ms</div>
                                </td>
                                <td><span class="gen-pill {{ $row['status'] === 'ok' ? 'ok' : ($row['status'] === 'running' ? 'dim' : 'bad') }}">{{ $row['status'] }}</span></td>
                                <td class="gen-num">{{ $row['failures'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="gen-empty">Belum ada run tercatat.</div>
                @endif
            </div>

            {{-- AUDIT --}}
            <div class="gen-card">
                <div class="gen-card-h">
                    <div class="gen-card-t">Audit perintah</div>
                    <div class="gen-mono">{{ count($audits) }} terakhir</div>
                </div>
                @if (count($audits))
                    <table class="gen-table">
                        <thead><tr><th>Perintah</th><th>Kanal</th><th class="gen-num">Exit</th></tr></thead>
                        <tbody>
                        @foreach ($audits as $a)
                            <tr>
                                <td>
                                    <div class="gen-mono">{{ \Illuminate\Support\Str::limit($a->command, 34) }}</div>
                                    <div class="gen-item-d">{{ $a->actor }} · {{ $a->executed_at?->diffForHumans() }}</div>
                                </td>
                                <td><span class="gen-pill dim">{{ $a->channel }}</span></td>
                                <td class="gen-num" style="color:{{ $a->exit_code === 0 ? 'var(--gen-ok)' : 'var(--gen-bad)' }}">{{ $a->exit_code }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="gen-empty">Belum ada audit.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="gen-foot">
        <span>Snapshot: <b>{{ number_format((int) ($storage['snapshots'] ?? 0)) }}</b> · retensi {{ $storage['retention_days'] ?? 7 }} hari</span>
        <span>Cron runs: <b>{{ number_format((int) ($storage['cron_runs'] ?? 0)) }}</b></span>
        <span>Audit: <b>{{ number_format((int) ($storage['audits'] ?? 0)) }}</b></span>
        <span>Insiden: <b>{{ number_format((int) ($storage['incidents'] ?? 0)) }}</b></span>
        <span>Snapshot tertua: {{ $storage['oldest_snapshot'] ?? '-' }}</span>
        <span class="gen-mono">API: {{ url(config('general.api_prefix', 'api/general')) }}</span>
    </div>
</div>
