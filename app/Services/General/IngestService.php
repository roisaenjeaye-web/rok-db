<?php

namespace App\Services\General;

use App\Models\General\SysAiProvider;
use App\Models\General\SysCommandAudit;
use App\Models\General\SysCronRun;
use App\Models\General\SysEntity;
use App\Models\General\SysMetricSnapshot;
use App\Models\General\SysNode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Penerima data dari host (general-push.sh). Semua operasi batch & idempotent.
 * Storage: snapshot ditulis dengan insertOrIgnore + unique (node, metric, detik).
 */
class IngestService
{
    public function __construct(
        private IncidentService $incidents,
        private PruneService $pruner,
    ) {}

    /** @return array<string,mixed> */
    public function metrics(array $payload): array
    {
        $nodePayload = (array) ($payload['node'] ?? []);
        $code = (string) ($nodePayload['code'] ?? 'web2');

        $node = SysNode::firstOrCreate(
            ['code' => $code],
            [
                'name' => (string) ($nodePayload['name'] ?? $code),
                'role' => (string) ($nodePayload['role'] ?? 'web'),
            ]
        );

        $capturedAt = $this->timestamp($payload['captured_at'] ?? null);
        $thresholds = (array) config('general.thresholds');
        $rows = [];
        $raised = [];

        /* ---------- identitas node ---------- */
        $nodeUpdates = array_filter([
            'name' => $nodePayload['name'] ?? null,
            'hostname' => $nodePayload['hostname'] ?? null,
            'ip' => $nodePayload['ip'] ?? null,
            'role' => $nodePayload['role'] ?? null,
            'os' => $nodePayload['os'] ?? null,
            'cpu_cores' => isset($nodePayload['cpu_cores']) ? (int) $nodePayload['cpu_cores'] : null,
            'mem_total_mb' => isset($nodePayload['mem_total_mb']) ? (int) $nodePayload['mem_total_mb'] : null,
            'disk_total_gb' => isset($nodePayload['disk_total_gb']) ? (int) $nodePayload['disk_total_gb'] : null,
        ], fn ($v) => $v !== null);

        /* ---------- disk ---------- */
        $disks = (array) ($payload['disk'] ?? []);
        $worstDisk = 0.0;
        $worstMount = '/';

        foreach ($disks as $disk) {
            $mount = (string) ($disk['mount'] ?? '/');
            $used = round((float) ($disk['used_percent'] ?? 0), 2);
            $key = 'disk.'.($mount === '/' ? 'root' : $this->slug($mount)).'.percent';

            $rows[] = $this->row($node->id, null, $key, $used, '%', $capturedAt);

            if ($used > $worstDisk) {
                $worstDisk = $used;
                $worstMount = $mount;
            }

            if ($used >= (float) $thresholds['disk_percent']) {
                $raised[] = $this->incidents->raise([
                    'fingerprint' => 'disk:'.$mount,
                    'kind' => 'disk_high',
                    'severity' => (string) config('general.severity.disk_high', 'critical'),
                    'title' => "Disk {$mount} pada {$code} terpakai {$used}%",
                    'detail' => sprintf(
                        'Ambang %s%%. Node %s, mount %s, terpakai %s%% (%s GB total).',
                        $thresholds['disk_percent'], $code, $mount, $used, $disk['total_gb'] ?? '?'
                    ),
                    'node_id' => $node->id,
                    'meta' => ['mount' => $mount, 'used_percent' => $used],
                ]);
            } elseif ($used <= (float) $thresholds['disk_recover_percent']) {
                $this->incidents->resolve('disk:'.$mount, "Disk {$mount} kembali ke {$used}%");
            }
        }

        /* ---------- memory & cpu ---------- */
        if (isset($payload['mem']['used_percent'])) {
            $mem = round((float) $payload['mem']['used_percent'], 2);
            $rows[] = $this->row($node->id, null, 'mem.used.percent', $mem, '%', $capturedAt);
            $nodeUpdates['mem_used_percent'] = $mem;

            if ($mem >= (float) $thresholds['mem_percent']) {
                $raised[] = $this->incidents->raise([
                    'fingerprint' => 'mem:'.$code,
                    'kind' => 'mem_high',
                    'severity' => (string) config('general.severity.mem_high', 'medium'),
                    'title' => "Memory {$code} terpakai {$mem}%",
                    'detail' => "Ambang {$thresholds['mem_percent']}%. Node {$code}.",
                    'node_id' => $node->id,
                ]);
            } elseif ($mem <= (float) $thresholds['mem_recover_percent']) {
                $this->incidents->resolve('mem:'.$code, "Memory kembali ke {$mem}%");
            }
        }

        if (isset($payload['cpu']['used_percent'])) {
            $cpu = round((float) $payload['cpu']['used_percent'], 2);
            $rows[] = $this->row($node->id, null, 'cpu.used.percent', $cpu, '%', $capturedAt);
            $nodeUpdates['cpu_used_percent'] = $cpu;
        }

        if (isset($payload['cpu']['load_1m'])) {
            $load = round((float) $payload['cpu']['load_1m'], 2);
            $rows[] = $this->row($node->id, null, 'cpu.load1', $load, '', $capturedAt);
            $nodeUpdates['load_1m'] = $load;

            $cores = max(1, (int) ($nodeUpdates['cpu_cores'] ?? $node->cpu_cores ?: 1));

            if ($load / $cores >= (float) $thresholds['load_per_core']) {
                $raised[] = $this->incidents->raise([
                    'fingerprint' => 'load:'.$code,
                    'kind' => 'mem_high',
                    'severity' => 'medium',
                    'title' => "Load {$code} tinggi ({$load} / {$cores} core)",
                    'detail' => "load1={$load}, core={$cores}, ambang {$thresholds['load_per_core']} per core.",
                    'node_id' => $node->id,
                ]);
            } elseif ($load / $cores < (float) $thresholds['load_per_core'] * 0.8) {
                $this->incidents->resolve('load:'.$code, "Load normal ({$load})");
            }
        }

        /* ---------- containers ---------- */
        $containers = (array) ($payload['containers'] ?? []);
        $running = 0;

        foreach ($containers as $container) {
            $name = (string) ($container['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $status = strtolower((string) ($container['status'] ?? 'unknown'));
            $isUp = in_array($status, ['running', 'up', 'healthy'], true);
            $running += $isUp ? 1 : 0;

            $entity = $this->entity($node->id, 'container', $name, $container['image'] ?? null);

            if (isset($container['cpu'])) {
                $rows[] = $this->row($node->id, $entity->id, 'container.'.$this->slug($name).'.cpu', (float) $container['cpu'], '%', $capturedAt);
            }

            if (isset($container['mem_mb'])) {
                $rows[] = $this->row($node->id, $entity->id, 'container.'.$this->slug($name).'.mem', (float) $container['mem_mb'], 'MB', $capturedAt);
            }

            if (! $isUp && (bool) ($thresholds['container_down'] ?? true)) {
                $raised[] = $this->incidents->raise([
                    'fingerprint' => 'container:'.$name,
                    'kind' => 'container_down',
                    'severity' => (string) config('general.severity.container_down', 'critical'),
                    'title' => "Container {$name} tidak berjalan ({$status})",
                    'detail' => 'Status: '.$status.' · node '.$code
                        .(isset($container['restarts']) ? ' · restarts '.$container['restarts'] : ''),
                    'node_id' => $node->id,
                    'entity_id' => $entity->id,
                    'meta' => ['status' => $status, 'image' => $container['image'] ?? null],
                ]);
            } elseif ($isUp) {
                $this->incidents->resolve('container:'.$name, 'Container kembali running');
            }

            $entity->forceFill([
                'last_status' => $isUp ? 'up' : 'down',
                'last_checked_at' => $capturedAt,
                'last_message' => $status,
            ])->save();
        }

        /* ---------- services (systemd/unit) ---------- */
        foreach ((array) ($payload['services'] ?? []) as $service) {
            $name = (string) ($service['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $status = strtolower((string) ($service['status'] ?? 'unknown'));
            $isUp = in_array($status, ['active', 'running', 'up'], true);
            $entity = $this->entity($node->id, 'service', $name);

            if (! $isUp) {
                $raised[] = $this->incidents->raise([
                    'fingerprint' => 'service:'.$name,
                    'kind' => 'service_down',
                    'severity' => (string) config('general.severity.service_down', 'high'),
                    'title' => "Service {$name} tidak aktif ({$status})",
                    'detail' => 'Status: '.$status.' · node '.$code,
                    'node_id' => $node->id,
                    'entity_id' => $entity->id,
                ]);
            } else {
                $this->incidents->resolve('service:'.$name, 'Service aktif kembali');
            }

            $entity->forceFill([
                'last_status' => $isUp ? 'up' : 'down',
                'last_checked_at' => $capturedAt,
                'last_message' => $status,
            ])->save();
        }

        /* ---------- metrik kustom bebas ---------- */
        foreach ((array) ($payload['metrics'] ?? []) as $metric) {
            $key = (string) ($metric['key'] ?? '');
            if ($key === '') {
                continue;
            }

            $entityId = null;

            if (filled($metric['entity'] ?? null)) {
                $entityId = $this->entity(
                    $node->id,
                    (string) ($metric['entity_type'] ?? 'container'),
                    (string) $metric['entity']
                )->id;
            }

            $rows[] = $this->row($node->id, $entityId, mb_substr($key, 0, 48), (float) ($metric['value'] ?? 0), (string) ($metric['unit'] ?? ''), $capturedAt);
        }

        /* ---------- tulis snapshot (dedupe) ---------- */
        $inserted = $this->insertRows($rows);

        $nodeUpdates['containers_running'] = $running;
        $nodeUpdates['containers_total'] = count($containers);
        $nodeUpdates['disk_used_percent'] = $worstDisk;
        $nodeUpdates['last_seen_at'] = now();
        $nodeUpdates['status'] = $this->nodeStatus($raised, $nodeUpdates);

        $node->forceFill($nodeUpdates)->save();

        /* node kembali online -> tutup insiden node_down */
        $this->incidents->resolve('node:'.$code, 'Node melapor kembali');

        $pruned = $this->opportunisticPrune();

        return [
            'node' => $node->code,
            'snapshots_received' => count($rows),
            'snapshots_inserted' => $inserted,
            'pruned' => $pruned['total'] ?? 0,
            'containers_running' => $running,
            'containers_total' => count($containers),
            'incidents' => array_map(fn ($i) => [
                'id' => $i['incident']->id,
                'fingerprint' => $i['incident']->fingerprint,
                'severity' => $i['incident']->severity,
                'created' => $i['created'],
            ], $raised),
        ];
    }

    /** @return array<string,mixed> */
    public function ai(array $payload): array
    {
        $thresholds = (array) config('general.thresholds');
        $touched = [];
        $raised = [];

        foreach ((array) ($payload['providers'] ?? []) as $provider) {
            $code = (string) ($provider['code'] ?? '');
            if ($code === '') {
                continue;
            }

            $status = strtolower((string) ($provider['status'] ?? 'unknown'));

            $model = SysAiProvider::firstOrCreate(
                ['code' => $code],
                ['name' => (string) ($provider['name'] ?? $code), 'driver' => (string) ($provider['driver'] ?? 'http')]
            );

            $model->forceFill(array_filter([
                'name' => $provider['name'] ?? null,
                'driver' => $provider['driver'] ?? null,
                'model' => $provider['model'] ?? null,
                'endpoint' => $provider['endpoint'] ?? null,
                'latency_ms' => isset($provider['latency_ms']) ? (int) $provider['latency_ms'] : null,
                'tokens_in' => isset($provider['tokens_in']) ? (int) $provider['tokens_in'] : null,
                'tokens_out' => isset($provider['tokens_out']) ? (int) $provider['tokens_out'] : null,
                'cost_usd' => isset($provider['cost_usd']) ? (float) $provider['cost_usd'] : null,
                'quota_used' => isset($provider['quota_used']) ? (float) $provider['quota_used'] : null,
                'quota_limit' => isset($provider['quota_limit']) ? (float) $provider['quota_limit'] : null,
                'last_error' => $provider['last_error'] ?? null,
            ], fn ($v) => $v !== null));

            $model->status = $status ?: 'unknown';
            $model->last_used_at = now();
            $model->save();

            /* snapshot ringan: latency saja (kuota sudah ada di kolom) */
            $this->insertRows([
                $this->row(null, null, 'ai.'.$this->slug($code).'.latency_ms', (float) $model->latency_ms, 'ms', now()->startOfSecond()),
            ]);

            $touched[] = $model->code;

            if (in_array($status, ['down', 'error', 'failed'], true)) {
                $raised[] = $this->incidents->raise([
                    'fingerprint' => 'ai:'.$code,
                    'kind' => 'ai_error',
                    'severity' => (string) config('general.severity.ai_error', 'high'),
                    'title' => "Provider AI {$code} bermasalah ({$status})",
                    'detail' => (string) ($provider['last_error'] ?? 'status '.$status),
                    'meta' => ['status' => $status],
                ]);
            } elseif ($status === 'ok' || $status === 'degraded') {
                $this->incidents->resolve('ai:'.$code, 'Provider kembali '.$status);
            }

            $quota = $model->quotaPercent();

            if ($quota >= (float) $thresholds['ai_quota_percent'] && $model->quota_limit > 0) {
                $raised[] = $this->incidents->raise([
                    'fingerprint' => 'ai_quota:'.$code,
                    'kind' => 'ai_quota',
                    'severity' => (string) config('general.severity.ai_quota', 'medium'),
                    'title' => "Kuota AI {$code} terpakai {$quota}%",
                    'detail' => "quota_used={$model->quota_used} / limit={$model->quota_limit}",
                ]);
            } elseif ($quota < (float) $thresholds['ai_quota_percent'] - 5) {
                $this->incidents->resolve('ai_quota:'.$code, 'Kuota kembali normal ('.$quota.'%)');
            }
        }

        $this->opportunisticPrune();

        return ['providers' => $touched, 'incidents' => count($raised)];
    }

    /** @return array<string,mixed> */
    public function cron(array $payload): array
    {
        $job = (string) ($payload['job'] ?? '');
        if ($job === '') {
            return ['ok' => false, 'message' => 'job wajib diisi'];
        }

        $nodeId = null;

        if (filled($payload['node'] ?? null)) {
            $nodeId = SysNode::firstOrCreate(
                ['code' => (string) $payload['node']],
                ['name' => (string) $payload['node']]
            )->id;
        }

        $status = strtolower((string) ($payload['status'] ?? 'ok'));
        $exitCode = (int) ($payload['exit_code'] ?? ($status === 'ok' ? 0 : 1));
        $startedAt = $this->timestamp($payload['started_at'] ?? null);
        $finishedAt = $this->timestamp($payload['finished_at'] ?? null) ?? $startedAt;

        $run = SysCronRun::create([
            'node_id' => $nodeId,
            'job' => mb_substr($job, 0, 96),
            'status' => $status === 'ok' ? 'ok' : ($status === 'running' ? 'running' : 'failed'),
            'exit_code' => max(0, $exitCode),
            'duration_ms' => (int) ($payload['duration_ms'] ?? 0),
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'output' => isset($payload['output']) ? mb_substr((string) $payload['output'], 0, 2000) : null,
            'meta' => isset($payload['meta']) && is_array($payload['meta']) ? $payload['meta'] : null,
        ]);

        $failed = $run->status === 'failed';

        if ($failed) {
            $this->incidents->raise([
                'fingerprint' => 'cron:'.$job,
                'kind' => 'cron_failed',
                'severity' => (string) config('general.severity.cron_failed', 'high'),
                'title' => "Cron {$job} gagal (exit {$exitCode})",
                'detail' => mb_substr((string) ($run->output ?: 'exit code '.$exitCode), 0, 800),
                'node_id' => $nodeId,
                'meta' => ['job' => $job, 'exit_code' => $exitCode],
            ]);
        } else {
            $this->incidents->resolve('cron:'.$job, 'Cron sukses kembali');
        }

        $this->opportunisticPrune();

        return ['id' => $run->id, 'job' => $run->job, 'status' => $run->status];
    }

    /** @return array<string,mixed> */
    public function audit(array $payload): array
    {
        $command = (string) ($payload['command'] ?? '');
        if ($command === '') {
            return ['ok' => false, 'message' => 'command wajib diisi'];
        }

        $audit = SysCommandAudit::create([
            'actor' => mb_substr((string) ($payload['actor'] ?? 'system'), 0, 96),
            'channel' => mb_substr((string) ($payload['channel'] ?? 'cli'), 0, 24),
            'command' => mb_substr($command, 0, 160),
            'args' => SysCommandAudit::redact(isset($payload['args']) ? mb_substr((string) $payload['args'], 0, 2000) : null),
            'exit_code' => (int) ($payload['exit_code'] ?? 0),
            'duration_ms' => (int) ($payload['duration_ms'] ?? 0),
            'ip' => isset($payload['ip']) ? mb_substr((string) $payload['ip'], 0, 45) : null,
            'output_excerpt' => isset($payload['output']) ? mb_substr((string) $payload['output'], 0, 1000) : null,
            'executed_at' => $this->timestamp($payload['executed_at'] ?? null),
            'meta' => isset($payload['meta']) && is_array($payload['meta']) ? $payload['meta'] : null,
        ]);

        return ['id' => $audit->id];
    }

    /* ------------------------------------------------------------------ */

    protected function row(?int $nodeId, ?int $entityId, string $metric, float $value, string $unit, Carbon $at): array
    {
        return [
            'node_id' => $nodeId,
            'entity_id' => $entityId,
            'metric' => mb_substr($metric, 0, 48),
            'value' => round($value, 3),
            'unit' => mb_substr($unit, 0, 12),
            'captured_at' => $at->format('Y-m-d H:i:s'),
        ];
    }

    protected function insertRows(array $rows): int
    {
        $inserted = 0;

        /* Dedupe di memori: unique index tidak menahan NULL node_id (mis. snapshot AI). */
        $unique = [];

        foreach ($rows as $row) {
            $key = ($row['node_id'] ?? 'null').'|'.($row['entity_id'] ?? 'null').'|'.$row['metric'].'|'.$row['captured_at'];
            $unique[$key] = $row;
        }

        $rows = array_values($unique);

        foreach (array_chunk($rows, 200) as $chunk) {
            $inserted += (int) DB::table('sys_metric_snapshots')->insertOrIgnore($chunk);
        }

        return $inserted;
    }

    protected function entity(int $nodeId, string $type, string $code, ?string $name = null): SysEntity
    {
        static $memo = [];

        $key = $type.'|'.$code;

        if (isset($memo[$key])) {
            return $memo[$key];
        }

        $entity = SysEntity::firstOrCreate(
            ['type' => $type, 'code' => mb_substr($code, 0, 96)],
            [
                'node_id' => $nodeId,
                'name' => mb_substr($name ?? $code, 0, 128),
                'rank_id' => DB::table('sys_ranks')->where('code', 'critical')->value('id'),
            ]
        );

        if ($entity->node_id === null) {
            $entity->forceFill(['node_id' => $nodeId])->save();
        }

        return $memo[$key] = $entity;
    }

    protected function nodeStatus(array $raised, array $updates): string
    {
        foreach ($raised as $item) {
            if (in_array($item['incident']->severity, ['critical'], true)) {
                return 'degraded';
            }
        }

        return 'up';
    }

    protected function timestamp(mixed $value): \Carbon\CarbonInterface
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->startOfSecond();
        }

        if (is_string($value) && $value !== '') {
            try {
                return Carbon::parse($value)->startOfSecond();
            } catch (\Throwable) {
                // fallthrough
            }
        }

        if (is_numeric($value)) {
            return Carbon::createFromTimestamp((int) $value)->startOfSecond();
        }

        return now()->startOfSecond();
    }

    protected function slug(string $value): string
    {
        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($value)) ?? '';

        return trim(mb_substr($slug, 0, 28), '-') ?: 'x';
    }

    /** Prune maksimal sekali per `prune_interval_minutes` (lock lintas proses). */
    protected function opportunisticPrune(): array
    {
        $minutes = (int) config('general.prune_interval_minutes', 60);

        try {
            $key = 'general:prune:last';

            if (cache()->get($key) && cache()->get($key) > now()->subMinutes($minutes)->timestamp) {
                return [];
            }

            $lock = cache()->lock('general:prune:lock', 120);

            if (! $lock->get()) {
                return [];
            }

            try {
                $result = $this->pruner->run();
                cache()->put($key, now()->timestamp, now()->addDay());

                Log::info('[general] opportunistic prune', $result);

                return $result;
            } finally {
                $lock->release();
            }
        } catch (\Throwable $e) {
            Log::warning('[general] prune skipped', ['error' => $e->getMessage()]);
        }

        return [];
    }
}
