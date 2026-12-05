<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OperatorKdTarget extends Model
{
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
            \App\Services\OperatorRecapService::clearCache();
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
