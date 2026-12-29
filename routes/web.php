<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BotDiagnosticController;
use App\Http\Controllers\BotNotificationController;
use App\Http\Controllers\CalculatorController;
use App\Http\Controllers\GameAccountController;
use App\Http\Controllers\KingdomController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\SystemAssetController;
use App\Http\Controllers\V3PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SystemAssetController::class, 'rootRedirect']);
Route::get('/ping-version', [SystemAssetController::class, 'pingVersion']);

// Bot diagnostic API — Admin only
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/api/bot/debug', [BotDiagnosticController::class, 'debug']);
    Route::get('/api/bot/unmute-all-kds', [BotDiagnosticController::class, 'unmuteAllKds']);
});

// Panel Admin — Admin only (enforced in middleware AND controller)
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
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

// Halaman operasional joki (semua operator login)
Route::middleware('auth')->group(function () {
    Route::post('/operator/switch', [GameAccountController::class, 'setActiveWorker']);
    Route::post('/akun/set-worker', [GameAccountController::class, 'setActiveWorker']);

    Route::get('/stok', [KingdomController::class, 'index'])->name('home');
    Route::post('/stok/tambah', [KingdomController::class, 'store']);
    Route::get('/stok/{id}/edit', [KingdomController::class, 'edit']);
    Route::post('/stok/{id}/update', [KingdomController::class, 'update']);
    Route::post('/stok/{id}/hapus', [KingdomController::class, 'destroy']);

    Route::post('/gaji/simpan', [KingdomController::class, 'storeSalary']);
    Route::post('/gaji/{id}/update', [KingdomController::class, 'updateSalary']);
    Route::post('/gaji/{id}/hapus', [KingdomController::class, 'destroySalary']);

    Route::get('/kalkulator', [CalculatorController::class, 'index']);
    Route::post('/kalkulator/hitung', [CalculatorController::class, 'calculate']);
    Route::post('/kalkulator/simpan', [OrderController::class, 'store']);
    Route::get('/riwayat', [OrderController::class, 'index']);
    Route::post('/riwayat/{id}/selesai', [OrderController::class, 'complete']);
    Route::post('/riwayat/{id}/batal-lunas', [OrderController::class, 'revertComplete']);
    Route::post('/riwayat/{id}/hapus', [OrderController::class, 'destroy']);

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
    Route::get('/bot/{any}', [SystemAssetController::class, 'redirectJadwal'])->where('any', '.*');

    Route::get('/stok/tambah', [SystemAssetController::class, 'redirectStok']);
    Route::get('/stok/{id}/hapus', [SystemAssetController::class, 'redirectStok']);
    Route::get('/stok/{id}/update', [SystemAssetController::class, 'redirectStokEdit']);
    Route::get('/gaji/{any}', [SystemAssetController::class, 'redirectStok'])->where('any', '.*');
    Route::get('/kalkulator/hitung', [SystemAssetController::class, 'redirectKalkulator']);
    Route::get('/kalkulator/simpan', [SystemAssetController::class, 'redirectKalkulator']);
    Route::get('/riwayat/{any}', [SystemAssetController::class, 'redirectRiwayat'])->where('any', '.*');
    Route::get('/akun/tambah', [SystemAssetController::class, 'redirectAkun']);
    Route::get('/akun/tambah-char', [SystemAssetController::class, 'redirectAkun']);
    Route::get('/akun/{any}', [SystemAssetController::class, 'redirectAkun'])->where('any', '.*');
    Route::get('/jadwal/{any}', [SystemAssetController::class, 'redirectJadwal'])->where('any', '.*');

    Route::get('/help', [V3PortalController::class, 'help'])->name('v3.help');
    Route::get('/dashboard', [V3PortalController::class, 'dashboard'])->name('dashboard');
});

// Admin-only Monitoring, Eco Hub, Operations & Developer Portal (blocked from operators!)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/developer', [V3PortalController::class, 'developer'])->name('v3.developer');
    Route::get('/api/openapi.json', [V3PortalController::class, 'openapi'])->name('v3.openapi');
    Route::get('/operations', [V3PortalController::class, 'operations'])->name('v3.operations');
    Route::post('/operations/approvals/{id}/{decision}', [V3PortalController::class, 'decideApproval'])->name('v3.approval.decide');
    Route::get('/operations/export/json', [V3PortalController::class, 'exportJson'])->name('v3.export.json');
    Route::get('/eco', [V3PortalController::class, 'eco'])->name('v3.eco');
});

// Webhooks & Cron
Route::match(['get', 'post'], '/api/fonnte/webhook', [BotNotificationController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/bot/webhook', [BotNotificationController::class, 'handleWebhook']);
Route::match(['get', 'post'], '/api/bot/cron', [BotDiagnosticController::class, 'cron']);
Route::match(['get', 'post'], '/api/bot/check-auto-notify', [BotDiagnosticController::class, 'cron']);
Route::get('/api/internal/rok-summary', [BotDiagnosticController::class, 'internalSummary']);
Route::get('/api/health', [SystemAssetController::class, 'health']);

// Static/PWA assets
Route::get('/js/satset-v2.js', [SystemAssetController::class, 'satsetJs']);
Route::get('/js/satset.js', [SystemAssetController::class, 'satsetJs']);
Route::get('/manifest.json', [SystemAssetController::class, 'manifest']);
Route::get('/sw.js', [SystemAssetController::class, 'sw']);
Route::get('/icon-192.png', [SystemAssetController::class, 'icon192']);
Route::get('/icon-512.png', [SystemAssetController::class, 'icon512']);

// RFC-001 Cryptographic SSO v1 Consumer (mapped admin only)
Route::get('/auth/sso', [SsoController::class, 'consume'])->name('sso.consume');
