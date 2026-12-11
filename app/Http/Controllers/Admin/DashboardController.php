<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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

        $verifiedGmvStatusValues = [
            TransactionStatus::Paid->value,
            TransactionStatus::Processing->value,
            TransactionStatus::Shipped->value,
            TransactionStatus::Completed->value,
        ];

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
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?, ?) THEN total_amount ELSE 0 END), 0) as gmv_total', $verifiedGmvStatusValues)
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

        $financials = [
            'gmv_total' => (float) ($txStats->gmv_total ?? 0),
            'escrow_hold' => (float) ($txStats->escrow_hold ?? 0),
            'fee_revenue' => (float) ($txStats->fee_revenue ?? 0),
        ];

        $monthExpr = match (DB::getDriverName()) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'pgsql' => "TO_CHAR(created_at, 'YYYY-MM')",
            default => "DATE_FORMAT(created_at, '%Y-%m')",
        };

        $monthlyAggregates = Transaction::query()
            ->where('created_at', '>=', now()->startOfMonth()->subMonths(5))
            ->selectRaw("{$monthExpr} as month_key")
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END) as verified_count', $verifiedGmvStatusValues)
            ->selectRaw('COALESCE(SUM(CASE WHEN status IN (?, ?, ?, ?) THEN total_amount ELSE 0 END), 0) as gmv_total', $verifiedGmvStatusValues)
            ->groupByRaw($monthExpr)
            ->get()
            ->keyBy('month_key');

        $monthlyTrend = collect(range(5, 0))->map(function (int $monthsAgo) use ($monthlyAggregates): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $monthKey = $month->format('Y-m');
            $row = $monthlyAggregates->get($monthKey);

            return [
                'label' => $month->translatedFormat('M Y'),
                'count' => (int) ($row->total_count ?? 0),
                'verified_count' => (int) ($row->verified_count ?? 0),
                'gmv' => (float) ($row->gmv_total ?? 0),
            ];
        });

        $recentTransactions = Transaction::query()
            ->with(['seller', 'buyer'])
            ->latest()
            ->limit(8)
            ->get();

        $openDisputes = Dispute::query()
            ->whereIn('status', [
                DisputeStatus::Open,
                DisputeStatus::UnderReview,
            ])
            ->with(['transaction', 'opener'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact('stats', 'financials', 'monthlyTrend', 'recentTransactions', 'openDisputes'));
    }
}
