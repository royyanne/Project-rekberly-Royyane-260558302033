<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
