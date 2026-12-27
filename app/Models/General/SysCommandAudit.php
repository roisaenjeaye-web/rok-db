<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SysCommandAudit extends Model
{
    protected $table = 'sys_command_audits';

    protected $fillable = [
        'actor', 'channel', 'command', 'args', 'exit_code', 'duration_ms',
        'ip', 'output_excerpt', 'executed_at', 'meta',
    ];

    protected $casts = [
        'exit_code' => 'integer',
        'duration_ms' => 'integer',
        'executed_at' => 'datetime',
        'meta' => 'array',
    ];

    public function scopeChannel(Builder $q, string $channel): Builder
    {
        return $q->where('channel', $channel);
    }

    public function scopeSince(Builder $q, \DateTimeInterface $since): Builder
    {
        return $q->where('executed_at', '>=', $since);
    }

    public function succeeded(): bool
    {
        return $this->exit_code === 0;
    }

    /** Saring argumen sensitif sebelum disimpan (dipakai controller & CLI). */
    public static function redact(?string $args): ?string
    {
        if ($args === null || $args === '') {
            return $args;
        }

        $patterns = [
            '/(--?(?:password|passwd|token|secret|api[-_]?key|bearer)[= ]+)(\S+)/i',
            '/(authorization:\s*bearer\s+)(\S+)/i',
            '/([a-z0-9_\-]*(?:token|secret|password)[a-z0-9_\-]*=)([^\s&]+)/i',
        ];

        return preg_replace($patterns, '$1***', $args) ?? $args;
    }
}
