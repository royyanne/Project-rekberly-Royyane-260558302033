<?php

use App\Enums\DisputeStatus;
use App\Enums\TransactionStatus;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('refund bank and e-wallet section is shown on buyer refunds page and not on profile page', function (): void {
    $buyer = User::factory()->buyer()->create();
    $seller = User::factory()->seller()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($buyer)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Rekening & E-Wallet Tujuan Refund', false);

    $this->actingAs($seller)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Rekening & E-Wallet Tujuan Refund', false);

    $this->actingAs($admin)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertDontSee('Rekening & E-Wallet Tujuan Refund', false);

    $this->actingAs($buyer)
        ->get(route('buyer.refunds.index'))
        ->assertOk()
        ->assertSee('Rekening & E-Wallet Tujuan Refund', false)
        ->assertSee('Pengembalian Dana');
});

test('buyer can add e-wallet refund account, set default primary, and see it in refund flow', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $otherBuyer = User::factory()->buyer()->create();

    // Add first account (BCA)
    $this->actingAs($buyer)
        ->post(route('profile.bank-accounts.store'), [
            'current_password' => 'password',
            'bank_name' => 'BCA',
            'account_number' => '1122334455',
            'account_holder_name' => $buyer->name,
        ])
        ->assertRedirect();

    // Add second account (DANA E-Wallet)
    $this->actingAs($buyer)
        ->post(route('profile.bank-accounts.store'), [
            'current_password' => 'password',
            'bank_name' => 'DANA',
            'account_number' => '081234567890',
            'account_holder_name' => $buyer->name,
        ])
        ->assertRedirect();

    $danaAccount = UserBankAccount::where('user_id', $buyer->id)->where('bank_name', 'DANA')->firstOrFail();

    // Outsider cannot set primary
    $this->actingAs($otherBuyer)
        ->patch(route('profile.bank-accounts.primary', $danaAccount), [
            'current_password' => 'password',
        ])
        ->assertForbidden();

    // Buyer sets DANA as primary Default Refund
    $this->actingAs($buyer)
        ->patch(route('profile.bank-accounts.primary', $danaAccount), [
            'current_password' => 'password',
        ])
        ->assertRedirect();

    expect($danaAccount->fresh()->is_primary)->toBeTrue();

    // Admin resolves dispute for buyer -> refund payout uses DANA account
    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 300000,
        'fee_amount' => 0,
        'total_amount' => 300000,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $tx->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang tidak dikirim',
        'description' => 'Penjual tidak mengirim barang melebihi batas waktu.',
        'status' => DisputeStatus::Open,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedBuyer->value,
            'admin_notes' => 'Tidak ada resi.',
            'resolution_decision' => 'Dana dikembalikan ke Pembeli.',
        ])
        ->assertRedirect();

    $this->actingAs($buyer)
        ->get(route('buyer.refunds.index'))
        ->assertOk()
        ->assertSee('DANA')
        ->assertSee('081234567890');

    $this->actingAs($admin)
        ->get(route('admin.payouts.index'))
        ->assertOk()
        ->assertSee('DANA')
        ->assertSee('081234567890');
});

test('buyer dashboard displays active escrow and quick join redirects to transaction', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $txActive = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'amount' => 500000,
        'fee_amount' => 0,
        'total_amount' => 500000,
        'status' => TransactionStatus::Paid,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.dashboard'))
        ->assertOk()
        ->assertSee('500.000');

    $this->actingAs($buyer)
        ->post(route('buyer.quick-join'), ['reference' => $txActive->code])
        ->assertRedirect(route('buyer.transactions.show', $txActive));
});
