<?php

use App\Enums\DisputeStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Models\Dispute;
use App\Models\Payout;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('seller can manage payout account and it appears on admin payouts queue', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $admin = User::factory()->admin()->create();

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Completed,
    ]);

    $payout = Payout::create([
        'transaction_id' => $transaction->id,
        'recipient_id' => $seller->id,
        'amount' => $transaction->amount,
        'type' => PayoutType::Payout,
        'status' => PayoutStatus::WaitingBankAccount,
    ]);

    $this->actingAs($seller)
        ->get(route('seller.payouts.index'))
        ->assertOk()
        ->assertSee('Rekening & E-Wallet Pencairan Utama', false);

    $this->actingAs($seller)
        ->post(route('profile.bank-accounts.store'), [
            'current_password' => 'password',
            'bank_name' => 'BCA',
            'account_number' => '8899001122',
            'account_holder_name' => 'Toko Jaya Seller',
            'is_primary' => '1',
        ])
        ->assertRedirect();

    $payout->refresh();

    expect($payout->status)->toBe(PayoutStatus::Pending)
        ->and($payout->bankAccount?->account_number)->toBe('8899001122');

    $this->actingAs($admin)
        ->get(route('admin.payouts.index'))
        ->assertOk()
        ->assertSee('8899001122')
        ->assertSee('Toko Jaya Seller');
});

test('buyer and seller can view printable receipt and admin can export filtered csv', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $admin = User::factory()->admin()->create();

    $completedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-CSV-COMP',
        'title' => 'Kamera Mirrorless Sony',
        'status' => TransactionStatus::Completed,
    ]);

    Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-CSV-WAIT',
        'title' => 'Tripod Aluminium',
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $this->actingAs($buyer)
        ->get(route('transactions.receipt', $completedTx))
        ->assertOk()
        ->assertSee('RKB-CSV-COMP')
        ->assertSee('TERVERIFIKASI REKBERLY');

    $this->actingAs($seller)
        ->get(route('transactions.receipt', $completedTx))
        ->assertOk()
        ->assertSee('RKB-CSV-COMP');

    $response = $this->actingAs($admin)
        ->get(route('admin.transactions.export', ['status' => TransactionStatus::Completed->value]));

    $response->assertOk();
    $content = $response->streamedContent();

    expect($content)->toContain('RKB-CSV-COMP')
        ->and($content)->not->toContain('RKB-CSV-WAIT');
});

test('auto complete command completes overdue shipped transactions and skips disputed or recent ones', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    PlatformSetting::updateOrCreate(
        ['key' => 'auto_complete_hours'],
        ['value' => '48', 'type' => 'integer'],
    );

    $overdueShipped = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHours(50),
    ]);

    $recentShipped = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHours(12),
    ]);

    $disputedShipped = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHours(60),
    ]);

    Dispute::create([
        'transaction_id' => $disputedShipped->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang rusak',
        'description' => 'Barang mengalami kerusakan saat tiba di tujuan.',
        'status' => DisputeStatus::Open,
    ]);

    $this->artisan('transactions:auto-complete')->assertExitCode(0);

    expect($overdueShipped->fresh()->status)->toBe(TransactionStatus::Completed)
        ->and(Payout::where('transaction_id', $overdueShipped->id)->where('type', PayoutType::Payout)->exists())->toBeTrue()
        ->and($recentShipped->fresh()->status)->toBe(TransactionStatus::Shipped)
        ->and($disputedShipped->fresh()->status)->toBe(TransactionStatus::Shipped);
});

test('buyer can submit seller review once on completed transaction and trust badge is shown', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $transaction = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Completed,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.reviews.store', $transaction), [
            'rating' => 5,
            'comment' => 'Pengiriman cepat dan barang original.',
        ])
        ->assertRedirect();

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.reviews.store', $transaction), [
            'rating' => 1,
            'comment' => 'Ulasan ganda harus ditolak.',
        ])
        ->assertSessionHasErrors('rating');

    expect($transaction->fresh()->review)->not->toBeNull()
        ->and($transaction->fresh()->review->rating)->toBe(5);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $transaction))
        ->assertOk()
        ->assertSee('5.0 (1 Transaksi Selesai)')
        ->assertSee('Pengiriman cepat dan barang original.');
});

test('buyer ux micro features render countdown, shipment actions, refund warning, and repeat order', function () {
    $seller = User::factory()->seller()->create(['phone' => '081234567890']);
    $buyer = User::factory()->buyer()->create();

    $waitingTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
        'payment_deadline' => now()->addHours(2),
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $waitingTx))
        ->assertOk()
        ->assertSee('Sisa Waktu Bayar:');

    $shippedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
        'shipped_at' => now()->subHours(2),
    ]);

    $shippedTx->shipment()->create([
        'courier_name' => 'JNE',
        'tracking_number' => 'JNE123456789',
        'shipped_date' => now()->toDateString(),
        'recorded_by' => $seller->id,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $shippedTx))
        ->assertOk()
        ->assertSee('Salin Resi')
        ->assertSee('Lacak Paket')
        ->assertSee('JNE123456789');

    $this->actingAs($buyer)
        ->get(route('disputes.create', $shippedTx))
        ->assertOk()
        ->assertSee('Atur Rekening Refund Sekarang');

    $completedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-REPEAT-01',
        'status' => TransactionStatus::Completed,
    ]);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.index'))
        ->assertOk()
        ->assertSee('Hubungi / Order Lagi')
        ->assertSee('https://wa.me/6281234567890', false);
});

test('seller productivity features duplicate prefill fee bearer whatsapp invite and dashboard reviews', function () {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    PlatformSetting::updateOrCreate(
        ['key' => 'default_fee_percentage'],
        ['value' => '2', 'type' => 'integer'],
    );

    $originalTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'buyer_phone' => '081298765432',
        'title' => 'Laptop Gaming RTX',
        'description' => 'Kondisi mulus lengkap dengan dus dan charger.',
        'amount' => 1000000,
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $this->actingAs($seller)
        ->get(route('seller.transactions.show', $originalTx))
        ->assertOk()
        ->assertSee('Kirim via WhatsApp')
        ->assertSee('https://wa.me/6281298765432', false)
        ->assertSee('Buat Ulang');

    $this->actingAs($seller)
        ->get(route('seller.transactions.index'))
        ->assertOk()
        ->assertSee('Buat Ulang');

    $this->actingAs($seller)
        ->get(route('seller.transactions.create', [
            'title' => $originalTx->title,
            'description' => $originalTx->description,
            'amount' => 1000000,
            'fee_bearer' => 'seller',
        ]))
        ->assertOk()
        ->assertSee('Laptop Gaming RTX')
        ->assertSee('Estimasi Dana Bersih Penjual');

    $this->actingAs($seller)
        ->post(route('seller.transactions.store'), [
            'title' => 'Laptop Gaming RTX Batch 2',
            'description' => 'Kondisi mulus lengkap dengan dus dan charger.',
            'amount' => 1000000,
            'fee_bearer' => 'seller',
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'buyer_phone' => '081298765432',
            'approval_deadline' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'payment_deadline' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    $newTx = Transaction::where('title', 'Laptop Gaming RTX Batch 2')->firstOrFail();
    expect((float) $newTx->fee_amount)->toBe(20000.0)
        ->and((float) $newTx->total_amount)->toBe(1000000.0);

    $completedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'title' => 'Monitor 4K Dell',
        'status' => TransactionStatus::Completed,
    ]);

    $completedTx->review()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'rating' => 5,
        'comment' => 'Penjual sangat responsif dan amanah.',
    ]);

    $this->actingAs($seller)
        ->get(route('seller.dashboard'))
        ->assertOk()
        ->assertSee('Reputasi & Ulasan Pembeli', false)
        ->assertSee('5.0')
        ->assertSee('1 Ulasan')
        ->assertSee('Penjual sangat responsif dan amanah.');
});

test('admin analytics, shipment proof upload, search filters, and live polling endpoints work', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create(['name' => 'Seller Terpercaya']);
    $buyer = User::factory()->buyer()->create();

    $paidTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-SEARCH-99',
        'title' => 'PlayStation 5 Slim',
        'amount' => 7000000,
        'fee_amount' => 70000,
        'total_amount' => 7070000,
        'status' => TransactionStatus::Paid,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Total GMV Terverifikasi')
        ->assertSee('Dana Tertahan (Escrow Hold)')
        ->assertSee('Tren Transaksi 6 Bulan Terakhir');

    $proofFile = UploadedFile::fake()->image('packing.jpg');
    $this->actingAs($seller)
        ->post(route('seller.transactions.shipment.store', $paidTx), [
            'courier_name' => 'SiCepat',
            'tracking_number' => 'SC99887766',
            'shipped_date' => now()->toDateString(),
            'notes' => 'Packing aman',
            'proof' => $proofFile,
        ])
        ->assertRedirect();

    expect($paidTx->fresh()->shipment->proof_path)->not->toBeNull();

    $this->actingAs($buyer)
        ->get(route('transactions.shipment.proof', $paidTx))
        ->assertOk();

    $this->actingAs($seller)
        ->get(route('seller.transactions.index', ['search' => 'PlayStation']))
        ->assertOk()
        ->assertSee('RKB-SEARCH-99');

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.index', ['search' => 'Seller Terpercaya']))
        ->assertOk()
        ->assertSee('RKB-SEARCH-99');

    $this->actingAs($buyer)
        ->post(route('transactions.messages.store', $paidTx), ['message' => 'Halo penjual!'])
        ->assertRedirect();

    $this->actingAs($seller)
        ->getJson(route('transactions.messages.index', $paidTx))
        ->assertOk()
        ->assertJsonPath('messages.0.message', 'Halo penjual!');

    $this->actingAs($seller)
        ->getJson(route('notifications.unread-summary'))
        ->assertOk()
        ->assertJsonStructure(['unread_count']);
});

test('buyer shipping address is saved on approval, synced to default_address, and shown on detail pages', function () {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create(['default_address' => null]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingBuyer,
        'approval_deadline' => now()->addDay(),
    ]);

    $address = 'Jl. Merdeka No. 45, Kec. Gambir, Jakarta Pusat 10110';

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.approve', $tx), [
            'shipping_address' => '',
        ])
        ->assertSessionHasErrors('shipping_address');

    expect($tx->fresh()->status)->toBe(TransactionStatus::WaitingBuyer);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.approve', $tx), [
            'shipping_address' => $address,
        ])
        ->assertRedirect(route('buyer.transactions.pay', $tx));

    expect($tx->fresh()->shipping_address)->toBe($address)
        ->and($buyer->fresh()->default_address)->toBe($address);

    $this->actingAs($seller)
        ->get(route('seller.transactions.show', $tx))
        ->assertOk()
        ->assertSee($address)
        ->assertSee('Salin Alamat');

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $tx))
        ->assertOk()
        ->assertSee($address)
        ->assertSee('Salin Alamat');

    $this->actingAs($admin)
        ->get(route('admin.transactions.show', $tx))
        ->assertOk()
        ->assertSee($address)
        ->assertSee('Salin Alamat');
});

test('admin can view user detail page with transactions, bank accounts, and seller reputation', function () {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create(['name' => 'Penjual Detail Test']);
    $buyer = User::factory()->buyer()->create();

    $seller->bankAccounts()->create([
        'bank_name' => 'Mandiri',
        'account_number' => '137000112233',
        'account_holder_name' => 'Penjual Detail Test',
        'is_primary' => true,
    ]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'code' => 'RKB-USR-DTL',
        'title' => 'Produk Detail Test',
        'status' => TransactionStatus::Completed,
    ]);

    $tx->review()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'rating' => 5,
        'comment' => 'Sangat memuaskan.',
    ]);

    $this->actingAs($buyer)
        ->get(route('admin.users.show', $seller))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.users.show', $seller))
        ->assertOk()
        ->assertSee('Penjual Detail Test')
        ->assertSee('137000112233')
        ->assertSee('RKB-USR-DTL')
        ->assertSee('5.0 (1 Ulasan)');
});

test('admin can block and soft delete seller or buyer with active transaction safeguard', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $activeTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Paid,
    ]);

    // Block seller
    $this->actingAs($admin)
        ->post(route('admin.users.toggle-status', $seller), [
            'reason' => 'Terindikasi pelanggaran aturan',
        ])
        ->assertRedirect();

    expect($seller->fresh()->is_active)->toBeFalse();

    // Cannot delete seller with active transaction
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $seller), [
            'reason' => 'Hapus akun bermasalah',
        ])
        ->assertSessionHasErrors('user');

    expect($seller->fresh()->deleted_at)->toBeNull();

    // Cannot delete another admin
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $otherAdmin), [
            'reason' => 'Coba hapus admin',
        ])
        ->assertSessionHasErrors('user');

    // Complete transaction, then seller can be soft-deleted
    $activeTx->update(['status' => TransactionStatus::Completed]);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $seller), [
            'reason' => 'Akun ditutup permanen atas permintaan',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::withTrashed()->find($seller->id)?->deleted_at)->not->toBeNull();
});
