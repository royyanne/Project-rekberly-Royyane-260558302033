<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $payment->payer_id === $user->id
            || $payment->transaction?->buyer_id === $user->id;
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
