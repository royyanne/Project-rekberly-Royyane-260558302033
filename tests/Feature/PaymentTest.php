<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('buyer can simulate payment success, failed, and expired, and amount cannot be manipulated', function (): void {
    $buyer = User::factory()->buyer()->create();
    $tx = Transaction::factory()->create([
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 500000,
        'total_amount' => 500000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    // Failed simulation keeps WaitingPayment so buyer can retry
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $tx), ['scenario' => 'failed'])
        ->assertRedirect(route('buyer.transactions.show', $tx));

    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);
    expect($tx->payments()->where('status', PaymentStatus::Failed)->count())->toBe(1);

    // Success simulation with tampered amount in request still uses server total_amount (500000)
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $tx), [
            'scenario' => 'success',
            'amount' => 1,
            'status' => 'PAID',
        ])
        ->assertRedirect(route('buyer.transactions.show', $tx));

    $tx->refresh();
    expect($tx->status)->toBe(TransactionStatus::Paid);
    $paidPayment = $tx->payments()->where('status', PaymentStatus::Paid)->firstOrFail();
    expect((float) $paidPayment->amount)->toBe(500000.0);

    // Double payment is prevented
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $tx), ['scenario' => 'success'])
        ->assertForbidden();

    // Expired simulation
    $txExpired = Transaction::factory()->create([
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $txExpired), ['scenario' => 'expired'])
        ->assertRedirect(route('buyer.transactions.show', $txExpired));

    expect($txExpired->fresh()->status)->toBe(TransactionStatus::Expired);
});

test('webhook verifies signature, prevents duplicate event processing, and verifies amount', function (): void {
    $buyer = User::factory()->buyer()->create();
    $tx = Transaction::factory()->create([
        'buyer_id' => $buyer->id,
        'amount' => 250000,
        'total_amount' => 250000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-WH-001',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => 250000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    $payload = [
        'event_id' => 'evt_123456',
        'event_type' => 'payment.paid',
        'payment_reference' => 'PAY-WH-001',
        'transaction_code' => $tx->code,
        'amount' => 250000,
        'currency' => 'IDR',
        'status' => 'PAID',
    ];

    $raw = json_encode($payload);

    // Invalid signature rejected
    $this->postJson(route('webhooks.payment', 'sandbox'), $payload, [
        'X-Rekberly-Signature' => 'invalid-signature',
    ])->assertStatus(401);
    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    // Valid signature processed
    config(['rekberly.webhook_secret' => 'test-webhook-secret']);
    $validSig = hash_hmac('sha256', $raw, 'test-webhook-secret');

    $this->postJson(route('webhooks.payment', 'sandbox'), $payload, [
        'X-Rekberly-Signature' => $validSig,
    ])->assertOk();

    expect($tx->fresh()->status)->toBe(TransactionStatus::Paid);
    expect(PaymentWebhook::where('event_id', 'evt_123456')->count())->toBe(1);

    // Duplicate webhook is idempotent
    $this->postJson(route('webhooks.payment', 'sandbox'), $payload, [
        'X-Rekberly-Signature' => $validSig,
    ])->assertOk();

    expect(PaymentWebhook::where('event_id', 'evt_123456')->count())->toBe(1);
});

test('payment simulation is blocked in production environment', function (): void {
    $buyer = User::factory()->buyer()->create();
    $tx = Transaction::factory()->create([
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $originalEnv = app()->environment();
    app()->detectEnvironment(fn (): string => 'production');

    try {
        $this->actingAs($buyer)
            ->withSession(['_token' => 'test-csrf-token'])
            ->post(route('buyer.transactions.pay.simulate', $tx), [
                '_token' => 'test-csrf-token',
                'scenario' => 'success',
            ])
            ->assertForbidden();
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }
});
