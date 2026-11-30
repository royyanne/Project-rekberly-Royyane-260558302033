<?php

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seller can record shipment and buyer can confirm receipt', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $otherBuyer = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Paid,
    ]);

    // Buyer cannot confirm before shipment
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.confirm', $tx))
        ->assertForbidden();

    // Seller records shipment
    $this->actingAs($seller)
        ->post(route('seller.transactions.shipment.store', $tx), [
            'courier_name' => 'JNE Express',
            'tracking_number' => 'JNE123456789',
            'shipped_date' => now()->toDateString(),
            'notes' => 'Packing aman',
        ])
        ->assertRedirect(route('seller.transactions.show', $tx));

    expect($tx->fresh()->status)->toBe(TransactionStatus::Shipped);

    // Buyer sees shipment info
    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $tx))
        ->assertOk()
        ->assertSee('JNE123456789');

    // Unauthorized user cannot confirm receipt
    $this->actingAs($otherBuyer)
        ->post(route('buyer.transactions.confirm', $tx))
        ->assertForbidden();

    // Buyer confirms receipt
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.confirm', $tx), ['notes' => 'Barang sesuai'])
        ->assertRedirect(route('buyer.transactions.show', $tx));

    expect($tx->fresh()->status)->toBe(TransactionStatus::Completed);
});
