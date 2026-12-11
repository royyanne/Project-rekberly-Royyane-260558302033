<?php

use App\Enums\DisputeStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Dispute;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('TrustProxies reads trusted proxies from config and honors X-Forwarded-Proto only when configured', function () {
    config()->set('rekberly.security.force_https', true);
    config()->set('rekberly.security.trusted_proxies', null);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->withHeader('X-Forwarded-Proto', 'https')
        ->get('http://rekberly.test/tentang')
        ->assertStatus(301);

    config()->set('rekberly.security.trusted_proxies', '10.0.0.5');

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->withHeader('X-Forwarded-Proto', 'https')
        ->get('http://rekberly.test/tentang')
        ->assertOk();
});

test('scheduled transaction maintenance commands enforce withoutOverlapping', function () {
    $events = collect(app(Schedule::class)->events());

    foreach (['transactions:expire-overdue', 'transactions:auto-complete', 'transactions:send-reminders'] as $commandName) {
        $event = $events->first(fn ($scheduled): bool => str_contains((string) $scheduled->command, $commandName));

        expect($event)->not->toBeNull("Scheduled command {$commandName} should be registered")
            ->and($event->withoutOverlapping)->toBeTrue("Scheduled command {$commandName} should use withoutOverlapping()");
    }
});

test('public home and contact pages do not expose dummy contacts and render configured official support channels', function () {
    config()->set('rekberly.support.email', '');
    config()->set('rekberly.support.whatsapp', '');
    config()->set('rekberly.support.telegram', '');

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('628110000001')
        ->assertDontSee('rekberly_support');

    $this->get(route('contact'))
        ->assertOk()
        ->assertDontSee('support@rekberly.local')
        ->assertSee('Live Chat Dukungan');

    PlatformSetting::query()->create(['key' => 'support_email', 'value' => 'cs@rekberly.id', 'type' => 'string']);
    PlatformSetting::query()->create(['key' => 'support_whatsapp', 'value' => '+62 812-3456-7890', 'type' => 'string']);
    PlatformSetting::query()->create(['key' => 'support_telegram', 'value' => '@rekberly_official', 'type' => 'string']);
    PlatformSetting::query()->create(['key' => 'support_hours', 'value' => 'Senin - Minggu, 08.00 - 22.00 WIB', 'type' => 'string']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('https://wa.me/6281234567890', false)
        ->assertSee('https://t.me/rekberly_official', false);

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('cs@rekberly.id')
        ->assertSee('+62 812-3456-7890')
        ->assertSee('@rekberly_official')
        ->assertSee('Senin - Minggu, 08.00 - 22.00 WIB');
});

test('admin can update official support contacts via platform settings with validation', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'settings' => [
                'support_email' => 'not-an-email',
            ],
            'reason' => 'Memperbarui kontak resmi dukungan pelanggan.',
        ])
        ->assertSessionHasErrors('settings.support_email');

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'settings' => [
                'support_email' => 'support@rekberly.id',
                'support_whatsapp' => '6281299998888',
                'support_telegram' => 'rekberly_cs',
                'support_hours' => '24 Jam / 7 Hari',
            ],
            'reason' => 'Memperbarui kontak resmi dukungan pelanggan.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(PlatformSetting::getValue('support_email'))->toBe('support@rekberly.id')
        ->and(PlatformSetting::getValue('support_whatsapp'))->toBe('6281299998888')
        ->and(PlatformSetting::getValue('support_telegram'))->toBe('rekberly_cs')
        ->and(PlatformSetting::getValue('support_hours'))->toBe('24 Jam / 7 Hari');
});

test('admin dashboard only lists active open or under-review disputes and aggregates monthly trend accurately', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $seller = User::factory()->create(['role' => UserRole::Seller]);
    $buyer = User::factory()->create(['role' => UserRole::Buyer]);

    $activeTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Disputed,
        'amount' => 100000,
        'fee_amount' => 2500,
        'total_amount' => 102500,
    ]);

    $completedTx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::Completed,
        'amount' => 200000,
        'fee_amount' => 5000,
        'total_amount' => 205000,
    ]);

    Dispute::query()->create([
        'transaction_id' => $activeTx->id,
        'opened_by' => $buyer->id,
        'category' => 'Akun tidak sesuai',
        'description' => 'Data login akun berbeda dari deskripsi.',
        'status' => DisputeStatus::Open,
    ]);

    Dispute::query()->create([
        'transaction_id' => $completedTx->id,
        'opened_by' => $buyer->id,
        'category' => 'Sengketa lama selesai',
        'description' => 'Sudah diselesaikan sebelumnya.',
        'status' => DisputeStatus::ResolvedBuyer,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Akun tidak sesuai')
        ->assertDontSee('Sengketa lama selesai');

    $monthlyTrend = $response->viewData('monthlyTrend');
    $currentMonth = $monthlyTrend->last();

    expect($currentMonth['count'])->toBe(2)
        ->and($currentMonth['verified_count'])->toBe(1)
        ->and($currentMonth['gmv'])->toBe(205000.0);
});
