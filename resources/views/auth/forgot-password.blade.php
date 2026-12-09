@extends('layouts.public')

@section('title', 'Lupa Password — REKBERLY')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="hud-card animate-hud-boot p-6 sm:p-8">
        <p class="text-[11px] font-mono uppercase tracking-[0.18em] text-[#00F0FF] mb-1">[ Recovery Protocol ]</p>
        <h1 class="text-2xl font-extrabold text-[#00F0FF]">Lupa Kata Sandi</h1>
        <p class="text-sm text-[#94A3B8] mt-1">Masukkan email terdaftar Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-[#CBD5E1] mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>

            <button type="submit" class="hud-btn w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 font-extrabold text-sm shadow-[0_0_20px_-4px_rgba(0,240,255,0.6)] transition">
                Kirim Tautan Reset Password
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-[#94A3B8]">
            Ingat kata sandi Anda?
            <a href="{{ route('login') }}" class="font-semibold text-[#00F0FF] hover:underline">Kembali ke Masuk</a>
        </p>
    </div>
</div>
@endsection
