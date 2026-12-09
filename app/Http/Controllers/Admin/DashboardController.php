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
        $userStats = User::query()
            ->selectRaw('COUNT(*) as total_users')
            ->selectRaw('SUM(CASE WHEN role = ? THEN 1 ELSE 0 END) as total_sellers', [UserRole::Seller->value])
            ->selectRaw('SUM(CASE WHEN role = ? THEN 1 ELSE 0 END) as total_buyers', [UserRole::Buyer->value])
            ->first();

        $txStats = Transaction::query()
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as waiting_buyer', [TransactionStatus::WaitingBuyer->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as waiting_payment', [TransactionStatus::WaitingPayment->value])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as processing', [
                TransactionStatus::Paid->value,
                TransactionStatus::Processing->value,
                TransactionStatus::Shipped->value,
            ])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed', [TransactionStatus::Completed->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as disputed', [TransactionStatus::Disputed->value])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as cancelled_or_rejected', [
                TransactionStatus::Cancelled->value,
                TransactionStatus::Rejected->value,
                TransactionStatus::Expired->value,
            ])
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?, ?) THEN total_amount ELSE 0 END), 0) as gmv_total', [
                TransactionStatus::Paid->value,
                TransactionStatus::Processing->value,
                TransactionStatus::Shipped->value,
                TransactionStatus::Completed->value,
            ])
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?, ?, ?) THEN total_amount ELSE 0 END), 0) as escrow_hold', [
                TransactionStatus::Paid->value,
                TransactionStatus::Processing->value,
                TransactionStatus::Shipped->value,
                TransactionStatus::Disputed->value,
                TransactionStatus::RefundPending->value,
            ])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN fee_amount ELSE 0 END), 0) as fee_revenue', [
                TransactionStatus::Completed->value,
            ])
            ->first();

        $stats = [
            'total_users' => (int) ($userStats->total_users ?? 0),
            'total_sellers' => (int) ($userStats->total_sellers ?? 0),
            'total_buyers' => (int) ($userStats->total_buyers ?? 0),
            'total_transactions' => (int) ($txStats->total_transactions ?? 0),
            'waiting_buyer' => (int) ($txStats->waiting_buyer ?? 0),
            'waiting_payment' => (int) ($txStats->waiting_payment ?? 0),
            'processing' => (int) ($txStats->processing ?? 0),
            'completed' => (int) ($txStats->completed ?? 0),
            'disputed' => (int) ($txStats->disputed ?? 0),
            'cancelled_or_rejected' => (int) ($txStats->cancelled_or_rejected ?? 0),
        ];

        $verifiedGmvStatuses = [
            TransactionStatus::Paid,
            TransactionStatus::Processing,
            TransactionStatus::Shipped,
            TransactionStatus::Completed,
        ];

        $financials = [
            'gmv_total' => (float) ($txStats->gmv_total ?? 0),
            'escrow_hold' => (float) ($txStats->escrow_hold ?? 0),
            'fee_revenue' => (float) ($txStats->fee_revenue ?? 0),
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
