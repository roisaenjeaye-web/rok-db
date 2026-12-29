<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'bot/webhook',
            'bot/acknowledge-kd/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

if (isset($_ENV['VERCEL']) || getenv('VERCEL') || isset($_SERVER['VERCEL'])) {
    $storagePath = '/tmp/storage';
    if (! is_dir($storagePath)) {
        @mkdir($storagePath, 0777, true);
        @mkdir($storagePath.'/framework/views', 0777, true);
        @mkdir($storagePath.'/framework/cache', 0777, true);
        @mkdir($storagePath.'/framework/cache/data', 0777, true);
        @mkdir($storagePath.'/framework/sessions', 0777, true);
        @mkdir($storagePath.'/logs', 0777, true);
        @mkdir($storagePath.'/app', 0777, true);
        @mkdir($storagePath.'/app/public', 0777, true);
    }
    $app->useStoragePath($storagePath);
}

return $app;
