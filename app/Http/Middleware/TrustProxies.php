<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;

class TrustProxies extends Middleware
{
    /**
     * Resolve trusted proxies from cached configuration rather than calling env() in bootstrap.
     *
     * @return array<int, string>|string|null
     */
    protected function proxies(): array|string|null
    {
        $configured = config('rekberly.security.trusted_proxies');

        if (is_array($configured)) {
            $filtered = array_values(array_filter(array_map('trim', $configured)));

            return $filtered !== [] ? $filtered : null;
        }

        if (! is_string($configured)) {
            return null;
        }

        $trimmed = trim($configured);

        if ($trimmed === '') {
            return null;
        }

        if ($trimmed === '*' || $trimmed === '**') {
            return $trimmed;
        }

        $proxies = array_values(array_filter(array_map('trim', explode(',', $trimmed))));

        return $proxies !== [] ? $proxies : null;
    }
}
