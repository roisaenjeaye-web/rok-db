<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SysIncident extends Model
{
    protected $table = 'sys_incidents';

    public const STATUS_OPEN = 'open';
    public const STATUS_ACK = 'ack';
    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'fingerprint', 'rank_id', 'node_id', 'entity_id', 'severity', 'kind',
        'title', 'detail', 'status', 'open_key', 'occurrences', 'opened_at',
        'last_seen_at', 'acked_at', 'resolved_at', 'acked_by', 'resolved_by',
        'resolution_note', 'notified_at', 'notify_count', 'meta',
    ];

    protected $casts = [
        'occurrences' => 'integer',
        'notify_count' => 'integer',
        'opened_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'acked_at' => 'datetime',
        'resolved_at' => 'datetime',
        'notified_at' => 'datetime',
        'meta' => 'array',
    ];

    public function rank(): BelongsTo
    {
        return $this->belongsTo(SysRank::class, 'rank_id');
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(SysNode::class, 'node_id');
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(SysEntity::class, 'entity_id');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('status', [self::STATUS_OPEN, self::STATUS_ACK]);
    }

    public function scopeUnresolved(Builder $q): Builder
    {
        return $q->whereNull('resolved_at');
    }

    public function scopeSeverity(Builder $q, string $severity): Builder
    {
        return $q->where('severity', $severity);
    }

    public function isOpen(): bool
    {
        return $this->status !== self::STATUS_RESOLVED;
    }

    public function ageMinutes(): int
    {
        return (int) $this->opened_at?->diffInMinutes(now());
    }

    public function severityColor(): string
    {
        return SysRank::colorOf($this->severity);
    }

    public function durationLabel(): string
    {
        $end = $this->resolved_at ?? now();
        $mins = (int) $this->opened_at?->diffInMinutes($end);

        if ($mins < 60) {
            return $mins.'m';
        }

        $hours = intdiv($mins, 60);

        return $hours < 24 ? $hours.'h '.($mins % 60).'m' : intdiv($hours, 24).'d '.($hours % 24).'h';
    }
}
