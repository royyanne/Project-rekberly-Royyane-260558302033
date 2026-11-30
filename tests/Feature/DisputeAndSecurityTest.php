<?php

use App\Enums\DisputeStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\AdminLog;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('buyer and seller can open dispute and admin can resolve it with audit log', function (): void {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();
    $outsider = User::factory()->buyer()->create();

    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'buyer_email' => $buyer->email,
        'status' => TransactionStatus::Shipped,
    ]);

    $evidence = UploadedFile::fake()->image('bukti.jpg');

    $this->actingAs($buyer)
        ->post(route('disputes.store', $tx), [
            'category' => 'Barang rusak',
            'description' => 'Layar retak saat paket dibuka sesuai video unboxing.',
            'evidences' => [$evidence],
        ])
        ->assertRedirect();

    $dispute = Dispute::firstOrFail();
    expect($tx->fresh()->status)->toBe(TransactionStatus::Disputed);
    expect($dispute->evidence_paths)->toHaveCount(1);

    // Outsider cannot view dispute or evidence
    $this->actingAs($outsider)->get(route('disputes.show', $dispute))->assertForbidden();
    $this->actingAs($outsider)->get(route('disputes.evidence', [$dispute, basename($dispute->evidence_paths[0])]))->assertForbidden();

    // Seller and Admin can view dispute
    $this->actingAs($seller)->get(route('disputes.show', $dispute))->assertOk();
    $this->actingAs($admin)->get(route('admin.disputes.show', $dispute))->assertOk();

    // Admin resolves dispute
    $this->actingAs($admin)
        ->post(route('admin.disputes.resolve', $dispute), [
            'status' => DisputeStatus::ResolvedBuyer->value,
            'admin_notes' => 'Bukti video unboxing valid.',
            'resolution_decision' => 'Disetujui refund ke pembeli (menunggu proses refund resmi).',
        ])
        ->assertRedirect();

    expect($dispute->fresh()->status)->toBe(DisputeStatus::ResolvedBuyer);
    expect($tx->fresh()->status)->toBe(TransactionStatus::RefundPending);
    expect(AdminLog::where('action', 'dispute.updated')->exists())->toBeTrue();
});

test('security boundaries protect roles, notifications, and admin endpoints', function (): void {
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create();

    // Buyer cannot change own role via profile update
    $this->actingAs($buyer)
        ->put(route('profile.update'), [
            'name' => 'Buyer Updated',
            'email' => $buyer->email,
            'phone' => '081234567890',
            'role' => 'admin',
        ])
        ->assertRedirect();

    expect($buyer->fresh()->role)->toBe(UserRole::Buyer);

    // Seller cannot access buyer payment endpoint
    $tx = Transaction::factory()->create([
        'seller_id' => $seller->id,
        'buyer_id' => $buyer->id,
        'status' => TransactionStatus::WaitingPayment,
    ]);

    $this->actingAs($seller)
        ->post(route('buyer.transactions.pay.simulate', $tx), ['scenario' => 'success'])
        ->assertForbidden();

    // Non-admin cannot access admin endpoints
    $this->actingAs($seller)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($buyer)->get(route('admin.audit-logs.index'))->assertForbidden();
});
