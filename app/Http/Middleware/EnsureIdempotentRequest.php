<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureIdempotentRequest
{
    private const PROCESSING_TTL_SECONDS = 30;

    private const COMPLETED_TTL_SECONDS = 300;

    /**
     * Protect mutating transaction endpoints against duplicate submissions.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $rawKey = $request->header('X-Idempotency-Key') ?: $request->input('_idempotency_key');
        $key = is_string($rawKey) ? trim($rawKey) : '';

        if ($key === '' || preg_match('/^[A-Za-z0-9\-_]{8,128}$/', $key) !== 1) {
            return $next($request);
        }

        $actorScope = $request->user()?->getAuthIdentifier() ?? $request->ip();
        $routeScope = $request->route()?->getName() ?: $request->path();
        $fingerprint = hash('sha256', "{$actorScope}|{$request->method()}|{$routeScope}|{$key}");

        $processingKey = "idempotency:processing:{$fingerprint}";
        $completedKey = "idempotency:completed:{$fingerprint}";

        if (Cache::has($completedKey) || ! Cache::add($processingKey, '1', self::PROCESSING_TTL_SECONDS)) {
            return $this->duplicateResponse($request);
        }

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            Cache::forget($processingKey);

            throw $exception;
        }

        $statusCode = $response->getStatusCode();

        // Release lock on validation errors (422) or server errors (5xx) so user can legitimately retry
        if ($statusCode === 422 || $statusCode >= 500) {
            Cache::forget($processingKey);

            return $response;
        }

        // Also release if Laravel redirected back with validation errors in session
        if ($response->isRedirection() && $request->hasSession() && $request->session()->has('errors')) {
            Cache::forget($processingKey);

            return $response;
        }

        Cache::put($completedKey, '1', self::COMPLETED_TTL_SECONDS);
        Cache::forget($processingKey);

        return $response;
    }

    private function duplicateResponse(Request $request): Response
    {
        $message = 'Permintaan transaksi yang sama sudah diproses sebelumnya. Menampilkan status terbaru dari server.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'duplicate' => true,
            ], 409, [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            ]);
        }

        return redirect()->back(fallback: route('dashboard'))
            ->with('warning', $message);
    }
}
