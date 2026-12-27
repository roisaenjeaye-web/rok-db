<?php

namespace App\Console\Commands;

use App\Models\General\SysAiProvider;
use App\Models\General\SysIncident;
use App\Models\General\SysNode;
use App\Services\General\PruneService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Ringkasan status untuk manusia & untuk `rois-hub general`.
 * --json dipakai rois-hub; default tabel cantik.
 */
class GeneralStatusCommand extends Command
{
    protected $signature = 'general:status {--json} {--days=7}';

    protected $description = 'Status ringkas modul General (node, insiden, AI, storage)';

    public function handle(PruneService $pruner): int
    {
        $days = max(1, min(30, (int) $this->option('days')));

        $nodes = SysNode::query()->where('is_active', true)->orderBy('code')->get();
        $open = SysIncident::query()->open()->orderByDesc('opened_at')->get();
        $providers = SysAiProvider::query()->orderBy('code')->get();
        $stats = $pruner->stats();

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'window_days' => $days,
            'nodes' => $nodes->map(fn (SysNode $n) => [
                'code' => $n->code,
                'status' => $n->isStale() ? 'stale' : $n->status,
                'disk' => round((float) $n->disk_used_percent, 1),
                'mem' => round((float) $n->mem_used_percent, 1),
                'cpu' => round((float) $n->cpu_used_percent, 1),
                'containers' => $n->containers_running.'/'.$n->containers_total,
                'last_seen' => $n->last_seen_at?->toIso8601String(),
            ])->all(),
            'incidents' => [
                'open' => $open->count(),
                'critical' => $open->where('severity', 'critical')->count(),
                'items' => $open->take(10)->map(fn (SysIncident $i) => [
                    'fingerprint' => $i->fingerprint,
                    'severity' => $i->severity,
                    'status' => $i->status,
                    'title' => $i->title,
                    'age_minutes' => $i->ageMinutes(),
                    'occurrences' => $i->occurrences,
                ])->all(),
            ],
            'ai' => $providers->map(fn (SysAiProvider $p) => [
                'code' => $p->code,
                'status' => $p->status,
                'latency_ms' => $p->latency_ms,
                'quota_percent' => $p->quotaPercent(),
            ])->all(),
            'storage' => $stats,
            'db' => DB::connection()->getDatabaseName(),
        ];

        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->info('Rois General — '.now()->format('Y-m-d H:i'));

        $this->table(
            ['Node', 'Status', 'Disk %', 'Mem %', 'CPU %', 'Container', 'Terakhir'],
            $nodes->map(fn (SysNode $n) => [
                $n->code,
                $n->isStale() ? 'STALE' : $n->status,
                round((float) $n->disk_used_percent, 1),
                round((float) $n->mem_used_percent, 1),
                round((float) $n->cpu_used_percent, 1),
                $n->containers_running.'/'.$n->containers_total,
                $n->last_seen_at?->diffForHumans() ?? 'belum pernah',
            ])->all()
        );

        $this->line('Insiden terbuka: '.$open->count().' (critical: '.$open->where('severity', 'critical')->count().')');

        foreach ($open->take(10) as $incident) {
            $this->line(sprintf('  [%s/%s] %s — %dm, %dx', $incident->severity, $incident->status, $incident->title, $incident->ageMinutes(), $incident->occurrences));
        }

        $this->line('AI: '.($providers->map(fn ($p) => $p->code.'='.$p->status.'/'.$p->quotaPercent().'%')->implode(', ') ?: '-'));

        $rows = collect($stats)->map(fn ($row, $table) => [$table, $row['rows'], $row['oldest'] ?? '-'])->values()->all();
        $this->table(['Tabel', 'Baris', 'Tertua'], $rows);

        return self::SUCCESS;
    }
}
