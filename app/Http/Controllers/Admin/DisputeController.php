<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use App\Services\PayoutService;
use App\Services\TransactionStatusService;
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

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                DisputeStatus::UnderReview->value,
                DisputeStatus::ResolvedBuyer->value,
                DisputeStatus::ResolvedSeller->value,
                DisputeStatus::Closed->value,
            ])],
            'admin_notes' => ['required', 'string', 'min:5', 'max:2000'],
            'resolution_decision' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $admin = $request->user();
        $targetDisputeStatus = DisputeStatus::from($validated['status']);
        $oldDisputeStatus = $dispute->status->value;
        $transaction = $dispute->transaction;

        DB::transaction(function () use ($dispute, $transaction, $admin, $validated, $targetDisputeStatus): void {
            $dispute->update([
                'status' => $targetDisputeStatus,
                'admin_notes' => $validated['admin_notes'],
                'resolution_decision' => $validated['resolution_decision'],
                'resolved_by' => $targetDisputeStatus->isResolved() ? $admin->id : null,
                'resolved_at' => $targetDisputeStatus->isResolved() ? now() : null,
            ]);

            if ($transaction->status === TransactionStatus::Disputed && $targetDisputeStatus->isResolved()) {
                $targetTxStatus = match ($targetDisputeStatus) {
                    DisputeStatus::ResolvedBuyer => TransactionStatus::RefundPending,
                    DisputeStatus::ResolvedSeller => TransactionStatus::Completed,
                    DisputeStatus::Closed => TransactionStatus::Completed,
                    default => TransactionStatus::Disputed,
                };

                if ($targetTxStatus !== TransactionStatus::Disputed) {
                    $updatedTransaction = $this->statusService->transition(
                        $transaction,
                        $targetTxStatus,
                        $admin,
                        "Keputusan pengajuan refund admin: {$validated['resolution_decision']}",
                        [],
                        ['dispute_id' => $dispute->id],
                    );

                    if ($targetDisputeStatus === DisputeStatus::ResolvedBuyer) {
                        $this->payoutService->createForTransaction($updatedTransaction, PayoutType::Refund);
                    } elseif (in_array($targetDisputeStatus, [DisputeStatus::ResolvedSeller, DisputeStatus::Closed], true)) {
                        $this->payoutService->createForTransaction($updatedTransaction, PayoutType::Payout);
                    }
                }
            }
        });

        $this->auditLogService->log(
            admin: $admin,
            action: 'dispute.updated',
            target: $dispute,
            reason: $validated['resolution_decision'],
            oldValues: ['status' => $oldDisputeStatus],
            newValues: ['status' => $targetDisputeStatus->value, 'admin_notes' => $validated['admin_notes']],
            request: $request,
        );

        foreach ([$transaction->seller, $transaction->buyer] as $participant) {
            if ($participant) {
                $this->notificationService->send(
                    $participant,
                    'dispute_resolved',
                    'Pembaruan Keputusan Refund',
                    "Status pengajuan refund transaksi {$transaction->code} diperbarui menjadi {$targetDisputeStatus->label()}.",
                    route('disputes.show', $dispute),
                    ['dispute_id' => $dispute->id],
                );
            }
        }

        return back()->with('success', 'Keputusan pengajuan refund berhasil disimpan dan dicatat ke audit log.');
    }
}
