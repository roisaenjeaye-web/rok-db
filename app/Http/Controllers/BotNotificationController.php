<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\Kingdom;
use App\Services\FonnteService;
use App\Services\OperatorRecapService;
use App\Services\RssCalculatorService;
use App\Services\WhatsAppCommandService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BotNotificationController extends Controller
{
    /**
     * Guard: pastikan yang akses adalah admin
     */
    private function requireAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, '❌ Akses ditolak! Fitur ini hanya untuk Admin.');
        }
    }

    /**
     * Cek apakah saat ini berada di Jam Hening (Quiet Hours / Jam Istirahat Malam).
     * Default: 00:00 s/d 08:00 WIB (Spam bot berhenti jam 12 malam dan mulai lagi jam 8 pagi).
     */
    public static function isQuietHours(): bool
    {
        $quietEnabled = BotSetting::getBoolean('quiet_hours_enabled', true);
        if (! $quietEnabled) {
            return false;
        }

        $nowWib = now()->setTimezone('Asia/Jakarta');
        $hour = (int) $nowWib->format('H'); // 0 sampai 23

        $quietStart = (int) BotSetting::get('quiet_hours_start', 0); // 0 = 00:00 (12 malam)
        $quietEnd = (int) BotSetting::get('quiet_hours_end', 8);   // 8 = 08:00 pagi

        if ($quietStart === $quietEnd) {
            return false;
        }

        if ($quietStart < $quietEnd) {
            return $hour >= $quietStart && $hour < $quietEnd;
        }

        return $hour >= $quietStart || $hour < $quietEnd;
    }

    /**
     * Helper untuk mengambil seluruh pengaturan bot saat ini
     *
     * @return array<string, mixed>
     */
    private function currentSettings(): array
    {
        $isAdmin = auth()->check() && auth()->user()->isAdmin();

        return [
            'fonnte_token' => $isAdmin ? BotSetting::get('fonnte_token', '') : '',
            'fonnte_backup_tokens' => $isAdmin ? BotSetting::get('fonnte_backup_tokens', '') : '',
            'backup_token_count' => count(FonnteService::parseBackupTokens()),
            'device_snapshot' => FonnteService::getCachedDeviceSnapshot(),
            'target_phone' => BotSetting::get('target_phone', ''),
            'is_auto_notify' => BotSetting::getBoolean('is_auto_notify', true),
            'spam_unreplied_interval' => (int) BotSetting::get('spam_unreplied_interval', 30),
            'max_work_minutes' => (int) BotSetting::get('max_work_minutes', 30),
            'spam_overdue_interval' => (int) BotSetting::get('spam_overdue_interval', 15),
            'quiet_hours_enabled' => BotSetting::getBoolean('quiet_hours_enabled', true),
            'quiet_hours_start' => (int) BotSetting::get('quiet_hours_start', 0),
            'quiet_hours_end' => (int) BotSetting::get('quiet_hours_end', 8),
            'is_quiet_hours' => self::isQuietHours(),
            'webhook_url' => $this->getWebhookUrl(),
            'cron_url' => $isAdmin ? self::resolveCronUrlForAdmin() : self::resolveCronUrl(),
            'cron_secret_configured' => (string) config('services.bot.cron_secret', '') !== '',
            'bot_cron_meta' => self::getCronStatusMeta(),
        ];
    }

    // Ambil setting bot
    public function getSettings(): JsonResponse
    {
        return response()->json(array_merge(
            ['success' => true],
            $this->currentSettings(),
            ['is_admin' => auth()->check() && auth()->user()->isAdmin()]
        ));
    }

    // Toggle Cepat Matikan / Aktifkan Bot CD (Mode Tidur) - Admin & Operator
    public function toggleAutoNotify(Request $request): RedirectResponse|JsonResponse
    {
        if (! auth()->check()) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $current = BotSetting::getBoolean('is_auto_notify', true);
        $newStatus = ! $current;
        BotSetting::set('is_auto_notify', $newStatus ? '1' : '0');

        $actorName = auth()->user()->name ?? 'Operator';
        $roleName = (auth()->user()->isAdmin()) ? 'Admin' : 'Operator';
        $msg = $newStatus
            ? "🔔 Bot Pengingat CD berhasil diaktifkan kembali oleh {$roleName} {$actorName}!"
            : "😴 Bot Pengingat CD dimatikan (Mode Tidur) oleh {$roleName} {$actorName}! Pengingat & spam dinonaktifkan.";

        ActivityLog::record([
            'category' => 'Bot WA',
            'action' => 'toggle_bot_cd',
            'target' => 'Global Bot CD',
            'summary' => $newStatus ? 'Mengaktifkan Bot Pengingat CD (Global)' : 'Mematikan Bot Pengingat CD (Mode Tidur Global)',
            'details' => ['before' => $current, 'after' => $newStatus],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_auto_notify' => $newStatus,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    // Simpan setting bot (Admin Only)
    public function saveSettings(Request $request): JsonResponse
    {
        $this->requireAdmin();

        $request->validate([
            'fonnte_token' => 'nullable|string',
            'fonnte_backup_tokens' => 'nullable|string|max:5000',
            'target_phone' => 'nullable|string',
            'is_auto_notify' => 'nullable|boolean',
            'spam_unreplied_interval' => 'nullable|integer|min:1|max:1440',
            'max_work_minutes' => 'nullable|integer|min:1|max:1440',
            'spam_overdue_interval' => 'nullable|integer|min:1|max:1440',
            'quiet_hours_enabled' => 'nullable|boolean',
            'quiet_hours_start' => 'nullable|integer|min:0|max:23',
            'quiet_hours_end' => 'nullable|integer|min:0|max:23',
        ]);

        if ($request->has('fonnte_token')) {
            BotSetting::set('fonnte_token', trim((string) $request->input('fonnte_token', '')));
        }

        if ($request->has('fonnte_backup_tokens')) {
            $cleanedBackups = FonnteService::parseBackupTokens((string) $request->input('fonnte_backup_tokens', ''));
            $activeMain = trim((string) BotSetting::get('fonnte_token', ''));
            $cleanedBackups = array_values(array_filter($cleanedBackups, fn ($t) => $t !== $activeMain));
            BotSetting::set('fonnte_backup_tokens', implode("\n", $cleanedBackups));
        }

        if ($request->has('target_phone')) {
            BotSetting::set('target_phone', trim((string) $request->input('target_phone', '')));
        }

        if ($request->has('is_auto_notify')) {
            BotSetting::set('is_auto_notify', $request->boolean('is_auto_notify') ? '1' : '0');
        }

        if ($request->has('spam_unreplied_interval')) {
            BotSetting::set('spam_unreplied_interval', (int) $request->input('spam_unreplied_interval'));
        }

        if ($request->has('max_work_minutes')) {
            BotSetting::set('max_work_minutes', (int) $request->input('max_work_minutes'));
        }

        if ($request->has('spam_overdue_interval')) {
            BotSetting::set('spam_overdue_interval', (int) $request->input('spam_overdue_interval'));
        }

        if ($request->has('quiet_hours_enabled')) {
            BotSetting::set('quiet_hours_enabled', $request->boolean('quiet_hours_enabled') ? '1' : '0');
        }

        if ($request->has('quiet_hours_start')) {
            BotSetting::set('quiet_hours_start', (int) $request->input('quiet_hours_start'));
        }

        if ($request->has('quiet_hours_end')) {
            BotSetting::set('quiet_hours_end', (int) $request->input('quiet_hours_end'));
        }

        $targetPhone = (string) BotSetting::get('target_phone', '');
        if ($targetPhone !== '') {
            Cache::forget("fonnte_members_{$targetPhone}");
        }

        $webhookUrl = $this->getWebhookUrl();
        $fonnteToken = BotSetting::get('fonnte_token', '');
        if (! empty($fonnteToken)) {
            FonnteService::updateDeviceWebhook($webhookUrl, $fonnteToken);
            FonnteService::checkDeviceStatus($fonnteToken);
        }

        ActivityLog::record([
            'category' => 'Bot WA',
            'action' => 'update_setting_bot',
            'target' => 'Setting Bot Fonnte',
            'summary' => 'Memperbarui konfigurasi Bot WhatsApp Fonnte ('.count(FonnteService::parseBackupTokens()).' token cadangan)',
            'details' => [
                'target_phone' => $targetPhone,
                'backup_token_count' => count(FonnteService::parseBackupTokens()),
                'is_auto_notify' => BotSetting::getBoolean('is_auto_notify', true),
                'spam_unreplied_interval' => (int) BotSetting::get('spam_unreplied_interval', 30),
                'max_work_minutes' => (int) BotSetting::get('max_work_minutes', 30),
                'spam_overdue_interval' => (int) BotSetting::get('spam_overdue_interval', 15),
                'quiet_hours_enabled' => BotSetting::getBoolean('quiet_hours_enabled', true),
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan Bot WhatsApp Fonnte berhasil disimpan dan Webhook otomatis disinkronkan!',
            'settings' => $this->currentSettings(),
        ]);
    }

    // Cek status device Fonnte (Admin Only)
    public function testConnection(Request $request): JsonResponse
    {
        $this->requireAdmin();
        $token = trim((string) $request->input('fonnte_token', '')) ?: (FonnteService::getTokenPool()[0] ?? '');
        $result = FonnteService::checkDeviceStatus($token);

        return response()->json($result);
    }

    // Ambil daftar grup WhatsApp (Admin Only)
    public function getGroups(Request $request): JsonResponse
    {
        $this->requireAdmin();
        $token = trim((string) $request->input('fonnte_token', '')) ?: (FonnteService::getTokenPool()[0] ?? '');
        $result = FonnteService::getGroups($token);

        return response()->json($result);
    }

    // Tes kirim pesan manual via bot (Admin Only)
    public function testSend(Request $request): JsonResponse
    {
        $this->requireAdmin();
        $phone = $request->input('target_phone') ?: BotSetting::get('target_phone');
        $explicitToken = trim((string) $request->input('fonnte_token', ''));
        $token = $explicitToken !== '' ? $explicitToken : null;

        if (empty($phone)) {
            return response()->json(['success' => false, 'message' => 'Nomor WhatsApp tujuan belum diisi!'], 400);
        }

        $nowStr = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB';
        $testMsg = "🤖 *TES BOT WHATSAPP RoK JOKI BERHASIL!* 🚀\n";
        $testMsg .= "━━━━━━━━━━━━━━━━━\n";
        $testMsg .= "✅ Sistem Bot Fonnte berhasil terhubung & siap mengirim pengingat panen otomatis serta sistem anti-lupa (spam pengingat)!\n";
        $testMsg .= "📅 Waktu: {$nowStr}\n";
        $testMsg .= "@all\n";
        $testMsg .= "━━━━━━━━━━━━━━━━━\n";
        $testMsg .= '🔗 *Buka Dashboard:* '.$this->getDashboardUrl()."\n";
        $testMsg .= '_Semangat macul & panen RSS!_ 🌾🚜';

        // Bila admin menguji token spesifik dari input form, jangan auto-failover agar hasil tes akurat untuk token tersebut
        $allowFailover = ($token === null);
        $result = FonnteService::sendMessage($phone, $testMsg, $token, null, $allowFailover);

        return response()->json($result);
    }

    // Kirim notifikasi bot untuk 1 KD tertentu
    public function notifySingleKd(Request $request, int $kd): JsonResponse
    {
        $phone = $request->input('target_phone') ?: BotSetting::get('target_phone');
        if (empty($phone)) {
            return response()->json(['success' => false, 'message' => 'Nomor WhatsApp tujuan belum diatur!'], 400);
        }

        $gameCtrl = app(GameAccountController::class);
        $worker = $gameCtrl->getActiveWorker($request);

        $kingdom = Kingdom::where('kd_number', $kd)->first();
        $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cooldownMinutes = (int) round($cooldownHours * 60);

        $chars = Character::where('kd_number', $kd)->get();
        $readyCount = 0;
        $maxCooldownEnd = null;

        foreach ($chars as $c) {
            if (! $c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($cooldownMinutes))) {
                $readyCount++;
            } else {
                $end = $c->last_farmed_at->copy()->addMinutes($cooldownMinutes);
                if ($maxCooldownEnd === null || $end->greaterThan($maxCooldownEnd)) {
                    $maxCooldownEnd = $end;
                }
            }
        }

        $msg = $this->buildSingleKdText($kd, $readyCount, $chars->count(), $cooldownHours, $maxCooldownEnd, $worker);
        $result = FonnteService::sendMessage($phone, $msg);

        if ($result['success'] && $kingdom) {
            $kingdom->last_notified_at = now();
            if ($readyCount > 0 && ! $kingdom->ready_since) {
                $kingdom->ready_since = now();
            }
            $kingdom->save();
        }

        return response()->json($result);
    }

    // Kirim rekap bot untuk semua KD
    public function notifyAllKds(Request $request): JsonResponse
    {
        $phone = $request->input('target_phone') ?: BotSetting::get('target_phone');
        if (empty($phone)) {
            return response()->json(['success' => false, 'message' => 'Nomor WhatsApp tujuan belum diatur!'], 400);
        }

        $gameCtrl = app(GameAccountController::class);
        $worker = $gameCtrl->getActiveWorker($request);

        $msg = $this->buildAllKdsText($worker);
        $result = FonnteService::sendMessage($phone, $msg);

        return response()->json($result);
    }

    // Tandai KD sudah dibalas secara manual lewat Web Dashboard
    public function acknowledgeKd(Request $request, int $kd): JsonResponse
    {
        $kingdom = Kingdom::where('kd_number', $kd)->first();
        if (! $kingdom) {
            $kingdom = Kingdom::firstOrCreate(['kd_number' => $kd]);
        }

        $worker = auth()->check() ? auth()->user()->name : ($request->input('worker') ?: 'Operator Web');
        $kingdom->replied_at = now();
        $kingdom->replied_by = $worker;
        $kingdom->save();

        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Bot WA',
            'action' => 'ack_otw_kd',
            'kd_number' => (int) $kd,
            'target' => "KD #{$kd}",
            'summary' => "{$worker} menandai KD #{$kd} sedang dikerjakan (OTW)",
        ]);

        $maxWorkMinutes = (int) BotSetting::get('max_work_minutes', 30);
        $spamOverdueInterval = (int) BotSetting::get('spam_overdue_interval', 15);

        $targetPhone = BotSetting::get('target_phone');
        if (! empty($targetPhone)) {
            $msg = "👍 *INFO: KD #{$kd} SEDANG DIKERJAKAN!* 🎯\n";
            $msg .= "━━━━━━━━━━━━━━━━━\n";
            $msg .= "👤 *Operator:* {$worker} (via Web Dashboard)\n";
            $msg .= "⏱️ *Tenggat Waktu:* {$maxWorkMinutes} Menit dari sekarang\n";
            $msg .= "━━━━━━━━━━━━━━━━━\n";
            $msg .= '🔗 *Buka Dashboard:* '.$this->getDashboardUrl()."\n";
            $msg .= "_Spam pengingat dijeda {$maxWorkMinutes} menit. Selesaikan panen sebelum spam overdue aktif!_ 🌾🚜";

            FonnteService::sendMessage($targetPhone, $msg);
        }

        return response()->json([
            'success' => true,
            'message' => "KD #{$kd} berhasil ditandai sedang dikerjakan oleh {$worker}! Tenggat {$maxWorkMinutes} menit dimulai.",
            'replied_at' => $kingdom->replied_at->toIso8601String(),
            'replied_by' => $kingdom->replied_by,
        ]);
    }

    /**
     * Tentukan target pengiriman balasan webhook WA secara aman (mendukung grup @g.us, nomor HP, atau JID multi-device).
     */
    private static function resolveReplyTarget(string $sender, string $senderPhone, string $targetPhone): string
    {
        $senderTrim = trim($sender);
        $targetTrim = trim($targetPhone);

        if ($senderTrim !== '' && str_contains($senderTrim, '@g.us')) {
            return $senderTrim;
        }
        if ($senderTrim !== '') {
            if (str_contains($senderTrim, '@s.whatsapp.net') || str_contains($senderTrim, ':')) {
                $clean = WhatsAppCommandService::normalizeWaPhone($senderTrim);
                if ($clean !== '') {
                    return $clean;
                }
            }

            return $senderTrim;
        }

        return $targetTrim;
    }

    /**
     * Kirim balasan webhook WA, fallback ke target grup bila JID DM invalid, dan catat error bila pengiriman gagal.
     *
     * @return array<string, mixed>
     */
    private static function sendWebhookReply(string $sender, string $senderPhone, string $targetPhone, string $replyText, string $inboxid): array
    {
        $phoneToSend = self::resolveReplyTarget($sender, $senderPhone, $targetPhone);
        if ($phoneToSend === '' || trim($replyText) === '') {
            return ['success' => false, 'message' => 'Nomor WhatsApp tujuan atau isi balasan kosong.'];
        }

        $cleanInbox = ($inboxid !== '' && $inboxid !== '0' && strtolower($inboxid) !== 'null') ? $inboxid : null;
        $sendRes = FonnteService::sendMessage($phoneToSend, $replyText, null, $cleanInbox);

        // Jika DM @lid ditolak Fonnte dan grup target tersedia, coba kirim ke grup target
        if (empty($sendRes['success'])
            && str_contains($phoneToSend, '@lid')
            && trim($targetPhone) !== ''
            && $phoneToSend !== trim($targetPhone)
            && FonnteService::isTargetError((string) ($sendRes['message'] ?? ''))) {
            $sendRes = FonnteService::sendMessage(trim($targetPhone), $replyText, null, null);
        }

        if (empty($sendRes['success'])) {
            $errMsg = (string) ($sendRes['message'] ?? 'unknown');
            Log::warning('Fonnte webhook reply failed: '.$errMsg);
            self::recordCronHeartbeat('Webhook WA', [
                'success' => false,
                'message' => $errMsg,
            ], true);
        }

        return $sendRes;
    }

    // Webhook Fonnte untuk menerima balasan chat dari member grup atau nomor user
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload = $request->all();
        if (empty($payload) || empty($payload['sender'])) {
            $raw = $request->getContent() ?: @file_get_contents('php://input');
            if ($raw) {
                $decoded = @json_decode($raw, true);
                if (is_array($decoded)) {
                    $payload = array_merge($decoded, $payload);
                }
            }
        }

        if ($request->isMethod('get') && trim((string) ($payload['message'] ?? $request->input('message', ''))) === '') {
            return response()->json([
                'status' => true,
                'message' => 'Webhook Fonnte aktif (gunakan POST untuk payload pesan masuk)',
            ]);
        }

        Log::info('Fonnte Webhook Received: '.json_encode($payload));

        // Abaikan webhook status pengiriman pesan (delivery receipt: sent, delivered, pending, failed)
        if (! empty($payload['status']) && in_array(strtolower($payload['status']), ['sent', 'delivered', 'pending', 'failed', 'read']) && empty($payload['message'])) {
            return response()->json(['status' => true, 'message' => 'Status delivery diabaikan']);
        }

        $sender = trim((string) ($payload['sender'] ?? $request->input('sender', '')));
        $member = trim((string) ($payload['member'] ?? ($payload['participant'] ?? ($payload['author'] ?? $request->input('member', '')))));
        $rawName = trim((string) ($payload['name'] ?? ($payload['pushname'] ?? ($request->input('name') ?: ''))));
        $message = trim((string) ($payload['message'] ?? $request->input('message', '')));
        $device = trim((string) ($payload['device'] ?? $request->input('device', '')));
        $inboxid = trim((string) ($payload['inboxid'] ?? $request->input('inboxid', '')));

        // Bersihkan angka untuk deteksi nomor bot sendiri
        $cleanDevice = preg_replace('/[^0-9]/', '', $device) ?? '';
        $cleanMember = WhatsAppCommandService::normalizeWaPhone($member);
        $cleanSenderRaw = preg_replace('/[^0-9]/', '', $sender) ?? '';
        $cleanSender = str_contains($sender, '@g.us') ? '' : WhatsAppCommandService::normalizeWaPhone($sender);
        $senderPhone = str_contains($sender, '@g.us') ? $cleanMember : $cleanSender;

        $botSnapDevice = preg_replace('/[^0-9]/', '', (string) (FonnteService::getCachedDeviceSnapshot()['device'] ?? '')) ?? '';

        /** @var WhatsAppCommandService $waCmd */
        $waCmd = app(WhatsAppCommandService::class);
        $resolvedIdentity = $waCmd->resolveDisplayIdentity($senderPhone, $rawName);
        $name = $resolvedIdentity['worker'];

        // 1. FILTER UTAMA ANTI-LOOPING: Abaikan jika pesan berisi teks template / balasan bot sendiri
        $botSignatures = [
            'BALASAN DITERIMA',
            'PANGGILAN PANEN',
            'PANEN SERENTAK',
            'Sent via fonnte.com',
            'Buka & Ceklis di Web',
            'Buka Dashboard',
            'Semangat macul',
            'rok-db.vercel.app',
            'PANDUAN KONTROL BOT',
            'TAMBAH CD KD',
            'JADWAL & STATUS FARM',
            'REKAP PENGERJAAN OPERATOR',
            'DAFTAR AKUN KD',
            'STATUS AKUN DIPERBARUI',
            'STATUS KD #',
            'GET READY KD',
            'SESI KD #',
            'KUNCI KD #',
            'MODE TIDUR KD',
            'DIBANGUNKAN',
            'BOT CD GLOBAL',
            'JEDA SIKLUS KD',
            'Auto-Failover: Bot beralih',
            'HITUNG RSS FORMAT WA',
            'TARGET KIRIM RSS',
            'STATUS TARGET KD #',
            'DAFTAR TARGET RSS',
            'RESET TARGET RSS',
            'Progres Target',
            'KIRIM RSS KD #',
            'ORDER RSS KD #',
            'STOK RSS MASUK KD #',
            'IDENTITAS WA BELUM TERHUBUNG',
            'PROFIL WA KAMU',
            'TAUTAN WA BERHASIL',
            'masih masa jeda',
            'belum terdaftar di database',
            'Tidak ada karakter di KD',
            'Belum ada karakter terdaftar',
            'Operator tersedia:',
            'selesai oleh *',
            '━━━━━━━━━━━━━━━━━',
        ];
        foreach ($botSignatures as $sig) {
            if (str_contains($message, $sig)) {
                return response()->json(['status' => true, 'message' => 'Abaikan pesan otomatis bot sendiri']);
            }
        }
        if (in_array(strtolower($rawName), ['bot rok', 'rokalth', 'bot'], true)) {
            return response()->json(['status' => true, 'message' => 'Abaikan pesan otomatis bot sendiri']);
        }

        // 2. Abaikan pesan dari nomor device bot sendiri KECUALI perintah eksplisit user (anti-looping tetap aman karena semua balasan bot terdeteksi $botSignatures)
        $knownBotNumbers = array_values(array_filter(array_unique([$cleanDevice, $botSnapDevice])));
        $isFromBotDevice = ($cleanMember !== '' && in_array($cleanMember, $knownBotNumbers, true))
            || ($cleanSender !== '' && in_array($cleanSender, $knownBotNumbers, true));
        $looksLikeExplicitCommand = str_starts_with($message, '!')
            || str_starts_with($message, '/')
            || (bool) preg_match('/^(?:done|selesai|panen|kelar|beres|otw|ready|kunci|lock|buka|unlock|tidur|bangun|tambah\s*cd|\+cd|set\s*cd|cek|jadwal|rekap|akun)\b/i', $message)
            || (bool) preg_match('/^(?:kd\s*#?|#)?\d{3,5}\s+(?:done|selesai|kelar|beres|otw|ready)\b/i', $message);
        if ($isFromBotDevice && ! $looksLikeExplicitCommand) {
            return response()->json(['status' => true, 'message' => 'Abaikan pesan sendiri dari bot']);
        }

        // 3. Debounce antrean duplikat pesan yang sama dalam 15 detik
        $debounceKey = 'fonnte_msg_'.md5($sender.'_'.$member.'_'.$message);
        if (Cache::has($debounceKey)) {
            return response()->json(['status' => true, 'message' => 'Pesan duplikat diabaikan (debounce)']);
        }
        Cache::put($debounceKey, true, now()->addSeconds(15));

        $targetPhone = (string) BotSetting::get('target_phone', '');
        if (! empty($targetPhone)) {
            $cleanTarget = preg_replace('/[^0-9]/', '', $targetPhone) ?? '';

            // Validasi apakah pesan berasal dari grup target, member grup target, atau japri langsung ke bot
            $isTargetGroup = ($cleanSenderRaw !== '' && $cleanTarget !== '' && $cleanSenderRaw === $cleanTarget)
                || str_contains($targetPhone, $sender)
                || ($cleanSenderRaw !== '' && str_contains($sender, $cleanTarget))
                || ($cleanTarget !== '' && str_contains($cleanSenderRaw, $cleanTarget));
            $isTargetDirect = ($member !== '' && str_contains($targetPhone, $member))
                || ($cleanMember !== '' && $cleanTarget !== '' && str_contains($cleanTarget, $cleanMember));
            $isSenderDirect = ($sender === $targetPhone)
                || ($cleanSender !== '' && $cleanTarget !== '' && $cleanSender === $cleanTarget);
            $isPrivateChat = ! str_contains($sender, '@g.us');

            if (! $isTargetGroup && ! $isTargetDirect && ! $isSenderDirect && ! $isPrivateChat) {
                return response()->json(['status' => true, 'message' => 'Pesan dari luar target diabaikan']);
            }
        }

        // Catat kontak WA pengirim agar Admin bisa melihat & menautkan nomor di Panel Admin
        $waCmd->recordSeenSender($senderPhone, $rawName, $message);

        // 4. Cek apakah pesan mengandung negasi / pembatalan untuk kalimat natural (contoh: "belum selesai 4180", "ga bisa otw")
        // Lewati guard ini untuk perintah eksplisit berawalan ! / / (misal "!lapor sventh banned Akun belum verified") atau blok RSS f/w/s/g
        $isPrefixedCmd = str_starts_with($message, '!') || str_starts_with($message, '/');
        $isRssBlockMsg = app(RssCalculatorService::class)->parseWhatsAppRssMessage($message) !== null;
        if (! $isPrefixedCmd && ! $isRssBlockMsg && preg_match('/\b(ga|gak|ngga|nggak|bukan|belum|blm|jangan|batal|cancel)\b/i', $message)) {
            return response()->json(['status' => true, 'message' => 'Pesan mengandung negasi/pembatalan, diabaikan']);
        }

        // 5. KONTROL PENUH VIA WHATSAPP (Panen/Selesai, +CD, Set CD, Get Ready, Kunci/Buka, Tidur/Bangun, Cek Jadwal/Rekap/Akun, Lapor Akun)
        $cmdResult = $waCmd->handle($message, $name, $senderPhone);
        if ($cmdResult !== null) {
            $hasReply = ! empty($cmdResult['reply']);
            $sendRes = $hasReply
                ? self::sendWebhookReply($sender, $senderPhone, $targetPhone, (string) $cmdResult['reply'], $inboxid)
                : ['success' => true];

            $cmdAction = (string) ($cmdResult['action'] ?? 'cmd');
            $replySent = $hasReply ? ! empty($sendRes['success']) : true;
            $skipProbeActions = ['help', 'bind_ok', 'whoami', 'status_all', 'status_single', 'recap', 'global_sleep'];
            $probeResult = (! $replySent || in_array($cmdAction, $skipProbeActions, true))
                ? ['notified_count' => 0]
                : self::probeAutoNotifyFromWebhook($sender, $request->isMethod('post'));

            $resp = [
                'status' => true,
                'command' => $cmdAction,
                'message' => 'Perintah WhatsApp diproses',
                'wa_sent' => $sendRes['success'] ?? false,
                'reply' => $cmdResult['reply'] ?? '',
                'auto_notify_probe' => $probeResult['notified_count'] ?? 0,
            ];
            if ($hasReply && ! $replySent) {
                $resp['wa_error'] = $sendRes['message'] ?? 'Gagal mengirim balasan WA via Fonnte';
            }

            return response()->json($resp);
        }

        // 2. Deteksi apakah pesan menyebut KD spesifik yang valid di database (contoh: "kd 4180 otw", "4180 siap", "#4180", "4180")
        $targetKds = [];
        if (preg_match_all('/(?:kd\s*#?|#)?\b(\d{3,5})\b/i', $message, $allKdMatches)) {
            foreach ($allKdMatches[1] as $rawKd) {
                $candidateKd = (int) $rawKd;
                if (Kingdom::where('kd_number', $candidateKd)->exists() || Character::where('kd_number', $candidateKd)->exists()) {
                    $targetKds[] = $candidateKd;
                }
            }
            $targetKds = array_values(array_unique($targetKds));
        }

        // 3. Deteksi kata kunci konfirmasi aksi joki yang jelas (HAPUS kata obrolan santai: gua, gw, saya, aku, on, iya, dah, bentar)
        $isActionKeyword = (bool) preg_match('/\b(otw+|otewe|siap+|siaap+|gas+|gass+|gaskeun|macul|login|handle|kerjakan|kerjain|panen|farming|farm|masuk|jalan)\b/i', $message);

        // Respons singkat spesifik (hanya jika pesan pendek <= 15 karakter)
        $trimmedMsg = trim(strtolower($message));
        $isShortAck = strlen($trimmedMsg) <= 15 && (bool) preg_match('/^(?:ok+|oke+|ok\s*siap|ok\s*gas|aman|siap\s*(?:min|gan|bang|bro|bos)?)$/i', $trimmedMsg);
        $hasTargetedAck = ! empty($targetKds) && (bool) preg_match('/\b(?:ok+|oke+|ready)\b/i', $message);

        $isAckKeyword = $isActionKeyword || $isShortAck || $hasTargetedAck;

        // Jika tidak ada nomor KD valid dan juga bukan kata kunci konfirmasi, tetap probe spam throttled lalu keluar tanpa menandai OTW
        if (empty($targetKds) && ! $isAckKeyword) {
            $probeResult = self::probeAutoNotifyFromWebhook($sender, $request->isMethod('post'));

            return response()->json([
                'status' => true,
                'message' => 'Bukan pesan konfirmasi KD',
                'auto_notify_probe' => $probeResult['notified_count'] ?? 0,
            ]);
        }

        $maxWorkMinutes = (int) BotSetting::get('max_work_minutes', 30);
        $spamOverdueInterval = (int) BotSetting::get('spam_overdue_interval', 15);

        // Evaluasi KD yang berstatus Siap Panen (readyCount > 0), atau bypass CD bila user explicitly bilang OTW/Gas/Siap ke KD spesifik
        $groupedByKD = Character::with('gameAccount')->get()->groupBy('kd_number')->sortKeys();
        $kingdoms = Kingdom::all()->keyBy('kd_number');

        $acknowledgedKds = [];

        foreach ($groupedByKD as $kd => $kChars) {
            $kdInt = (int) $kd;

            // Jika user menyebut KD spesifik, hanya proses KD tersebut
            if (! empty($targetKds) && ! in_array($kdInt, $targetKds, true)) {
                continue;
            }

            $kingdom = $kingdoms->get($kd);
            $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
            $cooldownMinutes = (int) round($cooldownHours * 60);

            // Hitung jumlah char yang siap panen
            $readyCount = 0;
            foreach ($kChars as $c) {
                if (! $c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($cooldownMinutes))) {
                    $readyCount++;
                }
            }

            // ATURAN 1: Bila masih cooldown (readyCount === 0), izinkan auto Get Ready HANYA jika user menyebut KD spesifik + kata aksi (misal: "otw 4190", "4190 otw", "gas 4190")
            $wasBypassedFromCd = false;
            if ($readyCount === 0) {
                $canForceReadyOnOtw = ! empty($targetKds) && in_array($kdInt, $targetKds, true) && $isAckKeyword && $kChars->count() > 0;
                if ($canForceReadyOnOtw) {
                    Character::where('kd_number', $kdInt)->update(['last_farmed_at' => null]);
                    $readyCount = $kChars->count();
                    $wasBypassedFromCd = true;

                    ActivityLog::record([
                        'actor_name' => $name,
                        'actor_role' => 'Operator',
                        'category' => 'Cooldown & Anti-Cheat',
                        'action' => 'get_ready_kd',
                        'kd_number' => $kdInt,
                        'target' => "KD #{$kdInt} (Auto via OTW WA)",
                        'summary' => "Auto Get Ready KD #{$kdInt} ({$readyCount} char siap panen) karena {$name} konfirmasi OTW saat masih CD",
                        'details' => [
                            'reset_count' => $readyCount,
                            'source' => 'whatsapp_otw_bypass_cd',
                            'raw_message' => mb_substr($message, 0, 200),
                        ],
                    ]);
                } else {
                    if ($kingdom && ($kingdom->replied_at || $kingdom->ready_since || ($kingdom->reminder_count ?? 0) > 0)) {
                        $kingdom->replied_at = null;
                        $kingdom->replied_by = null;
                        $kingdom->ready_since = null;
                        $kingdom->reminder_count = 0;
                        $kingdom->save();
                    }

                    continue;
                }
            }

            // ATURAN 2: TASK SEDANG JALAN (Sudah dibalas & masih dalam tenggat maxWorkMinutes)
            // Jika KD sudah dibalas joki dalam 30 menit terakhir dan belum overdue, jangan di-acknowledge berulang kali!
            $isCurrentlyWorking = $kingdom && $kingdom->replied_at && $kingdom->replied_at->greaterThan(now()->subMinutes($maxWorkMinutes));
            if (! $wasBypassedFromCd && $isCurrentlyWorking) {
                continue;
            }

            // ATURAN 3: ANTI-SPAM GUARD 5 MENIT
            if (! $wasBypassedFromCd && $kingdom && $kingdom->replied_at && $kingdom->replied_at->greaterThan(now()->subMinutes(5))) {
                continue;
            }

            // ATURAN 4: JIKA PESAN TIDAK MENYEBUT NOMOR KD SECARA SPESIFIK:
            // HANYA proses KD yang memang sedang dipanggil bot / aktif siap panen dalam 2 jam terakhir
            if (empty($targetKds)) {
                $hasActiveNotif = $kingdom && (
                    ($kingdom->last_notified_at && $kingdom->last_notified_at->greaterThanOrEqualTo(now()->subHours(2)))
                    || $kingdom->ready_since !== null
                );
                if (! $hasActiveNotif) {
                    continue;
                }
            }

            // Lolos semua kriteria -> Tandai KD sedang dikerjakan oleh joki
            if (! $kingdom) {
                $kingdom = Kingdom::firstOrCreate(['kd_number' => $kdInt]);
            }

            $kingdom->replied_at = now();
            $kingdom->replied_by = $name;
            if (! $kingdom->ready_since || $wasBypassedFromCd) {
                $kingdom->ready_since = now();
            }
            if ($wasBypassedFromCd) {
                $kingdom->reminder_count = 0;
            }
            $kingdom->save();

            $acknowledgedKds[] = [
                'kd' => $kdInt,
                'ready_count' => $readyCount,
                'auto_ready' => $wasBypassedFromCd,
            ];
        }

        // CATATAN: Fallback ke recentKingdom tanpa aksi spesifik dihapus.
        // Hanya KD yang siap panen, atau KD spesifik yang dikonfirmasi OTW/Gas saat CD, yang akan ditandai dikerjakan.

        // Jika ada KD yang diakui balasan, kirim balasan otomatis ke grup
        if (! empty($acknowledgedKds)) {
            $kdListStr = implode(', ', array_map(fn ($item) => "KD #{$item['kd']}", $acknowledgedKds));
            $autoReadyKds = array_values(array_filter($acknowledgedKds, fn ($item) => ! empty($item['auto_ready'])));
            $autoReadyLine = '';
            if (! empty($autoReadyKds)) {
                $autoStr = implode(', ', array_map(fn ($item) => "KD #{$item['kd']} ({$item['ready_count']} char)", $autoReadyKds));
                $autoReadyLine = "⚡ *Auto Get Ready (Bypass CD):* {$autoStr} → Siap Panen!\n";
            }

            $replyMsg = "👍 *BALASAN DITERIMA DARI {$name}!* 🎯\n";
            $replyMsg .= "━━━━━━━━━━━━━━━━━\n";
            $replyMsg .= "🏰 *Target:* {$kdListStr}\n";
            $replyMsg .= $autoReadyLine;
            $replyMsg .= "⏳ *Status:* Ditandai sedang dikerjakan!\n";
            $replyMsg .= "⏱️ *Tenggat Waktu:* {$maxWorkMinutes} Menit dari sekarang.\n";
            $replyMsg .= "━━━━━━━━━━━━━━━━━\n";
            $replyMsg .= '🔗 *Buka & Ceklis di Web:* '.$this->getDashboardUrl()."\n";
            $replyMsg .= "_Jika dalam {$maxWorkMinutes} menit belum selesai/diceklis di web, bot akan spam tiap {$spamOverdueInterval} menit. Semangat macul!_ 🌾🚜";
            if (! $resolvedIdentity['matched']) {
                $replyMsg .= "\n_ℹ️ Identitas WA belum terhubung: ketik *!saya <NamaOperator>* agar bot tidak tertukar orang._";
            }

            $sendRes = self::sendWebhookReply($sender, $senderPhone, $targetPhone, $replyMsg, $inboxid);
            $resp = [
                'status' => true,
                'message' => 'Webhook berhasil diproses: balasan joki diterima',
                'acknowledged_kds' => $acknowledgedKds,
                'wa_sent' => $sendRes['success'] ?? false,
            ];
            if (empty($sendRes['success'])) {
                $resp['wa_error'] = $sendRes['message'] ?? 'Gagal mengirim balasan OTW via Fonnte';
            }

            return response()->json($resp);
        }

        $probeResult = self::probeAutoNotifyFromWebhook($sender, $request->isMethod('post'));

        return response()->json([
            'status' => true,
            'message' => 'Tidak ada panggilan panen aktif yang membutuhkan balasan saat ini',
            'acknowledged_kds' => [],
            'auto_notify_probe' => $probeResult['notified_count'] ?? 0,
        ]);
    }

    // Heartbeat Auto-Notify: Dipanggil oleh browser satset.js atau external cron (/api/bot/cron)
    public function checkAndAutoNotify(Request $request): JsonResponse
    {
        $gameCtrl = app(GameAccountController::class);
        $worker = $gameCtrl->getActiveWorker($request);
        $source = self::detectTriggerSource($request, $worker);

        $result = self::evaluateAndNotifyKingdoms($worker);
        $cronMeta = self::recordCronHeartbeat($source, $result);
        $statusCode = ($result['success'] ?? true) ? 200 : 502;

        return response()->json(array_merge($result, [
            'trigger_source' => $source,
            'cron_meta' => $cronMeta,
        ]), $statusCode);
    }

    /**
     * Core Engine: Mengevaluasi status semua KD dan mengirim notifikasi / spam gabungan (Single Chat).
     *
     * Aturan Kerja Bot:
     *  1. Jam Hening (Quiet Hours): 00:00 s/d 08:00 WIB spam berhenti dan mulai lagi pukul 08:00 WIB.
     *  2. Single Batched Message: Semua KD yang butuh perhatian digabung ke dalam 1 pesan WA tunggal (hemat kuota token).
     *  3. Cooldown Selaras (Mengikuti yang paling baru):
     *     - Jika ada KD yang baru ready, kirim 1 chat gabungan (menyertakan KD yang sedang menunggu).
     *     - Seluruh KD dalam chat tersebut disetel ulang waktu notifikasinya ke waktu kirim terbaru.
     *     - Spam pengingat berikutnya baru akan dikirim 30 menit (atau 15 menit overdue) dari waktu pesan terbaru!
     *  4. Anti-Concurrency Guard: Menahan spam beruntun dalam 90 detik dari tab browser atau cron simultan.
     */
    /**
     * Kirim rekap pengerjaan operator otomatis tepat pada jam malam yang diatur admin (default 00:00 WIB),
     * atau kirim manual jika $forceManual = true.
     *
     * @return array<string, mixed>
     */
    public static function maybeSendMidnightRecap(bool $forceManual = false, ?string $reportDateWib = null): array
    {
        try {
            BotSetting::warm();
            $recapService = app(OperatorRecapService::class);
            $settings = $recapService->getSettings();

            $nowWib = now()->setTimezone(OperatorRecapService::TZ);
            $recapHour = $settings['daily_recap_hour'];

            if (! $forceManual) {
                if (! $settings['daily_recap_enabled']) {
                    return ['sent' => false, 'reason' => 'disabled'];
                }
                if ((int) $nowWib->format('G') !== $recapHour) {
                    return ['sent' => false, 'reason' => 'not_recap_hour'];
                }
            }

            if ($reportDateWib === null) {
                if ($forceManual) {
                    $reportDateWib = $nowWib->toDateString();
                } else {
                    // Jika jam kirim di jendela dini hari (00:00 - 05:59 WIB), laporkan pengerjaan hari yang baru selesai
                    $reportDateWib = ($recapHour < 6)
                        ? $nowWib->copy()->subDay()->toDateString()
                        : $nowWib->toDateString();
                }
            }

            if (! $forceManual && BotSetting::get('daily_recap_last_sent_date') === $reportDateWib) {
                return ['sent' => false, 'reason' => 'already_sent_today', 'date' => $reportDateWib];
            }

            $phone = BotSetting::get('target_phone');
            $tokenPool = FonnteService::getTokenPool();
            if (empty($phone) || empty($tokenPool)) {
                return ['sent' => false, 'reason' => 'missing_wa_credentials'];
            }

            if (! $forceManual && ! Cache::add("daily_recap_lock_{$reportDateWib}", true, 120)) {
                return ['sent' => false, 'reason' => 'locked'];
            }

            $recap = $recapService->buildRecapData($reportDateWib);
            $message = $recapService->formatWhatsAppRecapMessage($recap);

            $res = FonnteService::sendMessage($phone, $message);
            if (! ($res['success'] ?? false)) {
                return [
                    'sent' => false,
                    'reason' => 'fonnte_failed',
                    'message' => $res['message'] ?? 'Gagal kirim pesan rekap ke WA',
                ];
            }

            if (! $forceManual) {
                BotSetting::set('daily_recap_last_sent_date', $reportDateWib);
            }
            BotSetting::set('daily_recap_last_sent_at', $nowWib->format('d M Y H:i').' WIB');

            ActivityLog::record([
                'actor_name' => $forceManual && auth()->check() ? auth()->user()->name : 'Bot System',
                'actor_role' => $forceManual && auth()->check() ? (auth()->user()->isAdmin() ? 'Admin' : 'Operator') : 'System',
                'category' => 'Bot WA',
                'action' => $forceManual ? 'kirim_rekap_manual' : 'kirim_rekap_malam',
                'target' => "Rekap {$recap['periods']['day_label']}",
                'summary' => ($forceManual ? 'Kirim manual' : 'Bot otomatis kirim')." rekap operator tgl {$recap['periods']['day_label']} (Total 1 Hari: {$recap['totals']['daily_macul']}x)",
                'details' => [
                    'report_date' => $reportDateWib,
                    'daily_total' => $recap['totals']['daily_macul'],
                    'weekly_total' => $recap['totals']['weekly_macul'],
                    'monthly_total' => $recap['totals']['monthly_macul'],
                ],
            ]);

            return [
                'sent' => true,
                'date' => $reportDateWib,
                'message' => 'Rekap operator berhasil dikirim ke grup WhatsApp!',
            ];
        } catch (\Throwable $e) {
            Log::warning('Midnight recap error: '.$e->getMessage());

            return ['sent' => false, 'reason' => 'exception', 'message' => $e->getMessage()];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function evaluateAndNotifyKingdoms(?string $worker = null): array
    {
        $recapStatus = self::maybeSendMidnightRecap(false);
        $recapError = (($recapStatus['reason'] ?? '') === 'fonnte_failed')
            ? ($recapStatus['message'] ?? 'Gagal kirim rekap malam ke Fonnte')
            : null;

        $isAuto = BotSetting::getBoolean('is_auto_notify', true);
        if (! $isAuto) {
            return array_filter([
                'success' => true,
                'auto_enabled' => false,
                'notified_count' => 0,
                'notified_kds' => [],
                'daily_recap' => $recapStatus,
                'recap_error' => $recapError,
            ], static fn ($v) => $v !== null);
        }

        // 1. CEK JAM HENING (QUIET HOURS: 00:00 - 08:00 WIB)
        if (self::isQuietHours()) {
            return array_filter([
                'success' => true,
                'auto_enabled' => true,
                'quiet_hours' => true,
                'message' => 'Bot sedang dalam mode jam hening malam (00:00 - 08:00 WIB). Spam dinonaktifkan.',
                'notified_count' => 0,
                'notified_kds' => [],
                'daily_recap' => $recapStatus,
                'recap_error' => $recapError,
            ], static fn ($v) => $v !== null);
        }

        $phone = BotSetting::get('target_phone');
        $tokenPool = FonnteService::getTokenPool();
        if (empty($phone) || empty($tokenPool)) {
            return ['success' => false, 'auto_enabled' => true, 'message' => 'Token atau Nomor WA belum diset', 'notified_count' => 0, 'notified_kds' => []];
        }

        // Concurrency Guard: jangan kirim pesan jika pesan gabungan baru saja dikirim < 90 detik lalu
        $lastSentIso = BotSetting::get('bot_last_bundled_sent_at');
        if ($lastSentIso) {
            try {
                $lastSentTime = Carbon::parse($lastSentIso);
                if ($lastSentTime->greaterThan(now()->subSeconds(90))) {
                    return [
                        'success' => true,
                        'auto_enabled' => true,
                        'throttled' => true,
                        'message' => 'Notifikasi bot baru saja dikirim dalam 90 detik terakhir.',
                        'notified_count' => 0,
                        'notified_kds' => [],
                    ];
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $groupedByKD = Character::with('gameAccount')->get()->groupBy('kd_number')->sortKeys();
        $kingdoms = Kingdom::all()->keyBy('kd_number');

        $spamUnrepliedInterval = (int) BotSetting::get('spam_unreplied_interval', 30);
        $maxWorkMinutes = (int) BotSetting::get('max_work_minutes', 30);
        $spamOverdueInterval = (int) BotSetting::get('spam_overdue_interval', 15);

        $unrepliedCandidates = [];
        $overdueCandidates = [];

        $hasNewReadyTrigger = false;
        $hasNewOverdueTrigger = false;

        foreach ($groupedByKD as $kd => $kChars) {
            // Cek apakah KD ini dimatikan/dijeda oleh admin (Mode Tidur KD)
            $isKdMuted = BotSetting::getBoolean("kd_mute_{$kd}", false);
            if ($isKdMuted) {
                continue;
            }

            $kingdom = $kingdoms->get($kd);
            $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
            $cooldownMinutes = (int) round($cooldownHours * 60);

            // ANTI-SPAM GUARD: Jika KD ini baru saja dibalas dalam 5 menit terakhir, abaikan
            if ($kingdom && $kingdom->replied_at && $kingdom->replied_at->greaterThan(now()->subMinutes(5))) {
                continue;
            }

            $readyCount = 0;
            $latestFarmedAt = null;

            foreach ($kChars as $c) {
                if ($c->last_farmed_at) {
                    if ($latestFarmedAt === null || $c->last_farmed_at->greaterThan($latestFarmedAt)) {
                        $latestFarmedAt = $c->last_farmed_at;
                    }
                }
                if (! $c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($cooldownMinutes))) {
                    $readyCount++;
                }
            }

            // KASUS 0: Semua char masih cooldown -- bersihkan state KD
            if ($readyCount === 0) {
                if ($kingdom && ($kingdom->replied_at || $kingdom->ready_since || ($kingdom->reminder_count ?? 0) > 0 || $kingdom->last_notified_at)) {
                    $kingdom->replied_at = null;
                    $kingdom->replied_by = null;
                    $kingdom->ready_since = null;
                    $kingdom->reminder_count = 0;
                    $kingdom->last_notified_at = null;
                    $kingdom->save();
                }

                continue;
            }

            // Pastikan record Kingdom ada
            if (! $kingdom) {
                $kingdom = Kingdom::firstOrCreate(['kd_number' => $kd]);
            }

            // Deteksi siklus farm baru: jika latestFarmedAt >= ready_since, char baru selesai panen & cooldown lagi
            // Jangan reset replied_at apabila operator masih dalam masa toleransi pengerjaan (panen bertahap per char)
            $isWithinWorkGrace = $kingdom->replied_at !== null
                && $kingdom->replied_at->greaterThan(now()->subMinutes($maxWorkMinutes));
            $isNewCycle = $latestFarmedAt && ! $isWithinWorkGrace && (
                $kingdom->ready_since === null
                || $kingdom->ready_since->lte($latestFarmedAt)
            );

            if ($isNewCycle) {
                $kingdom->ready_since = now();
                $kingdom->reminder_count = 0;
                $kingdom->last_notified_at = null;
                $kingdom->replied_at = null;
                $kingdom->replied_by = null;
                $kingdom->save();
            } elseif ($kingdom->ready_since === null) {
                $kingdom->ready_since = now();
                $kingdom->reminder_count = 0;
                $kingdom->save();
            }

            $lastNotified = $kingdom->last_notified_at;
            $repliedAt = $kingdom->replied_at;

            // KASUS A: Belum dibalas (replied_at === null)
            if ($repliedAt === null) {
                $minsSinceReady = (int) round(now()->diffInMinutes($kingdom->ready_since, true));
                $minsSinceLastNotif = $lastNotified ? (int) round(now()->diffInMinutes($lastNotified, true)) : null;

                $isNewReady = ($lastNotified === null);
                if ($isNewReady) {
                    $hasNewReadyTrigger = true;
                }

                $unrepliedCandidates[] = [
                    'category' => 'unreplied',
                    'kd' => $kd,
                    'ready_count' => $readyCount,
                    'total_chars' => $kChars->count(),
                    'cooldown_hours' => $cooldownHours,
                    'kingdom' => $kingdom,
                    'mins_since_ready' => $minsSinceReady,
                    'mins_since_last_notif' => $minsSinceLastNotif,
                    'is_new_ready' => $isNewReady,
                    'reminder_count' => (int) ($kingdom->reminder_count ?? 0),
                ];
            }
            // KASUS B: Sudah dibalas (replied_at !== null)
            else {
                $minsSinceReply = (int) round(now()->diffInMinutes($repliedAt, true));

                // Jika sudah melewati batas toleransi waktu pengerjaan -> OVERDUE!
                if ($minsSinceReply >= $maxWorkMinutes) {
                    $minsOverdue = $minsSinceReply - $maxWorkMinutes;
                    $minsSinceLastNotif = $lastNotified ? (int) round(now()->diffInMinutes($lastNotified, true)) : null;

                    // Waktu mulai overdue = repliedAt + maxWorkMinutes
                    $overdueStartTime = $repliedAt->copy()->addMinutes($maxWorkMinutes);
                    $isNewOverdue = ($lastNotified === null || $lastNotified->lt($overdueStartTime));

                    if ($isNewOverdue) {
                        $hasNewOverdueTrigger = true;
                    }

                    $overdueCandidates[] = [
                        'category' => 'overdue',
                        'kd' => $kd,
                        'ready_count' => $readyCount,
                        'total_chars' => $kChars->count(),
                        'cooldown_hours' => $cooldownHours,
                        'kingdom' => $kingdom,
                        'mins_since_reply' => $minsSinceReply,
                        'mins_overdue' => $minsOverdue,
                        'replied_by' => $kingdom->replied_by ?: 'Anggota Tim',
                        'mins_since_last_notif' => $minsSinceLastNotif,
                        'is_new_overdue' => $isNewOverdue,
                        'reminder_count' => (int) ($kingdom->reminder_count ?? 0),
                    ];
                }
            }
        }

        // EVALUASI APAKAH SAATNYA MENGIRIM PESAN GABUNGAN:
        // 1. Untuk Unreplied: ada yang baru ready, ATAU kandidat paling lama menunggu >= interval
        $unrepliedDue = ! empty($unrepliedCandidates) && (
            $hasNewReadyTrigger
            || self::hasElapsedSinceLastNotif($unrepliedCandidates, $spamUnrepliedInterval)
        );

        // 2. Untuk Overdue: ada yang baru overdue, ATAU kandidat paling lama menunggu >= interval
        $overdueDue = ! empty($overdueCandidates) && (
            $hasNewOverdueTrigger
            || self::hasElapsedSinceLastNotif($overdueCandidates, $spamOverdueInterval)
        );

        // Jika tidak ada yang jatuh tempo kirim, keluar tanpa kirim apa-apa
        if (! $unrepliedDue && ! $overdueDue) {
            return [
                'success' => true,
                'auto_enabled' => true,
                'notified_count' => 0,
                'notified_kds' => [],
                'unreplied_count' => count($unrepliedCandidates),
                'overdue_count' => count($overdueCandidates),
            ];
        }

        // Urutkan kandidat: yang baru ready / baru overdue di atas agar langsung diperhatikan joki
        usort($unrepliedCandidates, function ($a, $b) {
            if ($a['is_new_ready'] !== $b['is_new_ready']) {
                return $b['is_new_ready'] <=> $a['is_new_ready'];
            }

            return $b['mins_since_ready'] <=> $a['mins_since_ready'];
        });

        usort($overdueCandidates, function ($a, $b) {
            if ($a['is_new_overdue'] !== $b['is_new_overdue']) {
                return $b['is_new_overdue'] <=> $a['is_new_overdue'];
            }

            return $b['mins_overdue'] <=> $a['mins_overdue'];
        });

        // Bangun 1 pesan WA gabungan tunggal
        $bundledMsg = self::buildBundledNotificationText(
            $unrepliedCandidates,
            $overdueCandidates,
            $spamUnrepliedInterval,
            $spamOverdueInterval,
            $maxWorkMinutes,
            $worker
        );

        // Kirim HANYA 1 CHAT ke WhatsApp via Fonnte (dengan auto-failover token cadangan bila limit)
        $res = FonnteService::sendMessage($phone, $bundledMsg);

        if (! $res['success']) {
            $errReason = $res['message'] ?? 'Gagal mengirim pesan via Fonnte';
            Log::warning("Bot Auto-Notify bundled message failed: {$errReason}");
            $deviceHealth = FonnteService::checkDeviceStatus();

            return [
                'success' => false,
                'message' => $errReason,
                'device_health' => $deviceHealth,
                'notified_count' => 0,
                'notified_kds' => [],
            ];
        }

        // Berhasil terkirim!
        // Perbarui last_notified_at & reminder_count untuk SEMUA KD yang masuk dalam chat gabungan ini
        // Sehingga CD spam pengingat berikutnya otomatis mengikuti waktu paling baru!
        $notifiedKds = [];
        $now = now();

        foreach ($unrepliedCandidates as $c) {
            $kdModel = $c['kingdom'];
            $kdModel->last_notified_at = $now;
            $kdModel->reminder_count = ($kdModel->reminder_count ?? 0) + 1;
            $kdModel->save();

            $notifiedKds[] = [
                'kd' => $c['kd'],
                'ready_count' => $c['ready_count'],
                'type' => ! empty($c['is_new_ready']) ? 'initial_ready' : 'spam_unreplied',
                'reminder_count' => $kdModel->reminder_count,
                'delay_minutes' => $c['mins_since_ready'],
            ];
        }

        foreach ($overdueCandidates as $c) {
            $kdModel = $c['kingdom'];
            $kdModel->last_notified_at = $now;
            $kdModel->reminder_count = ($kdModel->reminder_count ?? 0) + 1;
            $kdModel->save();

            $notifiedKds[] = [
                'kd' => $c['kd'],
                'ready_count' => $c['ready_count'],
                'type' => ! empty($c['is_new_overdue']) ? 'initial_overdue' : 'spam_overdue',
                'reminder_count' => $kdModel->reminder_count,
                'delay_minutes' => $c['mins_overdue'],
            ];
        }

        BotSetting::set('bot_last_bundled_sent_at', $now->toIso8601String());

        return [
            'success' => true,
            'auto_enabled' => true,
            'bundled' => true,
            'message' => 'Notifikasi gabungan 1 chat berhasil dikirim ke grup WhatsApp!',
            'notified_count' => count($notifiedKds),
            'notified_kds' => $notifiedKds,
        ];
    }

    /**
     * Format pesan WhatsApp Tunggal (Bundled Single Chat) untuk semua KD yang butuh perhatian.
     * Menggabungkan KD Siap Panen (Belum Dibalas) dan KD Overdue dalam 1 pesan hemat token Fonnte.
     *
     * @param  list<array<string, mixed>>  $unrepliedList
     * @param  list<array<string, mixed>>  $overdueList
     */
    protected static function buildBundledNotificationText(
        array $unrepliedList,
        array $overdueList,
        int $spamUnrepliedInterval,
        int $spamOverdueInterval,
        int $maxWorkMinutes,
        ?string $worker = null
    ): string {
        $nowStr = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB';
        $currentUrl = self::resolveDashboardUrl();

        $hasUnreplied = ! empty($unrepliedList);
        $hasOverdue = ! empty($overdueList);

        if ($hasUnreplied && $hasOverdue) {
            $text = "🚨 *PANGGILAN PANEN & PERINGATAN OVERDUE* 🚨\n";
        } elseif ($hasOverdue) {
            $text = "🔥 *PERINGATAN OVERDUE: BELUM DICEKLIS SELESAI* 🔥\n";
        } else {
            $text = "🚨 *PANGGILAN PANEN FARM RoK (AUTO BOT)* 🚨\n";
        }

        $text .= "━━━━━━━━━━━━━━━━━\n";
        $text .= "⏰ *Waktu:* {$nowStr}\n\n";

        // 1. Bagian KD Siap Panen (Belum Dibalas)
        if ($hasUnreplied) {
            $countU = count($unrepliedList);
            $text .= "🟢 *SIAP PANEN (BELUM DIBALAS) — {$countU} KD:*\n";

            foreach ($unrepliedList as $item) {
                $kd = $item['kd'];
                $readyCount = $item['ready_count'];
                $cdHours = $item['cooldown_hours'];
                $cdStr = ((float) $cdHours == (int) $cdHours) ? (int) $cdHours : $cdHours;
                $minsReady = $item['mins_since_ready'];
                $isNew = $item['is_new_ready'];

                if ($isNew || $minsReady <= 2) {
                    $statusStr = '✨ Baru Saja Siap';
                } else {
                    $statusStr = "⏳ Menunggu Balasan: {$minsReady} Menit";
                }

                $text .= "• *KD #{$kd}*: {$readyCount} Char Siap ({$statusStr})\n";
            }
            $text .= "\n";
        }

        // 2. Bagian KD Overdue (Lewat batas waktu pengerjaan)
        if ($hasOverdue) {
            $countO = count($overdueList);
            $text .= "🔥 *OVERDUE (> {$maxWorkMinutes}m BELUM SELESAI) — {$countO} KD:*\n";

            foreach ($overdueList as $item) {
                $kd = $item['kd'];
                $readyCount = $item['ready_count'];
                $minsOverdue = $item['mins_overdue'];
                $repliedBy = $item['replied_by'] ?: 'Anggota Tim';
                $isNew = $item['is_new_overdue'];

                if ($isNew || $minsOverdue <= 2) {
                    $statusStr = "⚠️ Baru Lewat Batas {$maxWorkMinutes} Menit";
                } else {
                    $statusStr = "🚨 Terlambat: {$minsOverdue} Menit";
                }

                $text .= "• *KD #{$kd}*: {$readyCount} Char ({$statusStr} | Dibalas {$repliedBy})\n";
            }
            $text .= "\n";
        }

        $text .= "━━━━━━━━━━━━━━━━━\n";
        $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";

        if ($hasUnreplied && $hasOverdue) {
            $text .= "💬 _Ketik balasan (misal: *otw*) untuk KD siap panen, dan segera ceklis selesai di web untuk KD overdue!_ 🌾🚜\n";
        } elseif ($hasOverdue) {
            $text .= "💬 _Segera ceklis selesai panen di dashboard agar bot berhenti spam tiap {$spamOverdueInterval} menit!_ 🚜🌾\n";
        } else {
            $firstKd = $unrepliedList[0]['kd'] ?? '';
            $text .= "💬 _Ketik balasan di WA (contoh: *otw* atau *otw {$firstKd}*) agar bot tidak spam tiap {$spamUnrepliedInterval} menit!_ 🌾🚜\n";
        }

        $text .= '@all';

        return $text;
    }

    // Format pesan: Notif Siap Panen Pertama atau Spam jika belum dibalas
    protected static function buildReadyOrSpam5Text(int $kd, int $readyCount, int $totalChars, float $cooldownHours, Kingdom $kingdom, bool $isSpam, ?string $worker = null, int $spamInterval = 15): string
    {
        $currentUrl = self::resolveDashboardUrl();
        $cdStr = ((float) $cooldownHours == (int) $cooldownHours) ? (int) $cooldownHours : $cooldownHours;

        if ($isSpam) {
            $minsSinceReady = $kingdom->ready_since ? abs((int) round(now()->diffInMinutes($kingdom->ready_since))) : $spamInterval;
            $count = ($kingdom->reminder_count ?? 0) + 1;

            $text = "⚠️ *SPAM PENGINGAT #{$count} (BELUM ADA BALASAN)* ⚠️\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🏰 *Kingdom:* KD #{$kd}\n";
            $text .= "⏳ *Status:* SUDAH SIAP PANEN!\n";
            $text .= "🚨 *Keterangan:* Sudah {$minsSinceReady} menit siap panen, tapi *BELUM ADA YANG MEMBALAS WA*!\n";
            $text .= "👥 *Total Char:* {$readyCount} Char Siap Macul\n";
            $text .= "⏱️ *Siklus:* Tiap {$cdStr} Jam\n";
            $text .= "@all\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
            $text .= "💬 _Ketik balasan di WA (contoh: 'otw' / 'siap') untuk mematikan spam {$spamInterval} menit ini!_ ⏰";
        } else {
            $text = "🚨 *PANGGILAN PANEN FARM RoK (AUTO BOT)* 🚨\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🏰 *Kingdom:* KD #{$kd}\n";
            $text .= "✅ *Status:* SUDAH SIAP PANEN!\n";
            $text .= "👥 *Total Char:* {$readyCount} Char Siap Panen\n";
            $text .= "⏱️ *Siklus:* Tiap {$cdStr} Jam\n";
            $text .= "@all\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
            $text .= "💬 _Balas chat ini di grup (misal: 'otw') agar bot tidak spam tiap {$spamInterval} menit!_ 🌾🚜";
        }

        return $text;
    }

    // Format pesan: Spam Overdue (Sudah dibalas tapi > maxWorkMinutes belum diceklis selesai)
    protected static function buildOverdueSpam5Text(int $kd, int $readyCount, int $totalChars, float $cooldownHours, Kingdom $kingdom, int $minsSinceReply, int $maxWorkMinutes = 30, int $spamOverdueInterval = 5): string
    {
        $currentUrl = self::resolveDashboardUrl();
        $cdStr = ((float) $cooldownHours == (int) $cooldownHours) ? (int) $cooldownHours : $cooldownHours;
        $repliedBy = $kingdom->replied_by ?: 'Anggota Tim';
        $count = ($kingdom->reminder_count ?? 0) + 1;

        $text = "🔥 *PERINGATAN URGENT: BELUM SELESAI DICEKLIS! #{$count}* 🔥\n";
        $text .= "━━━━━━━━━━━━━━━━━\n";
        $text .= "🏰 *Kingdom:* KD #{$kd}\n";
        $text .= "⚠️ *Status:* OVERDUE (> {$maxWorkMinutes} Menit)!\n";
        $text .= "👤 *Dibalas Oleh:* {$repliedBy} ({$minsSinceReply} menit lalu)\n";
        $text .= "🚨 *Keterangan:* Sudah di-reply {$maxWorkMinutes} menit lalu tapi *BELUM DIKELARIN / DICEKLIS* di web!\n";
        $text .= "👥 *Sisa Char Belum Panen:* {$readyCount} Char\n";
        $text .= "⏱️ *Siklus:* Tiap {$cdStr} Jam\n";
        $text .= "@all\n";
        $text .= "━━━━━━━━━━━━━━━━━\n";
        $text .= "🔗 *Buka & Ceklis di Web:* {$currentUrl}\n";
        $text .= "_Bot akan spam setiap {$spamOverdueInterval} menit sampai KD ini dikelarin / diceklis selesai panen!_ 🌾🚜";

        return $text;
    }

    // Helper format teks pesan 1 KD manual
    protected function buildSingleKdText(int $kd, int $readyCount, int $totalChars, float $cooldownHours, ?CarbonInterface $maxCooldownEnd, ?string $worker = null): string
    {
        $currentUrl = $this->getDashboardUrl();
        $cdStr = ((float) $cooldownHours == (int) $cooldownHours) ? (int) $cooldownHours : $cooldownHours;
        $spamUnrepliedInterval = (int) BotSetting::get('spam_unreplied_interval', 30);

        if ($readyCount > 0 || ! $maxCooldownEnd || now()->greaterThanOrEqualTo($maxCooldownEnd)) {
            $text = "🚨 *PANGGILAN PANEN FARM RoK (AUTO BOT)* 🚨\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🏰 *Kingdom:* KD #{$kd}\n";
            $text .= "✅ *Status:* SUDAH SIAP PANEN!\n";
            $text .= "👥 *Total Char:* {$readyCount} Char Siap\n";
            $text .= "⏱️ *Siklus:* Tiap {$cdStr} Jam\n";
            $text .= "@all\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
            $text .= "💬 _Balas chat ini di grup (misal: 'otw') agar bot tidak spam tiap {$spamUnrepliedInterval} menit!_ 🌾🚜";
        } else {
            $sisaMenit = abs((int) round(now()->diffInMinutes($maxCooldownEnd)));
            $jam = floor($sisaMenit / 60);
            $menit = $sisaMenit % 60;
            $sisaStr = ($jam > 0 ? "{$jam} Jam " : '')."{$menit} Menit";
            $jamSelesai = $maxCooldownEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i').' WIB';

            $text = "🔔 *PENGINGAT JADWAL FARM RoK* 🔔\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🏰 *Kingdom:* KD #{$kd}\n";
            $text .= "⏳ *Status:* Sedang Masa Jeda (Cooldown)\n";
            $text .= "⏱️ *Sisa Waktu:* {$sisaStr} lagi\n";
            $text .= "🎯 *Estimasi Siap:* pk {$jamSelesai}\n";
            $text .= "👥 *Target Char:* {$totalChars} Char\n";
            $text .= "⏱️ *Siklus:* Tiap {$cdStr} Jam\n";
            $text .= "@all\n";
            $text .= "━━━━━━━━━━━━━━━━━\n";
            $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
            $text .= "_Pesan dari Bot RoK Joki. Set alarm jam {$jamSelesai}!_ ⏰";
        }

        return $text;
    }

    // Helper format teks pesan Semua KD
    protected function buildAllKdsText(?string $worker = null): string
    {
        $nowStr = now()->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB';
        $currentUrl = $this->getDashboardUrl();

        $groupedByKD = Character::with('gameAccount')->get()->groupBy('kd_number')->sortKeys();
        $kingdoms = Kingdom::all()->keyBy('kd_number');

        $readyList = [];
        $cooldownList = [];

        foreach ($groupedByKD as $kNum => $kChars) {
            $kdCdHours = isset($kingdoms[$kNum]) ? (float) $kingdoms[$kNum]->cooldown_hours : 4.0;
            $kdCdMinutes = (int) round($kdCdHours * 60);
            $rCount = 0;
            $maxEnd = null;

            foreach ($kChars as $kc) {
                if (! $kc->last_farmed_at || now()->greaterThanOrEqualTo($kc->last_farmed_at->copy()->addMinutes($kdCdMinutes))) {
                    $rCount++;
                } else {
                    $e = $kc->last_farmed_at->copy()->addMinutes($kdCdMinutes);
                    if ($maxEnd === null || $e->greaterThan($maxEnd)) {
                        $maxEnd = $e;
                    }
                }
            }

            if ($rCount > 0 || ! $maxEnd) {
                $readyList[] = "• *KD #{$kNum}*: ".($rCount ?: $kChars->count()).' Char Siap Panen!';
            } else {
                $sisaM = abs((int) round(now()->diffInMinutes($maxEnd)));
                $j = floor($sisaM / 60);
                $m = $sisaM % 60;
                $sStr = ($j > 0 ? "{$j}j " : '')."{$m}m";
                $cooldownList[] = "• *KD #{$kNum}*: Tunggu {$sStr} (pk ".$maxEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i').' WIB)';
            }
        }

        $text = "📋 *REKAP PENGINGAT JADWAL FARM RoK (AUTO BOT)* 📋\n";
        $text .= "🗓️ *Waktu:* {$nowStr}\n";
        $text .= "━━━━━━━━━━━━━━━━━\n\n";

        if (! empty($readyList)) {
            $text .= '🟢 *SIAP PANEN (READY - '.count($readyList)." KD):*\n";
            $text .= implode("\n", $readyList)."\n\n";
        } else {
            $text .= "🟢 *SIAP PANEN:* (Semua KD sedang masa jeda)\n\n";
        }

        if (! empty($cooldownList)) {
            $text .= '⏳ *SEDANG JEDA (COOLDOWN - '.count($cooldownList)." KD):*\n";
            $text .= implode("\n", $cooldownList)."\n\n";
        }

        $text .= "@all\n";
        $text .= "━━━━━━━━━━━━━━━━━\n";
        $text .= "🔗 *Buka Dashboard:* {$currentUrl}\n";
        $text .= '_Kirim otomatis oleh Bot RoK Joki Fonnte!_ 🌾🚜';

        return $text;
    }

    /**
     * Cek apakah kandidat terlama dalam kelompok sudah mencapai jeda spam yang ditentukan.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     */
    protected static function hasElapsedSinceLastNotif(array $candidates, int $intervalMinutes): bool
    {
        $maxElapsed = null;
        foreach ($candidates as $c) {
            $elapsed = $c['mins_since_last_notif'] ?? null;
            if ($elapsed !== null && ($maxElapsed === null || $elapsed > $maxElapsed)) {
                $maxElapsed = (int) $elapsed;
            }
        }

        return $maxElapsed !== null && $maxElapsed >= max(1, $intervalMinutes - 1);
    }

    // Helper ambil URL dashboard publik yang bisa diakses langsung via WA
    protected function getDashboardUrl(): string
    {
        return self::resolveDashboardUrl();
    }

    protected static function resolveAppEndpointUrl(string $path): string
    {
        $normalizedPath = '/'.ltrim($path, '/');
        if (app()->bound('request')) {
            $req = request();
            if ($req->getHttpHost() !== '' && ! in_array($req->getHost(), ['localhost', '127.0.0.1'], true)) {
                return $req->getSchemeAndHttpHost().$normalizedPath;
            }
        }
        $appUrl = (string) config('app.url');
        if ($appUrl !== '' && ! str_contains($appUrl, 'localhost') && ! str_contains($appUrl, '127.0.0.1')) {
            return rtrim($appUrl, '/').$normalizedPath;
        }

        return 'https://rok-db.vercel.app'.$normalizedPath;
    }

    public static function resolveDashboardUrl(): string
    {
        return self::resolveAppEndpointUrl('/jadwal');
    }

    // Helper ambil URL Webhook Fonnte publik
    protected function getWebhookUrl(): string
    {
        return self::resolveWebhookUrl();
    }

    public static function resolveWebhookUrl(): string
    {
        return self::resolveAppEndpointUrl('/api/fonnte/webhook');
    }

    public static function resolveCronUrl(): string
    {
        return self::resolveAppEndpointUrl('/api/bot/cron');
    }

    public static function resolveCronUrlForAdmin(): string
    {
        $url = self::resolveCronUrl();
        $secret = trim((string) config('services.bot.cron_secret', ''));
        if ($secret !== '') {
            return $url.'?secret='.rawurlencode($secret).'&source=cron-job';
        }

        return $url.'?source=cron-job';
    }

    protected static function detectTriggerSource(Request $request, ?string $worker = null): string
    {
        $explicit = trim((string) $request->input('source', ''));
        if ($explicit !== '') {
            $lower = strtolower($explicit);
            if ($lower === 'github-actions' || $lower === 'github') {
                return 'GitHub Actions';
            }
            if ($lower === 'cron-job' || $lower === 'cron-job.org') {
                return 'Cron-Job.org';
            }
            if ($lower === 'manual') {
                return 'Manual'.($worker ? " ({$worker})" : ' Admin');
            }

            return substr($explicit, 0, 40);
        }

        $isCronRoute = $request->is('api/bot/*') || $request->bearerToken() !== null || $request->has('secret');
        if ($isCronRoute) {
            $ua = strtolower((string) $request->userAgent());
            if (str_contains($ua, 'github') || str_contains($ua, 'curl/')) {
                return 'GitHub Actions';
            }
            if (str_contains($ua, 'cron-job')) {
                return 'Cron-Job.org';
            }

            return 'External Cron';
        }

        return 'Web Heartbeat'.($worker ? " ({$worker})" : '');
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    public static function recordCronHeartbeat(string $source, array $result, bool $forceWrite = false): array
    {
        $now = now();
        $notified = (int) ($result['notified_count'] ?? 0);
        $rawExisting = BotSetting::get('bot_cron_meta');
        $existing = is_string($rawExisting) ? json_decode($rawExisting, true) : null;
        $existingAt = is_array($existing) && ! empty($existing['at']) ? Carbon::parse($existing['at']) : null;

        $isCronSource = str_contains(strtolower($source), 'cron')
            || str_contains(strtolower($source), 'github')
            || str_contains(strtolower($source), 'manual')
            || str_contains(strtolower($source), 'webhook');

        $isFailed = ($result['success'] ?? true) === false;
        $shouldWrite = $forceWrite
            || $isFailed
            || $notified > 0
            || $isCronSource
            || $existingAt === null
            || $existingAt->diffInSeconds($now) >= 120;

        $note = $isFailed
            ? 'failed'
            : (! empty($result['quiet_hours'])
                ? 'quiet_hours'
                : ((isset($result['auto_enabled']) && $result['auto_enabled'] === false)
                    ? 'paused'
                    : (string) ($result['reason'] ?? ($notified > 0 ? 'sent' : 'checked'))));
        $errorDetail = $isFailed
            ? mb_substr((string) ($result['device_health']['message'] ?? $result['message'] ?? 'Gagal mengirim pesan via Fonnte'), 0, 200)
            : (! empty($result['recap_error']) ? mb_substr((string) $result['recap_error'], 0, 200) : null);

        $payload = [
            'at' => $now->toIso8601String(),
            'source' => $source,
            'notified' => $notified,
            'unreplied' => (int) ($result['unreplied_count'] ?? 0),
            'overdue' => (int) ($result['overdue_count'] ?? 0),
            'note' => $note,
            'error' => $errorDetail,
        ];

        if ($shouldWrite) {
            try {
                BotSetting::set('bot_cron_meta', (string) json_encode($payload));
            } catch (\Throwable $e) {
                Log::warning('Failed to persist bot_cron_meta: '.$e->getMessage());
            }
        }

        return self::getCronStatusMeta();
    }

    /**
     * @return array<string, mixed>
     */
    public static function getCronStatusMeta(): array
    {
        BotSetting::warm();
        $now = now();
        $rawMeta = BotSetting::get('bot_cron_meta');
        $meta = is_string($rawMeta) ? json_decode($rawMeta, true) : null;
        $checkedAt = (is_array($meta) && ! empty($meta['at'])) ? Carbon::parse($meta['at']) : null;
        $checkedAgoMins = $checkedAt ? max(0, (int) floor($checkedAt->diffInSeconds($now) / 60)) : null;

        $lastSentIso = BotSetting::get('bot_last_bundled_sent_at');
        $lastSentAt = ! empty($lastSentIso) ? Carbon::parse((string) $lastSentIso) : null;
        $lastSentAgoMins = $lastSentAt ? max(0, (int) floor($lastSentAt->diffInSeconds($now) / 60)) : null;

        return [
            'checked_at_iso' => $checkedAt?->toIso8601String(),
            'checked_at_wib' => $checkedAt?->copy()->setTimezone('Asia/Jakarta')->format('d/m H:i').($checkedAt ? ' WIB' : ''),
            'checked_ago_minutes' => $checkedAgoMins,
            'is_stale' => $checkedAgoMins === null || $checkedAgoMins >= 15,
            'source' => is_array($meta) ? ($meta['source'] ?? '-') : '-',
            'last_result_note' => is_array($meta) ? ($meta['note'] ?? '-') : '-',
            'last_error' => is_array($meta) ? ($meta['error'] ?? null) : null,
            'last_notified_count' => is_array($meta) ? (int) ($meta['notified'] ?? 0) : 0,
            'last_sent_at_wib' => $lastSentAt?->copy()->setTimezone('Asia/Jakarta')->format('d/m H:i').($lastSentAt ? ' WIB' : ''),
            'last_sent_ago_minutes' => $lastSentAgoMins,
        ];
    }

    /**
     * Opportunistically run spam evaluation on incoming group WA chat if cron hasn't checked in >= 120s.
     *
     * @return array<string, mixed>
     */
    protected static function probeAutoNotifyFromWebhook(string $sender, bool $isPostRequest = true): array
    {
        if (! $isPostRequest || trim($sender) === '') {
            return ['notified_count' => 0, 'skipped' => 'non_post_or_empty_sender'];
        }

        BotSetting::warm();
        if (! BotSetting::getBoolean('is_auto_notify', true) || self::isQuietHours()) {
            return ['notified_count' => 0, 'skipped' => 'paused_or_quiet'];
        }

        $targetPhone = trim((string) BotSetting::get('target_phone', ''));
        if ($targetPhone !== '') {
            $targets = array_filter(array_map('trim', explode(',', $targetPhone)));
            $matched = false;
            foreach ($targets as $t) {
                if ($t === $sender) {
                    $matched = true;
                    break;
                }
                if (! str_contains($t, '@g.us') && ! str_contains($sender, '@g.us')) {
                    if (WhatsAppCommandService::normalizeWaPhone($t) === WhatsAppCommandService::normalizeWaPhone($sender)) {
                        $matched = true;
                        break;
                    }
                }
            }
            if (! $matched) {
                return ['notified_count' => 0, 'skipped' => 'sender_mismatch'];
            }
        }

        $now = now();
        $rawMeta = BotSetting::get('bot_cron_meta');
        $meta = is_string($rawMeta) ? json_decode($rawMeta, true) : null;
        $checkedAt = (is_array($meta) && ! empty($meta['at'])) ? Carbon::parse($meta['at']) : null;
        if ($checkedAt && $checkedAt->diffInSeconds($now) < 120) {
            return ['notified_count' => 0, 'skipped' => 'throttled'];
        }

        $lastSentIso = BotSetting::get('bot_last_bundled_sent_at');
        if (! empty($lastSentIso) && Carbon::parse((string) $lastSentIso)->diffInSeconds($now) < 120) {
            return ['notified_count' => 0, 'skipped' => 'recently_sent'];
        }

        $result = self::evaluateAndNotifyKingdoms(null);
        self::recordCronHeartbeat('Webhook WA', $result, true);

        return $result;
    }
}
