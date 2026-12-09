<?php

namespace App\Policies;

use App\Models\Payout;
use App\Models\User;

class PayoutPolicy
{
    public function view(User $user, Payout $payout): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $payout->recipient_id === $user->id;
    }

    public function process(User $user, Payout $payout): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
