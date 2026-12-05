<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\OperatorKdTarget;
use App\Models\Salary;
use App\Models\User;
use App\Services\AuditExportService;
use App\Services\OperatorRecapService;
use App\Services\WhatsAppCommandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Guard: pastikan yang akses adalah admin
     */
    private function requireAdmin(): void
    {
        if (! auth()->check() || ! auth()->user()->isAdmin()) {
            abort(403, '❌ Akses ditolak! Halaman ini hanya untuk Admin.');
        }
    }

    /**
     * Halaman utama admin: manajemen user, audit aktivitas, export CSV/Excel, dan adjust macul
     */
    public function index(): View
    {
        $this->requireAdmin();

        $users = User::allCached();
        $characters = Character::with('gameAccount')->orderBy('kd_number')->get();
        $workers = User::operatorNames();

        $req = request();
        $auditFilters = [
            'from' => $req->query('from', ''),
            'to' => $req->query('to', ''),
            'actor' => $req->query('actor', 'ALL'),
            'category' => $req->query('category', 'ALL'),
            'only_anomaly' => $req->boolean('only_anomaly'),
        ];

        $auditData = app(AuditExportService::class)->collectAuditData($auditFilters);
        $auditLogsTotal = $auditData['logs']->count();
        $auditLogs = $auditData['logs']->take(100);
        $auditUserSummary = $auditData['userSummary'];

        $hasAuditFilter = ($auditFilters['from'] !== '' || $auditFilters['to'] !== '' || $auditFilters['actor'] !== 'ALL' || $auditFilters['category'] !== 'ALL' || $auditFilters['only_anomaly']);
        $summaryNames = array_map(static fn (array $r): string => (string) ($r['name'] ?? ''), $auditUserSummary);
        $userNamesList = $users->pluck('name')->map(static fn ($n): string => (string) $n)->all();
        $actorPool = array_merge($userNamesList, $summaryNames);

        if ($hasAuditFilter) {
            $actorPool = array_merge(
                $actorPool,
                ActivityLog::query()->distinct()->pluck('actor_name')->map(static fn ($n): string => (string) $n)->all(),
                ActivityLog::query()->whereNotNull('credited_worker')->distinct()->pluck('credited_worker')->map(static fn ($n): string => (string) $n)->all()
            );
        }

        $auditActors = collect($actorPool)
            ->filter()
            ->unique()
            ->sort()
            ->values();
        $auditCategories = [
            'Panen',
            'Cooldown & Anti-Cheat',
            'Adjust Log',
            'Akun & Char',
            'Stok & KD',
            'Gaji',
            'Order Kas',
            'Manajemen User',
            'Bot WA',
        ];

        $recapService = app(OperatorRecapService::class);
        $recapStats = $recapService->buildRecapData(null, [
            'kingdoms' => $auditData['kingdoms']->keyBy('kd_number'),
            'char_kd_counts' => $characters->filter(fn ($c) => ! empty($c->kd_number))->countBy('kd_number')->all(),
        ]);
        $recapPreviewText = $recapService->formatWhatsAppRecapMessage($recapStats);

        $waCmd = app(WhatsAppCommandService::class);
        $waPhoneMap = $waCmd->getPhoneMap();
        $waAliasMap = $waCmd->getAliasMap();
        $waSeenRaw = $waCmd->getSeenSenders();

        $waOperatorConfigs = [];
        foreach ($users->where('is_admin', false) as $opUser) {
            $opName = (string) $opUser->name;
            $opAliases = [];
            foreach ($waAliasMap as $aliasKey => $targetOp) {
                if ($targetOp === $opName) {
                    $opAliases[] = $aliasKey;
                }
            }
            $opPhones = [];
            foreach ($waPhoneMap as $pNum => $targetOp) {
                if ($targetOp === $opName) {
                    $opPhones[] = $pNum;
                }
            }
            $waOperatorConfigs[] = [
                'name' => $opName,
                'email' => (string) $opUser->email,
                'aliases_str' => implode(', ', $opAliases),
                'phones' => $opPhones,
            ];
        }

        $waSeenList = [];
        foreach ($waSeenRaw as $seenItem) {
            $sPhone = (string) ($seenItem['phone'] ?? '');
            $sName = (string) ($seenItem['raw_name'] ?? '');
            $resolved = $waCmd->resolveDisplayIdentity($sPhone, $sName);
            $waSeenList[] = [
                'phone' => $sPhone,
                'raw_name' => $sName,
                'last_message' => (string) ($seenItem['last_message'] ?? ''),
                'last_seen_at' => (string) ($seenItem['last_seen_at'] ?? ''),
                'matched' => $resolved['matched'],
                'resolved_worker' => $resolved['worker'],
                'via' => $resolved['via'],
            ];
        }

        return view('admin', compact(
            'users',
            'characters',
            'workers',
            'auditFilters',
            'auditLogs',
            'auditLogsTotal',
            'auditUserSummary',
            'auditActors',
            'auditCategories',
            'recapStats',
            'recapPreviewText',
            'waOperatorConfigs',
            'waSeenList'
        ));
    }

    /**
     * Simpan pengaturan tautan Nomor WA & Alias Operator untuk mencegah bot tertukar orang (Admin Only)
     */
    public function saveWaIdentities(Request $request, WhatsAppCommandService $waCmd): RedirectResponse
    {
        $this->requireAdmin();

        $mode = (string) $request->input('mode', 'save_all');
        $validWorkers = User::operatorNames();
        $phoneMap = $waCmd->getPhoneMap();
        $aliasMap = $waCmd->getAliasMap();

        if ($mode === 'unbind_phone') {
            $phone = WhatsAppCommandService::normalizeWaPhone((string) $request->input('phone', ''));
            if ($phone !== '' && isset($phoneMap[$phone])) {
                $oldWorker = $phoneMap[$phone];
                unset($phoneMap[$phone]);
                BotSetting::set('wa_phone_map', json_encode($phoneMap));

                ActivityLog::record([
                    'category' => 'Bot WA',
                    'action' => 'unbind_wa_operator',
                    'target' => "+{$phone} ({$oldWorker})",
                    'summary' => "Melepas tautan nomor WA +{$phone} dari operator {$oldWorker}",
                ]);

                return back()->with('success', "🔓 Nomor WA +{$phone} berhasil dilepas dari {$oldWorker}.");
            }

            return back()->with('error', 'Nomor WA tidak ditemukan di daftar tautan.');
        }

        if ($mode === 'quick_bind') {
            $phone = WhatsAppCommandService::normalizeWaPhone((string) $request->input('phone', ''));
            $workerName = trim((string) $request->input('worker_name', ''));
            if ($phone === '' || ! in_array($workerName, $validWorkers, true)) {
                return back()->with('error', '❌ Nomor WA atau Operator tidak valid.');
            }
            $phoneMap[$phone] = $workerName;
            BotSetting::set('wa_phone_map', json_encode($phoneMap));

            ActivityLog::record([
                'credited_worker' => $workerName,
                'category' => 'Bot WA',
                'action' => 'bind_wa_operator',
                'target' => "+{$phone} -> {$workerName}",
                'summary' => "Menautkan nomor WA +{$phone} ke operator {$workerName} via Panel Admin",
            ]);

            return back()->with('success', "✅ Nomor WA +{$phone} berhasil ditautkan ke Operator {$workerName}!");
        }

        // Default: simpan seluruh alias & nomor WA baru per operator
        $aliasesInput = $request->input('aliases', []);
        $newAliasMap = [];
        if (is_array($aliasesInput)) {
            foreach ($aliasesInput as $workerKey => $rawAliases) {
                $worker = trim((string) $workerKey);
                if (! in_array($worker, $validWorkers, true)) {
                    continue;
                }
                $parts = preg_split('/[,;\r\n]+/', (string) $rawAliases) ?: [];
                foreach ($parts as $part) {
                    $aliasLower = strtolower(trim($part));
                    if ($aliasLower !== '') {
                        $newAliasMap[$aliasLower] = $worker;
                    }
                }
            }
        } else {
            $newAliasMap = $aliasMap;
        }

        $addPhonesInput = $request->input('add_phones', []);
        if (is_array($addPhonesInput)) {
            foreach ($addPhonesInput as $workerKey => $rawPhones) {
                $worker = trim((string) $workerKey);
                if (! in_array($worker, $validWorkers, true)) {
                    continue;
                }
                $parts = preg_split('/[,;\r\n]+/', (string) $rawPhones) ?: [];
                foreach ($parts as $pRaw) {
                    $norm = WhatsAppCommandService::normalizeWaPhone($pRaw);
                    if ($norm !== '') {
                        $phoneMap[$norm] = $worker;
                    }
                }
            }
        }

        BotSetting::set('wa_alias_map', json_encode($newAliasMap));
        BotSetting::set('wa_phone_map', json_encode($phoneMap));

        ActivityLog::record([
            'category' => 'Bot WA',
            'action' => 'update_wa_identities',
            'target' => 'Identitas WA Operator',
            'summary' => 'Memperbarui alias & daftar nomor WA operator ('.count($newAliasMap).' alias, '.count($phoneMap).' nomor tertaut)',
            'details' => ['aliases' => $newAliasMap, 'phone_count' => count($phoneMap)],
        ]);

        return back()->with('success', '✅ Pengaturan Identitas & Alias Operator WhatsApp berhasil disimpan!');
    }

    /**
     * Simpan pengaturan target & jadwal rekap malam otomatis (Admin Only)
     */
    public function saveRecapSettings(Request $request): RedirectResponse
    {
        $this->requireAdmin();

        $request->validate([
            'daily_recap_hour' => 'required|integer|min:0|max:23',
            'daily_target_macul' => 'required|integer|min:0|max:500',
            'pay_per_macul' => 'required|integer|min:0|max:10000000',
            'op_kd_targets' => 'nullable|array',
            'op_kd_targets.*' => 'nullable|array',
            'op_kd_targets.*.*' => 'nullable|integer|min:0|max:500',
        ]);

        $enabled = $request->boolean('daily_recap_enabled');
        $hour = (int) $request->input('daily_recap_hour');
        $dailyTarget = (int) $request->input('daily_target_macul');
        $weeklyTarget = $dailyTarget * 7;
        $monthlyTarget = $dailyTarget * 30;
        $payPerMacul = (int) $request->input('pay_per_macul');
        $includeWeekly = $request->boolean('recap_include_weekly');
        $includeMonthly = $request->boolean('recap_include_monthly');

        BotSetting::set('daily_recap_enabled', $enabled ? '1' : '0');
        BotSetting::set('daily_recap_hour', (string) $hour);
        BotSetting::set('daily_target_macul', (string) $dailyTarget);
        BotSetting::set('weekly_target_macul', (string) $weeklyTarget);
        BotSetting::set('monthly_target_macul', (string) $monthlyTarget);
        BotSetting::set('pay_per_macul', (string) $payPerMacul);
        BotSetting::set('recap_include_weekly', $includeWeekly ? '1' : '0');
        BotSetting::set('recap_include_monthly', $includeMonthly ? '1' : '0');

        $opKdInput = $request->input('op_kd_targets', []);
        $savedAssignments = [];

        if (is_array($opKdInput)) {
            DB::transaction(function () use ($opKdInput, &$savedAssignments) {
                foreach ($opKdInput as $workerName => $kdMap) {
                    $worker = trim((string) $workerName);
                    if ($worker === '' || ! is_array($kdMap)) {
                        continue;
                    }
                    foreach ($kdMap as $kdNum => $val) {
                        $kdInt = (int) $kdNum;
                        if ($kdInt <= 0) {
                            continue;
                        }
                        $dailyVal = ($val !== '' && $val !== null) ? max(0, (int) $val) : 0;
                        if ($dailyVal > 0) {
                            OperatorKdTarget::updateOrCreate(
                                ['worker_name' => $worker, 'kd_number' => $kdInt],
                                ['daily_target' => $dailyVal]
                            );
                            $savedAssignments[$worker][$kdInt] = $dailyVal;
                        } else {
                            OperatorKdTarget::where('worker_name', $worker)
                                ->where('kd_number', $kdInt)
                                ->delete();
                        }
                    }
                }
            });
        }

        $gajiFmt = 'Rp '.number_format($payPerMacul, 0, ',', '.');
        ActivityLog::record([
            'category' => 'Bot WA',
            'action' => 'update_setting_recap',
            'target' => 'Jatah KD Operator, Tarif Macul & Rekap Malam',
            'summary' => "Update Rekap: Tarif {$gajiFmt}/macul, Default {$dailyTarget}x/hr (mgg {$weeklyTarget}x, bln {$monthlyTarget}x), Jam ".sprintf('%02d:00', $hour).' WIB ('.($enabled ? 'AKTIF' : 'MATI').'), Operator diatur: '.count($savedAssignments),
            'details' => [
                'enabled' => $enabled,
                'hour' => $hour,
                'pay_per_macul' => $payPerMacul,
                'default_daily' => $dailyTarget,
                'default_weekly' => $weeklyTarget,
                'default_monthly' => $monthlyTarget,
                'operator_kd_targets' => $savedAssignments,
            ],
        ]);

        return back()->with('success', '✅ Pengaturan Jatah KD Operator, Tarif Gaji/Macul & Rekap Jam 12 Malam berhasil disimpan!');
    }

    /**
     * Kirim rekap pengerjaan operator ke WhatsApp sekarang juga (Admin Only)
     */
    public function sendRecapNow(Request $request): RedirectResponse
    {
        $this->requireAdmin();

        $res = BotNotificationController::maybeSendMidnightRecap(true);
        if ($res['sent'] ?? false) {
            return back()->with('success', '✅ Rekap pengerjaan operator hari ini berhasil dikirim ke grup WhatsApp!');
        }

        return back()->with('error', '❌ Gagal kirim rekap WA: '.($res['message'] ?? $res['reason'] ?? 'Periksa Token/Target WA di Setting Bot.'));
    }

    /**
     * Tutup Buku / Catat Payday Gaji Otomatis dari Rekap Macul ke tabel Salary (Admin Only)
     */
    public function processPayday(Request $request, OperatorRecapService $recapService): RedirectResponse
    {
        $this->requireAdmin();

        $request->validate([
            'worker_name' => 'required|string|max:120',
            'period' => 'required|in:day,yesterday,week,month',
            'custom_note' => 'nullable|string|max:200',
        ]);

        $targetWorker = trim((string) $request->input('worker_name'));
        $period = (string) $request->input('period');
        $customNote = trim((string) $request->input('custom_note', ''));

        $recap = $recapService->buildRecapData();
        $rate = (int) ($recap['settings']['pay_per_macul'] ?? 0);
        if ($rate <= 0) {
            return back()->with('error', '❌ Tarif Gaji / 1x Macul masih Rp 0! Atur tarif terlebih dahulu sebelum membukukan Payday.');
        }

        $periodLabels = [
            'day' => 'Hari Ini ('.($recap['periods']['day_label'] ?? date('d M Y')).')',
            'yesterday' => 'Kemarin ('.($recap['periods']['yesterday_label'] ?? '-').')',
            'week' => 'Minggu Ini ('.($recap['periods']['week_label'] ?? '-').')',
            'month' => 'Bulan Ini ('.($recap['periods']['month_label'] ?? '-').')',
        ];
        $fieldMap = [
            'day' => 'daily_macul',
            'yesterday' => 'yesterday_macul',
            'week' => 'weekly_macul',
            'month' => 'monthly_macul',
        ];
        $countField = $fieldMap[$period];
        $periodLabel = $periodLabels[$period];
        $todayDate = now()->setTimezone('Asia/Jakarta')->toDateString();

        $paidCount = 0;
        $totalAmount = 0;
        $paidSummary = [];

        DB::transaction(function () use ($recap, $targetWorker, $countField, $rate, $periodLabel, $customNote, $todayDate, &$paidCount, &$totalAmount, &$paidSummary) {
            foreach ($recap['operators'] as $op) {
                if ($targetWorker !== 'ALL' && $op['name'] !== $targetWorker) {
                    continue;
                }
                $maculCount = (int) ($op[$countField] ?? 0);
                $nominal = $maculCount * $rate;
                if ($nominal <= 0) {
                    continue;
                }

                $note = $customNote !== ''
                    ? "{$customNote} ({$periodLabel}: {$maculCount}x @ Rp ".number_format($rate, 0, ',', '.').')'
                    : "Payday {$periodLabel}: {$maculCount}x macul @ Rp ".number_format($rate, 0, ',', '.');

                Salary::create([
                    'worker_name' => $op['name'],
                    'amount' => $nominal,
                    'notes' => mb_substr($note, 0, 255),
                    'date' => $todayDate,
                ]);

                $paidCount++;
                $totalAmount += $nominal;
                $paidSummary[] = "{$op['name']} (Rp ".number_format($nominal, 0, ',', '.').')';
            }
        });

        if ($paidCount === 0) {
            return back()->with('error', "⚠️ Tidak ada operator dengan pengerjaan > 0x pada periode {$periodLabel} untuk dibukukan.");
        }

        ActivityLog::record([
            'category' => 'Gaji',
            'action' => 'payday_otomatis',
            'target' => $targetWorker === 'ALL' ? 'Payday Semua Operator' : "Payday {$targetWorker}",
            'summary' => "Catat Payday otomatis ({$periodLabel}): ".implode(', ', $paidSummary).' — Total Rp '.number_format($totalAmount, 0, ',', '.'),
            'details' => [
                'period' => $period,
                'rate_per_macul' => $rate,
                'paid_count' => $paidCount,
                'total_amount' => $totalAmount,
            ],
        ]);

        return back()->with('success', '✅ Payday berhasil dicatat ke Buku Gaji untuk '.$paidCount.' operator (Total: Rp '.number_format($totalAmount, 0, ',', '.').')!');
    }

    /**
     * Export data audit aktivitas operator & admin ke CSV atau Excel (.xlsx)
     */
    public function export(Request $request, AuditExportService $exporter): Response
    {
        $this->requireAdmin();

        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (! in_array($format, ['csv', 'xlsx'], true)) {
            $format = 'xlsx';
        }

        $datasetKey = (string) $request->query('dataset', 'activity');
        $filters = [
            'from' => $request->query('from', ''),
            'to' => $request->query('to', ''),
            'actor' => $request->query('actor', 'ALL'),
            'category' => $request->query('category', 'ALL'),
            'only_anomaly' => $request->boolean('only_anomaly'),
        ];

        $auditData = $exporter->collectAuditData($filters);
        $datasets = $exporter->buildDatasets($auditData);

        $timestamp = now()->setTimezone('Asia/Jakarta')->format('Ymd_His');
        $actorSlug = ($filters['actor'] && $filters['actor'] !== 'ALL')
            ? '_'.preg_replace('/[^a-z0-9]+/i', '_', strtolower($filters['actor']))
            : '';

        if ($format === 'xlsx') {
            $binary = $exporter->toXlsx($datasets);
            $filename = "audit_rok_joki{$actorSlug}_{$timestamp}.xlsx";

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Cache-Control' => 'no-store, no-cache',
            ]);
        }

        $csv = $exporter->toCsv($datasets, $datasetKey);
        $sheetSlug = $datasetKey !== 'all' ? '_'.preg_replace('/[^a-z0-9_]+/i', '', $datasetKey) : '_lengkap';
        $filename = "audit_rok_joki{$sheetSlug}{$actorSlug}_{$timestamp}.csv";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Hapus user (tidak boleh hapus diri sendiri)
     */
    public function deleteUser(int $id): RedirectResponse
    {
        $this->requireAdmin();

        if ((int) $id === auth()->id()) {
            return back()->with('error', '❌ Tidak bisa menghapus akun sendiri!');
        }

        $user = User::findOrFail((int) $id);
        $name = $user->name;
        $role = $user->is_admin ? 'Admin' : 'Operator';
        $email = $user->email;
        $user->delete();

        ActivityLog::record([
            'category' => 'Manajemen User',
            'action' => 'hapus_user',
            'target' => $name,
            'summary' => "Menghapus akun user {$name} ({$role} / {$email})",
            'details' => ['deleted_user_id' => (int) $id, 'role' => $role, 'email' => $email],
        ]);

        return back()->with('success', "✅ User {$name} berhasil dihapus!");
    }

    /**
     * Toggle status admin / operator untuk user tertentu
     */
    public function toggleAdmin(int $id): RedirectResponse
    {
        $this->requireAdmin();

        if ((int) $id === auth()->id()) {
            return back()->with('error', '❌ Tidak bisa mengubah status admin sendiri!');
        }

        $user = User::findOrFail((int) $id);
        $oldRole = $user->is_admin ? 'Admin' : 'Operator';
        $user->is_admin = ! $user->is_admin;
        $user->save();

        $status = $user->is_admin ? 'Admin' : 'Operator';
        ActivityLog::record([
            'category' => 'Manajemen User',
            'action' => 'ubah_role_user',
            'target' => $user->name,
            'summary' => "Mengubah role {$user->name} dari {$oldRole} menjadi {$status}",
            'details' => ['before_role' => $oldRole, 'after_role' => $status],
        ]);

        return back()->with('success', "✅ {$user->name} sekarang berstatus {$status}!");
    }

    /**
     * Reset password user tertentu
     */
    public function resetPassword(Request $request, int $id): RedirectResponse
    {
        $this->requireAdmin();

        $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $user = User::findOrFail((int) $id);
        $user->password = bcrypt($request->password);
        $user->save();

        ActivityLog::record([
            'category' => 'Manajemen User',
            'action' => 'reset_password_user',
            'target' => $user->name,
            'summary' => "Mereset password login untuk {$user->name}",
        ]);

        return back()->with('success', "✅ Password user {$user->name} berhasil diubah ke: {$request->password}");
    }

    /**
     * Adjust jumlah macul (farm_count) per karakter per worker
     * Action: increment | decrement | reset | set
     */
    public function adjustFarm(Request $request, int $charId): RedirectResponse|JsonResponse
    {
        $this->requireAdmin();

        $request->validate([
            'action' => 'required|in:increment,decrement,reset,set',
            'worker' => 'required|string|max:100',
            'count' => 'nullable|integer|min:0',
        ]);

        $char = Character::findOrFail((int) $charId);
        $action = $request->action;
        $worker = $request->worker;
        $count = (int) $request->input('count', 0);

        $beforeWorkerCount = (int) (($char->farmer_stats ?? [])[$worker] ?? 0);
        $beforeTotal = (int) $char->farm_count;

        $char->adjustFarmLog($worker, $action, $count);
        $afterWorkerCount = (int) (($char->farmer_stats ?? [])[$worker] ?? 0);

        ActivityLog::record([
            'credited_worker' => $worker,
            'category' => 'Adjust Log',
            'action' => 'admin_adjust_char',
            'kd_number' => $char->kd_number,
            'target' => "{$char->ign} (Char #{$char->id})",
            'summary' => "Adjust macul char {$char->ign} (KD #{$char->kd_number}) milik {$worker} ({$action}): {$beforeWorkerCount}x -> {$afterWorkerCount}x",
            'details' => [
                'mode' => $action,
                'before_worker' => $beforeWorkerCount,
                'after_worker' => $afterWorkerCount,
                'before_total' => $beforeTotal,
                'after_total' => (int) $char->farm_count,
            ],
        ]);

        $msg = "✅ Log macul {$char->ign} untuk {$worker} diupdate! Total: {$char->farm_count}x";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'farm_count' => $char->farm_count,
                'farmer_stats' => $char->farmer_stats,
            ]);
        }

        return back()->with('success', $msg);
    }
}
