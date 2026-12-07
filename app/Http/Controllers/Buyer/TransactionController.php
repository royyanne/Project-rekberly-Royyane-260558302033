<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\PayoutType;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Buyer\SimulatePaymentRequest;
use App\Http\Requests\Buyer\UploadPaymentProofRequest;
use App\Models\Confirmation;
use App\Models\PlatformSetting;
use App\Models\SellerReview;
use App\Models\Transaction;
use App\Services\NotificationService;
use App\Services\Payment\PaymentService;
use App\Services\PayoutService;
use App\Services\TransactionStatusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        public TransactionStatusService $statusService,
        public PaymentService $paymentService,
        public NotificationService $notificationService,
        public PayoutService $payoutService,
    ) {}

    public function invitations(Request $request): View
    {
        $buyer = $request->user();

        $invitations = Transaction::query()
            ->where('status', TransactionStatus::WaitingBuyer)
            ->where(function ($query) use ($buyer): void {
                $query->where('buyer_id', $buyer->id)
                    ->orWhere(function ($subQuery) use ($buyer): void {
                        $subQuery->whereNull('buyer_id')
                            ->whereRaw('LOWER(buyer_email) = ?', [strtolower($buyer->email)]);
                    });
            })
            ->with('seller')
            ->latest()
            ->paginate(12);

        return view('buyer.transactions.invitations', compact('invitations'));
    }

    public function index(Request $request): View
    {
        $buyer = $request->user();
        $statusFilter = $request->string('status')->toString();
        $tab = $request->string('tab')->toString();
        $search = $request->string('search')->toString();

        $baseQuery = Transaction::query()
            ->where(function ($query) use ($buyer): void {
                $query->where('buyer_id', $buyer->id)
                    ->orWhere(function ($subQuery) use ($buyer): void {
                        $subQuery->whereNull('buyer_id')
                            ->whereRaw('LOWER(buyer_email) = ?', [strtolower($buyer->email)]);
                    });
            });

        $tabCounts = [
            'all' => (clone $baseQuery)->count(),
            'waiting_buyer' => (clone $baseQuery)->where('status', TransactionStatus::WaitingBuyer)->count(),
            'waiting_payment' => (clone $baseQuery)->where('status', TransactionStatus::WaitingPayment)->count(),
            'in_progress' => (clone $baseQuery)->whereIn('status', [
                TransactionStatus::Paid,
                TransactionStatus::Processing,
                TransactionStatus::Shipped,
            ])->count(),
            'completed' => (clone $baseQuery)->where('status', TransactionStatus::Completed)->count(),
        ];

        $transactions = (clone $baseQuery)
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->when($tab === 'waiting_buyer', fn ($query) => $query->where('status', TransactionStatus::WaitingBuyer))
            ->when($tab === 'waiting_payment', fn ($query) => $query->where('status', TransactionStatus::WaitingPayment))
            ->when($tab === 'in_progress', fn ($query) => $query->whereIn('status', [
                TransactionStatus::Paid,
                TransactionStatus::Processing,
                TransactionStatus::Shipped,
            ]))
            ->when($tab === 'completed', fn ($query) => $query->where('status', TransactionStatus::Completed))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('seller', fn ($sellerQuery) => $sellerQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->with(['seller', 'shipment', 'latestPayment', 'payments'])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $statuses = TransactionStatus::cases();

        return view('buyer.transactions.index', compact('transactions', 'statuses', 'statusFilter', 'tab', 'tabCounts', 'search'));
    }

    public function quickJoin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:255'],
        ]);

        $input = trim($validated['reference']);

        if (str_contains($input, '/t/')) {
            $input = trim((string) str($input)->afterLast('/t/')->before('?'));
        }

        $transaction = Transaction::query()
            ->where('invitation_token', $input)
            ->orWhere('code', $input)
            ->first();

        if (! $transaction) {
            return back()->withErrors(['reference' => 'Kode atau tautan transaksi tidak ditemukan.']);
        }

        Gate::authorize('view', $transaction);

        if ($transaction->status === TransactionStatus::WaitingBuyer) {
            return redirect()->route('transactions.invitation', ['token' => $transaction->invitation_token]);
        }

        return redirect()->route('buyer.transactions.show', $transaction);
    }

    public function showByToken(Request $request, string $token): View|RedirectResponse
    {
        $transaction = Transaction::query()
            ->where('invitation_token', $token)
            ->with(['seller', 'buyer', 'shipment', 'payments', 'statusHistories.changer'])
            ->firstOrFail();

        $user = $request->user();

        if (! $user) {
            return view('buyer.transactions.invitation-guest', compact('transaction'));
        }

        if ($user->isBuyer() && $transaction->buyer_id === null && strcasecmp($user->email, $transaction->buyer_email) !== 0) {
            abort(403, 'Undangan transaksi ini bukan ditujukan untuk akun email Anda.');
        }

        Gate::authorize('view', $transaction);

        if ($transaction->isApprovalExpired()) {
            $this->statusService->transition(
                $transaction,
                TransactionStatus::Expired,
                null,
                'Batas waktu persetujuan pembeli telah berakhir.',
            );
            $transaction->refresh();
        }

        return view('buyer.transactions.invitation', compact('transaction'));
    }

    public function approve(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('respondInvitation', $transaction);

        if ($transaction->isApprovalExpired()) {
            $this->statusService->transition(
                $transaction,
                TransactionStatus::Expired,
                null,
                'Batas waktu persetujuan pembeli telah berakhir.',
            );

            return back()->withErrors(['invitation' => 'Undangan transaksi ini telah kedaluwarsa.']);
        }

        $validated = $request->validate([
            'shipping_address' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'shipping_address.required' => 'Alamat pengiriman wajib diisi lengkap (minimal 10 karakter) sebelum menyetujui transaksi.',
            'shipping_address.min' => 'Alamat pengiriman wajib diisi lengkap (minimal 10 karakter) sebelum menyetujui transaksi.',
        ]);

        $buyer = $request->user();
        $shippingAddress = trim((string) $validated['shipping_address']);

        if (trim((string) ($buyer->default_address ?? '')) === '') {
            $buyer->update(['default_address' => $shippingAddress]);
        }

        $attributes = [
            'buyer_id' => $buyer->id,
            'shipping_address' => $shippingAddress,
        ];

        $this->statusService->transition(
            $transaction,
            TransactionStatus::WaitingPayment,
            $buyer,
            'Pembeli menyetujui ketentuan transaksi.',
            $attributes,
        );

        $this->notificationService->send(
            $transaction->seller,
            'transaction_approved',
            'Transaksi Disetujui Pembeli',
            "{$buyer->name} telah menyetujui transaksi {$transaction->code}. Menunggu pembayaran pembeli.",
            route('seller.transactions.show', $transaction),
            ['transaction_id' => $transaction->id],
        );

        return redirect()->route('buyer.transactions.pay', $transaction)
            ->with('success', 'Transaksi disetujui. Silakan lanjutkan ke halaman pembayaran.');
    }

    public function reject(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('respondInvitation', $transaction);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $buyer = $request->user();

        $this->statusService->transition(
            $transaction,
            TransactionStatus::Rejected,
            $buyer,
            $validated['rejection_reason'] ?? 'Pembeli menolak transaksi.',
            [
                'buyer_id' => $buyer->id,
                'rejection_reason' => $validated['rejection_reason'] ?? null,
            ],
        );

        $this->notificationService->send(
            $transaction->seller,
            'transaction_rejected',
            'Transaksi Ditolak Pembeli',
            "{$buyer->name} menolak transaksi {$transaction->code}.",
            route('seller.transactions.show', $transaction),
            ['transaction_id' => $transaction->id],
        );

        return redirect()->route('buyer.transactions.show', $transaction)
            ->with('success', 'Transaksi telah ditolak.');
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
            'review',
            'payouts.bankAccount',
            'disputes.opener',
            'messages.user',
            'statusHistories.changer',
        ]);

        return view('buyer.transactions.show', compact('transaction'));
    }

    public function paymentPage(Request $request, Transaction $transaction): View
    {
        Gate::authorize('pay', $transaction);

        $transaction->load(['seller', 'payments']);
        $gatewayName = $this->paymentService->gateway->gatewayName();
        $simulationAllowed = $this->paymentService->isSimulationAllowed();

        $snapToken = null;
        $snapJsUrl = null;
        $clientKey = (string) config('services.midtrans.client_key', '');
        $gatewayError = null;
        $activePayment = null;

        if ($gatewayName === 'midtrans') {
            $snapJsUrl = method_exists($this->paymentService->gateway, 'snapJsUrl')
                ? $this->paymentService->gateway->snapJsUrl()
                : 'https://app.sandbox.midtrans.com/snap/snap.js';

            try {
                $activePayment = $this->paymentService->createGatewayPayment($transaction, $request->user());
                $snapToken = $activePayment->gateway_payload['snap_token'] ?? null;
            } catch (DomainException $exception) {
                $gatewayError = $exception->getMessage();
            }
        }

        $qrisMerchantName = (string) PlatformSetting::getValue('qris_merchant_name', 'REKBERLY Official Merchant');
        $qrisInstructions = (string) PlatformSetting::getValue(
            'qris_instructions',
            'Scan kode QRIS di atas menggunakan aplikasi mobile banking atau e-wallet Anda. Pastikan nominal transfer sesuai persis dengan Total Pembayaran, lalu unggah bukti transfer.',
        );
        $qrisImagePath = PlatformSetting::getValue('qris_image_path');
        $qrisImageUrl = $qrisImagePath ? Storage::disk('public')->url($qrisImagePath) : null;
        $latestManualPayment = $transaction->payments()
            ->where('gateway', 'manual_qris')
            ->latest()
            ->first();

        return view('buyer.transactions.pay', compact(
            'transaction',
            'gatewayName',
            'simulationAllowed',
            'snapToken',
            'snapJsUrl',
            'clientKey',
            'gatewayError',
            'activePayment',
            'qrisMerchantName',
            'qrisInstructions',
            'qrisImageUrl',
            'latestManualPayment',
        ));
    }

    public function uploadProof(UploadPaymentProofRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('pay', $transaction);

        try {
            $payment = $this->paymentService->submitManualQrisProof(
                transaction: $transaction,
                buyer: $request->user(),
                proofFile: $request->file('proof'),
                senderNotes: $request->validated('sender_notes'),
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['proof' => $exception->getMessage()]);
        }

        return redirect()->route('buyer.transactions.pay', $transaction)
            ->with('success', "Bukti pembayaran ({$payment->payment_reference}) berhasil diunggah dan sedang menunggu verifikasi Admin.");
    }

    public function simulatePayment(SimulatePaymentRequest $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('pay', $transaction);

        if (! $this->paymentService->isSimulationAllowed()) {
            abort(403, 'Simulasi pembayaran tidak tersedia pada environment production.');
        }

        try {
            $payment = $this->paymentService->simulatePayment(
                $transaction,
                $request->user(),
                $request->validated('scenario'),
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        $message = match ($request->validated('scenario')) {
            'success' => "Simulasi pembayaran berhasil ({$payment->payment_reference}). Status transaksi kini Terverifikasi (PAID).",
            'failed' => "Simulasi pembayaran gagal ({$payment->payment_reference}). Anda dapat mencoba lagi.",
            'expired' => "Simulasi pembayaran kedaluwarsa ({$payment->payment_reference}). Status transaksi menjadi Kedaluwarsa.",
        };

        return redirect()->route('buyer.transactions.show', $transaction)
            ->with('success', $message);
    }

    public function confirmReceipt(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('confirmReceipt', $transaction);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $buyer = $request->user();

        DB::transaction(function () use ($transaction, $buyer, $validated, $request): void {
            Confirmation::create([
                'transaction_id' => $transaction->id,
                'buyer_id' => $buyer->id,
                'notes' => $validated['notes'] ?? null,
                'confirmed_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $completedTransaction = $this->statusService->transition(
                $transaction,
                TransactionStatus::Completed,
                $buyer,
                'Pembeli mengonfirmasi barang telah diterima dengan baik.',
            );

            $this->payoutService->createForTransaction($completedTransaction, PayoutType::Payout);
        });

        $this->notificationService->send(
            $transaction->seller,
            'transaction_completed',
            'Transaksi Selesai',
            "Pembeli telah mengonfirmasi penerimaan barang untuk transaksi {$transaction->code}. Transaksi dinyatakan selesai.",
            route('seller.transactions.show', $transaction),
            ['transaction_id' => $transaction->id],
        );

        $this->notificationService->send(
            $buyer,
            'transaction_completed',
            'Konfirmasi Penerimaan Tercatat',
            "Terima kasih! Transaksi {$transaction->code} telah selesai.",
            route('buyer.transactions.show', $transaction),
            ['transaction_id' => $transaction->id],
        );

        return redirect()->route('buyer.transactions.show', $transaction)
            ->with('success', 'Konfirmasi penerimaan barang berhasil disimpan. Transaksi selesai.');
    }

    public function storeReview(Request $request, Transaction $transaction): RedirectResponse
    {
        Gate::authorize('view', $transaction);

        $buyer = $request->user();

        if ($transaction->buyer_id !== $buyer->id) {
            abort(403);
        }

        if ($transaction->status !== TransactionStatus::Completed) {
            return back()->withErrors(['rating' => 'Ulasan hanya dapat diberikan setelah transaksi selesai.']);
        }

        if ($transaction->review()->exists()) {
            return back()->withErrors(['rating' => 'Anda sudah memberikan ulasan untuk transaksi ini.']);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        SellerReview::create([
            'transaction_id' => $transaction->id,
            'seller_id' => $transaction->seller_id,
            'buyer_id' => $buyer->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih! Ulasan dan rating penjual berhasil disimpan.');
    }

    public function history(Request $request): View
    {
        $buyer = $request->user();

        $transactions = Transaction::query()
            ->where('buyer_id', $buyer->id)
            ->whereIn('status', [
                TransactionStatus::Completed,
                TransactionStatus::Rejected,
                TransactionStatus::Cancelled,
                TransactionStatus::Expired,
                TransactionStatus::Refunded,
            ])
            ->with(['seller', 'shipment'])
            ->latest()
            ->paginate(12);

        return view('buyer.transactions.history', compact('transactions'));
    }
}
