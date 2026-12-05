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
use Illuminate\Support\Collection;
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

        // 1.5 CEK IDENTITAS WA PENGIRIM (!whoami / !siapa saya)
        if (preg_match('/^(?:[!\/]?(?:siapa\s+saya|whoami|id\s*wa|status\s+saya)|[!\/](?:siapa|cek\s+nama))$/i', $clean)) {
            return $this->cmdWhoAmI($senderName, $senderPhone);
        }

        // 2. BIND / SET NAMA OPERATOR UNTUK NOMOR WA INI (!saya Therta / !nama Raja iblis)
        if (preg_match('/^[!\/](?:saya|nama|aku|link|bind)\s+(.+)$/i', $clean, $m)) {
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

        // Pola C: kata selesai/done/kelar/beres tanpa menyebut KD (misal "Done" saat hanya 1 KD aktif dikerjakan)
        elseif (preg_match('/^[!\/]?(?:selesai(?:\s+macul|\s+panen|\s+farm)?|kelar(?:\s+macul)?|beres(?:\s+macul)?|done)$/i', $clean)) {
            $activeOtw = Kingdom::whereNotNull('replied_at')
                ->where('replied_at', '>=', now()->subHours(2))
                ->orderByDesc('replied_at')
                ->get();

            if ($activeOtw->isEmpty()) {
                return null;
            }

            $identity = $this->resolveDisplayIdentity($senderPhone, $senderName);
            $bySender = $activeOtw->filter(fn (Kingdom $k) => $k->replied_by !== null && strcasecmp($k->replied_by, $identity['worker']) === 0);
            $candidates = $bySender->isNotEmpty() ? $bySender : $activeOtw;

            if ($candidates->count() === 1) {
                /** @var Kingdom $onlyKd */
                $onlyKd = $candidates->first();
                $kds = [(int) $onlyKd->kd_number];
            } else {
                $kdTags = $candidates->map(fn (Kingdom $k) => '#'.$k->kd_number)->implode(', ');

                return [
                    'action' => 'panen_ambiguous_kd',
                    'reply' => "⚠️ Ada lebih dari 1 KD sedang dikerjakan ({$kdTags}).\nKetik nomor KD-nya, contoh: *done ".$candidates->first()->kd_number.'*',
                ];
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
        $resolved = $this->resolveOperatorStrict($kd, $senderName, $senderPhone, $explicitWorker);
        if (! $resolved['ok']) {
            return [
                'action' => $resolved['reason'] === 'explicit_not_found' ? 'worker_not_found' : 'sender_unrecognized',
                'reply' => $this->buildUnrecognizedIdentityReply(
                    $senderName,
                    $senderPhone,
                    $resolved['available'],
                    $resolved['explicit'] ?? null,
                    "selesai {$kd}"
                ),
            ];
        }
        $worker = $resolved['worker'];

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
        if (! $shouldLock) {
            $kingdom = Kingdom::firstOrCreate(
                ['kd_number' => $kd],
                ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
            );
            $prev = $kingdom->getActiveLockHolder();
            $kingdom->locked_by = null;
            $kingdom->locked_at = null;
            $kingdom->save();

            ActivityLog::record([
                'actor_name' => $senderName,
                'credited_worker' => $prev,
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

        $resolved = $this->resolveOperatorStrict($kd, $senderName, $senderPhone, $explicitWorker);
        if (! $resolved['ok']) {
            return [
                'action' => $resolved['reason'] === 'explicit_not_found' ? 'worker_not_found' : 'sender_unrecognized',
                'reply' => $this->buildUnrecognizedIdentityReply(
                    $senderName,
                    $senderPhone,
                    $resolved['available'],
                    $resolved['explicit'] ?? null,
                    "kunci {$kd}"
                ),
            ];
        }
        $worker = $resolved['worker'];

        $kingdom = Kingdom::firstOrCreate(
            ['kd_number' => $kd],
            ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
        );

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
    private function cmdWhoAmI(string $senderName, string $senderPhone): array
    {
        $cleanPhone = self::normalizeWaPhone($senderPhone);
        $identity = $this->resolveDisplayIdentity($cleanPhone, $senderName);
        $phoneLabel = $cleanPhone !== '' ? "+{$cleanPhone}" : '(tidak terbaca)';
        $available = User::where('is_admin', false)->pluck('name')->map(fn ($n) => (string) $n)->all();
        $bindList = implode("\n", array_map(fn ($op) => "• *!saya {$op}*", $available));

        if ($identity['matched']) {
            return [
                'action' => 'whoami_ok',
                'reply' => "👤 *PROFIL WA KAMU*\n"
                    ."━━━━━━━━━━━━━━━━━\n"
                    ."📱 *Nomor:* {$phoneLabel}\n"
                    ."💬 *Nama WA:* {$senderName}\n"
                    ."✅ *Terhubung ke Operator:* *{$identity['worker']}* _(via {$identity['via']})_\n"
                    ."_Jika ingin ganti operator, ketik salah satu:_\n{$bindList}",
            ];
        }

        return [
            'action' => 'whoami_unlinked',
            'reply' => "👤 *PROFIL WA KAMU*\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."📱 *Nomor:* {$phoneLabel}\n"
                ."💬 *Nama WA:* {$senderName}\n"
                ."⚠️ *Status:* Belum terhubung ke Operator manapun.\n"
                ."Silakan ketik salah satu untuk menautkan:\n{$bindList}",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdBindSender(string $senderPhone, string $targetName): array
    {
        $cleanPhone = self::normalizeWaPhone($senderPhone);
        if ($cleanPhone === '') {
            return ['action' => 'bind_no_phone', 'reply' => '⚠️ Nomor WA pengirim tidak terbaca oleh webhook.'];
        }

        $operators = User::where('is_admin', false)->get();
        $matchedName = $this->matchCandidateToOperator($targetName, $operators);
        $matchedUser = $matchedName !== null
            ? $operators->firstWhere('name', $matchedName)
            : null;

        if (! $matchedUser) {
            $avail = $operators->pluck('name')->implode(', ');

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
            'reply' => "✅ *TAUTAN WA BERHASIL!*\nNomor WA (+{$cleanPhone}) terhubung ke Operator *{$matchedUser->name}*.\nSekarang setiap *selesai <KD>*, *otw <KD>*, atau *kunci <KD>* otomatis masuk ke *{$matchedUser->name}*.",
        ];
    }

    /**
     * Normalisasi nomor WA dari Fonnte (menangani @s.whatsapp.net, @c.us, :deviceSuffix, 08xxx, +628xxx).
     */
    public static function normalizeWaPhone(string $raw): string
    {
        $rawTrim = trim($raw);
        if ($rawTrim === '' || str_contains(strtolower($rawTrim), '@g.us')) {
            return '';
        }

        $beforeAt = explode('@', $rawTrim)[0];
        $beforeColon = explode(':', $beforeAt)[0];
        $digits = preg_replace('/[^0-9]/', '', $beforeColon) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '08')) {
            $digits = '62'.substr($digits, 1);
        }

        return strlen($digits) >= 8 ? $digits : '';
    }

    /**
     * Catat daftar kontak pengirim WA terbaru agar Admin mudah menautkan nomor WA di Panel Admin Web.
     */
    public function recordSeenSender(string $senderPhone, string $rawName, string $message = ''): void
    {
        $cleanPhone = self::normalizeWaPhone($senderPhone);
        $cleanName = trim($rawName);
        if ($cleanPhone === '' && ($cleanName === '' || $cleanName === 'Anggota Grup' || $cleanName === 'Operator')) {
            return;
        }

        $key = $cleanPhone !== '' ? $cleanPhone : 'name:'.strtolower($cleanName);
        $seen = $this->getSeenSenders();
        $nowWib = now()->setTimezone(OperatorRecapService::TZ)->format('d/m H:i').' WIB';

        $existing = $seen[$key] ?? null;
        $snippet = mb_substr(trim((string) preg_replace('/\s+/', ' ', $message)), 0, 80);

        if (is_array($existing)
            && ($existing['raw_name'] ?? '') === $cleanName
            && ($existing['last_message'] ?? '') === $snippet
            && ($existing['last_seen_at'] ?? '') === $nowWib) {
            return;
        }

        $seen[$key] = [
            'phone' => $cleanPhone,
            'raw_name' => $cleanName !== '' ? $cleanName : ('+'.$cleanPhone),
            'last_message' => $snippet,
            'last_seen_at' => $nowWib,
            'updated_ts' => time(),
        ];

        uasort($seen, fn ($a, $b) => (int) ($b['updated_ts'] ?? 0) <=> (int) ($a['updated_ts'] ?? 0));
        if (count($seen) > 40) {
            $seen = array_slice($seen, 0, 40, true);
        }

        BotSetting::set('wa_seen_senders', json_encode($seen));
    }

    /**
     * Resolusi tampilan nama pengirim WA untuk OTW / ActivityLog (misal "Rois" -> "Raja iblis").
     *
     * @return array{matched: bool, worker: string, via: string}
     */
    public function resolveDisplayIdentity(string $senderPhone, string $rawName): array
    {
        $operators = User::where('is_admin', false)->get();
        $opNames = $operators->pluck('name')->map(fn ($n) => (string) $n)->all();
        $cleanPhone = self::normalizeWaPhone($senderPhone);

        if ($cleanPhone !== '') {
            $map = $this->getPhoneMap();
            if (! empty($map[$cleanPhone]) && in_array($map[$cleanPhone], $opNames, true)) {
                return ['matched' => true, 'worker' => $map[$cleanPhone], 'via' => 'nomor WA'];
            }
        }

        $matchedByName = $this->matchCandidateToOperator($rawName, $operators);
        if ($matchedByName !== null) {
            return ['matched' => true, 'worker' => $matchedByName, 'via' => 'nama/alias WA'];
        }

        $fallback = trim($rawName);
        if ($fallback === '' || $fallback === 'Anggota Grup') {
            $fallback = $cleanPhone !== '' ? ('+'.$cleanPhone) : 'Operator';
        }

        return ['matched' => false, 'worker' => $fallback, 'via' => 'unlinked'];
    }

    /**
     * Resolusi ketat Operator non-admin pengirim perintah WA (tidak pernah asal menebak ke operator lain).
     *
     * @return array{ok: true, worker: string, via: string}|array{ok: false, reason: string, available: array<int, string>, explicit?: string}
     */
    public function resolveOperatorStrict(int $kd, string $senderName, string $senderPhone = '', ?string $explicitWorker = null): array
    {
        $operators = User::where('is_admin', false)->get();
        $opNames = array_values($operators->pluck('name')->map(fn ($n) => (string) $n)->all());

        // 1. Jika disebutkan eksplisit dalam perintah ("selesai 4190 Raja iblis" atau "selesai 4190 rois")
        if ($explicitWorker !== null && trim($explicitWorker) !== '') {
            $cleanExplicit = trim(ltrim($explicitWorker, '@'));
            $matched = $this->matchCandidateToOperator($cleanExplicit, $operators);
            if ($matched !== null) {
                return ['ok' => true, 'worker' => $matched, 'via' => 'explicit'];
            }

            return [
                'ok' => false,
                'reason' => 'explicit_not_found',
                'explicit' => $cleanExplicit,
                'available' => $opNames,
            ];
        }

        // 2. Cocokkan Nomor HP WA yang tersimpan di wa_phone_map (paling akurat & unik per orang)
        $cleanPhone = self::normalizeWaPhone($senderPhone);
        if ($cleanPhone !== '') {
            $map = $this->getPhoneMap();
            if (! empty($map[$cleanPhone]) && in_array($map[$cleanPhone], $opNames, true)) {
                return ['ok' => true, 'worker' => $map[$cleanPhone], 'via' => 'phone_map'];
            }
        }

        // 3. Cocokkan WA pushname / alias Admin / prefix email unik operator (misal "Rois" -> "roisaenjeaye@..." -> "Raja iblis")
        $matched = $this->matchCandidateToOperator($senderName, $operators);
        if ($matched !== null) {
            return ['ok' => true, 'worker' => $matched, 'via' => 'name_alias_email'];
        }

        // 4. JANGAN PERNAH fallback menebak ke $opNames[0] (Therta)! Kembalikan status unrecognized agar tidak salah orang.
        return [
            'ok' => false,
            'reason' => 'sender_unrecognized',
            'available' => $opNames,
        ];
    }

    /**
     * Resolusi nama Operator non-admin yang dikreditkan (wrapper kompatibilitas untuk caller yang butuh string).
     */
    public function resolveOperatorName(int $kd, string $senderName, string $senderPhone = '', ?string $explicitWorker = null): string
    {
        $res = $this->resolveOperatorStrict($kd, $senderName, $senderPhone, $explicitWorker);
        if ($res['ok']) {
            return $res['worker'];
        }

        $opNames = $res['available'];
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
     * Cocokkan nama/alias/email kandidat secara aman & hanya kembalikan bila unik ke 1 operator.
     *
     * @param  Collection<int, User>  $operators
     */
    private function matchCandidateToOperator(string $candidate, Collection $operators): ?string
    {
        $needle = strtolower(trim($candidate));
        if ($needle === '' || $needle === 'anggota grup' || $needle === 'operator') {
            return null;
        }

        $opNames = $operators->pluck('name')->map(fn ($n) => (string) $n)->all();

        // A. Exact match nama operator
        foreach ($opNames as $op) {
            if (strtolower($op) === $needle) {
                return $op;
            }
        }

        // B. Alias yang dikonfigurasi Admin di wa_alias_map (exact)
        $aliasMap = $this->getAliasMap();
        if (! empty($aliasMap[$needle]) && in_array($aliasMap[$needle], $opNames, true)) {
            return $aliasMap[$needle];
        }

        // Strip karakter non-alfanumerik/spasi untuk perbandingan kata fleksibel
        $cleanNeedle = trim(preg_replace('/[^a-z0-9\s]/', ' ', $needle) ?? '');
        if ($cleanNeedle !== '' && ! empty($aliasMap[$cleanNeedle]) && in_array($aliasMap[$cleanNeedle], $opNames, true)) {
            return $aliasMap[$cleanNeedle];
        }

        // C. Partial name match hanya jika unik (minimal 3 karakter)
        if (strlen($cleanNeedle) >= 3) {
            $nameMatches = [];
            foreach ($opNames as $op) {
                $opLower = strtolower($op);
                if (str_contains($cleanNeedle, $opLower) || str_contains($opLower, $cleanNeedle)) {
                    $nameMatches[] = $op;
                }
            }
            if (count($nameMatches) === 1) {
                return $nameMatches[0];
            }

            // D. Unique prefix/substring di local-part email operator non-admin (misal WA "Rois" -> "roisaenjeaye@gmail.com" => "Raja iblis")
            $compactNeedle = preg_replace('/\s+/', '', $cleanNeedle) ?? '';
            if (strlen($compactNeedle) >= 3) {
                $emailMatches = [];
                foreach ($operators as $opUser) {
                    $emailLocal = strtolower(strstr((string) $opUser->email, '@', true) ?: (string) $opUser->email);
                    if ($emailLocal !== '' && (str_starts_with($emailLocal, $compactNeedle) || str_contains($emailLocal, $compactNeedle))) {
                        $emailMatches[] = (string) $opUser->name;
                    }
                }
                $emailMatches = array_values(array_unique($emailMatches));
                if (count($emailMatches) === 1) {
                    return $emailMatches[0];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $availableOps
     */
    private function buildUnrecognizedIdentityReply(
        string $senderName,
        string $senderPhone,
        array $availableOps,
        ?string $explicitInvalid,
        string $sampleCmd
    ): string {
        $availStr = implode(', ', $availableOps);
        if ($explicitInvalid !== null) {
            return "⚠️ Operator *{$explicitInvalid}* tidak terdaftar.\nOperator tersedia: *{$availStr}*\nContoh: *{$sampleCmd} ".($availableOps[0] ?? 'Raja iblis').'*';
        }

        $cleanPhone = self::normalizeWaPhone($senderPhone);
        $whoLabel = trim($senderName) !== '' ? $senderName : 'Pengirim';
        if ($cleanPhone !== '') {
            $whoLabel .= " (+{$cleanPhone})";
        }
        $bindExamples = implode("\n", array_map(fn ($op) => "• *!saya {$op}*", $availableOps));

        return "❓ *IDENTITAS WA BELUM TERHUBUNG*\n"
            ."━━━━━━━━━━━━━━━━━\n"
            ."👤 *Pengirim:* {$whoLabel}\n"
            ."Agar poin macul tidak masuk ke orang yang salah, tautkan nomor WA kamu dulu (cukup 1x):\n"
            ."{$bindExamples}\n\n"
            .'Atau sebut nama di perintah: *'.$sampleCmd.' '.($availableOps[0] ?? 'Raja iblis').'*';
    }

    /**
     * @return array<string, string>
     */
    public function getPhoneMap(): array
    {
        $raw = (string) BotSetting::get('wa_phone_map', '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        $clean = [];
        foreach ($decoded as $k => $v) {
            $normKey = self::normalizeWaPhone((string) $k);
            if ($normKey !== '' && is_string($v) && trim($v) !== '') {
                $clean[$normKey] = trim($v);
            }
        }

        return $clean;
    }

    /**
     * @return array<string, string>
     */
    public function getAliasMap(): array
    {
        $raw = (string) BotSetting::get('wa_alias_map', '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        $clean = [];
        foreach ($decoded as $k => $v) {
            $ak = strtolower(trim((string) $k));
            if ($ak !== '' && is_string($v) && trim($v) !== '') {
                $clean[$ak] = trim($v);
            }
        }

        return $clean;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getSeenSenders(): array
    {
        $raw = (string) BotSetting::get('wa_seen_senders', '');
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
            ."📦 *Hitung, Target & Kirim RSS (Format WA):*\n"
            ."• Kirim blok *f 2+2+3* / *w 2+4* / *s 1+3* / *g 3+5* untuk hitung instan\n"
            ."• Pakai target: *4180 target 100/100/100/100* _(atau *4180 kurang 15/40/0/0*)_ lalu enter & tulis *f/w/s/g* — sisa terhitung otomatis & bisa dilanjutkan di chat berikutnya!\n"
            ."• *!target* / *cek target 4180* / *reset target 4180* _(lihat / hapus target aktif)_\n"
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
            ."• *!saya Raja iblis* / *!saya Therta* _(tautkan nomor WA)_\n"
            .'• *!whoami* _(cek akun WA Anda terhubung ke siapa)_';
    }

    private const WA_TARGETS_SETTING_KEY = 'wa_rss_targets';

    /**
     * @param  array<string, mixed>  $parsed
     * @return array<string, mixed>
     */
    private function executeWhatsAppRss(array $parsed, string $senderName, RssCalculatorService $rssCalc): array
    {
        $intent = (string) ($parsed['intent'] ?? 'calc');
        $kdNum = isset($parsed['kd_number']) ? (int) $parsed['kd_number'] : null;

        if ($intent === 'target_list') {
            return $this->cmdTargetList($rssCalc);
        }
        if ($intent === 'target_status') {
            return $this->cmdTargetStatus((int) $kdNum, $rssCalc);
        }
        if ($intent === 'target_reset') {
            return $this->cmdTargetReset($kdNum);
        }

        $calc = $parsed['calc'];
        $rawInputs = is_array($parsed['raw_inputs'] ?? null) ? $parsed['raw_inputs'] : [];
        $hasRssLines = (bool) ($parsed['has_rss_lines'] ?? true);
        $targetVector = is_array($parsed['target_vector'] ?? null) ? $parsed['target_vector'] : null;
        $remainingVector = is_array($parsed['remaining_vector'] ?? null) ? $parsed['remaining_vector'] : null;
        $resetTarget = (bool) ($parsed['reset_target'] ?? false);
        $explicitTax = (bool) ($parsed['explicit_tax'] ?? false);

        // Jika target aktif (atau disebut di pesan) dan mode 'target_net' (target bersih), angka f/w/s/g diperlakukan sebagai gross kiriman yang dipotong pajak -> net untuk dibandingkan ke target bersih.
        $existingTargets = $this->getWaRssTargets();
        $activeTargetEntry = $kdNum ? ($existingTargets[$kdNum] ?? null) : null;
        $hasActiveUnfinishedTarget = $activeTargetEntry !== null && empty($activeTargetEntry['completed']);
        $isTargetModeActive = $intent !== 'stok' && ($targetVector !== null || $remainingVector !== null || $hasActiveUnfinishedTarget);

        $effectiveTargetMode = $calc['mode'];
        if ($isTargetModeActive && $targetVector === null && $activeTargetEntry !== null) {
            $effectiveTargetMode = (string) ($activeTargetEntry['mode'] ?? $calc['mode']);
        }

        $effectiveTax = (float) $calc['tax'];
        if ($isTargetModeActive && ! $explicitTax && $targetVector === null && $activeTargetEntry !== null && isset($activeTargetEntry['tax'])) {
            $effectiveTax = (float) $activeTargetEntry['tax'];
        }

        if ($isTargetModeActive && $hasRssLines && ($calc['mode'] === 'target_net' || abs($effectiveTax - (float) $calc['tax']) > 0.001)) {
            $calc = $rssCalc->computeTotals($rawInputs, 'deduct_tax', $effectiveTax, (float) $calc['price_per_m']);
        }

        $targetProgress = $isTargetModeActive
            ? $this->applyTargetTracking(
                $kdNum,
                $targetVector,
                $remainingVector,
                $resetTarget,
                $hasRssLines,
                $calc,
                $effectiveTargetMode,
                $effectiveTax,
                trim((string) ($parsed['buyer_name'] ?? '')),
                $senderName,
                $intent
            )
            : null;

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

        if ($intent === 'target_set' || ($intent === 'calc' && $targetProgress !== null)) {
            return $this->buildTargetReply($targetProgress ?? [], $calc, $detailBlock, $hasRssLines, $rssCalc);
        }

        if ($intent === 'calc') {
            $msg = "🧮 *HITUNG RSS FORMAT WA* 🧮\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."{$detailBlock}\n"
                ."━━━━━━━━━━━━━━━━━\n"
                ."📦 *Total Kotor:* *{$grossStr}*\n"
                ."💸 *Pajak TP ({$taxPctStr}):* -{$taxStr}\n"
                ."✅ *Diterima Bersih:* *{$netStr}*{$priceLine}\n\n"
                .'_💡 Mau langsung masuk Kirim RSS & Buku Kas? Tambahkan baris atas: *kirim 4180 NamaPembeli* (atau *4180 target 100/100/100/100* untuk hitung target bertahap)_';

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

        $targetSection = $targetProgress !== null
            ? "\n━━━━━━━━━━━━━━━━━\n".$this->formatTargetProgressBlock($targetProgress, $rssCalc)
            : '';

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
                ."📊 *Sisa Stok KD #{$kdNum}:* {$stockSummary}{$targetSection}\n"
                ."🔗 *Buku Kas:* {$dashUrl}";

            return ['action' => 'rss_kirim', 'reply' => $msg, 'order_id' => $order->id, 'target_progress' => $targetProgress];
        }

        $msg = "📝 *ORDER RSS KD #{$kdNum} DICATAT (PENDING)!*\n"
            ."━━━━━━━━━━━━━━━━━\n"
            ."🧾 *Order:* #{$order->id} · 👤 *Pembeli:* {$buyer}\n"
            ."{$detailBlock}\n"
            ."━━━━━━━━━━━━━━━━━\n"
            ."📦 *Wajib Kirim:* *{$grossStr}* | ✅ *Bersih:* *{$netStr}* (TP {$taxPctStr}){$priceLine}\n"
            ."⏳ *Status:* Pending — tandai Lunas di Buku Kas saat pengiriman selesai.{$targetSection}\n"
            ."🔗 *Buku Kas:* {$dashUrl}";

        return ['action' => 'rss_order', 'reply' => $msg, 'order_id' => $order->id, 'target_progress' => $targetProgress];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function getWaRssTargets(): array
    {
        $raw = (string) BotSetting::get(self::WA_TARGETS_SETTING_KEY, '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, float|int>  $a
     * @param  array<string, float|int>  $b
     */
    private function vectorsEqual(array $a, array $b): bool
    {
        foreach (RssCalculatorService::RES_KEYS as $k) {
            if (abs((float) ($a[$k] ?? 0) - (float) ($b[$k] ?? 0)) > 0.01) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, float>|null  $targetVector
     * @param  array<string, float>|null  $remainingVector
     * @param  array<string, mixed>  $calc
     * @return array<string, mixed>
     */
    private function applyTargetTracking(
        ?int $kdNum,
        ?array $targetVector,
        ?array $remainingVector,
        bool $resetTarget,
        bool $hasRssLines,
        array $calc,
        string $effectiveMode,
        float $effectiveTax,
        string $buyerName,
        string $senderName,
        string $intent
    ): array {
        $batchAdd = ['food' => 0.0, 'wood' => 0.0, 'stone' => 0.0, 'gold' => 0.0];
        if ($hasRssLines) {
            $src = ($effectiveMode === 'target_net') ? $calc['breakdown_net'] : $calc['breakdown_gross'];
            foreach (RssCalculatorService::RES_KEYS as $k) {
                $batchAdd[$k] = round((float) ($src[$k] ?? 0), 2);
            }
        }

        $computeState = function (?array $existing) use (
            $kdNum,
            $targetVector,
            $remainingVector,
            $resetTarget,
            $hasRssLines,
            $batchAdd,
            $effectiveMode,
            $effectiveTax,
            $buyerName,
            $senderName,
            $intent
        ): array {
            $zeroVec = ['food' => 0.0, 'wood' => 0.0, 'stone' => 0.0, 'gold' => 0.0];
            $effectiveTarget = $targetVector
                ?? (is_array($existing['target'] ?? null) ? $existing['target'] : null)
                ?? $remainingVector
                ?? $zeroVec;

            $sameBuyer = $buyerName === ''
                || empty($existing['buyer_name'])
                || strcasecmp($buyerName, (string) $existing['buyer_name']) === 0;
            $isSameTarget = $existing !== null
                && $targetVector !== null
                && is_array($existing['target'] ?? null)
                && $this->vectorsEqual($targetVector, $existing['target'])
                && (string) ($existing['mode'] ?? 'deduct_tax') === $effectiveMode
                && $sameBuyer;
            $existingCompleted = $existing !== null && ! empty($existing['completed']);

            $statusEvent = 'batch_added';
            $priorSent = $zeroVec;
            $priorBatchCount = 0;
            $priorBatches = [];
            $resolvedBuyer = $buyerName !== '' ? $buyerName : (string) ($existing['buyer_name'] ?? '');

            if ($resetTarget) {
                $statusEvent = $hasRssLines ? 'reset_and_started' : 'initialized';
                $resolvedBuyer = $buyerName;
            } elseif ($remainingVector !== null) {
                // Pengirim secara eksplisit menyertakan angka kurangnya (misal "4180 100/100/100/100 kurang 15/40/0/0")
                foreach (RssCalculatorService::RES_KEYS as $k) {
                    $tVal = (float) ($effectiveTarget[$k] ?? 0);
                    $rVal = (float) ($remainingVector[$k] ?? 0);
                    $priorSent[$k] = round(max(0.0, $tVal - $rVal), 2);
                }
                if ($existing !== null && is_array($existing['batches'] ?? null) && $isSameTarget) {
                    $priorBatchCount = (int) ($existing['batch_count'] ?? 0);
                    $priorBatches = $existing['batches'];
                }
                $statusEvent = $hasRssLines ? 'resumed_from_remaining' : 'remaining_updated';
            } elseif ($targetVector === null && $existing !== null && ! $existingCompleted) {
                $priorSent = is_array($existing['sent'] ?? null) ? $existing['sent'] : $zeroVec;
                $priorBatchCount = (int) ($existing['batch_count'] ?? 0);
                $priorBatches = is_array($existing['batches'] ?? null) ? $existing['batches'] : [];
                $statusEvent = $hasRssLines ? 'continued' : 'status_existing';
            } elseif ($isSameTarget && ! $existingCompleted) {
                $priorSent = is_array($existing['sent'] ?? null) ? $existing['sent'] : $zeroVec;
                $priorBatchCount = (int) ($existing['batch_count'] ?? 0);
                $priorBatches = is_array($existing['batches'] ?? null) ? $existing['batches'] : [];
                $statusEvent = $hasRssLines ? 'continued' : 'status_existing';
            } else {
                $statusEvent = $hasRssLines ? 'started' : 'initialized';
                if (! $isSameTarget) {
                    $resolvedBuyer = $buyerName;
                }
            }

            $newSent = [];
            $newRemaining = [];
            $newOver = [];
            $remainingSum = 0.0;
            $targetSum = 0.0;

            foreach (RssCalculatorService::RES_KEYS as $k) {
                $tVal = round((float) ($effectiveTarget[$k] ?? 0), 2);
                $sVal = round((float) ($priorSent[$k] ?? 0) + (float) $batchAdd[$k], 2);
                $remVal = round(max(0.0, $tVal - $sVal), 2);
                $overVal = round(max(0.0, $sVal - $tVal), 2);

                $effectiveTarget[$k] = $tVal;
                $newSent[$k] = $sVal;
                $newRemaining[$k] = $remVal;
                $newOver[$k] = $overVal;
                $remainingSum += $remVal;
                $targetSum += $tVal;
            }

            $completed = $targetSum > 0 && $remainingSum <= 0.001;
            $batchCount = $hasRssLines ? ($priorBatchCount + 1) : $priorBatchCount;
            $batches = $priorBatches;
            if ($hasRssLines) {
                $batches[] = [
                    'at' => now()->toIso8601String(),
                    'by' => $senderName,
                    'added' => $batchAdd,
                    'via' => $intent,
                ];
                if (count($batches) > 15) {
                    $batches = array_slice($batches, -15);
                }
            }

            $storedEntry = [
                'kd_number' => $kdNum,
                'target' => $effectiveTarget,
                'sent' => $newSent,
                'remaining' => $newRemaining,
                'over' => $newOver,
                'mode' => $effectiveMode,
                'tax' => $effectiveTax,
                'buyer_name' => $resolvedBuyer,
                'batch_count' => $batchCount,
                'batches' => $batches,
                'completed' => $completed,
                'updated_by' => $senderName,
                'updated_at' => now()->toIso8601String(),
            ];

            return [
                'entry' => $storedEntry,
                'status_event' => $statusEvent,
                'batch_added' => $batchAdd,
                'persisted' => ($kdNum !== null && $kdNum > 0),
                'remaining_sum' => round($remainingSum, 2),
                'target_sum' => round($targetSum, 2),
            ];
        };

        if (! $kdNum || $kdNum <= 0) {
            return $computeState(null);
        }

        return DB::transaction(function () use ($kdNum, $computeState) {
            $setting = BotSetting::where('key', self::WA_TARGETS_SETTING_KEY)->lockForUpdate()->first();
            $all = [];
            if ($setting && ! empty($setting->value)) {
                $decoded = json_decode((string) $setting->value, true);
                if (is_array($decoded)) {
                    $all = $decoded;
                }
            }

            $kdKey = (string) $kdNum;
            $existing = isset($all[$kdKey]) && is_array($all[$kdKey]) ? $all[$kdKey] : null;
            $result = $computeState($existing);

            $all[$kdKey] = $result['entry'];
            BotSetting::set(self::WA_TARGETS_SETTING_KEY, json_encode($all, JSON_UNESCAPED_UNICODE));

            return $result;
        });
    }

    /**
     * @param  array<string, mixed>  $progress
     * @param  array<string, mixed>  $calc
     * @return array<string, mixed>
     */
    private function buildTargetReply(array $progress, array $calc, string $detailBlock, bool $hasRssLines, RssCalculatorService $rssCalc): array
    {
        $entry = $progress['entry'];
        $kdNum = $entry['kd_number'] ?? null;
        $kdTitle = ($kdNum && $kdNum > 0) ? " KD #{$kdNum}" : '';
        $buyerLine = ! empty($entry['buyer_name']) ? "\n👤 *Pembeli:* {$entry['buyer_name']}" : '';
        $modeTag = ($entry['mode'] ?? 'deduct_tax') === 'target_net' ? ' _(Target Bersih)_' : '';

        $batchSection = '';
        if ($hasRssLines) {
            $grossStr = $rssCalc->fmtNum((float) $calc['total_gross']).'M';
            $netStr = $rssCalc->fmtNum((float) $calc['total_net']).'M';
            $taxPctStr = $rssCalc->fmtNum((float) $calc['tax']).'%';
            $priceLine = $calc['total_price'] > 0
                ? "\n💰 *Tagihan Batch Ini:* *Rp ".number_format((float) $calc['total_price'], 0, ',', '.').'* (@ Rp '.number_format((float) $calc['price_per_m'], 0, ',', '.').'/M)'
                : '';

            $batchSection = "\n_Hitungan Batch Ini:_\n"
                ."{$detailBlock}\n"
                ."📦 *Batch Ini:* *{$grossStr}* Kotor | ✅ *Bersih:* *{$netStr}* (TP {$taxPctStr}){$priceLine}\n"
                .'━━━━━━━━━━━━━━━━━';
        }

        $eventNotice = match ($progress['status_event'] ?? '') {
            'status_existing' => "\n_ℹ️ KD #{$kdNum} masih punya target aktif — progres sebelumnya tetap dipertahankan (tidak di-reset)._",
            'remaining_updated' => "\n_🔄 Sisa awal diperbarui dari catatan kurang sebelum menghitung batch._",
            default => '',
        };

        $progressBlock = $this->formatTargetProgressBlock($progress, $rssCalc);

        $footerHint = '';
        if (empty($progress['persisted'])) {
            $footerHint = "\n\n_💡 Catatan: Sertakan nomor KD (misal *4180 target ".$rssCalc->formatVector($entry['target']).'*) agar progres tersimpan antar-chat._';
        } elseif (! empty($entry['completed'])) {
            $footerHint = "\n\n_🔄 Untuk mulai target baru di KD #{$kdNum}, kirim *target baru {$kdNum} 100/100/100/100* atau *reset target {$kdNum}*._";
        } else {
            $targetVecStr = $rssCalc->formatVector($entry['target']);
            $remVecStr = $rssCalc->formatVector($entry['remaining']);
            $footerHint = "\n\n_💡 Lanjut kirim sisanya pakai format sama:_\n"
                ."*{$kdNum} {$targetVecStr}*\n"
                ."_(atau *{$kdNum} kurang {$remVecStr}*)_\n"
                .'_Lalu enter & isi *f / w / s / g* yang dikirim._';
        }

        $msg = "🎯 *TARGET KIRIM RSS{$kdTitle}*{$modeTag} 🎯\n"
            .'━━━━━━━━━━━━━━━━━'
            .$buyerLine
            .$eventNotice
            .$batchSection
            ."\n".$progressBlock
            .$footerHint;

        return [
            'action' => 'rss_target',
            'reply' => $msg,
            'target_progress' => $progress,
        ];
    }

    /**
     * @param  array<string, mixed>  $progress
     */
    private function formatTargetProgressBlock(array $progress, RssCalculatorService $rssCalc): string
    {
        $entry = $progress['entry'];
        $target = $entry['target'];
        $sent = $entry['sent'];
        $rem = $entry['remaining'];
        $over = $entry['over'] ?? ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0];
        $mode = (string) ($entry['mode'] ?? 'deduct_tax');
        $taxFactor = max(0.01, 1.0 - ((float) ($entry['tax'] ?? 8.0) / 100.0));

        $icons = ['food' => '🌽 Food', 'wood' => '🪵 Wood', 'stone' => '🪨 Stone', 'gold' => '🪙 Gold'];
        $targetStr = $rssCalc->formatVector($target);
        $sentStr = $rssCalc->formatVector($sent);
        $remStr = $rssCalc->formatVector($rem);

        $rows = [];
        $grossRemVec = [];
        foreach (RssCalculatorService::RES_KEYS as $k) {
            $tVal = (float) ($target[$k] ?? 0);
            $sVal = (float) ($sent[$k] ?? 0);
            $rVal = (float) ($rem[$k] ?? 0);
            $oVal = (float) ($over[$k] ?? 0);
            $grossRem = $mode === 'target_net' ? round($rVal / $taxFactor, 2) : $rVal;
            $grossRemVec[$k] = $grossRem;

            if ($tVal <= 0 && $sVal <= 0) {
                continue;
            }

            $sDisp = $rssCalc->fmtNum($sVal).'M';
            $tDisp = $rssCalc->fmtNum($tVal).'M';
            if ($rVal > 0.001) {
                $rDisp = $rssCalc->fmtNum($rVal).'M';
                $grossHint = $mode === 'target_net'
                    ? ' _(Kirim ~'.$rssCalc->fmtNum($grossRem).'M)_'
                    : '';
                $rows[] = "• {$icons[$k]}: *{$sDisp}* / {$tDisp} ➔ *Kurang {$rDisp}*{$grossHint}";
            } elseif ($oVal > 0.01) {
                $rows[] = "• {$icons[$k]}: *{$sDisp}* / {$tDisp} ✅ _(Lebih +".$rssCalc->fmtNum($oVal).'M)_';
            } else {
                $rows[] = "• {$icons[$k]}: *{$sDisp}* / {$tDisp} ✅";
            }
        }

        $unitSuffix = $mode === 'target_net' ? ' Net' : '';
        $rowsText = implode("\n", $rows);
        $remTotalDisp = $rssCalc->fmtNum((float) ($progress['remaining_sum'] ?? 0)).'M';

        if (! empty($entry['completed'])) {
            return "📊 *Progres Target ({$targetStr}{$unitSuffix}):*\n"
                ."{$rowsText}\n"
                ."📤 *Total Terkirim:* *{$sentStr}*\n"
                ."🎉 *STATUS: TARGET TERCAPAI (100%)!*\n"
                .'⏳ *Total Kurang:* *0/0/0/0*';
        }

        $grossNeededLine = $mode === 'target_net'
            ? "\n📦 *Est. Wajib Kirim Kotor:* *".$rssCalc->formatVector($grossRemVec).'*'
            : '';

        return "📊 *Progres Target ({$targetStr}{$unitSuffix}):*\n"
            ."{$rowsText}\n"
            ."📤 *Total Terkirim:* *{$sentStr}*\n"
            ."⏳ *Total Kurang:* *{$remStr}* *({$remTotalDisp} lagi)*{$grossNeededLine}";
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdTargetStatus(int $kdNum, RssCalculatorService $rssCalc): array
    {
        $targets = $this->getWaRssTargets();
        $entry = $targets[$kdNum] ?? null;

        if ($entry === null) {
            return [
                'action' => 'rss_target_status',
                'reply' => "ℹ️ *STATUS TARGET KD #{$kdNum}*\n"
                    ."Belum ada target kiriman RSS aktif di KD #{$kdNum}.\n\n"
                    ."Contoh mulai target baru:\n*{$kdNum} target 100/100/100/100*\nf 20+30\nw 10+15",
            ];
        }

        $remSum = 0.0;
        foreach (RssCalculatorService::RES_KEYS as $k) {
            $remSum += (float) ($entry['remaining'][$k] ?? 0);
        }

        $progress = [
            'entry' => $entry,
            'status_event' => 'status_only',
            'persisted' => true,
            'remaining_sum' => round($remSum, 2),
        ];

        $buyerLine = ! empty($entry['buyer_name']) ? "\n👤 *Pembeli:* {$entry['buyer_name']}" : '';
        $batchCount = (int) ($entry['batch_count'] ?? 0);
        $metaLine = "\n🧾 *Total Hitungan/Batch:* {$batchCount}x · Terakhir oleh *".($entry['updated_by'] ?? '-').'*';

        $msg = "🎯 *STATUS TARGET KD #{$kdNum}* 🎯\n"
            .'━━━━━━━━━━━━━━━━━'
            .$buyerLine
            .$metaLine."\n"
            .$this->formatTargetProgressBlock($progress, $rssCalc);

        return ['action' => 'rss_target_status', 'reply' => $msg];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdTargetList(RssCalculatorService $rssCalc): array
    {
        $targets = $this->getWaRssTargets();
        if (empty($targets)) {
            return [
                'action' => 'rss_target_list',
                'reply' => "📋 *DAFTAR TARGET RSS AKTIF*\nBelum ada target kiriman RSS yang tersimpan.\n\nContoh pakai:\n*4180 target 100/100/100/100*\nf 20+30\nw 15+25",
            ];
        }

        ksort($targets, SORT_NUMERIC);
        $blocks = [];
        foreach ($targets as $kdKey => $entry) {
            if (empty($entry['target'])) {
                continue;
            }
            $tStr = $rssCalc->formatVector($entry['target']);
            $sStr = $rssCalc->formatVector($entry['sent'] ?? []);
            $rStr = $rssCalc->formatVector($entry['remaining'] ?? []);
            $buyer = ! empty($entry['buyer_name']) ? " ({$entry['buyer_name']})" : '';
            $status = ! empty($entry['completed']) ? '✅ TERCAPAI' : "⏳ Kurang *{$rStr}*";
            $blocks[] = "• *KD #{$kdKey}*{$buyer}\n  Target `{$tStr}` | Masuk `{$sStr}`\n  {$status}";
        }

        $msg = "📋 *DAFTAR TARGET RSS* 📋\n"
            ."━━━━━━━━━━━━━━━━━\n"
            .implode("\n\n", $blocks)."\n"
            ."━━━━━━━━━━━━━━━━━\n"
            .'_Cek detail: *cek target 4180* · Hapus: *reset target 4180*_';

        return ['action' => 'rss_target_list', 'reply' => $msg];
    }

    /**
     * @return array<string, mixed>
     */
    private function cmdTargetReset(?int $kdNum): array
    {
        $removed = DB::transaction(function () use ($kdNum): bool {
            $setting = BotSetting::where('key', self::WA_TARGETS_SETTING_KEY)->lockForUpdate()->first();
            $all = [];
            if ($setting && ! empty($setting->value)) {
                $decoded = json_decode((string) $setting->value, true);
                if (is_array($decoded)) {
                    $all = $decoded;
                }
            }

            if ($kdNum !== null && $kdNum > 0) {
                $key = (string) $kdNum;
                if (! isset($all[$key])) {
                    return false;
                }
                unset($all[$key]);
                BotSetting::set(self::WA_TARGETS_SETTING_KEY, json_encode($all, JSON_UNESCAPED_UNICODE));

                return true;
            }

            if (empty($all)) {
                return false;
            }

            BotSetting::set(self::WA_TARGETS_SETTING_KEY, json_encode([], JSON_UNESCAPED_UNICODE));

            return true;
        });

        if ($kdNum !== null && $kdNum > 0) {
            $reply = $removed
                ? "🗑️ *RESET TARGET RSS KD #{$kdNum}*\nTarget & progres hitungan di KD #{$kdNum} sudah dihapus."
                : "ℹ️ *RESET TARGET RSS KD #{$kdNum}*\nTidak ada target aktif di KD #{$kdNum}.";

            return ['action' => 'rss_target_reset', 'reply' => $reply];
        }

        $reply = $removed
            ? "🗑️ *RESET TARGET RSS*\nSemua target kiriman RSS aktif sudah dihapus."
            : "ℹ️ *RESET TARGET RSS*\nTidak ada target kiriman RSS aktif yang tersimpan.";

        return ['action' => 'rss_target_reset', 'reply' => $reply];
    }
}
