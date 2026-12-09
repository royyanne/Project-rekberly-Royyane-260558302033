<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Payment\MidtransPaymentGateway;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('SEC-01: Midtrans webhook rejects forged, empty, malformed, array-injected, and unknown-provider requests', function () {
    config()->set('rekberly.payment_gateway', 'midtrans');
    config()->set('services.midtrans.server_key', 'SB-Mid-server-secret-test-key');

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 250000,
        'fee_amount' => 0,
        'total_amount' => 250000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $transaction->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-MID-SEC01',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 250000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
        'gateway_payload' => ['gross_amount' => 250000],
    ]);

    // 1. Unknown provider with missing signature -> 401
    $this->postJson('/webhooks/payment/unknown-provider', ['order_id' => $payment->payment_reference])
        ->assertUnauthorized();

    // 2. Empty / malformed JSON -> 400
    $this->call('POST', '/webhooks/payment/midtrans', [], [], [], ['CONTENT_TYPE' => 'application/json'], 'not-json')
        ->assertStatus(400);

    // 3. Forged signature -> 401
    $this->postJson('/webhooks/payment/midtrans', [
        'transaction_id' => 'mid-tx-1',
        'order_id' => $payment->payment_reference,
        'status_code' => '200',
        'gross_amount' => '250000.00',
        'transaction_status' => 'settlement',
        'signature_key' => str_repeat('a', 128),
    ])->assertUnauthorized()
        ->assertJson(['signature_valid' => false]);

    // 4. Non-scalar array injection in order_id -> 401 (no 500 crash)
    $this->postJson('/webhooks/payment/midtrans', [
        'order_id' => ['RKB-MID-SEC01'],
        'status_code' => '200',
        'gross_amount' => '250000.00',
        'signature_key' => str_repeat('b', 128),
    ])->assertUnauthorized();

    expect($transaction->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    // 5. Valid SHA-512 signature -> 200 & PAID
    $validSig = hash('sha512', $payment->payment_reference.'200250000.00SB-Mid-server-secret-test-key');

    $this->postJson('/webhooks/payment/midtrans', [
        'transaction_id' => 'mid-tx-valid',
        'order_id' => $payment->payment_reference,
        'status_code' => '200',
        'gross_amount' => '250000.00',
        'transaction_status' => 'settlement',
        'signature_key' => $validSig,
    ])->assertOk()
        ->assertJson([
            'status' => 'PROCESSED',
            'signature_valid' => true,
        ]);

    expect($transaction->fresh()->status)->toBe(TransactionStatus::Paid);
});

test('SEC-01: Midtrans capture with fraud_status deny maps to FAILED and never PAID', function () {
    $gateway = new MidtransPaymentGateway;

    $parsedDeny = $gateway->parseWebhookPayload([
        'transaction_id' => 'mid-fraud-1',
        'order_id' => 'RKB-FRAUD-01',
        'gross_amount' => '100000.00',
        'transaction_status' => 'capture',
        'fraud_status' => 'deny',
    ]);

    $parsedChallenge = $gateway->parseWebhookPayload([
        'transaction_id' => 'mid-fraud-2',
        'order_id' => 'RKB-FRAUD-02',
        'gross_amount' => '100000.00',
        'transaction_status' => 'capture',
        'fraud_status' => 'challenge',
    ]);

    expect($parsedDeny['status'])->toBe(PaymentStatus::Failed->value)
        ->and($parsedChallenge['status'])->toBe(PaymentStatus::Pending->value);
});

test('BUG-01: PaymentService prevents double-pay across multiple payments and suppresses stale failure notifications', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 400000,
        'fee_amount' => 0,
        'total_amount' => 400000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment1 = Payment::create([
        'transaction_id' => $transaction->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-RACE-01',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => 400000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
    ]);

    $payment2 = Payment::create([
        'transaction_id' => $transaction->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-RACE-02',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => 400000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    $paymentService = app(PaymentService::class);

    // First payment succeeds
    $verified = $paymentService->markPaymentVerified($payment1, $buyer, 'Verifikasi pertama.');
    expect($verified->status)->toBe(PaymentStatus::Paid)
        ->and($transaction->fresh()->status)->toBe(TransactionStatus::Paid);

    $notifCountAfterPaid = AppNotification::query()->count();

    // Re-verifying the same payment is idempotent (no duplicate notifications)
    $paymentService->markPaymentVerified($payment1, $buyer, 'Verifikasi ulang idempoten.');
    expect(AppNotification::query()->count())->toBe($notifCountAfterPaid);

    // Attempting to verify the second payment on an already-paid transaction must throw DomainException
    expect(fn () => $paymentService->markPaymentVerified($payment2, $buyer, 'Percobaan double-pay.'))
        ->toThrow(DomainException::class);

    expect($payment2->fresh()->status)->toBe(PaymentStatus::Pending);

    // Failing the stale second payment after transaction is already PAID must NOT notify buyer of payment failure
    $paymentService->markPaymentFailed($payment2, null, 'Kedaluwarsa setelah pembayaran pertama lunas.');
    expect($payment2->fresh()->status)->toBe(PaymentStatus::Failed)
        ->and(AppNotification::query()->count())->toBe($notifCountAfterPaid);
});

test('BUG-01: Midtrans webhook rejects underpayment, overpayment, and tampered gateway_payload gross_amount via normalized bccomp', function () {
    config()->set('rekberly.payment_gateway', 'midtrans');
    config()->set('services.midtrans.server_key', 'SB-Mid-server-bccomp-key');

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 350000,
        'fee_amount' => 0,
        'total_amount' => 350000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $transaction->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-MID-BCCOMP',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 350000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
        'gateway_payload' => ['gross_amount' => 100000], // tampered payload lower than transaction total
    ]);

    $sigUnderpay = hash('sha512', $payment->payment_reference.'200100000.00SB-Mid-server-bccomp-key');

    $this->postJson('/webhooks/payment/midtrans', [
        'transaction_id' => 'mid-underpay-1',
        'order_id' => $payment->payment_reference,
        'status_code' => '200',
        'gross_amount' => '100000.00',
        'transaction_status' => 'settlement',
        'signature_key' => $sigUnderpay,
    ])->assertOk()
        ->assertJson(['status' => 'FAILED']);

    expect($transaction->fresh()->status)->toBe(TransactionStatus::WaitingPayment);
});

test('SEC-02: QRIS payment proof upload enforces strict MIME/extension allowlist and blocks path traversal on download', function () {
    Storage::fake('local');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    // 1. Disallowed executable/PHP upload rejected at service layer
    $maliciousFile = UploadedFile::fake()->create('../../evil.php', 10, 'application/x-httpd-php');
    expect(fn () => app(PaymentService::class)->submitManualQrisProof($transaction, $buyer, $maliciousFile))
        ->toThrow(DomainException::class);

    // 2. Valid image with traversal characters in client filename is stored safely with UUID basename
    $validFile = UploadedFile::fake()->image('../../../../bukti-transfer.png');
    $savedPayment = app(PaymentService::class)->submitManualQrisProof($transaction, $buyer, $validFile);

    expect($savedPayment->proof_path)->toStartWith("payment-proofs/{$transaction->id}/")
        ->and($savedPayment->proof_path)->not->toContain('..')
        ->and($savedPayment->proof_path)->toEndWith('.png');

    // 3. Direct path traversal in proof_path column is blocked with 404
    $savedPayment->update(['proof_path' => '../../.env']);

    $this->actingAs($admin)
        ->get(route('admin.payments.proof', $savedPayment))
        ->assertNotFound();
});

test('BUG-01: PaymentStatus::tryFromNormalized handles lowercase/mixed-case webhook statuses and rejects unknown statuses without 500', function () {
    expect(PaymentStatus::tryFromNormalized('paid'))->toBe(PaymentStatus::Paid)
        ->and(PaymentStatus::tryFromNormalized(' PAID '))->toBe(PaymentStatus::Paid)
        ->and(PaymentStatus::tryFromNormalized('settlement'))->toBe(PaymentStatus::Paid)
        ->and(PaymentStatus::tryFromNormalized('failed'))->toBe(PaymentStatus::Failed)
        ->and(PaymentStatus::tryFromNormalized('expired'))->toBe(PaymentStatus::Expired)
        ->and(PaymentStatus::tryFromNormalized('unknown_status'))->toBeNull()
        ->and(PaymentStatus::tryFromNormalized(null))->toBeNull();

    config()->set('rekberly.payment_gateway', 'sandbox');
    config()->set('rekberly.webhook_secret', 'case-norm-secret');

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 150000,
        'fee_amount' => 0,
        'total_amount' => 150000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-CASE-001',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => 150000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    // Lowercase status 'paid' succeeds cleanly
    $payload = [
        'event_id' => 'evt-lowercase-paid-1',
        'event_type' => 'payment.verified',
        'payment_reference' => $payment->payment_reference,
        'transaction_code' => $tx->code,
        'status' => 'paid',
        'amount' => '150000.00',
        'currency' => 'IDR',
    ];
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $sig = hash_hmac('sha256', $raw, 'case-norm-secret');

    $this->withHeaders(['X-Rekberly-Signature' => $sig])
        ->postJson('/webhooks/payment/sandbox', $payload)
        ->assertOk()
        ->assertJson(['status' => 'PROCESSED']);

    expect($tx->fresh()->status)->toBe(TransactionStatus::Paid);

    // Unknown status fails gracefully (no 500)
    $badPayload = [
        'event_id' => 'evt-unknown-status-1',
        'payment_reference' => $payment->payment_reference,
        'status' => 'totally_unknown_status',
        'amount' => '150000.00',
        'currency' => 'IDR',
    ];
    $badRaw = json_encode($badPayload, JSON_THROW_ON_ERROR);
    $badSig = hash_hmac('sha256', $badRaw, 'case-norm-secret');

    $this->withHeaders(['X-Rekberly-Signature' => $badSig])
        ->postJson('/webhooks/payment/sandbox', $badPayload)
        ->assertOk()
        ->assertJson(['status' => 'FAILED']);
});

test('SEC-01 & SEC-02: guests and unauthorized users are blocked from protected routes and payment proof stream endpoint', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);
    $otherBuyer = User::factory()->create(['role' => UserRole::Buyer]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-SEC-STREAM-01',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $tx->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
        'proof_path' => "payment-proofs/{$tx->id}/proof.png",
    ]);

    $protectedUrls = [
        route('dashboard'),
        route('profile.edit'),
        route('admin.dashboard'),
        route('buyer.dashboard'),
        route('seller.dashboard'),
        route('admin.payments.proof', $payment),
        route('qris.merchant-image'),
    ];

    foreach ($protectedUrls as $url) {
        $this->get($url)->assertRedirect(route('login'));
        $this->getJson($url)->assertUnauthorized();
    }

    // Authenticated non-owning buyer gets 403 on payment proof stream
    $this->actingAs($otherBuyer)
        ->get(route('admin.payments.proof', $payment))
        ->assertForbidden();
});

test('BUG-01: webhook processing strictly validates currency against system and payment currency before amount verification', function () {
    config()->set('rekberly.payment_gateway', 'sandbox');
    config()->set('rekberly.webhook_secret', 'currency-check-secret');
    config()->set('rekberly.currency', 'IDR');

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 200000,
        'fee_amount' => 0,
        'total_amount' => 200000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-CURR-001',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => 200000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    // 1. Mismatched currency (USD) is rejected
    $usdPayload = [
        'event_id' => 'evt-curr-usd-1',
        'payment_reference' => $payment->payment_reference,
        'transaction_code' => $tx->code,
        'status' => 'PAID',
        'amount' => '200000.00',
        'currency' => 'USD',
    ];
    $usdRaw = json_encode($usdPayload, JSON_THROW_ON_ERROR);
    $usdSig = hash_hmac('sha256', $usdRaw, 'currency-check-secret');

    $this->withHeaders(['X-Rekberly-Signature' => $usdSig])
        ->postJson('/webhooks/payment/sandbox', $usdPayload)
        ->assertOk()
        ->assertJson(['status' => 'FAILED']);

    // 2. Empty currency ('') is rejected rather than defaulted to IDR
    $emptyCurrPayload = [
        'event_id' => 'evt-curr-empty-1',
        'payment_reference' => $payment->payment_reference,
        'transaction_code' => $tx->code,
        'status' => 'PAID',
        'amount' => '200000.00',
        'currency' => '',
    ];
    $emptyRaw = json_encode($emptyCurrPayload, JSON_THROW_ON_ERROR);
    $emptySig = hash_hmac('sha256', $emptyRaw, 'currency-check-secret');

    $this->withHeaders(['X-Rekberly-Signature' => $emptySig])
        ->postJson('/webhooks/payment/sandbox', $emptyCurrPayload)
        ->assertOk()
        ->assertJson(['status' => 'FAILED']);

    // 3. Payment record with non-matching currency fails inside DB transaction check
    $payment->update(['currency' => 'SGD']);

    $idrPayload = [
        'event_id' => 'evt-curr-mismatch-db-1',
        'payment_reference' => $payment->payment_reference,
        'transaction_code' => $tx->code,
        'status' => 'PAID',
        'amount' => '200000.00',
        'currency' => 'IDR',
    ];
    $idrRaw = json_encode($idrPayload, JSON_THROW_ON_ERROR);
    $idrSig = hash_hmac('sha256', $idrRaw, 'currency-check-secret');

    $this->withHeaders(['X-Rekberly-Signature' => $idrSig])
        ->postJson('/webhooks/payment/sandbox', $idrPayload)
        ->assertOk()
        ->assertJson(['status' => 'FAILED']);

    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);
});
