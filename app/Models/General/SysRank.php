<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SysRank extends Model
{
    protected $table = 'sys_ranks';

    protected $fillable = ['code', 'label', 'weight', 'color', 'notify', 'description'];

    protected $casts = [
        'weight' => 'integer',
        'notify' => 'boolean',
    ];

    public const DEFAULTS = [
        'info' => ['label' => 'Info', 'weight' => 10, 'color' => 'gray', 'notify' => false],
        'low' => ['label' => 'Low', 'weight' => 20, 'color' => 'blue', 'notify' => false],
        'medium' => ['label' => 'Medium', 'weight' => 40, 'color' => 'amber', 'notify' => false],
        'high' => ['label' => 'High', 'weight' => 70, 'color' => 'orange', 'notify' => true],
        'critical' => ['label' => 'Critical', 'weight' => 100, 'color' => 'red', 'notify' => true],
    ];

    public function incidents(): HasMany
    {
        return $this->hasMany(SysIncident::class, 'rank_id');
    }

    public function entities(): HasMany
    {
        return $this->hasMany(SysEntity::class, 'rank_id');
    }

    public static function weightOf(?string $code): int
    {
        $code = $code ?: 'medium';

        return (int) (static::query()->where('code', $code)->value('weight')
            ?? (static::DEFAULTS[$code]['weight'] ?? 40));
    }

    public static function colorOf(?string $code): string
    {
        $code = $code ?: 'medium';

        return (string) (static::query()->where('code', $code)->value('color')
            ?? (static::DEFAULTS[$code]['color'] ?? 'amber'));
    }
}
