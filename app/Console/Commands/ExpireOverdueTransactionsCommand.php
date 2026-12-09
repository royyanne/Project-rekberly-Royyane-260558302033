<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Services\NotificationService;
use App\Services\TransactionStatusService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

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
            try {
                $expiredTx = DB::transaction(function () use ($transaction, $statusService): Transaction {
                    /** @var Transaction $locked */
                    $locked = Transaction::query()
                        ->whereKey($transaction->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($locked->status !== TransactionStatus::WaitingBuyer) {
                        throw new DomainException('Status transaksi sudah berubah.');
                    }

                    return $statusService->transition(
                        $locked,
                        TransactionStatus::Expired,
                        null,
                        'Batas waktu persetujuan pembeli telah berakhir.',
                    )->loadMissing(['seller', 'buyer']);
                });
            } catch (Throwable $exception) {
                Log::warning('[REKBERLY ExpireOverdue Approval Skipped]', [
                    'transaction_id' => $transaction->id,
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }

            $this->notifyParticipants($expiredTx, $notificationService, 'Batas waktu persetujuan pembeli berakhir.');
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
            try {
                $expiredTx = DB::transaction(function () use ($transaction, $statusService): Transaction {
                    /** @var Transaction $locked */
                    $locked = Transaction::query()
                        ->whereKey($transaction->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $hasActivePayment = $locked->payments()
                        ->whereIn('status', [PaymentStatus::Verifying, PaymentStatus::Paid])
                        ->exists();

                    if ($locked->status !== TransactionStatus::WaitingPayment || $hasActivePayment) {
                        throw new DomainException('Status transaksi atau pembayaran sudah berubah.');
                    }

                    return $statusService->transition(
                        $locked,
                        TransactionStatus::Expired,
                        null,
                        'Batas waktu pembayaran telah berakhir.',
                    )->loadMissing(['seller', 'buyer']);
                });
            } catch (Throwable $exception) {
                Log::warning('[REKBERLY ExpireOverdue Payment Skipped]', [
                    'transaction_id' => $transaction->id,
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }

            $this->notifyParticipants($expiredTx, $notificationService, 'Batas waktu pembayaran berakhir.');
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
            try {
                $notificationService->send(
                    $transaction->seller,
                    'transaction_expired',
                    'Transaksi Kedaluwarsa',
                    "Transaksi {$transaction->code} kedaluwarsa. {$reason}",
                    route('seller.transactions.show', $transaction),
                    ['transaction_id' => $transaction->id],
                );
            } catch (Throwable $exception) {
                Log::error('[REKBERLY ExpireOverdue Seller Notification Failed]', [
                    'transaction_id' => $transaction->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($transaction->buyer) {
            try {
                $notificationService->send(
                    $transaction->buyer,
                    'transaction_expired',
                    'Transaksi Kedaluwarsa',
                    "Transaksi {$transaction->code} kedaluwarsa. {$reason}",
                    route('buyer.transactions.show', $transaction),
                    ['transaction_id' => $transaction->id],
                );
            } catch (Throwable $exception) {
                Log::error('[REKBERLY ExpireOverdue Buyer Notification Failed]', [
                    'transaction_id' => $transaction->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
