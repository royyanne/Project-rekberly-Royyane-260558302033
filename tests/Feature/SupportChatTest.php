<?php

use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('buyer and seller can send support messages to admin and only see their own chat room', function () {
    $buyer = User::factory()->buyer()->create(['name' => 'Buyer Satu']);
    $seller = User::factory()->seller()->create(['name' => 'Seller Satu']);

    $this->actingAs($buyer)
        ->get(route('support.chat'))
        ->assertOk()
        ->assertSee('Tim Bantuan Admin REKBERLY');

    $this->actingAs($buyer)
        ->post(route('support.chat.store'), [
            'message' => 'Halo Admin, pembayaran saya butuh bantuan.',
        ])
        ->assertRedirect();

    $this->actingAs($seller)
        ->post(route('support.chat.store'), [
            'message' => 'Halo Admin, kapan dana cair?',
        ])
        ->assertRedirect();

    $buyerMessages = $this->actingAs($buyer)
        ->getJson(route('support.chat.messages'))
        ->assertOk()
        ->json('messages');

    expect($buyerMessages)->toHaveCount(1)
        ->and($buyerMessages[0]['message'])->toBe('Halo Admin, pembayaran saya butuh bantuan.');

    $sellerMessages = $this->actingAs($seller)
        ->getJson(route('support.chat.messages'))
        ->assertOk()
        ->json('messages');

    expect($sellerMessages)->toHaveCount(1)
        ->and($sellerMessages[0]['message'])->toBe('Halo Admin, kapan dana cair?');

    $this->actingAs($buyer)
        ->get(route('admin.support-chats.index'))
        ->assertForbidden();
});

test('admin can view user support chats, reply with notification, and update read status', function () {
    $admin = User::factory()->admin()->create(['name' => 'Admin CS']);
    $buyer = User::factory()->buyer()->create(['name' => 'Buyer Dua']);

    $msg = SupportMessage::create([
        'user_id' => $buyer->id,
        'sender_id' => $buyer->id,
        'message' => 'Saya ingin menanyakan status transaksi.',
        'is_read_by_admin' => false,
        'is_read_by_user' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.support-chats.index', ['user' => $buyer->id]))
        ->assertOk()
        ->assertSee('Buyer Dua')
        ->assertSee('Saya ingin menanyakan status transaksi.');

    expect($msg->fresh()->is_read_by_admin)->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.support-chats.store', $buyer), [
            'message' => 'Halo Buyer Dua, sedang kami cek ya.',
        ])
        ->assertRedirect(route('admin.support-chats.index', ['user' => $buyer->id]));

    $reply = SupportMessage::where('sender_id', $admin->id)->firstOrFail();

    expect($reply->is_read_by_user)->toBeFalse()
        ->and($buyer->unreadSupportMessagesCount())->toBe(1)
        ->and($buyer->unreadAppNotificationsCount())->toBe(1);

    $this->actingAs($buyer)
        ->get(route('support.chat'))
        ->assertOk()
        ->assertSee('Halo Buyer Dua, sedang kami cek ya.');

    expect($reply->fresh()->is_read_by_user)->toBeTrue()
        ->and($buyer->unreadSupportMessagesCount())->toBe(0);
});
