<?php

use App\Http\Controllers\General\IngestController;
use App\Http\Controllers\General\SummaryController;
use Illuminate\Support\Facades\Route;

/*
| API modul General (prefix dari config general.api_prefix, default api/general).
| Semua endpoint butuh header X-General-Token.
*/
Route::middleware(['general.token', 'throttle:240,1'])->group(function () {
    Route::post('/ingest/metrics', [IngestController::class, 'metrics'])->name('general.api.ingest.metrics');
    Route::post('/ingest/ai', [IngestController::class, 'ai'])->name('general.api.ingest.ai');
    Route::post('/ingest/cron', [IngestController::class, 'cron'])->name('general.api.ingest.cron');
    Route::post('/ingest/audit', [IngestController::class, 'audit'])->name('general.api.ingest.audit');

    Route::get('/summary', [SummaryController::class, 'index'])->name('general.api.summary');
    Route::get('/summary/widget', [SummaryController::class, 'widget'])->name('general.api.summary.widget');
    Route::get('/health', [IngestController::class, 'health'])->name('general.api.health');
});
