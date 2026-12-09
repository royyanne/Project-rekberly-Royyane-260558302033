<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        $intended = $request->session()->get('url.intended');

        if (is_string($intended) && $this->isIncompatibleRolePath($intended, $user->role->value)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(route($user->role->dashboardRoute()));
    }

    private function isIncompatibleRolePath(string $url, string $role): bool
    {
        $path = ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        foreach (['admin', 'seller', 'buyer'] as $prefix) {
            if (($path === $prefix || str_starts_with($path, $prefix.'/')) && $prefix !== $role) {
                return true;
            }
        }

        return false;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Anda telah keluar dari REKBERLY.');
    }
}
