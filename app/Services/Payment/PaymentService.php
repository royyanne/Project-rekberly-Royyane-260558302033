<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\TransactionStatusService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    public function __construct(
        public PaymentGatewayInterface $gateway,
        public TransactionStatusService $statusService,
        public NotificationService $notificationService,
        public AuditLogService $auditLogService,
    ) {}

    public function isSimulationAllowed(): bool
    {
        return app()->environment(['local', 'testing'])
            && (bool) config('rekberly.payment_simulation_enabled', false);
    }

    public function createGatewayPayment(Transaction $transaction, User $buyer): Payment
    {
        $payment = DB::transaction(function () use ($transaction, $buyer): ?Payment {
            /** @var Transaction $lockedTransaction */
            $lockedTransaction = Transaction::query()
                ->with(['seller', 'buyer'])
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->buyer_id !== $buyer->id) {
                throw new DomainException('Anda tidak memiliki hak untuk membayar transaksi ini.');
            }

            if ($lockedTransaction->status !== TransactionStatus::WaitingPayment) {
                throw new DomainException('Transaksi tidak dalam status menunggu pembayaran.');
            }

            $alreadyPaid = $lockedTransaction->payments()
                ->where('status', PaymentStatus::Paid)
                ->exists();

            if ($alreadyPaid) {
                throw new DomainException('Pembayaran untuk transaksi ini sudah terverifikasi sebelumnya.');
            }

            if ($lockedTransaction->isPaymentExpired()) {
                $this->statusService->transition(
                    $lockedTransaction,
                    TransactionStatus::Expired,
                    $buyer,
                    'Batas waktu pembayaran telah habis.',
                );

                return null;
            }

            $existingPending = $lockedTransaction->payments()
                ->where('gateway', $this->gateway->gatewayName())
                ->where('status', PaymentStatus::Pending)
                ->latest()
                ->first();

            if ($existingPending && ! empty($existingPending->gateway_payload['snap_token'])) {
                return $existingPending;
            }

            $reference = 'RKB-PAY-'.$lockedTransaction->id.'-'.strtoupper(Str::random(6));

            $payment = Payment::create([
                'transaction_id' => $lockedTransaction->id,
                'payer_id' => $buyer->id,
                'payment_reference' => $reference,
                'gateway' => $this->gateway->gatewayName(),
                'method' => $this->gateway->gatewayName().'_snap',
                'amount' => $lockedTransaction->total_amount,
                'currency' => config('rekberly.currency', 'IDR'),
                'status' => PaymentStatus::Pending,
            ]);

            $intentPayload = $this->gateway->createPaymentIntent($lockedTransaction, $payment);

            $payment->update([
                'gateway_payload' => $intentPayload,
            ]);

            return $payment->fresh();
        });

        if ($payment === null) {
            throw new DomainException('Batas waktu pembayaran telah berakhir.');
        }

        return $payment;
    }

    public function submitManualQrisProof(
        Transaction $transaction,
        User $buyer,
        UploadedFile $proofFile,
        ?string $senderNotes = null,
    ): Payment {
        $storedProofPath = null;

        try {
            $result = DB::transaction(function () use ($transaction, $buyer, $proofFile, $senderNotes, &$storedProofPath): ?array {
                /** @var Transaction $lockedTransaction */
                $lockedTransaction = Transaction::query()
                    ->with(['seller', 'buyer'])
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedTransaction->buyer_id !== $buyer->id) {
                    throw new DomainException('Anda tidak memiliki hak untuk membayar transaksi ini.');
                }

                if ($lockedTransaction->status !== TransactionStatus::WaitingPayment) {
                    throw new DomainException('Transaksi tidak dalam status menunggu pembayaran.');
                }

                $alreadyPaid = $lockedTransaction->payments()
                    ->where('status', PaymentStatus::Paid)
                    ->exists();

                if ($alreadyPaid) {
                    throw new DomainException('Pembayaran untuk transaksi ini sudah terverifikasi lunas.');
                }

                if ($lockedTransaction->isPaymentExpired()) {
                    $this->statusService->transition(
                        $lockedTransaction,
                        TransactionStatus::Expired,
                        $buyer,
                        'Batas waktu pembayaran telah habis.',
                    );

                    return null;
                }

                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
                $detectedMime = strtolower((string) ($proofFile->getMimeType() ?? ''));
                $extension = strtolower((string) $proofFile->extension());

                if (! in_array($extension, $allowedExtensions, true) || ! in_array($detectedMime, $allowedMimes, true)) {
                    throw new DomainException('Format file bukti pembayaran tidak diizinkan. Gunakan JPG, PNG, WEBP, atau PDF.');
                }

                $filename = basename(Str::uuid().'.'.$extension);
                $directory = 'payment-proofs/'.(int) $lockedTransaction->id;
                $proofPath = $proofFile->storeAs($directory, $filename, 'local');

                if (! is_string($proofPath) || str_contains($proofPath, '..') || ! str_starts_with($proofPath, $directory.'/')) {
                    throw new DomainException('Gagal menyimpan bukti pembayaran secara aman.');
                }

                $storedProofPath = $proofPath;

                $existingManual = $lockedTransaction->payments()
                    ->where('gateway', 'manual_qris')
                    ->whereIn('status', [PaymentStatus::Unpaid, PaymentStatus::Pending, PaymentStatus::Verifying])
                    ->latest()
                    ->first();

                $oldProofPath = $existingManual?->proof_path;

                if ($existingManual) {
                    $existingManual->update([
                        'status' => PaymentStatus::Verifying,
                        'proof_path' => $proofPath,
                        'sender_notes' => $senderNotes,
                        'uploaded_at' => now(),
                        'failure_reason' => null,
                    ]);
                    $payment = $existingManual->fresh();
                } else {
                    $payment = Payment::create([
                        'transaction_id' => $lockedTransaction->id,
                        'payer_id' => $buyer->id,
                        'payment_reference' => 'QRIS-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6)),
                        'gateway' => 'manual_qris',
                        'method' => 'qris_manual',
                        'amount' => $lockedTransaction->total_amount,
                        'currency' => config('rekberly.currency', 'IDR'),
                        'status' => PaymentStatus::Verifying,
                        'proof_path' => $proofPath,
                        'sender_notes' => $senderNotes,
                        'uploaded_at' => now(),
                    ]);
                }

                return [
                    'payment' => $payment,
                    'transaction' => $lockedTransaction,
                    'oldProofPath' => $oldProofPath,
                ];
            });
        } catch (Throwable $exception) {
            if ($storedProofPath !== null) {
                Storage::disk('local')->delete($storedProofPath);
            }

            throw $exception;
        }

        if ($result === null) {
            throw new DomainException('Batas waktu pembayaran telah berakhir.');
        }

        if (! empty($result['oldProofPath']) && $result['oldProofPath'] !== $storedProofPath) {
            Storage::disk('local')->delete($result['oldProofPath']);
        }

        /** @var Payment $payment */
        $payment = $result['payment'];
        /** @var Transaction $lockedTransaction */
        $lockedTransaction = $result['transaction'];

        $admins = User::query()->where('role', UserRole::Admin)->where('is_active', true)->get();

        $this->notificationService->sendToMany(
            $admins,
            'payment_verifying',
            'Bukti Pembayaran QRIS Masuk',
            "Pembeli {$buyer->name} mengunggah bukti pembayaran QRIS untuk transaksi {$lockedTransaction->code} sebesar {$lockedTransaction->formattedTotalAmount()}.",
            route('admin.payments.index'),
            ['transaction_id' => $lockedTransaction->id, 'payment_id' => $payment->id],
        );

        $this->notificationService->send(
            $buyer,
            'payment_verifying',
            'Bukti Pembayaran Diterima',
            "Bukti pembayaran QRIS untuk transaksi {$lockedTransaction->code} telah diterima dan sedang menunggu verifikasi Admin.",
            route('buyer.transactions.show', $lockedTransaction),
            ['transaction_id' => $lockedTransaction->id, 'payment_id' => $payment->id],
        );

        return $payment;
    }

    public function approveManualPayment(Payment $payment, User $admin, ?Request $request = null): Payment
    {
        $result = DB::transaction(function () use ($payment, $admin, $request): array {
            Transaction::query()
                ->whereKey($payment->transaction_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Verifying) {
                throw new DomainException('Hanya pembayaran berstatus Menunggu Verifikasi Admin yang dapat dikonfirmasi.');
            }

            $oldStatus = $lockedPayment->status->value;
            $lockedPayment->update(['verified_by' => $admin->id]);

            $verifiedResult = $this->verifyPaymentWithinTransaction(
                $lockedPayment,
                $admin,
                'Bukti pembayaran QRIS manual diverifikasi dan dikonfirmasi lunas oleh Admin.',
            );

            $this->auditLogService->log(
                admin: $admin,
                action: 'payment.verified',
                target: $verifiedResult['payment'],
                reason: 'Admin memverifikasi bukti transfer QRIS dan mengonfirmasi pembayaran lunas.',
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => PaymentStatus::Paid->value, 'transaction_status' => TransactionStatus::Paid->value],
                request: $request,
            );

            return $verifiedResult;
        });

        if ($result['shouldNotify']) {
            $this->dispatchPaymentVerifiedNotifications($result['transaction']);
        }

        return $result['payment'];
    }

    public function rejectManualPayment(Payment $payment, User $admin, string $reason, ?Request $request = null): Payment
    {
        $result = DB::transaction(function () use ($payment, $admin, $reason, $request): array {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->with(['transaction.buyer'])
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Verifying) {
                throw new DomainException('Hanya pembayaran berstatus Menunggu Verifikasi Admin yang dapat ditolak.');
            }

            $oldStatus = $lockedPayment->status->value;

            $lockedPayment->update([
                'status' => PaymentStatus::Unpaid,
                'verified_by' => $admin->id,
                'failure_reason' => $reason,
            ]);

            $this->auditLogService->log(
                admin: $admin,
                action: 'payment.rejected',
                target: $lockedPayment,
                reason: $reason,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => PaymentStatus::Unpaid->value],
                request: $request,
            );

            return [
                'payment' => $lockedPayment->fresh(),
                'transaction' => $lockedPayment->transaction,
            ];
        });

        /** @var Payment $rejectedPayment */
        $rejectedPayment = $result['payment'];
        /** @var Transaction $transaction */
        $transaction = $result['transaction'];

        if ($transaction->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'payment_rejected',
                'Bukti Pembayaran Ditolak',
                "Bukti pembayaran untuk transaksi {$transaction->code} ditolak oleh Admin. Alasan: {$reason}. Silakan unggah ulang bukti yang valid.",
                route('buyer.transactions.pay', $transaction),
                ['transaction_id' => $transaction->id, 'payment_id' => $rejectedPayment->id],
            );
        }

        return $rejectedPayment;
    }

    public function simulatePayment(Transaction $transaction, User $buyer, string $scenario): Payment
    {
        if (! $this->isSimulationAllowed()) {
            throw new DomainException('Simulasi pembayaran dinonaktifkan pada environment ini.');
        }

        if (! in_array($scenario, ['success', 'failed', 'expired'], true)) {
            throw new DomainException('Skenario simulasi pembayaran tidak valid.');
        }

        $result = DB::transaction(function () use ($transaction, $buyer, $scenario): ?array {
            /** @var Transaction $lockedTransaction */
            $lockedTransaction = Transaction::query()
                ->with(['seller', 'buyer'])
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->buyer_id !== $buyer->id) {
                throw new DomainException('Anda tidak memiliki hak untuk membayar transaksi ini.');
            }

            if ($lockedTransaction->status !== TransactionStatus::WaitingPayment) {
                throw new DomainException('Transaksi tidak dalam status menunggu pembayaran.');
            }

            $alreadyPaid = $lockedTransaction->payments()
                ->where('status', PaymentStatus::Paid)
                ->exists();

            if ($alreadyPaid) {
                throw new DomainException('Pembayaran untuk transaksi ini sudah terverifikasi sebelumnya.');
            }

            if ($lockedTransaction->isPaymentExpired()) {
                $this->statusService->transition(
                    $lockedTransaction,
                    TransactionStatus::Expired,
                    $buyer,
                    'Batas waktu pembayaran telah habis.',
                );

                return null;
            }

            $reference = 'PAY-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6));

            $payment = Payment::create([
                'transaction_id' => $lockedTransaction->id,
                'payer_id' => $buyer->id,
                'payment_reference' => $reference,
                'gateway' => $this->gateway->gatewayName(),
                'method' => 'sandbox_simulation',
                'amount' => $lockedTransaction->total_amount,
                'currency' => config('rekberly.currency', 'IDR'),
                'status' => PaymentStatus::Pending,
                'simulation_scenario' => $scenario,
            ]);

            $intentPayload = $this->gateway->createPaymentIntent($lockedTransaction, $payment, [
                'scenario' => $scenario,
            ]);

            $payment->update([
                'gateway_payload' => $intentPayload,
            ]);

            return match ($scenario) {
                'success' => array_merge(
                    $this->verifyPaymentWithinTransaction($payment, $buyer, 'Simulasi pembayaran sandbox berhasil diverifikasi.'),
                    ['outcome' => 'success'],
                ),
                'failed' => array_merge(
                    $this->failPaymentWithinTransaction($payment, 'Simulasi pembayaran gagal oleh pengguna.'),
                    ['outcome' => 'failed'],
                ),
                'expired' => array_merge(
                    $this->expirePaymentWithinTransaction($payment, $buyer, 'Simulasi pembayaran kedaluwarsa.'),
                    ['outcome' => 'expired'],
                ),
            };
        });

        if ($result === null) {
            throw new DomainException('Batas waktu pembayaran telah berakhir.');
        }

        if ($result['outcome'] === 'success' && $result['shouldNotify']) {
            $this->dispatchPaymentVerifiedNotifications($result['transaction']);
        } elseif ($result['outcome'] === 'failed' && $result['shouldNotify']) {
            $this->dispatchPaymentFailedNotification($result['transaction']);
        } elseif ($result['outcome'] === 'expired' && $result['transactionExpired']) {
            $this->dispatchPaymentExpiredNotifications($result['transaction']);
        }

        return $result['payment'];
    }

    public function markPaymentVerified(Payment $payment, ?User $actor = null, string $reason = 'Pembayaran terverifikasi.'): Payment
    {
        $result = DB::transaction(fn (): array => $this->verifyPaymentWithinTransaction($payment, $actor, $reason));

        if ($result['shouldNotify']) {
            $this->dispatchPaymentVerifiedNotifications($result['transaction']);
        }

        return $result['payment'];
    }

    public function markPaymentFailed(Payment $payment, ?User $actor = null, string $reason = 'Pembayaran gagal.'): Payment
    {
        $result = DB::transaction(fn (): array => $this->failPaymentWithinTransaction($payment, $reason));

        if ($result['shouldNotify']) {
            $this->dispatchPaymentFailedNotification($result['transaction']);
        }

        return $result['payment'];
    }

    public function markPaymentExpired(Payment $payment, ?User $actor = null, string $reason = 'Pembayaran kedaluwarsa.'): Payment
    {
        $result = DB::transaction(fn (): array => $this->expirePaymentWithinTransaction($payment, $actor, $reason));

        if ($result['transactionExpired']) {
            $this->dispatchPaymentExpiredNotifications($result['transaction']);
        }

        return $result['payment'];
    }

    /**
     * @return array{payment: Payment, shouldNotify: bool, transaction: Transaction}
     */
    private function verifyPaymentWithinTransaction(Payment $payment, ?User $actor, string $reason): array
    {
        /** @var Transaction $lockedTransaction */
        $lockedTransaction = Transaction::query()
            ->with(['seller', 'buyer'])
            ->whereKey($payment->transaction_id)
            ->lockForUpdate()
            ->firstOrFail();

        /** @var Payment $lockedPayment */
        $lockedPayment = Payment::query()
            ->whereKey($payment->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedPayment->status === PaymentStatus::Paid) {
            return [
                'payment' => $lockedPayment,
                'shouldNotify' => false,
                'transaction' => $lockedTransaction,
            ];
        }

        $alreadyPaid = $lockedTransaction->payments()
            ->where('status', PaymentStatus::Paid)
            ->exists();

        if ($alreadyPaid) {
            throw new DomainException('Pembayaran untuk transaksi ini sudah terverifikasi sebelumnya.');
        }

        if ($lockedTransaction->status !== TransactionStatus::WaitingPayment) {
            throw new DomainException('Status transaksi tidak valid untuk verifikasi pembayaran.');
        }

        $paymentAmount = number_format((float) $lockedPayment->amount, 2, '.', '');
        $transactionTotal = number_format((float) $lockedTransaction->total_amount, 2, '.', '');

        if (bccomp($paymentAmount, $transactionTotal, 2) !== 0) {
            throw new DomainException('Nominal pembayaran tidak sesuai dengan total transaksi.');
        }

        $lockedPayment->update([
            'status' => PaymentStatus::Paid,
            'verified_at' => now(),
        ]);

        $this->statusService->transition(
            $lockedTransaction,
            TransactionStatus::Paid,
            $actor,
            $reason,
            ['paid_at' => now()],
            ['payment_reference' => $lockedPayment->payment_reference],
        );

        return [
            'payment' => $lockedPayment->fresh(),
            'shouldNotify' => true,
            'transaction' => $lockedTransaction,
        ];
    }

    /**
     * @return array{payment: Payment, shouldNotify: bool, transaction: ?Transaction}
     */
    private function failPaymentWithinTransaction(Payment $payment, string $reason): array
    {
        /** @var Transaction $lockedTransaction */
        $lockedTransaction = Transaction::query()
            ->with('buyer')
            ->whereKey($payment->transaction_id)
            ->lockForUpdate()
            ->firstOrFail();

        /** @var Payment $lockedPayment */
        $lockedPayment = Payment::query()
            ->whereKey($payment->id)
            ->lockForUpdate()
            ->firstOrFail();

        if (in_array($lockedPayment->status, [PaymentStatus::Paid, PaymentStatus::Failed], true)) {
            return [
                'payment' => $lockedPayment,
                'shouldNotify' => false,
                'transaction' => $lockedTransaction,
            ];
        }

        $lockedPayment->update([
            'status' => PaymentStatus::Failed,
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);

        return [
            'payment' => $lockedPayment->fresh(),
            'shouldNotify' => $lockedTransaction->status === TransactionStatus::WaitingPayment,
            'transaction' => $lockedTransaction,
        ];
    }

    /**
     * @return array{payment: Payment, transactionExpired: bool, transaction: Transaction}
     */
    private function expirePaymentWithinTransaction(Payment $payment, ?User $actor, string $reason): array
    {
        /** @var Payment $lockedPayment */
        $lockedPayment = Payment::query()
            ->with(['transaction.buyer', 'transaction.seller'])
            ->whereKey($payment->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedPayment->status === PaymentStatus::Paid) {
            return [
                'payment' => $lockedPayment,
                'transactionExpired' => false,
                'transaction' => $lockedPayment->transaction,
            ];
        }

        $lockedPayment->update([
            'status' => PaymentStatus::Expired,
            'expired_at' => now(),
            'failure_reason' => $reason,
        ]);

        /** @var Transaction $transaction */
        $transaction = Transaction::query()
            ->with(['buyer', 'seller'])
            ->whereKey($lockedPayment->transaction_id)
            ->lockForUpdate()
            ->firstOrFail();

        $hasOtherActivePayment = $transaction->payments()
            ->whereKeyNot($lockedPayment->id)
            ->whereIn('status', [PaymentStatus::Paid, PaymentStatus::Verifying, PaymentStatus::Pending])
            ->exists();

        $transactionExpired = false;

        if ($transaction->status === TransactionStatus::WaitingPayment && ! $hasOtherActivePayment) {
            $this->statusService->transition(
                $transaction,
                TransactionStatus::Expired,
                $actor,
                $reason,
            );
            $transactionExpired = true;
        }

        return [
            'payment' => $lockedPayment->fresh(),
            'transactionExpired' => $transactionExpired,
            'transaction' => $transaction,
        ];
    }

    private function dispatchPaymentVerifiedNotifications(Transaction $transaction): void
    {
        $this->notificationService->send(
            $transaction->seller,
            'payment_paid',
            'Pembayaran Terverifikasi',
            "Pembayaran untuk transaksi {$transaction->code} sebesar {$transaction->formattedTotalAmount()} telah terverifikasi. Silakan proses pesanan.",
            route('seller.transactions.show', $transaction),
            ['transaction_id' => $transaction->id],
        );

        if ($transaction->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'payment_paid',
                'Pembayaran Berhasil',
                "Pembayaran Anda untuk transaksi {$transaction->code} telah terverifikasi.",
                route('buyer.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }
    }

    private function dispatchPaymentFailedNotification(?Transaction $transaction): void
    {
        if ($transaction?->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'payment_failed',
                'Pembayaran Gagal',
                "Percobaan pembayaran untuk transaksi {$transaction->code} gagal. Anda dapat mencoba membayar ulang sebelum batas waktu.",
                route('buyer.transactions.pay', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }
    }

    private function dispatchPaymentExpiredNotifications(Transaction $transaction): void
    {
        if ($transaction->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'payment_expired',
                'Pembayaran Kedaluwarsa',
                "Pembayaran untuk transaksi {$transaction->code} telah kedaluwarsa.",
                route('buyer.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }

        $this->notificationService->send(
            $transaction->seller,
            'payment_expired',
            'Transaksi Kedaluwarsa',
            "Pembayaran transaksi {$transaction->code} telah kedaluwarsa.",
            route('seller.transactions.show', $transaction),
            ['transaction_id' => $transaction->id],
        );
    }
}
