<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\StatusHistory;
use App\Models\Transaction;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class TransactionStatusService
{
    public function __construct(
        public NotificationService $notificationService,
    ) {}

    /**
     * Transition a transaction to a new status with strict state machine validation.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $metadata
     */
    public function transition(
        Transaction $transaction,
        TransactionStatus $targetStatus,
        ?User $actor = null,
        ?string $reason = null,
        array $attributes = [],
        array $metadata = [],
    ): Transaction {
        return DB::transaction(function () use ($transaction, $targetStatus, $actor, $reason, $attributes, $metadata): Transaction {
            /** @var Transaction $locked */
            $locked = Transaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $locked->status;

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw new DomainException("Perubahan status dari {$currentStatus->value} ke {$targetStatus->value} tidak diizinkan.");
            }

            $timestampColumn = match ($targetStatus) {
                TransactionStatus::WaitingPayment => 'approved_at',
                TransactionStatus::Rejected => 'rejected_at',
                TransactionStatus::Paid => 'paid_at',
                TransactionStatus::Processing => 'processing_started_at',
                TransactionStatus::Shipped => 'shipped_at',
                TransactionStatus::Completed => 'completed_at',
                TransactionStatus::Cancelled => 'cancelled_at',
                TransactionStatus::Expired => 'expired_at',
                TransactionStatus::Disputed => 'disputed_at',
                TransactionStatus::Refunded => 'refunded_at',
                default => null,
            };

            $updateData = array_merge($attributes, [
                'status' => $targetStatus,
            ]);

            if ($timestampColumn !== null && ! isset($updateData[$timestampColumn])) {
                $updateData[$timestampColumn] = now();
            }

            $locked->update($updateData);

            StatusHistory::create([
                'transaction_id' => $locked->id,
                'from_status' => $currentStatus->value,
                'to_status' => $targetStatus->value,
                'changed_by' => $actor?->id,
                'reason' => $reason,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }
}
