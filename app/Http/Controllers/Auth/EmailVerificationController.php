<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->role->dashboardRoute());
        }

        return view('auth.verify-email', ['user' => $user]);
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();
        $user = $request->user();

        return redirect()->route($user->role->dashboardRoute())
            ->with('success', 'Alamat email Anda berhasil diverifikasi.');
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->role->dashboardRoute());
        }

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Tautan verifikasi email baru telah dikirim ke alamat email Anda.');
    }
}
