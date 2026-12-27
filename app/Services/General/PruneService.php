<?php

namespace App\Services\General;

use App\Models\General\SysCommandAudit;
use App\Models\General\SysCronRun;
use App\Models\General\SysIncident;
use App\Models\General\SysMetricSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * Pembersihan storage bertahap (batch kecil, tanpa satu transaksi raksasa).
 */
class PruneService
{
    /** @return array<string,int> jumlah baris terhapus per tabel */
    public function run(?int $days = null): array
    {
        $retention = (array) config('general.retention');
        $batch = (int) ($retention['batch'] ?? 5000);
        $maxBatches = (int) ($retention['max_batches'] ?? 40);

        $result = [];

        $result['metric_snapshots'] = $this->purge(
            SysMetricSnapshot::query(),
            'captured_at',
            now()->subDays($days ?? (int) $retention['metrics_days']),
            $batch,
            $maxBatches
        );

        $result['cron_runs'] = $this->purge(
            SysCronRun::query(),
            'started_at',
            now()->subDays($days ?? (int) $retention['cron_days']),
            $batch,
            $maxBatches
        );

        $result['command_audits'] = $this->purge(
            SysCommandAudit::query(),
            'executed_at',
            now()->subDays((int) $retention['audit_days']),
            $batch,
            $maxBatches
        );

        $result['incidents'] = $this->purge(
            SysIncident::query()->whereNotNull('resolved_at'),
            'resolved_at',
            now()->subDays((int) $retention['resolved_incident_days']),
            $batch,
            $maxBatches
        );

        $result['total'] = array_sum($result);

        return $result;
    }

    /** Ringkasan ukuran tabel (untuk UI/CLI). */
    public function stats(): array
    {
        $tables = [
            'sys_metric_snapshots' => 'captured_at',
            'sys_cron_runs' => 'started_at',
            'sys_command_audits' => 'executed_at',
            'sys_incidents' => 'opened_at',
            'sys_nodes' => null,
            'sys_entities' => null,
            'sys_ai_providers' => null,
        ];

        $out = [];

        foreach ($tables as $table => $column) {
            $row = ['rows' => (int) DB::table($table)->count()];

            if ($column) {
                $row['oldest'] = DB::table($table)->min($column);
                $row['newest'] = DB::table($table)->max($column);
            }

            $out[$table] = $row;
        }

        return $out;
    }

    protected function purge($query, string $column, \DateTimeInterface $before, int $batch, int $maxBatches): int
    {
        $deleted = 0;

        for ($i = 0; $i < $maxBatches; $i++) {
            $count = (clone $query)
                ->where($column, '<', $before)
                ->orderBy($column)
                ->limit($batch)
                ->delete();

            $deleted += (int) $count;

            if ((int) $count < $batch) {
                break;
            }
        }

        return $deleted;
    }
}
