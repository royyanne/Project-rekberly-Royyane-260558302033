<?php

use App\Enums\DisputeStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\Confirmation;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\SellerReview;
use App\Models\Shipment;
use App\Models\StatusHistory;
use App\Models\Transaction;
use App\Models\TransactionMessage;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('all 12 belongsTo relations resolve soft-deleted User and Transaction parents without null-pointer crashes', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $bankAccount = UserBankAccount::create([
        'user_id' => $buyer->id,
        'bank_name' => 'BCA',
        'account_number' => '1122334455',
        'account_holder_name' => $buyer->name,
        'is_primary' => true,
    ]);

    $notification = AppNotification::create([
        'user_id' => $buyer->id,
        'type' => 'system',
        'title' => 'Info Tes',
        'message' => 'Notifikasi uji soft delete.',
    ]);

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Completed,
    ]);

    $confirmation = Confirmation::create([
        'transaction_id' => $transaction->id,
        'buyer_id' => $buyer->id,
        'notes' => 'Diterima dengan baik.',
        'confirmed_at' => now(),
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $transaction->id,
        'opened_by' => $buyer->id,
        'category' => 'Lainnya',
        'description' => 'Sengketa historis.',
        'status' => DisputeStatus::Closed,
    ]);

    $payment = Payment::create([
        'transaction_id' => $transaction->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-SOFTDEL-001',
        'gateway' => 'sandbox',
        'method' => 'sandbox_simulation',
        'amount' => $transaction->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Paid,
    ]);

    $payout = Payout::create([
        'transaction_id' => $transaction->id,
        'recipient_id' => $seller->id,
        'bank_account_id' => $bankAccount->id,
        'amount' => $transaction->total_amount,
        'type' => PayoutType::Payout,
        'status' => PayoutStatus::Processed,
    ]);

    $review = SellerReview::create([
        'transaction_id' => $transaction->id,
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'rating' => 5,
        'comment' => 'Mantap sekali.',
    ]);

    $shipment = Shipment::create([
        'transaction_id' => $transaction->id,
        'courier_name' => 'JNE',
        'tracking_number' => 'JNE-SD-001',
        'shipped_date' => now()->toDateString(),
        'recorded_by' => $seller->id,
    ]);

    $history = StatusHistory::create([
        'transaction_id' => $transaction->id,
        'from_status' => TransactionStatus::Shipped->value,
        'to_status' => TransactionStatus::Completed->value,
        'changed_by' => $buyer->id,
        'reason' => 'Selesai.',
        'created_at' => now(),
    ]);

    $message = TransactionMessage::create([
        'transaction_id' => $transaction->id,
        'user_id' => $buyer->id,
        'message' => 'Terima kasih kak!',
    ]);

    // Soft-delete both users and the parent transaction
    $buyer->delete();
    $seller->delete();
    $transaction->delete();

    expect($notification->fresh()->user)->not->toBeNull()
        ->and($notification->fresh()->user->id)->toBe($buyer->id)
        ->and($confirmation->fresh()->transaction)->not->toBeNull()
        ->and($confirmation->fresh()->transaction->id)->toBe($transaction->id)
        ->and($confirmation->fresh()->buyer)->not->toBeNull()
        ->and($confirmation->fresh()->buyer->id)->toBe($buyer->id)
        ->and($dispute->fresh()->transaction)->not->toBeNull()
        ->and($dispute->fresh()->transaction->id)->toBe($transaction->id)
        ->and($payment->fresh()->transaction)->not->toBeNull()
        ->and($payment->fresh()->transaction->id)->toBe($transaction->id)
        ->and($payout->fresh()->transaction)->not->toBeNull()
        ->and($payout->fresh()->transaction->id)->toBe($transaction->id)
        ->and($review->fresh()->transaction)->not->toBeNull()
        ->and($review->fresh()->transaction->id)->toBe($transaction->id)
        ->and($shipment->fresh()->transaction)->not->toBeNull()
        ->and($shipment->fresh()->transaction->id)->toBe($transaction->id)
        ->and($shipment->fresh()->recorder)->not->toBeNull()
        ->and($shipment->fresh()->recorder->id)->toBe($seller->id)
        ->and($history->fresh()->transaction)->not->toBeNull()
        ->and($history->fresh()->transaction->id)->toBe($transaction->id)
        ->and($message->fresh()->transaction)->not->toBeNull()
        ->and($message->fresh()->transaction->id)->toBe($transaction->id)
        ->and($bankAccount->fresh()->user)->not->toBeNull()
        ->and($bankAccount->fresh()->user->id)->toBe($buyer->id);
});
