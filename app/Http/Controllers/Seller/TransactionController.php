<?php

namespace App\Http\Controllers\Seller;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\StoreShipmentRequest;
use App\Http\Requests\Seller\StoreTransactionRequest;
use App\Models\PlatformSetting;
use App\Models\Shipment;
use App\Models\StatusHistory;
use App\Models\Transaction;
use App\Models\User;
use App\Services\NotificationService;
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

class TransactionController extends Controller
{
    public function __construct(
        public TransactionStatusService $statusService,
        public NotificationService $notificationService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();
        $search = $request->string('search')->toString();

        $transactions = Transaction::query()
            ->where('seller_id', $request->user()->id)
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('buyer_name', 'like', "%{$search}%")
                        ->orWhere('buyer_email', 'like', "%{$search}%");
                });
            })
            ->with(['buyer', 'shipment', 'latestPayment'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $statuses = TransactionStatus::cases();

        return view('seller.transactions.index', compact('transactions', 'statuses', 'statusFilter', 'search'));
    }

    public function create(Request $request): View
    {
        $feePercentage = (float) PlatformSetting::getValue(
            'default_fee_percentage',
            config('rekberly.default_fee_percentage', 0),
        );

        $prefill = [
            'title' => $request->string('title')->toString(),
            'description' => $request->string('description')->toString(),
            'amount' => $request->string('amount')->toString(),
            'fee_bearer' => $request->string('fee_bearer', 'buyer')->toString(),
        ];

        return view('seller.transactions.create', compact('feePercentage', 'prefill'));
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $seller = $request->user();
        $validated = $request->validated();

        $amount = (float) $validated['amount'];
        $feePercentage = (float) PlatformSetting::getValue(
            'default_fee_percentage',
            config('rekberly.default_fee_percentage', 0),
        );
        $feeAmount = round($amount * ($feePercentage / 100), 2);
        $feeBearer = $validated['fee_bearer'] ?? 'buyer';

        $totalAmount = match ($feeBearer) {
            'seller' => $amount,
            'split' => $amount + round($feeAmount / 2, 2),
            default => $amount + $feeAmount,
        };

        $normalizedBuyerEmail = strtolower(trim($validated['buyer_email']));

        $matchedBuyer = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedBuyerEmail])
            ->where('role', 'buyer')
            ->whereNotNull('email_verified_at')
            ->first();

        $transaction = DB::transaction(function () use ($seller, $validated, $amount, $feeAmount, $feeBearer, $totalAmount, $matchedBuyer, $normalizedBuyerEmail): Transaction {
            $transaction = Transaction::create([
                'code' => 'RKB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'invitation_token' => Str::random(64),
                'seller_id' => $seller->id,
                'buyer_id' => $matchedBuyer?->id,
                'buyer_name' => $validated['buyer_name'],
                'buyer_email' => $normalizedBuyerEmail,
                'buyer_phone' => $validated['buyer_phone'] ?? null,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'terms' => $validated['terms'] ?? null,
                'amount' => $amount,
                'fee_amount' => $feeAmount,
                'fee_bearer' => $feeBearer,
                'total_amount' => $totalAmount,
                'status' => TransactionStatus::WaitingBuyer,
                'approval_deadline' => $validated['approval_deadline'],
                'payment_deadline' => $validated['payment_deadline'],
            ]);

            StatusHistory::create([
                'transaction_id' => $transaction->id,
                'from_status' => null,
                'to_status' => TransactionStatus::WaitingBuyer->value,
                'changed_by' => $seller->id,
                'reason' => 'Transaksi dibuat oleh penjual.',
                'created_at' => now(),
            ]);

            return $transaction;
        });

        $this->notificationService->send(
            $seller,
            'transaction_created',
            'Transaksi Baru Dibuat',
            "Transaksi {$transaction->code} ({$transaction->title}) berhasil dibuat. Bagikan link undangan kepada pembeli.",
            route('seller.transactions.show', $transaction),
            ['transaction_id' => $transaction->id],
        );

        if ($matchedBuyer) {
            $this->notificationService->send(
                $matchedBuyer,
                'transaction_invitation',
                'Undangan Transaksi Baru',
                "Anda menerima undangan transaksi {$transaction->code} dari {$seller->name} senilai {$transaction->formattedTotalAmount()}.",
                $transaction->invitationUrl(),
                ['transaction_id' => $transaction->id],
            );
        }

        return redirect()->route('seller.transactions.show', $transaction)
            ->with('success', 'Transaksi berhasil dibuat. Salin dan bagikan link transaksi kepada pembeli.');
    }

    public function show(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load([
            'seller',
            'buyer',
            'payments',
            'shipment',
            'confirmation',
            'payouts.bankAccount',
            'disputes.opener',
            'messages.user',
            'statusHistories.changer',
        ]);

        return view('seller.transactions.show', compact('transaction'));
    }

    public function startProcessing(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('processAndShip', $transaction);

        if ($transaction->status !== TransactionStatus::Paid) {
            return back()->withErrors(['status' => 'Transaksi hanya dapat diproses setelah pembayaran terverifikasi.']);
        }

        try {
            $this->statusService->transition(
                $transaction,
                TransactionStatus::Processing,
                $request->user(),
                'Penjual mulai memproses pesanan.',
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        if ($transaction->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'order_processing',
                'Pesanan Sedang Diproses',
                "Penjual sedang memproses pesanan untuk transaksi {$transaction->code}.",
                route('buyer.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }

        return back()->with('success', 'Status transaksi diperbarui menjadi Sedang Diproses.');
    }

    public function storeShipment(StoreShipmentRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('processAndShip', $transaction);

        $validated = $request->validated();
        $seller = $request->user();
        $newProofPath = null;
        $oldProofPath = null;

        try {
            DB::transaction(function () use ($request, $transaction, $validated, $seller, &$newProofPath, &$oldProofPath): void {
                /** @var Transaction $locked */
                $locked = Transaction::query()
                    ->with('shipment')
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status === TransactionStatus::Paid) {
                    $locked = $this->statusService->transition(
                        $locked,
                        TransactionStatus::Processing,
                        $seller,
                        'Penjual memulai pemrosesan pesanan.',
                    );
                }

                $oldProofPath = $locked->shipment?->proof_path;
                $proofPath = $oldProofPath;

                if ($request->hasFile('proof')) {
                    $file = $request->file('proof');
                    $extension = strtolower($file->extension() ?: 'bin');
                    $filename = Str::uuid().'.'.$extension;
                    $newProofPath = $file->storeAs("shipment-proofs/{$locked->id}", $filename, 'local');
                    $proofPath = $newProofPath;
                }

                Shipment::updateOrCreate(
                    ['transaction_id' => $locked->id],
                    [
                        'courier_name' => $validated['courier_name'],
                        'tracking_number' => $validated['tracking_number'],
                        'shipped_date' => $validated['shipped_date'],
                        'notes' => $validated['notes'] ?? null,
                        'proof_path' => $proofPath,
                        'recorded_by' => $seller->id,
                    ],
                );

                $autoCompleteHours = max(1, (int) PlatformSetting::getValue('auto_complete_hours', 48));

                $this->statusService->transition(
                    $locked,
                    TransactionStatus::Shipped,
                    $seller,
                    "Pesanan dikirim melalui {$validated['courier_name']} (Resi: {$validated['tracking_number']}).",
                    ['auto_complete_at' => now()->addHours($autoCompleteHours)],
                );
            });
        } catch (DomainException $exception) {
            if ($newProofPath !== null) {
                Storage::disk('local')->delete($newProofPath);
            }

            return back()->withErrors(['status' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            if ($newProofPath !== null) {
                Storage::disk('local')->delete($newProofPath);
            }

            throw $exception;
        }

        if ($newProofPath !== null && $oldProofPath !== null && $oldProofPath !== $newProofPath) {
            Storage::disk('local')->delete($oldProofPath);
        }

        if ($transaction->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'order_shipped',
                'Pesanan Telah Dikirim',
                "Pesanan untuk transaksi {$transaction->code} telah dikirim via {$validated['courier_name']} dengan nomor resi {$validated['tracking_number']}.",
                route('buyer.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }

        return redirect()->route('seller.transactions.show', $transaction)
            ->with('success', 'Informasi pengiriman disimpan dan status berubah menjadi Dikirim.');
    }

    public function cancel(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('cancelBySeller', $transaction);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $reason = trim((string) ($validated['reason'] ?? '')) !== ''
            ? trim((string) $validated['reason'])
            : 'Transaksi dibatalkan oleh penjual sebelum pembayaran.';

        try {
            DB::transaction(function () use ($transaction, $request, $reason): void {
                /** @var Transaction $locked */
                $locked = Transaction::query()
                    ->whereKey($transaction->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($locked->status, [TransactionStatus::WaitingBuyer, TransactionStatus::WaitingPayment], true)) {
                    throw new DomainException('Transaksi tidak dapat dibatalkan pada status saat ini.');
                }

                if ($locked->payments()->whereIn('status', [PaymentStatus::Verifying, PaymentStatus::Paid])->exists()) {
                    throw new DomainException('Transaksi tidak dapat dibatalkan karena sudah ada pembayaran yang sedang diverifikasi atau lunas.');
                }

                $this->statusService->transition(
                    $locked,
                    TransactionStatus::Cancelled,
                    $request->user(),
                    $reason,
                    ['cancellation_reason' => $reason],
                );
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        if ($transaction->buyer) {
            $this->notificationService->send(
                $transaction->buyer,
                'transaction_cancelled',
                'Transaksi Dibatalkan Penjual',
                "Transaksi {$transaction->code} telah dibatalkan oleh penjual. Alasan: {$reason}",
                route('buyer.transactions.show', $transaction),
                ['transaction_id' => $transaction->id],
            );
        }

        return redirect()->route('seller.transactions.show', $transaction)
            ->with('success', 'Transaksi berhasil dibatalkan.');
    }

    public function shipmentProof(Transaction $transaction): StreamedResponse
    {
        Gate::authorize('view', $transaction);

        $proofPath = $transaction->shipment?->proof_path;

        if (! $proofPath || ! Storage::disk('local')->exists($proofPath)) {
            abort(404);
        }

        return Storage::disk('local')->response($proofPath);
    }

    public function history(Request $request): View
    {
        $transactions = Transaction::query()
            ->where('seller_id', $request->user()->id)
            ->whereIn('status', [
                TransactionStatus::Completed,
                TransactionStatus::Rejected,
                TransactionStatus::Cancelled,
                TransactionStatus::Expired,
                TransactionStatus::Refunded,
            ])
            ->with(['buyer', 'shipment'])
            ->latest()
            ->paginate(12);

        return view('seller.transactions.history', compact('transactions'));
    }
}
