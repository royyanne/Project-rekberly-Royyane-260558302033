<?php

use App\Enums\DisputeStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Models\AdminLog;
use App\Models\AppNotification;
use App\Models\Dispute;
use App\Models\Payout;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('payout is automatically queued when transaction is completed with and without bank account', function (): void {
    $sellerWithBank = User::factory()->seller()->create();
    $bankAccount = UserBankAccount::create([
        'user_id' => $sellerWithBank->id,
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder_name' => $sellerWithBank->name,
        'is_primary' => true,
    ]);

    $buyer = User::factory()->buyer()->create();

    $tx1 = Transaction::factory()->create([
        'seller_id' => $sellerWithBank->id,
        'buyer_id' => $buyer->id,
        'amount' => 1000000,
        'fee_amount' => 25000,
        'total_amount' => 1025000,
        'status' => TransactionStatus::Shipped,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.confirm', $tx1))
        ->assertRedirect(route('buyer.transactions.show', $tx1));

    $payout1 = Payout::where('transaction_id', $tx1->id)->firstOrFail();
    expect($payout1->type)->toBe(PayoutType::Payout);
    expect($payout1->status)->toBe(PayoutStatus::Pending);
    expect($payout1->bank_account_id)->toBe($bankAccount->id);
    expect((float) $payout1->amount)->toBe(1000000.0);

    // Seller without bank account gets WAITING_BANK_ACCOUNT + notification
    $sellerNoBank = User::factory()->seller()->create();

    $tx2 = Transaction::factory()->create([
        'seller_id' => $sellerNoBank->id,
        'buyer_id' => $buyer->id,
        'amount' => 500000,
        'fee_amount' => 0,
        'total_amount' => 500000,
        'status' => TransactionStatus::Shipped,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.confirm', $tx2))
        ->assertRedirect(route('buyer.transactions.show', $tx2));

    $payout2 = Payout::where('transaction_id', $tx2->id)->firstOrFail();
    expect($payout2->status)->toBe(PayoutStatus::WaitingBankAccount);
    expect($payout2->bank_account_id)->toBeNull();
    expect(AppNotification::where('user_id', $sellerNoBank->id)->where('type', 'payout_waiting_bank_account')->exists())->toBeTrue();

    // Adding bank account in profile automatically promotes WAITING_BANK_ACCOUNT to PENDING
    $this->actingAs($sellerNoBank)
        ->post(route('profile.bank-accounts.store'), [
            'current_password' => 'password',
            'bank_name' => 'Mandiri',
            'account_number' => '9876543210',
            'account_holder_name' => $sellerNoBank->name,
        ])
        ->assertRedirect();

    expect($payout2->fresh()->status)->toBe(PayoutStatus::Pending);
    expect($payout2->fresh()->bank_account_id)->not->toBeNull();
});

test('refund payout is automatically queued when dispute resolves for buyer and admin can process payout with proof', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $outsider = User::factory()->buyer()->create();

    UserBankAccount::create([
        'user_id' => $buyer->id,
        'bank_name' => 'BRI',
        'account_number' => '555666777888',
        'account_holder_name' => $buyer->name,
        'is_primary' => true,
    ]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 750000,
        'fee_amount' => 0,
        'total_amount' => 750000,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $tx->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang rusak',
        'description' => 'Barang rusak berat saat pengiriman.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedBuyer->value,
            'admin_notes' => 'Bukti kerusakan valid.',
            'resolution_decision' => 'Dana dikembalikan kepada pembeli.',
        ])
        ->assertRedirect();

    $refundPayout = Payout::where('transaction_id', $tx->id)->where('type', PayoutType::Refund)->firstOrFail();
    expect($refundPayout->status)->toBe(PayoutStatus::Pending);
    expect($refundPayout->recipient_id)->toBe($buyer->id);

    // Admin processes payout with transfer proof
    $proofFile = UploadedFile::fake()->image('bukti-transfer.jpg');

    $this->actingAs($admin)
        ->post(route('admin.payouts.process', $refundPayout), [
            'reference' => 'TRF-20261130-001',
            'notes' => 'Transfer ke BRI berhasil.',
            'proof' => $proofFile,
        ])
        ->assertRedirect();

    $refundPayout->refresh();
    expect($refundPayout->status)->toBe(PayoutStatus::Processed);
    expect($refundPayout->reference)->toBe('TRF-20261130-001');
    expect($refundPayout->processed_by)->toBe($admin->id);
    expect($refundPayout->proof_path)->not->toBeNull();
    Storage::disk('local')->assertExists($refundPayout->proof_path);

    expect($tx->fresh()->status)->toBe(TransactionStatus::Refunded);
    expect(AdminLog::where('action', 'payout.processed')->where('target_id', $refundPayout->id)->exists())->toBeTrue();
    expect(AppNotification::where('user_id', $buyer->id)->where('type', 'payout_processed')->exists())->toBeTrue();

    // Buyer can view payout history & proof, outsider is forbidden
    $this->actingAs($buyer)->get(route('buyer.payouts.index'))->assertOk()->assertSee('TRF-20261130-001');
    $this->actingAs($buyer)->get(route('buyer.payouts.proof', $refundPayout))->assertOk();
    $this->actingAs($outsider)->get(route('buyer.payouts.proof', $refundPayout))->assertForbidden();
});

test('user can request forgot password link and reset password successfully', function (): void {
    Notification::fake();

    $user = User::factory()->buyer()->create([
        'email' => 'lupa@example.com',
        'password' => Hash::make('OldPassword1'),
    ]);

    $this->get(route('login'))->assertOk()->assertSee('Lupa Password?');
    $this->get(route('password.request'))->assertOk();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('success');

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    expect($token)->not->toBeNull();

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk();

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword123',
        'password_confirmation' => 'NewPassword123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('NewPassword123', $user->fresh()->password))->toBeTrue();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'NewPassword123',
    ])->assertRedirect(route('buyer.dashboard'));
});
