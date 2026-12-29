<?php

namespace App\Http\Controllers;

use App\Models\BotSetting;
use App\Models\Character;
use App\Models\GameAccount;
use App\Models\Kingdom;
use App\Models\Order;
use App\Services\FonnteService;
use App\Services\OrderQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BotDiagnosticController extends Controller
{
    public function debug(): JsonResponse
    {
        $isAuto = BotSetting::getBoolean('is_auto_notify', true);
        $phone = BotSetting::get('target_phone');
        $token = BotSetting::get('fonnte_token');

        $groupedByKD = Character::with('gameAccount')->get()->groupBy('kd_number')->sortKeys();
        $kingdoms = Kingdom::all()->keyBy('kd_number');

        $diagnostics = [];
        foreach ($groupedByKD as $kd => $kChars) {
            $kingdom = $kingdoms->get($kd);
            $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
            $cooldownMinutes = (int) round($cooldownHours * 60);

            $readyCount = 0;
            $latestFarmedAt = null;
            foreach ($kChars as $c) {
                if ($c->last_farmed_at && ($latestFarmedAt === null || $c->last_farmed_at->greaterThan($latestFarmedAt))) {
                    $latestFarmedAt = $c->last_farmed_at;
                }
                if (! $c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($cooldownMinutes))) {
                    $readyCount++;
                }
            }

            $lastNotified = $kingdom ? $kingdom->last_notified_at : null;
            $repliedAt = $kingdom ? $kingdom->replied_at : null;

            $diagnostics[] = [
                'kd' => $kd,
                'is_kd_muted' => BotSetting::getBoolean("kd_mute_{$kd}", false),
                'raw_kd_mute' => BotSetting::get("kd_mute_{$kd}", null),
                'total_chars' => $kChars->count(),
                'ready_count' => $readyCount,
                'latest_farmed_at' => $latestFarmedAt ? $latestFarmedAt->toIso8601String() : null,
                'ready_since' => $kingdom && $kingdom->ready_since ? $kingdom->ready_since->toIso8601String() : null,
                'last_notified_at' => $lastNotified ? $lastNotified->toIso8601String() : null,
                'replied_at' => $repliedAt ? $repliedAt->toIso8601String() : null,
                'reminder_count' => $kingdom ? $kingdom->reminder_count : null,
                'guard_2m' => $lastNotified ? $lastNotified->gte(now()->subMinutes(2)) : false,
                'mins_since_last_notif' => $lastNotified ? (int) now()->diffInMinutes($lastNotified, true) : null,
                'now' => now()->toIso8601String(),
            ];
        }

        return response()->json([
            'is_auto' => $isAuto,
            'has_phone' => ! empty($phone),
            'has_token' => ! empty($token),
            'backup_token_count' => count(FonnteService::parseBackupTokens()),
            'fonnte_device' => FonnteService::checkDeviceStatus($token),
            'diagnostics' => $diagnostics,
        ]);
    }

    public function unmuteAllKds(): JsonResponse
    {
        $kds = Character::distinct()->pluck('kd_number')->toArray();
        $unmuted = [];
        foreach ($kds as $kd) {
            BotSetting::set("kd_mute_{$kd}", '0');
            $unmuted[] = $kd;
        }
        BotSetting::set('is_auto_notify', '1');

        return response()->json([
            'success' => true,
            'message' => 'Semua KD dan Bot CD berhasil di-unmute (Bangun / Aktif)!',
            'unmuted_kds' => $unmuted,
            'is_auto_notify' => true,
        ]);
    }

    public function cron(Request $request)
    {
        $secret = trim((string) config('services.bot.cron_secret', ''));
        $incoming = trim((string) ($request->bearerToken() ?: $request->input('secret', '')));
        if ($secret !== '' && ! hash_equals($secret, $incoming)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return app(BotNotificationController::class)->checkAndAutoNotify($request);
    }

    public function internalSummary(Request $request, OrderQueueService $queue): JsonResponse
    {
        $configured = trim((string) config('services.bot.cron_secret'));
        $provided = (string) $request->header('X-Bot-Secret', '');
        if ($configured === '' || $provided === '' || ! hash_equals($configured, $provided)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
        }

        $queueStats = $queue->syncPendingQueue();
        $pendingOrders = Order::query()
            ->where('status', 'pending')
            ->orderBy('queue_priority')
            ->orderBy('id')
            ->limit(15)
            ->get(['id', 'buyer_name', 'kd_number', 'rss_type', 'amount_requested', 'amount_to_send', 'total_price', 'queue_status', 'allocated_by', 'stock_check_note'])
            ->toArray();

        $kingdoms = Kingdom::query()
            ->orderBy('kd_number')
            ->get(['kd_number', 'food', 'wood', 'stone', 'gold', 'locked_by'])
            ->toArray();

        return response()->json([
            'ok' => true,
            'queue' => $queueStats,
            'pending_orders' => $pendingOrders,
            'chars_aktif' => Character::where('status', 'aktif')->count(),
            'accounts_aman' => GameAccount::where('status', 'aman')->count(),
            'kingdoms' => $kingdoms,
        ]);
    }
}
