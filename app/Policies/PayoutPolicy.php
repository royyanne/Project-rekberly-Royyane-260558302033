<?php

namespace App\Policies;

use App\Enums\PayoutStatus;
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

    public function confirmReceipt(User $user, Payout $payout): bool
    {
        return $user->is_active
            && $payout->recipient_id === $user->id
            && $payout->status === PayoutStatus::Processed
            && $payout->recipient_confirmed_at === null;
    }

    public function reportIssue(User $user, Payout $payout): bool
    {
        return $user->is_active
            && $payout->recipient_id === $user->id
            && $payout->status === PayoutStatus::Processed
            && $payout->recipient_confirmed_at === null
            && $payout->recipient_reported_at === null;
    }
}
