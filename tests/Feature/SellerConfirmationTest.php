<?php

use App\Enums\DisputeStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Models\Dispute;
use App\Models\Payout;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('seller can confirm and start processing paid order with estimated ship date and notes', function (): void {
    $seller = User::factory()->seller()->create();
    $otherSeller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Paid,
    ]);

    $this->actingAs($otherSeller)
        ->post(route('seller.transactions.process', $tx))
        ->assertForbidden();

    $estimatedDate = now()->addDay()->toDateString();

    $this->actingAs($seller)
        ->post(route('seller.transactions.process', $tx), [
            'estimated_ship_date' => $estimatedDate,
            'seller_notes' => 'Barang sedang dipacking bubble wrap.',
        ])
        ->assertRedirect();

    $tx->refresh();

    expect($tx->status)->toBe(TransactionStatus::Processing)
        ->and($tx->messages()->count())->toBe(1)
        ->and($tx->messages()->first()->message)->toContain('Barang sedang dipacking bubble wrap.')
        ->and($buyer->unreadAppNotificationsCount())->toBe(1);
});

test('seller can reject a paid order and automatically queue buyer refund', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $otherSeller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    UserBankAccount::create([
        'user_id' => $buyer->id,
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder_name' => $buyer->name,
        'is_primary' => true,
    ]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 300000,
        'fee_amount' => 15000,
        'total_amount' => 315000,
        'status' => TransactionStatus::Paid,
    ]);

    // Unauthorized seller blocked
    $this->actingAs($otherSeller)
        ->post(route('seller.transactions.reject-paid', $tx), ['reason' => 'Stok kosong mendadak'])
        ->assertForbidden();

    // Validation requires reason >= 5 chars
    $this->actingAs($seller)
        ->post(route('seller.transactions.reject-paid', $tx), ['reason' => 'no'])
        ->assertSessionHasErrors('reason');

    $this->actingAs($seller)
        ->post(route('seller.transactions.reject-paid', $tx), [
            'reason' => 'Stok barang rusak saat pengecekan akhir.',
        ])
        ->assertRedirect(route('seller.transactions.show', $tx));

    $tx->refresh();
    $refundPayout = Payout::query()
        ->where('transaction_id', $tx->id)
        ->where('type', PayoutType::Refund)
        ->first();

    expect($tx->status)->toBe(TransactionStatus::RefundPending)
        ->and($tx->cancellation_reason)->toBe('Stok barang rusak saat pengecekan akhir.')
        ->and($refundPayout)->not->toBeNull()
        ->and($refundPayout->recipient_id)->toBe($buyer->id)
        ->and((float) $refundPayout->amount)->toBe(315000.0)
        ->and($refundPayout->status)->toBe(PayoutStatus::Pending)
        ->and($buyer->unreadAppNotificationsCount())->toBeGreaterThanOrEqual(1)
        ->and($admin->unreadAppNotificationsCount())->toBe(1);
});

test('seller can update shipment tracking number and proof while shipped', function (): void {
    Storage::fake('local');

    $seller = User::factory()->seller()->create();
    $otherSeller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHour(),
    ]);

    $oldProof = UploadedFile::fake()->image('old-resi.jpg')->storeAs("shipment-proofs/{$tx->id}", 'old.jpg', 'local');

    $tx->shipment()->create([
        'courier_name' => 'JNE',
        'tracking_number' => 'JNE-SALAH-001',
        'shipped_date' => now()->toDateString(),
        'proof_path' => $oldProof,
        'recorded_by' => $seller->id,
    ]);

    $this->actingAs($otherSeller)
        ->put(route('seller.transactions.shipment.update', $tx), [
            'courier_name' => 'SiCepat',
            'tracking_number' => 'SC-999999',
            'shipped_date' => now()->toDateString(),
        ])
        ->assertForbidden();

    $newProof = UploadedFile::fake()->image('new-resi.png');

    $this->actingAs($seller)
        ->put(route('seller.transactions.shipment.update', $tx), [
            'courier_name' => 'SiCepat',
            'tracking_number' => 'SC-999999',
            'shipped_date' => now()->toDateString(),
            'notes' => 'Koreksi nomor resi',
            'proof' => $newProof,
        ])
        ->assertRedirect(route('seller.transactions.show', $tx));

    $shipment = $tx->shipment()->first();

    expect($shipment->courier_name)->toBe('SiCepat')
        ->and($shipment->tracking_number)->toBe('SC-999999')
        ->and($shipment->notes)->toBe('Koreksi nomor resi')
        ->and($shipment->proof_path)->not->toBe($oldProof)
        ->and($buyer->unreadAppNotificationsCount())->toBe(1);

    Storage::disk('local')->assertMissing($oldProof);
    Storage::disk('local')->assertExists($shipment->proof_path);
});

test('seller can confirm receipt of processed payout and report issue when not received', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $otherSeller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $bank = UserBankAccount::create([
        'user_id' => $seller->id,
        'bank_name' => 'Mandiri',
        'account_number' => '9876543210',
        'account_holder_name' => $seller->name,
        'is_primary' => true,
    ]);

    $tx1 = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Completed,
    ]);

    $payout1 = Payout::create([
        'transaction_id' => $tx1->id,
        'recipient_id' => $seller->id,
        'bank_account_id' => $bank->id,
        'amount' => 250000,
        'type' => PayoutType::Payout,
        'status' => PayoutStatus::Processed,
        'reference' => 'TRF-001',
        'processed_by' => $admin->id,
        'processed_at' => now(),
    ]);

    // Other seller cannot confirm
    $this->actingAs($otherSeller)
        ->post(route('seller.payouts.confirm', $payout1))
        ->assertForbidden();

    // Seller confirms receipt
    $this->actingAs($seller)
        ->post(route('seller.payouts.confirm', $payout1), [
            'notes' => 'Dana masuk sesuai mutasi.',
        ])
        ->assertRedirect();

    $payout1->refresh();
    expect($payout1->isConfirmedByRecipient())->toBeTrue()
        ->and($payout1->recipient_confirmation_notes)->toBe('Dana masuk sesuai mutasi.')
        ->and($admin->unreadAppNotificationsCount())->toBe(1);

    // Cannot confirm twice
    $this->actingAs($seller)
        ->post(route('seller.payouts.confirm', $payout1))
        ->assertForbidden();

    // Test reporting issue on a second processed payout
    $tx2 = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Completed,
    ]);

    $payout2 = Payout::create([
        'transaction_id' => $tx2->id,
        'recipient_id' => $seller->id,
        'bank_account_id' => $bank->id,
        'amount' => 150000,
        'type' => PayoutType::Payout,
        'status' => PayoutStatus::Processed,
        'reference' => 'TRF-002',
        'processed_by' => $admin->id,
        'processed_at' => now(),
    ]);

    $this->actingAs($seller)
        ->post(route('seller.payouts.report', $payout2), [
            'reason' => 'Sudah dicek di m-banking Mandiri namun dana belum masuk.',
        ])
        ->assertRedirect();

    $payout2->refresh();
    expect($payout2->isReportedByRecipient())->toBeTrue()
        ->and($payout2->recipient_report_reason)->toBe('Sudah dicek di m-banking Mandiri namun dana belum masuk.')
        ->and($admin->unreadAppNotificationsCount())->toBe(2);

    // Cannot report twice
    $this->actingAs($seller)
        ->post(route('seller.payouts.report', $payout2), [
            'reason' => 'Laporan ulang kedua kali.',
        ])
        ->assertForbidden();
});

test('seller can directly accept buyer refund dispute without waiting for admin', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $otherSeller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    UserBankAccount::create([
        'user_id' => $buyer->id,
        'bank_name' => 'BRI',
        'account_number' => '5556667778',
        'account_holder_name' => $buyer->name,
        'is_primary' => true,
    ]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 200000,
        'fee_amount' => 0,
        'total_amount' => 200000,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $tx->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang tidak sesuai',
        'description' => 'Warna barang yang dikirim berbeda.',
        'status' => DisputeStatus::Open,
    ]);

    // Buyer and other seller cannot accept
    $this->actingAs($buyer)
        ->post(route('seller.disputes.accept', $dispute))
        ->assertForbidden();

    $this->actingAs($otherSeller)
        ->post(route('seller.disputes.accept', $dispute))
        ->assertForbidden();

    // Seller sees the accept button on dispute page
    $this->actingAs($seller)
        ->get(route('disputes.show', $dispute))
        ->assertOk()
        ->assertSee('Setujui Refund Pembeli');

    // Seller accepts refund
    $this->actingAs($seller)
        ->post(route('seller.disputes.accept', $dispute), [
            'seller_notes' => 'Maaf salah kirim warna, saya setuju refund penuh.',
        ])
        ->assertRedirect(route('disputes.show', $dispute));

    $dispute->refresh();
    $tx->refresh();

    $refundPayout = Payout::query()
        ->where('transaction_id', $tx->id)
        ->where('type', PayoutType::Refund)
        ->first();

    expect($dispute->status)->toBe(DisputeStatus::ResolvedBuyer)
        ->and($dispute->resolved_by)->toBe($seller->id)
        ->and($dispute->resolution_decision)->toContain('Maaf salah kirim warna')
        ->and($tx->status)->toBe(TransactionStatus::RefundPending)
        ->and($refundPayout)->not->toBeNull()
        ->and($refundPayout->recipient_id)->toBe($buyer->id)
        ->and((float) $refundPayout->amount)->toBe(200000.0)
        ->and($buyer->unreadAppNotificationsCount())->toBeGreaterThanOrEqual(1)
        ->and($admin->unreadAppNotificationsCount())->toBe(1);
});
