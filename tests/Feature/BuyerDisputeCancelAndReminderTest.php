<?php

use App\Enums\DisputeStatus;
use App\Enums\TransactionStatus;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('buyer can cancel own active dispute and restore transaction status with notifications', function () {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $otherBuyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Disputed,
        'shipped_at' => now()->subHours(10),
    ]);

    $tx->shipment()->create([
        'courier_name' => 'JNE',
        'tracking_number' => 'JNE555666',
        'shipped_date' => now()->toDateString(),
        'recorded_by' => $seller->id,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $tx->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang tidak diterima',
        'description' => 'Paket belum sampai hingga hari ke-3.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($seller)
        ->post(route('buyer.disputes.cancel', $dispute))
        ->assertForbidden();

    $this->actingAs($otherBuyer)
        ->post(route('buyer.disputes.cancel', $dispute))
        ->assertForbidden();

    $this->actingAs($buyer)
        ->get(route('disputes.show', $dispute))
        ->assertOk()
        ->assertSee('Batalkan Pengajuan Refund');

    $this->actingAs($buyer)
        ->post(route('buyer.disputes.cancel', $dispute))
        ->assertRedirect(route('buyer.transactions.show', $tx));

    $dispute->refresh();
    $tx->refresh();

    expect($dispute->status)->toBe(DisputeStatus::Cancelled)
        ->and($dispute->resolution_decision)->toContain('Pengajuan refund dibatalkan/ditarik oleh Pembeli')
        ->and($tx->status)->toBe(TransactionStatus::Shipped)
        ->and($tx->auto_complete_at)->not->toBeNull()
        ->and($seller->unreadAppNotificationsCount())->toBe(1)
        ->and($admin->unreadAppNotificationsCount())->toBe(1);
});

test('send transaction reminders command sends idempotent payment and auto complete reminders', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $paymentTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-REM-PAY',
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->addMinutes(90),
        'payment_reminder_sent_at' => null,
    ]);

    $shippedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-REM-SHIP',
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHours(46),
        'auto_complete_at' => now()->addHours(2),
        'auto_complete_reminder_sent_at' => null,
    ]);

    $this->artisan('transactions:send-reminders')->assertExitCode(0);

    expect($paymentTx->fresh()->payment_reminder_sent_at)->not->toBeNull()
        ->and($shippedTx->fresh()->auto_complete_reminder_sent_at)->not->toBeNull()
        ->and($buyer->unreadAppNotificationsCount())->toBe(2);

    // Running again should be idempotent and not send duplicate notifications
    $this->artisan('transactions:send-reminders')->assertExitCode(0);

    expect($buyer->unreadAppNotificationsCount())->toBe(2);
});
