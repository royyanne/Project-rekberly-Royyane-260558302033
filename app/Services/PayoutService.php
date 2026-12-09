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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PayoutService
{
    public function __construct(
        public NotificationService $notificationService,
        public AuditLogService $auditLogService,
        public TransactionStatusService $statusService,
    ) {}

    public function createForTransaction(Transaction $transaction, PayoutType $type, ?float $customAmount = null): Payout
    {
        $result = DB::transaction(function () use ($transaction, $type, $customAmount): array {
            /** @var Transaction $lockedTransaction */
            $lockedTransaction = Transaction::query()
                ->with(['seller', 'buyer'])
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = Payout::query()
                ->where('transaction_id', $lockedTransaction->id)
                ->where('type', $type)
                ->first();

            if ($existing) {
                return [
                    'payout' => $existing,
                    'created' => false,
                ];
            }

            $recipient = $type === PayoutType::Payout
                ? $lockedTransaction->seller
                : $lockedTransaction->buyer;

            if (! $recipient) {
                throw new DomainException('Penerima pencairan/refund tidak ditemukan pada transaksi ini.');
            }

            if ($customAmount !== null) {
                if ($customAmount <= 0) {
                    throw new DomainException('Nominal pencairan/refund harus lebih besar dari Rp 0.');
                }

                $netAmount = round($customAmount, 2);
            } else {
                $netAmount = $type === PayoutType::Payout
                    ? max(0, (float) $lockedTransaction->total_amount - (float) $lockedTransaction->fee_amount)
                    : (float) $lockedTransaction->total_amount;
            }

            $bankAccount = $recipient->bankAccounts()
                ->orderByDesc('is_primary')
                ->latest()
                ->first();

            $status = $bankAccount
                ? PayoutStatus::Pending
                : PayoutStatus::WaitingBankAccount;

            $payout = Payout::create([
                'transaction_id' => $lockedTransaction->id,
                'recipient_id' => $recipient->id,
                'bank_account_id' => $bankAccount?->id,
                'amount' => $netAmount,
                'type' => $type,
                'status' => $status,
            ]);

            return [
                'payout' => $payout,
                'created' => true,
                'recipient' => $recipient,
                'transaction' => $lockedTransaction,
                'hasBankAccount' => $bankAccount !== null,
            ];
        });

        /** @var Payout $payout */
        $payout = $result['payout'];

        if ($result['created']) {
            /** @var User $recipient */
            $recipient = $result['recipient'];
            /** @var Transaction $lockedTransaction */
            $lockedTransaction = $result['transaction'];

            if (! $result['hasBankAccount']) {
                $this->notificationService->send(
                    $recipient,
                    'payout_waiting_bank_account',
                    'Lengkapi Rekening Bank untuk Pencairan',
                    "Dana {$type->label()} untuk transaksi {$lockedTransaction->code} sebesar {$payout->formattedAmount()} menunggu Anda melengkapi data rekening bank tujuan.",
                    $recipient->isBuyer() ? route('buyer.refunds.index') : route('seller.payouts.index'),
                    ['payout_id' => $payout->id, 'transaction_id' => $lockedTransaction->id],
                );
            } else {
                $this->notificationService->send(
                    $recipient,
                    'payout_queued',
                    'Antrean Pencairan Dana Dibuat',
                    "Permintaan {$type->label()} untuk transaksi {$lockedTransaction->code} sebesar {$payout->formattedAmount()} telah masuk antrean admin.",
                    $recipient->isSeller() ? route('seller.payouts.index') : route('buyer.refunds.index'),
                    ['payout_id' => $payout->id, 'transaction_id' => $lockedTransaction->id],
                );
            }
        }

        return $payout;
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

        $storedProofPath = null;

        try {
            $result = DB::transaction(function () use ($payout, $admin, $reference, $notes, $proofFile, $request, &$storedProofPath): array {
                /** @var Payout $locked */
                $locked = Payout::query()
                    ->with(['transaction', 'recipient'])
                    ->whereKey($payout->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== PayoutStatus::Pending) {
                    throw new DomainException('Status payout sudah berubah.');
                }

                if ($locked->bank_account_id === null) {
                    throw new DomainException('Rekening tujuan pencairan belum tersedia.');
                }

                $extension = strtolower($proofFile->extension() ?: 'bin');
                $filename = Str::uuid().'.'.$extension;
                $proofPath = $proofFile->storeAs("payout-proofs/{$locked->id}", $filename, 'local');
                $storedProofPath = $proofPath;

                $oldStatus = $locked->status->value;

                $locked->update([
                    'status' => PayoutStatus::Processed,
                    'reference' => $reference,
                    'notes' => $notes,
                    'proof_path' => $proofPath,
                    'processed_by' => $admin->id,
                    'processed_at' => now(),
                ]);

                $updatedTransaction = $locked->transaction;

                if ($locked->type === PayoutType::Refund && $locked->transaction->status === TransactionStatus::RefundPending) {
                    $updatedTransaction = $this->statusService->transition(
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

                return [
                    'payout' => $locked->fresh(),
                    'recipient' => $locked->recipient,
                    'transaction' => $updatedTransaction,
                ];
            });
        } catch (Throwable $exception) {
            if ($storedProofPath !== null) {
                Storage::disk('local')->delete($storedProofPath);
            }

            throw $exception;
        }

        /** @var Payout $processedPayout */
        $processedPayout = $result['payout'];
        /** @var User $recipient */
        $recipient = $result['recipient'];
        /** @var Transaction $transaction */
        $transaction = $result['transaction'];

        $historyRoute = $recipient->isSeller()
            ? route('seller.payouts.index')
            : route('buyer.payouts.index');

        $this->notificationService->send(
            $recipient,
            'payout_processed',
            'Dana Telah Ditransfer',
            "{$processedPayout->type->label()} untuk transaksi {$transaction->code} sebesar {$processedPayout->formattedAmount()} telah ditransfer (Ref: {$reference}).",
            $historyRoute,
            ['payout_id' => $processedPayout->id, 'transaction_id' => $processedPayout->transaction_id],
        );

        return $processedPayout;
    }
}
