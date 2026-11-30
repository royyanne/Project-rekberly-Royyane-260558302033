<?php

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seller can create transaction and generate secure invitation link', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create(['email' => 'buyer@example.com']);

    $response = $this->actingAs($seller)->post(route('seller.transactions.store'), [
        'title' => 'Laptop ThinkPad X1',
        'description' => 'Kondisi sangat mulus, RAM 16GB SSD 512GB.',
        'amount' => 8500000,
        'buyer_name' => $buyer->name,
        'buyer_email' => $buyer->email,
        'buyer_phone' => '08123456789',
        'approval_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'payment_deadline' => now()->addDays(4)->format('Y-m-d H:i:s'),
        'terms' => 'Garansi 3 hari',
    ]);

    $tx = Transaction::firstOrFail();
    $response->assertRedirect(route('seller.transactions.show', $tx));

    expect($tx->status)->toBe(TransactionStatus::WaitingBuyer);
    expect(strlen($tx->invitation_token))->toBe(64);
    expect($tx->seller_id)->toBe($seller->id);
    expect($tx->buyer_id)->toBe($buyer->id);
});

test('buyer can open invitation and approve or reject transaction', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $this->actingAs($buyer)
        ->get($tx->invitationUrl())
        ->assertOk()
        ->assertSee($tx->code);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.approve', $tx), [
            'shipping_address' => 'Jl. Sudirman No. 10, Jakarta Pusat',
        ])
        ->assertRedirect(route('buyer.transactions.pay', $tx));

    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    $tx2 = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.reject', $tx2), ['rejection_reason' => 'Harga tidak cocok'])
        ->assertRedirect(route('buyer.transactions.show', $tx2));

    expect($tx2->fresh()->status)->toBe(TransactionStatus::Rejected);
});

test('expired invitation cannot be approved and unauthorized buyer cannot access transaction', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create(['email' => 'intended@example.com']);
    $otherBuyer = User::factory()->buyer()->create(['email' => 'other@example.com']);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => null,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingBuyer,
        'approval_deadline' => now()->subHour(),
    ]);

    $this->actingAs($otherBuyer)
        ->get($tx->invitationUrl())
        ->assertForbidden();

    $this->actingAs($otherBuyer)
        ->post(route('buyer.transactions.approve', $tx), [
            'shipping_address' => 'Jl. Sudirman No. 10, Jakarta Pusat',
        ])
        ->assertForbidden();

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.approve', $tx), [
            'shipping_address' => 'Jl. Sudirman No. 10, Jakarta Pusat',
        ])
        ->assertSessionHasErrors('invitation');

    expect($tx->fresh()->status)->toBe(TransactionStatus::Expired);
});
