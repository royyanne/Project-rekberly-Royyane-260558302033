<?php

namespace Database\Seeders;

use App\Enums\DisputeStatus;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Confirmation;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Shipment;
use App\Models\StatusHistory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $admin = User::query()->where('email', 'admin@rekberly.local')->first();
        if (! $admin) {
            $admin = (new User)->forceFill([
                'name' => 'Admin REKBERLY',
                'email' => 'admin@rekberly.local',
                'phone' => '6281100000001',
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('Password123!'),
            ]);
            $admin->save();
        }

        $seller = User::query()->where('email', 'penjual@rekberly.local')->first();
        if (! $seller) {
            $seller = (new User)->forceFill([
                'name' => 'Budi Santoso (Penjual)',
                'email' => 'penjual@rekberly.local',
                'phone' => '6281200000002',
                'role' => UserRole::Seller,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('Password123!'),
            ]);
            $seller->save();
        }

        $buyer = User::query()->where('email', 'pembeli@rekberly.local')->first();
        if (! $buyer) {
            $buyer = (new User)->forceFill([
                'name' => 'Siti Aminah (Pembeli)',
                'email' => 'pembeli@rekberly.local',
                'phone' => '6281300000003',
                'role' => UserRole::Buyer,
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => Hash::make('Password123!'),
            ]);
            $buyer->save();
        }

        $settings = [
            ['key' => 'platform_name', 'value' => 'REKBERLY', 'type' => 'string', 'description' => 'Nama resmi platform'],
            ['key' => 'platform_tagline', 'value' => 'Transaksi Nyaman, Semua Jadi Aman.', 'type' => 'string', 'description' => 'Tagline resmi platform'],
            ['key' => 'support_email', 'value' => 'support@rekberly.local', 'type' => 'string', 'description' => 'Email layanan bantuan'],
            ['key' => 'payment_mode', 'value' => 'sandbox_simulation', 'type' => 'string', 'description' => 'Mode pembayaran aktif saat ini'],
            ['key' => 'default_fee_percentage', 'value' => (string) config('rekberly.default_fee_percentage', 0), 'type' => 'string', 'description' => 'Persentase biaya layanan platform default (%) untuk transaksi baru.'],
            ['key' => 'auto_complete_hours', 'value' => '48', 'type' => 'integer', 'description' => 'Batas waktu (jam) konfirmasi penerimaan barang oleh pembeli sebelum transaksi otomatis selesai.'],
        ];

        foreach ($settings as $item) {
            PlatformSetting::query()->firstOrCreate(
                ['key' => $item['key']],
                array_merge($item, ['updated_by' => $admin->id]),
            );
        }

        if (Transaction::query()->count() > 0) {
            return;
        }

        // 1. Waiting Buyer
        $tx1 = Transaction::create([
            'code' => 'RKB-DEMO-0001',
            'invitation_token' => Str::random(64),
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'buyer_phone' => $buyer->phone,
            'title' => 'iPhone 15 Pro 256GB Natural Titanium',
            'description' => 'Kondisi mulus 99%, fullset box original, garansi resmi iBox.',
            'terms' => 'Wajib video unboxing tanpa jeda saat paket dibuka.',
            'amount' => 14500000,
            'fee_amount' => 0,
            'total_amount' => 14500000,
            'status' => TransactionStatus::WaitingBuyer,
            'approval_deadline' => now()->addDays(2),
            'payment_deadline' => now()->addDays(4),
        ]);
        StatusHistory::create([
            'transaction_id' => $tx1->id,
            'from_status' => null,
            'to_status' => TransactionStatus::WaitingBuyer->value,
            'changed_by' => $seller->id,
            'reason' => 'Transaksi demo dibuat.',
            'created_at' => now(),
        ]);

        // 2. Waiting Payment
        $tx2 = Transaction::create([
            'code' => 'RKB-DEMO-0002',
            'invitation_token' => Str::random(64),
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'buyer_phone' => $buyer->phone,
            'title' => 'Jasa Desain UI/UX Aplikasi Mobile',
            'description' => 'Desain 15 screen Figma beserta design system komponen.',
            'terms' => 'Revisi maksimal 3 kali.',
            'amount' => 3500000,
            'fee_amount' => 0,
            'total_amount' => 3500000,
            'status' => TransactionStatus::WaitingPayment,
            'approval_deadline' => now()->addDays(1),
            'payment_deadline' => now()->addDays(3),
            'approved_at' => now()->subHours(2),
        ]);
        StatusHistory::create([
            'transaction_id' => $tx2->id,
            'from_status' => TransactionStatus::WaitingBuyer->value,
            'to_status' => TransactionStatus::WaitingPayment->value,
            'changed_by' => $buyer->id,
            'reason' => 'Pembeli menyetujui transaksi.',
            'created_at' => now()->subHours(2),
        ]);

        // 3. Shipped
        $tx3 = Transaction::create([
            'code' => 'RKB-DEMO-0003',
            'invitation_token' => Str::random(64),
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'buyer_phone' => $buyer->phone,
            'title' => 'Keyboard Mechanical Keychron K2 Pro',
            'description' => 'Switch brown, lengkap kabel dan keycaps cadangan.',
            'amount' => 1450000,
            'fee_amount' => 0,
            'total_amount' => 1450000,
            'status' => TransactionStatus::Shipped,
            'approval_deadline' => now()->subDays(1),
            'payment_deadline' => now()->addDays(1),
            'approved_at' => now()->subDays(2),
            'paid_at' => now()->subDays(2),
            'processing_started_at' => now()->subDay(),
            'shipped_at' => now()->subHours(5),
        ]);
        Payment::create([
            'transaction_id' => $tx3->id,
            'payer_id' => $buyer->id,
            'payment_reference' => 'PAY-DEMO-0003',
            'gateway' => 'sandbox',
            'method' => 'sandbox_simulation',
            'amount' => 1450000,
            'currency' => 'IDR',
            'status' => PaymentStatus::Paid,
            'simulation_scenario' => 'success',
            'verified_at' => now()->subDays(2),
        ]);
        Shipment::create([
            'transaction_id' => $tx3->id,
            'courier_name' => 'JNE Regular',
            'tracking_number' => 'JNE9988776655',
            'shipped_date' => now()->toDateString(),
            'notes' => 'Packing bubble wrap tebal',
            'recorded_by' => $seller->id,
        ]);

        // 4. Completed
        $tx4 = Transaction::create([
            'code' => 'RKB-DEMO-0004',
            'invitation_token' => Str::random(64),
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'buyer_phone' => $buyer->phone,
            'title' => 'Monitor Dell UltraSharp 27 Inch 4K',
            'description' => 'Kondisi normal tanpa dead pixel.',
            'amount' => 6200000,
            'fee_amount' => 0,
            'total_amount' => 6200000,
            'status' => TransactionStatus::Completed,
            'approval_deadline' => now()->subDays(5),
            'payment_deadline' => now()->subDays(3),
            'approved_at' => now()->subDays(6),
            'paid_at' => now()->subDays(6),
            'processing_started_at' => now()->subDays(5),
            'shipped_at' => now()->subDays(4),
            'completed_at' => now()->subDay(),
        ]);
        Confirmation::create([
            'transaction_id' => $tx4->id,
            'buyer_id' => $buyer->id,
            'notes' => 'Barang diterima mulus dan berfungsi normal.',
            'confirmed_at' => now()->subDay(),
        ]);

        // 5. Disputed
        $tx5 = Transaction::create([
            'code' => 'RKB-DEMO-0005',
            'invitation_token' => Str::random(64),
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'buyer_name' => $buyer->name,
            'buyer_email' => $buyer->email,
            'buyer_phone' => $buyer->phone,
            'title' => 'Kamera Mirrorless Sony A6400 Body Only',
            'description' => 'Shutter count rendah 4000an.',
            'amount' => 9800000,
            'fee_amount' => 0,
            'total_amount' => 9800000,
            'status' => TransactionStatus::Disputed,
            'approval_deadline' => now()->subDays(3),
            'payment_deadline' => now()->subDay(),
            'approved_at' => now()->subDays(4),
            'paid_at' => now()->subDays(4),
            'shipped_at' => now()->subDays(2),
            'disputed_at' => now()->subHours(10),
        ]);
        Dispute::create([
            'transaction_id' => $tx5->id,
            'opened_by' => $buyer->id,
            'category' => 'Barang tidak sesuai deskripsi',
            'description' => 'Shutter count aktual saat dicek lebih dari 25.000, tidak sesuai deskripsi.',
            'status' => DisputeStatus::Open,
        ]);
    }
}
