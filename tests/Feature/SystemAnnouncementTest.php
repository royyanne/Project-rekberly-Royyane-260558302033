<?php

use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('buyer and seller cannot access admin announcement settings', function () {
    $buyer = User::factory()->buyer()->create();
    $seller = User::factory()->seller()->create();

    $this->actingAs($buyer)
        ->get(route('admin.announcement.edit'))
        ->assertForbidden();

    $this->actingAs($buyer)
        ->put(route('admin.announcement.update'), [
            'announcement_active' => '1',
            'announcement_type' => 'info',
            'announcement_message' => 'Tidak diizinkan',
        ])
        ->assertForbidden();

    $this->actingAs($seller)
        ->get(route('admin.announcement.edit'))
        ->assertForbidden();

    $this->actingAs($seller)
        ->put(route('admin.announcement.update'), [
            'announcement_active' => '1',
            'announcement_type' => 'warning',
            'announcement_message' => 'Tidak diizinkan',
        ])
        ->assertForbidden();
});

test('admin can activate and deactivate system announcement and it appears on buyer and seller dashboards', function () {
    $admin = User::factory()->admin()->create();
    $buyer = User::factory()->buyer()->create();
    $seller = User::factory()->seller()->create();

    $this->actingAs($admin)
        ->get(route('admin.announcement.edit'))
        ->assertOk()
        ->assertSee('Konfigurasi Pengumuman Sistem');

    $this->actingAs($admin)
        ->put(route('admin.announcement.update'), [
            'announcement_active' => '1',
            'announcement_type' => 'warning',
            'announcement_title' => 'Jadwal Operasional Akhir Pekan',
            'announcement_message' => 'Info: Pencairan dana hari Minggu libur, diproses pada hari Senin.',
        ])
        ->assertRedirect();

    expect(AdminLog::where('action', 'announcement.updated')->exists())->toBeTrue();

    $this->actingAs($buyer)
        ->get(route('buyer.dashboard'))
        ->assertOk()
        ->assertSee('Jadwal Operasional Akhir Pekan')
        ->assertSee('Info: Pencairan dana hari Minggu libur, diproses pada hari Senin.');

    $this->actingAs($seller)
        ->get(route('seller.dashboard'))
        ->assertOk()
        ->assertSee('Jadwal Operasional Akhir Pekan')
        ->assertSee('Info: Pencairan dana hari Minggu libur, diproses pada hari Senin.');

    $this->actingAs($admin)
        ->put(route('admin.announcement.update'), [
            'announcement_active' => '0',
            'announcement_type' => 'info',
            'announcement_title' => 'Jadwal Operasional Akhir Pekan',
            'announcement_message' => 'Info: Pencairan dana hari Minggu libur, diproses pada hari Senin.',
        ])
        ->assertRedirect();

    $this->actingAs($buyer)
        ->get(route('buyer.dashboard'))
        ->assertOk()
        ->assertDontSee('Info: Pencairan dana hari Minggu libur, diproses pada hari Senin.');

    $this->actingAs($seller)
        ->get(route('seller.dashboard'))
        ->assertOk()
        ->assertDontSee('Info: Pencairan dana hari Minggu libur, diproses pada hari Senin.');
});
