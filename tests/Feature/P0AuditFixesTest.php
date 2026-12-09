<?php

use App\Enums\DisputeStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Admin\QrisSettingController;
use App\Models\AdminLog;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('qris merchant image is served via authenticated route and blocks missing or traversal paths', function (): void {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $qrisImage = UploadedFile::fake()->image('qris-merchant.png', 300, 300);

    $this->actingAs($admin)
        ->put(route('admin.settings.qris.update'), [
            'qris_merchant_name' => 'REKBERLY Official QRIS',
            'qris_instructions' => 'Scan QRIS lalu unggah bukti transfer.',
            'qris_image' => $qrisImage,
        ])
        ->assertRedirect();

    $resolvedUrl = QrisSettingController::resolveImageUrl();
    expect($resolvedUrl)->not->toBeNull()
        ->and($resolvedUrl)->toContain('/qris/merchant-image');

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.settings.qris.edit'))
        ->assertOk()
        ->assertSee($resolvedUrl, false);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.pay', $tx))
        ->assertOk()
        ->assertSee($resolvedUrl, false);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $tx))
        ->assertOk()
        ->assertSee($resolvedUrl, false);

    foreach ([$admin, $buyer] as $authorizedUser) {
        $imageResponse = $this->actingAs($authorizedUser)->get(route('qris.merchant-image'));
        $imageResponse->assertOk();
        $imageResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        expect((string) $imageResponse->headers->get('Content-Type'))->toStartWith('image/');
    }

    auth()->logout();
    $this->get(route('qris.merchant-image'))
        ->assertRedirect(route('login'));

    // Path traversal or missing file returns 404 and does not render broken <img>
    PlatformSetting::query()->updateOrCreate(
        ['key' => 'qris_image_path'],
        ['value' => '../.env', 'type' => 'string'],
    );

    $this->actingAs($buyer)
        ->get(route('qris.merchant-image'))
        ->assertNotFound();

    $this->actingAs($admin)
        ->get(route('admin.settings.qris.edit'))
        ->assertOk()
        ->assertDontSee('/qris/merchant-image', false);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.pay', $tx))
        ->assertOk()
        ->assertDontSee('/qris/merchant-image', false)
        ->assertSee('Gambar QRIS Merchant belum diunggah oleh Admin');

    PlatformSetting::query()->updateOrCreate(
        ['key' => 'qris_image_path'],
        ['value' => 'qris/non-existent.png', 'type' => 'string'],
    );

    $this->actingAs($buyer)
        ->get(route('qris.merchant-image'))
        ->assertNotFound();
});

test('admin cancelling disputed transaction transitions to refund pending and completes to refunded when payout is processed', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $disputedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 500000,
        'fee_amount' => 10000,
        'total_amount' => 510000,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $disputedTx->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang tidak sesuai',
        'description' => 'Barang tidak sesuai deskripsi.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.transactions.cancel', $disputedTx), [
            'reason' => 'Sengketa dibatalkan oleh admin dan dana dikembalikan.',
        ])
        ->assertRedirect();

    $disputedTx->refresh();
    $refundPayout = Payout::query()
        ->where('transaction_id', $disputedTx->id)
        ->where('type', PayoutType::Refund)
        ->firstOrFail();

    $auditLog = AdminLog::query()
        ->where('action', 'transaction.cancelled')
        ->where('target_id', $disputedTx->id)
        ->latest('id')
        ->firstOrFail();

    expect($disputedTx->status)->toBe(TransactionStatus::RefundPending)
        ->and($disputedTx->cancellation_reason)->toBe('Sengketa dibatalkan oleh admin dan dana dikembalikan.')
        ->and($dispute->fresh()->status)->toBe(DisputeStatus::Closed)
        ->and($refundPayout->status)->toBe(PayoutStatus::WaitingBankAccount)
        ->and($auditLog->new_values['status'] ?? null)->toBe(TransactionStatus::RefundPending->value);

    // Buyer submits bank account -> payout promoted to PENDING -> Admin processes transfer -> REFUNDED
    $this->actingAs($buyer)
        ->post(route('profile.bank-accounts.store'), [
            'current_password' => 'password',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => $buyer->name,
        ])
        ->assertRedirect();

    expect($refundPayout->fresh()->status)->toBe(PayoutStatus::Pending);

    $this->actingAs($admin)
        ->post(route('admin.payouts.process', $refundPayout), [
            'reference' => 'REF-P0-001',
            'notes' => 'Refund telah dikirim.',
            'proof' => UploadedFile::fake()->image('refund-proof.png'),
        ])
        ->assertRedirect();

    $finalTx = $disputedTx->fresh();
    expect($refundPayout->fresh()->status)->toBe(PayoutStatus::Processed)
        ->and($finalTx->status)->toBe(TransactionStatus::Refunded)
        ->and($finalTx->refunded_at)->not->toBeNull();

    // Unpaid WAITING_PAYMENT cancellation remains CANCELLED without refund payout
    $unpaidTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.transactions.cancel', $unpaidTx), [
            'reason' => 'Pembeli batal transaksi sebelum bayar.',
        ])
        ->assertRedirect();

    expect($unpaidTx->fresh()->status)->toBe(TransactionStatus::Cancelled)
        ->and(Payout::query()->where('transaction_id', $unpaidTx->id)->exists())->toBeFalse();
});

test('responses include security headers, safe csp directives, and allow pdf preview object-src', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $responses = [
        $this->get(route('home'))->assertOk(),
        $this->get(route('login'))->assertOk(),
        $this->actingAs($buyer)->get(route('buyer.dashboard'))->assertOk(),
    ];

    foreach ($responses as $response) {
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        expect($response->headers->has('Permissions-Policy'))->toBeTrue()
            ->and($response->headers->has('X-Powered-By'))->toBeFalse()
            ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();

        $csp = (string) $response->headers->get('Content-Security-Policy', '');
        expect($csp)
            ->toContain("frame-ancestors 'self'")
            ->toContain("base-uri 'self'")
            ->toContain("form-action 'self'")
            ->toContain("object-src 'none'")
            ->toContain('https://cdn.jsdelivr.net')
            ->toContain('https://app.sandbox.midtrans.com')
            ->toContain('https://app.midtrans.com')
            ->toContain('https://fonts.googleapis.com')
            ->toContain('https://fonts.gstatic.com')
            ->toContain('data:');
    }

    // PDF proof response receives object-src 'self'
    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $pdfFile = UploadedFile::fake()->create('bukti-transfer.pdf', 64, 'application/pdf');
    $pdfPath = $pdfFile->storeAs("payment-proofs/{$tx->id}", 'bukti-transfer.pdf', 'local');

    $payment = Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-PDF-001',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $tx->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
        'proof_path' => $pdfPath,
        'uploaded_at' => now(),
    ]);

    $pdfResponse = $this->actingAs($admin)->get(route('admin.payments.proof', $payment));
    $pdfResponse->assertOk();
    expect((string) $pdfResponse->headers->get('Content-Security-Policy', ''))
        ->toContain("object-src 'self'")
        ->not->toContain("object-src 'none'");
});

test('hsts header is sent only on secure requests in production environment', function (): void {
    $originalEnv = $this->app['env'];

    try {
        $this->app['env'] = 'production';

        $httpResponse = $this->get('http://localhost/');
        $httpResponse->assertOk();
        expect($httpResponse->headers->has('Strict-Transport-Security'))->toBeFalse();

        $httpsResponse = $this->get('https://localhost/');
        $httpsResponse->assertOk();
        $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    } finally {
        $this->app['env'] = $originalEnv;
    }
});
