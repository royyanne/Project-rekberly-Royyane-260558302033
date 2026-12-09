<?php

namespace App\Http\Controllers;

use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $payouts = Payout::query()
            ->where('recipient_id', $user->id)
            ->with(['transaction', 'bankAccount'])
            ->latest()
            ->paginate(12);

        $bankAccounts = $user->bankAccounts()
            ->orderByDesc('is_primary')
            ->latest()
            ->get();

        if ($user->isBuyer()) {
            return view('buyer.refunds.index', compact('payouts', 'bankAccounts'));
        }

        return view('payouts.index', compact('payouts', 'bankAccounts'));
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
