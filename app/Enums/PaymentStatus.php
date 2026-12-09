<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'UNPAID';
    case Pending = 'PENDING';
    case Verifying = 'VERIFYING';
    case Paid = 'PAID';
    case Failed = 'FAILED';
    case Expired = 'EXPIRED';
    case RefundPending = 'REFUND_PENDING';
    case Refunded = 'REFUNDED';

    /**
     * Normalize case-insensitive status strings (e.g. 'paid', 'PAID', ' settlement ') to a PaymentStatus enum.
     */
    public static function tryFromNormalized(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtoupper(trim($value));

        return match ($normalized) {
            'SETTLEMENT', 'CAPTURE', 'SUCCESS' => self::Paid,
            'CANCEL', 'DENY', 'FAILURE' => self::Failed,
            'EXPIRE' => self::Expired,
            default => self::tryFrom($normalized),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Dibayar / Ditolak',
            self::Pending => 'Menunggu',
            self::Verifying => 'Menunggu Verifikasi Admin',
            self::Paid => 'Lunas (Dana Ditahan)',
            self::Failed => 'Gagal',
            self::Expired => 'Kedaluwarsa',
            self::RefundPending => 'Menunggu Refund',
            self::Refunded => 'Dikembalikan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Unpaid => 'bg-slate-700/50 text-slate-300 border-slate-600/50',
            self::Pending => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::Verifying => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
            self::Paid => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            self::Failed => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
            self::Expired => 'bg-slate-700/50 text-slate-400 border-slate-600/50',
            self::RefundPending => 'bg-orange-500/15 text-orange-300 border-orange-500/30',
            self::Refunded => 'bg-purple-500/15 text-purple-300 border-purple-500/30',
        };
    }
}
