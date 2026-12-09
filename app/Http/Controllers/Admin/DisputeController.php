<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\PayoutService;
use App\Services\TransactionStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DisputeController extends Controller
{
    public function __construct(
        public TransactionStatusService $statusService,
        public AuditLogService $auditLogService,
        public NotificationService $notificationService,
        public PayoutService $payoutService,
    ) {}

    public function index(): View
    {
        $disputes = Dispute::query()
            ->with(['transaction.seller', 'transaction.buyer', 'opener'])
            ->latest()
            ->paginate(15);

        return view('admin.disputes.index', compact('disputes'));
    }

    public function show(Dispute $dispute): View
    {
        $dispute->load([
            'transaction.seller',
            'transaction.buyer',
            'transaction.shipment',
            'transaction.payments',
            'opener',
            'resolver',
            'messages.user',
        ]);

        return view('admin.disputes.show', compact('dispute'));
    }

    public function resolve(Request $request, Dispute $dispute): RedirectResponse
    {
        Gate::authorize('resolve', $dispute);

        if ($dispute->status->isResolved()) {
            return back()->withErrors(['status' => 'Pengajuan refund ini sudah berstatus final dan tidak dapat diubah lagi.']);
        }

        $dispute->loadMissing('transaction');
        $requestedStatus = $request->string('status')->toString();
        $isUnderReview = $requestedStatus === DisputeStatus::UnderReview->value;
        $isPartialRefund = $requestedStatus === DisputeStatus::ResolvedPartial->value;
        $maxTransactionAmount = (float) $dispute->transaction->total_amount;

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                DisputeStatus::UnderReview->value,
                DisputeStatus::ResolvedBuyer->value,
                DisputeStatus::ResolvedSeller->value,
                DisputeStatus::ResolvedPartial->value,
                DisputeStatus::Closed->value,
            ])],
            'admin_notes' => ['required', 'string', 'min:5', 'max:2000'],
            'resolution_decision' => $isUnderReview
                ? ['nullable', 'string', 'max:2000']
                : ['required', 'string', 'min:5', 'max:2000'],
            'buyer_refund_amount' => $isPartialRefund
                ? ['required', 'numeric', 'min:1', 'lt:'.$maxTransactionAmount]
                : ['nullable', 'numeric'],
        ], [
            'buyer_refund_amount.required' => 'Nominal refund parsial untuk pembeli wajib diisi.',
            'buyer_refund_amount.min' => 'Nominal refund parsial untuk pembeli minimal Rp 1.',
            'buyer_refund_amount.lt' => 'Nominal refund parsial harus lebih kecil dari total dana transaksi agar sisa dana dapat dicairkan ke penjual.',
        ]);

        $admin = $request->user();
        $targetDisputeStatus = DisputeStatus::from($validated['status']);

        try {
            $result = DB::transaction(function () use ($dispute, $admin, $validated, $targetDisputeStatus): array {
                /** @var Dispute $lockedDispute */
                $lockedDispute = Dispute::query()
                    ->with(['transaction.seller', 'transaction.buyer'])
                    ->whereKey($dispute->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedDispute->status->isResolved()) {
                    throw new DomainException('Pengajuan refund ini sudah berstatus final dan tidak dapat diubah lagi.');
                }

                $oldDisputeStatus = $lockedDispute->status->value;
                $transaction = $lockedDispute->transaction;
                $buyerRefundAmount = null;
                $sellerPayoutAmount = null;

                if ($targetDisputeStatus === DisputeStatus::ResolvedPartial) {
                    $totalPool = round((float) $transaction->total_amount, 2);
                    $buyerRefundAmount = round((float) $validated['buyer_refund_amount'], 2);

                    if ($buyerRefundAmount < 1 || $buyerRefundAmount >= $totalPool) {
                        throw new DomainException('Nominal refund parsial pembeli harus lebih dari Rp 0 dan lebih kecil dari total dana transaksi.');
                    }

                    $sellerPayoutAmount = round($totalPool - $buyerRefundAmount, 2);
                }

                $decisionText = trim((string) ($validated['resolution_decision'] ?? ''));

                $lockedDispute->update([
                    'status' => $targetDisputeStatus,
                    'admin_notes' => $validated['admin_notes'],
                    'resolution_decision' => $decisionText !== '' ? $decisionText : $lockedDispute->resolution_decision,
                    'buyer_refund_amount' => $buyerRefundAmount,
                    'seller_payout_amount' => $sellerPayoutAmount,
                    'resolved_by' => $targetDisputeStatus->isResolved() ? $admin->id : null,
                    'resolved_at' => $targetDisputeStatus->isResolved() ? now() : null,
                ]);

                if ($transaction->status === TransactionStatus::Disputed && $targetDisputeStatus->isResolved()) {
                    $targetTxStatus = match ($targetDisputeStatus) {
                        DisputeStatus::ResolvedBuyer, DisputeStatus::ResolvedPartial => TransactionStatus::RefundPending,
                        DisputeStatus::ResolvedSeller, DisputeStatus::Closed => TransactionStatus::Completed,
                        default => TransactionStatus::Disputed,
                    };

                    if ($targetTxStatus !== TransactionStatus::Disputed) {
                        $reasonText = $targetDisputeStatus === DisputeStatus::ResolvedPartial
                            ? 'Keputusan refund parsial admin (Pembeli: Rp '.number_format((float) $buyerRefundAmount, 0, ',', '.').', Penjual: Rp '.number_format((float) $sellerPayoutAmount, 0, ',', '.')."): {$decisionText}"
                            : "Keputusan pengajuan refund admin: {$decisionText}";

                        $metadata = ['dispute_id' => $lockedDispute->id];

                        if ($targetDisputeStatus === DisputeStatus::ResolvedPartial) {
                            $metadata['buyer_refund_amount'] = $buyerRefundAmount;
                            $metadata['seller_payout_amount'] = $sellerPayoutAmount;
                        }

                        $updatedTransaction = $this->statusService->transition(
                            $transaction,
                            $targetTxStatus,
                            $admin,
                            $reasonText,
                            [],
                            $metadata,
                        );

                        if ($targetDisputeStatus === DisputeStatus::ResolvedBuyer) {
                            $this->payoutService->createForTransaction($updatedTransaction, PayoutType::Refund);
                        } elseif ($targetDisputeStatus === DisputeStatus::ResolvedPartial) {
                            $this->payoutService->createForTransaction($updatedTransaction, PayoutType::Refund, $buyerRefundAmount);
                            $this->payoutService->createForTransaction($updatedTransaction, PayoutType::Payout, $sellerPayoutAmount);
                        } elseif (in_array($targetDisputeStatus, [DisputeStatus::ResolvedSeller, DisputeStatus::Closed], true)) {
                            $this->payoutService->createForTransaction($updatedTransaction, PayoutType::Payout);
                        }
                    }
                }

                return [
                    'dispute' => $lockedDispute->fresh(),
                    'transaction' => $transaction->fresh(['seller', 'buyer']),
                    'oldStatus' => $oldDisputeStatus,
                ];
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        /** @var Dispute $resolvedDispute */
        $resolvedDispute = $result['dispute'];
        /** @var Transaction $transaction */
        $transaction = $result['transaction'];
        $oldDisputeStatus = $result['oldStatus'];

        $auditReason = trim((string) ($validated['resolution_decision'] ?? '')) !== ''
            ? (string) $validated['resolution_decision']
            : (string) $validated['admin_notes'];

        $auditNewValues = [
            'status' => $targetDisputeStatus->value,
            'admin_notes' => $validated['admin_notes'],
        ];

        if ($targetDisputeStatus === DisputeStatus::ResolvedPartial) {
            $auditNewValues['buyer_refund_amount'] = $resolvedDispute->buyer_refund_amount;
            $auditNewValues['seller_payout_amount'] = $resolvedDispute->seller_payout_amount;
        }

        $this->auditLogService->log(
            admin: $admin,
            action: 'dispute.updated',
            target: $resolvedDispute,
            reason: $auditReason,
            oldValues: ['status' => $oldDisputeStatus],
            newValues: $auditNewValues,
            request: $request,
        );

        foreach ([$transaction->seller, $transaction->buyer] as $participant) {
            if ($participant) {
                $this->notificationService->send(
                    $participant,
                    'dispute_resolved',
                    'Pembaruan Keputusan Refund',
                    "Status pengajuan refund transaksi {$transaction->code} diperbarui menjadi {$targetDisputeStatus->label()}.",
                    route('disputes.show', $resolvedDispute),
                    ['dispute_id' => $resolvedDispute->id, 'transaction_id' => $transaction->id],
                );
            }
        }

        return back()->with('success', 'Keputusan pengajuan refund berhasil disimpan dan dicatat ke audit log.');
    }
}
