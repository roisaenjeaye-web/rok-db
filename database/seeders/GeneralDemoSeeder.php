<?php

namespace Database\Seeders;

use App\Models\General\SysAiProvider;
use App\Models\General\SysCronRun;
use App\Models\General\SysEntity;
use App\Models\General\SysIncident;
use App\Models\General\SysMetricSnapshot;
use App\Models\General\SysNode;
use App\Models\General\SysRank;
use Illuminate\Database\Seeder;

/**
 * Data demo untuk lab/preview UI. JANGAN dijalankan di produksi.
 */
class GeneralDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(GeneralSeeder::class);

        $web2 = SysNode::query()->where('code', 'web2')->firstOrFail();
        $critical = SysRank::query()->where('code', 'critical')->value('id');

        $web2->forceFill([
            'hostname' => 'vps-rois',
            'ip' => '10.0.0.2',
            'cpu_cores' => 8,
            'mem_total_mb' => 16384,
            'disk_total_gb' => 240,
            'disk_used_percent' => 83.4,
            'mem_used_percent' => 61.2,
            'cpu_used_percent' => 18.7,
            'load_1m' => 1.24,
            'containers_running' => 2,
            'containers_total' => 2,
            'status' => 'degraded',
            'last_seen_at' => now(),
        ])->save();

        /* 24 jam snapshot per jam (bukan 5 menit) supaya ringan. */
        $rows = [];

        for ($h = 23; $h >= 0; $h--) {
            $at = now()->subHours($h)->startOfHour()->format('Y-m-d H:i:s');
            $rows[] = ['node_id' => $web2->id, 'entity_id' => null, 'metric' => 'disk.root.percent', 'value' => 78 + ($h % 6), 'unit' => '%', 'captured_at' => $at];
            $rows[] = ['node_id' => $web2->id, 'entity_id' => null, 'metric' => 'mem.used.percent', 'value' => 55 + ($h % 9), 'unit' => '%', 'captured_at' => $at];
            $rows[] = ['node_id' => $web2->id, 'entity_id' => null, 'metric' => 'cpu.used.percent', 'value' => 12 + ($h % 15), 'unit' => '%', 'captured_at' => $at];
        }

        SysMetricSnapshot::insert($rows);

        SysIncident::updateOrCreate(
            ['fingerprint' => 'disk:/', 'open_key' => '1'],
            [
                'rank_id' => $critical,
                'node_id' => $web2->id,
                'severity' => 'critical',
                'kind' => 'disk_high',
                'title' => 'Disk / pada web2 terpakai 83.4%',
                'detail' => 'Ambang 80%. Node web2, mount /, terpakai 83.4% (240 GB total).',
                'status' => SysIncident::STATUS_OPEN,
                'occurrences' => 6,
                'opened_at' => now()->subHours(3),
                'last_seen_at' => now(),
            ]
        );

        $container = SysEntity::query()->where('type', 'container')->where('code', 'web2-rois-os')->first();

        SysIncident::updateOrCreate(
            ['fingerprint' => 'container:web2-rois-os', 'open_key' => '1'],
            [
                'rank_id' => SysRank::query()->where('code', 'high')->value('id'),
                'node_id' => $web2->id,
                'entity_id' => $container?->id,
                'severity' => 'high',
                'kind' => 'container_down',
                'title' => 'Container web2-rois-os restart 2x',
                'detail' => 'Status: restarting · node web2 · restarts 2',
                'status' => SysIncident::STATUS_ACK,
                'occurrences' => 2,
                'opened_at' => now()->subMinutes(48),
                'last_seen_at' => now()->subMinutes(12),
                'acked_at' => now()->subMinutes(20),
                'acked_by' => 'owner',
            ]
        );

        SysAiProvider::query()->where('code', '9router')->update([
            'status' => 'ok',
            'latency_ms' => 820,
            'quota_used' => 412,
            'quota_limit' => 1000,
            'tokens_in' => 128400,
            'tokens_out' => 51200,
            'cost_usd' => 0.42,
            'last_used_at' => now()->subMinutes(3),
        ]);

        SysAiProvider::query()->where('code', 'openrouter')->update([
            'status' => 'degraded',
            'latency_ms' => 2400,
            'quota_used' => 950,
            'quota_limit' => 1000,
            'last_used_at' => now()->subMinutes(40),
        ]);

        foreach (['general-push' => 'ok', 'backup-db' => 'failed'] as $job => $status) {
            SysCronRun::create([
                'node_id' => $web2->id,
                'job' => $job,
                'status' => $status,
                'exit_code' => $status === 'ok' ? 0 : 1,
                'duration_ms' => $status === 'ok' ? 940 : 120,
                'started_at' => now()->subMinutes(5),
                'finished_at' => now()->subMinutes(5)->addSeconds(1),
                'output' => $status === 'ok' ? 'pushed 42 snapshots' : 'mysqldump: access denied',
            ]);
        }
    }
}
