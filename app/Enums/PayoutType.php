<?php

namespace App\Enums;

enum PayoutType: string
{
    case Payout = 'PAYOUT';
    case Refund = 'REFUND';

    public function label(): string
    {
        return match ($this) {
            self::Payout => 'Pencairan Dana (Penjual)',
            self::Refund => 'Pengembalian Dana (Pembeli)',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Payout => 'bg-blue-500/15 text-blue-300 border-blue-500/30',
            self::Refund => 'bg-purple-500/15 text-purple-300 border-purple-500/30',
        };
    }
}
