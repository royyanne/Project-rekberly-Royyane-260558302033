<?php

use App\Enums\DisputeStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Models\AdminLog;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Payout;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\TransactionMessage;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('auto complete command respects auto_complete_at override after dispute cancellation', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    PlatformSetting::updateOrCreate(
        ['key' => 'auto_complete_hours'],
        ['value' => '48', 'type' => 'integer'],
    );

    $txWithFutureDeadline = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHours(60),
        'auto_complete_at' => now()->addHours(12),
    ]);

    $txWithPassedDeadline = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHours(30),
        'auto_complete_at' => now()->subMinute(),
    ]);

    $this->artisan('transactions:auto-complete')->assertExitCode(0);

    expect($txWithFutureDeadline->fresh()->status)->toBe(TransactionStatus::Shipped)
        ->and($txWithPassedDeadline->fresh()->status)->toBe(TransactionStatus::Completed);
});

test('soft deleted user does not crash csv export or chat and pending payouts block deletion', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create(['name' => 'Seller Terhapus']);
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-SOFTDEL-01',
        'status' => TransactionStatus::Completed,
    ]);

    TransactionMessage::create([
        'transaction_id' => $tx->id,
        'user_id' => $seller->id,
        'message' => 'Pesan sebelum akun dihapus.',
    ]);

    $pendingPayout = Payout::create([
        'transaction_id' => $tx->id,
        'recipient_id' => $seller->id,
        'amount' => $tx->amount,
        'type' => PayoutType::Payout,
        'status' => PayoutStatus::Pending,
    ]);

    // Blocked while payout is pending
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $seller), ['reason' => 'Tutup akun'])
        ->assertSessionHasErrors('user');

    $pendingPayout->update(['status' => PayoutStatus::Processed, 'processed_at' => now()]);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $seller), ['reason' => 'Tutup akun'])
        ->assertRedirect(route('admin.users.index'));

    $exportResponse = $this->actingAs($admin)->get(route('admin.transactions.export'));
    $exportResponse->assertOk();
    expect($exportResponse->streamedContent())->toContain('Seller Terhapus');

    $this->actingAs($buyer)
        ->getJson(route('transactions.messages.index', $tx))
        ->assertOk()
        ->assertJsonPath('messages.0.user_name', 'Seller Terhapus');
});

test('seller transaction page hides buyer refund proof link and invitation links match user role', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Refunded,
    ]);

    Payout::create([
        'transaction_id' => $tx->id,
        'recipient_id' => $buyer->id,
        'amount' => $tx->total_amount,
        'type' => PayoutType::Refund,
        'status' => PayoutStatus::Processed,
        'proof_path' => 'payout-proofs/1/proof.png',
    ]);

    $this->actingAs($seller)
        ->get(route('seller.transactions.show', $tx))
        ->assertOk()
        ->assertDontSee(route('seller.payouts.proof', Payout::firstOrFail()));

    $this->actingAs($seller)
        ->get(route('transactions.invitation', $tx->invitation_token))
        ->assertOk()
        ->assertSee(route('seller.transactions.show', $tx))
        ->assertDontSee(route('buyer.transactions.show', $tx));

    $this->actingAs($admin)
        ->get(route('transactions.invitation', $tx->invitation_token))
        ->assertOk()
        ->assertSee(route('admin.transactions.show', $tx));
});

test('admin cancelling disputed transaction closes dispute and creates refund payout, and resolved dispute cannot be re-resolved', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $txDisputed = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $txDisputed->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang rusak',
        'description' => 'Barang diterima pecah.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.transactions.cancel', $txDisputed), [
            'reason' => 'Penjual tidak merespons mediasi.',
        ])
        ->assertRedirect();

    $cancelledDisputedTx = $txDisputed->fresh();
    $auditLog = AdminLog::query()
        ->where('action', 'transaction.cancelled')
        ->where('target_id', $txDisputed->id)
        ->latest('id')
        ->first();

    expect($cancelledDisputedTx->status)->toBe(TransactionStatus::RefundPending)
        ->and($cancelledDisputedTx->cancellation_reason)->toBe('Penjual tidak merespons mediasi.')
        ->and($cancelledDisputedTx->cancelled_at)->not->toBeNull()
        ->and($auditLog)->not->toBeNull()
        ->and($auditLog->new_values['status'] ?? null)->toBe(TransactionStatus::RefundPending->value)
        ->and($dispute->fresh()->status)->toBe(DisputeStatus::Closed)
        ->and(Payout::where('transaction_id', $txDisputed->id)->where('type', PayoutType::Refund)->exists())->toBeTrue();

    // Resolved dispute cannot be re-resolved
    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedSeller->value,
            'admin_notes' => 'Coba ubah keputusan final.',
            'resolution_decision' => 'Ubah menjadi milik penjual.',
        ])
        ->assertSessionHasErrors('status');

    expect($dispute->fresh()->status)->toBe(DisputeStatus::Closed);
});

test('buyer email lookup is case insensitive and deleting bank account keeps pending payout consistent', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create(['email' => 'pembeli.case@example.com']);

    $this->actingAs($seller)
        ->post(route('seller.transactions.store'), [
            'title' => 'Headset Wireless',
            'description' => 'Kondisi baru segel resmi.',
            'amount' => 500000,
            'fee_bearer' => 'buyer',
            'buyer_name' => 'Pembeli Case',
            'buyer_email' => 'Pembeli.Case@Example.COM',
            'approval_deadline' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'payment_deadline' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    $tx = Transaction::where('title', 'Headset Wireless')->firstOrFail();
    expect($tx->buyer_id)->toBe($buyer->id)
        ->and($tx->buyer_email)->toBe('pembeli.case@example.com');

    $bank1 = UserBankAccount::create([
        'user_id' => $seller->id,
        'bank_name' => 'BCA',
        'account_number' => '111222333',
        'account_holder_name' => 'Seller',
        'is_primary' => true,
    ]);

    $payout = Payout::create([
        'transaction_id' => $tx->id,
        'recipient_id' => $seller->id,
        'bank_account_id' => $bank1->id,
        'amount' => $tx->amount,
        'type' => PayoutType::Payout,
        'status' => PayoutStatus::Pending,
    ]);

    $this->actingAs($seller)
        ->delete(route('profile.bank-accounts.destroy', $bank1), [
            'current_password' => 'password',
        ])
        ->assertRedirect();

    $payout->refresh();
    expect($payout->bank_account_id)->toBeNull()
        ->and($payout->status)->toBe(PayoutStatus::WaitingBankAccount);
});

test('late webhook on expired transaction marks webhook failed without 500 and platform settings validate bounds', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 250000,
        'fee_amount' => 0,
        'total_amount' => 250000,
        'status' => TransactionStatus::Expired,
    ]);

    $payment = Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'RKB-LATE-WH-01',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => 250000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    $payload = [
        'event_id' => 'evt-late-001',
        'event_type' => 'payment.settled',
        'payment_reference' => $payment->payment_reference,
        'transaction_code' => $tx->code,
        'amount' => 250000,
        'currency' => 'IDR',
        'status' => 'PAID',
    ];

    config(['rekberly.webhook_secret' => 'test-webhook-secret']);
    $validSig = hash_hmac('sha256', (string) json_encode($payload), 'test-webhook-secret');

    $this->postJson(route('webhooks.payment', 'sandbox'), $payload, [
        'X-Rekberly-Signature' => $validSig,
    ])->assertOk()
        ->assertJsonPath('status', 'FAILED');

    expect(PaymentWebhook::where('event_id', 'evt-late-001')->firstOrFail()->status)->toBe('FAILED');

    PlatformSetting::updateOrCreate(
        ['key' => 'default_fee_percentage'],
        ['value' => '1', 'type' => 'integer'],
    );
    PlatformSetting::updateOrCreate(
        ['key' => 'qris_image_path'],
        ['value' => 'qris/original.png', 'type' => 'string'],
    );

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'settings' => [
                'default_fee_percentage' => '-5',
                'qris_image_path' => 'hacked.png',
            ],
            'reason' => 'Uji validasi pengaturan',
        ])
        ->assertSessionHasErrors('settings.default_fee_percentage');

    expect(PlatformSetting::getValue('qris_image_path'))->toBe('qris/original.png');
});
