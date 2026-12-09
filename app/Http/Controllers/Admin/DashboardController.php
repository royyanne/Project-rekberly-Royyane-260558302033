<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'total_users' => User::query()->count(),
            'total_sellers' => User::query()->where('role', UserRole::Seller)->count(),
            'total_buyers' => User::query()->where('role', UserRole::Buyer)->count(),
            'total_transactions' => Transaction::query()->count(),
            'waiting_buyer' => Transaction::query()->where('status', TransactionStatus::WaitingBuyer)->count(),
            'waiting_payment' => Transaction::query()->where('status', TransactionStatus::WaitingPayment)->count(),
            'processing' => Transaction::query()->whereIn('status', [TransactionStatus::Paid, TransactionStatus::Processing, TransactionStatus::Shipped])->count(),
            'completed' => Transaction::query()->where('status', TransactionStatus::Completed)->count(),
            'disputed' => Transaction::query()->where('status', TransactionStatus::Disputed)->count(),
            'cancelled_or_rejected' => Transaction::query()->whereIn('status', [TransactionStatus::Cancelled, TransactionStatus::Rejected, TransactionStatus::Expired])->count(),
        ];

        $verifiedGmvStatuses = [
            TransactionStatus::Paid,
            TransactionStatus::Processing,
            TransactionStatus::Shipped,
            TransactionStatus::Completed,
        ];

        $financials = [
            'gmv_total' => (float) Transaction::query()
                ->whereIn('status', $verifiedGmvStatuses)
                ->sum('total_amount'),
            'escrow_hold' => (float) Transaction::query()
                ->whereIn('status', [
                    TransactionStatus::Paid,
                    TransactionStatus::Processing,
                    TransactionStatus::Shipped,
                    TransactionStatus::Disputed,
                    TransactionStatus::RefundPending,
                ])
                ->sum('total_amount'),
            'fee_revenue' => (float) Transaction::query()
                ->where('status', TransactionStatus::Completed)
                ->sum('fee_amount'),
        ];

        $recentSixMonths = Transaction::query()
            ->where('created_at', '>=', now()->startOfMonth()->subMonths(5))
            ->get(['created_at', 'total_amount', 'status']);

        $monthlyTrend = collect(range(5, 0))->map(function (int $monthsAgo) use ($recentSixMonths, $verifiedGmvStatuses): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $monthKey = $month->format('Y-m');
            $items = $recentSixMonths->filter(fn (Transaction $tx): bool => $tx->created_at->format('Y-m') === $monthKey);
            $verifiedItems = $items->filter(fn (Transaction $tx): bool => in_array($tx->status, $verifiedGmvStatuses, true));

            return [
                'label' => $month->translatedFormat('M Y'),
                'count' => $items->count(),
                'verified_count' => $verifiedItems->count(),
                'gmv' => (float) $verifiedItems->sum('total_amount'),
            ];
        });

        $recentTransactions = Transaction::query()
            ->with(['seller', 'buyer'])
            ->latest()
            ->limit(8)
            ->get();

        $openDisputes = Dispute::query()
            ->with(['transaction', 'opener'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'financials', 'monthlyTrend', 'recentTransactions', 'openDisputes'));
    }
}
