<?php

namespace App\Console\Commands;

use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendTransactionReminders extends Command
{
    protected $signature = 'transactions:send-reminders';

    protected $description = 'Mengirim notifikasi pengingat otomatis sebelum batas waktu pembayaran atau auto-complete berakhir.';

    public function handle(NotificationService $notificationService): int
    {
        $now = now();
        $sentCount = 0;

        $paymentReminders = Transaction::query()
            ->where('status', TransactionStatus::WaitingPayment)
            ->whereNotNull('payment_deadline')
            ->where('payment_deadline', '>', $now)
            ->where('payment_deadline', '<=', $now->copy()->addHours(2))
            ->whereNull('payment_reminder_sent_at')
            ->with('buyer')
            ->get();

        foreach ($paymentReminders as $transaction) {
            if ($transaction->buyer) {
                $notificationService->send(
                    $transaction->buyer,
                    'payment_deadline_reminder',
                    'Pengingat Batas Waktu Pembayaran',
                    "Segera selesaikan pembayaran transaksi {$transaction->code} sebelum batas waktu habis.",
                    route('buyer.transactions.pay', $transaction),
                    ['transaction_id' => $transaction->id],
                );
            }

            $transaction->update(['payment_reminder_sent_at' => $now]);
            $sentCount++;
        }

        $autoCompleteReminders = Transaction::query()
            ->where('status', TransactionStatus::Shipped)
            ->whereNotNull('auto_complete_at')
            ->where('auto_complete_at', '>', $now)
            ->where('auto_complete_at', '<=', $now->copy()->addHours(3))
            ->whereNull('auto_complete_reminder_sent_at')
            ->with('buyer')
            ->get();

        foreach ($autoCompleteReminders as $transaction) {
            if ($transaction->buyer) {
                $notificationService->send(
                    $transaction->buyer,
                    'auto_complete_reminder',
                    'Pengingat Konfirmasi Penerimaan Barang',
                    "Pesanan {$transaction->code} akan selesai otomatis dalam beberapa jam. Segera konfirmasi atau ajukan kendala jika belum sesuai.",
                    route('buyer.transactions.show', $transaction),
                    ['transaction_id' => $transaction->id],
                );
            }

            $transaction->update(['auto_complete_reminder_sent_at' => $now]);
            $sentCount++;
        }

        $this->info("Berhasil mengirim {$sentCount} pengingat transaksi.");

        return self::SUCCESS;
    }
}
