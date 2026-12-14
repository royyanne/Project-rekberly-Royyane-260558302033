<?php

namespace App\Policies;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->id === $transaction->seller_id) {
            return true;
        }

        if ($transaction->buyer_id !== null && $user->id === $transaction->buyer_id) {
            return true;
        }

        return $user->isBuyer()
            && $transaction->buyer_id === null
            && strcasecmp($user->email, $transaction->buyer_email) === 0;
    }

    public function respondInvitation(User $user, Transaction $transaction): bool
    {
        if (! $user->isBuyer()) {
            return false;
        }

        if ($transaction->status !== TransactionStatus::WaitingBuyer) {
            return false;
        }

        if ($transaction->buyer_id !== null) {
            return $transaction->buyer_id === $user->id;
        }

        return strcasecmp($user->email, $transaction->buyer_email) === 0;
    }

    public function pay(User $user, Transaction $transaction): bool
    {
        return $user->isBuyer()
            && $transaction->buyer_id === $user->id
            && $transaction->status === TransactionStatus::WaitingPayment;
    }

    public function processAndShip(User $user, Transaction $transaction): bool
    {
        return $user->isSeller()
            && $transaction->seller_id === $user->id
            && in_array($transaction->status, [TransactionStatus::Paid, TransactionStatus::Processing], true);
    }

    public function rejectPaidOrder(User $user, Transaction $transaction): bool
    {
        return $user->isSeller()
            && $transaction->seller_id === $user->id
            && in_array($transaction->status, [TransactionStatus::Paid, TransactionStatus::Processing], true);
    }

    public function updateShipment(User $user, Transaction $transaction): bool
    {
        return $user->isSeller()
            && $transaction->seller_id === $user->id
            && $transaction->status === TransactionStatus::Shipped
            && $transaction->shipment !== null;
    }

    public function confirmReceipt(User $user, Transaction $transaction): bool
    {
        return $user->isBuyer()
            && $transaction->buyer_id === $user->id
            && $transaction->status === TransactionStatus::Shipped;
    }

    public function cancelBySeller(User $user, Transaction $transaction): bool
    {
        if (! $user->isSeller() || $transaction->seller_id !== $user->id) {
            return false;
        }

        if (! in_array($transaction->status, [TransactionStatus::WaitingBuyer, TransactionStatus::WaitingPayment], true)) {
            return false;
        }

        return ! $transaction->payments()
            ->whereIn('status', [PaymentStatus::Verifying, PaymentStatus::Paid])
            ->exists();
    }

    public function openDispute(User $user, Transaction $transaction): bool
    {
        $isParticipant = $user->id === $transaction->seller_id
            || ($transaction->buyer_id !== null && $user->id === $transaction->buyer_id);

        return $isParticipant && $transaction->status->canBeDisputed();
    }

    public function sendMessage(User $user, Transaction $transaction): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->id === $transaction->seller_id
            || ($transaction->buyer_id !== null && $user->id === $transaction->buyer_id);
    }
}
