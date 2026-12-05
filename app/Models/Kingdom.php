<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $kd_number
 * @property float|string $food
 * @property float|string $wood
 * @property float|string $stone
 * @property float|string $gold
 * @property float $cooldown_hours
 * @property int|null $daily_target
 * @property int|null $weekly_target
 * @property int|null $monthly_target
 * @property CarbonInterface|null $last_notified_at
 * @property CarbonInterface|null $replied_at
 * @property string|null $replied_by
 * @property CarbonInterface|null $ready_since
 * @property int $reminder_count
 * @property string|null $locked_by
 * @property CarbonInterface|null $locked_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class Kingdom extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'kd_number',
        'cooldown_hours',
        'daily_target',
        'weekly_target',
        'monthly_target',
        'last_notified_at',
        'replied_at',
        'replied_by',
        'ready_since',
        'reminder_count',
        'food',
        'wood',
        'stone',
        'gold',
        'locked_by',
        'locked_at',
    ];

    protected $casts = [
        'cooldown_hours' => 'float',
        'daily_target' => 'integer',
        'weekly_target' => 'integer',
        'monthly_target' => 'integer',
        'last_notified_at' => 'datetime',
        'replied_at' => 'datetime',
        'ready_since' => 'datetime',
        'reminder_count' => 'integer',
        'locked_at' => 'datetime',
    ];

    /**
     * Cek apakah KD sedang dikunci oleh operator (masa berlaku 30 menit)
     */
    public function isLocked(): bool
    {
        if (empty($this->locked_by) || ! $this->locked_at) {
            return false;
        }

        // Kunci otomatis kedaluwarsa setelah 30 menit
        return $this->locked_at->greaterThan(now()->subMinutes(30));
    }

    /**
     * Ambil nama operator yang mengunci jika masih aktif
     */
    public function getActiveLockHolder(): ?string
    {
        return $this->isLocked() ? $this->locked_by : null;
    }

    /**
     * Sisa menit lock aktif
     */
    public function getLockMinutesLeft(): int
    {
        if (! $this->isLocked() || ! $this->locked_at) {
            return 0;
        }

        $expiresAt = $this->locked_at->copy()->addMinutes(30);

        return max(0, (int) round(now()->diffInMinutes($expiresAt, false)));
    }
}
