<?php

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\AppNotification;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payment\MidtransPaymentGateway;
use App\Services\Payment\SandboxPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('payment gateway interface binds dynamically based on config', function (): void {
    config(['rekberly.payment_gateway' => 'sandbox']);
    expect(app(PaymentGatewayInterface::class))->toBeInstanceOf(SandboxPaymentGateway::class);

    config(['rekberly.payment_gateway' => 'midtrans']);
    expect(app(PaymentGatewayInterface::class))->toBeInstanceOf(MidtransPaymentGateway::class);
});

test('buyer payment page creates midtrans snap token with server-locked total amount', function (): void {
    config([
        'rekberly.payment_gateway' => 'midtrans',
        'services.midtrans.server_key' => 'SB-Mid-server-test-key',
        'services.midtrans.client_key' => 'SB-Mid-client-test-key',
        'services.midtrans.is_production' => false,
    ]);

    Http::fake([
        'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-token-12345',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-12345',
        ], 201),
    ]);

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 1000000,
        'fee_amount' => 15000,
        'total_amount' => 1015000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.pay', $tx))
        ->assertOk()
        ->assertSee('Bayar Sekarang (QRIS / Virtual Account)')
        ->assertSee('snap-token-12345')
        ->assertSee('SB-Mid-client-test-key');

    Http::assertSent(function (HttpClientRequest $request): bool {
        $data = $request->data();

        return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && ($data['transaction_details']['gross_amount'] ?? null) === 1015000;
    });

    $payment = Payment::where('transaction_id', $tx->id)->firstOrFail();
    expect($payment->gateway)->toBe('midtrans');
    expect($payment->status)->toBe(PaymentStatus::Pending);
    expect($payment->gateway_payload['snap_token'])->toBe('snap-token-12345');
    expect($payment->gateway_payload['redirect_url'])->toBe('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-12345');
});

test('midtrans webhook verifies sha512 signature, maps statuses, and handles idempotency', function (): void {
    $serverKey = 'SB-Mid-server-test-key';

    config([
        'rekberly.payment_gateway' => 'midtrans',
        'services.midtrans.server_key' => $serverKey,
        'services.midtrans.client_key' => 'SB-Mid-client-test-key',
    ]);

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 500000,
        'fee_amount' => 0,
        'total_amount' => 500000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-PAY-MID-001',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 500000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    // 1. Invalid signature rejected
    $invalidPayload = [
        'transaction_id' => 'mid-tx-001',
        'order_id' => 'RKB-PAY-MID-001',
        'status_code' => '200',
        'gross_amount' => '500000.00',
        'transaction_status' => 'settlement',
        'signature_key' => 'invalid-sha512',
    ];

    $this->postJson(route('webhooks.payment', 'midtrans'), $invalidPayload)
        ->assertStatus(401);

    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    // 2. Valid SHA-512 signature -> PAID
    $validSig = hash('sha512', 'RKB-PAY-MID-001'.'200'.'500000.00'.$serverKey);
    $validPayload = array_merge($invalidPayload, ['signature_key' => $validSig]);

    $this->postJson(route('webhooks.payment', 'midtrans'), $validPayload)
        ->assertOk();

    expect($tx->fresh()->status)->toBe(TransactionStatus::Paid);
    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
    expect(AppNotification::where('user_id', $seller->id)->where('type', 'payment_paid')->exists())->toBeTrue();
    expect(AppNotification::where('user_id', $buyer->id)->where('type', 'payment_paid')->exists())->toBeTrue();

    // 3. Idempotent duplicate webhook
    $this->postJson(route('webhooks.payment', 'midtrans'), $validPayload)
        ->assertOk();

    expect(PaymentWebhook::where('provider', 'midtrans')->where('signature_valid', true)->count())->toBe(1);

    // 4. Expire status mapping
    $txExpire = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 300000,
        'fee_amount' => 0,
        'total_amount' => 300000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Payment::create([
        'transaction_id' => $txExpire->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-PAY-MID-002',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 300000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    $expireSig = hash('sha512', 'RKB-PAY-MID-002'.'202'.'300000.00'.$serverKey);

    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-tx-002',
        'order_id' => 'RKB-PAY-MID-002',
        'status_code' => '202',
        'gross_amount' => '300000.00',
        'transaction_status' => 'expire',
        'signature_key' => $expireSig,
    ])->assertOk();

    expect($txExpire->fresh()->status)->toBe(TransactionStatus::Expired);
});
