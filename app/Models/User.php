<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_admin
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'is_admin'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Request-scoped cache daftar user agar setiap page tidak mengulang query tabel users.
     *
     * @var Collection<int, User>|null
     */
    protected static ?Collection $cachedUsers = null;

    protected static function booted(): void
    {
        static::saved(fn () => self::clearCache());
        static::deleted(fn () => self::clearCache());
    }

    public static function clearCache(): void
    {
        self::$cachedUsers = null;
    }

    /**
     * @return Collection<int, User>
     */
    public static function allCached(): Collection
    {
        if (self::$cachedUsers === null) {
            try {
                self::$cachedUsers = static::orderByDesc('is_admin')->orderBy('name')->get();
            } catch (\Throwable $e) {
                self::$cachedUsers = new Collection;
            }
        }

        return self::$cachedUsers;
    }

    /**
     * @return list<string>
     */
    public static function adminNames(): array
    {
        $names = array_values(self::allCached()
            ->where('is_admin', true)
            ->pluck('name')
            ->map(fn ($n): string => (string) $n)
            ->all());

        return ! empty($names) ? $names : ['Rois'];
    }

    /**
     * @return list<string>
     */
    public static function operatorNames(): array
    {
        return array_values(self::allCached()
            ->where('is_admin', false)
            ->pluck('name')
            ->map(fn ($n): string => (string) $n)
            ->unique()
            ->all());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
