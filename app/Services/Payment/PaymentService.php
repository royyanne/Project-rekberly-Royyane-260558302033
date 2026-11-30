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
use Illuminate\Support\Str;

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
        return DB::transaction(function () use ($transaction, $buyer): Payment {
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

                throw new DomainException('Batas waktu pembayaran telah berakhir.');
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
    }

    public function submitManualQrisProof(
        Transaction $transaction,
        User $buyer,
        UploadedFile $proofFile,
        ?string $senderNotes = null,
    ): Payment {
        return DB::transaction(function () use ($transaction, $buyer, $proofFile, $senderNotes): Payment {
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

                throw new DomainException('Batas waktu pembayaran telah berakhir.');
            }

            $extension = strtolower($proofFile->getClientOriginalExtension() ?: 'bin');
            $filename = Str::uuid().'.'.$extension;
            $proofPath = $proofFile->storeAs("payment-proofs/{$lockedTransaction->id}", $filename, 'local');

            $existingManual = $lockedTransaction->payments()
                ->where('gateway', 'manual_qris')
                ->whereIn('status', [PaymentStatus::Unpaid, PaymentStatus::Pending, PaymentStatus::Verifying])
                ->latest()
                ->first();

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
        });
    }

    public function approveManualPayment(Payment $payment, User $admin, ?Request $request = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $request): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->with(['transaction.seller', 'transaction.buyer'])
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentStatus::Verifying) {
                throw new DomainException('Hanya pembayaran berstatus Menunggu Verifikasi Admin yang dapat dikonfirmasi.');
            }

            $oldStatus = $lockedPayment->status->value;
            $lockedPayment->update(['verified_by' => $admin->id]);

            $verified = $this->markPaymentVerified(
                $lockedPayment,
                $admin,
                'Bukti pembayaran QRIS manual diverifikasi dan dikonfirmasi lunas oleh Admin.',
            );

            $this->auditLogService->log(
                admin: $admin,
                action: 'payment.verified',
                target: $verified,
                reason: 'Admin memverifikasi bukti transfer QRIS dan mengonfirmasi pembayaran lunas.',
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => PaymentStatus::Paid->value, 'transaction_status' => TransactionStatus::Paid->value],
                request: $request,
            );

            return $verified;
        });
    }

    public function rejectManualPayment(Payment $payment, User $admin, string $reason, ?Request $request = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason, $request): Payment {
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

            $transaction = $lockedPayment->transaction;

            if ($transaction->buyer) {
                $this->notificationService->send(
                    $transaction->buyer,
                    'payment_rejected',
                    'Bukti Pembayaran Ditolak',
                    "Bukti pembayaran untuk transaksi {$transaction->code} ditolak oleh Admin. Alasan: {$reason}. Silakan unggah ulang bukti yang valid.",
                    route('buyer.transactions.pay', $transaction),
                    ['transaction_id' => $transaction->id, 'payment_id' => $lockedPayment->id],
                );
            }

            return $lockedPayment->fresh();
        });
    }

    public function simulatePayment(Transaction $transaction, User $buyer, string $scenario): Payment
    {
        if (! $this->isSimulationAllowed()) {
            throw new DomainException('Simulasi pembayaran dinonaktifkan pada environment ini.');
        }

        if (! in_array($scenario, ['success', 'failed', 'expired'], true)) {
            throw new DomainException('Skenario simulasi pembayaran tidak valid.');
        }

        return DB::transaction(function () use ($transaction, $buyer, $scenario): Payment {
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

                throw new DomainException('Batas waktu pembayaran telah berakhir.');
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
                'success' => $this->markPaymentVerified($payment, $buyer, 'Simulasi pembayaran sandbox berhasil diverifikasi.'),
                'failed' => $this->markPaymentFailed($payment, $buyer, 'Simulasi pembayaran gagal oleh pengguna.'),
                'expired' => $this->markPaymentExpired($payment, $buyer, 'Simulasi pembayaran kedaluwarsa.'),
            };
        });
    }

    public function markPaymentVerified(Payment $payment, ?User $actor = null, string $reason = 'Pembayaran terverifikasi.'): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $reason): Payment {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()
                ->with(['transaction.seller', 'transaction.buyer'])
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status === PaymentStatus::Paid) {
                return $lockedPayment;
            }

            $transaction = $lockedPayment->transaction;

            if ($transaction->status !== TransactionStatus::WaitingPayment) {
                throw new DomainException('Status transaksi tidak valid untuk verifikasi pembayaran.');
            }

            if (bccomp((string) $lockedPayment->amount, (string) $transaction->total_amount, 2) !== 0) {
                throw new DomainException('Nominal pembayaran tidak sesuai dengan total transaksi.');
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Paid,
                'verified_at' => now(),
            ]);

            $this->statusService->transition(
                $transaction,
                TransactionStatus::Paid,
                $actor,
                $reason,
                ['paid_at' => now()],
                ['payment_reference' => $lockedPayment->payment_reference],
            );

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

            return $lockedPayment->fresh();
        });
    }

    public function markPaymentFailed(Payment $payment, ?User $actor = null, string $reason = 'Pembayaran gagal.'): Payment
    {
        $payment->update([
            'status' => PaymentStatus::Failed,
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);

        $transaction = $payment->transaction()->with('buyer')->first();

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

        return $payment->fresh();
    }

    public function markPaymentExpired(Payment $payment, ?User $actor = null, string $reason = 'Pembayaran kedaluwarsa.'): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $reason): Payment {
            $payment->update([
                'status' => PaymentStatus::Expired,
                'expired_at' => now(),
                'failure_reason' => $reason,
            ]);

            $transaction = $payment->transaction()->with(['buyer', 'seller'])->firstOrFail();

            if ($transaction->status === TransactionStatus::WaitingPayment) {
                $this->statusService->transition(
                    $transaction,
                    TransactionStatus::Expired,
                    $actor,
                    $reason,
                );
            }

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

            return $payment->fresh();
        });
    }
}
