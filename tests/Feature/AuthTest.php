<?php

use App\Enums\UserRole;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('public pages can be rendered', function (): void {
    $this->get('/')->assertOk()->assertSee('REKBERLY');
    $this->get('/tentang')->assertOk();
    $this->get('/cara-kerja')->assertOk();
    $this->get('/faq')->assertOk();
    $this->get('/kontak')->assertOk();
    $this->get('/syarat-ketentuan')->assertOk();
    $this->get('/kebijakan-privasi')->assertOk();
});

test('buyer and seller can register but admin role is rejected', function (): void {
    $response = $this->post('/register', [
        'name' => 'Pembeli Baru',
        'email' => 'pembeli.baru@example.com',
        'phone' => '081234567890',
        'role' => 'buyer',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ]);

    $response->assertRedirect(route('buyer.dashboard'));
    $this->assertAuthenticated();
    expect(User::where('email', 'pembeli.baru@example.com')->first()->role)->toBe(UserRole::Buyer);

    $this->post('/logout');

    $adminAttempt = $this->post('/register', [
        'name' => 'Hacker Admin',
        'email' => 'hacker@example.com',
        'phone' => '081234567899',
        'role' => 'admin',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ]);

    $adminAttempt->assertSessionHasErrors('role');
    expect(User::where('email', 'hacker@example.com')->exists())->toBeFalse();
});

test('duplicate email and weak password are rejected on registration', function (): void {
    User::factory()->buyer()->create(['email' => 'dup@example.com']);

    $this->post('/register', [
        'name' => 'Test',
        'email' => 'dup@example.com',
        'phone' => '0812345',
        'role' => 'seller',
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors(['email', 'password']);
});

test('users can login, logout, and are restricted by role middleware', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    $this->post('/login', [
        'email' => $seller->email,
        'password' => 'password',
    ])->assertRedirect(route('seller.dashboard'));

    $this->get(route('admin.dashboard'))->assertForbidden();
    $this->get(route('buyer.dashboard'))->assertForbidden();

    $this->post('/logout')->assertRedirect(route('home'));
    $this->assertGuest();

    $this->actingAs($buyer)->get(route('seller.dashboard'))->assertForbidden();
});

test('registration normalizes uppercase email and rejects invalid phone or overly long password', function (): void {
    $this->post('/register', [
        'name' => 'Invalid Phone',
        'email' => 'INVALID@Example.COM',
        'phone' => '---abc---',
        'role' => 'buyer',
        'password' => str_repeat('A1', 40),
        'password_confirmation' => str_repeat('A1', 40),
    ])->assertSessionHasErrors(['phone', 'password']);

    $this->post('/register', [
        'name' => 'Budi Santoso',
        'email' => 'Budi.Santoso@Example.COM',
        'phone' => '0812-3456-7890',
        'role' => 'buyer',
        'password' => 'Password123',
        'password_confirmation' => 'Password123',
    ])->assertRedirect(route('buyer.dashboard'));

    expect(User::where('email', 'budi.santoso@example.com')->exists())->toBeTrue();
});

test('login supports case-insensitive email, prevents inactive account enumeration, and ignores cross-role intended url', function (): void {
    $buyer = User::factory()->buyer()->create(['email' => 'buyer.case@example.com']);
    $inactive = User::factory()->buyer()->inactive()->create(['email' => 'blocked@example.com']);

    // Inactive account gets generic credentials error (no enumeration)
    $this->post('/login', [
        'email' => 'BLOCKED@Example.COM',
        'password' => 'password',
    ])->assertSessionHasErrors([
        'email' => 'Email atau kata sandi tidak sesuai.',
    ]);
    $this->assertGuest();

    // Cross-role intended URL (/admin/dashboard) is discarded for buyer login
    $this->withSession(['url.intended' => url('/admin/dashboard')])
        ->post('/login', [
            'email' => 'BUYER.CASE@Example.COM',
            'password' => 'password',
        ])
        ->assertRedirect(route('buyer.dashboard'));
});

test('forgot password returns generic success without enumerating users and skips inactive accounts', function (): void {
    Notification::fake();

    $active = User::factory()->buyer()->create(['email' => 'active.reset@example.com']);
    $inactive = User::factory()->buyer()->inactive()->create(['email' => 'inactive.reset@example.com']);

    $nonExistentResponse = $this->post(route('password.email'), [
        'email' => 'nobody@example.com',
    ]);
    $nonExistentResponse->assertSessionHas('success')->assertSessionDoesntHaveErrors();

    $inactiveResponse = $this->post(route('password.email'), [
        'email' => 'INACTIVE.RESET@Example.COM',
    ]);
    $inactiveResponse->assertSessionHas('success')->assertSessionDoesntHaveErrors();

    $activeResponse = $this->post(route('password.email'), [
        'email' => 'ACTIVE.RESET@Example.COM',
    ]);
    $activeResponse->assertSessionHas('success')->assertSessionDoesntHaveErrors();
    expect(session('success'))->not->toContain('mode lokal');

    Notification::assertSentTo($active, ResetPassword::class);
    Notification::assertNotSentTo($inactive, ResetPassword::class);
});

test('password change and password reset invalidate other database sessions and rotate remember token', function (): void {
    config(['session.driver' => 'database']);

    $user = User::factory()->buyer()->create([
        'email' => 'sessions@example.com',
        'remember_token' => 'old-remember-token',
    ]);

    DB::table('sessions')->insert([
        'id' => 'other-device-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'OtherDevice',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => now()->timestamp,
    ]);

    // Same password is rejected
    $this->actingAs($user)
        ->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertSessionHasErrors('password');

    // Valid password change invalidates other sessions & rotates remember_token
    $this->actingAs($user)
        ->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])
        ->assertSessionHas('success');

    expect(DB::table('sessions')->where('id', 'other-device-session')->exists())->toBeFalse();
    expect($user->fresh()->remember_token)->not->toBe('old-remember-token');

    // Password reset also wipes database sessions
    $this->post('/logout');

    DB::table('sessions')->insert([
        'id' => 'attacker-session-before-reset',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'AttackerBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => now()->timestamp,
    ]);

    $token = Password::broker()->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'SESSIONS@Example.COM',
        'password' => 'ResetPassword123',
        'password_confirmation' => 'ResetPassword123',
    ])->assertRedirect(route('login'));

    expect(DB::table('sessions')->where('id', 'attacker-session-before-reset')->exists())->toBeFalse();
});

test('email change and bank account mutations require current password and verified email', function (): void {
    $verified = User::factory()->seller()->create(['email' => 'verified.seller@example.com']);
    $unverified = User::factory()->seller()->unverified()->create(['email' => 'unverified.seller@example.com']);

    // Changing email without current_password fails
    $this->actingAs($verified)
        ->put(route('profile.update'), [
            'name' => $verified->name,
            'email' => 'new.email@example.com',
            'phone' => '081234567890',
        ])
        ->assertSessionHasErrors('current_password');

    // Adding bank account without current_password fails
    $this->actingAs($verified)
        ->post(route('profile.bank-accounts.store'), [
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => $verified->name,
        ])
        ->assertSessionHasErrors('current_password');

    $account = UserBankAccount::create([
        'user_id' => $verified->id,
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder_name' => $verified->name,
        'is_primary' => true,
    ]);

    $this->actingAs($verified)
        ->delete(route('profile.bank-accounts.destroy', $account))
        ->assertSessionHasErrors('current_password');

    // Unverified seller is redirected to verification notice on transaction create & bank account routes
    $this->actingAs($unverified)
        ->get(route('seller.transactions.create'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($unverified)
        ->post(route('profile.bank-accounts.store'), [
            'current_password' => 'password',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => $unverified->name,
        ])
        ->assertRedirect(route('verification.notice'));
});

test('blocking a user invalidates sessions and blocked user accessing invitation token is logged out', function (): void {
    config(['session.driver' => 'database']);

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
    ]);

    DB::table('sessions')->insert([
        'id' => 'buyer-live-session',
        'user_id' => $buyer->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'BuyerBrowser',
        'payload' => base64_encode('a:0:{}'),
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.users.toggle-status', $buyer), [
            'reason' => 'Terindikasi pelanggaran keamanan akun.',
        ])
        ->assertRedirect();

    expect($buyer->fresh()->is_active)->toBeFalse();
    expect(DB::table('sessions')->where('id', 'buyer-live-session')->exists())->toBeFalse();

    // Blocked user hitting public /t/{token} route is logged out and redirected to login
    $this->actingAs($buyer->fresh())
        ->get($tx->invitationUrl())
        ->assertRedirect(route('login'));
    $this->assertGuest();
});
