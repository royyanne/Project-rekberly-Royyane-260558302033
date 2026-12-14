<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventSensitiveCaching
{
    /**
     * Sensitive route prefixes that must never be cached publicly or in Service Worker caches.
     *
     * @var list<string>
     */
    private const SENSITIVE_PREFIXES = [
        'login',
        'register',
        'logout',
        'forgot-password',
        'reset-password',
        'dashboard',
        'buyer',
        'seller',
        'admin',
        'transactions',
        'disputes',
        'payouts',
        'payments',
        'profile',
        'notifications',
        'support',
        't/',
        'qris',
        'health',
        'sync',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->isSensitiveRequest($request)) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }

    private function isSensitiveRequest(Request $request): bool
    {
        if ($request->user() !== null) {
            return true;
        }

        $path = ltrim($request->path(), '/');

        foreach (self::SENSITIVE_PREFIXES as $prefix) {
            if ($path === rtrim($prefix, '/') || str_starts_with($path, rtrim($prefix, '/').'/')) {
                return true;
            }
        }

        return false;
    }
}
