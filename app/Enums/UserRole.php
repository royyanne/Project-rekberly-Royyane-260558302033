<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Seller = 'seller';
    case Buyer = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Seller => 'Penjual',
            self::Buyer => 'Pembeli',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Seller => 'seller.dashboard',
            self::Buyer => 'buyer.dashboard',
        };
    }
}
