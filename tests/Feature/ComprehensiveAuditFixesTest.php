<?php

use App\Enums\DisputeStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Models\AppNotification;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\PlatformSetting;
use App\Models\SupportMessage;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PayoutService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('admin user detail page escapes apostrophes and xss payloads in delete confirmation', function (): void {
    $admin = User::factory()->admin()->create();
    $targetUser = User::factory()->buyer()->create([
        'name' => "Ma'ruf'); alert(1); //",
    ]);

    $response = $this->actingAs($admin)->get(route('admin.users.show', $targetUser));

    $response->assertOk()
        ->assertSee('data-confirm-message="Yakin ingin menghapus akun Ma&#039;ruf&#039;); alert(1); //?"', false)
        ->assertSee('onsubmit="return confirm(this.dataset.confirmMessage)"', false)
        ->assertDontSee("onsubmit=\"return confirm('Yakin ingin menghapus akun Ma", false);
});

test('midtrans webhook accepts rounded integer gross_amount for decimal total and handles capture challenge then accept', function (): void {
    $serverKey = 'SB-Mid-server-decimal-key';

    config([
        'rekberly.payment_gateway' => 'midtrans',
        'services.midtrans.server_key' => $serverKey,
        'services.midtrans.client_key' => 'SB-Mid-client-decimal-key',
    ]);

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $txDecimal = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 12500.00,
        'fee_amount' => 125.00,
        'total_amount' => 12562.50,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $paymentDecimal = Payment::create([
        'transaction_id' => $txDecimal->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-PAY-DEC-01',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 12562.50,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
        'gateway_payload' => ['gross_amount' => 12563],
    ]);

    // Tampered amount rejected
    $tamperedSig = hash('sha512', 'RKB-PAY-DEC-01'.'200'.'12564.00'.$serverKey);
    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-dec-001',
        'order_id' => 'RKB-PAY-DEC-01',
        'status_code' => '200',
        'gross_amount' => '12564.00',
        'transaction_status' => 'settlement',
        'signature_key' => $tamperedSig,
    ])->assertOk()->assertJsonPath('status', 'FAILED');

    expect($txDecimal->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    // Valid rounded amount succeeds
    $validSig = hash('sha512', 'RKB-PAY-DEC-01'.'200'.'12563.00'.$serverKey);
    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-dec-002',
        'order_id' => 'RKB-PAY-DEC-01',
        'status_code' => '200',
        'gross_amount' => '12563.00',
        'transaction_status' => 'settlement',
        'signature_key' => $validSig,
    ])->assertOk()->assertJsonPath('status', 'PROCESSED');

    expect($txDecimal->fresh()->status)->toBe(TransactionStatus::Paid)
        ->and($paymentDecimal->fresh()->status)->toBe(PaymentStatus::Paid);

    // Capture challenge -> accept should not collide on event_id
    $txCapture = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 250000,
        'fee_amount' => 0,
        'total_amount' => 250000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Payment::create([
        'transaction_id' => $txCapture->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-PAY-CAP-01',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 250000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    $captureSig = hash('sha512', 'RKB-PAY-CAP-01'.'200'.'250000.00'.$serverKey);

    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-cap-001',
        'order_id' => 'RKB-PAY-CAP-01',
        'status_code' => '200',
        'gross_amount' => '250000.00',
        'transaction_status' => 'capture',
        'fraud_status' => 'challenge',
        'signature_key' => $captureSig,
    ])->assertOk()->assertJsonPath('status', 'PROCESSED');

    expect($txCapture->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-cap-001',
        'order_id' => 'RKB-PAY-CAP-01',
        'status_code' => '200',
        'gross_amount' => '250000.00',
        'transaction_status' => 'capture',
        'fraud_status' => 'accept',
        'signature_key' => $captureSig,
    ])->assertOk()->assertJsonPath('status', 'PROCESSED');

    expect($txCapture->fresh()->status)->toBe(TransactionStatus::Paid);
});

test('oversized webhook fields truncate safely and do not return 500', function (): void {
    config([
        'rekberly.payment_gateway' => 'sandbox',
        'rekberly.webhook_secret' => 'test-secret',
    ]);

    $oversized = str_repeat('X', 220);

    $response = $this->postJson(route('webhooks.payment', str_repeat('a', 90)), [
        'event_id' => $oversized,
        'event_type' => $oversized,
        'payment_reference' => $oversized,
        'transaction_code' => $oversized,
        'amount' => 10000,
        'currency' => 'IDR',
        'status' => 'PAID',
    ]);

    $response->assertStatus(401)
        ->assertJsonPath('status', 'FAILED');

    $stored = PaymentWebhook::latest('id')->firstOrFail();
    expect(mb_strlen($stored->provider))->toBeLessThanOrEqual(50)
        ->and(mb_strlen($stored->event_id))->toBeLessThanOrEqual(100)
        ->and(mb_strlen($stored->event_type))->toBeLessThanOrEqual(100)
        ->and(mb_strlen((string) $stored->payment_reference))->toBeLessThanOrEqual(64)
        ->and(mb_strlen((string) $stored->transaction_code))->toBeLessThanOrEqual(32);
});

test('overdue payment attempt persists expired transaction status instead of rolling back', function (): void {
    Storage::fake('local');

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $txProof = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->subMinute(),
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.upload-proof', $txProof), [
            'proof' => UploadedFile::fake()->image('late.jpg'),
        ])
        ->assertSessionHasErrors('proof');

    expect($txProof->fresh()->status)->toBe(TransactionStatus::Expired);

    $txSim = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->subMinute(),
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $txSim), [
            'scenario' => 'success',
        ])
        ->assertSessionHasErrors('payment');

    expect($txSim->fresh()->status)->toBe(TransactionStatus::Expired);
});

test('stale expire and failed webhooks do not overwrite paid payments or expire verifying qris transactions', function (): void {
    $serverKey = 'SB-Mid-server-stale-key';

    config([
        'rekberly.payment_gateway' => 'midtrans',
        'services.midtrans.server_key' => $serverKey,
    ]);

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    // Case 1: Already PAID payment cannot be overwritten by stale expire or deny webhook
    $txPaid = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 300000,
        'fee_amount' => 0,
        'total_amount' => 300000,
        'status' => TransactionStatus::Paid,
    ]);

    $paidPayment = Payment::create([
        'transaction_id' => $txPaid->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-PAID-STALE-01',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 300000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Paid,
    ]);

    $staleSig = hash('sha512', 'RKB-PAID-STALE-01'.'202'.'300000.00'.$serverKey);

    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-stale-exp-1',
        'order_id' => 'RKB-PAID-STALE-01',
        'status_code' => '202',
        'gross_amount' => '300000.00',
        'transaction_status' => 'expire',
        'signature_key' => $staleSig,
    ])->assertOk();

    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-stale-deny-1',
        'order_id' => 'RKB-PAID-STALE-01',
        'status_code' => '202',
        'gross_amount' => '300000.00',
        'transaction_status' => 'deny',
        'signature_key' => $staleSig,
    ])->assertOk();

    expect($paidPayment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($txPaid->fresh()->status)->toBe(TransactionStatus::Paid);

    // Case 2: Midtrans payment expires while Manual QRIS payment is VERIFYING
    $txHybrid = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 450000,
        'fee_amount' => 0,
        'total_amount' => 450000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $midtransAttempt = Payment::create([
        'transaction_id' => $txHybrid->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-HYB-MID-01',
        'gateway' => 'midtrans',
        'method' => 'midtrans_snap',
        'amount' => 450000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    Payment::create([
        'transaction_id' => $txHybrid->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-HYB-01',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => 450000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
        'proof_path' => 'payment-proofs/1/proof.jpg',
    ]);

    $hybSig = hash('sha512', 'RKB-HYB-MID-01'.'202'.'450000.00'.$serverKey);

    $this->postJson(route('webhooks.payment', 'midtrans'), [
        'transaction_id' => 'mid-hyb-exp-1',
        'order_id' => 'RKB-HYB-MID-01',
        'status_code' => '202',
        'gross_amount' => '450000.00',
        'transaction_status' => 'expire',
        'signature_key' => $hybSig,
    ])->assertOk();

    expect($midtransAttempt->fresh()->status)->toBe(PaymentStatus::Expired)
        ->and($txHybrid->fresh()->status)->toBe(TransactionStatus::WaitingPayment);
});

test('buyer cannot cancel seller opened dispute and cannot infinitely extend auto complete via dispute cancel loop', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $txSellerDispute = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Disputed,
    ]);

    $sellerDispute = Dispute::create([
        'transaction_id' => $txSellerDispute->id,
        'opened_by' => $seller->id,
        'category' => 'Alamat pembeli bermasalah',
        'description' => 'Kurir gagal kirim karena alamat tidak lengkap.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.disputes.cancel', $sellerDispute))
        ->assertForbidden();

    expect($sellerDispute->fresh()->status)->toBe(DisputeStatus::Open);

    // Buyer cancel loop test: only first cancel grants 24h grace if <24h remaining; second does not extend further
    $txLoop = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Disputed,
        'shipped_at' => now()->subHours(46),
        'auto_complete_at' => now()->addHours(2),
    ]);

    $txLoop->shipment()->create([
        'courier_name' => 'JNE',
        'tracking_number' => 'JNE-LOOP-1',
        'shipped_date' => now()->toDateString(),
        'recorded_by' => $seller->id,
    ]);

    $dispute1 = Dispute::create([
        'transaction_id' => $txLoop->id,
        'opened_by' => $buyer->id,
        'category' => 'Keterlambatan',
        'description' => 'Kendala pengiriman pertama.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.disputes.cancel', $dispute1))
        ->assertRedirect();

    $firstAutoComplete = $txLoop->fresh()->auto_complete_at;
    expect($firstAutoComplete)->not->toBeNull()
        ->and($firstAutoComplete->greaterThan(now()->addHours(23)))->toBeTrue();

    // Travel 10 hours forward, open second dispute and cancel -> deadline must NOT reset to +24h from now
    $this->travel(10)->hours();

    $this->actingAs($buyer)
        ->post(route('disputes.store', $txLoop), [
            'category' => 'Masalah lainnya',
            'description' => 'Kendala kedua dibuka sebelum batas selesai.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $dispute2 = Dispute::where('transaction_id', $txLoop->id)->latest('id')->firstOrFail();
    expect($dispute2->id)->not->toBe($dispute1->id);

    $this->actingAs($buyer)
        ->post(route('buyer.disputes.cancel', $dispute2))
        ->assertRedirect();

    expect($txLoop->fresh()->auto_complete_at->timestamp)->toBe($firstAutoComplete->timestamp);
});

test('buyer transaction status filter overrides tab conflict and returns matching results', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'code' => 'RKB-TAB-WAIT',
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'code' => 'RKB-TAB-COMP',
        'status' => TransactionStatus::Completed,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.index', [
            'tab' => 'waiting_payment',
            'status' => TransactionStatus::Completed->value,
        ]))
        ->assertOk()
        ->assertSee('RKB-TAB-COMP')
        ->assertDontSee('RKB-TAB-WAIT');
});

test('admin dispute detail renders messages, attachments, hides resolve form when resolved, and notification includes transaction_id', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $tx->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang kurang',
        'description' => 'Aksesoris tidak lengkap.',
        'status' => DisputeStatus::Open,
    ]);

    DisputeMessage::create([
        'dispute_id' => $dispute->id,
        'user_id' => $buyer->id,
        'message' => 'Berikut foto kelengkapan paket saat dibuka.',
        'attachment_path' => "dispute-evidence/{$dispute->id}/lampiran-test.jpg",
    ]);

    $this->actingAs($admin)
        ->get(route('admin.disputes.show', $dispute))
        ->assertOk()
        ->assertSee('Berikut foto kelengkapan paket saat dibuka.')
        ->assertSee(route('disputes.evidence', [$dispute, 'lampiran-test.jpg']))
        ->assertSee('Simpan Keputusan & Catat Audit Log', false);

    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedBuyer->value,
            'admin_notes' => 'Bukti jelas menunjukkan barang kurang.',
            'resolution_decision' => 'Disetujui refund penuh untuk pembeli.',
        ])
        ->assertRedirect();

    $notif = AppNotification::where('user_id', $buyer->id)
        ->where('type', 'dispute_resolved')
        ->firstOrFail();

    expect($notif->data['transaction_id'] ?? null)->toBe($tx->id);

    $this->actingAs($admin)
        ->get(route('admin.disputes.show', $dispute))
        ->assertOk()
        ->assertSee('Keputusan Final:')
        ->assertDontSee('Simpan Keputusan & Catat Audit Log', false);
});

test('admin cannot cancel waiting payment transaction with verifying proof and csv export sanitizes formulas', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create(['name' => '+SellerFormula']);
    $buyer = User::factory()->buyer()->create(['name' => '@BuyerFormula']);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'title' => '=CMD("calc")',
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-BLOCK-CANCEL',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $tx->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
        'proof_path' => 'payment-proofs/1/qris.jpg',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.transactions.cancel', $tx), [
            'reason' => 'Coba batalkan saat ada bukti QRIS verifying',
        ])
        ->assertSessionHasErrors('status');

    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    $exportResponse = $this->actingAs($admin)->get(route('admin.transactions.export'));
    $exportResponse->assertOk();
    $csv = $exportResponse->streamedContent();

    expect($csv)->toContain("'=CMD")
        ->and($csv)->toContain("'+SellerFormula")
        ->and($csv)->toContain("'@BuyerFormula");
});

test('admin platform settings index initializes default_fee_percentage and allows updating it', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('default_fee_percentage');

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'settings' => [
                'default_fee_percentage' => '2.5',
                'auto_complete_hours' => '72',
            ],
            'reason' => 'Menyesuaikan tarif layanan platform.',
        ])
        ->assertRedirect();

    expect(PlatformSetting::getValue('default_fee_percentage'))->toBe('2.5')
        ->and(PlatformSetting::getValue('auto_complete_hours'))->toBe('72');
});

test('payout service notifies seller to seller.payouts.index and rejects processing payout without bank account', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Completed,
    ]);

    $payoutService = app(PayoutService::class);
    $payout = $payoutService->createForTransaction($tx, PayoutType::Payout);

    $notif = AppNotification::where('user_id', $seller->id)
        ->where('type', 'payout_waiting_bank_account')
        ->firstOrFail();

    expect($notif->action_url)->toBe(route('seller.payouts.index'));

    // Force status to Pending with null bank_account_id to test safety guard
    $payout->update(['status' => PayoutStatus::Pending]);

    expect(fn () => $payoutService->markAsProcessed(
        $payout,
        $admin,
        'TRF-NO-BANK',
        null,
        UploadedFile::fake()->image('proof.jpg'),
    ))->toThrow(DomainException::class);
});

test('double confirm receipt and double seller review do not throw 500 errors', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Shipped,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.confirm', $tx))
        ->assertRedirect(route('buyer.transactions.show', $tx));

    expect($tx->fresh()->status)->toBe(TransactionStatus::Completed);

    // Second confirmation attempt is forbidden by policy (403) without 500
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.confirm', $tx))
        ->assertForbidden();

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.reviews.store', $tx), [
            'rating' => 5,
            'comment' => 'Mantap dan cepat.',
        ])
        ->assertRedirect();

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.reviews.store', $tx), [
            'rating' => 4,
            'comment' => 'Kirim kedua kali.',
        ])
        ->assertSessionHasErrors('rating');
});

test('dispute message accepts webp attachment and reminders skip transactions with verifying payment', function (): void {
    Storage::fake('local');

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $txDispute = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $txDispute->id,
        'opened_by' => $buyer->id,
        'category' => 'Cacat fisik',
        'description' => 'Ada goresan.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($buyer)
        ->post(route('disputes.messages.store', $dispute), [
            'message' => 'Lampiran format webp.',
            'attachment' => UploadedFile::fake()->image('foto.webp'),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $txVerifying = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->addMinutes(45),
        'payment_reminder_sent_at' => null,
    ]);

    Payment::create([
        'transaction_id' => $txVerifying->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-REM-SKIP',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $txVerifying->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
        'proof_path' => 'payment-proofs/1/qris.jpg',
    ]);

    $this->artisan('transactions:send-reminders')->assertExitCode(0);

    expect($txVerifying->fresh()->payment_reminder_sent_at)->toBeNull();
});

test('admin dashboard monthly trend produces six distinct months on march 31', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 3, 31, 10, 0, 0));

    try {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();

        $monthlyTrend = $response->viewData('monthlyTrend');
        $labels = $monthlyTrend->pluck('label')->all();

        expect($labels)->toHaveCount(6)
            ->and(array_unique($labels))->toHaveCount(6);
    } finally {
        Carbon::setTestNow();
    }
});

test('unapproved email matched buyer does not see chat form and soft deleted user support badge is excluded', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create(['email' => 'invited.only@example.com']);
    $deletedBuyer = User::factory()->buyer()->create();

    SupportMessage::create([
        'user_id' => $deletedBuyer->id,
        'sender_id' => $deletedBuyer->id,
        'message' => 'Pesan sebelum dihapus.',
        'is_read_by_admin' => false,
        'is_read_by_user' => true,
    ]);
    $deletedBuyer->delete();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => null,
        'buyer_email' => 'invited.only@example.com',
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $tx))
        ->assertOk()
        ->assertSee('Setujui undangan transaksi terlebih dahulu untuk mengirim pesan.')
        ->assertDontSee(route('transactions.messages.store', $tx));

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Chat Pengguna (0)');
});

test('pay page hides midtrans snap while manual qris is verifying and receipt stamp matches transaction status', function (): void {
    Http::fake();
    config([
        'rekberly.payment_gateway' => 'midtrans',
        'services.midtrans.server_key' => 'SB-Mid-server-test-key',
        'services.midtrans.client_key' => 'SB-Mid-client-test-key',
    ]);

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $txPay = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 100000,
        'fee_amount' => 2000,
        'total_amount' => 101000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Payment::create([
        'transaction_id' => $txPay->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-HOLD-SNAP',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => 101000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
        'proof_path' => 'payment-proofs/1/qris.jpg',
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.pay', $txPay))
        ->assertOk()
        ->assertSee('Biaya Platform (Bagian Pembeli)')
        ->assertSee('Rp 1.000')
        ->assertDontSee('Bayar Sekarang (QRIS / Virtual Account)');

    Http::assertNothingSent();

    $txCancelled = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Cancelled,
    ]);

    $this->actingAs($buyer)
        ->get(route('transactions.receipt', $txCancelled))
        ->assertOk()
        ->assertSee('TIDAK AKTIF / DIBATALKAN')
        ->assertDontSee('TERVERIFIKASI REKBERLY');

    $txUnpaid = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->get(route('transactions.receipt', $txUnpaid))
        ->assertOk()
        ->assertSee('MENUNGGU PEMBAYARAN')
        ->assertDontSee('TERVERIFIKASI REKBERLY');
});
