<?php

use App\Enums\DisputeStatus;
use App\Enums\TransactionStatus;
use App\Models\Dispute;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('admin dashboard 6-month trend only counts verified statuses for gmv', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $verifiedAmounts = [
        TransactionStatus::Paid->value => 100000,
        TransactionStatus::Processing->value => 200000,
        TransactionStatus::Shipped->value => 300000,
        TransactionStatus::Completed->value => 400000,
    ];

    foreach ($verifiedAmounts as $statusValue => $totalAmount) {
        Transaction::factory()->create([
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_email' => $buyer->email,
            'amount' => $totalAmount,
            'total_amount' => $totalAmount,
            'status' => TransactionStatus::from($statusValue),
        ]);
    }

    $nonVerifiedStatuses = [
        TransactionStatus::WaitingBuyer,
        TransactionStatus::WaitingPayment,
        TransactionStatus::Cancelled,
        TransactionStatus::Rejected,
        TransactionStatus::Expired,
        TransactionStatus::Disputed,
        TransactionStatus::RefundPending,
        TransactionStatus::Refunded,
    ];

    foreach ($nonVerifiedStatuses as $status) {
        Transaction::factory()->create([
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_email' => $buyer->email,
            'amount' => 999999,
            'total_amount' => 999999,
            'status' => $status,
        ]);
    }

    $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $financials = $response->viewData('financials');
    $monthlyTrend = $response->viewData('monthlyTrend');
    $currentMonth = $monthlyTrend->last();

    expect($financials['gmv_total'])->toBe(1000000.0)
        ->and($currentMonth['gmv'])->toBe(1000000.0)
        ->and($currentMonth['verified_count'])->toBe(4)
        ->and($currentMonth['count'])->toBe(12);
});

test('fee_bearer is persisted, displayed with seller net estimate, and receipt stamp matches every status', function (): void {
    PlatformSetting::query()->updateOrCreate(
        ['key' => 'default_fee_percentage'],
        ['value' => '2', 'type' => 'string'],
    );

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $cases = [
        'buyer' => ['total' => 102000.0, 'net' => 100000.0, 'netFormatted' => 'Rp 100.000', 'label' => 'Ditanggung Pembeli'],
        'seller' => ['total' => 100000.0, 'net' => 98000.0, 'netFormatted' => 'Rp 98.000', 'label' => 'Ditanggung Penjual'],
        'split' => ['total' => 101000.0, 'net' => 99000.0, 'netFormatted' => 'Rp 99.000', 'label' => 'Dibagi Dua (50:50)'],
    ];

    foreach ($cases as $bearer => $expected) {
        $this->actingAs($seller)
            ->post(route('seller.transactions.store'), [
                'title' => "Item Fee {$bearer}",
                'description' => 'Deskripsi lengkap produk untuk pengujian biaya admin.',
                'amount' => 100000,
                'fee_bearer' => $bearer,
                'buyer_name' => $buyer->name,
                'buyer_email' => $buyer->email,
                'approval_deadline' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'payment_deadline' => now()->addDays(4)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $tx = Transaction::query()->where('title', "Item Fee {$bearer}")->firstOrFail();

        expect($tx->fee_bearer)->toBe($bearer)
            ->and((float) $tx->fee_amount)->toBe(2000.0)
            ->and((float) $tx->total_amount)->toBe($expected['total'])
            ->and($tx->sellerNetAmount())->toBe($expected['net'])
            ->and($tx->feeBearerLabel())->toBe($expected['label']);

        foreach ([
            [$seller, route('seller.transactions.show', $tx)],
            [$buyer, route('buyer.transactions.show', $tx)],
            [$admin, route('admin.transactions.show', $tx)],
            [$buyer, route('transactions.receipt', $tx)],
        ] as [$actor, $url]) {
            $this->actingAs($actor)
                ->get($url)
                ->assertOk()
                ->assertSee($expected['label'])
                ->assertSee($expected['netFormatted']);
        }
    }

    $stampExpectations = [
        [TransactionStatus::Completed, 'TERVERIFIKASI REKBERLY', true],
        [TransactionStatus::WaitingBuyer, 'MENUNGGU PERSETUJUAN', false],
        [TransactionStatus::WaitingPayment, 'MENUNGGU PEMBAYARAN', false],
        [TransactionStatus::Disputed, 'DALAM SENGKETA / REFUND', false],
        [TransactionStatus::RefundPending, 'MENUNGGU REFUND', false],
        [TransactionStatus::Refunded, 'DANA DIKEMBALIKAN', false],
        [TransactionStatus::Cancelled, 'TIDAK AKTIF / DIBATALKAN', false],
        [TransactionStatus::Rejected, 'TIDAK AKTIF / DIBATALKAN', false],
        [TransactionStatus::Expired, 'TIDAK AKTIF / DIBATALKAN', false],
    ];

    foreach ($stampExpectations as [$status, $expectedStamp, $shouldContainVerified]) {
        $tx = Transaction::factory()->create([
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_email' => $buyer->email,
            'status' => $status,
        ]);

        $response = $this->actingAs($buyer)->get(route('transactions.receipt', $tx))->assertOk();
        $response->assertSee($expectedStamp);

        if (! $shouldContainVerified) {
            $response->assertDontSee('TERVERIFIKASI REKBERLY');
        }
    }
});

test('csv export sanitizes formula injection payloads including tabs, newlines, and leading spaces', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create(['name' => '-SellerMinus']);
    $buyer = User::factory()->buyer()->create([
        'name' => "\tTabBuyer",
        'email' => ' =CMD@evil.test',
    ]);

    Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => ' =CMD@evil.test',
        'title' => '@SUM(1+1)',
        'status' => TransactionStatus::Completed,
    ]);

    Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => null,
        'buyer_name' => '+PlusBuyer',
        'buyer_email' => 'victim@example.com',
        'title' => '=HYPERLINK("http://evil.test","click")',
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.transactions.export'));
    $response->assertOk();
    $csv = $response->streamedContent();

    expect($csv)->toContain('Penanggung Biaya')
        ->and($csv)->toContain('Dana Bersih Penjual')
        ->and($csv)->toContain("'-SellerMinus")
        ->and($csv)->toContain("'\tTabBuyer")
        ->and($csv)->toContain("' =CMD@evil.test")
        ->and($csv)->toContain("'@SUM(1+1)")
        ->and($csv)->toContain("'+PlusBuyer")
        ->and($csv)->toContain("'=HYPERLINK");
});

test('registration and email-matched transactions work without email verification', function (): void {
    Notification::fake();

    // 1. Registration does not dispatch VerifyEmail notification
    $this->post(route('register.store'), [
        'name' => 'Pembeli Baru',
        'email' => 'baru@example.com',
        'phone' => '081234567890',
        'role' => 'buyer',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertRedirect(route('buyer.dashboard'));

    $registeredUser = User::query()->where('email', 'baru@example.com')->firstOrFail();
    Notification::assertNotSentTo($registeredUser, VerifyEmail::class);

    auth()->logout();

    // 2. Updating profile email does not send verification notification
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->unverified()->create(['email' => 'buyer.awal@example.com']);
    $targetEmail = 'buyer.tujuan@example.com';

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => null,
        'buyer_email' => $targetEmail,
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $this->actingAs($buyer)
        ->put(route('profile.update'), [
            'name' => 'Buyer Updated',
            'email' => $targetEmail,
            'phone' => '081200001111',
            'current_password' => 'password',
        ])
        ->assertSessionHas('success');

    $buyer->refresh();
    Notification::assertNotSentTo($buyer, VerifyEmail::class);

    // 3. Buyer can immediately view, claim, and approve email-matched transaction without email verification
    $this->actingAs($buyer)
        ->get(route('buyer.invitations.index'))
        ->assertOk()
        ->assertSee($tx->code);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.index'))
        ->assertOk()
        ->assertSee($tx->code);

    $this->actingAs($buyer)
        ->get(route('buyer.dashboard'))
        ->assertOk()
        ->assertSee($tx->code);

    $this->actingAs($buyer)
        ->get($tx->invitationUrl())
        ->assertOk()
        ->assertSee($tx->code);

    $this->actingAs($buyer)
        ->get(route('buyer.transactions.show', $tx))
        ->assertOk()
        ->assertSee($tx->code);

    $this->actingAs($buyer)
        ->post(route('buyer.transactions.approve', $tx), [
            'shipping_address' => 'Jl. Jendral Sudirman No. 123, Jakarta',
        ])
        ->assertRedirect(route('buyer.transactions.pay', $tx));

    expect($tx->fresh()->buyer_id)->toBe($buyer->id)
        ->and($tx->fresh()->status)->toBe(TransactionStatus::WaitingPayment);

    // Seller creating a new transaction for buyer email auto-links buyer_id regardless of email_verified_at
    $this->actingAs($seller)
        ->post(route('seller.transactions.store'), [
            'title' => 'Transaksi Baru Untuk Buyer',
            'description' => 'Deskripsi transaksi baru untuk pengujian klaim email.',
            'amount' => 250000,
            'fee_bearer' => 'buyer',
            'buyer_name' => 'Buyer Updated',
            'buyer_email' => $targetEmail,
            'approval_deadline' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'payment_deadline' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ])
        ->assertRedirect();

    $secondTx = Transaction::query()->where('title', 'Transaksi Baru Untuk Buyer')->firstOrFail();
    expect($secondTx->buyer_id)->toBe($buyer->id);
});

test('desktop sidebar and mobile drawer share synchronized role navigation and internal views avoid light-mode classes', function (): void {
    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $extractMobileDrawer = static function (string $html): string {
        $start = strpos($html, 'id="mobile-sidebar"');
        $end = strpos($html, '<main class="flex-1', (int) $start);

        return ($start !== false && $end !== false) ? substr($html, $start, $end - $start) : '';
    };

    $adminDrawer = $extractMobileDrawer($this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent());
    expect($adminDrawer)
        ->toContain(route('admin.audit-logs.index'))
        ->toContain(route('admin.settings.index'))
        ->toContain(route('admin.settings.qris.edit'));

    $sellerDrawer = $extractMobileDrawer($this->actingAs($seller)->get(route('seller.dashboard'))->assertOk()->getContent());
    expect($sellerDrawer)
        ->toContain(route('seller.transactions.history'))
        ->toContain(route('seller.payouts.index'))
        ->toContain(route('disputes.index'));

    $buyerDrawer = $extractMobileDrawer($this->actingAs($buyer)->get(route('buyer.dashboard'))->assertOk()->getContent());
    expect($buyerDrawer)
        ->toContain(route('buyer.transactions.history'))
        ->toContain(route('buyer.refunds.index'))
        ->toContain(route('buyer.invitations.index'))
        ->toContain(route('disputes.index'));

    // UIX-01: internal pages do not render mixed light-mode classes
    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'terms' => 'Ketentuan uji dark mode',
        'status' => TransactionStatus::WaitingBuyer,
    ]);

    $disputedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Disputed,
    ]);

    $dispute = Dispute::create([
        'transaction_id' => $disputedTx->id,
        'opened_by' => $buyer->id,
        'category' => 'Barang rusak',
        'description' => 'Produk rusak.',
        'status' => DisputeStatus::ResolvedBuyer,
        'resolution_decision' => 'Dana dikembalikan ke pembeli.',
        'admin_notes' => 'Disetujui admin.',
    ]);

    $pagesToCheck = [
        [$buyer, route('disputes.show', $dispute)],
        [$buyer, $tx->invitationUrl()],
        [$buyer, route('buyer.refunds.index')],
        [$buyer, route('notifications.index')],
        [$buyer, route('profile.edit')],
        [$admin, route('admin.settings.qris.edit')],
    ];

    foreach ($pagesToCheck as [$actor, $url]) {
        $html = $this->actingAs($actor)->get($url)->assertOk()->getContent();
        expect($html)
            ->not->toContain('bg-emerald-50 ')
            ->not->toContain('bg-blue-50 ')
            ->not->toContain('bg-slate-50 ')
            ->not->toContain('text-emerald-900')
            ->not->toContain('text-blue-900');
    }
});
