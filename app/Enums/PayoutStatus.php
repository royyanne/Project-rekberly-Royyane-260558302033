<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case Pending = 'PENDING';
    case WaitingBankAccount = 'WAITING_BANK_ACCOUNT';
    case Processed = 'PROCESSED';
    case Failed = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Transfer',
            self::WaitingBankAccount => 'Menunggu Rekening Bank',
            self::Processed => 'Sudah Ditransfer',
            self::Failed => 'Gagal',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            self::WaitingBankAccount => 'bg-orange-500/15 text-orange-300 border-orange-500/30',
            self::Processed => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            self::Failed => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
        };
    }
}
