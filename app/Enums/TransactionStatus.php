<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case WaitingBuyer = 'WAITING_BUYER';
    case WaitingPayment = 'WAITING_PAYMENT';
    case Paid = 'PAID';
    case Processing = 'PROCESSING';
    case Shipped = 'SHIPPED';
    case Completed = 'COMPLETED';
    case Rejected = 'REJECTED';
    case Cancelled = 'CANCELLED';
    case Expired = 'EXPIRED';
    case Disputed = 'DISPUTED';
    case RefundPending = 'REFUND_PENDING';
    case Refunded = 'REFUNDED';

    public function label(): string
    {
        return match ($this) {
            self::WaitingBuyer => 'Menunggu Persetujuan Pembeli',
            self::WaitingPayment => 'Menunggu Pembayaran',
            self::Paid => 'Dibayar (Terverifikasi)',
            self::Processing => 'Sedang Diproses',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak Pembeli',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
            self::Disputed => 'Dalam Proses Refund',
            self::RefundPending => 'Menunggu Refund',
            self::Refunded => 'Dana Dikembalikan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::WaitingBuyer => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
            self::WaitingPayment => 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30',
            self::Paid => 'bg-indigo-100 text-indigo-800 border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30',
            self::Processing => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
            self::Shipped => 'bg-cyan-100 text-cyan-800 border-cyan-200 dark:bg-cyan-500/15 dark:text-cyan-300 dark:border-cyan-500/30',
            self::Completed => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
            self::Rejected, self::Cancelled, self::Expired => 'bg-slate-200 text-slate-700 border-slate-300 dark:bg-slate-700/50 dark:text-slate-300 dark:border-slate-600/50',
            self::Disputed => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
            self::RefundPending => 'bg-orange-100 text-orange-800 border-orange-200 dark:bg-orange-500/15 dark:text-orange-300 dark:border-orange-500/30',
            self::Refunded => 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-500/15 dark:text-purple-300 dark:border-purple-500/30',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::WaitingBuyer => [self::WaitingPayment, self::Rejected, self::Expired, self::Cancelled],
            self::WaitingPayment => [self::Paid, self::Expired, self::Cancelled],
            self::Paid => [self::Processing, self::Disputed, self::RefundPending],
            self::Processing => [self::Shipped, self::Disputed, self::RefundPending],
            self::Shipped => [self::Completed, self::Disputed],
            self::Disputed => [self::Paid, self::Processing, self::Shipped, self::Completed, self::RefundPending, self::Cancelled],
            self::RefundPending => [self::Refunded],
            self::Completed, self::Rejected, self::Cancelled, self::Expired, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function canBeDisputed(): bool
    {
        return in_array($this, [self::Paid, self::Processing, self::Shipped], true);
    }
}
