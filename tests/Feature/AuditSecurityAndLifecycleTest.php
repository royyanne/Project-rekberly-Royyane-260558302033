<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('seller can cancel own unpaid transaction and cannot cancel paid or verifying transaction', function () {
    $seller = User::factory()->seller()->create();
    $otherSeller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $waitingTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($otherSeller)
        ->post(route('seller.transactions.cancel', $waitingTx), ['reason' => 'Coba-coba'])
        ->assertForbidden();

    $this->actingAs($seller)
        ->post(route('seller.transactions.cancel', $waitingTx), ['reason' => 'Stok habis'])
        ->assertRedirect(route('seller.transactions.show', $waitingTx));

    expect($waitingTx->fresh()->status)->toBe(TransactionStatus::Cancelled);

    $verifyingTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Payment::create([
        'transaction_id' => $verifyingTx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-VERIFYING-001',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $verifyingTx->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
    ]);

    $this->actingAs($seller)
        ->post(route('seller.transactions.cancel', $verifyingTx), ['reason' => 'Tidak jadi'])
        ->assertForbidden();

    expect($verifyingTx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);
});

test('expire overdue command expires overdue transactions and skips verifying payments', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $overdueApproval = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingBuyer,
        'approval_deadline' => now()->subHour(),
        'payment_deadline' => now()->addDay(),
    ]);

    $overduePayment = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
        'approval_deadline' => now()->subDays(2),
        'payment_deadline' => now()->subHour(),
    ]);

    $overdueWithVerifying = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
        'approval_deadline' => now()->subDays(2),
        'payment_deadline' => now()->subHour(),
    ]);

    Payment::create([
        'transaction_id' => $overdueWithVerifying->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'QRIS-VERIFYING-002',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $overdueWithVerifying->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
    ]);

    $this->artisan('transactions:expire-overdue')->assertExitCode(0);

    expect($overdueApproval->fresh()->status)->toBe(TransactionStatus::Expired)
        ->and($overduePayment->fresh()->status)->toBe(TransactionStatus::Expired)
        ->and($overdueWithVerifying->fresh()->status)->toBe(TransactionStatus::WaitingPayment);
});

test('buyer cannot modify or delete another buyers refund account', function () {
    $buyerA = User::factory()->buyer()->create();
    $buyerB = User::factory()->buyer()->create();

    $accountA = UserBankAccount::create([
        'user_id' => $buyerA->id,
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder_name' => 'Buyer A',
        'is_primary' => true,
    ]);

    $this->actingAs($buyerB)
        ->patch(route('profile.bank-accounts.primary', $accountA))
        ->assertForbidden();

    $this->actingAs($buyerB)
        ->delete(route('profile.bank-accounts.destroy', $accountA))
        ->assertForbidden();

    expect(UserBankAccount::find($accountA->id))->not->toBeNull();
});

test('upload validation rejects unsafe executable or script files', function () {
    Storage::fake('local');
    Storage::fake('public');

    $buyer = User::factory()->buyer()->create();
    $seller = User::factory()->seller()->create();
    $admin = User::factory()->admin()->create();

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->addDay(),
    ]);

    $unsafeFile = UploadedFile::fake()->create('payload.php', 100, 'application/x-php');

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.upload-proof', $transaction), [
            'proof' => $unsafeFile,
        ])
        ->assertSessionHasErrors('proof');

    $this->actingAs($admin)
        ->put(route('admin.settings.qris.update'), [
            'qris_merchant_name' => 'REKBERLY Merchant',
            'qris_instructions' => 'Instruksi pembayaran valid.',
            'qris_image' => $unsafeFile,
        ])
        ->assertSessionHasErrors('qris_image');
});
