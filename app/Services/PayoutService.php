<?php

namespace App\Services;

use App\Enums\PayoutStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Models\Payout;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserBankAccount;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PayoutService
{
    public function __construct(
        public NotificationService $notificationService,
        public AuditLogService $auditLogService,
        public TransactionStatusService $statusService,
    ) {}

    public function createForTransaction(Transaction $transaction, PayoutType $type): Payout
    {
        return DB::transaction(function () use ($transaction, $type): Payout {
            $existing = Payout::query()
                ->where('transaction_id', $transaction->id)
                ->where('type', $type)
                ->first();

            if ($existing) {
                return $existing;
            }

            $recipient = $type === PayoutType::Payout
                ? $transaction->seller
                : $transaction->buyer;

            if (! $recipient) {
                throw new DomainException('Penerima pencairan/refund tidak ditemukan pada transaksi ini.');
            }

            $netAmount = $type === PayoutType::Payout
                ? max(0, (float) $transaction->total_amount - (float) $transaction->fee_amount)
                : (float) $transaction->total_amount;

            $bankAccount = $recipient->bankAccounts()
                ->orderByDesc('is_primary')
                ->latest()
                ->first();

            $status = $bankAccount
                ? PayoutStatus::Pending
                : PayoutStatus::WaitingBankAccount;

            $payout = Payout::create([
                'transaction_id' => $transaction->id,
                'recipient_id' => $recipient->id,
                'bank_account_id' => $bankAccount?->id,
                'amount' => $netAmount,
                'type' => $type,
                'status' => $status,
            ]);

            if (! $bankAccount) {
                $this->notificationService->send(
                    $recipient,
                    'payout_waiting_bank_account',
                    'Lengkapi Rekening Bank untuk Pencairan',
                    "Dana {$type->label()} untuk transaksi {$transaction->code} sebesar {$payout->formattedAmount()} menunggu Anda melengkapi data rekening bank tujuan.",
                    $recipient->isBuyer() ? route('buyer.refunds.index') : route('profile.edit'),
                    ['payout_id' => $payout->id, 'transaction_id' => $transaction->id],
                );
            } else {
                $this->notificationService->send(
                    $recipient,
                    'payout_queued',
                    'Antrean Pencairan Dana Dibuat',
                    "Permintaan {$type->label()} untuk transaksi {$transaction->code} sebesar {$payout->formattedAmount()} telah masuk antrean admin.",
                    $recipient->isSeller() ? route('seller.payouts.index') : route('buyer.refunds.index'),
                    ['payout_id' => $payout->id, 'transaction_id' => $transaction->id],
                );
            }

            return $payout;
        });
    }

    public function attachBankAccountToWaitingPayouts(User $user, UserBankAccount $bankAccount): int
    {
        return Payout::query()
            ->where('recipient_id', $user->id)
            ->whereIn('status', [PayoutStatus::WaitingBankAccount, PayoutStatus::Pending])
            ->update([
                'bank_account_id' => $bankAccount->id,
                'status' => PayoutStatus::Pending->value,
            ]);
    }

    public function markAsProcessed(
        Payout $payout,
        User $admin,
        string $reference,
        ?string $notes,
        UploadedFile $proofFile,
        ?Request $request = null,
    ): Payout {
        if ($payout->status !== PayoutStatus::Pending) {
            throw new DomainException('Hanya antrean pencairan berstatus PENDING yang dapat ditandai sudah ditransfer.');
        }

        return DB::transaction(function () use ($payout, $admin, $reference, $notes, $proofFile, $request): Payout {
            /** @var Payout $locked */
            $locked = Payout::query()
                ->with(['transaction', 'recipient'])
                ->whereKey($payout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PayoutStatus::Pending) {
                throw new DomainException('Status payout sudah berubah.');
            }

            $extension = strtolower($proofFile->getClientOriginalExtension() ?: 'bin');
            $filename = Str::uuid().'.'.$extension;
            $proofPath = $proofFile->storeAs("payout-proofs/{$locked->id}", $filename, 'local');

            $oldStatus = $locked->status->value;

            $locked->update([
                'status' => PayoutStatus::Processed,
                'reference' => $reference,
                'notes' => $notes,
                'proof_path' => $proofPath,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            if ($locked->type === PayoutType::Refund && $locked->transaction->status === TransactionStatus::RefundPending) {
                $this->statusService->transition(
                    $locked->transaction,
                    TransactionStatus::Refunded,
                    $admin,
                    "Refund telah ditransfer oleh admin (Ref: {$reference}).",
                    [],
                    ['payout_id' => $locked->id],
                );
            }

            $this->auditLogService->log(
                admin: $admin,
                action: 'payout.processed',
                target: $locked,
                reason: "Transfer {$locked->type->value} selesai (Ref: {$reference})",
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => PayoutStatus::Processed->value,
                    'reference' => $reference,
                    'amount' => $locked->amount,
                ],
                request: $request,
            );

            $recipient = $locked->recipient;
            $historyRoute = $recipient->isSeller()
                ? route('seller.payouts.index')
                : route('buyer.payouts.index');

            $this->notificationService->send(
                $recipient,
                'payout_processed',
                'Dana Telah Ditransfer',
                "{$locked->type->label()} untuk transaksi {$locked->transaction->code} sebesar {$locked->formattedAmount()} telah ditransfer (Ref: {$reference}).",
                $historyRoute,
                ['payout_id' => $locked->id, 'transaction_id' => $locked->transaction_id],
            );

            return $locked->fresh();
        });
    }
}
