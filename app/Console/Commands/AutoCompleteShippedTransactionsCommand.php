<?php

namespace App\Console\Commands;

use App\Enums\DisputeStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Services\NotificationService;
use App\Services\PayoutService;
use App\Services\TransactionStatusService;
use Illuminate\Console\Command;

class AutoCompleteShippedTransactionsCommand extends Command
{
    protected $signature = 'transactions:auto-complete';

    protected $description = 'Menyelesaikan otomatis transaksi berstatus SHIPPED yang melewati batas waktu konfirmasi pembeli.';

    public function handle(
        TransactionStatusService $statusService,
        PayoutService $payoutService,
        NotificationService $notificationService,
    ): int {
        $now = now();
        $hours = max(1, (int) PlatformSetting::getValue('auto_complete_hours', 48));
        $cutoff = $now->copy()->subHours($hours);

        $transactions = Transaction::query()
            ->where('status', TransactionStatus::Shipped)
            ->where(function ($query) use ($now, $cutoff): void {
                $query->where(function ($subQuery) use ($now): void {
                    $subQuery->whereNotNull('auto_complete_at')
                        ->where('auto_complete_at', '<=', $now);
                })->orWhere(function ($subQuery) use ($cutoff): void {
                    $subQuery->whereNull('auto_complete_at')
                        ->whereNotNull('shipped_at')
                        ->where('shipped_at', '<=', $cutoff);
                });
            })
            ->whereDoesntHave('disputes', function ($query): void {
                $query->whereIn('status', [DisputeStatus::Open, DisputeStatus::UnderReview]);
            })
            ->with(['seller', 'buyer'])
            ->get();

        $completedCount = 0;

        foreach ($transactions as $transaction) {
            $completed = $statusService->transition(
                $transaction,
                TransactionStatus::Completed,
                null,
                "Transaksi otomatis selesai setelah melewati batas konfirmasi {$hours} jam sejak pengiriman.",
            );

            $payoutService->createForTransaction($completed, PayoutType::Payout);

            if ($completed->seller) {
                $notificationService->send(
                    $completed->seller,
                    'transaction_auto_completed',
                    'Transaksi Selesai Otomatis',
                    "Transaksi {$completed->code} telah selesai otomatis setelah {$hours} jam. Dana masuk antrean pencairan.",
                    route('seller.transactions.show', $completed),
                    ['transaction_id' => $completed->id],
                );
            }

            if ($completed->buyer) {
                $notificationService->send(
                    $completed->buyer,
                    'transaction_auto_completed',
                    'Transaksi Selesai Otomatis',
                    "Transaksi {$completed->code} otomatis selesai karena melewati batas konfirmasi {$hours} jam.",
                    route('buyer.transactions.show', $completed),
                    ['transaction_id' => $completed->id],
                );
            }

            $completedCount++;
        }

        $this->info("Berhasil menyelesaikan otomatis {$completedCount} transaksi.");

        return self::SUCCESS;
    }
}
