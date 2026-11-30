<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Services\NotificationService;
use App\Services\TransactionStatusService;
use Illuminate\Console\Command;

class ExpireOverdueTransactionsCommand extends Command
{
    protected $signature = 'transactions:expire-overdue';

    protected $description = 'Menandai transaksi yang melewati batas persetujuan atau batas pembayaran sebagai kedaluwarsa.';

    public function handle(
        TransactionStatusService $statusService,
        NotificationService $notificationService,
    ): int {
        $expiredCount = 0;

        $overdueApproval = Transaction::query()
            ->where('status', TransactionStatus::WaitingBuyer)
            ->where('approval_deadline', '<=', now())
            ->with(['seller', 'buyer'])
            ->get();

        foreach ($overdueApproval as $transaction) {
            $statusService->transition(
                $transaction,
                TransactionStatus::Expired,
                null,
                'Batas waktu persetujuan pembeli telah berakhir.',
            );

            $this->notifyParticipants($transaction, $notificationService, 'Batas waktu persetujuan pembeli berakhir.');
            $expiredCount++;
        }

        $overduePayment = Transaction::query()
            ->where('status', TransactionStatus::WaitingPayment)
            ->where('payment_deadline', '<=', now())
            ->whereDoesntHave('payments', function ($query): void {
                $query->whereIn('status', [PaymentStatus::Verifying, PaymentStatus::Paid]);
            })
            ->with(['seller', 'buyer'])
            ->get();

        foreach ($overduePayment as $transaction) {
            $statusService->transition(
                $transaction,
                TransactionStatus::Expired,
                null,
                'Batas waktu pembayaran telah berakhir.',
            );

            $this->notifyParticipants($transaction, $notificationService, 'Batas waktu pembayaran berakhir.');
            $expiredCount++;
        }

        $this->info("Berhasil menandai {$expiredCount} transaksi kedaluwarsa.");

        return self::SUCCESS;
    }

    private function notifyParticipants(
        Transaction $transaction,
        NotificationService $notificationService,
        string $reason,
    ): void {
        if ($transaction->seller) {
            $notificationService->send(
                $transaction->seller,
                'transaction_expired',
                'Transaksi Kedaluwarsa',
                "Transaksi {$transaction->code} kedaluwarsa. {$reason}",
                route('seller.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }

        if ($transaction->buyer) {
            $notificationService->send(
                $transaction->buyer,
                'transaction_expired',
                'Transaksi Kedaluwarsa',
                "Transaksi {$transaction->code} kedaluwarsa. {$reason}",
                route('buyer.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }
    }
}
