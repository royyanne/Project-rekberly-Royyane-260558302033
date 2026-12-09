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

        if ($role === UserRole::Admin) {
            abort(403, 'Registrasi role admin tidak diizinkan.');
        }

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => PhoneNumber::normalize($request->validated('phone')),
            'role' => $role,
            'is_active' => true,
            'password' => $request->validated('password'),
        ]);

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route($user->role->dashboardRoute())
            ->with('success', 'Akun REKBERLY Anda berhasil dibuat. Silakan cek email Anda untuk memverifikasi alamat email.');
    }
}
