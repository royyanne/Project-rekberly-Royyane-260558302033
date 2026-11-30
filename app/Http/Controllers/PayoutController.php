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

    public function proof(Payout $payout): StreamedResponse
    {
        Gate::authorize('view', $payout);

        if (! $payout->proof_path || ! Storage::disk('local')->exists($payout->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($payout->proof_path);
    }
}
