<?php

namespace App\Models;

use App\Services\OperatorRecapService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $worker_name
 * @property int $kd_number
 * @property int $daily_target
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class OperatorKdTarget extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'worker_name',
        'kd_number',
        'daily_target',
    ];

    protected $casts = [
        'kd_number' => 'integer',
        'daily_target' => 'integer',
    ];

    protected static function booted(): void
    {
        $flush = function () {
            OperatorRecapService::clearCache();
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
