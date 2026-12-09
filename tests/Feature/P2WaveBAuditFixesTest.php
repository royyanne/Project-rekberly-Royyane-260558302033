<?php

use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\AdminLog;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\PlatformSetting;
use App\Models\SellerReview;
use App\Models\SupportMessage;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('BUG-07 & UIX-04: payment simulation uses error flash for failed, warning flash for expired, and success flash for success', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $txFailed = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $txFailed), ['scenario' => 'failed'])
        ->assertRedirect(route('buyer.transactions.show', $txFailed))
        ->assertSessionHas('error')
        ->assertSessionMissing('success');

    $txExpired = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $txExpired), ['scenario' => 'expired'])
        ->assertRedirect(route('buyer.transactions.show', $txExpired))
        ->assertSessionHas('warning')
        ->assertSessionMissing('success');

    $txSuccess = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.pay.simulate', $txSuccess), ['scenario' => 'success'])
        ->assertRedirect(route('buyer.transactions.show', $txSuccess))
        ->assertSessionHas('success')
        ->assertSessionMissing('error')
        ->assertSessionMissing('warning');
});

test('Rate limiting: chat and proof upload endpoints have throttle middleware attached', function () {
    $throttledRouteNames = [
        'support.chat.store',
        'transactions.messages.store',
        'disputes.store',
        'disputes.messages.store',
        'seller.transactions.shipment.store',
        'buyer.transactions.pay.upload-proof',
        'admin.payouts.process',
        'admin.support-chats.store',
    ];

    foreach ($throttledRouteNames as $name) {
        $route = Route::getRoutes()->getByName($name);
        expect($route)->not->toBeNull("Route {$name} should exist");

        $hasThrottle = collect($route->gatherMiddleware())
            ->contains(fn (string $mw): bool => str_starts_with($mw, 'throttle:'));

        expect($hasThrottle)->toBeTrue("Route {$name} should have throttle middleware");
    }
});

test('Admin Audit Log supports search, action, and date range filtering', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Audit Utama']);

    AdminLog::create([
        'admin_id' => $admin->id,
        'action' => 'payment.approved',
        'reason' => 'Bukti transfer QRIS cocok mutasi BCA',
        'created_at' => now()->subDays(5),
    ]);

    AdminLog::create([
        'admin_id' => $admin->id,
        'action' => 'platform_settings.updated',
        'reason' => 'Update tarif biaya admin menjadi 2%',
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['action' => 'payment.approved']))
        ->assertOk()
        ->assertSee('Bukti transfer QRIS cocok mutasi BCA')
        ->assertDontSee('Update tarif biaya admin menjadi 2%');

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['search' => 'tarif biaya']))
        ->assertOk()
        ->assertSee('Update tarif biaya admin menjadi 2%')
        ->assertDontSee('Bukti transfer QRIS cocok mutasi BCA');

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['from' => now()->subDay()->toDateString()]))
        ->assertOk()
        ->assertSee('Update tarif biaya admin menjadi 2%')
        ->assertDontSee('Bukti transfer QRIS cocok mutasi BCA');
});

test('Admin Support Chat supports search filtering and pagination across conversations', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $users = User::factory()->count(17)->create(['role' => UserRole::Buyer]);
    foreach ($users as $index => $user) {
        SupportMessage::create([
            'user_id' => $user->id,
            'sender_id' => $user->id,
            'message' => $index === 0 ? 'Bantuan unik nomor resi hilang' : "Pesan bantuan reguler #{$index}",
            'is_read_by_admin' => false,
            'is_read_by_user' => true,
        ]);
    }

    $page1 = $this->actingAs($admin)->get(route('admin.support-chats.index'));
    $page1->assertOk()
        ->assertSee('17 Percakapan')
        ->assertSee('page=2', false);

    $filtered = $this->actingAs($admin)->get(route('admin.support-chats.index', ['search' => 'resi hilang']));
    $filtered->assertOk()
        ->assertSee('1 Percakapan')
        ->assertSee($users[0]->name)
        ->assertDontSee($users[16]->name);
});

test('Performance: PlatformSetting::getValue caches values and auto-invalidates on save/delete', function () {
    Cache::flush();

    $setting = PlatformSetting::create([
        'key' => 'test_cached_key',
        'value' => 'initial_val',
        'type' => 'string',
    ]);

    expect(PlatformSetting::getValue('test_cached_key'))->toBe('initial_val')
        ->and(Cache::has(PlatformSetting::cacheKey('test_cached_key')))->toBeTrue();

    $setting->update(['value' => 'updated_val']);

    expect(Cache::has(PlatformSetting::cacheKey('test_cached_key')))->toBeFalse()
        ->and(PlatformSetting::getValue('test_cached_key'))->toBe('updated_val');

    $setting->delete();

    expect(PlatformSetting::getValue('test_cached_key', 'fallback_val'))->toBe('fallback_val');
});

test('Performance: User::sellerTrustSummary uses single aggregate query for reviews and memoizes per instance', function () {
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $tx1 = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Completed,
    ]);
    $tx2 = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Completed,
    ]);

    SellerReview::create(['transaction_id' => $tx1->id, 'seller_id' => $seller->id, 'buyer_id' => $buyer->id, 'rating' => 5, 'comment' => 'Mantap']);
    SellerReview::create(['transaction_id' => $tx2->id, 'seller_id' => $seller->id, 'buyer_id' => $buyer->id, 'rating' => 4, 'comment' => 'Bagus']);

    DB::enableQueryLog();
    DB::flushQueryLog();

    $first = $seller->sellerTrustSummary();
    $queriesAfterFirst = count(DB::getQueryLog());

    $second = $seller->sellerTrustSummary();
    $queriesAfterSecond = count(DB::getQueryLog());

    DB::disableQueryLog();

    expect($first)->toBe([
        'average_rating' => 4.5,
        'review_count' => 2,
        'completed_count' => 2,
    ])
        ->and($second)->toBe($first)
        ->and($queriesAfterFirst)->toBe(2)
        ->and($queriesAfterSecond)->toBe(2);
});

test('UIX-05, UIX-06, UIX-07 & visibility polling: confirmations, unique modal IDs, double-submit guard, and document.hidden check are rendered', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    Payment::create([
        'transaction_id' => $tx->id,
        'payer_id' => $buyer->id,
        'payment_reference' => 'PAY-UIX-001',
        'gateway' => 'manual_qris',
        'method' => 'qris_manual',
        'amount' => $tx->total_amount,
        'currency' => 'IDR',
        'status' => PaymentStatus::Verifying,
    ]);

    $bank = UserBankAccount::create([
        'user_id' => $buyer->id,
        'bank_name' => 'BCA',
        'account_number' => '9876543210',
        'account_holder_name' => $buyer->name,
        'is_primary' => true,
    ]);

    $payout = Payout::create([
        'transaction_id' => $tx->id,
        'recipient_id' => $buyer->id,
        'bank_account_id' => $bank->id,
        'amount' => 100000,
        'type' => PayoutType::Refund,
        'status' => PayoutStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSee('return confirm(', false)
        ->assertSee('if (document.hidden) return;', false)
        ->assertSee('form.dataset.submitting', false);

    $this->actingAs($admin)
        ->get(route('admin.payouts.index'))
        ->assertOk()
        ->assertSee("for=\"payout-ref-{$payout->id}\"", false)
        ->assertSee("id=\"payout-ref-{$payout->id}\"", false);

    $this->actingAs($buyer)
        ->get(route('buyer.refunds.index'))
        ->assertOk()
        ->assertSee('return confirm(', false);
});
