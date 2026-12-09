<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProcessPayoutRequest;
use App\Models\Payout;
use App\Services\PayoutService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutController extends Controller
{
    public function __construct(
        public PayoutService $payoutService,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();

        $payouts = Payout::query()
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->with(['transaction', 'recipient', 'bankAccount', 'processor'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statuses = PayoutStatus::cases();

        return view('admin.payouts.index', compact('payouts', 'statuses', 'statusFilter'));
    }

    public function process(ProcessPayoutRequest $request, Payout $payout): RedirectResponse
    {
        Gate::authorize('process', $payout);

        try {
            $this->payoutService->markAsProcessed(
                payout: $payout,
                admin: $request->user(),
                reference: $request->validated('reference'),
                notes: $request->validated('notes'),
                proofFile: $request->file('proof'),
                request: $request,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['payout' => $exception->getMessage()]);
        }

        return back()->with('success', 'Pencairan dana berhasil ditandai sudah ditransfer dan dicatat ke audit log.');
    }

    public function proof(Request $request, Payout $payout): StreamedResponse
    {
        abort_unless($request->user() !== null, 401);
        Gate::authorize('view', $payout);

        $normalizedPath = $this->normalizeProofPath($payout->proof_path);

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

        if (! preg_match('#^[A-Za-z0-9/_.-]+$#', $normalized)) {
            return null;
        }

        return $normalized;
    }
}
