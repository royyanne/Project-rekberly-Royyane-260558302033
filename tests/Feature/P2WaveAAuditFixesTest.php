<?php

use App\Enums\DisputeStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\AdminLog;
use App\Models\AppNotification;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Payout;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use App\Services\Notification\WhatsAppNotificationService;
use App\Services\NotificationService;
use App\Services\Payment\WebhookService;
use App\Services\PayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('BUG-04: home page fee calculator syncs with PlatformSetting default_fee_percentage', function () {
    PlatformSetting::create([
        'key' => 'default_fee_percentage',
        'value' => '2.5',
        'type' => 'string',
        'description' => 'Biaya admin default',
    ]);

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('PLATFORM_FEE_PERCENT = 2.5', false)
        ->assertSee('2.5% dari nominal transaksi')
        ->assertDontSee('Flat Rp 2.500');

    PlatformSetting::query()
        ->where('key', 'default_fee_percentage')
        ->firstOrFail()
        ->update(['value' => '0']);

    $freeResponse = $this->get(route('home'));

    $freeResponse->assertOk()
        ->assertSee('PLATFORM_FEE_PERCENT = 0', false)
        ->assertSee('Gratis (0%)');
});

test('BUG-09: admin can mark dispute UNDER_REVIEW without resolution_decision while final statuses require it', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    UserBankAccount::create([
        'user_id' => $buyer->id,
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder_name' => $buyer->name,
        'is_primary' => true,
    ]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 500000,
        'fee_amount' => 0,
        'total_amount' => 500000,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $transaction->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang tidak sesuai',
        'description' => 'Produk yang diterima berbeda warna dengan pesanan.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::UnderReview->value,
            'admin_notes' => 'Sedang memeriksa bukti video unboxing dari pembeli.',
            'resolution_decision' => '',
        ])
        ->assertRedirect();

    $dispute->refresh();
    $transaction->refresh();

    expect($dispute->status)->toBe(DisputeStatus::UnderReview)
        ->and($transaction->status)->toBe(TransactionStatus::Disputed)
        ->and(AdminLog::query()->where('action', 'dispute.updated')->where('target_id', $dispute->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedBuyer->value,
            'admin_notes' => 'Catatan singkat',
            'resolution_decision' => '',
        ])
        ->assertSessionHasErrors('resolution_decision');
});

test('BUG-09: buyer transaction history includes verified email-matched historical transactions with null buyer_id', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $verifiedBuyer = User::factory()->create([
        'role' => UserRole::Buyer,
        'email' => 'verified-history@example.com',
        'email_verified_at' => now(),
    ]);
    $unverifiedBuyer = User::factory()->unverified()->create([
        'role' => UserRole::Buyer,
        'email' => 'unverified-history@example.com',
    ]);

    $matchedHistoryTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => null,
        'buyer_email' => 'VERIFIED-HISTORY@example.com',
        'title' => 'Kamera Riwayat Email Cocok',
        'status' => TransactionStatus::Expired,
    ]);

    $unverifiedHistoryTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => null,
        'buyer_email' => 'unverified-history@example.com',
        'title' => 'Kamera Riwayat Belum Verifikasi',
        'status' => TransactionStatus::Expired,
    ]);

    $this->actingAs($verifiedBuyer)
        ->get(route('buyer.transactions.history'))
        ->assertOk()
        ->assertSee($matchedHistoryTx->code)
        ->assertSee('Kamera Riwayat Email Cocok');

    $this->actingAs($unverifiedBuyer)
        ->get(route('buyer.transactions.history'))
        ->assertOk()
        ->assertDontSee($unverifiedHistoryTx->code);
});

test('Partial Refund: validates split amount, creates buyer refund & seller payout, and completes to REFUNDED', function () {
    Storage::fake('local');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    UserBankAccount::create([
        'user_id' => $buyer->id,
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder_name' => $buyer->name,
        'is_primary' => true,
    ]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 500000,
        'fee_amount' => 0,
        'total_amount' => 500000,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $transaction->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang cacat sebagian',
        'description' => 'Aksesori bonus tidak lengkap, sepakat potong harga Rp 200.000.',
        'status' => DisputeStatus::UnderReview,
    ]);

    // Invalid: >= total_amount
    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedPartial->value,
            'buyer_refund_amount' => 500000,
            'resolution_decision' => 'Refund parsial tidak valid karena sama dengan total.',
        ])
        ->assertSessionHasErrors('buyer_refund_amount');

    // Valid partial split: 200.000 buyer refund, 300.000 seller payout
    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedPartial->value,
            'buyer_refund_amount' => 200000,
            'admin_notes' => 'Disepakati kedua pihak melalui chat mediasi.',
            'resolution_decision' => 'Dana dikembalikan Rp 200.000 ke pembeli dan Rp 300.000 dicairkan ke penjual.',
        ])
        ->assertRedirect();

    $dispute->refresh();
    $transaction->refresh();

    expect($dispute->status)->toBe(DisputeStatus::ResolvedPartial)
        ->and((float) $dispute->buyer_refund_amount)->toBe(200000.0)
        ->and((float) $dispute->seller_payout_amount)->toBe(300000.0)
        ->and($transaction->status)->toBe(TransactionStatus::RefundPending);

    $buyerRefund = Payout::query()
        ->where('transaction_id', $transaction->id)
        ->where('type', PayoutType::Refund)
        ->first();

    $sellerPayout = Payout::query()
        ->where('transaction_id', $transaction->id)
        ->where('type', PayoutType::Payout)
        ->first();

    expect($buyerRefund)->not->toBeNull()
        ->and((float) $buyerRefund->amount)->toBe(200000.0)
        ->and($buyerRefund->recipient_id)->toBe($buyer->id)
        ->and($sellerPayout)->not->toBeNull()
        ->and((float) $sellerPayout->amount)->toBe(300000.0)
        ->and($sellerPayout->recipient_id)->toBe($seller->id);

    // Views display partial split breakdown
    $this->actingAs($admin)
        ->get(route('admin.disputes.show', $dispute))
        ->assertOk()
        ->assertSee('Rp 200.000')
        ->assertSee('Rp 300.000');

    $this->actingAs($buyer)
        ->get(route('disputes.show', $dispute))
        ->assertOk()
        ->assertSee('Rp 200.000')
        ->assertSee('Rp 300.000');

    // Processing the buyer refund transitions transaction to REFUNDED
    $proofFile = UploadedFile::fake()->image('partial-refund-proof.png');
    app(PayoutService::class)->markAsProcessed($buyerRefund, $admin, 'REF-PARTIAL-001', 'Transfer refund parsial selesai.', $proofFile);
    $transaction->refresh();
    $buyerRefund->refresh();

    expect($buyerRefund->status)->toBe(PayoutStatus::Processed)
        ->and($transaction->status)->toBe(TransactionStatus::Refunded);
});

test('BUG-08: GET /admin/settings is strictly read-only while still rendering default settings and allowing PUT update', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect(PlatformSetting::query()->count())->toBe(0);

    $this->actingAs($admin)
        ->get(route('admin.settings.index'))
        ->assertOk()
        ->assertSee('default_fee_percentage')
        ->assertSee('auto_complete_hours');

    // Must NOT write any rows on GET
    expect(PlatformSetting::query()->count())->toBe(0);

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'settings' => [
                'default_fee_percentage' => '1.5',
                'auto_complete_hours' => '72',
            ],
            'reason' => 'Menyesuaikan tarif biaya platform dan batas auto-complete.',
        ])
        ->assertRedirect();

    expect(PlatformSetting::getValue('default_fee_percentage'))->toBe('1.5')
        ->and(PlatformSetting::getValue('auto_complete_hours'))->toBe('72');
});

test('PBUG-01: WebhookService handles duplicate event_id idempotently without duplicate records or re-processing', function () {
    config()->set('rekberly.payment_gateway', 'sandbox');
    config()->set('rekberly.webhook_secret', 'test-webhook-secret');

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 300000,
        'fee_amount' => 0,
        'total_amount' => 300000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $transaction->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-IDEMP-001',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => 300000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    $payload = [
        'event_id' => 'evt-idemp-unique-001',
        'event_type' => 'payment.verified',
        'payment_reference' => $payment->payment_reference,
        'transaction_code' => $transaction->code,
        'status' => PaymentStatus::Paid->value,
        'amount' => '300000.00',
        'currency' => 'IDR',
    ];
    $rawPayload = json_encode($payload, JSON_THROW_ON_ERROR);
    $signature = hash_hmac('sha256', $rawPayload, 'test-webhook-secret');
    $headers = ['x-rekberly-signature' => [$signature]];

    $webhookService = app(WebhookService::class);

    $first = $webhookService->handle('sandbox', $rawPayload, $payload, $headers);
    $second = $webhookService->handle('sandbox', $rawPayload, $payload, $headers);

    expect($first->id)->toBe($second->id)
        ->and($first->status)->toBe('PROCESSED')
        ->and(PaymentWebhook::query()->where('event_id', 'evt-idemp-unique-001')->count())->toBe(1)
        ->and($transaction->fresh()->status)->toBe(TransactionStatus::Paid);
});

test('PBUG-02: batch console commands isolate per-item exceptions so remaining transactions still process', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer1 = User::factory()->create(['role' => UserRole::Buyer]);
    $buyer2 = User::factory()->create(['role' => UserRole::Buyer]);

    // 1. SendTransactionReminders
    $remTx1 = Transaction::factory()->create([
        'code' => 'RKB-REM-'.Str::upper(Str::random(6)),
        'seller_id' => $seller->id,
        'buyer_id' => $buyer1->id,
        'buyer_email' => $buyer1->email,
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->addHour(),
        'payment_reminder_sent_at' => null,
    ]);

    $remTx2 = Transaction::factory()->create([
        'code' => 'RKB-REM-'.Str::upper(Str::random(6)),
        'seller_id' => $seller->id,
        'buyer_id' => $buyer2->id,
        'buyer_email' => $buyer2->email,
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->addHour(),
        'payment_reminder_sent_at' => null,
    ]);

    // 2. AutoCompleteShippedTransactionsCommand
    $shipTx1 = Transaction::factory()->create([
        'code' => 'RKB-AUTO-'.Str::upper(Str::random(6)),
        'seller_id' => $seller->id,
        'buyer_id' => $buyer1->id,
        'buyer_email' => $buyer1->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subDays(3),
        'auto_complete_at' => now()->subHour(),
    ]);

    $shipTx2 = Transaction::factory()->create([
        'code' => 'RKB-AUTO-'.Str::upper(Str::random(6)),
        'seller_id' => $seller->id,
        'buyer_id' => $buyer2->id,
        'buyer_email' => $buyer2->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subDays(3),
        'auto_complete_at' => now()->subHour(),
    ]);

    // 3. ExpireOverdueTransactionsCommand
    $expTx1 = Transaction::factory()->create([
        'code' => 'RKB-EXP-'.Str::upper(Str::random(6)),
        'seller_id' => $seller->id,
        'buyer_id' => $buyer1->id,
        'buyer_email' => $buyer1->email,
        'status' => TransactionStatus::WaitingBuyer,
        'approval_deadline' => now()->subHour(),
    ]);

    $expTx2 = Transaction::factory()->create([
        'code' => 'RKB-EXP-'.Str::upper(Str::random(6)),
        'seller_id' => $seller->id,
        'buyer_id' => $buyer2->id,
        'buyer_email' => $buyer2->email,
        'status' => TransactionStatus::WaitingBuyer,
        'approval_deadline' => now()->subHour(),
    ]);

    // Fake NotificationService that throws on buyer1's notifications, succeeds on others
    $failingNotificationService = new class(app(WhatsAppNotificationService::class)) extends NotificationService
    {
        public function send(
            User $user,
            string $type,
            string $title,
            string $message,
            ?string $actionUrl = null,
            array $data = [],
        ): AppNotification {
            if ($user->id === ($GLOBALS['__pbug02_fail_user_id'] ?? -1)) {
                throw new RuntimeException('Simulated notification transport outage.');
            }

            return parent::send($user, $type, $title, $message, $actionUrl, $data);
        }
    };

    $GLOBALS['__pbug02_fail_user_id'] = $buyer1->id;
    app()->instance(NotificationService::class, $failingNotificationService);

    try {
        expect(Artisan::call('transactions:send-reminders'))->toBe(0)
            ->and($remTx1->fresh()->payment_reminder_sent_at)->toBeNull()
            ->and($remTx2->fresh()->payment_reminder_sent_at)->not->toBeNull();

        expect(Artisan::call('transactions:auto-complete'))->toBe(0)
            ->and($shipTx1->fresh()->status)->toBe(TransactionStatus::Completed)
            ->and($shipTx2->fresh()->status)->toBe(TransactionStatus::Completed);

        expect(Artisan::call('transactions:expire-overdue'))->toBe(0)
            ->and($expTx1->fresh()->status)->toBe(TransactionStatus::Expired)
            ->and($expTx2->fresh()->status)->toBe(TransactionStatus::Expired);
    } finally {
        unset($GLOBALS['__pbug02_fail_user_id']);
    }
});
