<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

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

test('Performance & SEO: public pages include meta description, canonical URL, skip-link, JSON-LD, sitemap, and non-blocking font preload', function () {
    foreach (['home', 'about', 'faq', 'transaction-room.preview'] as $routeName) {
        $this->get(route($routeName))
            ->assertOk()
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('href="#main-content"', false)
            ->assertSee('rel="preload" as="style" href="https://fonts.googleapis.com/', false);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('application/ld+json', false);

    expect(file_exists(public_path('sitemap.xml')))->toBeTrue();
});

test('Security RBAC & QRIS Schema: User role/is_active are not mass-assignable, admin registration is blocked, and QRIS columns exist', function () {
    $model = new User;
    expect($model->isFillable('role'))->toBeFalse()
        ->and($model->isFillable('is_active'))->toBeFalse();

    $this->post(route('register.store'), [
        'name' => 'Attacker Admin',
        'email' => 'attacker-admin@example.com',
        'phone' => '081234567890',
        'role' => UserRole::Admin->value,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertSessionHasErrors('role');

    expect(User::query()->where('email', 'attacker-admin@example.com')->exists())->toBeFalse();

    foreach (['proof_path', 'sender_notes', 'uploaded_at', 'verified_by'] as $column) {
        expect(Schema::hasColumn('payments', $column))->toBeTrue("payments table should have {$column} column");
    }

    // Registration stores strictly hashed password (never plaintext)
    $this->post(route('register.store'), [
        'name' => 'Pembeli Hash Test',
        'email' => 'hash-check@example.com',
        'phone' => '081234567899',
        'role' => UserRole::Buyer->value,
        'password' => 'StrongPass123!',
        'password_confirmation' => 'StrongPass123!',
    ])->assertRedirect(route('buyer.dashboard'));

    $rawPassword = DB::table('users')
        ->where('email', 'hash-check@example.com')
        ->value('password');

    expect($rawPassword)->not->toBe('StrongPass123!')
        ->and(Hash::isHashed($rawPassword))->toBeTrue()
        ->and(Hash::check('StrongPass123!', $rawPassword))->toBeTrue();
});

test('Production hardening: root and public .htaccess deny composer/package/env files and app config disables debug in production', function () {
    $rootHtaccess = file_get_contents(base_path('.htaccess'));
    $publicHtaccess = file_get_contents(public_path('.htaccess'));
    $appConfig = file_get_contents(config_path('app.php'));

    expect($rootHtaccess)->not->toBeFalse()
        ->and($rootHtaccess)->toContain('composer')
        ->and($rootHtaccess)->toContain('Require all denied')
        ->and($rootHtaccess)->toContain('RewriteRule ^(app|bootstrap|config|database|resources|routes|storage|tests|vendor|\\.git|\\.github|\\.agents)(/|$) - [F,L,NC]')
        ->and($publicHtaccess)->toContain('composer')
        ->and($publicHtaccess)->toContain('Require all denied')
        ->and($appConfig)->toContain("env('APP_ENV', 'production') === 'production'");
});
