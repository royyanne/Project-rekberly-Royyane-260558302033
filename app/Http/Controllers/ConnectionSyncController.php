<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class ConnectionSyncController extends Controller
{
    public function ping(): JsonResponse
    {
        try {
            DB::select('select 1');
        } catch (Throwable) {
            return response()->json([
                'status' => 'degraded',
                'db' => 'error',
                'message' => 'Server database REKBERLY sedang mengalami gangguan.',
                'server_time' => now()->toIso8601String(),
            ], 503, [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
                'Pragma' => 'no-cache',
            ]);
        }

        return response()->json([
            'status' => 'ok',
            'db' => 'ok',
            'server_time' => now()->toIso8601String(),
            'timestamp' => now()->timestamp,
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
        ]);
    }

    public function offline(): View
    {
        return view('offline');
    }

    public function serverError(): View
    {
        return view('server-error');
    }

    public function transactionStatus(Request $request, Transaction $transaction): JsonResponse
    {
        Gate::authorize('view', $transaction);

        $fresh = Transaction::query()
            ->with(['latestPayment', 'shipment', 'activeDispute'])
            ->findOrFail($transaction->id);

        return response()->json([
            'verified' => true,
            'server_time' => now()->toIso8601String(),
            'transaction' => $this->serializeTransactionSnapshot($fresh),
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
        ]);
    }

    public function transactionsBatch(Request $request): JsonResponse
    {
        $user = $request->user();

        $rawIds = $request->query('ids', '');
        $ids = collect(is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds))
            ->map(fn (mixed $id): int => (int) trim((string) $id))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->take(30)
            ->values();

        $query = Transaction::query()
            ->with(['latestPayment', 'shipment', 'activeDispute']);

        if ($user->isSeller()) {
            $query->where('seller_id', $user->id);
        } elseif ($user->isBuyer()) {
            $query->where(function ($subQuery) use ($user): void {
                $subQuery->where('buyer_id', $user->id)
                    ->orWhere(function ($emailQuery) use ($user): void {
                        $emailQuery->whereNull('buyer_id')
                            ->whereRaw('LOWER(buyer_email) = ?', [strtolower($user->email)]);
                    });
            });
        }

        if ($ids->isNotEmpty()) {
            $query->whereIn('id', $ids->all());
        } else {
            $query->latest()->limit(15);
        }

        $transactions = $query->get()
            ->map(fn (Transaction $transaction): array => $this->serializeTransactionSnapshot($transaction))
            ->values();

        $unreadNotifications = $user->appNotifications()
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'verified' => true,
            'server_time' => now()->toIso8601String(),
            'unread_notifications' => $unreadNotifications,
            'transactions' => $transactions,
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTransactionSnapshot(Transaction $transaction): array
    {
        $latestPayment = $transaction->latestPayment;
        $status = $transaction->status;

        $isPaymentVerified = $latestPayment?->status === PaymentStatus::Paid
            || in_array($status, [
                TransactionStatus::Paid,
                TransactionStatus::Processing,
                TransactionStatus::Shipped,
                TransactionStatus::Completed,
                TransactionStatus::Disputed,
                TransactionStatus::RefundPending,
                TransactionStatus::Refunded,
            ], true);

        return [
            'id' => $transaction->id,
            'code' => $transaction->code,
            'status' => $status->value,
            'status_label' => $status->label(),
            'status_badge_classes' => $status->badgeClasses(),
            'payment_status' => $latestPayment?->status?->value,
            'payment_status_label' => $latestPayment?->status?->label(),
            'is_payment_verified' => $isPaymentVerified,
            'has_shipment' => $transaction->shipment !== null,
            'has_open_dispute' => $transaction->activeDispute !== null && ! $transaction->activeDispute->status->isResolved(),
            'updated_at' => $transaction->updated_at?->toIso8601String(),
        ];
    }
}
