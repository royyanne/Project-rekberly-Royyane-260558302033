<?php

namespace App\Http\Controllers;

use App\Enums\DisputeStatus;
use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Http\Requests\Dispute\StoreDisputeMessageRequest;
use App\Http\Requests\Dispute\StoreDisputeRequest;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\PlatformSetting;
use App\Models\Transaction;
use App\Models\TransactionMessage;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PayoutService;
use App\Services\TransactionStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DisputeController extends Controller
{
    public function __construct(
        public TransactionStatusService $statusService,
        public NotificationService $notificationService,
        public PayoutService $payoutService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $disputes = Dispute::query()
            ->whereHas('transaction', function ($query) use ($user): void {
                if (! $user->isAdmin()) {
                    $query->where('seller_id', $user->id)
                        ->orWhere('buyer_id', $user->id);
                }
            })
            ->with(['transaction.seller', 'transaction.buyer', 'opener'])
            ->latest()
            ->paginate(12);

        return view('disputes.index', compact('disputes'));
    }

    public function create(Transaction $transaction): View
    {
        Gate::authorize('openDispute', $transaction);

        return view('disputes.create', compact('transaction'));
    }

    public function store(StoreDisputeRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('openDispute', $transaction);

        $user = $request->user();
        $validated = $request->validated();
        $evidencePaths = [];

        try {
            $dispute = DB::transaction(function () use ($request, $transaction, $user, $validated, &$evidencePaths): Dispute {
                $dispute = Dispute::create([
                    'transaction_id' => $transaction->id,
                    'opened_by' => $user->id,
                    'category' => $validated['category'],
                    'description' => $validated['description'],
                    'status' => DisputeStatus::Open,
                ]);

                if ($request->hasFile('evidences')) {
                    foreach ($request->file('evidences') as $file) {
                        $extension = strtolower($file->extension() ?: 'bin');
                        $filename = Str::uuid().'.'.$extension;
                        $path = $file->storeAs("dispute-evidence/{$dispute->id}", $filename, 'local');
                        $evidencePaths[] = $path;
                    }
                }

                if ($evidencePaths !== []) {
                    $dispute->update(['evidence_paths' => $evidencePaths]);
                }

                $this->statusService->transition(
                    $transaction,
                    TransactionStatus::Disputed,
                    $user,
                    "Pengajuan refund dibuka: {$validated['category']}",
                    [],
                    ['dispute_id' => $dispute->id],
                );

                return $dispute;
            });
        } catch (DomainException $exception) {
            if ($evidencePaths !== []) {
                Storage::disk('local')->delete($evidencePaths);
            }

            return back()->withErrors(['status' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            if ($evidencePaths !== []) {
                Storage::disk('local')->delete($evidencePaths);
            }

            throw $exception;
        }

        $recipients = collect([$transaction->seller, $transaction->buyer])
            ->merge(User::query()->where('role', 'admin')->get())
            ->filter()
            ->unique('id');

        foreach ($recipients as $recipient) {
            $url = $recipient->isAdmin()
                ? route('admin.disputes.show', $dispute)
                : route('disputes.show', $dispute);

            $this->notificationService->send(
                $recipient,
                'dispute_opened',
                'Pengajuan Refund Dibuka',
                "Pengajuan refund baru dibuka pada transaksi {$transaction->code} oleh {$user->name}.",
                $url,
                ['dispute_id' => $dispute->id, 'transaction_id' => $transaction->id],
            );
        }

        return redirect()->route('disputes.show', $dispute)
            ->with('success', 'Pengajuan refund berhasil dikirim. Tim admin REKBERLY akan meninjau bukti yang Anda lampirkan.');
    }

    public function show(Dispute $dispute): View
    {
        Gate::authorize('view', $dispute);

        $dispute->load([
            'transaction.seller',
            'transaction.buyer',
            'transaction.shipment',
            'opener',
            'resolver',
            'messages.user',
        ]);

        return view('disputes.show', compact('dispute'));
    }

    public function storeMessage(StoreDisputeMessageRequest $request, Dispute $dispute): RedirectResponse
    {
        Gate::authorize('reply', $dispute);

        $user = $request->user();
        $attachmentPath = null;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $extension = strtolower($file->extension() ?: 'bin');
            $filename = Str::uuid().'.'.$extension;
            $attachmentPath = $file->storeAs("dispute-evidence/{$dispute->id}", $filename, 'local');
        }

        DisputeMessage::create([
            'dispute_id' => $dispute->id,
            'user_id' => $user->id,
            'message' => $request->validated('message'),
            'attachment_path' => $attachmentPath,
        ]);

        $transaction = $dispute->transaction;
        $recipients = collect([$transaction->seller, $transaction->buyer])
            ->filter(fn ($participant) => $participant && $participant->id !== $user->id);

        foreach ($recipients as $recipient) {
            $this->notificationService->send(
                $recipient,
                'dispute_updated',
                'Balasan Pengajuan Refund Baru',
                "{$user->name} menambahkan pesan pada pengajuan refund transaksi {$transaction->code}.",
                route('disputes.show', $dispute),
                ['dispute_id' => $dispute->id],
            );
        }

        return back()->with('success', 'Pesan pengajuan refund berhasil dikirim.');
    }

    public function evidence(Dispute $dispute, string $filename): StreamedResponse
    {
        Gate::authorize('view', $dispute);

        $safeFilename = basename($filename);
        $path = "dispute-evidence/{$dispute->id}/{$safeFilename}";

        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path);
    }

    public function cancelByBuyer(Request $request, Dispute $dispute): RedirectResponse
    {
        Gate::authorize('cancelByBuyer', $dispute);

        $buyer = $request->user();
        $closingNote = 'Pengajuan refund dibatalkan/ditarik oleh Pembeli karena masalah telah diselesaikan.';

        try {
            $transaction = DB::transaction(function () use ($dispute, $buyer, $closingNote): Transaction {
                /** @var Dispute $lockedDispute */
                $lockedDispute = Dispute::query()
                    ->whereKey($dispute->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedDispute->status->isResolved()) {
                    throw new DomainException('Pengajuan refund ini sudah berstatus final dan tidak dapat dibatalkan.');
                }

                /** @var Transaction $tx */
                $tx = $lockedDispute->transaction()
                    ->with(['shipment', 'seller'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $priorCancelledCount = $tx->disputes()
                    ->whereKeyNot($lockedDispute->id)
                    ->where('status', DisputeStatus::Cancelled)
                    ->count();

                $lockedDispute->update([
                    'status' => DisputeStatus::Cancelled,
                    'resolution_decision' => $closingNote,
                    'resolved_by' => $buyer->id,
                    'resolved_at' => now(),
                ]);

                $restoreStatus = $tx->shipment !== null
                    ? TransactionStatus::Shipped
                    : ($tx->processing_started_at !== null
                        ? TransactionStatus::Processing
                        : TransactionStatus::Paid);

                $extraAttributes = [];
                if ($restoreStatus === TransactionStatus::Shipped) {
                    $autoCompleteHours = max(1, (int) PlatformSetting::getValue('auto_complete_hours', 48));
                    $baseline = $tx->auto_complete_at ?? ($tx->shipped_at ? $tx->shipped_at->copy()->addHours($autoCompleteHours) : now()->addHours(24));

                    if ($priorCancelledCount === 0) {
                        $grace = now()->addHours(24);
                        $extraAttributes['auto_complete_at'] = $baseline->gt($grace) ? $baseline : $grace;
                    } else {
                        $extraAttributes['auto_complete_at'] = $baseline;
                    }

                    $extraAttributes['auto_complete_reminder_sent_at'] = null;
                }

                $restoredTx = $this->statusService->transition(
                    $tx,
                    $restoreStatus,
                    $buyer,
                    $closingNote,
                    $extraAttributes,
                    ['dispute_id' => $lockedDispute->id],
                );

                DisputeMessage::create([
                    'dispute_id' => $lockedDispute->id,
                    'user_id' => $buyer->id,
                    'message' => $closingNote,
                ]);

                TransactionMessage::create([
                    'transaction_id' => $tx->id,
                    'user_id' => $buyer->id,
                    'message' => $closingNote,
                ]);

                return $restoredTx;
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $recipients = collect([$transaction->seller])
            ->merge(User::query()->where('role', 'admin')->get())
            ->filter()
            ->unique('id');

        foreach ($recipients as $recipient) {
            $url = $recipient->isAdmin()
                ? route('admin.disputes.show', $dispute)
                : route('seller.transactions.show', $transaction);

            $this->notificationService->send(
                $recipient,
                'dispute_cancelled_by_buyer',
                'Pengajuan Refund Dibatalkan Pembeli',
                "Pembeli {$buyer->name} membatalkan pengajuan refund pada transaksi {$transaction->code}. Status transaksi dikembalikan ke {$transaction->status->label()}.",
                $url,
                ['dispute_id' => $dispute->id, 'transaction_id' => $transaction->id],
            );
        }

        return redirect()->route('buyer.transactions.show', $transaction)
            ->with('success', 'Pengajuan refund berhasil dibatalkan dan transaksi kembali dilanjutkan.');
    }

    public function acceptBySeller(Request $request, Dispute $dispute): RedirectResponse
    {
        Gate::authorize('acceptBySeller', $dispute);

        $validated = $request->validate([
            'seller_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $seller = $request->user();
        $sellerNotes = trim((string) ($validated['seller_notes'] ?? ''));
        $decisionText = $sellerNotes !== ''
            ? "Pengajuan refund disetujui langsung oleh Penjual. Catatan penjual: {$sellerNotes}"
            : 'Pengajuan refund disetujui langsung oleh Penjual.';

        try {
            $transaction = DB::transaction(function () use ($dispute, $seller, $decisionText): Transaction {
                /** @var Dispute $lockedDispute */
                $lockedDispute = Dispute::query()
                    ->whereKey($dispute->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedDispute->status->isResolved()) {
                    throw new DomainException('Pengajuan refund ini sudah berstatus final dan tidak dapat diubah.');
                }

                /** @var Transaction $tx */
                $tx = $lockedDispute->transaction()
                    ->with(['buyer', 'seller'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($tx->status !== TransactionStatus::Disputed) {
                    throw new DomainException('Transaksi tidak dalam status sengketa/pengajuan refund.');
                }

                $lockedDispute->update([
                    'status' => DisputeStatus::ResolvedBuyer,
                    'resolution_decision' => $decisionText,
                    'resolved_by' => $seller->id,
                    'resolved_at' => now(),
                ]);

                $updatedTx = $this->statusService->transition(
                    $tx,
                    TransactionStatus::RefundPending,
                    $seller,
                    $decisionText,
                    [],
                    ['dispute_id' => $lockedDispute->id, 'accepted_by_seller' => true],
                );

                $this->payoutService->createForTransaction($updatedTx, PayoutType::Refund);

                DisputeMessage::create([
                    'dispute_id' => $lockedDispute->id,
                    'user_id' => $seller->id,
                    'message' => $decisionText,
                ]);

                TransactionMessage::create([
                    'transaction_id' => $tx->id,
                    'user_id' => $seller->id,
                    'message' => $decisionText,
                ]);

                return $updatedTx->loadMissing(['buyer', 'seller']);
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $recipients = collect([$transaction->buyer])
            ->merge(User::query()->where('role', 'admin')->get())
            ->filter()
            ->unique('id');

        foreach ($recipients as $recipient) {
            $url = $recipient->isAdmin()
                ? route('admin.payouts.index')
                : route('disputes.show', $dispute);

            $this->notificationService->send(
                $recipient,
                'dispute_accepted_by_seller',
                'Pengajuan Refund Disetujui Penjual',
                "Penjual {$seller->name} menyetujui pengajuan refund pada transaksi {$transaction->code}. Dana kini masuk antrean pengembalian (REFUND_PENDING).",
                $url,
                ['dispute_id' => $dispute->id, 'transaction_id' => $transaction->id],
            );
        }

        return redirect()->route('disputes.show', $dispute)
            ->with('success', 'Pengajuan refund berhasil disetujui. Dana pembeli otomatis masuk antrean pengembalian (REFUND_PENDING).');
    }
}
