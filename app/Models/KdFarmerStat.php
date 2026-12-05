<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $kd_number
 * @property string $worker_name
 * @property int $farm_count
 * @property CarbonInterface|null $last_farmed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class KdFarmerStat extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $table = 'kd_farmer_stats';

    protected $fillable = [
        'kd_number',
        'worker_name',
        'farm_count',
        'last_farmed_at',
    ];

    protected $casts = [
        'last_farmed_at' => 'datetime',
        'farm_count' => 'integer',
        'kd_number' => 'integer',
    ];

    // Helper: admin tidak pernah dihitung macul (pakai cache 1 query per-request)
    protected static function isAdminName(string $workerName): bool
    {
        static $cache = [];
        if (array_key_exists($workerName, $cache)) {
            return $cache[$workerName];
        }

        try {
            $cache[$workerName] = User::where('name', $workerName)
                ->where('is_admin', true)
                ->exists();
        } catch (\Throwable $e) {
            $cache[$workerName] = false;
        }

        return $cache[$workerName];
    }

    // Helper untuk menambah log farm untuk worker dan KD tertentu (Admin diabaikan)
    public static function incrementCount(int $kdNumber, string $workerName, int $by = 1): ?self
    {
        // Admin tidak dihitung macul
        if (self::isAdminName($workerName)) {
            return null;
        }

        $stat = self::firstOrCreate(
            ['kd_number' => $kdNumber, 'worker_name' => $workerName],
            ['farm_count' => 0]
        );

        // Atomic update: aman walau 2 operator klik bersamaan (hasil tidak bisa "hilang")
        $delta = max(0, $by);
        if ($delta > 0) {
            $stat->newQuery()
                ->whereKey($stat->getKey())
                ->increment('farm_count', $delta, [
                    'last_farmed_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        return $stat->refresh();
    }

    // Helper untuk mengurangi log farm (tidak boleh minus dari 0)
    public static function decrementCount(int $kdNumber, string $workerName, int $by = 1): ?self
    {
        if (self::isAdminName($workerName)) {
            return null;
        }

        $stat = self::firstOrCreate(
            ['kd_number' => $kdNumber, 'worker_name' => $workerName],
            ['farm_count' => 0]
        );

        $delta = max(0, $by);
        if ($delta > 0) {
            DB::update(
                'UPDATE kd_farmer_stats SET farm_count = CASE WHEN farm_count - ? < 0 THEN 0 ELSE farm_count - ? END, updated_at = ? WHERE id = ?',
                [$delta, $delta, now(), $stat->getKey()]
            );
        }

        return $stat->refresh();
    }

    // Helper untuk mereset log farm ke 0 atau angka tertentu
    public static function setCount(int $kdNumber, string $workerName, int $count = 0): ?self
    {
        if (self::isAdminName($workerName)) {
            return null;
        }

        $stat = self::firstOrCreate(
            ['kd_number' => $kdNumber, 'worker_name' => $workerName],
            ['farm_count' => 0]
        );

        $stat->farm_count = max(0, $count);
        $stat->save();

        return $stat;
    }
}
