<?php

namespace App\Services;

use App\Http\Controllers\BotNotificationController;
use App\Models\ActivityLog;
use App\Models\BotSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteService
{
    /**
     * Parsing daftar backup token dari BotSetting (pisah baris atau koma).
     *
     * @return list<string>
     */
    public static function parseBackupTokens(?string $raw = null): array
    {
        $source = $raw ?? (string) BotSetting::get('fonnte_backup_tokens', '');
        $parts = preg_split('/[\r\n,;]+/', $source) ?: [];
        $tokens = [];

        foreach ($parts as $p) {
            $t = trim($p);
            if ($t === '' || str_starts_with($t, '#')) {
                continue;
            }
            if (! in_array($t, $tokens, true)) {
                $tokens[] = $t;
            }
        }

        return $tokens;
    }

    /**
     * Urutan pool token: primary dahulu lalu seluruh token cadangan yang berbeda.
     *
     * @return list<string>
     */
    public static function getTokenPool(?string $primary = null): array
    {
        $main = trim((string) ($primary ?: BotSetting::get('fonnte_token', '')));
        if ($main === '') {
            $main = trim((string) config('services.fonnte.token', ''));
        }
        $pool = [];
        if ($main !== '') {
            $pool[] = $main;
        }
        foreach (self::parseBackupTokens() as $bak) {
            if (! in_array($bak, $pool, true)) {
                $pool[] = $bak;
            }
        }
        $envFallback = trim((string) config('services.fonnte.token', ''));
        if ($envFallback !== '' && ! in_array($envFallback, $pool, true)) {
            $pool[] = $envFallback;
        }

        return $pool;
    }

    /**
     * Ambil snapshot terakhir status & sisa kuota perangkat aktif dari BotSetting (tanpa HTTP request).
     *
     * @return array<string, mixed>
     */
    public static function getCachedDeviceSnapshot(): array
    {
        $raw = BotSetting::get('bot_device_snapshot', '');
        if (! is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Masking token untuk log audit agar tidak bocor utuh.
     */
    public static function maskToken(string $token): string
    {
        $len = strlen($token);
        if ($len === 0) {
            return '(kosong)';
        }
        if ($len <= 8) {
            return substr($token, 0, 2).'...'.substr($token, -2);
        }

        return substr($token, 0, 4).str_repeat('*', max(4, $len - 8)).substr($token, -4);
    }

    public static function isTargetError(string $errMsg): bool
    {
        $lower = strtolower($errMsg);

        return str_contains($lower, 'target invalid')
            || str_contains($lower, 'target input invalid')
            || str_contains($lower, 'invalid number')
            || str_contains($lower, 'recipient');
    }

    private static function isAuthOrQuotaError(string $errMsg): bool
    {
        $lower = strtolower($errMsg);

        return str_contains($lower, 'invalid token')
            || str_contains($lower, 'token invalid')
            || str_contains($lower, 'unauthorized')
            || str_contains($lower, 'disconnect')
            || str_contains($lower, 'not connected')
            || str_contains($lower, 'quota')
            || str_contains($lower, 'limit')
            || str_contains($lower, 'expired');
    }

    /**
     * Kirim pesan WhatsApp melalui Fonnte API dengan Auto-Failover ke Token Cadangan bila limit/gagal.
     *
     * @return array<string, mixed>
     */
    public static function sendMessage(string $target, string $message, ?string $token = null, ?string $inboxid = null, bool $allowFailover = true): array
    {
        if (empty($target)) {
            return [
                'success' => false,
                'message' => 'Nomor WhatsApp tujuan belum diisi.',
            ];
        }

        if ($token !== null && ! $allowFailover) {
            return self::dispatchSingleSend($target, $message, $token, $inboxid);
        }

        $pool = self::getTokenPool($token);
        if (empty($pool)) {
            return [
                'success' => false,
                'message' => 'Token Fonnte belum diisi. Masukkan token di menu Pengaturan Bot WA.',
            ];
        }

        $primaryToken = $pool[0];
        $lastResult = ['success' => false, 'message' => 'Gagal mengirim pesan via Fonnte.'];

        foreach ($pool as $idx => $candidateToken) {
            $msgToSend = $idx > 0
                ? $message."\n\n🔄 _Auto-Failover: Bot beralih ke Token Cadangan (#{$idx}) karena token utama limit/terputus._"
                : $message;

            $res = self::dispatchSingleSend($target, $msgToSend, $candidateToken, $inboxid);

            if (! empty($res['success'])) {
                if ($idx > 0) {
                    // Promosikan token cadangan yang berhasil jadi token utama aktif & keluarkan token lama yang gagal dari rotasi aktif
                    BotSetting::set('fonnte_token', $candidateToken);
                    $remainingBackups = array_values(array_filter(
                        self::parseBackupTokens(),
                        fn ($t) => $t !== $candidateToken && $t !== $primaryToken
                    ));
                    BotSetting::set('fonnte_backup_tokens', implode("\n", $remainingBackups));
                    Cache::forget("fonnte_members_{$target}");

                    try {
                        $webhookUrl = BotNotificationController::resolveWebhookUrl();
                        self::updateDeviceWebhook($webhookUrl, $candidateToken);
                        self::checkDeviceStatus($candidateToken);
                    } catch (\Throwable $e) {
                        Log::warning('Failover webhook/device refresh failed: '.$e->getMessage());
                    }

                    ActivityLog::record([
                        'actor_name' => 'Bot System',
                        'actor_role' => 'System',
                        'category' => 'Bot WA',
                        'action' => 'failover_token',
                        'target' => 'Auto-Failover Token Fonnte',
                        'summary' => 'Token utama limit/gagal ('.($lastResult['message'] ?? '-').'), bot otomatis pindah ke Token Cadangan ('.self::maskToken($candidateToken).')',
                        'details' => [
                            'from_token' => self::maskToken($primaryToken),
                            'to_token' => self::maskToken($candidateToken),
                            'remaining_backups' => count($remainingBackups),
                        ],
                    ]);

                    $res['failover_used'] = true;
                    $res['message'] = 'Terkirim otomatis memakai Token Cadangan (Auto-Failover aktif)!';
                }

                return $res;
            }

            $lastResult = $res;
            $errMsg = (string) ($res['message'] ?? '');
            if (self::isTargetError($errMsg)) {
                break;
            }
        }

        return $lastResult;
    }

    /**
     * Eksekusi HTTP POST ke endpoint Fonnte /send untuk payload tertentu.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private static function postSendPayload(string $token, array $payload): array
    {
        $response = Http::withHeaders([
            'Authorization' => $token,
        ])->connectTimeout(4)->timeout(10)->post('https://api.fonnte.com/send', $payload);

        $json = $response->json();

        if ($response->successful() && isset($json['status']) && $json['status'] == true) {
            return [
                'success' => true,
                'message' => 'Pesan WhatsApp berhasil terkirim via Bot Fonnte!',
                'data' => $json,
            ];
        }

        $errMsg = $json['reason'] ?? ($json['detail'] ?? ($json['message'] ?? 'Gagal mengirim pesan via Fonnte. Periksa token atau koneksi WhatsApp di dashboard Fonnte.'));

        return [
            'success' => false,
            'message' => (string) $errMsg,
            'data' => $json,
        ];
    }

    /**
     * Eksekusi 1 kali HTTP POST ke https://api.fonnte.com/send untuk 1 token spesifik.
     *
     * @return array<string, mixed>
     */
    private static function dispatchSingleSend(string $target, string $message, string $token, ?string $inboxid = null): array
    {
        try {
            $baseMessage = $message;
            $payload = [
                'target' => $target,
                'message' => $message,
                'countryCode' => '62',
            ];

            $cleanInboxId = trim((string) ($inboxid ?? ''));
            if ($cleanInboxId !== '' && $cleanInboxId !== '0' && strtolower($cleanInboxId) !== 'null') {
                $payload['inboxid'] = $cleanInboxId;
            }

            // Jika target berupa Grup WhatsApp (@g.us), lakukan tag ke seluruh member grup
            if (str_contains($target, '@g.us')) {
                $groupTarget = trim($target);
                if (str_contains($groupTarget, ',')) {
                    foreach (explode(',', $groupTarget) as $part) {
                        $partTrim = trim($part);
                        if (str_contains($partTrim, '@g.us')) {
                            $groupTarget = $partTrim;
                            break;
                        }
                    }
                }
                $members = self::getGroupMembers($groupTarget, $token);
                if (! empty($members)) {
                    $mentionTokens = array_map(fn ($m) => "@{$m}", $members);
                    $mentionString = implode(' ', $mentionTokens);

                    if (str_contains($message, '@all')) {
                        $payload['message'] = str_replace('@all', $mentionString, $message);
                    } else {
                        $payload['message'] = $message."\n".$mentionString;
                    }

                    $payload['mentions'] = implode(',', $members);
                }
            } else {
                $payload['message'] = str_replace("@all\n", '', $payload['message']);
                $payload['message'] = str_replace('@all', '', $payload['message']);
            }

            $res = self::postSendPayload($token, $payload);
            if (! empty($res['success'])) {
                return $res;
            }

            $errMsg = (string) ($res['message'] ?? '');
            if (! self::isAuthOrQuotaError($errMsg) && ! self::isTargetError($errMsg)) {
                // Retry tanpa inboxid apabila Inbox Fonnte dalam keadaan Off / ID tidak diterima
                if (isset($payload['inboxid'])) {
                    unset($payload['inboxid']);
                    $res = self::postSendPayload($token, $payload);
                    if (! empty($res['success'])) {
                        return $res;
                    }
                    $errMsg = (string) ($res['message'] ?? '');
                }

                // Retry tanpa parameter mentions jika Fonnte menolak field mentions pada akun/mode tertentu
                if (! self::isAuthOrQuotaError($errMsg) && ! self::isTargetError($errMsg) && isset($payload['mentions'])) {
                    unset($payload['mentions']);
                    $payload['message'] = trim(str_replace(["@all\n", '@all'], '', $baseMessage));
                    $res = self::postSendPayload($token, $payload);
                    if (! empty($res['success'])) {
                        return $res;
                    }
                }
            }

            return $res;
        } catch (\Exception $e) {
            Log::error('Fonnte API Error: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Koneksi ke Fonnte gagal: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Daftarkan webhook URL dan aktifkan autoread ke server Fonnte secara otomatis
     *
     * @return array<string, mixed>
     */
    public static function updateDeviceWebhook(string $webhookUrl, ?string $token = null): array
    {
        $token = $token ?: (self::getTokenPool()[0] ?? '');
        if (empty($token)) {
            return ['success' => false, 'message' => 'Token belum diatur'];
        }

        try {
            $deviceInfo = self::checkDeviceStatus($token);
            $deviceNumber = $deviceInfo['device'] ?? '';
            $deviceName = trim((string) ($deviceInfo['name'] ?? 'bot rok'));
            if (strlen($deviceName) < 2) {
                $deviceName = 'bot rok';
            }

            $payload = [
                'name' => substr($deviceName, 0, 30),
                'webhook' => $webhookUrl,
                'autoread' => 'true',
                'personal' => 'true',
                'group' => 'true',
            ];
            if (! empty($deviceNumber) && $deviceNumber !== '-') {
                $payload['device'] = $deviceNumber;
            }

            $response = Http::asForm()->withHeaders([
                'Authorization' => $token,
            ])->connectTimeout(4)->timeout(8)->post('https://api.fonnte.com/update-device', $payload);

            $json = $response->json();

            return [
                'success' => $response->successful() && ($json['status'] ?? false),
                'data' => $json,
            ];
        } catch (\Exception $e) {
            Log::warning('Fonnte updateDeviceWebhook error: '.$e->getMessage());

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Cek status koneksi token & device Fonnte
     *
     * @return array<string, mixed>
     */
    public static function checkDeviceStatus(?string $token = null): array
    {
        $isCheckingActive = empty($token) || ($token === (string) BotSetting::get('fonnte_token', ''));
        $token = $token ?: (self::getTokenPool()[0] ?? '');

        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'Token Fonnte belum diatur.',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->connectTimeout(4)->timeout(6)->post('https://api.fonnte.com/device');

            $json = $response->json();

            if ($response->successful() && ($json['status'] ?? false)) {
                $deviceStatus = strtolower((string) ($json['device_status'] ?? 'disconnect'));
                $isConnected = in_array($deviceStatus, ['connect', 'connected'], true);
                $quotaRaw = $json['quota'] ?? null;
                $isQuotaEmpty = ($quotaRaw !== null && is_numeric($quotaRaw) && (int) $quotaRaw <= 0);
                $packageName = (string) ($json['package'] ?? '-');
                $messagesUsed = (int) ($json['messages'] ?? 0);
                $expiredAt = (string) ($json['expired'] ?? '-');

                if (! $isConnected && $isQuotaEmpty) {
                    $statusMessage = "WA Bot terputus (disconnect) & kuota pesan paket {$packageName} sudah habis (0 tersisa, {$messagesUsed} terpakai). Scan ulang QR & upgrade/isi kuota di md.fonnte.com!";
                } elseif (! $isConnected) {
                    $statusMessage = 'Perangkat WA Bot terputus (disconnect). Buka md.fonnte.com -> menu Device -> Scan QR ulang!';
                } elseif ($isQuotaEmpty) {
                    $statusMessage = "Kuota pesan Fonnte paket {$packageName} sudah habis (0 tersisa, {$messagesUsed} terpakai, expired/reset: {$expiredAt}). Upgrade paket atau gunakan token Fonnte lain!";
                } else {
                    $statusMessage = "Perangkat WA Bot terhubung aktif (Sisa kuota: {$quotaRaw}).";
                }

                $result = [
                    'success' => $isConnected && ! $isQuotaEmpty,
                    'api_valid' => true,
                    'connected' => $isConnected,
                    'quota_empty' => $isQuotaEmpty,
                    'device' => $json['device'] ?? '-',
                    'name' => $json['name'] ?? 'Akun WA',
                    'status' => $json['device_status'] ?? 'disconnect',
                    'quota' => $quotaRaw ?? '-',
                    'package' => $packageName,
                    'messages' => $messagesUsed,
                    'expired' => $expiredAt,
                    'message' => $statusMessage,
                    'raw' => $json,
                ];

                if ($isCheckingActive) {
                    try {
                        BotSetting::set('bot_device_snapshot', json_encode([
                            'connected' => $isConnected,
                            'quota_empty' => $isQuotaEmpty,
                            'quota' => $quotaRaw ?? '-',
                            'package' => $packageName,
                            'device' => $result['device'],
                            'name' => $result['name'],
                            'checked_at' => now()->setTimezone('Asia/Jakarta')->format('d/m H:i').' WIB',
                        ]));
                    } catch (\Throwable $e) {
                        // Abaikan error penyimpanan snapshot non-kritis
                    }
                }

                return $result;
            }

            if ($isCheckingActive) {
                try {
                    BotSetting::set('bot_device_snapshot', json_encode([
                        'connected' => false,
                        'quota_empty' => false,
                        'quota' => 0,
                        'invalid_token' => true,
                        'checked_at' => now()->setTimezone('Asia/Jakarta')->format('d/m H:i').' WIB',
                    ]));
                } catch (\Throwable $e) {
                    // Abaikan
                }
            }

            return [
                'success' => false,
                'message' => $json['reason'] ?? ($json['detail'] ?? 'Device belum terhubung atau token salah.'),
                'raw' => $json,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Gagal menghubungi Fonnte: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Ambil daftar grup WhatsApp yang diikuti oleh nomor bot
     *
     * @return array<string, mixed>
     */
    public static function getGroups(?string $token = null): array
    {
        $token = $token ?: (self::getTokenPool()[0] ?? '');

        if (empty($token)) {
            return [
                'success' => false,
                'message' => 'Token Fonnte belum diatur.',
                'groups' => [],
            ];
        }

        try {
            // Sinkronkan daftar grup terbaru dari WhatsApp
            Http::withHeaders([
                'Authorization' => $token,
            ])->timeout(12)->post('https://api.fonnte.com/fetch-group');

            // Ambil data grup yang tersinkron
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->timeout(12)->post('https://api.fonnte.com/get-whatsapp-group');

            $json = $response->json();

            if ($response->successful() && isset($json['status']) && $json['status'] == true && ! empty($json['data'])) {
                return [
                    'success' => true,
                    'groups' => $json['data'],
                ];
            }

            return [
                'success' => false,
                'message' => $json['reason'] ?? ($json['detail'] ?? 'Belum ada grup yang diikuti oleh nomor WA ini.'),
                'groups' => [],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Gagal mengambil grup dari Fonnte: '.$e->getMessage(),
                'groups' => [],
            ];
        }
    }

    /**
     * Ambil daftar nomor telepon member dari suatu grup WhatsApp
     *
     * @return list<string>
     */
    public static function getGroupMembers(string $groupId, ?string $token = null): array
    {
        $token = $token ?: (self::getTokenPool()[0] ?? '');
        if (empty($token) || ! str_contains($groupId, '@g.us')) {
            return [];
        }

        try {
            $cacheKey = "fonnte_members_{$groupId}";
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && ! empty($cached)) {
                return $cached;
            }

            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->connectTimeout(4)->timeout(5)->post('https://api.fonnte.com/get-whatsapp-group');

            $json = $response->json();
            $foundGroup = null;

            if (! empty($json['data'])) {
                foreach ($json['data'] as $g) {
                    if (($g['id'] ?? '') === $groupId) {
                        $foundGroup = $g;
                        break;
                    }
                }
            }

            // Jika belum ketemu di list, fetch ulang dari server Fonnte
            if (! $foundGroup) {
                Http::withHeaders(['Authorization' => $token])->connectTimeout(4)->timeout(5)->post('https://api.fonnte.com/fetch-group');
                $retry = Http::withHeaders(['Authorization' => $token])->connectTimeout(4)->timeout(5)->post('https://api.fonnte.com/get-whatsapp-group');
                $retryJson = $retry->json();
                foreach ($retryJson['data'] ?? [] as $g) {
                    if (($g['id'] ?? '') === $groupId) {
                        $foundGroup = $g;
                        break;
                    }
                }
            }

            if ($foundGroup && ! empty($foundGroup['member'])) {
                $raw = is_array($foundGroup['member']) ? $foundGroup['member'] : json_decode($foundGroup['member'], true);
                if (is_array($raw)) {
                    $activeToken = self::getTokenPool()[0] ?? '';
                    $botNum = ($token === $activeToken)
                        ? (string) (self::getCachedDeviceSnapshot()['device'] ?? '')
                        : '';
                    if ($botNum === '' || $botNum === '-') {
                        $deviceInfo = self::checkDeviceStatus($token);
                        $botNum = (string) ($deviceInfo['device'] ?? '');
                    }

                    $members = array_values(array_filter($raw, function ($m) use ($botNum) {
                        return ! empty($m) && $m !== $botNum;
                    }));

                    if (! empty($members)) {
                        Cache::put($cacheKey, $members, 300);
                    }

                    return $members;
                }
            }

            return [];
        } catch (\Exception $e) {
            Log::warning('Fonnte getGroupMembers error: '.$e->getMessage());

            return [];
        }
    }
}
