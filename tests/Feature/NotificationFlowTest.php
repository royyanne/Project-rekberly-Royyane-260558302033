<?php

use App\Enums\TransactionStatus;
use App\Models\AppNotification;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('notifications are created and unread badges increment across transaction, proof upload, and admin approval', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    // 1. Seller creates transaction -> Seller & Buyer receive notifications
    $this->actingAs($seller)->post(route('seller.transactions.store'), [
        'title' => 'Monitor Gaming 27 Inch',
        'description' => 'Kondisi baru segel resmi.',
        'amount' => 3200000,
        'buyer_name' => $buyer->name,
        'buyer_email' => $buyer->email,
        'buyer_phone' => '081234567890',
        'approval_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'payment_deadline' => now()->addDays(4)->format('Y-m-d H:i:s'),
    ])->assertRedirect();

    $tx = Transaction::firstOrFail();

    expect($buyer->unreadAppNotificationsCount())->toBe(1);
    expect($seller->unreadAppNotificationsCount())->toBe(1);

    $this->actingAs($buyer)
        ->get(route('buyer.dashboard'))
        ->assertOk()
        ->assertSee('Notifikasi (1)');

    // 2. Buyer approves -> Seller receives notification
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.approve', $tx), [
            'shipping_address' => 'Jl. Sudirman No. 10, Jakarta Pusat',
        ])
        ->assertRedirect();

    expect($seller->unreadAppNotificationsCount())->toBe(2);

    // 3. Buyer uploads QRIS proof -> Admin receives notification
    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.upload-proof', $tx), [
            'proof' => UploadedFile::fake()->image('qris-proof.jpg'),
        ])
        ->assertRedirect();

    expect($admin->unreadAppNotificationsCount())->toBe(1);
    $adminNotif = AppNotification::where('user_id', $admin->id)->firstOrFail();
    expect($adminNotif->type)->toBe('payment_verifying');
    expect($adminNotif->action_url)->toBe(route('admin.payments.index'));

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Notifikasi (1)');

    // 4. Admin approves payment -> Seller & Buyer receive payment_paid notifications
    $payment = Payment::where('transaction_id', $tx->id)->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.payments.approve', $payment))
        ->assertRedirect();

    expect($tx->fresh()->status)->toBe(TransactionStatus::Paid);
    expect($seller->unreadAppNotificationsCount())->toBe(3);
    expect($buyer->unreadAppNotificationsCount())->toBe(3);
});

test('notification center filters unread, marks read, and enforces ownership policy', function (): void {
    $buyer = User::factory()->buyer()->create();
    $otherUser = User::factory()->buyer()->create();

    $n1 = AppNotification::create([
        'user_id' => $buyer->id,
        'type' => 'payment_paid',
        'title' => 'Pembayaran Berhasil',
        'message' => 'Pembayaran Anda berhasil diverifikasi.',
        'action_url' => route('buyer.dashboard'),
    ]);

    $n2 = AppNotification::create([
        'user_id' => $buyer->id,
        'type' => 'order_shipped',
        'title' => 'Pesanan Dikirim',
        'message' => 'Pesanan Anda sedang dikirim.',
        'read_at' => now(),
    ]);

    // Filter unread shows only n1 in the paginated notification center list
    $this->actingAs($buyer)
        ->get(route('notifications.index', ['filter' => 'unread']))
        ->assertOk()
        ->assertSee('Pembayaran Berhasil')
        ->assertViewHas('notifications', fn ($items): bool => $items->count() === 1 && $items->first()->id === $n1->id);

    // Other user cannot mark buyer's notification as read
    $this->actingAs($otherUser)
        ->post(route('notifications.read', $n1))
        ->assertForbidden();

    // Buyer marks n1 as read and redirects to action_url
    $this->actingAs($buyer)
        ->post(route('notifications.read', $n1))
        ->assertRedirect(route('buyer.dashboard'));

    expect($n1->fresh()->isRead())->toBeTrue();
    expect($buyer->unreadAppNotificationsCount())->toBe(0);

    // Mark all read works cleanly
    AppNotification::create([
        'user_id' => $buyer->id,
        'type' => 'dispute_opened',
        'title' => 'Sengketa Dibuka',
        'message' => 'Ada sengketa baru.',
    ]);

    expect($buyer->unreadAppNotificationsCount())->toBe(1);

    $this->actingAs($buyer)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($buyer->unreadAppNotificationsCount())->toBe(0);
});
