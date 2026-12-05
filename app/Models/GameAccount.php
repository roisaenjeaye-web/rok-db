<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $email
 * @property string|null $password
 * @property string|null $notes
 * @property string $status
 * @property string|null $status_note
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, Character> $characters
 */
class GameAccount extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    public const STATUS_LABELS = [
        'aman' => 'Aman',
        'captcha' => 'Verifikasi / CAPTCHA',
        'banned' => 'Banned Sementara',
        'maintenance' => 'Bermasalah',
    ];

    protected $fillable = ['email', 'password', 'notes', 'status', 'status_note'];

    /**
     * @return array{label: string, badge: string, icon: string}
     */
    public function statusMeta(): array
    {
        return match ($this->status ?: 'aman') {
            'captcha' => ['label' => 'CAPTCHA', 'badge' => 'bg-warning text-dark', 'icon' => 'bi-shield-exclamation'],
            'banned' => ['label' => 'Banned', 'badge' => 'bg-danger text-white', 'icon' => 'bi-slash-circle'],
            'maintenance' => ['label' => 'Bermasalah', 'badge' => 'bg-secondary text-white', 'icon' => 'bi-tools'],
            default => ['label' => 'Aman', 'badge' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'bi-check-circle'],
        };
    }

    // Relasi: 1 Akun Game memiliki Banyak Karakter
    /**
     * @return HasMany<Character, $this>
     */
    public function characters(): HasMany
    {
        return $this->hasMany(Character::class);
    }
}
