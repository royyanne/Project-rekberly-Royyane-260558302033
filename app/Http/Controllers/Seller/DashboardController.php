<?php

namespace App\Http\Controllers\Seller;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $seller = $request->user();

        $baseQuery = Transaction::query()->where('seller_id', $seller->id);

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'waiting_buyer' => (clone $baseQuery)->where('status', TransactionStatus::WaitingBuyer)->count(),
            'waiting_payment' => (clone $baseQuery)->where('status', TransactionStatus::WaitingPayment)->count(),
            'processing' => (clone $baseQuery)->whereIn('status', [TransactionStatus::Paid, TransactionStatus::Processing])->count(),
            'shipped' => (clone $baseQuery)->where('status', TransactionStatus::Shipped)->count(),
            'completed' => (clone $baseQuery)->where('status', TransactionStatus::Completed)->count(),
            'problematic' => (clone $baseQuery)->whereIn('status', [
                TransactionStatus::Disputed,
                TransactionStatus::Rejected,
                TransactionStatus::Cancelled,
                TransactionStatus::Expired,
                TransactionStatus::RefundPending,
                TransactionStatus::Refunded,
            ])->count(),
        ];

        $recentTransactions = (clone $baseQuery)
            ->with(['buyer', 'shipment'])
            ->latest()
            ->limit(8)
            ->get();

        $trustSummary = $seller->sellerTrustSummary();
        $recentReviews = $seller->sellerReviews()
            ->with(['buyer', 'transaction'])
            ->latest()
            ->limit(3)
            ->get();

        return view('seller.dashboard', compact('stats', 'recentTransactions', 'trustSummary', 'recentReviews'));
    }
}
