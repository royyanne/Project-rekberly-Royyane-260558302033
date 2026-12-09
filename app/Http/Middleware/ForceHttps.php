<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    /**
     * Redirect insecure HTTP requests to HTTPS when force_https is enabled.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('rekberly.security.force_https', false) || $request->isSecure()) {
            return $next($request);
        }

        $status = $request->isMethodSafe() ? 301 : 308;

        return redirect()->secure($request->getRequestUri(), $status);
    }
}
