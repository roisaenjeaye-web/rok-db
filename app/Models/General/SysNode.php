<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SysNode extends Model
{
    protected $table = 'sys_nodes';

    protected $fillable = [
        'code', 'name', 'hostname', 'ip', 'role', 'os', 'cpu_cores',
        'mem_total_mb', 'disk_total_gb', 'disk_used_percent', 'mem_used_percent',
        'cpu_used_percent', 'load_1m', 'containers_running', 'containers_total',
        'status', 'is_active', 'last_seen_at', 'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'cpu_cores' => 'integer',
        'mem_total_mb' => 'integer',
        'disk_total_gb' => 'integer',
        'disk_used_percent' => 'float',
        'mem_used_percent' => 'float',
        'cpu_used_percent' => 'float',
        'load_1m' => 'float',
        'containers_running' => 'integer',
        'containers_total' => 'integer',
        'last_seen_at' => 'datetime',
        'meta' => 'array',
    ];

    public function entities(): HasMany
    {
        return $this->hasMany(SysEntity::class, 'node_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(SysMetricSnapshot::class, 'node_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(SysIncident::class, 'node_id');
    }

    public function cronRuns(): HasMany
    {
        return $this->hasMany(SysCronRun::class, 'node_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeStale(Builder $q, int $minutes = 15): Builder
    {
        return $q->where(fn ($w) => $w->whereNull('last_seen_at')
            ->orWhere('last_seen_at', '<', now()->subMinutes($minutes)));
    }

    public function isStale(?int $minutes = null): bool
    {
        $minutes ??= (int) config('general.thresholds.node_stale_minutes', 15);

        return $this->last_seen_at === null || $this->last_seen_at->lt(now()->subMinutes($minutes));
    }

    public function statusColor(): string
    {
        return match (true) {
            $this->isStale() => 'gray',
            $this->status === 'down' => 'red',
            $this->status === 'degraded' => 'amber',
            $this->status === 'up' => 'green',
            default => 'gray',
        };
    }

    /** Nilai metrik terbaru dari snapshot (fallback ke kolom cache). */
    public function latestMetric(string $metric, mixed $default = null): mixed
    {
        $row = $this->snapshots()->where('metric', $metric)->latest('captured_at')->first();

        return $row?->value ?? $default;
    }
}
