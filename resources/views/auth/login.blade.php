@extends('layouts.public')

@section('title', 'Masuk — REKBERLY')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-10 sm:py-16">
    <div class="hud-card animate-hud-boot overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-6 p-6 sm:p-10">
            <p class="text-[11px] font-mono uppercase tracking-[0.18em] text-[#00F0FF] mb-1.5">[ Auth Protocol // Sign In ]</p>
            <h1 class="text-2xl font-extrabold text-[#00F0FF]">Masuk ke REKBERLY</h1>
            <p class="text-sm text-[#94A3B8] mt-1">Gunakan akun Penjual, Pembeli, atau Admin Anda.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-[#CBD5E1] mb-1">Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#00F0FF]/70">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </span>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@email.com" required autofocus class="w-full rounded-xl pl-10 pr-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-[#CBD5E1] mb-1">Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#00F0FF]/70">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required class="w-full rounded-xl pl-10 pr-16 py-2.5 text-sm">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute inset-y-0 right-0 px-3.5 min-w-[44px] inline-flex items-center justify-center text-xs font-semibold text-[#94A3B8] hover:text-[#00F0FF]">
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label for="remember" class="inline-flex items-center gap-2 text-[#94A3B8] min-h-[36px] cursor-pointer">
                        <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember')) class="rounded border-cyan-500/40 bg-[#080E1A] text-[#00F0FF] focus:ring-cyan-400">
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('password.request') }}" class="inline-flex items-center min-h-[36px] font-semibold text-[#00F0FF] hover:underline">Lupa Password?</a>
                </div>

                <button type="submit" class="hud-btn w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 font-extrabold text-sm shadow-[0_0_24px_-4px_rgba(0,240,255,0.65)] transition">
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-[#94A3B8]">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-[#00F0FF] hover:underline">Daftar sekarang</a>
            </p>
        </div>

        <div class="hidden lg:flex lg:col-span-6 bg-gradient-to-br from-[#081326] via-[#0B1C38] to-[#060B14] border-l border-cyan-500/20 text-[#F8FAFC] p-10 flex-col justify-between relative overflow-hidden">
            <div class="pointer-events-none absolute -top-16 -right-16 w-64 h-64 rounded-full bg-[#00F0FF]/15 blur-3xl"></div>
            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/35 text-[#10B981] text-xs font-semibold">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#10B981]"></span>
                    </span>
                    Keamanan Rekening Bersama
                </span>
                <h2 class="text-2xl font-extrabold mt-4 leading-snug text-[#F8FAFC]">Transaksi Nyaman,<br><span class="text-[#00F0FF]">Semua Jadi Aman.</span></h2>
                <p class="text-sm text-[#94A3B8] mt-3 leading-relaxed">
                    Kelola setiap transaksi jual beli dengan pantauan status real-time, notifikasi otomatis, dan perlindungan sengketa yang adil.
                </p>
            </div>
            <ul class="relative z-10 space-y-3 text-sm text-[#CBD5E1]">
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#10B981]/20 border border-[#10B981]/40 text-[#10B981] flex items-center justify-center text-xs font-bold">&#10003;</span>
                    <span>Verifikasi pembayaran resmi oleh Admin REKBERLY</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#10B981]/20 border border-[#10B981]/40 text-[#10B981] flex items-center justify-center text-xs font-bold">&#10003;</span>
                    <span>Notifikasi instan via In-App, Email, dan WhatsApp</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#10B981]/20 border border-[#10B981]/40 text-[#10B981] flex items-center justify-center text-xs font-bold">&#10003;</span>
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
