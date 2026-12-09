<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $role = UserRole::from($request->validated('role'));

        if (! in_array($role, [UserRole::Seller, UserRole::Buyer], true)) {
            abort(403, 'Registrasi role admin tidak diizinkan.');
        }

        $user = new User([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => PhoneNumber::normalize($request->validated('phone')),
            'password' => Hash::make((string) $request->validated('password')),
        ]);
        $user->forceFill([
            'role' => $role,
            'is_active' => true,
        ])->save();

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route($user->role->dashboardRoute())
            ->with('success', 'Akun REKBERLY Anda berhasil dibuat. Silakan cek email Anda untuk memverifikasi alamat email.');
    }
}
