<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->alias([
            'role'              => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'        => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission'=> \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'portal.auth'       => \App\Http\Middleware\ClientPortalAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Funnel uncaught production exceptions through:
        //   1. The `critical` log channel (file + optional Slack via LOG_CRITICAL_SLACK_URL)
        //   2. Sentry, if `sentry/sentry-laravel` is installed and SENTRY_LARAVEL_DSN is set
        //
        // The Sentry call is wrapped in `class_exists()` so this file works whether or
        // not the SDK is installed. To enable: `composer require sentry/sentry-laravel`,
        // then set SENTRY_LARAVEL_DSN in .env.
        $exceptions->reportable(function (\Throwable $e) {
            if (! app()->environment('production')) return;

            try {
                Log::channel(config('logging.channels.critical') ? 'critical' : 'stack')
                    ->error($e->getMessage(), [
                        'class' => $e::class,
                        'file'  => $e->getFile() . ':' . $e->getLine(),
                        'trace' => collect(explode("\n", $e->getTraceAsString()))->take(15)->implode("\n"),
                    ]);
            } catch (\Throwable $loggingFailure) {
                // Never let the reporter itself crash the response.
            }

            if (class_exists(\Sentry\Laravel\Integration::class) && app()->bound('sentry')) {
                try {
                    \Sentry\Laravel\Integration::captureUnhandledException($e);
                } catch (\Throwable $sentryFailure) {
                    // Sentry must not crash the response either.
                }
            }
        });
    })->create();
