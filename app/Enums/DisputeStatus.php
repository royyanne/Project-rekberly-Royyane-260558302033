<?php

namespace App\Enums;

enum DisputeStatus: string
{
    case Open = 'OPEN';
    case UnderReview = 'UNDER_REVIEW';
    case ResolvedBuyer = 'RESOLVED_BUYER';
    case ResolvedSeller = 'RESOLVED_SELLER';
    case ResolvedPartial = 'RESOLVED_PARTIAL';
    case Closed = 'CLOSED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Dibuka',
            self::UnderReview => 'Dalam Peninjauan Admin',
            self::ResolvedBuyer => 'Selesai (Memihak Pembeli)',
            self::ResolvedSeller => 'Selesai (Memihak Penjual)',
            self::ResolvedPartial => 'Selesai (Refund Parsial)',
            self::Closed => 'Ditutup',
            self::Cancelled => 'Dibatalkan Pembeli',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
            self::UnderReview => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::ResolvedBuyer, self::ResolvedSeller => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            self::ResolvedPartial => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
            self::Closed, self::Cancelled => 'bg-slate-700/50 text-slate-300 border-slate-600/50',
        };
    }

    public function isResolved(): bool
    {
        return in_array($this, [self::ResolvedBuyer, self::ResolvedSeller, self::ResolvedPartial, self::Closed, self::Cancelled], true);
    }
}
