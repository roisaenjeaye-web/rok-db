<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SysEntity extends Model
{
    protected $table = 'sys_entities';

    protected $fillable = [
        'node_id', 'rank_id', 'code', 'name', 'type', 'endpoint',
        'check_interval_s', 'last_status', 'last_message', 'last_checked_at',
        'is_active', 'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'check_interval_s' => 'integer',
        'last_checked_at' => 'datetime',
        'meta' => 'array',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(SysNode::class, 'node_id');
    }

    public function rank(): BelongsTo
    {
        return $this->belongsTo(SysRank::class, 'rank_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(SysIncident::class, 'entity_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function fingerprint(): string
    {
        return $this->type.':'.$this->code;
    }

    public function statusColor(): string
    {
        return match ($this->last_status) {
            'up' => 'green',
            'degraded' => 'amber',
            'down' => 'red',
            default => 'gray',
        };
    }
}
