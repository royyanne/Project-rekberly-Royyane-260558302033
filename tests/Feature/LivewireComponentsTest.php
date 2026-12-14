<?php

use App\Enums\TransactionStatus;
use App\Livewire\NotificationBell;
use App\Livewire\SupportChat;
use App\Livewire\TransactionChat;
use App\Models\AppNotification;
use App\Models\SupportMessage;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('notification bell displays unread notifications and marks them read without page reload', function (): void {
    $user = User::factory()->buyer()->create();
    $otherUser = User::factory()->buyer()->create();

    $notif1 = AppNotification::create([
        'user_id' => $user->id,
        'type' => 'order_shipped',
        'title' => 'Pesanan Dikirim',
        'message' => 'Pesanan Anda sedang dalam perjalanan.',
        'action_url' => route('buyer.dashboard'),
    ]);

    $notif2 = AppNotification::create([
        'user_id' => $user->id,
        'type' => 'transaction_message',
        'title' => 'Pesan Baru',
        'message' => 'Ada pesan baru dari penjual.',
        'action_url' => null,
    ]);

    $otherNotif = AppNotification::create([
        'user_id' => $otherUser->id,
        'type' => 'order_shipped',
        'title' => 'Notif Orang Lain',
        'message' => 'Tidak boleh diakses.',
    ]);

    // Mark single notification read (without action_url stays on page)
    Livewire::actingAs($user)
        ->test(NotificationBell::class)
        ->assertSee('Notifikasi (2)')
        ->assertSee('Pesanan Dikirim')
        ->call('markRead', $notif2->id)
        ->assertSee('Notifikasi (1)');

    expect($notif2->fresh()->isRead())->toBeTrue();

    // Cannot mark another user's notification read
    Livewire::actingAs($user)
        ->test(NotificationBell::class)
        ->call('markRead', $otherNotif->id)
        ->assertForbidden();

    // Mark all read
    Livewire::actingAs($user)
        ->test(NotificationBell::class)
        ->call('markAllRead')
        ->assertSee('Notifikasi (0)');

    expect($notif1->fresh()->isRead())->toBeTrue();
});

test('transaction chat sends message with attachment via livewire and notifies counterparty', function (): void {
    Storage::fake('local');

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $outsider = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Paid,
    ]);

    // Outsider cannot mount component
    Livewire::actingAs($outsider)
        ->test(TransactionChat::class, ['transaction' => $tx])
        ->assertForbidden();

    // Validation requires message or attachment
    Livewire::actingAs($seller)
        ->test(TransactionChat::class, ['transaction' => $tx])
        ->set('message', '')
        ->call('sendMessage')
        ->assertHasErrors(['message' => 'required_without']);

    // Seller sends message with image attachment
    $file = UploadedFile::fake()->image('bukti-akun.png');

    Livewire::actingAs($seller)
        ->test(TransactionChat::class, ['transaction' => $tx, 'accent' => 'emerald'])
        ->set('message', 'Berikut bukti serah terima akun.')
        ->set('attachment', $file)
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSet('message', '')
        ->assertSee('Berikut bukti serah terima akun.');

    $savedMessage = $tx->messages()->first();

    expect($savedMessage)->not->toBeNull()
        ->and($savedMessage->message)->toBe('Berikut bukti serah terima akun.')
        ->and($savedMessage->attachment_path)->not->toBeNull()
        ->and($buyer->unreadAppNotificationsCount())->toBe(1);

    Storage::disk('local')->assertExists($savedMessage->attachment_path);
});

test('support chat sends livewire messages and blocks admins from user component', function (): void {
    $buyer = User::factory()->buyer()->create();
    $admin = User::factory()->admin()->create();

    // Admin blocked from user support chat component
    Livewire::actingAs($admin)
        ->test(SupportChat::class)
        ->assertForbidden();

    // Incoming admin message is marked read when buyer mounts component
    $adminMsg = SupportMessage::create([
        'user_id' => $buyer->id,
        'sender_id' => $admin->id,
        'message' => 'Halo, ada yang bisa dibantu?',
        'is_read_by_admin' => true,
        'is_read_by_user' => false,
    ]);

    Livewire::actingAs($buyer)
        ->test(SupportChat::class)
        ->assertSee('Halo, ada yang bisa dibantu?')
        ->set('message', 'Saya butuh bantuan verifikasi QRIS.')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->assertSet('message', '')
        ->assertSee('Saya butuh bantuan verifikasi QRIS.');

    expect($adminMsg->fresh()->is_read_by_user)->toBeTrue()
        ->and(SupportMessage::query()->where('user_id', $buyer->id)->count())->toBe(2);
});
