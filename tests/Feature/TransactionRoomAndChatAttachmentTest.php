<?php

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\TransactionMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('public transaction room interactive preview renders cyber gaming layout and role simulation', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('transaction-room.preview'), false);

    $this->get(route('transaction-room.preview'))
        ->assertOk()
        ->assertSee('#RB-20489')
        ->assertSee('Kesepakatan Dibuat')
        ->assertSee('Pembayaran QRIS')
        ->assertSee('Penyerahan Produk/Akun')
        ->assertSee('Konfirmasi & Dana Cair', false)
        ->assertSee('@digital_store')
        ->assertSee('Diawasi Sistem Rekber')
        ->assertSee('Pembayaran sebesar Rp 352.500 via QRIS telah diverifikasi. Dana aman ditahan oleh REKBERLY. Penjual dipersilakan menyerahkan data akun.')
        ->assertSee('DANA DITAHAN AMAN OLEH REKBERLY')
        ->assertSee('Konfirmasi Pesanan Sesuai & Cairkan Dana')
        ->assertSee('Ajukan Komplain / Sengketa')
        ->assertSee('Tandai Pesanan Sudah Dikirim');
});

test('transaction participants can upload and view chat screenshot attachments while outsiders are blocked', function (): void {
    Storage::fake('local');

    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $outsider = User::factory()->buyer()->create();

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Paid,
    ]);

    $otherTransaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Paid,
    ]);

    $screenshot = UploadedFile::fake()->image('bukti-akun.png', 640, 480);

    $this->actingAs($seller)
        ->post(route('transactions.messages.store', $transaction), [
            'attachment' => $screenshot,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $chatMessage = TransactionMessage::query()
        ->where('transaction_id', $transaction->id)
        ->latest('id')
        ->firstOrFail();

    expect($chatMessage->attachment_path)->not->toBeNull()
        ->and($chatMessage->message)->toBe('');

    Storage::disk('local')->assertExists($chatMessage->attachment_path);

    $attachmentUrl = route('transactions.messages.attachment', [$transaction, $chatMessage]);

    $this->actingAs($buyer)
        ->getJson(route('transactions.messages.index', $transaction))
        ->assertOk()
        ->assertJsonPath('messages.0.attachment_url', $attachmentUrl)
        ->assertJsonPath('messages.0.is_image', true);

    $this->actingAs($buyer)
        ->get($attachmentUrl)
        ->assertOk();

    $this->actingAs($seller)
        ->get($attachmentUrl)
        ->assertOk();

    $this->actingAs($outsider)
        ->get($attachmentUrl)
        ->assertForbidden();

    $this->actingAs($buyer)
        ->get(route('transactions.messages.attachment', [$otherTransaction, $chatMessage]))
        ->assertNotFound();
});

test('authenticated buyer and seller transaction rooms display escrow status card stepper and contextual actions', function (): void {
    $seller = User::factory()->seller()->create(['name' => 'Digital Store']);
    $buyer = User::factory()->buyer()->create(['name' => 'Budi Gaming']);

    $paidTransaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'amount' => 350000,
        'fee_amount' => 2500,
        'total_amount' => 352500,
        'status' => TransactionStatus::Paid,
        'paid_at' => now(),
    ]);

    $this->actingAs($seller)
        ->get(route('seller.transactions.show', $paidTransaction))
        ->assertOk()
        ->assertSee('Kesepakatan Dibuat')
        ->assertSee('Pembayaran QRIS')
        ->assertSee('Penyerahan Produk/Akun')
        ->assertSee('Konfirmasi & Dana Cair')
        ->assertSee('Diawasi Sistem Rekber')
        ->assertSee('DANA DITAHAN AMAN OLEH REKBERLY')
        ->assertSee('Tandai Pesanan Sudah Dikirim');

    $paidTransaction->update([
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now(),
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $paidTransaction))
        ->assertOk()
        ->assertSee('Diawasi Sistem Rekber')
        ->assertSee('DANA DITAHAN AMAN OLEH REKBERLY')
        ->assertSee('Konfirmasi Pesanan Sesuai & Cairkan Dana')
        ->assertSee('Ajukan Komplain / Sengketa');
});

test('mecha hud theme assets and interactive command center elements render across public, auth, and role dashboards', function (): void {
    expect(file_exists(public_path('css/mecha-hud.css')))->toBeTrue()
        ->and(file_exists(public_path('js/mecha-hud.js')))->toBeTrue();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('css/mecha-hud.css')
        ->assertSee('js/mecha-hud.js')
        ->assertSee('cyber-grid-bg')
        ->assertSee('hud-card');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('css/mecha-hud.css')
        ->assertSee('cyber-grid-bg')
        ->assertSee('hud-card');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('css/mecha-hud.css')
        ->assertSee('hud-scanline-card')
        ->assertSee('data-hud-counter')
        ->assertSee('hud-bar-fill');

    $this->actingAs($seller)
        ->get(route('seller.dashboard'))
        ->assertOk()
        ->assertSee('hud-card')
        ->assertSee('data-hud-counter');

    $this->actingAs($buyer)
        ->get(route('buyer.dashboard'))
        ->assertOk()
        ->assertSee('hud-card')
        ->assertSee('data-hud-counter');
});
