<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BotNotificationController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\GameAccountController;
use App\Http\Controllers\KingdomController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SsoController;
use App\Models\BotSetting;
use App\Models\Character;
use App\Models\Kingdom;
use App\Services\FonnteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/eco');
});

Route::get('/ping-version', function () {
    return response()->json([
        'status' => 'live',
        'build' => 'get-ready-v1',
        'time' => now()->toIso8601String(),
    ]);
});

Route::middleware('auth')->group(function () {
    Route::get('/api/bot/debug', function () {
        if (! auth()->user()->isAdmin()) {
            return response()->json(['error' => 'Forbidden (Admin only)'], 403);
        }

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
                if ($c->last_farmed_at) {
                    if ($latestFarmedAt === null || $c->last_farmed_at->greaterThan($latestFarmedAt)) {
                        $latestFarmedAt = $c->last_farmed_at;
                    }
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
    });

    Route::get('/api/bot/unmute-all-kds', function () {
        if (! auth()->user()->isAdmin()) {
            return response()->json(['error' => 'Forbidden (Admin only)'], 403);
        }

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
    });
});

// Panel Admin — hanya bisa diakses user yang is_admin = true
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/export', [AdminController::class, 'export'])->name('admin.export');
    Route::post('/recap-settings', [AdminController::class, 'saveRecapSettings'])->name('admin.recapSettings');
    Route::post('/wa-identities', [AdminController::class, 'saveWaIdentities'])->name('admin.waIdentities');
    Route::post('/recap-send-now', [AdminController::class, 'sendRecapNow'])->name('admin.recapSendNow');
    Route::post('/payday', [AdminController::class, 'processPayday'])->name('admin.payday');
    Route::post('/user/{id}/delete', [AdminController::class, 'deleteUser'])->name('admin.deleteUser');
    Route::post('/user/{id}/toggle-admin', [AdminController::class, 'toggleAdmin'])->name('admin.toggleAdmin');
    Route::post('/user/{id}/reset-password', [AdminController::class, 'resetPassword'])->name('admin.resetPassword');
    Route::post('/char/{id}/adjust-farm', [AdminController::class, 'adjustFarm'])->name('admin.adjustFarm');
});

// Semua halaman operasional joki diwajibkan login agar otomatis mengenali operator
Route::middleware('auth')->group(function () {
    // Fitur Operator Joki Aktif (Switch Operator)
    Route::post('/operator/switch', [GameAccountController::class, 'setActiveWorker']);
    Route::post('/akun/set-worker', [GameAccountController::class, 'setActiveWorker']);

    // Fitur CRUD Stok Kingdom
    Route::get('/stok', [KingdomController::class, 'index'])->name('home');
    Route::post('/stok/tambah', [KingdomController::class, 'store']);
    Route::get('/stok/{id}/edit', [KingdomController::class, 'edit']);
    Route::post('/stok/{id}/update', [KingdomController::class, 'update']);
    Route::post('/stok/{id}/hapus', [KingdomController::class, 'destroy']);

    // Fitur Manajemen Gaji Joki (Input Manual, Edit, Hapus)
    Route::post('/gaji/simpan', [KingdomController::class, 'storeSalary']);
    Route::post('/gaji/{id}/update', [KingdomController::class, 'updateSalary']);
    Route::post('/gaji/{id}/hapus', [KingdomController::class, 'destroySalary']);

    // Fitur Kalkulator Joki & Order
    Route::get('/kalkulator', [CalculatorController::class, 'index']);
    Route::post('/kalkulator/hitung', [CalculatorController::class, 'calculate']);
    Route::post('/kalkulator/simpan', [OrderController::class, 'store']);
    Route::get('/riwayat', [OrderController::class, 'index']);
    Route::post('/riwayat/{id}/selesai', [OrderController::class, 'complete']);
    Route::post('/riwayat/{id}/batal-lunas', [OrderController::class, 'revertComplete']);
    Route::post('/riwayat/{id}/hapus', [OrderController::class, 'destroy']);

    // Fitur Manajemen Akun & Ternak Farm
    Route::get('/akun', [GameAccountController::class, 'index']);
    Route::post('/akun/tambah', [GameAccountController::class, 'storeAccount']);
    Route::post('/akun/{id}/update', [GameAccountController::class, 'updateAccount']);
    Route::post('/akun/{id}/status', [GameAccountController::class, 'updateAccountStatus']);
    Route::post('/akun/{id}/hapus', [GameAccountController::class, 'destroyAccount']);
    Route::post('/akun/tambah-char', [GameAccountController::class, 'storeCharacter']);
    Route::post('/akun/char/{id}/update', [GameAccountController::class, 'updateCharacter']);
    Route::post('/akun/char/{id}/hapus', [GameAccountController::class, 'destroyCharacter']);
    Route::post('/akun/char/{id}/farm', [GameAccountController::class, 'farmDone']);
    Route::post('/akun/char-bulk/farm', [GameAccountController::class, 'farmDoneBulk']);
    Route::post('/akun/char/{id}/adjust-log', [GameAccountController::class, 'adjustCharLog']);
    Route::post('/akun/char/{id}/force-ready', [GameAccountController::class, 'forceReadyChar']);

    // Fitur Jadwal Farm & Panen Serentak
    Route::get('/jadwal', [GameAccountController::class, 'jadwal']);
    Route::get('/jadwal/wa-reminder', [GameAccountController::class, 'waReminder']);
    Route::get('/jadwal/wa-reminder/{kd}', [GameAccountController::class, 'waReminder']);
    Route::post('/jadwal/kd/{kd}/farm', [GameAccountController::class, 'farmDoneSuperBulk']);
    Route::post('/jadwal/kd/{kd}/adjust-log', [GameAccountController::class, 'adjustKdLog']);
    Route::post('/jadwal/kd/{kd}/set-cooldown', [GameAccountController::class, 'setKdCooldown']);
    Route::post('/jadwal/kd/{kd}/force-ready', [GameAccountController::class, 'forceReadyKd']);
    Route::post('/jadwal/kd/{kd}/toggle-lock', [GameAccountController::class, 'toggleLockKd']);
    Route::post('/jadwal/kd/{kd}/extend-cooldown', [GameAccountController::class, 'extendKdCooldown']);
    Route::post('/jadwal/kd/{kd}/toggle-pause-cd', [GameAccountController::class, 'togglePauseKdCd']);
    Route::post('/akun/char/{id}/extend-cooldown', [GameAccountController::class, 'extendCharCooldown']);

    // Fitur Bot WhatsApp Otomatis (Fonnte API Gateway)
    Route::get('/bot/settings', [BotNotificationController::class, 'getSettings']);
    Route::post('/bot/settings', [BotNotificationController::class, 'saveSettings']);
    Route::post('/bot/toggle-auto-notify', [BotNotificationController::class, 'toggleAutoNotify']);
    Route::post('/bot/test-connection', [BotNotificationController::class, 'testConnection']);
    Route::post('/bot/get-groups', [BotNotificationController::class, 'getGroups']);
    Route::post('/bot/test-send', [BotNotificationController::class, 'testSend']);
    Route::post('/bot/notify-kd/{kd}', [BotNotificationController::class, 'notifySingleKd']);
    Route::post('/bot/notify-all', [BotNotificationController::class, 'notifyAllKds']);
    Route::post('/bot/check-auto-notify', [BotNotificationController::class, 'checkAndAutoNotify']);
    Route::post('/bot/acknowledge-kd/{kd}', [BotNotificationController::class, 'acknowledgeKd']);
    Route::get('/bot/{any}', fn () => redirect('/jadwal'))->where('any', '.*');

    // Graceful Fallback: Mencegah error "405 Method Not Allowed" jika ada yang akses URL aksi via GET (misal refresh/back browser)
    Route::get('/stok/tambah', fn () => redirect('/stok'));
    Route::get('/stok/{id}/hapus', fn () => redirect('/stok'));
    Route::get('/stok/{id}/update', fn ($id) => redirect("/stok/{$id}/edit"));
    Route::get('/gaji/{any}', fn () => redirect('/stok'))->where('any', '.*');
    Route::get('/kalkulator/hitung', fn () => redirect('/kalkulator'));
    Route::get('/kalkulator/simpan', fn () => redirect('/kalkulator'));
    Route::get('/riwayat/{any}', fn () => redirect('/riwayat'))->where('any', '.*');
    Route::get('/akun/tambah', fn () => redirect('/akun'));
    Route::get('/akun/tambah-char', fn () => redirect('/akun'));
    Route::get('/akun/{any}', fn () => redirect('/akun'))->where('any', '.*');
    Route::get('/jadwal/{any}', fn () => redirect('/jadwal'))->where('any', '.*');
});

// Webhook Fonnte untuk menerima balasan chat WhatsApp dari member grup / user (tanpa CSRF & tanpa auth)
Route::match(['get', 'post'], '/api/fonnte/webhook', [BotNotificationController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/bot/webhook', [BotNotificationController::class, 'handleWebhook']);

// Trigger Cron Bot Pengingat / Spam (dipanggil GitHub Actions setiap 5 menit)
// Dilindungi BOT_CRON_SECRET agar tidak bisa di-spam orang lain
$handleBotCron = function (Request $request) {
    $secret = trim((string) config('services.bot.cron_secret', ''));
    $incoming = trim((string) ($request->bearerToken() ?: $request->input('secret', '')));

    if ($secret !== '' && ! hash_equals($secret, $incoming)) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    return app(BotNotificationController::class)->checkAndAutoNotify($request);
};
Route::match(['get', 'post'], '/api/bot/cron', $handleBotCron);
Route::match(['get', 'post'], '/api/bot/check-auto-notify', $handleBotCron);

// Serve satset.js directly with no-cache headers to bypass Vercel CDN static cache
Route::get('/js/satset-v2.js', function () {
    return response()->file(public_path('js/satset.js'), [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
});
Route::get('/js/satset.js', function () {
    return response()->file(public_path('js/satset.js'), [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
});

// Serve PWA assets directly with proper headers
Route::get('/manifest.json', function () {
    return response()->file(public_path('manifest.json'), [
        'Content-Type' => 'application/manifest+json; charset=utf-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
});
Route::get('/sw.js', function () {
    return response()->file(public_path('sw.js'), [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
});
Route::get('/icon-192.png', function () {
    return response()->file(public_path('icon-192.png'), [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});
Route::get('/icon-512.png', function () {
    return response()->file(public_path('icon-512.png'), [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});

Route::get('/api/internal/rok-summary', function (Illuminate\Http\Request $request, App\Services\OrderQueueService $queue) {
    $configured = trim((string) config('services.bot.cron_secret'));
    $provided = (string) $request->header('X-Bot-Secret', '');
    if ($configured === '' || $provided === '' || ! hash_equals($configured, $provided)) {
        return response()->json(['ok' => false, 'message' => 'Unauthorized'], 403);
    }

    $queueStats = $queue->syncPendingQueue();
    $pendingOrders = App\Models\Order::query()
        ->where('status', 'pending')
        ->orderBy('queue_priority')
        ->orderBy('id')
        ->limit(15)
        ->get(['id', 'buyer_name', 'kd_number', 'rss_type', 'amount_requested', 'amount_to_send', 'total_price', 'queue_status', 'allocated_by', 'stock_check_note'])
        ->toArray();

    $kingdoms = App\Models\Kingdom::query()
        ->orderBy('kd_number')
        ->get(['kd_number', 'food', 'wood', 'stone', 'gold', 'locked_by'])
        ->toArray();

    return response()->json([
        'ok' => true,
        'queue' => $queueStats,
        'pending_orders' => $pendingOrders,
        'chars_aktif' => App\Models\Character::where('status', 'aktif')->count(),
        'accounts_aman' => App\Models\GameAccount::where('status', 'aman')->count(),
        'kingdoms' => $kingdoms,
    ]);
});


Route::get('/api/health', function () {
    $dbOk = false;
    $dbErr = null;
    try {
        \Illuminate\Support\Facades\DB::select('SELECT 1');
        $dbOk = true;
    } catch (\Throwable $e) {
        $dbErr = $e->getMessage();
    }

    return response()->json([
        'ok' => $dbOk,
        'service' => 'rok-db',
        'app' => [
            'env' => config('app.env'),
            'timezone' => config('app.timezone'),
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
        ],
        'database' => [
            'connection' => config('database.default'),
            'connected' => $dbOk,
            'error' => $dbErr,
        ],
        'counts' => $dbOk ? [
            'kingdoms' => Kingdom::count(),
            'characters' => Character::count(),
        ] : null,
    ], $dbOk ? 200 : 503);
});


// --- ROIS ECOSYSTEM V3 MODULES (Help Center, Developer Portal, Operations Center) ---
Route::get('/help', fn () => view('v3.help'))->name('v3.help');
Route::get('/developer', fn () => view('v3.developer'))->name('v3.developer');
Route::get('/api/openapi.json', function () {
    if (! auth()->check()) {
        return response()->json(['error' => 'Unauthenticated'], 401);
    }
    if (! auth()->user()->isAdmin()) {
        return response()->json(['error' => 'Forbidden (Admin only)'], 403);
    }
    return response()->json([
        'openapi' => '3.0.3',
        'info' => [
            'title' => 'ROIS Ecosystem API',
            'version' => '3.0.0',
            'description' => 'Dokumentasi endpoint aktual rok-db, rois-os, dan 9Router gateway.',
        ],
        'paths' => [
            '/api/health' => ['get' => ['summary' => 'Health check database & service']],
            '/api/openapi.json' => ['get' => ['summary' => 'OpenAPI 3.0.3 specification']],
            '/operations/export/json' => ['get' => ['summary' => 'Data Portability JSON snapshot (auth required)']],
            '/admin/export' => ['get' => ['summary' => 'Admin CSV/Excel export (auth required)']],
        ],
    ]);
})->name('v3.openapi');

Route::middleware('auth')->group(function () {
    Route::get('/operations', function () {
        $readJson = function (string $file, array $default = []) {
            $path = storage_path('app/v3/' . $file);
            if (! file_exists($path)) return $default;
            $decoded = json_decode((string) file_get_contents($path), true);
            return is_array($decoded) ? $decoded : $default;
        };
        $perfLines = @file(storage_path('app/v3/perf_metrics.jsonl'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $latestPerf = $perfLines ? (json_decode((string) end($perfLines), true) ?: []) : [];
        return view('v3.operations', [
            'backup' => $readJson('backup_status.json'),
            'dq' => $readJson('data_quality_report.json'),
            'approvals' => $readJson('approvals.json'),
            'perf' => $latestPerf,
        ]);
    })->name('v3.operations');

    Route::post('/operations/approvals/{id}/{decision}', function (string $id, string $decision) {
        if (! in_array($decision, ['approve', 'reject'], true)) abort(400);
        $path = storage_path('app/v3/approvals.json');
        $items = file_exists($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $id && ($item['status'] ?? '') === 'pending') {
                $item['status'] = $decision === 'approve' ? 'approved' : 'rejected';
                $item['decided_at'] = date('c');
                $item['decided_by'] = auth()->user()->email ?? 'admin';
            }
        }
        file_put_contents($path, json_encode($items, JSON_PRETTY_PRINT));
        return redirect('/operations')->with('v3_msg', 'Keputusan approval berhasil dicatat.');
    })->name('v3.approval.decide');

    Route::get('/operations/export/json', function () {
        $payload = [
            'exported_at' => date('c'),
            'timezone' => config('app.timezone'),
            'kingdoms' => \Illuminate\Support\Facades\DB::table('kingdoms')->get(),
            'characters' => \Illuminate\Support\Facades\DB::table('characters')->get(),
            'orders' => \Illuminate\Support\Facades\DB::table('orders')->get(),
        ];
        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="rok-db-export-' . date('Ymd-His') . '.json"',
        ]);
    })->name('v3.export.json');
});

Route::middleware('auth')->get('/dashboard', fn () => view('dashboard'))->name('dashboard');


Route::middleware('auth')->get('/eco', function () {
    $readJson = function (string $file, array $default = []) {
        $path = storage_path('app/v3/' . $file);
        if (! file_exists($path)) return $default;
        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : $default;
    };

    $perfLines = @file(storage_path('app/v3/perf_metrics.jsonl'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $perf = $perfLines ? (json_decode((string) end($perfLines), true) ?: []) : [];
    $approvals = $readJson('approvals.json');
    $backup = $readJson('backup_status.json');
    $dq = $readJson('data_quality_report.json');
    $dqIssues = 0;
    foreach (($dq['findings'] ?? []) as $f) {
        if ((int) ($f['count'] ?? 0) > 0) $dqIssues++;
    }

    $nodeStats = ['nodes' => 0, 'snapshots' => 0, 'open_incidents' => 0, 'mem_percent' => null, 'disk_percent' => null];
    try {
        $nodeStats['nodes'] = \Illuminate\Support\Facades\DB::table('sys_nodes')->count();
        $nodeStats['snapshots'] = \Illuminate\Support\Facades\DB::table('sys_metric_snapshots')->count();
        $nodeStats['open_incidents'] = \Illuminate\Support\Facades\DB::table('sys_incidents')->whereNull('resolved_at')->count();
        $lastMem = \Illuminate\Support\Facades\DB::table('sys_metric_snapshots')->where('metric', 'mem_percent')->orderByDesc('id')->value('value');
        $lastDisk = \Illuminate\Support\Facades\DB::table('sys_metric_snapshots')->where('metric', 'disk_percent')->orderByDesc('id')->value('value');
        $nodeStats['mem_percent'] = $lastMem !== null ? round((float) $lastMem, 1) : null;
        $nodeStats['disk_percent'] = $lastDisk !== null ? round((float) $lastDisk, 1) : null;
    } catch (\Throwable) {}

    $rok = ['kingdoms' => 0, 'accounts' => 0, 'characters' => 0, 'pending_orders' => 0];
    try {
        $rok['kingdoms'] = \App\Models\Kingdom::count();
        $rok['accounts'] = \App\Models\GameAccount::count();
        $rok['characters'] = \App\Models\Character::count();
        $rok['pending_orders'] = \App\Models\Order::where('status', 'pending')->count();
    } catch (\Throwable) {}

    $ai = ['ok' => false, 'gemini_active' => 0, 'cooldowns' => 0];
    try {
        $ctx = stream_context_create(['http' => ['timeout' => 1.5]]);
        $raw = @file_get_contents('http://127.0.0.1:20129/recovery/status', false, $ctx);
        if ($raw) {
            $d = json_decode($raw, true);
            if (is_array($d)) {
                $ai['ok'] = true;
                $ai['cooldowns'] = count((array) ($d['cooldowns'] ?? []));
                foreach ((array) ($d['gemini_keys'] ?? []) as $gk) {
                    if (! empty($gk['isActive'])) $ai['gemini_active']++;
                }
            }
        }
    } catch (\Throwable) {}

    $roisOsOk = false;
    try {
        $ctx = stream_context_create(['http' => ['timeout' => 1.5]]);
        $raw = @file_get_contents('http://127.0.0.1:8082/api/health', false, $ctx);
        if ($raw) {
            $d = json_decode($raw, true);
            $roisOsOk = ! empty($d['ok']);
        }
    } catch (\Throwable) {}

    $pendingApprovals = count(array_filter($approvals, fn ($a) => ($a['status'] ?? '') === 'pending'));

    return view('v3.eco', [
        'perf' => $perf,
        'nodeStats' => $nodeStats,
        'rok' => $rok,
        'ai' => $ai,
        'roisOsOk' => $roisOsOk,
        'ops' => [
            'pending_approvals' => $pendingApprovals,
            'backup_ok' => (bool) ($backup['tar_integrity_ok'] ?? false),
            'dq_status' => $dqIssues === 0 ? 'healthy' : $dqIssues . ' temuan',
        ],
    ]);
})->name('v3.eco');

// RFC-001 Cryptographic SSO v1 Consumer (atomic anti-replay, mapped admin only)
Route::get('/auth/sso', [SsoController::class, 'consume'])->name('sso.consume');
