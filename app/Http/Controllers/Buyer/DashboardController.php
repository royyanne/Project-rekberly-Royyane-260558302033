<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $buyer = $request->user();

        $baseQuery = Transaction::query()->where(function ($query) use ($buyer): void {
            $query->where('buyer_id', $buyer->id);

            if ($buyer->hasVerifiedEmail()) {
                $query->orWhere(function ($subQuery) use ($buyer): void {
                    $subQuery->whereNull('buyer_id')
                        ->whereRaw('LOWER(buyer_email) = ?', [strtolower($buyer->email)]);
                });
            }
        });

        $stats = [
            'invitations' => (clone $baseQuery)->where('status', TransactionStatus::WaitingBuyer)->count(),
            'waiting_payment' => (clone $baseQuery)->where('status', TransactionStatus::WaitingPayment)->count(),
            'processing' => (clone $baseQuery)->whereIn('status', [TransactionStatus::Paid, TransactionStatus::Processing])->count(),
            'shipped' => (clone $baseQuery)->where('status', TransactionStatus::Shipped)->count(),
            'waiting_confirmation' => (clone $baseQuery)->where('status', TransactionStatus::Shipped)->count(),
            'completed' => (clone $baseQuery)->where('status', TransactionStatus::Completed)->count(),
            'problematic' => (clone $baseQuery)->whereIn('status', [
                TransactionStatus::Disputed,
                TransactionStatus::Rejected,
                TransactionStatus::Cancelled,
                TransactionStatus::Expired,
                TransactionStatus::RefundPending,
                TransactionStatus::Refunded,
            ])->count(),
            'active_escrow_total' => (float) (clone $baseQuery)->whereIn('status', [
                TransactionStatus::Paid,
                TransactionStatus::Processing,
                TransactionStatus::Shipped,
                TransactionStatus::Disputed,
            ])->sum('total_amount'),
        ];

        $recentTransactions = (clone $baseQuery)
            ->with(['seller', 'shipment', 'payments'])
            ->latest()
            ->limit(8)
            ->get();

        return view('buyer.dashboard', compact('stats', 'recentTransactions'));
    }
}
