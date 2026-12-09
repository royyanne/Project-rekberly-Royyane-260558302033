<?php

namespace App\Services\Payment;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\NotificationService;

class PaymentNotifier
{
    public function __construct(
        public NotificationService $notificationService,
    ) {}

    public function manualProofSubmitted(Transaction $transaction, User $buyer, Payment $payment): void
    {
        $admins = User::query()->where('role', UserRole::Admin)->where('is_active', true)->get();

        $this->notificationService->sendToMany(
            $admins,
            'payment_verifying',
            'Bukti Pembayaran QRIS Masuk',
            "Pembeli {$buyer->name} mengunggah bukti pembayaran QRIS untuk transaksi {$transaction->code} sebesar {$transaction->formattedTotalAmount()}.",
            route('admin.payments.index'),
            ['transaction_id' => $transaction->id, 'payment_id' => $payment->id],
        );

        $this->notificationService->send(
            $buyer,
            'payment_verifying',
            'Bukti Pembayaran Diterima',
            "Bukti pembayaran QRIS untuk transaksi {$transaction->code} telah diterima dan sedang menunggu verifikasi Admin.",
            route('buyer.transactions.show', $transaction),
            ['transaction_id' => $transaction->id, 'payment_id' => $payment->id],
        );
    }

    public function manualPaymentRejected(Transaction $transaction, Payment $payment, string $reason): void
    {
        if ($transaction->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'payment_rejected',
                'Bukti Pembayaran Ditolak',
                "Bukti pembayaran untuk transaksi {$transaction->code} ditolak oleh Admin. Alasan: {$reason}. Silakan unggah ulang bukti yang valid.",
                route('buyer.transactions.pay', $transaction),
                ['transaction_id' => $transaction->id, 'payment_id' => $payment->id],
            );
        }
    }

    public function verified(Transaction $transaction): void
    {
        if ($transaction->seller) {
            $this->notificationService->send(
                $transaction->seller,
                'payment_paid',
                'Pembayaran Terverifikasi',
                "Pembayaran untuk transaksi {$transaction->code} sebesar {$transaction->formattedTotalAmount()} telah terverifikasi. Silakan proses pesanan.",
                route('seller.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }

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

    public function failed(?Transaction $transaction): void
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

    public function expired(Transaction $transaction): void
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

        if ($transaction->seller) {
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
}
