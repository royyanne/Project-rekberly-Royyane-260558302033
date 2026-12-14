<?php

namespace App\Http\Controllers;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\User;
use App\Services\NotificationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutController extends Controller
{
    public function __construct(
        public NotificationService $notificationService,
    ) {}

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

    public function confirmReceipt(Request $request, Payout $payout): RedirectResponse
    {
        Gate::authorize('confirmReceipt', $payout);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $notes = trim((string) ($validated['notes'] ?? ''));

        try {
            $confirmedPayout = DB::transaction(function () use ($payout, $notes): Payout {
                /** @var Payout $locked */
                $locked = Payout::query()
                    ->with('transaction')
                    ->whereKey($payout->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== PayoutStatus::Processed) {
                    throw new DomainException('Hanya pencairan berstatus Sudah Ditransfer yang dapat dikonfirmasi.');
                }

                if ($locked->recipient_confirmed_at !== null) {
                    throw new DomainException('Penerimaan dana pencairan ini sudah dikonfirmasi sebelumnya.');
                }

                $locked->update([
                    'recipient_confirmed_at' => now(),
                    'recipient_confirmation_notes' => $notes !== '' ? $notes : null,
                ]);

                return $locked->fresh(['transaction']);
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['payout' => $exception->getMessage()]);
        }

        $admins = User::query()->where('role', 'admin')->get();
        $txCode = $confirmedPayout->transaction?->code ?? "#{$confirmedPayout->transaction_id}";
        $this->notificationService->sendToMany(
            $admins,
            'payout_confirmed_by_recipient',
            'Dana Pencairan Dikonfirmasi Diterima',
            "{$user->name} mengonfirmasi dana pencairan {$confirmedPayout->formattedAmount()} untuk transaksi {$txCode} telah diterima di rekening.",
            route('admin.payouts.index'),
            ['payout_id' => $confirmedPayout->id, 'transaction_id' => $confirmedPayout->transaction_id],
        );

        return back()->with('success', 'Terima kasih! Konfirmasi penerimaan dana pencairan telah tercatat.');
    }

    public function reportIssue(Request $request, Payout $payout): RedirectResponse
    {
        Gate::authorize('reportIssue', $payout);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reason.required' => 'Mohon jelaskan kendala pencairan dana yang Anda alami.',
            'reason.min' => 'Penjelasan kendala minimal 10 karakter.',
        ]);

        $user = $request->user();
        $reason = trim((string) $validated['reason']);

        try {
            $reportedPayout = DB::transaction(function () use ($payout, $reason): Payout {
                /** @var Payout $locked */
                $locked = Payout::query()
                    ->with('transaction')
                    ->whereKey($payout->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== PayoutStatus::Processed) {
                    throw new DomainException('Kendala hanya dapat dilaporkan untuk pencairan yang sudah ditandai ditransfer.');
                }

                if ($locked->recipient_confirmed_at !== null) {
                    throw new DomainException('Pencairan ini sudah dikonfirmasi diterima.');
                }

                if ($locked->recipient_reported_at !== null) {
                    throw new DomainException('Laporan kendala untuk pencairan ini sudah dikirim sebelumnya.');
                }

                $locked->update([
                    'recipient_reported_at' => now(),
                    'recipient_report_reason' => $reason,
                ]);

                return $locked->fresh(['transaction']);
            });
        } catch (DomainException $exception) {
            return back()->withErrors(['payout' => $exception->getMessage()]);
        }

        $admins = User::query()->where('role', 'admin')->get();
        $txCode = $reportedPayout->transaction?->code ?? "#{$reportedPayout->transaction_id}";
        $this->notificationService->sendToMany(
            $admins,
            'payout_issue_reported',
            'Laporan Kendala Pencairan Dana',
            "{$user->name} melaporkan dana pencairan {$reportedPayout->formattedAmount()} (transaksi {$txCode}) belum masuk/berkendala: {$reason}",
            route('admin.payouts.index'),
            ['payout_id' => $reportedPayout->id, 'transaction_id' => $reportedPayout->transaction_id],
        );

        return back()->with('warning', 'Laporan kendala pencairan telah dikirim ke Admin REKBERLY untuk segera diperiksa.');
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
