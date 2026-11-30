<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\AdminLog;
use App\Models\AppNotification;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('admin can upload qris merchant settings and buyer sees it on payment page', function (): void {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $qrisImage = UploadedFile::fake()->image('qris-merchant.png');

    $this->actingAs($admin)
        ->put(route('admin.settings.qris.update'), [
            'qris_merchant_name' => 'REKBERLY Official QRIS',
            'qris_instructions' => 'Scan QRIS lalu unggah bukti transfer.',
            'qris_image' => $qrisImage,
        ])
        ->assertRedirect();

    $storedPath = PlatformSetting::getValue('qris_image_path');
    expect($storedPath)->not->toBeNull();
    Storage::disk('public')->assertExists($storedPath);
    expect(AdminLog::where('action', 'qris_settings.updated')->exists())->toBeTrue();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 450000,
        'fee_amount' => 0,
        'total_amount' => 450000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.pay', $tx))
        ->assertOk()
        ->assertSee('REKBERLY Official QRIS')
        ->assertSee('450000')
        ->assertSee('Salin Nominal');
});

test('buyer can upload qris payment proof and admin can approve it to PAID with audit log', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $outsider = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 600000,
        'fee_amount' => 0,
        'total_amount' => 600000,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $proof = UploadedFile::fake()->image('bukti-qris.jpg');

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.upload-proof', $tx), [
            'proof' => $proof,
            'sender_notes' => 'Transfer via BCA Mobile',
        ])
        ->assertRedirect(route('buyer.transactions.pay', $tx));

    $payment = Payment::where('transaction_id', $tx->id)->firstOrFail();
    expect($payment->gateway)->toBe('manual_qris');
    expect($payment->status)->toBe(PaymentStatus::Verifying);
    expect($payment->proof_path)->not->toBeNull();
    Storage::disk('local')->assertExists($payment->proof_path);
    expect(AppNotification::where('user_id', $admin->id)->where('type', 'payment_verifying')->exists())->toBeTrue();

    // Proof is protected by PaymentPolicy::view
    $this->actingAs($outsider)->get(route('admin.payments.proof', $payment))->assertForbidden();
    $this->actingAs($buyer)->get(route('admin.payments.proof', $payment))->assertOk();
    $this->actingAs($admin)->get(route('admin.payments.proof', $payment))->assertOk();

    // Admin views verification queue and approves payment
    $this->actingAs($admin)
        ->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSee($tx->code);

    $this->actingAs($admin)
        ->post(route('admin.payments.approve', $payment))
        ->assertRedirect();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
    expect($payment->fresh()->verified_by)->toBe($admin->id);
    expect($tx->fresh()->status)->toBe(TransactionStatus::Paid);
    expect(AdminLog::where('action', 'payment.verified')->where('target_id', $payment->id)->exists())->toBeTrue();
    expect(AppNotification::where('user_id', $seller->id)->where('type', 'payment_paid')->exists())->toBeTrue();
    expect(AppNotification::where('user_id', $buyer->id)->where('type', 'payment_paid')->exists())->toBeTrue();
});

test('admin can reject invalid payment proof and buyer can re-upload', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.upload-proof', $tx), [
            'proof' => UploadedFile::fake()->image('blur.jpg'),
        ])
        ->assertRedirect();

    $payment = Payment::where('transaction_id', $tx->id)->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.payments.reject', $payment), [
            'reason' => 'Nominal transfer tidak terbaca dengan jelas.',
        ])
        ->assertRedirect();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Unpaid);
    expect($payment->fresh()->failure_reason)->toBe('Nominal transfer tidak terbaca dengan jelas.');
    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);
    expect(AdminLog::where('action', 'payment.rejected')->where('target_id', $payment->id)->exists())->toBeTrue();

    // Buyer can re-upload valid proof
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.upload-proof', $tx), [
            'proof' => UploadedFile::fake()->image('valid.jpg'),
        ])
        ->assertRedirect();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Verifying);
});
