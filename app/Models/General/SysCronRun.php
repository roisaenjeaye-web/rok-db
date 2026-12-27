<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SysCronRun extends Model
{
    protected $table = 'sys_cron_runs';

    protected $fillable = [
        'node_id', 'job', 'status', 'exit_code', 'duration_ms',
        'started_at', 'finished_at', 'output', 'meta',
    ];

    protected $casts = [
        'exit_code' => 'integer',
        'duration_ms' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'meta' => 'array',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(SysNode::class, 'node_id');
    }

    public function scopeFailed(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where('status', 'failed')->orWhere('exit_code', '!=', 0));
    }

    /** Ringkasan kesehatan per job: run terakhir + jumlah gagal 24 jam. */
    public static function healthSummary(int $hours = 24): array
    {
        $since = now()->subHours($hours);

        $last = static::query()
            ->where('started_at', '>=', $since)
            ->orderByDesc('started_at')
            ->limit(500)
            ->get()
            ->groupBy('job');

        $failures = static::query()
            ->where('started_at', '>=', $since)
            ->where(fn ($w) => $w->where('status', 'failed')->orWhere('exit_code', '!=', 0))
            ->selectRaw('job, COUNT(*) as total')
            ->groupBy('job')
            ->pluck('total', 'job');

        return $last->map(fn ($runs, $job) => [
            'job' => $job,
            'status' => $runs->first()->status,
            'last_run' => $runs->first()->started_at,
            'duration_ms' => (int) $runs->first()->duration_ms,
            'failures' => (int) ($failures[$job] ?? 0),
            'runs' => $runs->count(),
        ])->sortBy('job')->values()->all();
    }
}
