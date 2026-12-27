<?php

namespace App\Services\General;

use App\Models\General\SysAiProvider;
use App\Models\General\SysCronRun;
use App\Models\General\SysEntity;
use App\Models\General\SysIncident;
use App\Models\General\SysMetricSnapshot;
use App\Models\General\SysNode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satu tempat untuk semua agregasi dashboard/API/summary.
 * Semua query dibatasi (limit) supaya ringan di TiDB.
 */
class SummaryService
{
    public function __construct(private PruneService $pruner) {}

    /** @return array<string,mixed> */
    public function build(int $days = 7): array
    {
        $days = max(1, min(30, $days));
        $since = now()->subDays($days);

        $nodes = SysNode::query()->orderBy('code')->get();
        $openIncidents = SysIncident::query()->open()->with(['node', 'entity'])->orderByDesc('opened_at')->limit(50)->get();

        return [
            'generated_at' => now()->toIso8601String(),
            'window_days' => $days,
            'nodes' => $nodes->map(fn (SysNode $n) => $this->nodePayload($n))->all(),
            'totals' => [
                'nodes' => $nodes->count(),
                'nodes_up' => $nodes->filter(fn ($n) => ! $n->isStale() && $n->status !== 'down')->count(),
                'nodes_stale' => $nodes->filter(fn ($n) => $n->isStale())->count(),
                'containers_running' => (int) $nodes->sum('containers_running'),
                'containers_total' => (int) $nodes->sum('containers_total'),
                'incidents_open' => $openIncidents->count(),
                'incidents_critical' => $openIncidents->where('severity', 'critical')->count(),
                'ai_providers' => SysAiProvider::query()->count(),
                'ai_down' => SysAiProvider::query()->whereIn('status', ['down', 'error', 'failed'])->count(),
                'max_disk_percent' => round((float) $nodes->max('disk_used_percent'), 1),
                'max_mem_percent' => round((float) $nodes->max('mem_used_percent'), 1),
            ],
            'incidents' => $openIncidents->map(fn (SysIncident $i) => $this->incidentPayload($i))->all(),
            'ai' => SysAiProvider::query()->orderBy('code')->get()->map(fn (SysAiProvider $p) => [
                'code' => $p->code,
                'name' => $p->name,
                'model' => $p->model,
                'status' => $p->status,
                'latency_ms' => $p->latency_ms,
                'quota_percent' => $p->quotaPercent(),
                'cost_usd' => $p->cost_usd,
                'last_used_at' => $p->last_used_at?->toIso8601String(),
            ])->all(),
            'cron' => SysCronRun::healthSummary(24),
            'storage' => $this->storagePayload(),
            'window' => [
                'snapshots' => (int) SysMetricSnapshot::query()->where('captured_at', '>=', $since)->count(),
                'incidents_total' => (int) SysIncident::query()->where('opened_at', '>=', $since)->count(),
                'cron_runs' => (int) SysCronRun::query()->where('started_at', '>=', $since)->count(),
            ],
        ];
    }

    /** Payload kecil untuk widget dashboard utama. */
    public function widget(): array
    {
        $nodes = SysNode::query()->active()->get();
        $open = SysIncident::query()->open()->select('severity')->get();

        return [
            'nodes_up' => $nodes->filter(fn ($n) => ! $n->isStale())->count(),
            'nodes_total' => $nodes->count(),
            'max_disk' => round((float) $nodes->max('disk_used_percent'), 1),
            'max_mem' => round((float) $nodes->max('mem_used_percent'), 1),
            'containers_running' => (int) $nodes->sum('containers_running'),
            'containers_total' => (int) $nodes->sum('containers_total'),
            'incidents_open' => $open->count(),
            'incidents_critical' => $open->where('severity', 'critical')->count(),
            'ai_down' => SysAiProvider::query()->whereIn('status', ['down', 'error', 'failed'])->count(),
            'ai_total' => SysAiProvider::query()->count(),
            'last_push' => $nodes->max('last_seen_at'),
            'updated_at' => now(),
        ];
    }

    protected function nodePayload(SysNode $node): array
    {
        return [
            'code' => $node->code,
            'name' => $node->name,
            'role' => $node->role,
            'status' => $node->isStale() ? 'stale' : $node->status,
            'disk_percent' => round((float) $node->disk_used_percent, 1),
            'mem_percent' => round((float) $node->mem_used_percent, 1),
            'cpu_percent' => round((float) $node->cpu_used_percent, 1),
            'load_1m' => round((float) $node->load_1m, 2),
            'containers' => [$node->containers_running, $node->containers_total],
            'last_seen_at' => $node->last_seen_at?->toIso8601String(),
            'last_seen_human' => $node->last_seen_at?->diffForHumans(),
        ];
    }

    protected function incidentPayload(SysIncident $incident): array
    {
        return [
            'id' => $incident->id,
            'fingerprint' => $incident->fingerprint,
            'severity' => $incident->severity,
            'kind' => $incident->kind,
            'title' => $incident->title,
            'status' => $incident->status,
            'occurrences' => $incident->occurrences,
            'node' => $incident->node?->code,
            'opened_at' => $incident->opened_at?->toIso8601String(),
            'age_minutes' => $incident->ageMinutes(),
        ];
    }

    protected function storagePayload(): array
    {
        $rows = collect($this->pruner->stats());

        return [
            'snapshots' => $rows['sys_metric_snapshots']['rows'] ?? 0,
            'cron_runs' => $rows['sys_cron_runs']['rows'] ?? 0,
            'audits' => $rows['sys_command_audits']['rows'] ?? 0,
            'incidents' => $rows['sys_incidents']['rows'] ?? 0,
            'retention_days' => (int) config('general.retention.metrics_days', 7),
            'oldest_snapshot' => $rows['sys_metric_snapshots']['oldest'] ?? null,
        ];
    }

    /** Deret metrik untuk grafik (1 query agregasi). */
    public function series(string $nodeCode, string $metric, int $hours = 24): array
    {
        $nodeId = SysNode::query()->where('code', $nodeCode)->value('id');

        if (! $nodeId) {
            return [];
        }

        return SysMetricSnapshot::hourlySeries((int) $nodeId, $metric, $hours);
    }

    /** Tren insiden per hari (7 hari) untuk UI. */
    public function incidentTrend(int $days = 7): array
    {
        return SysIncident::query()
            ->where('opened_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(opened_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($r) => ['day' => $r->day, 'total' => (int) $r->total])
            ->all();
    }
}
