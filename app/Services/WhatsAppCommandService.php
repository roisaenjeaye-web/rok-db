<?php

namespace App\Services;

use App\Http\Controllers\BotNotificationController;
use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\GameAccount;
use App\Models\KdFarmerStat;
use App\Models\Kingdom;
use App\Models\OperatorKdTarget;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class WhatsAppCommandService
{
    /**
     * Coba mengenali dan mengeksekusi perintah interaktif WhatsApp.
     * Mengembalikan null jika pesan bukan perintah (sehingga bisa lanjut ke parser OTW biasa).
     *
     * @return array<string, mixed>|null
     */
    public function handle(string $message, string $senderName, string $senderPhone = ''): ?array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $message));
        if ($clean === '') {
            return null;
        }

        // 1. MENU / HELP
        if (preg_match('/^[!\/]?(?:menu|help|bantuan|perintah|cmd|fitur)\b$/i', $clean)) {
            return [
                'action' => 'help',
                'reply' => $this->helpText(),
            ];
        }

        // 2. BIND / SET NAMA OPERATOR UNTUK NOMOR WA INI (!saya Therta / !nama Therta)
        if (preg_match('/^[!\/]?(?:saya|nama|aku|link|bind)\s+(.+)$/i', $clean, $m)) {
            return $this->cmdBindSender($senderPhone, trim($m[1]));
        }

        // 2.5 HITUNG / KIRIM / ORDER / STOK RSS FORMAT WA (f 2+2+3...\nw 2 +4\ns 1+3\ng 3+5)
        $rssCalc = app(RssCalculatorService::class);
        $rssParsed = $rssCalc->parseWhatsAppRssMessage($message);
        if ($rssParsed !== null) {
            return $this->executeWhatsAppRss($rssParsed, $senderName, $rssCalc);
        }

        // 3. REKAP PENGERJAAN & GAJI (!rekap / cek rekap / rekap hari ini)
        if (preg_match('/^(?:[!\/]rekap(?:\s+(?:hari\s+ini|malam))?|(?:cek|lihat|info)\s+rekap(?:\s+hari\s+ini)?)$/i', $clean)) {
            return $this->cmdRecap();
        }

        // 4. CEK JADWAL / STATUS SEMUA KD / STATUS 1 KD (!jadwal, !status, cek 4180)
        if (preg_match('/^(?:[!\/]?(?:jadwal|list\s*kd)|[!\/]status(?:\s+bot)?|(?:cek|lihat|info)\s+(?:jadwal|status(?:\s+kd)?|bot|kuota)|[!\/]?kuota)$/i', $clean)) {
            return $this->cmdStatusAll();
        }
        if (preg_match('/^(?:[!\/]?(?:status|cek|info)\s+(?:kd\s*#?|#)?(\d{3,5}))$/i', $clean, $m)) {
            return $this->cmdStatusSingle((int) $m[1]);
        }

        // 5. CEK DAFTAR AKUN & STATUS KESEHATAN DI KD (!akun 4180 / cek akun 4180)
        if (preg_match('/^(?:[!\/]?akun\s+(?:kd\s*#?|#)?(\d{3,5})|(?:cek|lihat)\s+akun\s+(?:kd\s*#?|#)?(\d{3,5}))$/i', $clean, $m)) {
            $kdNum = (int) (! empty($m[1]) ? $m[1] : $m[2]);

            return $this->cmdAccountList($kdNum);
        }

        // 6. LAPOR STATUS AKUN FARM VIA WA (!lapor <keyword> captcha|banned|bermasalah [catatan] | !aman <keyword>)
        if (preg_match('/^[!\/]?(?:lapor|report|tandai)\s+(\S+)\s+(aman|captcha|verify|verif|banned|ban|bermasalah|rusak)(?:\s+(.+))?$/i', $clean, $m)) {
            $rawSt = strtolower($m[2]);
            $mappedStatus = match ($rawSt) {
                'aman' => 'aman',
                'captcha', 'verify', 'verif' => 'captcha',
                'banned', 'ban' => 'banned',
                default => 'maintenance',
            };
            $note = isset($m[3]) ? trim($m[3]) : null;

            return $this->cmdReportAccount($m[1], $mappedStatus, $note, $senderName);
        }
        if (preg_match('/^[!\/]?(?:aman|beres\s+akun)\s+(\S+)(?:\s+(.+))?$/i', $clean, $m)) {
            return $this->cmdReportAccount($m[1], 'aman', isset($m[2]) ? trim($m[2]) : null, $senderName);
        }

        // 7. TAMBAH COOLDOWN / +CD (contoh: "tambah cd 4180 60m", "+cd 4180 1.5j", "molor 4180 30")
        if (preg_match('/^[!\/]?(?:tambah\s*cd|nambah\s*cd|extend\s*cd|\+cd|plus\s*cd|molor)\s+(?:kd\s*#?|#)?(\d{3,5})(?:\s+(.+))?$/i', $clean, $m)) {
            $kdNum = (int) $m[1];
            $durRaw = trim((string) ($m[2] ?? ''));
            if ($durRaw === '') {
                return [
                    'action' => 'extend_cd_hint',
                    'reply' => "⏱️ Sertakan durasi tambahan CD untuk KD #{$kdNum}.\nContoh: *tambah cd {$kdNum} 60m* atau *+cd {$kdNum} 1j*",
                ];
            }
            $mins = $this->parseDurationMinutes($durRaw);
            if ($mins === null || $mins < 1 || $mins > 1440) {
                return [
                    'action' => 'extend_cd_invalid',
                    'reply' => "⚠️ Format waktu tidak valid (`{$durRaw}`). Gunakan menit (1-1440) atau jam.\nContoh: *tambah cd {$kdNum} 45m* atau *+cd {$kdNum} 1.5j*",
                ];
            }

            return $this->cmdExtendCdKd($kdNum, $mins, $senderName);
        }
        // Urutan terbalik: "cd +60m 4180" / "+cd 60 4180"
        if (preg_match('/^[!\/]?(?:cd\s*\+|\+cd)\s*(\d+(?:[.,]\d+)?\s*(?:j|jam|h|hr|m|mnt|menit)?)\s+(?:kd\s*#?|#)?(\d{3,5})$/i', $clean, $m)) {
            $mins = $this->parseDurationMinutes($m[1]);
            $kdNum = (int) $m[2];
            if ($mins !== null && $mins >= 1 && $mins <= 1440) {
                return $this->cmdExtendCdKd($kdNum, $mins, $senderName);
            }
        }

        // 8. ATUR JEDA DASAR SIKLUS KD (set cd 4180 4 / ubah jeda 4180 2.5j)
        if (preg_match('/^[!\/]?(?:set\s*cd|atur\s*cd|ubah\s*jeda|set\s*jeda)\s+(?:kd\s*#?|#)?(\d{3,5})\s+(\d+(?:[.,]\d+)?)\s*(?:j|jam|h|hr)?$/i', $clean, $m)) {
            $kdNum = (int) $m[1];
            $hours = (float) str_replace(',', '.', $m[2]);

            return $this->cmdSetCdKd($kdNum, $hours, $senderName);
        }

        // 9. GET READY / RESET JEDA PAKSA (reset cd 4180 / get ready 4180 / !ready 4180 / 4190 ready / ready 4190 / 4190 udah ready)
        if (preg_match('/^[!\/]?(?:get\s*ready|reset\s*cd|reset\s*jeda)\s+(?:kd\s*#?|#)?(\d{3,5})$/i', $clean, $m)
            || preg_match('/^(?:kd\s*#?|#)?(\d{3,5})\s+(?:get\s*ready|reset\s*cd|reset\s*jeda)$/i', $clean, $m)) {
            return $this->cmdResetReadyKd((int) $m[1], $senderName);
        }
        if (preg_match('/^[!\/]ready\s+(?:kd\s*#?|#)?(\d{3,5})$/i', $clean, $m)) {
            return $this->cmdResetReadyKd((int) $m[1], $senderName);
        }
        if (preg_match('/^(?:(?:udah|sudah|dah|sdh)\s+)?ready\s+(?:kd\s*#?|#)?(\d{3,5})(?:\s+(?:nih|bro|min|bos|sekarang))?$/i', $clean, $m)
            || preg_match('/^(?:kd\s*#?|#)?(\d{3,5})\s+(?:(?:udah|sudah|dah|sdh)\s+)?ready(?:\s+(?:nih|bro|min|bos|sekarang))?$/i', $clean, $m)) {
            $kdNum = (int) $m[1];
            if (Kingdom::where('kd_number', $kdNum)->exists() || Character::where('kd_number', $kdNum)->exists()) {
                return $this->cmdResetReadyKd($kdNum, $senderName);
            }
        }

        // 10. KUNCI / BUKA KUNCI SESI KD (kunci 4180 / lock 4180 / buka 4180 / unlock 4180)
        if (preg_match('/^[!\/]?(kunci|lock|pegang|buka|unlock|lepas)\s+(?:kd\s*#?|#)?(\d{3,5})(?:\s+@?(.+))?$/i', $clean, $m)) {
            $verb = strtolower($m[1]);
            $shouldLock = in_array($verb, ['kunci', 'lock', 'pegang'], true);
            $explicitWorker = isset($m[3]) ? trim($m[3]) : null;

            return $this->cmdToggleLockKd((int) $m[2], $shouldLock, $senderName, $senderPhone, $explicitWorker);
        }

        // 11. MODE TIDUR / BANGUN BOT & PER KD
        if (preg_match('/^[!\/]?(tidur|sleep|mute|matikan)\s+(?:kd\s*#?|#)?(\d{3,5})$/i', $clean, $m)) {
            return $this->cmdSetSleep((int) $m[2], true, $senderName);
        }
        if (preg_match('/^[!\/]?(bangun|wake|unmute|aktifkan|nyalakan)\s+(?:kd\s*#?|#)?(\d{3,5})$/i', $clean, $m)) {
            return $this->cmdSetSleep((int) $m[2], false, $senderName);
        }
        if (preg_match('/^(?:[!\/](?:tidur|sleep|mute)|(?:tidur|matikan|sleep|mode\s+tidur)\s+bot)$/i', $clean)) {
            return $this->cmdSetSleep(null, true, $senderName);
        }
        if (preg_match('/^(?:[!\/](?:bangun|wake|unmute)|(?:bangun|nyalakan|aktifkan|hidupkan)\s+bot)$/i', $clean)) {
            return $this->cmdSetSleep(null, false, $senderName);
        }

        // 12. SELESAI MACUL / PANEN SERENTAK KD
        // Mendukung: "selesai 4180", "selesai macul 4180", "panen 4180", "done 4180", "kelar 4180",
        // "selesai 4180 Therta", "4180 selesai", "4180 done", atau multi KD "selesai 4180, 4190"
        $panenResult = $this->tryParseAndExecutePanen($clean, $senderName, $senderPhone);
        if ($panenResult !== null) {
            return $panenResult;
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function tryParseAndExecutePanen(string $clean, string $senderName, string $senderPhone): ?array
    {
        $kds = [];
        $explicitWorker = null;

        // Pola A: kata kerja panen diikuti daftar KD (+ optional nama operator di akhir)
        if (preg_match('/^[!\/]?(?:selesai(?:\s+macul|\s+panen|\s+farm)?|kelar(?:\s+macul)?|beres(?:\s+macul)?|done|panen)\s+(.+)$/i', $clean, $m)) {
            $rest = trim($m[1]);
            // Ekstrak semua angka KD 3-5 digit
            if (preg_match_all('/(?:kd\s*#?|#)?\b(\d{3,5})\b/i', $rest, $kdMatches)) {
                $kds = array_values(array_unique(array_map('intval', $kdMatches[1])));
                // Sisa teks non-KD dianggap optional nama operator (misal: "selesai 4180 @Therta")
                $leftover = trim(preg_replace('/(?:kd\s*#?|#)?\b\d{3,5}\b|[,\s]+/i', ' ', $rest));
                $leftover = ltrim($leftover, '@ ');
                if ($leftover !== '') {
                    $explicitWorker = $leftover;
                }
            }
        }
        // Pola B: nomor KD diikuti kata selesai/done/kelar/beres ("4180 selesai", "#4180 done Therta")
        elseif (preg_match('/^(?:kd\s*#?|#)?(\d{3,5})\s+(?:selesai(?:\s+macul|\s+panen)?|kelar|beres|done)(?:\s+@?(.+))?$/i', $clean, $m)) {
            $kds = [(int) $m[1]];
            if (! empty($m[2])) {
                $explicitWorker = trim($m[2]);
            }
        }

        if (empty($kds)) {
            return null;
        }

        // Validasi hanya proses jika minimal 1 KD memang terdaftar (hindari salah tangkap angka biasa)
        $validKds = Kingdom::whereIn('kd_number', $kds)->pluck('kd_number')->map(fn ($k) => (int) $k)->all();
        if (empty($validKds)) {
            $charKds = Character::whereIn('kd_number', $kds)->distinct()->pluck('kd_number')->map(fn ($k) => (int) $k)->all();
            $validKds = $charKds;
        }
        if (empty($validKds)) {
            return [
                'action' => 'panen_unknown_kd',
                'reply' => '⚠️ KD *'.implode(', #', $kds).'* belum terdaftar di database.',
            ];
        }

        if (count($validKds) === 1) {
            return $this->cmdPanenSingleKd($validKds[0], $senderName, $senderPhone, $explicitWorker);
        }

        $replies = [];
        foreach ($validKds as $kdNum) {
            $single = $this->cmdPanenSingleKd($kdNum, $senderName, $senderPhone, $explicitWorker, true);
            $replies[] = $single['reply'];
        }

        return [
            'action' => 'panen_multi_kd',
            'reply' => implode("\n\n", $replies)."\n\n🔗 *Dashboard:* ".BotNotificationController::resolveDashboardUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdPanenSingleKd(int $kd, string $senderName, string $senderPhone, ?string $explicitWorker = null, bool $compact = false): array
    {
        $worker = $this->resolveOperatorName($kd, $senderName, $senderPhone, $explicitWorker);

        $kingdom = Kingdom::where('kd_number', $kd)->first();
        $cooldownHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cooldownMinutes = (int) round($cooldownHours * 60);

        $result = DB::transaction(function () use ($kd, $worker, $cooldownMinutes) {
            $chars = Character::where('kd_number', $kd)
                ->where(function ($query) use ($cooldownMinutes) {
                    $query->whereNull('last_farmed_at')
                        ->orWhere('last_farmed_at', '<=', now()->subMinutes($cooldownMinutes));
                })
                ->get();

            if ($chars->isEmpty()) {
                return null;
            }

            foreach ($chars as $char) {
                $char->recordFarm($worker);
            }

            $stat = KdFarmerStat::incrementCount($kd, $worker, 1);

            return [
                'count' => $chars->count(),
                'stat' => $stat,
            ];
        });

        if (! $result) {
            // Cek sisa waktu cooldown terdekat untuk info yang membantu
            $charsAll = Character::where('kd_number', $kd)->get();
            $minEnd = null;
            foreach ($charsAll as $c) {
                if ($c->last_farmed_at) {
                    $e = $c->last_farmed_at->copy()->addMinutes($cooldownMinutes);
                    if ($minEnd === null || $e->lessThan($minEnd)) {
                        $minEnd = $e;
                    }
                }
            }
            $sisaStr = '';
            if ($minEnd && $minEnd->greaterThan(now())) {
                $sMins = (int) ceil(now()->diffInMinutes($minEnd, false));
                $j = intdiv(max(0, $sMins), 60);
                $m = max(0, $sMins) % 60;
                $sisaStr = ' (siap dalam *'.($j > 0 ? "{$j}j " : '')."{$m}m*, pk ".$minEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i').' WIB)';
            }

            return [
                'action' => 'panen_cooldown',
                'reply' => "⏳ Semua char di *KD #{$kd}* masih masa jeda{$sisaStr}.\n_Ketik *{$kd} ready*, *otw {$kd}*, atau *tambah cd {$kd} 60m* bila ingin menyesuaikan._",
            ];
        }

        if ($kingdom) {
            $kingdom->replied_at = null;
            $kingdom->replied_by = null;
            $kingdom->ready_since = null;
            $kingdom->reminder_count = 0;
            $kingdom->last_notified_at = now();
            $kingdom->locked_by = null;
            $kingdom->locked_at = null;
            $kingdom->save();
        }

        ActivityLog::record([
            'actor_name' => $senderName ?: $worker,
            'actor_role' => 'Operator',
            'credited_worker' => $worker,
            'category' => 'Panen',
            'action' => 'panen_serentak_kd',
            'kd_number' => $kd,
            'target' => "KD #{$kd} (Via WA)",
            'summary' => "Panen serentak {$result['count']} char di KD #{$kd} atas nama {$worker} via Bot WA (Total KD: {$result['stat']->farm_count}x)",
            'details' => [
                'panen_chars' => $result['count'],
                'total_kd_after' => (int) $result['stat']->farm_count,
                'cooldown_hours' => $cooldownHours,
                'source' => 'whatsapp_bot',
            ],
        ]);

        $jamSelesai = now()->setTimezone('Asia/Jakarta')->addMinutes($cooldownMinutes)->format('H:i').' WIB';
        $cdStr = ((float) $cooldownHours == (int) $cooldownHours) ? (int) $cooldownHours : $cooldownHours;

        // Ambil progres target harian KD untuk operator tersebut (jika sudah diatur)
        $targetRow = OperatorKdTarget::where('worker_name', $worker)->where('kd_number', $kd)->first();
        $targetLine = '';
        if ($targetRow && $targetRow->daily_target > 0) {
            $recap = app(OperatorRecapService::class)->buildRecapData();
            $opData = null;
            foreach ($recap['operators'] ?? [] as $candidateOp) {
                if (($candidateOp['name'] ?? '') === $worker) {
                    $opData = $candidateOp;
                    break;
                }
            }
            $kdItem = null;
            foreach ($opData['kd_items'] ?? [] as $candidateKd) {
                if ((int) ($candidateKd['kd_number'] ?? 0) === $kd) {
                    $kdItem = $candidateKd;
                    break;
                }
            }
            if ($kdItem) {
                $tIcon = ! empty($kdItem['achieved']) ? '✅ Target Terpenuhi!' : '🎯 Progress: '.$kdItem['daily_actual'].'/'.$kdItem['daily_target'].'x';
                $targetLine = "\n{$tIcon}";
            }
        }

        if ($compact) {
            return [
                'action' => 'panen_ok',
                'reply' => "✅ *KD #{$kd}* selesai oleh *{$worker}* ({$result['count']} char) · Jeda {$cdStr}j s/d *{$jamSelesai}*{$targetLine}",
            ];
        }

        $dashUrl = BotNotificationController::resolveDashboardUrl();
        $msg = "✅ *PANEN SERENTAK KD #{$kd} SELESAI! (Via WA)* 🌾🚜\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n";
        $msg .= "👤 *Operator:* {$worker}\n";
        $msg .= "👥 *Total Panen:* {$result['count']} Char (Log KD: {$result['stat']->farm_count}x)\n";
        $msg .= "⏱️ *Masa Jeda:* {$cdStr} Jam dimulai\n";
        $msg .= "🎯 *Siap Berikutnya:* pk *{$jamSelesai}*{$targetLine}\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n";
        $msg .= "🔗 *Dashboard:* {$dashUrl}\n";
        $msg .= '_Tercatat otomatis di database & log audit. Mantap tim!_ ✨';

        return [
            'action' => 'panen_ok',
            'reply' => $msg,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdExtendCdKd(int $kd, int $minutes, string $actorLabel): array
    {
        $charsCount = Character::where('kd_number', $kd)->count();
        if ($charsCount === 0) {
            return [
                'action' => 'extend_cd_empty',
                'reply' => "⚠️ Tidak ada karakter di KD #{$kd}.",
            ];
        }

        $kingdom = Kingdom::where('kd_number', $kd)->first();
        $cdHours = $kingdom ? (float) $kingdom->cooldown_hours : 4.0;
        $cdMinutes = (int) round($cdHours * 60);

        DB::transaction(function () use ($kd, $minutes, $cdMinutes, $kingdom) {
            DB::statement('UPDATE characters SET last_farmed_at = DATE_ADD(last_farmed_at, INTERVAL ? MINUTE) WHERE kd_number = ? AND last_farmed_at IS NOT NULL', [$minutes, $kd]);
            DB::statement('UPDATE characters SET last_farmed_at = DATE_ADD(DATE_SUB(NOW(), INTERVAL ? MINUTE), INTERVAL ? MINUTE) WHERE kd_number = ? AND last_farmed_at IS NULL', [$cdMinutes, $minutes, $kd]);

            if ($kingdom) {
                $kingdom->replied_at = null;
                $kingdom->replied_by = null;
                $kingdom->ready_since = null;
                $kingdom->reminder_count = 0;
                $kingdom->save();
            }
        });

        // Hitung estimasi waktu siap terbaru di KD ini
        $maxEnd = null;
        foreach (Character::where('kd_number', $kd)->get() as $c) {
            if ($c->last_farmed_at) {
                $end = $c->last_farmed_at->copy()->addMinutes($cdMinutes);
                if ($maxEnd === null || $end->greaterThan($maxEnd)) {
                    $maxEnd = $end;
                }
            }
        }
        $readyWib = $maxEnd ? $maxEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i').' WIB' : '-';

        ActivityLog::record([
            'actor_name' => $actorLabel,
            'actor_role' => 'Operator',
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'extend_cooldown_kd',
            'kd_number' => $kd,
            'target' => "KD #{$kd} (Via WA)",
            'summary' => "Menambah +CD {$minutes} menit untuk KD #{$kd} ({$charsCount} char) via Bot WA oleh {$actorLabel}",
            'details' => ['added_minutes' => $minutes, 'chars_count' => $charsCount, 'source' => 'whatsapp_bot'],
        ]);

        return [
            'action' => 'extend_cd_ok',
            'reply' => "⏱️ *TAMBAH CD KD #{$kd} BERHASIL (Via WA)*\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."➕ *Ditambah:* +{$minutes} Menit ({$charsCount} Char)\n"
                ."🎯 *Estimasi Siap Baru:* pk *{$readyWib}*\n"
                ."👤 *Oleh:* {$actorLabel}\n"
                .'_Pengingat WA otomatis disesuaikan!_',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdSetCdKd(int $kd, float $hours, string $actorLabel): array
    {
        if ($hours < 0.5 || $hours > 24) {
            return [
                'action' => 'set_cd_invalid',
                'reply' => '⚠️ Jeda siklus KD harus antara *0.5* s/d *24* jam.',
            ];
        }

        $kingdom = Kingdom::firstOrCreate(
            ['kd_number' => $kd],
            ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
        );
        $before = (float) ($kingdom->cooldown_hours ?? 4.0);
        $kingdom->cooldown_hours = $hours;
        $kingdom->save();

        ActivityLog::record([
            'actor_name' => $actorLabel,
            'actor_role' => 'Admin',
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'set_cooldown_kd',
            'kd_number' => $kd,
            'target' => "KD #{$kd} (Via WA)",
            'summary' => "Mengubah jeda siklus KD #{$kd} ({$before}j -> {$hours}j) via Bot WA oleh {$actorLabel}",
            'details' => ['before' => $before, 'after' => $hours, 'source' => 'whatsapp_bot'],
        ]);

        return [
            'action' => 'set_cd_ok',
            'reply' => "⚙️ *JEDA SIKLUS KD #{$kd} DIUBAH*\n⏱️ {$before} Jam → *{$hours} Jam*\n👤 Oleh: {$actorLabel}",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdResetReadyKd(int $kd, string $actorLabel): array
    {
        $charsCount = Character::where('kd_number', $kd)->count();
        if ($charsCount === 0) {
            return [
                'action' => 'ready_empty',
                'reply' => "⚠️ Tidak ada karakter di KD #{$kd}.",
            ];
        }

        DB::transaction(function () use ($kd) {
            Character::where('kd_number', $kd)->update(['last_farmed_at' => null]);
            $kingdom = Kingdom::where('kd_number', $kd)->first();
            if ($kingdom) {
                $kingdom->replied_at = null;
                $kingdom->replied_by = null;
                $kingdom->ready_since = null;
                $kingdom->reminder_count = 0;
                $kingdom->save();
            }
        });

        ActivityLog::record([
            'actor_name' => $actorLabel,
            'actor_role' => 'Operator',
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'get_ready_kd',
            'kd_number' => $kd,
            'target' => "KD #{$kd} (Via WA)",
            'summary' => "Get Ready KD #{$kd} ({$charsCount} char siap panen sekarang) via Bot WA oleh {$actorLabel}",
            'details' => ['reset_count' => $charsCount, 'source' => 'whatsapp_bot'],
        ]);

        return [
            'action' => 'ready_ok',
            'reply' => "⚡ *GET READY KD #{$kd} AKTIF (Via WA)*\n✅ {$charsCount} Char direset cooldownnya → *SIAP PANEN SEKARANG!*\n👤 Oleh: {$actorLabel}",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdToggleLockKd(int $kd, bool $shouldLock, string $senderName, string $senderPhone, ?string $explicitWorker = null): array
    {
        $worker = $this->resolveOperatorName($kd, $senderName, $senderPhone, $explicitWorker);
        $kingdom = Kingdom::firstOrCreate(
            ['kd_number' => $kd],
            ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
        );

        if (! $shouldLock) {
            $prev = $kingdom->getActiveLockHolder();
            $kingdom->locked_by = null;
            $kingdom->locked_at = null;
            $kingdom->save();

            ActivityLog::record([
                'actor_name' => $senderName,
                'credited_worker' => $worker,
                'category' => 'Cooldown & Anti-Cheat',
                'action' => 'lepas_kunci_kd',
                'kd_number' => $kd,
                'target' => "KD #{$kd} (Via WA)",
                'summary' => "Melepas kunci sesi KD #{$kd} via Bot WA (sebelumnya: ".($prev ?: '-').')',
            ]);

            return [
                'action' => 'unlock_ok',
                'reply' => "🔓 *KUNCI KD #{$kd} DILEPAS*\nSekarang bebas dikerjakan operator lain.",
            ];
        }

        if ($kingdom->isLocked() && $kingdom->getActiveLockHolder() !== $worker) {
            $holder = $kingdom->getActiveLockHolder();

            return [
                'action' => 'lock_conflict',
                'reply' => "⚠️ *KD #{$kd} SEDANG DIKUNCI oleh {$holder}!*\nJangan tabrakan akun. Ketik *buka {$kd}* dulu jika sudah selesai.",
            ];
        }

        $kingdom->locked_by = $worker;
        $kingdom->locked_at = now();
        $kingdom->save();

        ActivityLog::record([
            'actor_name' => $senderName,
            'credited_worker' => $worker,
            'category' => 'Cooldown & Anti-Cheat',
            'action' => 'kunci_kd',
            'kd_number' => $kd,
            'target' => "KD #{$kd} (Via WA)",
            'summary' => "Mengunci sesi KD #{$kd} atas nama {$worker} via Bot WA",
        ]);

        return [
            'action' => 'lock_ok',
            'reply' => "🔒 *SESI KD #{$kd} DIKUNCI*\n👤 Dipegang oleh: *{$worker}*\n_Ketik *selesai {$kd}* kalau sudah beres macul atau *buka {$kd}* untuk lepas kunci._",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdSetSleep(?int $kd, bool $sleep, string $actorLabel): array
    {
        if ($kd !== null) {
            BotSetting::set("kd_mute_{$kd}", $sleep ? '1' : '0');
            ActivityLog::record([
                'actor_name' => $actorLabel,
                'category' => 'Cooldown & Anti-Cheat',
                'action' => 'toggle_tidur_kd',
                'kd_number' => $kd,
                'target' => "KD #{$kd} (Via WA)",
                'summary' => ($sleep ? 'Mengaktifkan Mode Tidur' : 'Membangunkan')." Bot CD KD #{$kd} via Bot WA oleh {$actorLabel}",
            ]);

            $statusTxt = $sleep ? "😴 *MODE TIDUR KD #{$kd} AKTIF*\nPengingat WA untuk KD #{$kd} dijeda." : "🔔 *KD #{$kd} DIBANGUNKAN*\nPengingat WA untuk KD #{$kd} aktif kembali.";

            return ['action' => 'sleep_kd', 'reply' => $statusTxt];
        }

        BotSetting::set('is_auto_notify', $sleep ? '0' : '1');
        ActivityLog::record([
            'actor_name' => $actorLabel,
            'category' => 'Bot WA',
            'action' => 'toggle_bot_cd',
            'target' => 'Global Bot CD (Via WA)',
            'summary' => ($sleep ? 'Mematikan' : 'Mengaktifkan')." Bot Pengingat CD Global via Bot WA oleh {$actorLabel}",
        ]);

        $txt = $sleep
            ? "😴 *BOT CD GLOBAL: MODE TIDUR*\nSemua pengingat otomatis dijeda sementara oleh {$actorLabel}.\n_Ketik *bangun bot* saat ingin aktif lagi._"
            : "🔔 *BOT CD GLOBAL: AKTIF KEMBALI!*\nSemua pengingat siap panen berjalan normal kembali.";

        return ['action' => 'sleep_global', 'reply' => $txt];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdStatusAll(): array
    {
        BotSetting::warm();
        $isAuto = BotSetting::getBoolean('is_auto_notify', true);
        $groupedByKD = Character::all()->groupBy('kd_number')->sortKeys();
        $kingdoms = Kingdom::all()->keyBy('kd_number');

        $readyList = [];
        $cooldownList = [];
        $mutedList = [];

        foreach ($groupedByKD as $kdNum => $chars) {
            $kObj = $kingdoms->get($kdNum);
            $cdHours = $kObj ? (float) $kObj->cooldown_hours : 4.0;
            $cdMins = (int) round($cdHours * 60);
            $isMuted = BotSetting::getBoolean("kd_mute_{$kdNum}", false);

            if ($isMuted) {
                $mutedList[] = "• KD #{$kdNum} ({$chars->count()} char)";

                continue;
            }

            $readyCount = 0;
            $maxEnd = null;
            foreach ($chars as $c) {
                if (! $c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($cdMins))) {
                    $readyCount++;
                } else {
                    $e = $c->last_farmed_at->copy()->addMinutes($cdMins);
                    if ($maxEnd === null || $e->greaterThan($maxEnd)) {
                        $maxEnd = $e;
                    }
                }
            }

            $lockTxt = ($kObj && $kObj->isLocked()) ? ' 🔒('.$kObj->getActiveLockHolder().')' : '';

            if ($readyCount > 0 || ! $maxEnd) {
                $readyList[] = "• *KD #{$kdNum}*: {$readyCount}/{$chars->count()} siap{$lockTxt}";
            } else {
                $sisa = max(0, (int) ceil(now()->diffInMinutes($maxEnd, false)));
                $j = intdiv($sisa, 60);
                $m = $sisa % 60;
                $jamWib = $maxEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i');
                $cooldownList[] = "• *KD #{$kdNum}*: ".($j > 0 ? "{$j}j " : '')."{$m}m (pk {$jamWib}){$lockTxt}";
            }
        }

        $snap = FonnteService::getCachedDeviceSnapshot();
        $quotaLine = ! empty($snap) ? ' | Kuota WA: *'.($snap['quota'] ?? '-').'*' : '';
        $botStatusTxt = $isAuto ? '🔔 AKTIF' : '😴 TIDUR';

        $msg = "📋 *JADWAL & STATUS FARM LIVE* 📋\n";
        $msg .= "🤖 Bot: *{$botStatusTxt}*{$quotaLine}\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n";
        if (! empty($readyList)) {
            $msg .= '🟢 *SIAP PANEN ('.count($readyList)."):*\n".implode("\n", $readyList)."\n\n";
        } else {
            $msg .= "🟢 *SIAP PANEN:* Belum ada\n\n";
        }
        if (! empty($cooldownList)) {
            $msg .= '⏳ *COOLDOWN ('.count($cooldownList)."):*\n".implode("\n", $cooldownList)."\n\n";
        }
        if (! empty($mutedList)) {
            $msg .= '😴 *TIDUR ('.count($mutedList).'):* '.count($mutedList)." KD\n\n";
        }
        $msg .= '_Balas *selesai <KD>* jika beres macul atau *!menu* untuk semua perintah._';

        return ['action' => 'status_all', 'reply' => $msg];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdStatusSingle(int $kd): array
    {
        $chars = Character::with('gameAccount')->where('kd_number', $kd)->get();
        if ($chars->isEmpty()) {
            return ['action' => 'status_single_empty', 'reply' => "⚠️ KD #{$kd} belum memiliki karakter terdaftar."];
        }

        $kObj = Kingdom::where('kd_number', $kd)->first();
        $cdHours = $kObj ? (float) $kObj->cooldown_hours : 4.0;
        $cdMins = (int) round($cdHours * 60);
        $isMuted = BotSetting::getBoolean("kd_mute_{$kd}", false);

        $ready = 0;
        $maxEnd = null;
        foreach ($chars as $c) {
            if (! $c->last_farmed_at || now()->greaterThanOrEqualTo($c->last_farmed_at->copy()->addMinutes($cdMins))) {
                $ready++;
            } else {
                $e = $c->last_farmed_at->copy()->addMinutes($cdMins);
                if ($maxEnd === null || $e->greaterThan($maxEnd)) {
                    $maxEnd = $e;
                }
            }
        }

        $statusLine = $isMuted
            ? '😴 Mode Tidur'
            : ($ready > 0 ? "🟢 *{$ready}/{$chars->count()} Char SIAP PANEN*" : '⏳ Cooldown s/d pk *'.($maxEnd ? $maxEnd->copy()->setTimezone('Asia/Jakarta')->format('H:i') : '-').' WIB*');

        $lockLine = ($kObj && $kObj->isLocked()) ? "\n🔒 Dikunci oleh: *".$kObj->getActiveLockHolder().'*' : '';

        $assigned = OperatorKdTarget::where('kd_number', $kd)->where('daily_target', '>', 0)->get();
        $assignLine = '';
        if ($assigned->isNotEmpty()) {
            $assignLine = "\n🎯 Jatah Target: ".$assigned->map(fn ($r) => "{$r->worker_name} ({$r->daily_target}x/hr)")->implode(', ');
        }

        $msg = "🏰 *STATUS KD #{$kd}*\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n";
        $msg .= "📌 Status: {$statusLine}\n";
        $msg .= "⏱️ Siklus Jeda: {$cdHours} Jam · Total Char: {$chars->count()}{$lockLine}{$assignLine}\n";
        $msg .= "_Perintah cepat: *selesai {$kd}* · *tambah cd {$kd} 60m* · *kunci {$kd}* · *akun {$kd}*_";

        return ['action' => 'status_single', 'reply' => $msg];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdRecap(): array
    {
        $recapService = app(OperatorRecapService::class);
        $recap = $recapService->buildRecapData();
        $msg = $recapService->formatWhatsAppRecapMessage($recap);

        return ['action' => 'recap', 'reply' => $msg];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdAccountList(int $kd): array
    {
        $chars = Character::with('gameAccount')->where('kd_number', $kd)->get();
        if ($chars->isEmpty()) {
            return ['action' => 'akun_empty', 'reply' => "⚠️ Belum ada akun farm di KD #{$kd}."];
        }

        $grouped = $chars->groupBy('game_account_id');
        $lines = [];
        foreach ($grouped as $accChars) {
            $acc = $accChars->first()->gameAccount;
            if (! $acc) {
                continue;
            }
            $st = $acc->status ?: 'aman';
            $badge = match ($st) {
                'captcha' => '⚠️ CAPTCHA',
                'banned' => '🚫 BANNED',
                'maintenance' => '🔧 BERMASALAH',
                default => '✅',
            };
            $ignList = $accChars->pluck('ign')->implode(', ');
            $lines[] = "{$badge} *{$acc->email}* ({$accChars->count()} char: {$ignList})";
        }

        $msg = "📧 *DAFTAR AKUN KD #{$kd}* (".count($lines)." Gmail)\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n";
        $msg .= implode("\n", array_slice($lines, 0, 25));
        if (count($lines) > 25) {
            $msg .= "\n_...dan ".(count($lines) - 25).' akun lainnya (cek web)._';
        }
        $msg .= "\n\n_Lapor kendala: *!lapor gmail captcha* · Password lihat aman di Brankas Web._";

        return ['action' => 'akun_list', 'reply' => $msg];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdReportAccount(string $query, string $status, ?string $note, string $actorLabel): array
    {
        $cleanQ = strtolower(trim($query));
        $matches = GameAccount::whereRaw('LOWER(email) LIKE ?', ["%{$cleanQ}%"])->get();

        if ($matches->isEmpty()) {
            return ['action' => 'report_not_found', 'reply' => "⚠️ Akun Gmail mengandung `{$query}` tidak ditemukan."];
        }
        if ($matches->count() > 1) {
            $list = $matches->take(5)->pluck('email')->implode("\n• ");

            return [
                'action' => 'report_ambiguous',
                'reply' => "⚠️ Ada {$matches->count()} Gmail cocok dengan `{$query}`. Ketik lebih spesifik:\n• {$list}",
            ];
        }

        $acc = $matches->first();
        $before = $acc->status ?: 'aman';
        $acc->status = $status;
        if ($note !== null) {
            $acc->status_note = mb_substr($note, 0, 255);
        } elseif ($status === 'aman') {
            $acc->status_note = null;
        }
        $acc->save();

        $meta = $acc->statusMeta();
        ActivityLog::record([
            'actor_name' => $actorLabel,
            'category' => 'Akun & Char',
            'action' => 'status_akun',
            'target' => $acc->email.' (Via WA)',
            'summary' => "Status akun {$acc->email} diubah ke [{$meta['label']}] via Bot WA oleh {$actorLabel}".($acc->status_note ? " ({$acc->status_note})" : ''),
            'details' => ['before' => $before, 'after' => $acc->status, 'note' => $acc->status_note, 'source' => 'whatsapp_bot'],
        ]);

        return [
            'action' => 'report_ok',
            'reply' => "📌 *STATUS AKUN DIPERBARUI*\n📧 *{$acc->email}*\nStatus: *{$meta['label']}*".($acc->status_note ? "\nCatatan: {$acc->status_note}" : '')."\n👤 Oleh: {$actorLabel}",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdBindSender(string $senderPhone, string $targetName): array
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $senderPhone);
        if ($cleanPhone === '') {
            return ['action' => 'bind_no_phone', 'reply' => '⚠️ Nomor WA pengirim tidak terbaca oleh webhook.'];
        }

        $matchedUser = User::where('is_admin', false)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($targetName))])
            ->first();

        if (! $matchedUser) {
            $avail = User::where('is_admin', false)->pluck('name')->implode(', ');

            return [
                'action' => 'bind_not_found',
                'reply' => "⚠️ Operator *{$targetName}* tidak terdaftar.\nOperator tersedia: *{$avail}*",
            ];
        }

        $map = $this->getPhoneMap();
        $map[$cleanPhone] = $matchedUser->name;
        BotSetting::set('wa_phone_map', json_encode($map));

        return [
            'action' => 'bind_ok',
            'reply' => "✅ Nomor WA (+{$cleanPhone}) berhasil ditautkan ke Operator *{$matchedUser->name}*!\nSekarang saat Anda ketik *selesai <KD>* atau *kunci <KD>*, poin otomatis masuk ke *{$matchedUser->name}*.",
        ];
    }

    /**
     * Resolusi nama Operator non-admin yang dikreditkan saat eksekusi aksi dari WhatsApp.
     */
    public function resolveOperatorName(int $kd, string $senderName, string $senderPhone = '', ?string $explicitWorker = null): string
    {
        $operators = User::where('is_admin', false)->get();
        $opNames = $operators->pluck('name')->all();

        // 1. Jika disebutkan langsung di perintah ("selesai 4180 Therta")
        if ($explicitWorker !== null && trim($explicitWorker) !== '') {
            foreach ($opNames as $op) {
                if (strcasecmp($op, trim($explicitWorker)) === 0 || str_contains(strtolower($op), strtolower(trim($explicitWorker)))) {
                    return $op;
                }
            }
        }

        // 2. Cek mapping nomor WA terikat (!saya Therta)
        $cleanPhone = preg_replace('/[^0-9]/', '', $senderPhone);
        if ($cleanPhone !== '') {
            $map = $this->getPhoneMap();
            if (! empty($map[$cleanPhone]) && in_array($map[$cleanPhone], $opNames, true)) {
                return $map[$cleanPhone];
            }
        }

        // 3. Cocokkan WA pushname/name dengan operator terdaftar
        $lowerSender = strtolower(trim($senderName));
        if ($lowerSender !== '') {
            foreach ($opNames as $op) {
                if (strcasecmp($op, $senderName) === 0 || str_contains($lowerSender, strtolower($op))) {
                    return $op;
                }
            }
        }

        // 4. Jika pengirim adalah Admin atau nomor WA belum terikat: pakai locker/replied_by KD atau jatah KD operator
        $kingdom = Kingdom::where('kd_number', $kd)->first();
        if ($kingdom) {
            if ($kingdom->locked_by && in_array($kingdom->locked_by, $opNames, true)) {
                return $kingdom->locked_by;
            }
            if ($kingdom->replied_by && in_array($kingdom->replied_by, $opNames, true)) {
                return $kingdom->replied_by;
            }
        }

        $assignedOp = OperatorKdTarget::where('kd_number', $kd)
            ->where('daily_target', '>', 0)
            ->orderByDesc('daily_target')
            ->value('worker_name');
        if ($assignedOp && in_array($assignedOp, $opNames, true)) {
            return $assignedOp;
        }

        return $opNames[0] ?? 'Therta';
    }

    /**
     * @return array<string, string>
     */
    private function getPhoneMap(): array
    {
        $raw = (string) BotSetting::get('wa_phone_map', '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function parseDurationMinutes(string $raw): ?int
    {
        $s = strtolower(trim(str_replace(',', '.', $raw)));
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:j|jam|h|hr)\s*(\d+)\s*(?:m|mnt|menit)?$/i', $s, $m)) {
            return (int) round(((float) $m[1]) * 60) + (int) $m[2];
        }
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(j|jam|h|hr|hours?)?$/i', $s, $m)) {
            $num = (float) $m[1];
            if (! empty($m[2])) {
                return (int) round($num * 60);
            }

            return (int) round($num);
        }
        if (preg_match('/^(\d+)\s*(?:m|mnt|menit|mins?)$/i', $s, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    public function helpText(): string
    {
        return "🤖 *PANDUAN KONTROL BOT RoK JOKI VIA WA* 🤖\n"
            ."━━━━━━━━━━━━━━━━━\n"
            ."🌾 *Selesai Macul / Panen:*\n"
            ."• *selesai 4180* _(atau *panen 4180*, *selesai 4180 4190*)_\n"
            ."• *selesai 4180 Therta* _(atas nama operator)_\n\n"
            ."📦 *Hitung & Kirim RSS (Format WA):*\n"
            ."• Kirim blok *f 2+2+3* / *w 2+4* / *s 1+3* / *g 3+5* untuk hitung instan\n"
            ."• Tambah baris atas *kirim 4180 NamaPembeli* _(atau *order 4180 Nama*, *stok 4180*, opsional *pajak 20%*, *harga 2500*)_ agar langsung masuk ke Kirim RSS / Buku Kas!\n\n"
            ."⏱️ *Cooldown & Jeda:*\n"
            ."• *4190 ready* / *reset cd 4180* _(paksa siap panen sekarang)_\n"
            ."• *otw 4190* _(auto siap panen & tandai dikerjakan meski masih CD)_\n"
            ."• *tambah cd 4180 60m* _(atau *+cd 4180 1.5j*)_\n"
            ."• *set cd 4180 4* _(ubah siklus dasar jadi 4 jam)_\n\n"
            ."🔒 *Kunci & Mode Tidur:*\n"
            ."• *kunci 4180* / *buka 4180* _(anti-tabrakan joki)_\n"
            ."• *tidur 4180* / *bangun 4180* _(jeda/aktif per KD)_\n"
            ."• *tidur bot* / *bangun bot* _(mode tidur global)_\n\n"
            ."📊 *Cek Data, Rekap & Akun:*\n"
            ."• *!jadwal* atau *cek 4180* _(status siap & jeda)_\n"
            ."• *!rekap* _(rekap target & estimasi gaji hari ini)_\n"
            ."• *!akun 4180* _(daftar Gmail & status di KD)_\n"
            ."• *!lapor sventh captcha* / *!aman sventh*\n"
            .'• *!saya NamaOperator* _(tautkan nomor WA Anda)_';
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function executeWhatsAppRss(array $parsed, string $senderName, RssCalculatorService $rssCalc): array
    {
        $intent = $parsed['intent'];
        $kdNum = $parsed['kd_number'];
        $calc = $parsed['calc'];
        $res = $calc['results'];

        $icons = ['food' => '🌽 Food', 'wood' => '🪵 Wood', 'stone' => '🪨 Stone', 'gold' => '🪙 Gold'];
        $lines = [];
        foreach (RssCalculatorService::RES_KEYS as $k) {
            if ($res[$k]['input'] > 0) {
                $formulaPart = preg_match('/[\+\-\*\/]/', $res[$k]['raw']) ? " _({$res[$k]['raw']})_" : '';
                $valShown = $rssCalc->fmtNum($res[$k]['gross']).'M';
                $netShown = $rssCalc->fmtNum($res[$k]['net']).'M';
                $lines[] = "• {$icons[$k]}: *{$valShown}*{$formulaPart} ➔ Bersih *{$netShown}*";
            }
        }
        $detailBlock = implode("\n", $lines);
        $grossStr = $rssCalc->fmtNum($calc['total_gross']).'M';
        $taxStr = $rssCalc->fmtNum($calc['total_tax']).'M';
        $netStr = $rssCalc->fmtNum($calc['total_net']).'M';
        $taxPctStr = $rssCalc->fmtNum($calc['tax']).'%';
        $priceLine = $calc['total_price'] > 0
            ? "\n💰 *Total Tagihan:* *Rp ".number_format($calc['total_price'], 0, ',', '.').'* (@ Rp '.number_format($calc['price_per_m'], 0, ',', '.').'/M)'
            : '';

        if ($intent === 'calc') {
            $msg = "🧮 *HITUNG RSS FORMAT WA* 🧮\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."{$detailBlock}\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."📦 *Total Kotor:* *{$grossStr}*\n"
                ."💸 *Pajak TP ({$taxPctStr}):* -{$taxStr}\n"
                ."✅ *Diterima Bersih:* *{$netStr}*{$priceLine}\n\n"
                .'_💡 Mau langsung masuk Kirim RSS & Buku Kas? Tambahkan baris atas: *kirim 4180 NamaPembeli* (atau *order 4180 Nama*, *stok 4180*)_';

            return ['action' => 'rss_calc', 'reply' => $msg];
        }

        if (! $kdNum || $kdNum <= 0) {
            return [
                'action' => 'rss_missing_kd',
                'reply' => "⚠️ Sebutkan nomor *KD tujuan* di baris atas!\nContoh:\n*kirim 4180 Sultan*\nf 2+2+3+5\nw 2+4\ns 1+3\ng 3+5",
            ];
        }

        // Mode TAMBAH STOK KD (masuk net ke tabel kingdoms)
        if ($intent === 'stok') {
            $kingdom = DB::transaction(function () use ($kdNum, $calc) {
                $k = Kingdom::where('kd_number', $kdNum)->lockForUpdate()->first();
                if (! $k) {
                    $k = Kingdom::create(['kd_number' => $kdNum, 'food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]);
                }
                foreach (RssCalculatorService::RES_KEYS as $rKey) {
                    $k->$rKey = (float) $k->$rKey + (float) ($calc['breakdown_net'][$rKey] ?? 0);
                }
                $k->save();

                return $k;
            });

            ActivityLog::record([
                'actor_name' => $senderName,
                'category' => 'Stok & KD',
                'action' => 'stok_rss_wa',
                'kd_number' => $kdNum,
                'target' => "Stok KD #{$kdNum} (Via WA)",
                'summary' => "Tambah stok RSS ke KD #{$kdNum} via Bot WA ({$calc['rss_type_label']}, Bersih {$netStr})",
                'details' => ['breakdown_net' => $calc['breakdown_net'], 'total_net' => $calc['total_net'], 'source' => 'whatsapp_bot'],
            ]);

            $stockSummary = "F: {$rssCalc->fmtNum((float) $kingdom->food)}M | W: {$rssCalc->fmtNum((float) $kingdom->wood)}M | S: {$rssCalc->fmtNum((float) $kingdom->stone)}M | G: {$rssCalc->fmtNum((float) $kingdom->gold)}M";
            $msg = "📥 *STOK RSS MASUK KD #{$kdNum} (Via WA)*\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."{$detailBlock}\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."✅ *Total Net Masuk:* *+{$netStr}*\n"
                ."📊 *Stok KD #{$kdNum} Kini:* {$stockSummary}";

            return ['action' => 'rss_stok', 'reply' => $msg];
        }

        // Mode KIRIM RSS (Completed + Potong Stok) atau ORDER (Pending)
        $isDirectSend = ($intent === 'kirim');
        $buyer = $parsed['buyer_name'] !== '' ? $parsed['buyer_name'] : "Kirim WA ({$senderName})";

        $saved = DB::transaction(function () use ($kdNum, $buyer, $calc, $isDirectSend) {
            $kingdom = null;
            if ($isDirectSend) {
                $kingdom = Kingdom::where('kd_number', $kdNum)->lockForUpdate()->first();
                if (! $kingdom) {
                    $kingdom = Kingdom::create(['kd_number' => $kdNum, 'food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]);
                }
                foreach (RssCalculatorService::RES_KEYS as $rKey) {
                    $qty = (float) ($calc['breakdown_gross'][$rKey] ?? 0);
                    if ($qty > 0) {
                        $kingdom->$rKey = (float) $kingdom->$rKey - $qty;
                    }
                }
                $kingdom->save();
            }

            $order = Order::create([
                'buyer_name' => $buyer,
                'kd_number' => $kdNum,
                'rss_type' => $calc['rss_type_label'],
                'rss_breakdown' => $calc['breakdown_gross'],
                'amount_requested' => $calc['total_net'],
                'amount_to_send' => $calc['total_gross'],
                'tax_percentage' => (int) round($calc['tax']),
                'total_price' => $calc['total_price'],
                'status' => $isDirectSend ? 'completed' : 'pending',
            ]);

            return ['order' => $order, 'kingdom' => $kingdom];
        });

        /** @var Order $order */
        $order = $saved['order'];
        $kingdom = $saved['kingdom'];

        ActivityLog::record([
            'actor_name' => $senderName,
            'category' => 'Order Kas',
            'action' => $isDirectSend ? 'kirim_rss_wa' : 'buat_order',
            'kd_number' => $kdNum,
            'target' => "Order #{$order->id} ({$buyer})",
            'summary' => ($isDirectSend ? 'Catat Kirim RSS & potong stok' : 'Catat Order Pending')." {$buyer} di KD #{$kdNum} via WA ({$calc['rss_type_label']}, Kirim {$grossStr}, Bersih {$netStr})",
            'details' => [
                'order_id' => $order->id,
                'rss_breakdown' => $calc['breakdown_gross'],
                'total_gross' => $calc['total_gross'],
                'total_net' => $calc['total_net'],
                'total_price' => $calc['total_price'],
                'source' => 'whatsapp_bot',
            ],
        ]);

        $dashUrl = str_replace('/jadwal', '/riwayat', BotNotificationController::resolveDashboardUrl());
        if ($isDirectSend && $kingdom) {
            $stockSummary = "F: {$rssCalc->fmtNum((float) $kingdom->food)}M | W: {$rssCalc->fmtNum((float) $kingdom->wood)}M | S: {$rssCalc->fmtNum((float) $kingdom->stone)}M | G: {$rssCalc->fmtNum((float) $kingdom->gold)}M";
            $msg = "🚚 *KIRIM RSS KD #{$kdNum} TERCATAT (LUNAS)!*\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."🧾 *Order:* #{$order->id} · 👤 *Pembeli:* {$buyer}\n"
                ."{$detailBlock}\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."📦 *Kirim Kotor:* *{$grossStr}* (Potong Stok Otomatis)\n"
                ."✅ *Diterima Bersih:* *{$netStr}* (TP {$taxPctStr}){$priceLine}\n"
                ."📊 *Sisa Stok KD #{$kdNum}:* {$stockSummary}\n"
                ."🔗 *Buku Kas:* {$dashUrl}";

            return ['action' => 'rss_kirim', 'reply' => $msg, 'order_id' => $order->id];
        }

        $msg = "📝 *ORDER RSS KD #{$kdNum} DICATAT (PENDING)!*\n"
            ."━━━━━━━━━━━━━━━━━\n"
            ."🧾 *Order:* #{$order->id} · 👤 *Pembeli:* {$buyer}\n"
            ."{$detailBlock}\n"
            ."━━━━━━━━━━━━━━━━━\n"
            ."📦 *Wajib Kirim:* *{$grossStr}* | ✅ *Bersih:* *{$netStr}* (TP {$taxPctStr}){$priceLine}\n"
            ."⏳ *Status:* Pending — tandai Lunas di Buku Kas saat pengiriman selesai.\n"
            ."🔗 *Buku Kas:* {$dashUrl}";

        return ['action' => 'rss_order', 'reply' => $msg, 'order_id' => $order->id];
    }
}
