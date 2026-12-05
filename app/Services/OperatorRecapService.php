<?php

namespace App\Services;

use App\Http\Controllers\BotNotificationController;
use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\KdFarmerStat;
use App\Models\Kingdom;
use App\Models\OperatorKdTarget;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OperatorRecapService
{
    public const TZ = 'Asia/Jakarta';

    /**
     * Invalidate cache statistik rekap setiap ada panen / adjust / perubahan target.
     */
    public static function clearCache(): void
    {
        try {
            $ver = (int) Cache::get('operator_recap_cache_ver', 1);
            Cache::put('operator_recap_cache_ver', $ver + 1, 3600);
        } catch (\Throwable $e) {
            // Abaikan error cache non-kritis
        }
    }

    /**
     * Ambil pengaturan target global, gaji per 1x macul, & jadwal rekap malam dari BotSetting.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $dailyDefault = max(0, (int) BotSetting::get('daily_target_macul', 6));

        return [
            'daily_recap_enabled' => BotSetting::getBoolean('daily_recap_enabled', true),
            'daily_recap_hour' => max(0, min(23, (int) BotSetting::get('daily_recap_hour', 0))),
            'daily_target_macul' => $dailyDefault,
            'weekly_target_macul' => $dailyDefault * 7,
            'monthly_target_macul' => $dailyDefault * 30,
            'pay_per_macul' => max(0, (int) BotSetting::get('pay_per_macul', 0)),
            'recap_include_weekly' => BotSetting::getBoolean('recap_include_weekly', true),
            'recap_include_monthly' => BotSetting::getBoolean('recap_include_monthly', true),
            'daily_recap_last_sent_date' => (string) BotSetting::get('daily_recap_last_sent_date', ''),
            'daily_recap_last_sent_at' => (string) BotSetting::get('daily_recap_last_sent_at', ''),
        ];
    }

    /**
     * Hitung statistik pengerjaan PER OPERATOR × PER KD (1 Hari, Kemarin, Minggu Ini vs Minggu Kemarin,
     * Bulan Ini vs Bulan Kemarin, Tren Harian 30 Hari, Total DB) beserta kalkulasi estimasi gaji.
     *
     * @param  array{
     *     kingdoms?: Collection<int|string, Kingdom>,
     *     kd_stats?: Collection<int, KdFarmerStat>,
     *     char_kd_counts?: array<int|string, int|string>
     * }  $preloaded
     * @return array<string, mixed>
     */
    public function buildRecapData(?string $reportDateWib = null, array $preloaded = []): array
    {
        $anchor = $reportDateWib
            ? Carbon::parse($reportDateWib, self::TZ)
            : Carbon::now(self::TZ);

        // Lewati cache bila berada di dalam transaksi DB (misal unit test) agar mutasi uncommitted langsung terbaca
        if (DB::transactionLevel() === 0 && empty($preloaded)) {
            $ver = (int) Cache::get('operator_recap_cache_ver', 1);
            $cacheKey = 'operator_recap_v2_'.$ver.'_'.$anchor->toDateString();

            return Cache::remember($cacheKey, 30, function () use ($anchor) {
                return $this->computeRecapData($anchor);
            });
        }

        return $this->computeRecapData($anchor, $preloaded);
    }

    /**
     * @param  array{
     *     kingdoms?: Collection<int|string, Kingdom>,
     *     kd_stats?: Collection<int, KdFarmerStat>,
     *     char_kd_counts?: array<int|string, int|string>
     * }  $preloaded
     * @return array<string, mixed>
     */
    private function computeRecapData(Carbon $anchor, array $preloaded = []): array
    {
        BotSetting::warm();
        $settings = $this->getSettings();
        $rate = $settings['pay_per_macul'];

        $dayStartWib = $anchor->copy()->startOfDay();
        $dayEndWib = $anchor->copy()->endOfDay();

        $yesterdayStartWib = $dayStartWib->copy()->subDay();
        $yesterdayEndWib = $yesterdayStartWib->copy()->endOfDay();

        $weekStartWib = $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $weekEndWib = $dayEndWib->copy();
        $lastWeekStartWib = $weekStartWib->copy()->subWeek();
        $lastWeekEndWib = $weekStartWib->copy()->subSecond();

        $monthStartWib = $anchor->copy()->startOfMonth()->startOfDay();
        $lastMonthStartWib = $monthStartWib->copy()->subMonth()->startOfMonth();
        $lastMonthEndWib = $monthStartWib->copy()->subSecond();

        $trendStartWib = $dayStartWib->copy()->subDays(29)->startOfDay();

        $earliestWib = $lastMonthStartWib->lt($lastWeekStartWib)
            ? $lastMonthStartWib
            : $lastWeekStartWib;
        if ($trendStartWib->lt($earliestWib)) {
            $earliestWib = $trendStartWib;
        }

        $appTz = config('app.timezone', 'UTC');
        $earliestUtc = $earliestWib->copy()->setTimezone($appTz);
        $latestUtc = $dayEndWib->copy()->setTimezone($appTz);

        $adminNames = User::adminNames();
        $operatorUsers = User::operatorNames();

        $kingdoms = $preloaded['kingdoms'] ?? Kingdom::orderBy('kd_number')->get()->keyBy('kd_number');
        $allKdStats = $preloaded['kd_stats'] ?? KdFarmerStat::whereNotIn('worker_name', $adminNames ?: ['__none__'])->get();
        $charCountsRaw = $preloaded['char_kd_counts'] ?? Character::selectRaw('kd_number, COUNT(*) as cnt')
            ->groupBy('kd_number')
            ->pluck('cnt', 'kd_number')
            ->all();
        $charCountsByKd = collect($charCountsRaw);
        $charKds = $charCountsByKd->keys()->filter()->values()->toArray();

        try {
            $allOpKdTargets = OperatorKdTarget::all();
        } catch (\Throwable $e) {
            $allOpKdTargets = collect();
        }
        $targetsByWorker = $allOpKdTargets->groupBy('worker_name');
        $targetsByKd = $allOpKdTargets->groupBy('kd_number');

        // Ambil seluruh log panen + adjust_kd_log pada rentang periode perbandingan + tren 30 hari
        $relevantLogs = ActivityLog::query()
            ->whereBetween('created_at', [$earliestUtc, $latestUtc])
            ->whereIn('action', ['panen_char', 'panen_bulk_akun', 'panen_serentak_kd', 'adjust_kd_log'])
            ->orderBy('created_at')
            ->get();

        // Daftar semua KD aktif & terdaftar terurut
        $allKdNumbers = collect($kingdoms->keys())
            ->merge($charKds)
            ->merge($allKdStats->pluck('kd_number'))
            ->merge($allOpKdTargets->pluck('kd_number'))
            ->merge($relevantLogs->pluck('kd_number')->filter())
            ->map(fn ($k) => (int) $k)
            ->filter(fn ($k) => $k > 0)
            ->unique()
            ->sort()
            ->values();

        // Daftar semua operator terurut
        $workers = collect($operatorUsers)
            ->merge($allKdStats->pluck('worker_name'))
            ->merge($allOpKdTargets->pluck('worker_name'))
            ->merge($relevantLogs->pluck('credited_worker')->filter())
            ->reject(fn ($n) => empty($n) || in_array($n, $adminNames, true))
            ->unique()
            ->values();

        // Akumulasi per operator & per KD untuk setiap periode (sekarang vs pembanding)
        $opDay = [];
        $opYesterday = [];
        $opWeek = [];
        $opLastWeek = [];
        $opMonth = [];
        $opLastMonth = [];

        $kdDay = [];
        $kdYesterday = [];
        $kdWeek = [];
        $kdLastWeek = [];
        $kdMonth = [];
        $kdLastMonth = [];

        // Bucket tren harian 30 hari terakhir (WIB)
        $trendBuckets = [];
        for ($i = 0; $i < 30; $i++) {
            $dObj = $trendStartWib->copy()->addDays($i);
            $dKey = $dObj->toDateString();
            $trendBuckets[$dKey] = [
                'date' => $dKey,
                'label' => $this->formatIdDate($dObj, 'd M'),
                'short_label' => $dObj->format('d/m'),
                'total' => 0,
                'ops' => [],
                'kds' => [],
            ];
        }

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
            $createdWib = $log->created_at->copy()->setTimezone(self::TZ);

            if ($createdWib->gte($dayStartWib) && $createdWib->lte($dayEndWib)) {
                $this->accumulateOperator($opDay, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdDay, $kd, $worker, $delta, $charsDelta);
                }
            }
            if ($createdWib->gte($yesterdayStartWib) && $createdWib->lte($yesterdayEndWib)) {
                $this->accumulateOperator($opYesterday, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdYesterday, $kd, $worker, $delta, $charsDelta);
                }
            }
            if ($createdWib->gte($weekStartWib) && $createdWib->lte($weekEndWib)) {
                $this->accumulateOperator($opWeek, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdWeek, $kd, $worker, $delta, $charsDelta);
                }
            }
            if ($createdWib->gte($lastWeekStartWib) && $createdWib->lte($lastWeekEndWib)) {
                $this->accumulateOperator($opLastWeek, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdLastWeek, $kd, $worker, $delta, $charsDelta);
                }
            }
            if ($createdWib->gte($monthStartWib) && $createdWib->lte($dayEndWib)) {
                $this->accumulateOperator($opMonth, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdMonth, $kd, $worker, $delta, $charsDelta);
                }
            }
            if ($createdWib->gte($lastMonthStartWib) && $createdWib->lte($lastMonthEndWib)) {
                $this->accumulateOperator($opLastMonth, $worker, $kd, $delta, $charsDelta);
                if ($kd > 0) {
                    $this->accumulateKd($kdLastMonth, $kd, $worker, $delta, $charsDelta);
                }
            }

            $dKey = $createdWib->toDateString();
            if (isset($trendBuckets[$dKey])) {
                $trendBuckets[$dKey]['total'] += $delta;
                $trendBuckets[$dKey]['ops'][$worker] = ($trendBuckets[$dKey]['ops'][$worker] ?? 0) + $delta;
                if ($kd > 0) {
                    $trendBuckets[$dKey]['kds'][$kd] = ($trendBuckets[$dKey]['kds'][$kd] ?? 0) + $delta;
                }
            }
        }

        // Bangun Rekap Per Operator (dengan rincian jatah KD + kalkulasi otomatis seminggu x7, sebulan x30, pembanding & estimasi gaji)
        $operators = [];
        $dailyByKdTeam = [];
        $totals = [
            'daily_macul' => 0,
            'yesterday_macul' => 0,
            'daily_chars' => 0,
            'weekly_macul' => 0,
            'last_week_macul' => 0,
            'monthly_macul' => 0,
            'last_month_macul' => 0,
            'alltime_macul' => 0,
            'daily_target_team' => 0,
            'weekly_target_team' => 0,
            'monthly_target_team' => 0,
            'daily_salary' => 0,
            'yesterday_salary' => 0,
            'daily_target_salary' => 0,
            'weekly_salary' => 0,
            'last_week_salary' => 0,
            'monthly_salary' => 0,
            'last_month_salary' => 0,
        ];

        foreach ($workers as $w) {
            $dTotal = max(0, (int) ($opDay[$w]['total'] ?? 0));
            $yTotal = max(0, (int) ($opYesterday[$w]['total'] ?? 0));
            $dChars = max(0, (int) ($opDay[$w]['chars'] ?? 0));
            $dKds = $this->cleanPositiveMap($opDay[$w]['kds'] ?? []);
            $yKds = $this->cleanPositiveMap($opYesterday[$w]['kds'] ?? []);
            ksort($dKds);

            foreach ($dKds as $kdNum => $cnt) {
                $dailyByKdTeam[$kdNum] = ($dailyByKdTeam[$kdNum] ?? 0) + $cnt;
            }

            $wTotal = max(0, (int) ($opWeek[$w]['total'] ?? 0));
            $lwTotal = max(0, (int) ($opLastWeek[$w]['total'] ?? 0));
            $wKds = $this->cleanPositiveMap($opWeek[$w]['kds'] ?? []);
            $lwKds = $this->cleanPositiveMap($opLastWeek[$w]['kds'] ?? []);

            $mTotal = max(0, (int) ($opMonth[$w]['total'] ?? 0));
            $lmTotal = max(0, (int) ($opLastMonth[$w]['total'] ?? 0));
            $mKds = $this->cleanPositiveMap($opMonth[$w]['kds'] ?? []);
            $lmKds = $this->cleanPositiveMap($opLastMonth[$w]['kds'] ?? []);

            $allTimeTotal = (int) $allKdStats->where('worker_name', $w)->sum('farm_count');

            // Cek assignment KD milik operator ini dari tabel operator_kd_targets
            $workerAssignments = ($targetsByWorker->get($w) ?? collect())->keyBy('kd_number');
            $assignedKdMap = [];
            foreach ($workerAssignments as $kNum => $tRow) {
                if ((int) $tRow->daily_target > 0) {
                    $assignedKdMap[(int) $kNum] = (int) $tRow->daily_target;
                }
            }
            ksort($assignedKdMap);

            $hasCustomAssignments = ! empty($assignedKdMap);
            $kdItems = [];
            $seenKds = [];

            foreach ($assignedKdMap as $kdNum => $kdDailyTarget) {
                $seenKds[$kdNum] = true;
                $kdActual = (int) ($dKds[$kdNum] ?? 0);
                $kdWeeklyActual = (int) ($wKds[$kdNum] ?? 0);
                $kdMonthlyActual = (int) ($mKds[$kdNum] ?? 0);

                $kdItems[] = [
                    'kd_number' => $kdNum,
                    'daily_actual' => $kdActual,
                    'yesterday_actual' => (int) ($yKds[$kdNum] ?? 0),
                    'daily_target' => $kdDailyTarget,
                    'weekly_actual' => $kdWeeklyActual,
                    'last_week_actual' => (int) ($lwKds[$kdNum] ?? 0),
                    'weekly_target' => $kdDailyTarget * 7,
                    'monthly_actual' => $kdMonthlyActual,
                    'last_month_actual' => (int) ($lmKds[$kdNum] ?? 0),
                    'monthly_target' => $kdDailyTarget * 30,
                    'achieved' => $kdActual >= $kdDailyTarget,
                    'is_extra' => false,
                ];
            }

            // Jika operator tetap macul di KD lain di luar jatah wajib, tetap tampilkan sebagai ekstra
            foreach ($dKds as $kdNum => $kdActual) {
                if (! isset($seenKds[$kdNum])) {
                    $kdItems[] = [
                        'kd_number' => (int) $kdNum,
                        'daily_actual' => (int) $kdActual,
                        'yesterday_actual' => (int) ($yKds[$kdNum] ?? 0),
                        'daily_target' => 0,
                        'weekly_actual' => (int) ($wKds[$kdNum] ?? 0),
                        'last_week_actual' => (int) ($lwKds[$kdNum] ?? 0),
                        'weekly_target' => 0,
                        'monthly_actual' => (int) ($mKds[$kdNum] ?? 0),
                        'last_month_actual' => (int) ($lmKds[$kdNum] ?? 0),
                        'monthly_target' => 0,
                        'achieved' => true,
                        'is_extra' => $hasCustomAssignments,
                    ];
                }
            }

            $opDailyTarget = $hasCustomAssignments
                ? array_sum($assignedKdMap)
                : $settings['daily_target_macul'];
            // Sistem otomatis hitung target mingguan (x7) & bulanan (x30) dari minimal harian
            $opWeeklyTarget = $opDailyTarget * 7;
            $opMonthlyTarget = $opDailyTarget * 30;

            $dailySalary = $dTotal * $rate;
            $yesterdaySalary = $yTotal * $rate;
            $dailyTargetSalary = $opDailyTarget * $rate;
            $weeklySalary = $wTotal * $rate;
            $lastWeekSalary = $lwTotal * $rate;
            $monthlySalary = $mTotal * $rate;
            $lastMonthSalary = $lmTotal * $rate;

            $operators[] = [
                'name' => $w,
                'has_custom_assignments' => $hasCustomAssignments,
                'assigned_kd_map' => $assignedKdMap,
                'kd_items' => $kdItems,
                'daily_macul' => $dTotal,
                'yesterday_macul' => $yTotal,
                'daily_chars' => $dChars,
                'daily_kds' => $dKds,
                'daily_target' => $opDailyTarget,
                'daily_pct' => $opDailyTarget > 0 ? round(($dTotal / $opDailyTarget) * 100, 1) : ($dTotal > 0 ? 100.0 : 0.0),
                'daily_achieved' => $opDailyTarget > 0 ? ($dTotal >= $opDailyTarget) : false,
                'weekly_macul' => $wTotal,
                'last_week_macul' => $lwTotal,
                'weekly_target' => $opWeeklyTarget,
                'weekly_pct' => $opWeeklyTarget > 0 ? round(($wTotal / $opWeeklyTarget) * 100, 1) : 0.0,
                'weekly_achieved' => $opWeeklyTarget > 0 ? ($wTotal >= $opWeeklyTarget) : false,
                'monthly_macul' => $mTotal,
                'last_month_macul' => $lmTotal,
                'monthly_target' => $opMonthlyTarget,
                'monthly_pct' => $opMonthlyTarget > 0 ? round(($mTotal / $opMonthlyTarget) * 100, 1) : 0.0,
                'monthly_achieved' => $opMonthlyTarget > 0 ? ($mTotal >= $opMonthlyTarget) : false,
                'alltime_macul' => $allTimeTotal,
                'daily_salary' => $dailySalary,
                'yesterday_salary' => $yesterdaySalary,
                'daily_target_salary' => $dailyTargetSalary,
                'weekly_salary' => $weeklySalary,
                'last_week_salary' => $lastWeekSalary,
                'monthly_salary' => $monthlySalary,
                'last_month_salary' => $lastMonthSalary,
                'day_comp' => $this->buildComparison($dTotal, $yTotal, $rate),
                'week_comp' => $this->buildComparison($wTotal, $lwTotal, $rate),
                'month_comp' => $this->buildComparison($mTotal, $lmTotal, $rate),
            ];

            $totals['daily_macul'] += $dTotal;
            $totals['yesterday_macul'] += $yTotal;
            $totals['daily_chars'] += $dChars;
            $totals['weekly_macul'] += $wTotal;
            $totals['last_week_macul'] += $lwTotal;
            $totals['monthly_macul'] += $mTotal;
            $totals['last_month_macul'] += $lmTotal;
            $totals['alltime_macul'] += $allTimeTotal;
            $totals['daily_target_team'] += $opDailyTarget;
            $totals['weekly_target_team'] += $opWeeklyTarget;
            $totals['monthly_target_team'] += $opMonthlyTarget;
            $totals['daily_salary'] += $dailySalary;
            $totals['yesterday_salary'] += $yesterdaySalary;
            $totals['daily_target_salary'] += $dailyTargetSalary;
            $totals['weekly_salary'] += $weeklySalary;
            $totals['last_week_salary'] += $lastWeekSalary;
            $totals['monthly_salary'] += $monthlySalary;
            $totals['last_month_salary'] += $lastMonthSalary;
        }

        // Bangun Rekap Per KD (untuk tab Per KD, diagram & perbandingan periode)
        $kdRecaps = [];

        foreach ($allKdNumbers as $kdNum) {
            $kObj = $kingdoms->get($kdNum);
            $isMuted = BotSetting::getBoolean("kd_mute_{$kdNum}", false);
            $cdHours = $kObj ? (float) ($kObj->cooldown_hours ?? 4.0) : 4.0;

            $assignedSumForKd = (int) ($targetsByKd->get($kdNum) ?? collect())->sum('daily_target');
            if ($assignedSumForKd > 0) {
                $dTarget = $assignedSumForKd;
            } elseif ($kObj && $kObj->daily_target !== null) {
                $dTarget = max(0, (int) $kObj->daily_target);
            } else {
                $dTarget = $isMuted ? 0 : $settings['daily_target_macul'];
            }

            $wTarget = $dTarget * 7;
            $mTarget = $dTarget * 30;

            $dMacul = max(0, (int) ($kdDay[$kdNum]['total'] ?? 0));
            $yMacul = max(0, (int) ($kdYesterday[$kdNum]['total'] ?? 0));
            $dChars = max(0, (int) ($kdDay[$kdNum]['chars'] ?? 0));
            $dOps = $this->cleanPositiveMap($kdDay[$kdNum]['ops'] ?? []);

            $wMacul = max(0, (int) ($kdWeek[$kdNum]['total'] ?? 0));
            $lwMacul = max(0, (int) ($kdLastWeek[$kdNum]['total'] ?? 0));
            $wOps = $this->cleanPositiveMap($kdWeek[$kdNum]['ops'] ?? []);

            $mMacul = max(0, (int) ($kdMonth[$kdNum]['total'] ?? 0));
            $lmMacul = max(0, (int) ($kdLastMonth[$kdNum]['total'] ?? 0));
            $mOps = $this->cleanPositiveMap($kdMonth[$kdNum]['ops'] ?? []);

            $kdAllTimeRows = $allKdStats->where('kd_number', $kdNum);
            $allTimeKd = (int) $kdAllTimeRows->sum('farm_count');

            $kdRecaps[] = [
                'kd_number' => $kdNum,
                'char_count' => (int) ($charCountsByKd[$kdNum] ?? 0),
                'cooldown_hours' => $cdHours,
                'is_muted' => $isMuted,
                'daily_macul' => $dMacul,
                'yesterday_macul' => $yMacul,
                'daily_chars' => $dChars,
                'daily_target' => $dTarget,
                'daily_pct' => $dTarget > 0 ? round(($dMacul / $dTarget) * 100, 1) : ($dMacul > 0 ? 100.0 : 0.0),
                'daily_achieved' => $dTarget > 0 ? ($dMacul >= $dTarget) : ($isMuted && $dMacul === 0),
                'daily_by_operator' => $dOps,
                'weekly_macul' => $wMacul,
                'last_week_macul' => $lwMacul,
                'weekly_target' => $wTarget,
                'weekly_pct' => $wTarget > 0 ? round(($wMacul / $wTarget) * 100, 1) : ($wMacul > 0 ? 100.0 : 0.0),
                'weekly_achieved' => $wTarget > 0 ? ($wMacul >= $wTarget) : false,
                'weekly_by_operator' => $wOps,
                'monthly_macul' => $mMacul,
                'last_month_macul' => $lmMacul,
                'monthly_target' => $mTarget,
                'monthly_pct' => $mTarget > 0 ? round(($mMacul / $mTarget) * 100, 1) : ($mMacul > 0 ? 100.0 : 0.0),
                'monthly_achieved' => $mTarget > 0 ? ($mMacul >= $mTarget) : false,
                'monthly_by_operator' => $mOps,
                'alltime_macul' => $allTimeKd,
                'daily_salary' => $dMacul * $rate,
                'yesterday_salary' => $yMacul * $rate,
                'weekly_salary' => $wMacul * $rate,
                'last_week_salary' => $lwMacul * $rate,
                'monthly_salary' => $mMacul * $rate,
                'last_month_salary' => $lmMacul * $rate,
                'day_comp' => $this->buildComparison($dMacul, $yMacul, $rate),
                'week_comp' => $this->buildComparison($wMacul, $lwMacul, $rate),
                'month_comp' => $this->buildComparison($mMacul, $lmMacul, $rate),
            ];
        }

        ksort($dailyByKdTeam);
        usort($operators, fn ($a, $b) => [$b['daily_macul'], $b['weekly_macul'], $b['alltime_macul']] <=> [$a['daily_macul'], $a['weekly_macul'], $a['alltime_macul']]);

        $totals['daily_pct'] = $totals['daily_target_team'] > 0 ? round(($totals['daily_macul'] / $totals['daily_target_team']) * 100, 1) : 0;
        $totals['weekly_pct'] = $totals['weekly_target_team'] > 0 ? round(($totals['weekly_macul'] / $totals['weekly_target_team']) * 100, 1) : 0;
        $totals['monthly_pct'] = $totals['monthly_target_team'] > 0 ? round(($totals['monthly_macul'] / $totals['monthly_target_team']) * 100, 1) : 0;

        $dayLabel = $this->formatIdDate($anchor, 'd M Y');
        $yesterdayLabel = $this->formatIdDate($yesterdayStartWib, 'd M Y');
        $weekLabel = $weekStartWib->format('d M').' - '.$weekEndWib->format('d M Y');
        $lastWeekLabel = $lastWeekStartWib->format('d M').' - '.$lastWeekEndWib->format('d M Y');
        $monthLabel = $this->formatIdDate($monthStartWib, 'F Y');
        $lastMonthLabel = $this->formatIdDate($lastMonthStartWib, 'F Y');

        $comparisons = [
            'day' => array_merge(
                $this->buildComparison($totals['daily_macul'], $totals['yesterday_macul'], $rate),
                ['current_label' => 'Hari Ini ('.$dayLabel.')', 'previous_label' => 'Kemarin ('.$yesterdayLabel.')']
            ),
            'week' => array_merge(
                $this->buildComparison($totals['weekly_macul'], $totals['last_week_macul'], $rate),
                ['current_label' => 'Minggu Ini ('.$weekLabel.')', 'previous_label' => 'Minggu Kemarin ('.$lastWeekLabel.')']
            ),
            'month' => array_merge(
                $this->buildComparison($totals['monthly_macul'], $totals['last_month_macul'], $rate),
                ['current_label' => 'Bulan Ini ('.$monthLabel.')', 'previous_label' => 'Bulan Kemarin ('.$lastMonthLabel.')']
            ),
        ];

        $trendDaily = [];
        foreach ($trendBuckets as $b) {
            $tot = max(0, (int) $b['total']);
            $trendDaily[] = [
                'date' => $b['date'],
                'label' => $b['label'],
                'short_label' => $b['short_label'],
                'total' => $tot,
                'target' => $totals['daily_target_team'],
                'salary' => $tot * $rate,
                'by_operator' => $this->cleanPositiveMap($b['ops']),
                'by_kd' => $this->cleanPositiveMap($b['kds']),
            ];
        }

        return [
            'settings' => $settings,
            'periods' => [
                'report_date' => $anchor->toDateString(),
                'day_label' => $dayLabel,
                'yesterday_label' => $yesterdayLabel,
                'week_label' => $weekLabel,
                'last_week_label' => $lastWeekLabel,
                'month_label' => $monthLabel,
                'last_month_label' => $lastMonthLabel,
            ],
            'comparisons' => $comparisons,
            'trend_daily' => $trendDaily,
            'all_kd_numbers' => $allKdNumbers->toArray(),
            'kd_recaps' => $kdRecaps,
            'operators' => $operators,
            'totals' => $totals,
            'daily_by_kd' => $dailyByKdTeam,
        ];
    }

    /**
     * Format pesan rekap WhatsApp lengkap: Per Operator × Jatah KD (min 1 hari), Target Mingguan (x7) & Bulanan (x30),
     * Total 1 Hari, serta Estimasi Gaji kalau laku per 1x macul.
     *
     * @param  array<string, mixed>  $recap
     */
    public function formatWhatsAppRecapMessage(array $recap): string
    {
        $p = $recap['periods'];
        $t = $recap['totals'];
        $s = $recap['settings'];
        $rate = (int) ($s['pay_per_macul'] ?? 0);

        $msg = "📊 *REKAP PENGERJAAN OPERATOR & TARGET* 📊\n";
        $msg .= "🗓️ *Tanggal:* {$p['day_label']}\n";
        $msg .= "🌙 _Jam Hening Malam — CD Bot Berhenti Sementara_\n";
        $msg .= "━━━━━━━━━━━━━━━━━\n\n";

        $msg .= "📅 *1. REKAP 1 HARI (OPERATOR × JATAH KD):*\n";
        if (empty($recap['operators'])) {
            $msg .= "_Belum ada operator terdaftar._\n";
        } else {
            foreach ($recap['operators'] as $op) {
                $statusIcon = $op['daily_target'] > 0
                    ? ($op['daily_achieved'] ? '✅ TERCAPAI' : '⏳ Kurang '.max(0, $op['daily_target'] - $op['daily_macul']).'x')
                    : '➖';
                $targetPart = $op['daily_target'] > 0 ? "/ Target {$op['daily_target']}x ({$op['daily_pct']}%)" : '';
                $msg .= "\n👤 *{$op['name']}* — *{$op['daily_macul']}x* {$targetPart} | {$statusIcon}\n";

                if (! empty($op['kd_items'])) {
                    foreach ($op['kd_items'] as $item) {
                        if ($item['daily_target'] > 0) {
                            $kIcon = $item['achieved'] ? '✅' : '⏳ kurang '.max(0, $item['daily_target'] - $item['daily_actual']).'x';
                            $msg .= "   • KD #{$item['kd_number']}: *{$item['daily_actual']}x* / {$item['daily_target']}x {$kIcon}\n";
                        } else {
                            $msg .= "   • KD #{$item['kd_number']}: *{$item['daily_actual']}x*".($item['is_extra'] ? ' _(Ekstra)_' : '')."\n";
                        }
                    }
                } else {
                    $msg .= "   • _0x macul hari ini_\n";
                }

                if ($rate > 0) {
                    $gajiStr = 'Rp '.number_format($op['daily_salary'], 0, ',', '.');
                    $potensiStr = 'Rp '.number_format($op['daily_target_salary'], 0, ',', '.');
                    $msg .= "   💵 *Est. Gaji Hari Ini (kalau laku):* *{$gajiStr}*";
                    if ($op['daily_target'] > 0 && ! $op['daily_achieved']) {
                        $msg .= " (Jika capai target: {$potensiStr})";
                    }
                    $msg .= "\n";
                }
            }
        }

        $msg .= "\n📦 *TOTAL MACUL 1 HARI:* *{$t['daily_macul']}x*";
        if ($t['daily_target_team'] > 0) {
            $msg .= " / Target Tim {$t['daily_target_team']}x ({$t['daily_pct']}%)";
        }
        $msg .= "\n";

        if ($rate > 0) {
            $totGajiStr = 'Rp '.number_format($t['daily_salary'], 0, ',', '.');
            $rateStr = 'Rp '.number_format($rate, 0, ',', '.');
            $msg .= "💰 *Total Estimasi Gaji Hari Ini:* *{$totGajiStr}* (@ {$rateStr}/1x macul)\n";
        }

        if (! empty($recap['daily_by_kd'])) {
            $kdAll = [];
            foreach ($recap['daily_by_kd'] as $kNum => $kCnt) {
                $kdAll[] = "KD #{$kNum} ({$kCnt}x)";
            }
            $msg .= '🏰 *Rincian Per KD Hari Ini:* '.implode(' • ', $kdAll)."\n";
        }

        if ($s['recap_include_weekly']) {
            $msg .= "\n📆 *2. REKAP MINGGUAN — Otomatis ×7 ({$p['week_label']}):*\n";
            foreach ($recap['operators'] as $op) {
                $wBadge = $op['weekly_target'] > 0 ? ($op['weekly_achieved'] ? '✅' : '⏳') : '➖';
                $gajiW = $rate > 0 ? ' → Rp '.number_format($op['weekly_salary'], 0, ',', '.') : '';
                $msg .= "• *{$op['name']}*: {$op['weekly_macul']}x / {$op['weekly_target']}x ({$op['weekly_pct']}%) {$wBadge}{$gajiW}\n";
            }
            $totGajiW = $rate > 0 ? ' | Est. Rp '.number_format($t['weekly_salary'], 0, ',', '.') : '';
            $msg .= "Total Minggu Ini: *{$t['weekly_macul']}x* / {$t['weekly_target_team']}x ({$t['weekly_pct']}%){$totGajiW}\n";
        }

        if ($s['recap_include_monthly']) {
            $msg .= "\n🗓️ *3. REKAP BULANAN — Otomatis ×30 ({$p['month_label']}):*\n";
            foreach ($recap['operators'] as $op) {
                $mBadge = $op['monthly_target'] > 0 ? ($op['monthly_achieved'] ? '✅' : '⏳') : '➖';
                $gajiM = $rate > 0 ? ' → Rp '.number_format($op['monthly_salary'], 0, ',', '.') : '';
                $msg .= "• *{$op['name']}*: {$op['monthly_macul']}x / {$op['monthly_target']}x ({$op['monthly_pct']}%) {$mBadge}{$gajiM}\n";
            }
            $totGajiM = $rate > 0 ? ' | Est. Rp '.number_format($t['monthly_salary'], 0, ',', '.') : '';
            $msg .= "Total Bulan Ini: *{$t['monthly_macul']}x* / {$t['monthly_target_team']}x ({$t['monthly_pct']}%){$totGajiM}\n";
        }

        $dashUrl = BotNotificationController::resolveDashboardUrl();
        $msg .= "\n━━━━━━━━━━━━━━━━━\n";
        $msg .= "🔗 *Lihat Statistik Dashboard:* {$dashUrl}\n";
        $msg .= '_Selamat beristirahat tim! Notifikasi aktif lagi pukul 08:00 WIB._ 🌙✨';

        return $msg;
    }

    private function formatIdDate(Carbon $date, string $format): string
    {
        $copy = $date->copy();
        $copy->locale('id');

        return $copy->translatedFormat($format);
    }

    /**
     * @param  array<string, array<string, mixed>>  $buckets
     */
    private function accumulateOperator(array &$buckets, string $worker, int $kd, int $delta, int $charsDelta): void
    {
        if (! isset($buckets[$worker])) {
            $buckets[$worker] = ['total' => 0, 'chars' => 0, 'kds' => []];
        }
        $buckets[$worker]['total'] += $delta;
        $buckets[$worker]['chars'] += $charsDelta;
        if ($kd > 0) {
            $buckets[$worker]['kds'][$kd] = ($buckets[$worker]['kds'][$kd] ?? 0) + $delta;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $buckets
     */
    private function accumulateKd(array &$buckets, int $kd, string $worker, int $delta, int $charsDelta): void
    {
        if (! isset($buckets[$kd])) {
            $buckets[$kd] = ['total' => 0, 'chars' => 0, 'ops' => []];
        }
        $buckets[$kd]['total'] += $delta;
        $buckets[$kd]['chars'] += $charsDelta;
        $buckets[$kd]['ops'][$worker] = ($buckets[$kd]['ops'][$worker] ?? 0) + $delta;
    }

    /**
     * @return array<string, int|float|string>
     */
    private function buildComparison(int $current, int $previous, int $rate): array
    {
        $current = max(0, $current);
        $previous = max(0, $previous);
        $delta = $current - $previous;
        $deltaPct = $previous > 0
            ? round(($delta / $previous) * 100, 1)
            : ($current > 0 ? 100.0 : 0.0);

        return [
            'current' => $current,
            'previous' => $previous,
            'delta' => $delta,
            'delta_pct' => $deltaPct,
            'trend' => $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'same'),
            'current_salary' => $current * $rate,
            'previous_salary' => $previous * $rate,
            'delta_salary' => $delta * $rate,
        ];
    }

    /**
     * @param  array<int|string, mixed>  $map
     * @return array<int|string, int>
     */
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
