<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeStatus;
use App\Enums\PaymentStatus;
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

        $query = Transaction::query()
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('buyer_email', 'like', "%{$search}%");
                });
            })
            ->with(['seller', 'buyer'])
            ->latest('id');

        $filename = 'rekberly-transaksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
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
                'Penanggung Biaya',
                'Biaya Admin',
                'Total',
                'Dana Bersih Penjual',
                'Status',
                'Tanggal Dibuat',
            ]);

            foreach ($query->lazy(200) as $tx) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($tx->code),
                    $this->sanitizeCsvCell($tx->title),
                    $this->sanitizeCsvCell($tx->seller?->name ?? 'Pengguna Terhapus'),
                    $this->sanitizeCsvCell($tx->buyer?->name ?? $tx->buyer_name),
                    $this->sanitizeCsvCell($tx->buyer?->email ?? $tx->buyer_email),
                    (string) $tx->amount,
                    $this->sanitizeCsvCell($tx->feeBearerLabel()),
                    (string) $tx->fee_amount,
                    (string) $tx->total_amount,
                    (string) $tx->sellerNetAmount(),
                    $this->sanitizeCsvCell($tx->status->label()),
                    $this->sanitizeCsvCell($tx->created_at->format('Y-m-d H:i:s')),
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

        $admin = $request->user();

        try {
            $result = DB::transaction(function () use ($transaction, $admin, $validated): array {
                /** @var Transaction $locked */
                $locked = Transaction::query()
                    ->with('buyer')
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $oldStatus = $locked->status->value;

                if ($locked->status === TransactionStatus::WaitingPayment
                    && $locked->payments()->whereIn('status', [PaymentStatus::Verifying, PaymentStatus::Paid])->exists()) {
                    throw new DomainException('Transaksi memiliki pembayaran yang sedang diverifikasi atau sudah lunas. Verifikasi atau tolak pembayaran terlebih dahulu.');
                }

                $requiresRefund = $locked->status === TransactionStatus::Disputed && $locked->buyer !== null;
                $targetStatus = $requiresRefund ? TransactionStatus::RefundPending : TransactionStatus::Cancelled;

                $attributes = ['cancellation_reason' => $validated['reason']];

                if ($requiresRefund) {
                    $attributes['cancelled_at'] = now();
                }

                $updatedTx = $this->statusService->transition(
                    $locked,
                    $targetStatus,
                    $admin,
                    $validated['reason'],
                    $attributes,
                );

                if ($oldStatus === TransactionStatus::Disputed->value) {
                    $updatedTx->disputes()
                        ->whereIn('status', [DisputeStatus::Open, DisputeStatus::UnderReview])
                        ->update([
                            'status' => DisputeStatus::Closed,
                            'resolution_decision' => "Transaksi dibatalkan oleh admin: {$validated['reason']}",
                            'resolved_by' => $admin->id,
                            'resolved_at' => now(),
                        ]);

                    if ($requiresRefund) {
                        $this->payoutService->createForTransaction($updatedTx, PayoutType::Refund);
                    }
                }

                return [
                    'oldStatus' => $oldStatus,
                    'newStatus' => $updatedTx->status->value,
                    'requiresRefund' => $requiresRefund,
                ];
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $this->auditLogService->log(
            admin: $request->user(),
            action: 'transaction.cancelled',
            target: $transaction,
            reason: $validated['reason'],
            oldValues: ['status' => $result['oldStatus']],
            newValues: ['status' => $result['newStatus']],
            request: $request,
        );

        $notificationBody = $result['requiresRefund']
            ? "Transaksi {$transaction->code} dibatalkan oleh administrator dan masuk antrean pengembalian dana (refund). Alasan: {$validated['reason']}"
            : "Transaksi {$transaction->code} dibatalkan oleh administrator. Alasan: {$validated['reason']}";

        foreach ([$transaction->seller, $transaction->buyer] as $participant) {
            if ($participant) {
                $this->notificationService->send(
                    $participant,
                    'transaction_cancelled',
                    'Transaksi Dibatalkan Admin',
                    $notificationBody,
                    $participant->isSeller()
                        ? route('seller.transactions.show', $transaction)
                        : route('buyer.transactions.show', $transaction),
                    ['transaction_id' => $transaction->id],
                );
            }
        }

        $flashMessage = $result['requiresRefund']
            ? 'Transaksi berhasil dibatalkan, sengketa ditutup, dan antrean pengembalian dana (REFUND_PENDING) telah dibuat.'
            : 'Transaksi berhasil dibatalkan dan dicatat dalam audit log.';

        return back()->with('success', $flashMessage);
    }

    private function sanitizeCsvCell(?string $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && (preg_match('/^[=+\-@\t\r\n]/', $text) === 1 || preg_match('/^[=+\-@\t\r\n]/', ltrim($text)) === 1)) {
            return "'".$text;
        }

        return $text;
    }
}
