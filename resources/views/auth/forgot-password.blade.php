@extends('layouts.public')

@section('title', 'Lupa Password — REKBERLY')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <h1 class="text-2xl font-bold text-slate-900">Lupa Kata Sandi</h1>
        <p class="text-sm text-slate-600 mt-1">Masukkan email terdaftar Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-blue-600 text-white font-semibold text-sm hover:bg-blue-700 transition">
                Kirim Tautan Reset Password
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Ingat kata sandi Anda?
            <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:underline">Kembali ke Masuk</a>
        </p>
    </div>
</div>
@endsection
