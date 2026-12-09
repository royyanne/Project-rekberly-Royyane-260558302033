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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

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
            try {
                $completed = DB::transaction(function () use ($transaction, $statusService, $payoutService, $hours): Transaction {
                    /** @var Transaction $locked */
                    $locked = Transaction::query()
                        ->whereKey($transaction->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $hasActiveDispute = $locked->disputes()
                        ->whereIn('status', [DisputeStatus::Open, DisputeStatus::UnderReview])
                        ->exists();

                    if ($locked->status !== TransactionStatus::Shipped || $hasActiveDispute) {
                        throw new \DomainException('Transaksi tidak memenuhi syarat auto-complete saat dikunci.');
                    }

                    $completed = $statusService->transition(
                        $locked,
                        TransactionStatus::Completed,
                        null,
                        "Transaksi otomatis selesai setelah melewati batas konfirmasi {$hours} jam sejak pengiriman.",
                    );

                    $payoutService->createForTransaction($completed, PayoutType::Payout);

                    return $completed->loadMissing(['seller', 'buyer']);
                });
            } catch (Throwable $exception) {
                Log::warning('[REKBERLY AutoComplete Skipped]', [
                    'transaction_id' => $transaction->id,
                    'error' => $exception->getMessage(),
                ]);

                continue;
            }

            try {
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
            } catch (Throwable $exception) {
                Log::error('[REKBERLY AutoComplete Notification Failed]', [
                    'transaction_id' => $completed->id,
                    'error' => $exception->getMessage(),
                ]);
            }

            $completedCount++;
        }

        $this->info("Berhasil menyelesaikan otomatis {$completedCount} transaksi.");

        return self::SUCCESS;
    }
}
