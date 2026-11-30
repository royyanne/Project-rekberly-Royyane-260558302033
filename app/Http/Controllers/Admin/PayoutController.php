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

    public function proof(Payout $payout): StreamedResponse
    {
        Gate::authorize('view', $payout);

        if (! $payout->proof_path || ! Storage::disk('local')->exists($payout->proof_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($payout->proof_path);
    }
}
