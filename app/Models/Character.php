<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $game_account_id
 * @property int $kd_number
 * @property string|null $ign
 * @property string $status
 * @property CarbonInterface|null $last_farmed_at
 * @property int $farm_count
 * @property array<string, int> $farmer_stats
 * @property string|null $last_farmed_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read GameAccount|null $gameAccount
 */
class Character extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'game_account_id', 'kd_number', 'ign', 'status',
        'last_farmed_at', 'farm_count', 'farmer_stats', 'last_farmed_by',
    ];

    // Beritahu Laravel kalau ini adalah format Jam/Tanggal (Carbon) dan Array JSON
    protected $casts = [
        'last_farmed_at' => 'datetime',
        'farmer_stats' => 'array',
        'farm_count' => 'integer',
    ];

    /**
     * @return BelongsTo<GameAccount, $this>
     */
    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class);
    }

    // Attribute: farmer_stats bersih dari nama Admin + tetap bisa di-SET (tidak merusak recordFarm/adjustFarmLog)
    /**
     * @return Attribute<array<string, int>, array<string, int>|string|null>
     */
    protected function farmerStats(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $stats = is_string($value) ? json_decode($value, true) : $value;
                if (! is_array($stats) || empty($stats)) {
                    return [];
                }

                foreach (self::adminNames() as $adm) {
                    unset($stats[$adm]);
                }

                return $stats;
            },
            set: fn ($value) => is_array($value) || $value === null
                ? json_encode($value ?? [])
                : $value,
        );
    }

    /**
     * Ambil daftar nama admin dari cache request-level User (mencegah query berulang).
     *
     * @return list<string>
     */
    public static function adminNames(): array
    {
        return User::adminNames();
    }

    // Helper untuk menambah log farm atas nama seorang worker/joki (Admin tidak dicatat)
    public function recordFarm(string $worker): void
    {
        // Admin tidak ikutan dicatat macul
        if (in_array($worker, self::adminNames(), true)) {
            return;
        }

        $stats = $this->farmer_stats ?? [];
        $stats[$worker] = ($stats[$worker] ?? 0) + 1;

        $this->farmer_stats = $stats;
        $this->farm_count = array_sum($stats);
        $this->last_farmed_by = $worker;
        $this->last_farmed_at = now();
        $this->save();
    }

    /**
     * Mulai ulang jeda cooldown tanpa menambah hitungan farm operator mana pun (saat Admin klik selesai).
     */
    public function recordCooldownOnly(): void
    {
        $this->last_farmed_at = now();
        $this->save();
    }

    // Helper untuk mengurangi atau reset log farm per worker
    public function adjustFarmLog(string $worker, string $action, int $customCount = 0): void
    {
        // Admin tidak memiliki log macul
        if (in_array($worker, self::adminNames(), true)) {
            $stats = $this->farmer_stats ?? [];
            unset($stats[$worker]);
            $this->farmer_stats = $stats;
            $this->farm_count = array_sum($stats);
            $this->save();

            return;
        }

        $stats = $this->farmer_stats ?? [];

        if ($action === 'decrement') {
            $stats[$worker] = max(0, ($stats[$worker] ?? 0) - 1);
        } elseif ($action === 'increment') {
            $stats[$worker] = ($stats[$worker] ?? 0) + 1;
        } elseif ($action === 'reset') {
            $stats[$worker] = 0;
        } elseif ($action === 'set') {
            $stats[$worker] = max(0, $customCount);
        }

        $this->farmer_stats = $stats;
        $this->farm_count = array_sum($stats);
        $this->save();
    }

    /**
     * Tambah jeda cooldown untuk seluruh karakter di 1 KD secara timezone-safe (TiDB/MySQL & SQLite).
     */
    public static function extendKingdomCooldown(int $kd, int $cdMinutes, int $addMinutes): void
    {
        $readyCharNewFarmedAt = now()->subMinutes($cdMinutes)->addMinutes($addMinutes);

        $coolingChars = static::where('kd_number', $kd)
            ->whereNotNull('last_farmed_at')
            ->get(['id', 'last_farmed_at']);

        foreach ($coolingChars->groupBy(fn ($c) => $c->last_farmed_at->toDateTimeString()) as $group) {
            $newTs = $group->first()->last_farmed_at->copy()->addMinutes($addMinutes);
            static::whereIn('id', $group->pluck('id')->all())->update(['last_farmed_at' => $newTs]);
        }

        static::where('kd_number', $kd)
            ->whereNull('last_farmed_at')
            ->update(['last_farmed_at' => $readyCharNewFarmedAt]);
    }
}
