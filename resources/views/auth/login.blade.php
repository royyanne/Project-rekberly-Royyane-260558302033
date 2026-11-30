@extends('layouts.public')

@section('title', 'Masuk — REKBERLY')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-10 sm:py-16">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-6 p-6 sm:p-10">
            <h1 class="text-2xl font-extrabold text-slate-900">Masuk ke REKBERLY</h1>
            <p class="text-sm text-slate-600 mt-1">Gunakan akun Penjual, Pembeli, atau Admin Anda.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </span>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="w-full rounded-xl border border-slate-300 pl-10 pr-3.5 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <input id="password" name="password" type="password" required class="w-full rounded-xl border border-slate-300 pl-10 pr-16 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" class="absolute inset-y-0 right-0 pr-3.5 text-xs font-semibold text-slate-500 hover:text-blue-600">
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600">
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="font-semibold text-blue-600 hover:underline">Lupa Password?</a>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-blue-600 text-white font-semibold text-sm hover:bg-blue-700 shadow-sm transition">
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-blue-600 hover:underline">Daftar sekarang</a>
            </p>
        </div>

        <div class="hidden lg:flex lg:col-span-6 bg-gradient-to-br from-blue-700 to-indigo-800 text-white p-10 flex-col justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Keamanan Rekening Bersama
                </span>
                <h2 class="text-2xl font-extrabold mt-4 leading-snug">Transaksi Nyaman,<br>Semua Jadi Aman.</h2>
                <p class="text-sm text-blue-100 mt-3 leading-relaxed">
                    Kelola setiap transaksi jual beli dengan pantauan status real-time, notifikasi otomatis, dan perlindungan sengketa yang adil.
                </p>
            </div>
            <ul class="space-y-3 text-sm text-blue-100">
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xs font-bold">&#10003;</span>
                    <span>Verifikasi pembayaran resmi oleh Admin REKBERLY</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xs font-bold">&#10003;</span>
                    <span>Notifikasi instan via In-App, Email, dan WhatsApp</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xs font-bold">&#10003;</span>
                    <span>Riwayat audit dan bukti transaksi tersimpan aman</span>
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.textContent = isHidden ? 'Tutup' : 'Lihat';
    }
</script>
@endsection
