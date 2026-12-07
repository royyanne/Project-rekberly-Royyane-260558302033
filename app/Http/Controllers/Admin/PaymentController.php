<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Services\Payment\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        public PaymentService $paymentService,
    ) {}

    public function index(): View
    {
        $verifyingPayments = Payment::query()
            ->where('status', PaymentStatus::Verifying)
            ->with(['transaction', 'payer'])
            ->latest('uploaded_at')
            ->get();

        $payments = Payment::query()
            ->with(['transaction', 'payer', 'verifier'])
            ->latest()
            ->paginate(15, ['*'], 'payments_page')
            ->withQueryString();

        $webhooks = PaymentWebhook::query()
            ->latest('received_at')
            ->paginate(15, ['*'], 'webhooks_page')
            ->withQueryString();

        return view('admin.payments.index', compact('verifyingPayments', 'payments', 'webhooks'));
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        try {
            $this->paymentService->approveManualPayment($payment, $request->user(), $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('success', 'Pembayaran berhasil dikonfirmasi lunas. Status transaksi menjadi PAID (Dana Ditahan).');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        Gate::authorize('verify', $payment);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        try {
            $this->paymentService->rejectManualPayment($payment, $request->user(), $validated['reason'], $request);
        } catch (DomainException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        return back()->with('success', 'Bukti pembayaran ditolak dan dikembalikan ke Pembeli untuk unggah ulang.');
    }

    public function proof(Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment);

        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($payment->proof_path);
    }
}
