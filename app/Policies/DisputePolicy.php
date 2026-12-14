<?php

namespace App\Policies;

use App\Enums\TransactionStatus;
use App\Models\Dispute;
use App\Models\User;

class DisputePolicy
{
    public function view(User $user, Dispute $dispute): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $transaction = $dispute->transaction;

        return $user->id === $transaction->seller_id
            || ($transaction->buyer_id !== null && $user->id === $transaction->buyer_id);
    }

    public function reply(User $user, Dispute $dispute): bool
    {
        return $this->view($user, $dispute) && ! $dispute->status->isResolved();
    }

    public function resolve(User $user, Dispute $dispute): bool
    {
        return $user->isAdmin();
    }

    public function cancelByBuyer(User $user, Dispute $dispute): bool
    {
        $transaction = $dispute->transaction;

        return $user->isBuyer()
            && $dispute->opened_by === $user->id
            && $transaction->buyer_id === $user->id
            && $transaction->status === TransactionStatus::Disputed
            && ! $dispute->status->isResolved();
    }

    public function acceptBySeller(User $user, Dispute $dispute): bool
    {
        $transaction = $dispute->transaction;

        return $user->isSeller()
            && $transaction->seller_id === $user->id
            && $transaction->buyer_id !== null
            && $dispute->opened_by !== $user->id
            && $transaction->status === TransactionStatus::Disputed
            && ! $dispute->status->isResolved();
    }
}
