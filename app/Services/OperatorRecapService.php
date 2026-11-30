<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\KdFarmerStat;
use App\Models\User;
use Carbon\Carbon;

class OperatorRecapService
{
    public const TZ = 'Asia/Jakarta';

    /**
     * Ambil pengaturan target & jadwal rekap malam dari BotSetting.
     */
    public function getSettings(): array
    {
        return [
            'daily_recap_enabled' => BotSetting::getBoolean('daily_recap_enabled', true),
            'daily_recap_hour' => max(0, min(23, (int) BotSetting::get('daily_recap_hour', 0))),
            'daily_target_macul' => max(1, (int) BotSetting::get('daily_target_macul', 10)),
            'weekly_target_macul' => max(1, (int) BotSetting::get('weekly_target_macul', 70)),
            'monthly_target_macul' => max(1, (int) BotSetting::get('monthly_target_macul', 300)),
            'recap_include_weekly' => BotSetting::getBoolean('recap_include_weekly', true),
            'recap_include_monthly' => BotSetting::getBoolean('recap_include_monthly', true),
            'daily_recap_last_sent_date' => (string) BotSetting::get('daily_recap_last_sent_date', ''),
            'daily_recap_last_sent_at' => (string) BotSetting::get('daily_recap_last_sent_at', ''),
        ];
    }

    /**
     * Hitung statistik pengerjaan operator (1 Hari, Minggu Berjalan, Bulan Berjalan, & Total DB) + target.
     * Parameter $reportDateWib (YYYY-MM-DD) menambatkan periode harian/mingguan/bulanan ke tanggal laporan.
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

        $allKdStats = KdFarmerStat::whereNotIn('worker_name', $adminNames ?: ['__none__'])->get();

        // Ambil seluruh log panen + adjust_kd_log dari awal rentang (1 query efisien)
        $relevantLogs = ActivityLog::query()
            ->whereBetween('created_at', [$earliestUtc, $latestUtc])
            ->whereIn('action', ['panen_char', 'panen_bulk_akun', 'panen_serentak_kd', 'adjust_kd_log'])
            ->orderBy('created_at')
            ->get();

        $workers = collect($operatorUsers)
            ->merge($allKdStats->pluck('worker_name'))
            ->merge($relevantLogs->pluck('credited_worker')->filter())
            ->reject(fn($n) => empty($n) || in_array($n, $adminNames, true))
            ->unique()
            ->values();

        // Kumpulkan hitungan per operator per periode
        $dayBuckets = [];
        $weekBuckets = [];
        $monthBuckets = [];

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
                $this->accumulateBucket($monthBuckets, $worker, $kd, $delta, $charsDelta);
            }
            if ($created->gte($weekStartUtc)) {
                $this->accumulateBucket($weekBuckets, $worker, $kd, $delta, $charsDelta);
            }
            if ($created->gte($dayStartUtc)) {
                $this->accumulateBucket($dayBuckets, $worker, $kd, $delta, $charsDelta);
            }
        }

        $dailyTarget = $settings['daily_target_macul'];
        $weeklyTarget = $settings['weekly_target_macul'];
        $monthlyTarget = $settings['monthly_target_macul'];

        $operators = [];
        $totals = [
            'daily_macul' => 0,
            'daily_chars' => 0,
            'weekly_macul' => 0,
            'monthly_macul' => 0,
            'alltime_macul' => 0,
            'daily_target_team' => count($workers) * $dailyTarget,
            'weekly_target_team' => count($workers) * $weeklyTarget,
            'monthly_target_team' => count($workers) * $monthlyTarget,
        ];

        $dailyByKdTeam = [];

        foreach ($workers as $w) {
            $dTotal = max(0, (int) ($dayBuckets[$w]['total'] ?? 0));
            $dChars = max(0, (int) ($dayBuckets[$w]['chars'] ?? 0));
            $dKds = [];
            foreach (($dayBuckets[$w]['kds'] ?? []) as $kdNum => $cnt) {
                if ($cnt > 0 && $kdNum > 0) {
                    $dKds[$kdNum] = $cnt;
                    $dailyByKdTeam[$kdNum] = ($dailyByKdTeam[$kdNum] ?? 0) + $cnt;
                }
            }
            ksort($dKds);

            $wTotal = max(0, (int) ($weekBuckets[$w]['total'] ?? 0));
            $mTotal = max(0, (int) ($monthBuckets[$w]['total'] ?? 0));
            $allTimeTotal = (int) $allKdStats->where('worker_name', $w)->sum('farm_count');

            $dailyPct = $dailyTarget > 0 ? round(($dTotal / $dailyTarget) * 100, 1) : 0;
            $weeklyPct = $weeklyTarget > 0 ? round(($wTotal / $weeklyTarget) * 100, 1) : 0;
            $monthlyPct = $monthlyTarget > 0 ? round(($mTotal / $monthlyTarget) * 100, 1) : 0;

            $operators[] = [
                'name' => $w,
                'daily_macul' => $dTotal,
                'daily_chars' => $dChars,
                'daily_kds' => $dKds,
                'daily_target' => $dailyTarget,
                'daily_pct' => $dailyPct,
                'daily_achieved' => $dTotal >= $dailyTarget,
                'weekly_macul' => $wTotal,
                'weekly_target' => $weeklyTarget,
                'weekly_pct' => $weeklyPct,
                'weekly_achieved' => $wTotal >= $weeklyTarget,
                'monthly_macul' => $mTotal,
                'monthly_target' => $monthlyTarget,
                'monthly_pct' => $monthlyPct,
                'monthly_achieved' => $mTotal >= $monthlyTarget,
                'alltime_macul' => $allTimeTotal,
            ];

            $totals['daily_macul'] += $dTotal;
            $totals['daily_chars'] += $dChars;
            $totals['weekly_macul'] += $wTotal;
            $totals['monthly_macul'] += $mTotal;
            $totals['alltime_macul'] += $allTimeTotal;
        }

        ksort($dailyByKdTeam);

        // Urutkan berdasarkan pencapaian hari ini, lalu minggu ini, lalu total DB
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
            'operators' => $operators,
            'totals' => $totals,
            'daily_by_kd' => $dailyByKdTeam,
        ];
    }

    /**
     * Format pesan rekap WhatsApp lengkap (Harian per KD + Target + Mingguan + Bulanan).
     */
    public function formatWhatsAppRecapMessage(array $recap): string
    {
        $p = $recap['periods'];
        $t = $recap['totals'];
        $s = $recap['settings'];

        $msg = "📊 *REKAP PENGERJAAN OPERATOR & TARGET* 📊\n";
        $msg .= "🗓️ *Tanggal:* {$p['day_label']}\n";
        $msg .= "🌙 _Jam Hening Malam — CD Bot Berhenti Sementara_\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n\n";

        $msg .= "📅 *1. REKAP 1 HARI (PER OPERATOR & KD):*\n";
        if (empty($recap['operators'])) {
            $msg .= "_Belum ada operator terdaftar._\n";
        } else {
            foreach ($recap['operators'] as $op) {
                $statusIcon = $op['daily_achieved'] ? '✅ TERCAPAI' : '⏳ Kurang ' . max(0, $op['daily_target'] - $op['daily_macul']) . 'x';
                $msg .= "👤 *{$op['name']}* — *{$op['daily_macul']}x* / Target {$op['daily_target']}x ({$op['daily_pct']}% | {$statusIcon})\n";
                if (!empty($op['daily_kds'])) {
                    $kdParts = [];
                    foreach ($op['daily_kds'] as $kdNum => $cnt) {
                        $kdParts[] = "KD #{$kdNum}: {$cnt}x";
                    }
                    $msg .= "   ↳ " . implode(', ', $kdParts) . "\n";
                } else {
                    $msg .= "   ↳ _0x macul hari ini_\n";
                }
            }
        }

        $msg .= "\n📦 *TOTAL MACUL 1 HARI:* *{$t['daily_macul']}x*";
        if ($t['daily_target_team'] > 0) {
            $msg .= " / Target Tim {$t['daily_target_team']}x ({$t['daily_pct']}%)";
        }
        $msg .= "\n";

        if (!empty($recap['daily_by_kd'])) {
            $kdAll = [];
            foreach ($recap['daily_by_kd'] as $kNum => $kCnt) {
                $kdAll[] = "#{$kNum} ({$kCnt}x)";
            }
            $msg .= "🏰 *Per KD Hari Ini:* " . implode(' • ', $kdAll) . "\n";
        }

        if ($s['recap_include_weekly']) {
            $msg .= "\n📆 *2. REKAP MINGGUAN ({$p['week_label']}):*\n";
            foreach ($recap['operators'] as $op) {
                $wBadge = $op['weekly_achieved'] ? '✅' : '⏳';
                $msg .= "• *{$op['name']}*: {$op['weekly_macul']}x / {$op['weekly_target']}x ({$op['weekly_pct']}%) {$wBadge}\n";
            }
            $msg .= "Total Minggu Ini: *{$t['weekly_macul']}x* / {$t['weekly_target_team']}x ({$t['weekly_pct']}%)\n";
        }

        if ($s['recap_include_monthly']) {
            $msg .= "\n🗓️ *3. REKAP BULANAN ({$p['month_label']}):*\n";
            foreach ($recap['operators'] as $op) {
                $mBadge = $op['monthly_achieved'] ? '✅' : '⏳';
                $msg .= "• *{$op['name']}*: {$op['monthly_macul']}x / {$op['monthly_target']}x ({$op['monthly_pct']}%) {$mBadge}\n";
            }
            $msg .= "Total Bulan Ini: *{$t['monthly_macul']}x* / {$t['monthly_target_team']}x ({$t['monthly_pct']}%)\n";
        }

        $dashUrl = \App\Http\Controllers\BotNotificationController::resolveDashboardUrl();
        $msg .= "\n━━━━━━━━━━━━━━━━━\n";
        $msg .= "🔗 *Lihat Statistik Dashboard:* {$dashUrl}\n";
        $msg .= "_Selamat beristirahat tim! Notifikasi aktif lagi pukul 08:00 WIB._ 🌙✨";

        return $msg;
    }

    private function accumulateBucket(array &$buckets, string $worker, int $kd, int $delta, int $charsDelta): void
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
}
