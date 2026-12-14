<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (function_exists('header_remove') && ! headers_sent()) {
            header_remove('X-Powered-By');
        }

        $response->headers->remove('X-Powered-By');

        $baselineHeaders = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        foreach ($baselineHeaders as $header => $value) {
            if (! $response->headers->has($header)) {
                $response->headers->set($header, $value);
            }
        }

        $permissionsPolicy = config('rekberly.security.permissions_policy');

        if (is_string($permissionsPolicy) && $permissionsPolicy !== '' && ! $response->headers->has('Permissions-Policy')) {
            $response->headers->set('Permissions-Policy', $permissionsPolicy);
        }

        if (
            config('rekberly.security.hsts_enabled', true)
            && $request->isSecure()
            && ! $response->headers->has('Strict-Transport-Security')
        ) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (
            config('rekberly.security.csp_enabled', true)
            && ! $response->headers->has('Content-Security-Policy')
        ) {
            $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy($response));
        }

        return $response;
    }

    private function buildContentSecurityPolicy(Response $response): string
    {
        $isPdf = str_starts_with(strtolower((string) $response->headers->get('Content-Type', '')), 'application/pdf');
        $isViteHot = app()->isLocal() && file_exists(public_path('hot'));

        $scriptSources = [
            "'self'",
            "'unsafe-inline'",
            "'unsafe-eval'",
            'https://cdn.jsdelivr.net',
            'https://app.sandbox.midtrans.com',
            'https://app.midtrans.com',
        ];
        $styleSources = [
            "'self'",
            "'unsafe-inline'",
            'https://fonts.googleapis.com',
        ];
        $fontSources = [
            "'self'",
            'data:',
            'https://fonts.gstatic.com',
        ];
        $connectSources = [
            "'self'",
            'https://app.sandbox.midtrans.com',
            'https://app.midtrans.com',
            'https://api.sandbox.midtrans.com',
            'https://api.midtrans.com',
        ];

        if ($isViteHot) {
            $scriptSources[] = 'http://localhost:5173';
            $scriptSources[] = 'http://127.0.0.1:5173';
            $styleSources[] = 'http://localhost:5173';
            $styleSources[] = 'http://127.0.0.1:5173';
            $fontSources[] = 'http://localhost:5173';
            $fontSources[] = 'http://127.0.0.1:5173';
            $connectSources[] = 'http://localhost:5173';
            $connectSources[] = 'http://127.0.0.1:5173';
            $connectSources[] = 'ws://localhost:5173';
            $connectSources[] = 'ws://127.0.0.1:5173';
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            'object-src '.($isPdf ? "'self'" : "'none'"),
            'script-src '.implode(' ', $scriptSources),
            'style-src '.implode(' ', $styleSources),
            'font-src '.implode(' ', $fontSources),
            "img-src 'self' data: blob: https:",
            'connect-src '.implode(' ', $connectSources),
            "worker-src 'self'",
            "manifest-src 'self'",
            "frame-src 'self' https://app.sandbox.midtrans.com https://app.midtrans.com",
        ];

        return implode('; ', $directives);
    }
}
