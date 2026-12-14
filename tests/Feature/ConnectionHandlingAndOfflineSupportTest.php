<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('health ping returns ok json with no-store cache headers', function (): void {
    $response = $this->getJson(route('health.ping'));

    $response->assertOk()
        ->assertJsonStructure(['status', 'db', 'server_time', 'timestamp'])
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('db', 'ok');

    $cacheControl = strtolower((string) $response->headers->get('Cache-Control', ''));
    expect($cacheControl)->toContain('no-store');
    expect($cacheControl)->toContain('private');
});

test('offline and server error pages render cleanly without leaking transaction data', function (): void {
    $this->get(route('offline'))
        ->assertOk()
        ->assertSee('Koneksi Internet Terputus')
        ->assertSee('Proteksi Keamanan Transaksi Aktif');

    $this->get(route('server.error'))
        ->assertOk()
        ->assertSee('Server REKBERLY Sedang Tidak Dapat Diakses')
        ->assertSee('Status Transaksi Tidak Ditampilkan Tanpa Verifikasi');
});

test('pwa manifest and service worker exist with strict sensitive path exclusions', function (): void {
    $manifestPath = public_path('manifest.webmanifest');
    $swPath = public_path('sw.js');

    expect(file_exists($manifestPath))->toBeTrue();
    expect(file_exists($swPath))->toBeTrue();

    $manifest = json_decode((string) file_get_contents($manifestPath), true);
    expect($manifest)->toBeArray();
    expect($manifest['short_name'] ?? null)->toBe('REKBERLY');
    expect($manifest['start_url'] ?? null)->toBe('/');
    expect($manifest['display'] ?? null)->toBe('standalone');

    $swContent = (string) file_get_contents($swPath);
    expect($swContent)
        ->toContain("'/buyer'")
        ->toContain("'/seller'")
        ->toContain("'/admin'")
        ->toContain("'/transactions'")
        ->toContain("cacheControl.includes('no-store')")
        ->toContain("'/offline'")
        ->toContain("'/server-error'");
});

test('public and authenticated layouts include pwa manifest, connection manager, status indicators, and csp directives', function (): void {
    $publicResponse = $this->get(route('home'));
    $publicResponse->assertOk()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('connection-manager.js', false)
        ->assertSee('data-connection-indicator', false);

    $csp = (string) $publicResponse->headers->get('Content-Security-Policy', '');
    expect($csp)->toContain("worker-src 'self'");
    expect($csp)->toContain("manifest-src 'self'");

    $buyer = User::factory()->buyer()->create();
    $authResponse = $this->actingAs($buyer)->get(route('buyer.dashboard'));
    $authResponse->assertOk()
        ->assertSee('manifest.webmanifest', false)
        ->assertSee('connection-manager.js', false)
        ->assertSee('data-connection-indicator', false)
        ->assertSee('data-authenticated="true"', false);

    $authCacheControl = strtolower((string) $authResponse->headers->get('Cache-Control', ''));
    expect($authCacheControl)->toContain('no-store');
    expect($authCacheControl)->toContain('private');
});

test('idempotency middleware prevents duplicate transaction creation on repeated submissions', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create(['email' => 'idempotent-buyer@example.com']);

    $idempotencyKey = 'rkb-test-idempotency-key-12345678';
    $payload = [
        '_idempotency_key' => $idempotencyKey,
        'title' => 'Akun Game Valorant Immortal',
        'description' => 'Full akses email pertama dan bukti pembelian lengkap.',
        'amount' => 1500000,
        'buyer_name' => $buyer->name,
        'buyer_email' => $buyer->email,
        'buyer_phone' => '081234567890',
        'approval_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'payment_deadline' => now()->addDays(4)->format('Y-m-d H:i:s'),
        'terms' => 'Garansi anti hackback 7 hari',
    ];

    $first = $this->actingAs($seller)->post(route('seller.transactions.store'), $payload);
    $tx = Transaction::firstOrFail();
    $first->assertRedirect(route('seller.transactions.show', $tx));

    expect(Transaction::count())->toBe(1);

    // Repeating exact same request with same idempotency key must be blocked
    $duplicate = $this->actingAs($seller)->post(route('seller.transactions.store'), $payload);
    $duplicate->assertRedirect();
    $duplicate->assertSessionHas('warning');

    expect(Transaction::count())->toBe(1);
});

test('idempotency key is released on validation error so user can fix and retry', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create(['email' => 'retry-buyer@example.com']);
    $idempotencyKey = 'rkb-retry-after-validation-123456';

    // First attempt fails validation (missing required fields)
    $this->actingAs($seller)
        ->post(route('seller.transactions.store'), [
            '_idempotency_key' => $idempotencyKey,
            'title' => '',
        ])
        ->assertSessionHasErrors(['title']);

    expect(Transaction::count())->toBe(0);

    // Retrying with same key after fixing input succeeds
    $this->actingAs($seller)
        ->post(route('seller.transactions.store'), [
            '_idempotency_key' => $idempotencyKey,
            'title' => 'Jasa Desain UI/UX',
            'description' => 'Desain landing page responsif 5 section.',
            'amount' => 750000,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'buyer_phone' => '081234567890',
            'approval_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'payment_deadline' => now()->addDays(4)->format('Y-m-d H:i:s'),
        ])
        ->assertRedirect();

    expect(Transaction::count())->toBe(1);
});

test('authoritative transaction sync returns database state for buyer, seller, and admin and enforces authorization', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $otherBuyer = User::factory()->buyer()->create();
    $admin = User::factory()->admin()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-TEST-SYNC-001',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $tx->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
    ]);

    // Guest blocked
    $this->getJson(route('sync.transactions.show', $tx))->assertUnauthorized();

    // Unauthorized buyer blocked
    $this->actingAs($otherBuyer)
        ->getJson(route('sync.transactions.show', $tx))
        ->assertForbidden();

    // Buyer sees unverified payment accurately (is_payment_verified === false while VERIFYING)
    $this->actingAs($buyer)
        ->getJson(route('sync.transactions.show', $tx))
        ->assertOk()
        ->assertJsonPath('verified', true)
        ->assertJsonPath('transaction.status', TransactionStatus::WaitingPayment->value)
        ->assertJsonPath('transaction.payment_status', PaymentStatus::Verifying->value)
        ->assertJsonPath('transaction.is_payment_verified', false);

    // Server updates payment & transaction to PAID
    $tx->payments()->update(['status' => PaymentStatus::Paid]);
    $tx->update(['status' => TransactionStatus::Paid, 'paid_at' => now()]);

    // Seller & Admin immediately receive fresh authoritative PAID state
    $this->actingAs($seller)
        ->getJson(route('sync.transactions.show', $tx))
        ->assertOk()
        ->assertJsonPath('transaction.status', TransactionStatus::Paid->value)
        ->assertJsonPath('transaction.is_payment_verified', true);

    $this->actingAs($admin)
        ->getJson(route('sync.transactions.show', $tx))
        ->assertOk()
        ->assertJsonPath('transaction.status', TransactionStatus::Paid->value)
        ->assertJsonPath('transaction.is_payment_verified', true);

    // Batch sync respects tenant/role scoping
    $this->actingAs($otherBuyer)
        ->getJson(route('sync.transactions.batch', ['ids' => $tx->id]))
        ->assertOk()
        ->assertJsonCount(0, 'transactions');

    $this->actingAs($buyer)
        ->getJson(route('sync.transactions.batch', ['ids' => $tx->id]))
        ->assertOk()
        ->assertJsonCount(1, 'transactions')
        ->assertJsonPath('transactions.0.status', TransactionStatus::Paid->value);
});

test('buyer, seller, and admin transaction views render sync guard attributes', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $admin = User::factory()->admin()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $tx))
        ->assertOk()
        ->assertSee('data-sync-transaction-id="'.$tx->id.'"', false)
        ->assertSee('data-unverified-warning', false);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.pay', $tx))
        ->assertOk()
        ->assertSee('data-sync-transaction-id="'.$tx->id.'"', false)
        ->assertSee('data-unverified-warning', false);

    $this->actingAs($seller)
        ->get(route('seller.transactions.show', $tx))
        ->assertOk()
        ->assertSee('data-sync-transaction-id="'.$tx->id.'"', false)
        ->assertSee('data-unverified-warning', false);

    $this->actingAs($admin)
        ->get(route('admin.transactions.show', $tx))
        ->assertOk()
        ->assertSee('data-sync-transaction-id="'.$tx->id.'"', false)
        ->assertSee('data-unverified-warning', false);
});

test('health ping returns 503 degraded when database server is unavailable', function (): void {
    DB::shouldReceive('select')
        ->once()
        ->with('select 1')
        ->andThrow(new RuntimeException('Database connection refused'));

    $response = $this->getJson(route('health.ping'));

    $response->assertStatus(503)
        ->assertJsonPath('status', 'degraded')
        ->assertJsonPath('db', 'error');

    $cacheControl = strtolower((string) $response->headers->get('Cache-Control', ''));
    expect($cacheControl)->toContain('no-store');
});
