<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\PayoutService;
use App\Services\TransactionStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function __construct(
        public TransactionStatusService $statusService,
        public AuditLogService $auditLogService,
        public NotificationService $notificationService,
        public PayoutService $payoutService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $transactions = Transaction::query()
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('buyer_email', 'like', "%{$search}%");
                });
            })
            ->with(['seller', 'buyer', 'latestPayment'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statuses = TransactionStatus::cases();

        return view('admin.transactions.index', compact('transactions', 'statuses', 'statusFilter', 'search'));
    }

    public function export(Request $request): StreamedResponse
    {
        $statusFilter = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $transactions = Transaction::query()
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('buyer_email', 'like', "%{$search}%");
                });
            })
            ->with(['seller', 'buyer'])
            ->latest()
            ->get();

        $filename = 'rekberly-transaksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($transactions): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Transaksi',
                'Judul',
                'Penjual',
                'Pembeli',
                'Email Pembeli',
                'Nominal',
                'Biaya Admin',
                'Total',
                'Status',
                'Tanggal Dibuat',
            ]);

            foreach ($transactions as $tx) {
                fputcsv($handle, [
                    $tx->code,
                    $tx->title,
                    $tx->seller?->name ?? 'Pengguna Terhapus',
                    $tx->buyer?->name ?? $tx->buyer_name,
                    $tx->buyer?->email ?? $tx->buyer_email,
                    (string) $tx->amount,
                    (string) $tx->fee_amount,
                    (string) $tx->total_amount,
                    $tx->status->label(),
                    $tx->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load([
            'seller',
            'buyer',
            'payments',
            'shipment',
            'confirmation',
            'disputes.opener',
            'messages.user',
            'statusHistories.changer',
        ]);

        return view('admin.transactions.show', compact('transaction'));
    }

    public function cancel(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $oldStatus = $transaction->status->value;
        $admin = $request->user();

        try {
            DB::transaction(function () use ($transaction, $admin, $validated, $oldStatus): void {
                $cancelledTx = $this->statusService->transition(
                    $transaction,
                    TransactionStatus::Cancelled,
                    $admin,
                    $validated['reason'],
                    ['cancellation_reason' => $validated['reason']],
                );

                if ($oldStatus === TransactionStatus::Disputed->value) {
                    $cancelledTx->disputes()
                        ->whereIn('status', [DisputeStatus::Open, DisputeStatus::UnderReview])
                        ->update([
                            'status' => DisputeStatus::Closed,
                            'resolution_decision' => "Transaksi dibatalkan oleh admin: {$validated['reason']}",
                            'resolved_by' => $admin->id,
                            'resolved_at' => now(),
                        ]);

                    if ($cancelledTx->buyer) {
                        $this->payoutService->createForTransaction($cancelledTx, PayoutType::Refund);
                    }
                }
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $this->auditLogService->log(
            admin: $request->user(),
            action: 'transaction.cancelled',
            target: $transaction,
            reason: $validated['reason'],
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => TransactionStatus::Cancelled->value],
            request: $request,
        );

        foreach ([$transaction->seller, $transaction->buyer] as $participant) {
            if ($participant) {
                $this->notificationService->send(
                    $participant,
                    'transaction_cancelled',
                    'Transaksi Dibatalkan Admin',
                    "Transaksi {$transaction->code} dibatalkan oleh administrator. Alasan: {$validated['reason']}",
                    $participant->isSeller()
                        ? route('seller.transactions.show', $transaction)
                        : route('buyer.transactions.show', $transaction),
                    ['transaction_id' => $transaction->id],
                );
            }
        }

        return back()->with('success', 'Transaksi berhasil dibatalkan dan dicatat dalam audit log.');
    }
}
