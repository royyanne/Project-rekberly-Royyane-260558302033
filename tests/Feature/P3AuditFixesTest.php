<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Shipment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Notification\WhatsAppNotificationService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\WebhookService;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('SEC-05: app layout loads pinned Alpine.js with SRI integrity hash and crossorigin', function () {
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $this->actingAs($buyer)
        ->get(route('buyer.dashboard'))
        ->assertOk()
        ->assertSee('https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js', false)
        ->assertSee('integrity="sha384-', false)
        ->assertSee('crossorigin="anonymous"', false)
        ->assertDontSee('alpinejs@3.x.x', false);
});

test('SEC-06: WebhookService redacts sensitive headers before persisting payment_webhooks', function () {
    config()->set('rekberly.payment_gateway', 'sandbox');
    config()->set('rekberly.webhook_secret', 'sec06-secret');

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 200000,
        'fee_amount' => 0,
        'total_amount' => 200000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $payment = Payment::create([
        'transaction_id' => $transaction->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-SEC06-001',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => 200000,
        'currency' => 'IDR',
        'status' => PaymentStatus::Pending,
    ]);

    $payload = [
        'event_id' => 'evt-sec06-001',
        'event_type' => 'payment.verified',
        'payment_reference' => $payment->payment_reference,
        'transaction_code' => $transaction->code,
        'status' => PaymentStatus::Paid->value,
        'amount' => '200000.00',
        'currency' => 'IDR',
    ];
    $rawPayload = json_encode($payload, JSON_THROW_ON_ERROR);
    $signature = hash_hmac('sha256', $rawPayload, 'sec06-secret');

    $headers = [
        'x-rekberly-signature' => [$signature],
        'authorization' => ['Bearer super-secret-token'],
        'cookie' => ['laravel_session=secret-cookie'],
        'x-api-key' => ['key-12345'],
        'user-agent' => ['RekberlyWebhookBot/1.0'],
    ];

    $webhook = app(WebhookService::class)->handle('sandbox', $rawPayload, $payload, $headers);

    expect($webhook->signature_valid)->toBeTrue()
        ->and($webhook->status)->toBe('PROCESSED')
        ->and($webhook->headers['x-rekberly-signature'])->toBe(['[REDACTED]'])
        ->and($webhook->headers['authorization'])->toBe(['[REDACTED]'])
        ->and($webhook->headers['cookie'])->toBe(['[REDACTED]'])
        ->and($webhook->headers['x-api-key'])->toBe(['[REDACTED]'])
        ->and($webhook->headers['user-agent'])->toBe(['RekberlyWebhookBot/1.0']);
});

test('SEC-07: guest invitation page masks buyer email address', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => null,
        'buyer_email' => 'siti.rahasia@example.com',
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    expect($transaction->maskedBuyerEmail())->toBe('s***@example.com');

    $this->get(route('transactions.invitation', ['token' => $transaction->invitation_token]))
        ->assertOk()
        ->assertSee('s***@example.com')
        ->assertDontSee('siti.rahasia@example.com');
});

test('PBUG-03: soft-deleted user email can be reused for new registration and profile update', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $deletedBuyer = User::factory()->create([
        'role' => UserRole::Buyer,
        'email' => 'reusable-email@example.com',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $deletedBuyer), [
            'reason' => 'Pengguna meminta penghapusan akun secara permanen.',
        ])
        ->assertRedirect(route('admin.users.index'));

    $this->assertSoftDeleted('users', ['id' => $deletedBuyer->id]);

    $this->post(route('logout'));

    $this->post(route('register.store'), [
        'name' => 'Pembeli Baru',
        'email' => 'reusable-email@example.com',
        'phone' => '0812-3456-7890',
        'role' => UserRole::Buyer->value,
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect(route('buyer.dashboard'));

    $newUser = User::query()->where('email', 'reusable-email@example.com')->first();
    expect($newUser)->not->toBeNull()
        ->and($newUser->id)->not->toBe($deletedBuyer->id)
        ->and($newUser->phone)->toBe('6281234567890');
});

test('PBUG-04: seller cannot create transaction using their own email as buyer_email', function () {
    $seller = User::factory()->create([
        'role' => UserRole::Seller,
        'email' => 'seller-self@example.com',
    ]);

    $this->actingAs($seller)
        ->post(route('seller.transactions.store'), [
            'title' => 'Laptop Gaming Bekas Mulus',
            'description' => 'Kondisi sangat baik lengkap dus dan charger original.',
            'amount' => 5000000,
            'fee_bearer' => 'buyer',
            'buyer_name' => 'Diri Sendiri',
            'buyer_email' => 'SELLER-SELF@example.com',
            'buyer_phone' => '081234567890',
            'approval_deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            'payment_deadline' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors('buyer_email');
});

test('PBUG-05: re-uploading QRIS payment proof and shipment proof deletes old stored files', function () {
    Storage::fake('local');

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    // 1. Manual QRIS payment proof replacement
    $payTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $paymentService = app(PaymentService::class);
    $firstPayment = $paymentService->submitManualQrisProof($payTx, $buyer, UploadedFile::fake()->image('proof1.png'), 'Upload 1');
    $firstProofPath = $firstPayment->proof_path;

    Storage::disk('local')->assertExists($firstProofPath);

    $secondPayment = $paymentService->submitManualQrisProof($payTx, $buyer, UploadedFile::fake()->image('proof2.png'), 'Upload 2');
    $secondProofPath = $secondPayment->proof_path;

    Storage::disk('local')->assertMissing($firstProofPath);
    Storage::disk('local')->assertExists($secondProofPath);

    // 2. Shipment proof replacement
    $shipTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Processing,
    ]);

    $oldShipmentPath = UploadedFile::fake()->image('old-resi.png')->storeAs("shipment-proofs/{$shipTx->id}", 'old-resi.png', 'local');
    Shipment::create([
        'transaction_id' => $shipTx->id,
        'courier_name' => 'JNE',
        'tracking_number' => 'JNE-OLD-001',
        'shipped_date' => now()->toDateString(),
        'proof_path' => $oldShipmentPath,
        'recorded_by' => $seller->id,
    ]);

    Storage::disk('local')->assertExists($oldShipmentPath);

    $this->actingAs($seller)
        ->post(route('seller.transactions.shipment.store', $shipTx), [
            'courier_name' => 'J&T Express',
            'tracking_number' => 'JNT-NEW-002',
            'shipped_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('new-resi.png'),
        ])
        ->assertRedirect();

    $newShipmentPath = $shipTx->fresh('shipment')->shipment->proof_path;

    Storage::disk('local')->assertMissing($oldShipmentPath);
    Storage::disk('local')->assertExists($newShipmentPath);
});

test('UIX-08, PhoneNumber helper deduplication, and dead view removal', function () {
    // PhoneNumber normalization
    expect(PhoneNumber::normalize('0812-3456-7890'))->toBe('6281234567890')
        ->and(PhoneNumber::normalize('+62 812 3456 7890'))->toBe('6281234567890')
        ->and(PhoneNumber::normalize('81234567890'))->toBe('6281234567890')
        ->and(PhoneNumber::normalize(''))->toBe('')
        ->and(app(WhatsAppNotificationService::class)->normalizePhone('0813-9999-8888'))->toBe('6281399998888');

    // Empty state QRIS links to Support Chat
    PlatformSetting::query()->where('key', 'qris_image_path')->delete();

    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);
    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.pay', $tx))
        ->assertOk()
        ->assertSee('Hubungi Admin CS')
        ->assertSee(route('support.chat'), false);

    // Dead view welcome.blade.php removed
    expect(file_exists(resource_path('views/welcome.blade.php')))->toBeFalse();
});
