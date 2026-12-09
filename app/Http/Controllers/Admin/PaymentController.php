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

    public function proof(Request $request, Payment $payment): StreamedResponse
    {
        abort_unless($request->user() !== null, 401);
        Gate::authorize('view', $payment);

        $normalizedPath = $this->normalizeProofPath($payment->proof_path);

        if ($normalizedPath === null || ! Storage::disk('local')->exists($normalizedPath)) {
            abort(404);
        }

        return Storage::disk('local')->response($normalizedPath, basename($normalizedPath), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function normalizeProofPath(?string $proofPath): ?string
    {
        if ($proofPath === null) {
            return null;
        }

        $trimmed = trim($proofPath);

        if ($trimmed === '' || str_contains($trimmed, "\0") || str_contains($trimmed, '..')) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');

        if (! preg_match('#^payment-proofs/\d+/[A-Za-z0-9._-]+$#', $normalized)) {
            return null;
        }

        return $normalized;
    }
}
