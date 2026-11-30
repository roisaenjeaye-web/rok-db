<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\KdFarmerStat;
use App\Models\Kingdom;
use App\Models\User;
use Carbon\Carbon;

class OperatorRecapService
{
    public const TZ = 'Asia/Jakarta';

    /**
     * Ambil pengaturan target global default & jadwal rekap malam dari BotSetting.
     */
    public function getSettings(): array
    {
        return [
            'daily_recap_enabled' => BotSetting::getBoolean('daily_recap_enabled', true),
            'daily_recap_hour' => max(0, min(23, (int) BotSetting::get('daily_recap_hour', 0))),
            'daily_target_macul' => max(0, (int) BotSetting::get('daily_target_macul', 6)),
            'weekly_target_macul' => max(0, (int) BotSetting::get('weekly_target_macul', 42)),
            'monthly_target_macul' => max(0, (int) BotSetting::get('monthly_target_macul', 180)),
            'recap_include_weekly' => BotSetting::getBoolean('recap_include_weekly', true),
            'recap_include_monthly' => BotSetting::getBoolean('recap_include_monthly', true),
            'daily_recap_last_sent_date' => (string) BotSetting::get('daily_recap_last_sent_date', ''),
            'daily_recap_last_sent_at' => (string) BotSetting::get('daily_recap_last_sent_at', ''),
        ];
    }

    /**
     * Hitung statistik pengerjaan PER KD & PER OPERATOR (1 Hari, Minggu Berjalan, Bulan Berjalan, Total DB) + target beda per KD.
     */
    public function buildRecapData(?string $reportDateWib = null): array
    {
        BotSetting::warm();
        $settings = $this->getSettings();

        $anchor = $reportDateWib
            ? Carbon::parse($reportDateWib, self::TZ)
            : Carbon::now(self::TZ);

        $dayStartWib = $anchor->copy()->startOfDay();
        $dayEndWib = $anchor->copy()->endOfDay();
        $weekStartWib = $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $weekEndWib = $anchor->copy()->endOfDay();
        $monthStartWib = $anchor->copy()->startOfMonth()->startOfDay();
        $monthEndWib = $anchor->copy()->endOfDay();

        $appTz = config('app.timezone', 'UTC');
        $earliestUtc = $monthStartWib->lt($weekStartWib)
            ? $monthStartWib->copy()->setTimezone($appTz)
            : $weekStartWib->copy()->setTimezone($appTz);
        $latestUtc = $dayEndWib->copy()->setTimezone($appTz);

        $dayStartUtc = $dayStartWib->copy()->setTimezone($appTz);
        $weekStartUtc = $weekStartWib->copy()->setTimezone($appTz);
        $monthStartUtc = $monthStartWib->copy()->setTimezone($appTz);

        $adminNames = User::where('is_admin', true)->pluck('name')->toArray();
        $operatorUsers = User::where('is_admin', false)->orderBy('name')->pluck('name')->toArray();

        $kingdoms = Kingdom::orderBy('kd_number')->get()->keyBy('kd_number');
        $allKdStats = KdFarmerStat::whereNotIn('worker_name', $adminNames ?: ['__none__'])->get();
        $charKds = Character::distinct()->pluck('kd_number')->filter()->toArray();

        // Ambil seluruh log panen + adjust_kd_log pada periode terkait
        $relevantLogs = ActivityLog::query()
            ->whereBetween('created_at', [$earliestUtc, $latestUtc])
            ->whereIn('action', ['panen_char', 'panen_bulk_akun', 'panen_serentak_kd', 'adjust_kd_log'])
            ->orderBy('created_at')
            ->get();

        // Daftar semua KD terurut
        $allKdNumbers = collect($kingdoms->keys())
            ->merge($charKds)
            ->merge($allKdStats->pluck('kd_number'))
            ->merge($relevantLogs->pluck('kd_number')->filter())
            ->map(fn($k) => (int) $k)
            ->filter(fn($k) => $k > 0)
            ->unique()
            ->sort()
            ->values();

        // Daftar semua operator terurut
        $workers = collect($operatorUsers)
            ->merge($allKdStats->pluck('worker_name'))
            ->merge($relevantLogs->pluck('credited_worker')->filter())
            ->reject(fn($n) => empty($n) || in_array($n, $adminNames, true))
            ->unique()
            ->values();

        // Akumulasi per operator & per KD
        $opDay = [];
        $opWeek = [];
        $opMonth = [];
        $kdDay = [];
        $kdWeek = [];
        $kdMonth = [];

        foreach ($relevantLogs as $log) {
            $worker = $log->credited_worker;
            if (empty($worker) || in_array($worker, $adminNames, true)) {
                continue;
            }

            $delta = 0;
            $charsDelta = 0;
            if (in_array($log->action, ['panen_char', 'panen_bulk_akun', 'panen_serentak_kd'], true)) {
                $delta = 1;
                $details = is_array($log->details) ? $log->details : [];
                $charsDelta = (int) ($details['panen_chars'] ?? $details['updated_chars'] ?? 1);
            } elseif ($log->action === 'adjust_kd_log') {
                $details = is_array($log->details) ? $log->details : [];
                $delta = (int) ($details['after'] ?? 0) - (int) ($details['before'] ?? 0);
            }

            if ($delta === 0) {
                continue;
            }

            $kd = $log->kd_number ? (int) $log->kd_number : 0;
            $created = $log->created_at;

            if ($created->gte($monthStartUtc)) {
                $this->accumulateOperator($opMonth, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdMonth, $kd, $worker, $delta, $charsDelta);
                }
            }
            if ($created->gte($weekStartUtc)) {
                $this->accumulateOperator($opWeek, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdWeek, $kd, $worker, $delta, $charsDelta);
                }
            }
            if ($created->gte($dayStartUtc)) {
                $this->accumulateOperator($opDay, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdDay, $kd, $worker, $delta, $charsDelta);
                }
            }
        }

        // Bangun Rekap Per KD (masing-masing KD bisa beda target!)
        $kdRecaps = [];
        $totals = [
            'daily_macul' => 0,
            'daily_chars' => 0,
            'weekly_macul' => 0,
            'monthly_macul' => 0,
            'alltime_macul' => 0,
            'daily_target_team' => 0,
            'weekly_target_team' => 0,
            'monthly_target_team' => 0,
        ];

        $charCountsByKd = Character::selectRaw('kd_number, COUNT(*) as cnt')
            ->groupBy('kd_number')
            ->pluck('cnt', 'kd_number');

        foreach ($allKdNumbers as $kdNum) {
            $kObj = $kingdoms->get($kdNum);
            $isMuted = BotSetting::getBoolean("kd_mute_{$kdNum}", false);
            $cdHours = $kObj ? (float) ($kObj->cooldown_hours ?? 4.0) : 4.0;

            // Resolusi target per KD (jika kosong/null: 0 jika Tidur, atau fallback ke default global)
            $dTarget = ($kObj && $kObj->daily_target !== null)
                ? max(0, (int) $kObj->daily_target)
                : ($isMuted ? 0 : $settings['daily_target_macul']);

            $wTarget = ($kObj && $kObj->weekly_target !== null)
                ? max(0, (int) $kObj->weekly_target)
                : (($kObj && $kObj->daily_target !== null) ? $dTarget * 7 : ($isMuted ? 0 : $settings['weekly_target_macul']));

            $mTarget = ($kObj && $kObj->monthly_target !== null)
                ? max(0, (int) $kObj->monthly_target)
                : (($kObj && $kObj->daily_target !== null) ? $dTarget * 30 : ($isMuted ? 0 : $settings['monthly_target_macul']));

            $dMacul = max(0, (int) ($kdDay[$kdNum]['total'] ?? 0));
            $dChars = max(0, (int) ($kdDay[$kdNum]['chars'] ?? 0));
            $dOps = $this->cleanPositiveMap($kdDay[$kdNum]['ops'] ?? []);

            $wMacul = max(0, (int) ($kdWeek[$kdNum]['total'] ?? 0));
            $wOps = $this->cleanPositiveMap($kdWeek[$kdNum]['ops'] ?? []);

            $mMacul = max(0, (int) ($kdMonth[$kdNum]['total'] ?? 0));
            $mOps = $this->cleanPositiveMap($kdMonth[$kdNum]['ops'] ?? []);

            $kdAllTimeRows = $allKdStats->where('kd_number', $kdNum);
            $allTimeKd = (int) $kdAllTimeRows->sum('farm_count');
            $allTimeOps = [];
            foreach ($kdAllTimeRows as $row) {
                if ((int) $row->farm_count > 0) {
                    $allTimeOps[$row->worker_name] = (int) $row->farm_count;
                }
            }

            $dPct = $dTarget > 0 ? round(($dMacul / $dTarget) * 100, 1) : ($dMacul > 0 ? 100.0 : 0.0);
            $wPct = $wTarget > 0 ? round(($wMacul / $wTarget) * 100, 1) : ($wMacul > 0 ? 100.0 : 0.0);
            $mPct = $mTarget > 0 ? round(($mMacul / $mTarget) * 100, 1) : ($mMacul > 0 ? 100.0 : 0.0);

            $kdRecaps[] = [
                'kd_number' => $kdNum,
                'char_count' => (int) ($charCountsByKd[$kdNum] ?? 0),
                'cooldown_hours' => $cdHours,
                'is_muted' => $isMuted,
                'raw_daily_target' => $kObj?->daily_target,
                'raw_weekly_target' => $kObj?->weekly_target,
                'raw_monthly_target' => $kObj?->monthly_target,
                'daily_macul' => $dMacul,
                'daily_chars' => $dChars,
                'daily_target' => $dTarget,
                'daily_pct' => $dPct,
                'daily_achieved' => $dTarget > 0 ? ($dMacul >= $dTarget) : ($isMuted && $dMacul === 0),
                'daily_by_operator' => $dOps,
                'weekly_macul' => $wMacul,
                'weekly_target' => $wTarget,
                'weekly_pct' => $wPct,
                'weekly_achieved' => $wTarget > 0 ? ($wMacul >= $wTarget) : false,
                'weekly_by_operator' => $wOps,
                'monthly_macul' => $mMacul,
                'monthly_target' => $mTarget,
                'monthly_pct' => $mPct,
                'monthly_achieved' => $mTarget > 0 ? ($mMacul >= $mTarget) : false,
                'monthly_by_operator' => $mOps,
                'alltime_macul' => $allTimeKd,
                'alltime_by_operator' => $allTimeOps,
            ];

            $totals['daily_macul'] += $dMacul;
            $totals['daily_chars'] += $dChars;
            $totals['weekly_macul'] += $wMacul;
            $totals['monthly_macul'] += $mMacul;
            $totals['alltime_macul'] += $allTimeKd;
            $totals['daily_target_team'] += $dTarget;
            $totals['weekly_target_team'] += $wTarget;
            $totals['monthly_target_team'] += $mTarget;
        }

        // Bangun Rekap Per Operator (kombinasi dari semua KD)
        $operators = [];
        $dailyByKdTeam = [];

        foreach ($workers as $w) {
            $dTotal = max(0, (int) ($opDay[$w]['total'] ?? 0));
            $dChars = max(0, (int) ($opDay[$w]['chars'] ?? 0));
            $dKds = $this->cleanPositiveMap($opDay[$w]['kds'] ?? []);
            ksort($dKds);

            foreach ($dKds as $kdNum => $cnt) {
                $dailyByKdTeam[$kdNum] = ($dailyByKdTeam[$kdNum] ?? 0) + $cnt;
            }

            $wTotal = max(0, (int) ($opWeek[$w]['total'] ?? 0));
            $mTotal = max(0, (int) ($opMonth[$w]['total'] ?? 0));
            $allTimeTotal = (int) $allKdStats->where('worker_name', $w)->sum('farm_count');

            $opDailyTarget = $settings['daily_target_macul'];
            $opWeeklyTarget = $settings['weekly_target_macul'];
            $opMonthlyTarget = $settings['monthly_target_macul'];

            $operators[] = [
                'name' => $w,
                'daily_macul' => $dTotal,
                'daily_chars' => $dChars,
                'daily_kds' => $dKds,
                'daily_target' => $opDailyTarget,
                'daily_pct' => $opDailyTarget > 0 ? round(($dTotal / $opDailyTarget) * 100, 1) : 0,
                'daily_achieved' => $opDailyTarget > 0 && $dTotal >= $opDailyTarget,
                'weekly_macul' => $wTotal,
                'weekly_target' => $opWeeklyTarget,
                'weekly_pct' => $opWeeklyTarget > 0 ? round(($wTotal / $opWeeklyTarget) * 100, 1) : 0,
                'weekly_achieved' => $opWeeklyTarget > 0 && $wTotal >= $opWeeklyTarget,
                'monthly_macul' => $mTotal,
                'monthly_target' => $opMonthlyTarget,
                'monthly_pct' => $opMonthlyTarget > 0 ? round(($mTotal / $opMonthlyTarget) * 100, 1) : 0,
                'monthly_achieved' => $opMonthlyTarget > 0 && $mTotal >= $opMonthlyTarget,
                'alltime_macul' => $allTimeTotal,
            ];
        }

        ksort($dailyByKdTeam);
        usort($operators, fn($a, $b) => [$b['daily_macul'], $b['weekly_macul'], $b['alltime_macul']] <=> [$a['daily_macul'], $a['weekly_macul'], $a['alltime_macul']]);

        $totals['daily_pct'] = $totals['daily_target_team'] > 0 ? round(($totals['daily_macul'] / $totals['daily_target_team']) * 100, 1) : 0;
        $totals['weekly_pct'] = $totals['weekly_target_team'] > 0 ? round(($totals['weekly_macul'] / $totals['weekly_target_team']) * 100, 1) : 0;
        $totals['monthly_pct'] = $totals['monthly_target_team'] > 0 ? round(($totals['monthly_macul'] / $totals['monthly_target_team']) * 100, 1) : 0;

        return [
            'settings' => $settings,
            'periods' => [
                'report_date' => $anchor->toDateString(),
                'day_label' => $anchor->copy()->locale('id')->translatedFormat('d M Y'),
                'week_label' => $weekStartWib->format('d M') . ' - ' . $weekEndWib->format('d M Y'),
                'month_label' => $monthStartWib->locale('id')->translatedFormat('F Y'),
            ],
            'kd_recaps' => $kdRecaps,
            'operators' => $operators,
            'totals' => $totals,
            'daily_by_kd' => $dailyByKdTeam,
        ];
    }

    /**
     * Format pesan rekap WhatsApp PER KD + Target masing-masing KD + rincian operator per KD + Mingguan & Bulanan.
     */
    public function formatWhatsAppRecapMessage(array $recap): string
    {
        $p = $recap['periods'];
        $t = $recap['totals'];
        $s = $recap['settings'];
        $kdRecaps = $recap['kd_recaps'] ?? [];

        $msg = "📊 *REKAP PENGERJAAN PER KD & TARGET* 📊\n";
        $msg .= "🗓️ *Tanggal:* {$p['day_label']}\n";
        $msg .= "🌙 _Jam Hening Malam — CD Bot Berhenti Sementara_\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n\n";

        $msg .= "📅 *1. REKAP 1 HARI PER KD (TARGET MASING-MASING):*\n";
        $activeOrWorkedKds = array_filter($kdRecaps, fn($k) => !$k['is_muted'] || $k['daily_macul'] > 0 || $k['daily_target'] > 0);

        if (empty($activeOrWorkedKds)) {
            $msg .= "_Belum ada KD aktif atau log hari ini._\n";
        } else {
            foreach ($activeOrWorkedKds as $k) {
                $targetTxt = $k['daily_target'] > 0 ? "/ Target {$k['daily_target']}x ({$k['daily_pct']}%)" : '(Tanpa Target)';
                if ($k['daily_target'] > 0) {
                    $statusIcon = $k['daily_achieved']
                        ? '✅ TERCAPAI'
                        : '⏳ Kurang ' . max(0, $k['daily_target'] - $k['daily_macul']) . 'x';
                } else {
                    $statusIcon = $k['is_muted'] ? '😴 Tidur' : '➖';
                }

                $msg .= "🏰 *KD #{$k['kd_number']}* — *{$k['daily_macul']}x* {$targetTxt} | {$statusIcon}\n";
                if (!empty($k['daily_by_operator'])) {
                    $opParts = [];
                    foreach ($k['daily_by_operator'] as $opName => $cnt) {
                        $opParts[] = "{$opName}: {$cnt}x";
                    }
                    $msg .= "   ↳ " . implode(' • ', $opParts) . "\n";
                } else {
                    $msg .= "   ↳ _0x macul hari ini_\n";
                }
            }
        }

        $msg .= "\n📦 *TOTAL MACUL 1 HARI:* *{$t['daily_macul']}x*";
        if ($t['daily_target_team'] > 0) {
            $msg .= " / Target {$t['daily_target_team']}x ({$t['daily_pct']}%)";
        }
        $msg .= "\n";

        if (!empty($recap['operators'])) {
            $opSumParts = [];
            foreach ($recap['operators'] as $op) {
                $opSumParts[] = "{$op['name']} ({$op['daily_macul']}x)";
            }
            $msg .= "👷 *Per Operator Hari Ini:* " . implode(' • ', $opSumParts) . "\n";
        }

        if ($s['recap_include_weekly']) {
            $msg .= "\n📆 *2. REKAP MINGGUAN PER KD ({$p['week_label']}):*\n";
            foreach ($activeOrWorkedKds as $k) {
                $wBadge = $k['weekly_target'] > 0 ? ($k['weekly_achieved'] ? '✅' : '⏳') : '➖';
                $wTargetStr = $k['weekly_target'] > 0 ? "/ {$k['weekly_target']}x ({$k['weekly_pct']}%)" : '';
                $msg .= "• *KD #{$k['kd_number']}*: {$k['weekly_macul']}x {$wTargetStr} {$wBadge}";
                if (!empty($k['weekly_by_operator'])) {
                    $wOps = [];
                    foreach ($k['weekly_by_operator'] as $oName => $oCnt) {
                        $wOps[] = "{$oName} {$oCnt}x";
                    }
                    $msg .= " [" . implode(', ', $wOps) . "]";
                }
                $msg .= "\n";
            }
            $msg .= "Total Minggu Ini: *{$t['weekly_macul']}x* / {$t['weekly_target_team']}x ({$t['weekly_pct']}%)\n";
        }

        if ($s['recap_include_monthly']) {
            $msg .= "\n🗓️ *3. REKAP BULANAN PER KD ({$p['month_label']}):*\n";
            foreach ($activeOrWorkedKds as $k) {
                $mBadge = $k['monthly_target'] > 0 ? ($k['monthly_achieved'] ? '✅' : '⏳') : '➖';
                $mTargetStr = $k['monthly_target'] > 0 ? "/ {$k['monthly_target']}x ({$k['monthly_pct']}%)" : '';
                $msg .= "• *KD #{$k['kd_number']}*: {$k['monthly_macul']}x {$mTargetStr} {$mBadge}";
                if (!empty($k['monthly_by_operator'])) {
                    $mOps = [];
                    foreach ($k['monthly_by_operator'] as $oName => $oCnt) {
                        $mOps[] = "{$oName} {$oCnt}x";
                    }
                    $msg .= " [" . implode(', ', $mOps) . "]";
                }
                $msg .= "\n";
            }
            $msg .= "Total Bulan Ini: *{$t['monthly_macul']}x* / {$t['monthly_target_team']}x ({$t['monthly_pct']}%)\n";
        }

        $dashUrl = \App\Http\Controllers\BotNotificationController::resolveDashboardUrl();
        $msg .= "\n━━━━━━━━━━━━━━━━━\n";
        $msg .= "🔗 *Lihat Statistik Dashboard:* {$dashUrl}\n";
        $msg .= "_Selamat beristirahat tim! Notifikasi aktif lagi pukul 08:00 WIB._ 🌙✨";

        return $msg;
    }

    private function accumulateOperator(array &$buckets, string $worker, int $kd, int $delta, int $charsDelta): void
    {
        if (!isset($buckets[$worker])) {
            $buckets[$worker] = ['total' => 0, 'chars' => 0, 'kds' => []];
        }
        $buckets[$worker]['total'] += $delta;
        $buckets[$worker]['chars'] += $charsDelta;
        if ($kd > 0) {
            $buckets[$worker]['kds'][$kd] = ($buckets[$worker]['kds'][$kd] ?? 0) + $delta;
        }
    }

    private function accumulateKd(array &$buckets, int $kd, string $worker, int $delta, int $charsDelta): void
    {
        if (!isset($buckets[$kd])) {
            $buckets[$kd] = ['total' => 0, 'chars' => 0, 'ops' => []];
        }
        $buckets[$kd]['total'] += $delta;
        $buckets[$kd]['chars'] += $charsDelta;
        $buckets[$kd]['ops'][$worker] = ($buckets[$kd]['ops'][$worker] ?? 0) + $delta;
    }

    private function cleanPositiveMap(array $map): array
    {
        $out = [];
        foreach ($map as $k => $v) {
            if ((int) $v > 0) {
                $out[$k] = (int) $v;
            }
        }
        return $out;
    }
}
