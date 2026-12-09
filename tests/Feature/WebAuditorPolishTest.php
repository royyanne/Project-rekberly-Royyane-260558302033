<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('UX-01: home page rating divs and QRIS SVG have valid role="img" for aria-label compliance', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('role="img" class="flex items-center gap-1 text-amber-400" aria-label="Rating 5 dari 5 bintang"', false)
        ->assertSee('role="img" viewBox="0 0 36 36"', false)
        ->assertDontSee('<div class="flex items-center gap-1 text-amber-400" aria-label=', false);
});

test('Broken image fix: /ruang-transaksi has no empty img src attributes', function () {
    $response = $this->get(route('transaction-room.preview'));

    $response->assertOk()
        ->assertDontSee('src=""', false)
        ->assertSee('id="attach-thumb" src="data:image/gif;base64,', false)
        ->assertSee('role="img" viewBox="0 0 36 36"', false);
});

test('UX-02: public pages use high-contrast dark HUD classes without low-contrast text-slate-500 or text-slate-600', function () {
    foreach (['home', 'about', 'how-it-works', 'faq', 'contact', 'terms', 'privacy', 'transaction-room.preview'] as $routeName) {
        $this->get(route($routeName))
            ->assertOk()
            ->assertDontSee('text-slate-600')
            ->assertDontSee('text-slate-500');
    }
});

test('SEC-01 & Auth Hardening: registration, password reset, webhook, and invitation routes enforce rate limiting', function () {
    foreach (['register.store', 'password.email', 'password.update', 'webhooks.payment', 'transactions.invitation'] as $routeName) {
        $route = Route::getRoutes()->getByName($routeName);
        expect($route)->not->toBeNull();

        $hasThrottle = collect($route->gatherMiddleware())
            ->contains(fn (string $mw): bool => str_starts_with($mw, 'throttle:'));

        expect($hasThrottle)->toBeTrue("Route {$routeName} should have throttle middleware");
    }
});

test('SEC-01: ForceHttps middleware redirects HTTP to HTTPS when enabled and passes through when secure or disabled', function () {
    config()->set('rekberly.security.force_https', false);
    $this->get('http://rekberly.test/')->assertOk();

    config()->set('rekberly.security.force_https', true);

    $this->get('http://rekberly.test/tentang')
        ->assertStatus(301)
        ->assertRedirect('https://rekberly.test/tentang');

    $this->get('https://rekberly.test/tentang')
        ->assertOk();
});

test('Performance & SEO: public pages include meta description, canonical URL, and non-blocking font preload', function () {
    foreach (['home', 'about', 'faq', 'transaction-room.preview'] as $routeName) {
        $this->get(route($routeName))
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('rel="preload" as="style" href="https://fonts.googleapis.com/', false);
    }
});
