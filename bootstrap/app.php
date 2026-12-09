<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxiesEnv = trim((string) env('REKBERLY_TRUSTED_PROXIES', ''));

        if ($trustedProxiesEnv !== '') {
            $trustedProxies = $trustedProxiesEnv === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxiesEnv))));

            $middleware->trustProxies(at: $trustedProxies);
        }

        $middleware->append(ForceHttps::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureUserRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/payment/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
