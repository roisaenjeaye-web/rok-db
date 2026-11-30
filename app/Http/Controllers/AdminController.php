<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\Kingdom;
use App\Models\User;
use App\Services\AuditExportService;
use App\Services\OperatorRecapService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Guard: pastikan yang akses adalah admin
     */
    private function requireAdmin(): void
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403, '❌ Akses ditolak! Halaman ini hanya untuk Admin.');
        }
    }

    /**
     * Halaman utama admin: manajemen user, audit aktivitas, export CSV/Excel, dan adjust macul
     */
    public function index()
    {
        $this->requireAdmin();

        $users      = User::orderBy('is_admin', 'desc')->orderBy('name')->get();
        $characters = Character::with('gameAccount')->orderBy('kd_number')->get();
        $workers    = User::where('is_admin', false)->pluck('name')->unique()->values()->toArray();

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
        $auditActors = collect($users->pluck('name'))
            ->merge(ActivityLog::query()->distinct()->pluck('actor_name'))
            ->merge(ActivityLog::query()->whereNotNull('credited_worker')->distinct()->pluck('credited_worker'))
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
        $recapStats = $recapService->buildRecapData();
        $recapPreviewText = $recapService->formatWhatsAppRecapMessage($recapStats);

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
            'recapPreviewText'
        ));
    }

    /**
     * Simpan pengaturan target & jadwal rekap malam otomatis (Admin Only)
     */
    public function saveRecapSettings(Request $request)
    {
        $this->requireAdmin();

        $request->validate([
            'daily_recap_hour' => 'required|integer|min:0|max:23',
            'daily_target_macul' => 'required|integer|min:0|max:500',
            'weekly_target_macul' => 'required|integer|min:0|max:3000',
            'monthly_target_macul' => 'required|integer|min:0|max:15000',
            'kd_targets' => 'nullable|array',
            'kd_targets.*.daily' => 'nullable|integer|min:0|max:500',
            'kd_targets.*.weekly' => 'nullable|integer|min:0|max:3000',
            'kd_targets.*.monthly' => 'nullable|integer|min:0|max:15000',
        ]);

        $enabled = $request->boolean('daily_recap_enabled');
        $hour = (int) $request->input('daily_recap_hour');
        $dailyTarget = (int) $request->input('daily_target_macul');
        $weeklyTarget = (int) $request->input('weekly_target_macul');
        $monthlyTarget = (int) $request->input('monthly_target_macul');
        $includeWeekly = $request->boolean('recap_include_weekly');
        $includeMonthly = $request->boolean('recap_include_monthly');

        BotSetting::set('daily_recap_enabled', $enabled ? '1' : '0');
        BotSetting::set('daily_recap_hour', (string) $hour);
        BotSetting::set('daily_target_macul', (string) $dailyTarget);
        BotSetting::set('weekly_target_macul', (string) $weeklyTarget);
        BotSetting::set('monthly_target_macul', (string) $monthlyTarget);
        BotSetting::set('recap_include_weekly', $includeWeekly ? '1' : '0');
        BotSetting::set('recap_include_monthly', $includeMonthly ? '1' : '0');

        $kdTargetsInput = $request->input('kd_targets', []);
        $savedKdTargets = [];
        if (is_array($kdTargetsInput)) {
            foreach ($kdTargetsInput as $kdNum => $vals) {
                $kdInt = (int) $kdNum;
                if ($kdInt <= 0 || !is_array($vals)) {
                    continue;
                }
                $dVal = (isset($vals['daily']) && $vals['daily'] !== '' && $vals['daily'] !== null) ? (int) $vals['daily'] : null;
                $wVal = (isset($vals['weekly']) && $vals['weekly'] !== '' && $vals['weekly'] !== null) ? (int) $vals['weekly'] : null;
                $mVal = (isset($vals['monthly']) && $vals['monthly'] !== '' && $vals['monthly'] !== null) ? (int) $vals['monthly'] : null;

                $kingdom = Kingdom::firstOrCreate(
                    ['kd_number' => $kdInt],
                    ['food' => 0, 'wood' => 0, 'stone' => 0, 'gold' => 0, 'cooldown_hours' => 4.0]
                );
                $kingdom->daily_target = $dVal;
                $kingdom->weekly_target = $wVal;
                $kingdom->monthly_target = $mVal;
                $kingdom->save();

                if ($dVal !== null || $wVal !== null || $mVal !== null) {
                    $savedKdTargets[$kdInt] = ['daily' => $dVal, 'weekly' => $wVal, 'monthly' => $mVal];
                }
            }
        }

        ActivityLog::record([
            'category' => 'Bot WA',
            'action' => 'update_setting_recap',
            'target' => 'Target per KD & Rekap Malam',
            'summary' => "Update Target per KD & Rekap Malam: Default {$dailyTarget}x/hr, Jam " . sprintf('%02d:00', $hour) . ' WIB (' . ($enabled ? 'AKTIF' : 'MATI') . '), Custom KD: ' . count($savedKdTargets) . ' KD',
            'details' => [
                'enabled' => $enabled,
                'hour' => $hour,
                'default_daily' => $dailyTarget,
                'default_weekly' => $weeklyTarget,
                'default_monthly' => $monthlyTarget,
                'custom_kd_targets' => $savedKdTargets,
            ],
        ]);

        return back()->with('success', '✅ Pengaturan Target per KD & Rekap Jam 12 Malam berhasil disimpan!');
    }

    /**
     * Kirim rekap pengerjaan operator ke WhatsApp sekarang juga (Admin Only)
     */
    public function sendRecapNow(Request $request)
    {
        $this->requireAdmin();

        $res = BotNotificationController::maybeSendMidnightRecap(true);
        if ($res['sent'] ?? false) {
            return back()->with('success', '✅ Rekap pengerjaan operator hari ini berhasil dikirim ke grup WhatsApp!');
        }

        return back()->with('error', '❌ Gagal kirim rekap WA: ' . ($res['message'] ?? $res['reason'] ?? 'Periksa Token/Target WA di Setting Bot.'));
    }

    /**
     * Export data audit aktivitas operator & admin ke CSV atau Excel (.xlsx)
     */
    public function export(Request $request, AuditExportService $exporter)
    {
        $this->requireAdmin();

        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (!in_array($format, ['csv', 'xlsx'], true)) {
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
            ? '_' . preg_replace('/[^a-z0-9]+/i', '_', strtolower($filters['actor']))
            : '';

        if ($format === 'xlsx') {
            $binary = $exporter->toXlsx($datasets);
            $filename = "audit_rok_joki{$actorSlug}_{$timestamp}.xlsx";

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-store, no-cache',
            ]);
        }

        $csv = $exporter->toCsv($datasets, $datasetKey);
        $sheetSlug = $datasetKey !== 'all' ? '_' . preg_replace('/[^a-z0-9_]+/i', '', $datasetKey) : '_lengkap';
        $filename = "audit_rok_joki{$sheetSlug}{$actorSlug}_{$timestamp}.csv";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Hapus user (tidak boleh hapus diri sendiri)
     */
    public function deleteUser($id)
    {
        $this->requireAdmin();

        if ((int) $id === auth()->id()) {
            return back()->with('error', '❌ Tidak bisa menghapus akun sendiri!');
        }

        $user = User::findOrFail($id);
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
    public function toggleAdmin($id)
    {
        $this->requireAdmin();

        if ((int) $id === auth()->id()) {
            return back()->with('error', '❌ Tidak bisa mengubah status admin sendiri!');
        }

        $user = User::findOrFail($id);
        $oldRole = $user->is_admin ? 'Admin' : 'Operator';
        $user->is_admin = !$user->is_admin;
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
    public function resetPassword(Request $request, $id)
    {
        $this->requireAdmin();

        $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $user = User::findOrFail($id);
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
    public function adjustFarm(Request $request, $charId)
    {
        $this->requireAdmin();

        $request->validate([
            'action' => 'required|in:increment,decrement,reset,set',
            'worker' => 'required|string|max:100',
            'count'  => 'nullable|integer|min:0',
        ]);

        $char   = Character::findOrFail($charId);
        $action = $request->action;
        $worker = $request->worker;
        $count  = (int) $request->input('count', 0);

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
                'success'      => true,
                'message'      => $msg,
                'farm_count'   => $char->farm_count,
                'farmer_stats' => $char->farmer_stats,
            ]);
        }

        return back()->with('success', $msg);
    }
}
