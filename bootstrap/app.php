<?php

use App\Http\Middleware\DoNotCacheResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\ResponseCache\Middlewares\CacheResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Apply response cache to web routes (CacheProfile excludes /api/*)
        $middleware->web(append: [
            CacheResponse::class,
        ]);

        // Explicitly prevent caching on API routes
        $middleware->api(append: [
            DoNotCacheResponse::class,
        ]);

        // Register middleware aliases
        $middleware->alias([
            'doNotCacheResponse' => DoNotCacheResponse::class,
            'cacheResponse' => CacheResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
