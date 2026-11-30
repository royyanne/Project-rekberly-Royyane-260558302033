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
            self::WaitingBuyer => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::WaitingPayment => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
            self::Paid => 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30',
            self::Processing => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
            self::Shipped => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
            self::Completed => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            self::Rejected, self::Cancelled, self::Expired => 'bg-slate-700/50 text-slate-300 border-slate-600/50',
            self::Disputed => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
            self::RefundPending => 'bg-orange-500/15 text-orange-300 border-orange-500/30',
            self::Refunded => 'bg-purple-500/15 text-purple-300 border-purple-500/30',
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
