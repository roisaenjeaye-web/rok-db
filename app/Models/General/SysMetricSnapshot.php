<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class SysMetricSnapshot extends Model
{
    protected $table = 'sys_metric_snapshots';

    /** Tabel append-only: tanpa updated_at. */
    public $timestamps = false;

    protected $fillable = ['node_id', 'entity_id', 'metric', 'value', 'unit', 'captured_at'];

    protected $casts = [
        'value' => 'float',
        'captured_at' => 'datetime',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(SysNode::class, 'node_id');
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(SysEntity::class, 'entity_id');
    }

    public function scopeSince(Builder $q, \DateTimeInterface $since): Builder
    {
        return $q->where('captured_at', '>=', $since);
    }

    public function scopeForMetric(Builder $q, string $metric): Builder
    {
        return $q->where('metric', $metric);
    }

    /** Rata-rata per jam untuk grafik ringan (1 query, bukan N). */
    public static function hourlySeries(int $nodeId, string $metric, int $hours = 24): array
    {
        return static::query()
            ->where('node_id', $nodeId)
            ->where('metric', $metric)
            ->where('captured_at', '>=', now()->subHours($hours))
            ->selectRaw(static::bucketExpression().' as bucket, AVG(value) as avg_value')
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->limit($hours)
            ->get()
            ->map(fn ($r) => ['at' => $r->bucket, 'value' => round((float) $r->avg_value, 2)])
            ->all();
    }

    /**
     * Ekspresi pengelompokan per jam yang portabel.
     * TiDB/MySQL memakai DATE_FORMAT; sqlite & pgsql dipetakan agar test/instalasi lokal tetap jalan.
     */
    public static function bucketExpression(string $column = 'captured_at'): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m-%d %H:00', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM-DD HH24:00')",
            default => "DATE_FORMAT({$column}, '%Y-%m-%d %H:00')",
        };
    }
}
