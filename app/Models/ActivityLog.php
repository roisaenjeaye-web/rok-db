<?php

namespace App\Models;

use App\Services\OperatorRecapService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $actor_name
 * @property string $actor_role
 * @property string|null $credited_worker
 * @property string $category
 * @property string $action
 * @property int|null $kd_number
 * @property string|null $target
 * @property string $summary
 * @property array<string, mixed>|null $details
 * @property string|null $anomaly_flag
 * @property string|null $ip_address
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
class ActivityLog extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'credited_worker',
        'category',
        'action',
        'kd_number',
        'target',
        'summary',
        'details',
        'anomaly_flag',
        'ip_address',
    ];

    protected $casts = [
        'details' => 'array',
        'kd_number' => 'integer',
    ];

    /**
     * Catat aktivitas user (Operator maupun Admin) secara aman tanpa mengganggu alur utama.
     *
     * @param  array<string, mixed>  $data
     */
    public static function record(array $data): ?self
    {
        try {
            $user = auth()->check() ? auth()->user() : null;
            $req = app()->bound('request') ? request() : null;

            $actorName = $data['actor_name'] ?? ($user ? $user->name : 'System');
            $actorRole = $data['actor_role'] ?? ($user ? ($user->isAdmin() ? 'Admin' : 'Operator') : 'System');
            $creditedWorker = $data['credited_worker'] ?? null;
            $action = (string) ($data['action'] ?? 'aksi');

            $anomaly = $data['anomaly_flag'] ?? self::detectAnomaly($actorName, $actorRole, $creditedWorker, $action);

            $log = self::create([
                'user_id' => $data['user_id'] ?? ($user?->id),
                'actor_name' => mb_substr((string) $actorName, 0, 120),
                'actor_role' => mb_substr((string) $actorRole, 0, 30),
                'credited_worker' => $creditedWorker !== null ? mb_substr((string) $creditedWorker, 0, 120) : null,
                'category' => mb_substr((string) ($data['category'] ?? 'Umum'), 0, 50),
                'action' => mb_substr($action, 0, 80),
                'kd_number' => isset($data['kd_number']) && $data['kd_number'] !== '' ? (int) $data['kd_number'] : null,
                'target' => isset($data['target']) ? mb_substr((string) $data['target'], 0, 255) : null,
                'summary' => (string) ($data['summary'] ?? $action),
                'details' => $data['details'] ?? null,
                'anomaly_flag' => $anomaly ? mb_substr((string) $anomaly, 0, 100) : null,
                'ip_address' => $data['ip_address'] ?? ($req ? $req->ip() : null),
            ]);

            OperatorRecapService::clearCache();

            return $log;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Tandai otomatis aksi sensitif yang rawan kecurangan untuk mempermudah audit admin.
     */
    private static function detectAnomaly(string $actorName, string $actorRole, ?string $creditedWorker, string $action): ?string
    {
        $flags = [];

        if ($actorRole === 'Admin' && in_array($action, ['panen_char', 'panen_bulk_akun', 'panen_serentak_kd', 'get_ready_kd', 'get_ready_char'], true)) {
            $flags[] = 'ADMIN PANEN/RESET';
        }

        if ($actorRole !== 'Admin' && $creditedWorker && strcasecmp(trim($creditedWorker), trim($actorName)) !== 0) {
            $flags[] = 'PELAKU != WORKER';
        }

        if (in_array($action, ['get_ready_kd', 'get_ready_char', 'reset_cooldown_char'], true)) {
            $flags[] = 'RESET COOLDOWN';
        }

        if (in_array($action, ['adjust_kd_log', 'adjust_char_log', 'admin_adjust_char'], true)) {
            $flags[] = 'ADJUST MANUAL';
        }

        if (str_starts_with($action, 'hapus_')) {
            $flags[] = 'HAPUS DATA';
        }

        if ($action === 'switch_worker') {
            $flags[] = 'GANTI WORKER';
        }

        return ! empty($flags) ? implode(' | ', $flags) : null;
    }
}
