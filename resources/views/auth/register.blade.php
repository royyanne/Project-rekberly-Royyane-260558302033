@extends('layouts.public')

@section('title', 'Daftar Akun — REKBERLY')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-10 sm:py-14">
    <div class="hud-card animate-hud-boot overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-7 p-6 sm:p-10">
            <p class="text-[11px] font-mono uppercase tracking-[0.18em] text-[#00F0FF] mb-1.5">[ Unit Registration // New Account ]</p>
            <h1 class="text-2xl font-extrabold text-[#00F0FF]">Daftar Akun REKBERLY</h1>
            <p class="text-sm text-[#94A3B8] mt-1">Pilih peran Anda sebagai Penjual atau Pembeli.</p>

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-[#CBD5E1] mb-1">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required class="w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-[#CBD5E1] mb-1">Daftar Sebagai</label>
                        <select id="role" name="role" required class="w-full rounded-xl px-3.5 py-2.5 text-sm">
                            <option value="buyer" @selected(old('role') === 'buyer')>Pembeli</option>
                            <option value="seller" @selected(old('role') === 'seller')>Penjual</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-[#CBD5E1] mb-1">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required class="w-full rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-[#CBD5E1] mb-1">Nomor WhatsApp Aktif</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" autocomplete="tel" required placeholder="081234567890 (otomatis dinormalisasi ke 628...)" class="w-full rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-[#CBD5E1] mb-1">Kata Sandi</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" autocomplete="new-password" required placeholder="Min. 8 karakter" class="w-full rounded-xl pl-3.5 pr-14 py-2.5 text-sm">
                            <button type="button" onclick="toggleRegPassword('password', this)" class="absolute inset-y-0 right-0 pr-3 text-xs font-semibold text-[#94A3B8] hover:text-[#00F0FF]">Lihat</button>
                        </div>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-[#CBD5E1] mb-1">Konfirmasi Kata Sandi</label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full rounded-xl pl-3.5 pr-14 py-2.5 text-sm">
                            <button type="button" onclick="toggleRegPassword('password_confirmation', this)" class="absolute inset-y-0 right-0 pr-3 text-xs font-semibold text-[#94A3B8] hover:text-[#00F0FF]">Lihat</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="hud-btn w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 font-extrabold text-sm shadow-[0_0_24px_-4px_rgba(0,240,255,0.65)] transition">
                    Buat Akun
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-[#94A3B8]">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-[#00F0FF] hover:underline">Masuk di sini</a>
            </p>
        </div>

        <div class="hidden lg:flex lg:col-span-5 bg-gradient-to-br from-[#081326] via-[#0B1C38] to-[#060B14] border-l border-cyan-500/20 text-[#F8FAFC] p-10 flex-col justify-between relative overflow-hidden">
            <div class="pointer-events-none absolute -top-16 -right-16 w-64 h-64 rounded-full bg-[#00F0FF]/15 blur-3xl"></div>
            <div class="relative z-10">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/35 text-[#10B981] text-xs font-semibold">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#10B981]"></span>
                    </span>
                    Mulai dalam 1 Menit
                </span>
                <h2 class="text-2xl font-extrabold mt-4 leading-snug text-[#F8FAFC]">Satu Akun untuk<br><span class="text-[#00F0FF]">Transaksi Aman.</span></h2>
                <p class="text-sm text-[#94A3B8] mt-3 leading-relaxed">
                    Setiap transaksi dilengkapi nomor referensi unik, verifikasi pembayaran, dan perlindungan sengketa.
                </p>
            </div>
            <div class="relative z-10 p-4 rounded-xl bg-[#080E1A]/90 border border-cyan-500/25 text-xs text-[#CBD5E1] space-y-1.5">
                <p class="font-bold text-[#00F0FF]">Notifikasi Transaksi Aktif</p>
                <p class="text-[#94A3B8]">Pastikan nomor WhatsApp dan email aktif agar Anda menerima pembaruan status transaksi secara langsung.</p>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleRegPassword(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.textContent = isHidden ? 'Tutup' : 'Lihat';
    }
</script>
@endsection
