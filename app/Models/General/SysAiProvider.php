<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SysAiProvider extends Model
{
    protected $table = 'sys_ai_providers';

    protected $fillable = [
        'code', 'name', 'driver', 'model', 'endpoint', 'status', 'latency_ms',
        'tokens_in', 'tokens_out', 'cost_usd', 'quota_used', 'quota_limit',
        'error_count', 'last_used_at', 'last_error', 'meta',
    ];

    protected $casts = [
        'latency_ms' => 'integer',
        'tokens_in' => 'integer',
        'tokens_out' => 'integer',
        'error_count' => 'integer',
        'cost_usd' => 'float',
        'quota_used' => 'float',
        'quota_limit' => 'float',
        'last_used_at' => 'datetime',
        'meta' => 'array',
    ];

    public function snapshots(): HasMany
    {
        return $this->hasMany(SysMetricSnapshot::class, 'entity_id');
    }

    public function scopeHealthy(Builder $q): Builder
    {
        return $q->where('status', 'ok');
    }

    public function quotaPercent(): float
    {
        if ($this->quota_limit <= 0) {
            return 0.0;
        }

        return round(min(100, ($this->quota_used / $this->quota_limit) * 100), 1);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'ok' => 'green',
            'degraded' => 'amber',
            'down' => 'red',
            default => 'gray',
        };
    }
}
