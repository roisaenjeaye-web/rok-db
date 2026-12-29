<?php

use App\Http\Controllers\General\GeneralRedirectController;
use App\Http\Controllers\General\SummaryController;
use App\Livewire\General\GeneralDashboard;
use Illuminate\Support\Facades\Route;

/*
| Halaman modul General (prefix dari config general.route_prefix, default /general).
| Middleware 'web' sudah dipasang oleh GeneralServiceProvider.
*/
Route::middleware(['auth', 'general.owner'])->group(function () {
    Route::get('/', [GeneralRedirectController::class, 'toCommandVps'])->name('general.dashboard');
    Route::get('/summary', [SummaryController::class, 'index'])->name('general.summary');
});
