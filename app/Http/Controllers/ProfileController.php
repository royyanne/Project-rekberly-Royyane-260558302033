<?php

namespace App\Http\Controllers;

use App\Enums\PayoutStatus;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Payout;
use App\Models\UserBankAccount;
use App\Services\PayoutService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('bankAccounts');

        return view('profile.edit', compact('user'));
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->safe()->except(['current_password']);
        $validated['phone'] = PhoneNumber::normalize($validated['phone']);
        $emailChanged = strcasecmp($user->email, $validated['email']) !== 0;

        $user->fill($validated);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return back()->with(
                'warning',
                'Profil diperbarui. Karena alamat email diubah, status verifikasi direset dan tautan verifikasi baru telah dikirim ke email Anda.',
            );
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', 'max:72', Password::min(8)->letters()->numbers()],
        ], [
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => $validated['password'],
        ]);

        $request->session()->regenerate();
        $user->invalidateSessions(exceptSessionId: $request->session()->getId());

        return back()->with('success', 'Kata sandi berhasil diperbarui dan sesi di perangkat lain telah dikeluarkan.');
    }

    public function storeBankAccount(Request $request, PayoutService $payoutService): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder_name' => ['required', 'string', 'max:150'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk menambahkan rekening pencairan/refund.',
        ]);

        $user = $request->user();
        $makePrimary = $request->boolean('is_primary') || ! $user->bankAccounts()->where('is_primary', true)->exists();

        if ($makePrimary) {
            $user->bankAccounts()->update(['is_primary' => false]);
        }

        $bankAccount = UserBankAccount::create([
            'user_id' => $user->id,
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_holder_name' => $validated['account_holder_name'],
            'is_primary' => $makePrimary,
        ]);

        if ($makePrimary) {
            $payoutService->attachBankAccountToWaitingPayouts($user, $bankAccount);
        }

        return back()->with('success', 'Rekening / E-Wallet tujuan pencairan/refund berhasil ditambahkan.');
    }

    public function setPrimaryBankAccount(Request $request, UserBankAccount $bankAccount, PayoutService $payoutService): RedirectResponse
    {
        if ($bankAccount->user_id !== $request->user()->id) {
            abort(403);
        }

        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk mengubah rekening utama.',
        ]);

        $user = $request->user();
        $user->bankAccounts()->update(['is_primary' => false]);
        $bankAccount->update(['is_primary' => true]);

        $payoutService->attachBankAccountToWaitingPayouts($user, $bankAccount);

        return back()->with('success', 'Rekening / E-Wallet utama tujuan pencairan/refund berhasil diperbarui.');
    }

    public function destroyBankAccount(Request $request, UserBankAccount $bankAccount, PayoutService $payoutService): RedirectResponse
    {
        if ($bankAccount->user_id !== $request->user()->id) {
            abort(403);
        }

        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk menghapus rekening.',
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $bankAccount, $payoutService): void {
            $wasPrimary = $bankAccount->is_primary;
            $deletedAccountId = $bankAccount->id;

            $bankAccount->delete();

            $fallbackAccount = $user->bankAccounts()
                ->orderByDesc('is_primary')
                ->latest('id')
                ->first();

            if ($fallbackAccount) {
                if ($wasPrimary && ! $fallbackAccount->is_primary) {
                    $fallbackAccount->update(['is_primary' => true]);
                }

                Payout::query()
                    ->where('recipient_id', $user->id)
                    ->whereIn('status', [PayoutStatus::Pending, PayoutStatus::WaitingBankAccount])
                    ->where(function ($query) use ($deletedAccountId): void {
                        $query->whereNull('bank_account_id')
                            ->orWhere('bank_account_id', $deletedAccountId);
                    })
                    ->update([
                        'bank_account_id' => $fallbackAccount->id,
                        'status' => PayoutStatus::Pending->value,
                    ]);

                $payoutService->attachBankAccountToWaitingPayouts($user, $fallbackAccount);
            } else {
                Payout::query()
                    ->where('recipient_id', $user->id)
                    ->where('status', PayoutStatus::Pending)
                    ->where(function ($query) use ($deletedAccountId): void {
                        $query->whereNull('bank_account_id')
                            ->orWhere('bank_account_id', $deletedAccountId);
                    })
                    ->update([
                        'bank_account_id' => null,
                        'status' => PayoutStatus::WaitingBankAccount->value,
                    ]);
            }
        });

        return back()->with('success', 'Rekening bank berhasil dihapus.');
    }
}
