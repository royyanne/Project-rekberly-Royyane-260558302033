<?php

use App\Enums\TransactionStatus;
use App\Mail\BuyerTransactionNotificationMail;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Notification\WhatsAppNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('whatsapp service normalizes Indonesian phone numbers and supports log driver', function (): void {
    Http::fake();

    $service = app(WhatsAppNotificationService::class);

    expect($service->normalizePhone('081234567890'))->toBe('6281234567890');
    expect($service->normalizePhone('0812-3456-7890'))->toBe('6281234567890');
    expect($service->normalizePhone('6281234567890'))->toBe('6281234567890');
    expect($service->normalizePhone('81234567890'))->toBe('6281234567890');

    config(['services.whatsapp.driver' => 'log']);
    expect($service->send('081234567890', 'Pesan tes lokal'))->toBeTrue();

    Http::assertNothingSent();
});

test('buyer receives email and whatsapp notifications on transaction creation, payment approval, and shipment', function (): void {
    Mail::fake();
    Http::fake([
        'https://api.fonnte.com/send' => Http::response(['status' => true], 200),
    ]);
    Storage::fake('local');

    config([
        'services.whatsapp.driver' => 'fonnte',
        'services.whatsapp.fonnte_token' => 'test-fonnte-token',
        'rekberly.email_notifications_enabled' => true,
    ]);

    $admin = User::factory()->admin()->create();
    $seller = User::factory()->seller()->create();
    $buyer = User::factory()->buyer()->create([
        'email' => 'pembeli.notif@example.com',
        'phone' => '081298765432',
    ]);

    // 1. Seller creates transaction -> Buyer gets Email + WA invitation
    $this->actingAs($seller)->post(route('seller.transactions.store'), [
        'title' => 'Kamera Fujifilm X-T5',
        'description' => 'Kondisi mulus lengkap dus dan baterai cadangan.',
        'amount' => 18500000,
        'buyer_name' => $buyer->name,
        'buyer_email' => $buyer->email,
        'buyer_phone' => $buyer->phone,
        'approval_deadline' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'payment_deadline' => now()->addDays(4)->format('Y-m-d H:i:s'),
    ])->assertRedirect();

    $tx = Transaction::firstOrFail();

    Mail::assertSent(BuyerTransactionNotificationMail::class, function (BuyerTransactionNotificationMail $mail) use ($buyer): bool {
        return $mail->hasTo($buyer->email) && str_contains($mail->notificationTitle, 'Undangan');
    });

    Http::assertSent(function (HttpClientRequest $request) use ($tx): bool {
        return $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'test-fonnte-token')
            && $request->data()['target'] === '6281298765432'
            && str_contains((string) $request->data()['message'], $tx->code);
    });

    // 2. Buyer approves & uploads QRIS proof -> Admin verifies PAID -> Buyer gets Email + WA
    $this->actingAs($buyer)->post(route('buyer.transactions.approve', $tx), [
        'shipping_address' => 'Jl. Sudirman No. 10, Jakarta Pusat',
    ])->assertRedirect();

    $this->actingAs($buyer)->post(route('buyer.transactions.pay.upload-proof', $tx), [
        'proof' => UploadedFile::fake()->image('qris.jpg'),
    ])->assertRedirect();

    $payment = Payment::where('transaction_id', $tx->id)->firstOrFail();

    $this->actingAs($admin)->post(route('admin.payments.approve', $payment))->assertRedirect();
    expect($tx->fresh()->status)->toBe(TransactionStatus::Paid);

    Mail::assertSent(BuyerTransactionNotificationMail::class, function (BuyerTransactionNotificationMail $mail) use ($buyer): bool {
        return $mail->hasTo($buyer->email) && str_contains($mail->notificationTitle, 'Pembayaran Berhasil');
    });

    // 3. Seller ships order -> Buyer gets Email + WA with tracking number
    $this->actingAs($seller)->post(route('seller.transactions.shipment.store', $tx), [
        'courier_name' => 'JNE YES',
        'tracking_number' => 'JNEYES998877',
        'shipped_date' => now()->toDateString(),
    ])->assertRedirect();

    Mail::assertSent(BuyerTransactionNotificationMail::class, function (BuyerTransactionNotificationMail $mail) use ($buyer): bool {
        return $mail->hasTo($buyer->email)
            && str_contains($mail->notificationTitle, 'Dikirim')
            && str_contains($mail->notificationMessage, 'JNEYES998877');
    });

    Http::assertSent(function (HttpClientRequest $request): bool {
        return $request->url() === 'https://api.fonnte.com/send'
            && str_contains((string) $request->data()['message'], 'JNEYES998877');
    });
});
