<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Payout;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        public AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $roleFilter = $request->string('role')->toString();
        $search = $request->string('search')->toString();

        $users = User::query()
            ->when($roleFilter !== '', fn ($query) => $query->where('role', $roleFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $roles = UserRole::cases();

        return view('admin.users.index', compact('users', 'roles', 'roleFilter', 'search'));
    }

    public function show(User $user): View
    {
        $user->load('bankAccounts');

        $txQuery = Transaction::query()
            ->where(function ($query) use ($user): void {
                $query->where('seller_id', $user->id)
                    ->orWhere('buyer_id', $user->id);
            });

        $transactions = (clone $txQuery)
            ->with(['seller', 'buyer'])
            ->latest()
            ->limit(15)
            ->get();

        $txAggregate = (clone $txQuery)
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_transactions', [TransactionStatus::Completed->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN total_amount ELSE 0 END), 0) as total_volume', [TransactionStatus::Completed->value])
            ->first();

        $stats = [
            'total_transactions' => (int) ($txAggregate->total_transactions ?? 0),
            'completed_transactions' => (int) ($txAggregate->completed_transactions ?? 0),
            'dispute_count' => Dispute::query()
                ->whereHas('transaction', function ($query) use ($user): void {
                    $query->where('seller_id', $user->id)
                        ->orWhere('buyer_id', $user->id);
                })
                ->count(),
            'total_volume' => (float) ($txAggregate->total_volume ?? 0),
        ];

        $trustSummary = $user->isSeller() ? $user->sellerTrustSummary() : null;
        $reviews = $user->isSeller()
            ? $user->sellerReviews()->with(['buyer', 'transaction'])->latest()->limit(5)->get()
            : collect();

        return view('admin.users.show', compact('user', 'transactions', 'stats', 'trustSummary', 'reviews'));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat memblokir akun Anda sendiri.']);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $oldStatus = $user->is_active;
        $newStatus = ! $oldStatus;

        $user->forceFill(['is_active' => $newStatus])->save();

        if (! $newStatus) {
            $user->invalidateSessions();
        }

        $this->auditLogService->log(
            admin: $request->user(),
            action: $newStatus ? 'user.activated' : 'user.blocked',
            target: $user,
            reason: $validated['reason'],
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $newStatus],
            request: $request,
        );

        return back()->with('success', $newStatus ? 'Blokir akun pengguna berhasil dibuka (diaktifkan).' : 'Akun pengguna berhasil diblokir.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id || $user->isAdmin()) {
            return back()->withErrors(['user' => 'Akun administrator tidak dapat dihapus.']);
        }

        $hasActiveTransactions = Transaction::query()
            ->where(function ($query) use ($user): void {
                $query->where('seller_id', $user->id)
                    ->orWhere('buyer_id', $user->id);
            })
            ->whereIn('status', [
                TransactionStatus::WaitingBuyer,
                TransactionStatus::WaitingPayment,
                TransactionStatus::Paid,
                TransactionStatus::Processing,
                TransactionStatus::Shipped,
                TransactionStatus::Disputed,
                TransactionStatus::RefundPending,
            ])
            ->exists();

        if ($hasActiveTransactions) {
            return back()->withErrors(['user' => 'Pengguna masih memiliki transaksi aktif/berjalan. Selesaikan atau batalkan transaksi terlebih dahulu sebelum menghapus akun.']);
        }

        $hasPendingPayouts = Payout::query()
            ->where('recipient_id', $user->id)
            ->whereIn('status', [PayoutStatus::WaitingBankAccount, PayoutStatus::Pending])
            ->exists();

        if ($hasPendingPayouts) {
            return back()->withErrors(['user' => 'Pengguna masih memiliki antrean pencairan atau refund yang belum diproses.']);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->auditLogService->log(
            admin: $request->user(),
            action: 'user.deleted',
            target: $user,
            reason: $validated['reason'],
            oldValues: ['email' => $user->email, 'role' => $user->role->value],
            newValues: ['deleted' => true],
            request: $request,
        );

        $tombstonePrefix = 'deleted_'.$user->id.'_'.now()->timestamp.'_';
        $tombstonedEmail = mb_substr($tombstonePrefix.$user->email, 0, 255, 'UTF-8');

        $user->forceFill(['email' => $tombstonedEmail])->save();
        $user->invalidateSessions();
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$user->name} berhasil dihapus.");
    }
}
