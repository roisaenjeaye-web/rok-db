<?php

namespace App\Providers;

use App\Console\Commands\GeneralIntegrateCommand;
use App\Console\Commands\GeneralNotifyTestCommand;
use App\Console\Commands\GeneralPruneCommand;
use App\Console\Commands\GeneralStatusCommand;
use App\Console\Commands\GeneralWatchdogCommand;
use App\Http\Middleware\EnsureGeneralOwner;
use App\Http\Middleware\EnsureGeneralToken;
use App\Services\General\CoachContextInjector;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Mendaftarkan seluruh modul General tanpa menyentuh routes/web.php atau bootstrap/app.php
 * (hanya butuh 1 baris di bootstrap/providers.php).
 */
class GeneralServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        /* config/general.php sudah auto-load; merge untuk kasus package-style. */
        $this->mergeConfigFrom(base_path('config/general.php'), 'general');

        $this->app->singleton(\App\Services\General\NotifyService::class);
        $this->app->singleton(\App\Services\General\IncidentService::class);
        $this->app->singleton(\App\Services\General\PruneService::class);
        $this->app->singleton(\App\Services\General\IngestService::class);
        $this->app->singleton(\App\Services\General\SummaryService::class);
        $this->app->singleton(\App\Services\General\LocalContextProvider::class);
        $this->app->singleton(\App\Services\General\CoachContextInjector::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                GeneralPruneCommand::class,
                GeneralWatchdogCommand::class,
                GeneralStatusCommand::class,
                GeneralNotifyTestCommand::class,
                GeneralIntegrateCommand::class,
            ]);
        }
    }

    public function boot(): void
    {
        if (! config('general.enabled', true)) {
            return;
        }

        $router = $this->app['router'];
        $router->aliasMiddleware('general.token', EnsureGeneralToken::class);
        $router->aliasMiddleware('general.owner', EnsureGeneralOwner::class);

        /* Komponen Blade siap pakai di layout rois-os: <x-general-widget />, <x-general-badge />. */
        Blade::component('general-widget', \App\View\Components\GeneralWidget::class);
        Blade::component('general-badge', \App\View\Components\GeneralBadge::class);

        /* API: stateless, tanpa CSRF/session. */
        Route::middleware('api')
            ->prefix(trim((string) config('general.api_prefix', 'api/general'), '/'))
            ->group(base_path('routes/general-api.php'));

        /* Web: session + auth + owner. */
        Route::middleware('web')
            ->prefix(trim((string) config('general.route_prefix', 'general'), '/'))
            ->group(base_path('routes/general-web.php'));

        /* Konteks lokal untuk AI Coach — tanpa panggilan LLM tambahan. */
        if (config('general.coach.inject', true)) {
            try {
                $this->app->make(CoachContextInjector::class)->register();
            } catch (\Throwable $e) {
                /* Jangan pernah menggagalkan boot aplikasi karena modul opsional. */
                logger()->warning('General: coach injector gagal didaftarkan', ['error' => $e->getMessage()]);
            }
        }

        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);

            /* Prune ringan tiap jam (batch kecil, aman TiDB). */
            $schedule->command('general:prune')
                ->hourlyAt(15)
                ->withoutOverlapping()
                ->onOneServer();

            /* Deteksi node mati / insiden otomatis. */
            $schedule->command('general:watchdog')
                ->everyFiveMinutes()
                ->withoutOverlapping();
        });
    }
}
