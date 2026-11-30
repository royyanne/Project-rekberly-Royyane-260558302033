@extends('layouts.public')

@section('title', 'Daftar Akun — REKBERLY')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-10 sm:py-14">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <div class="lg:col-span-7 p-6 sm:p-10">
            <h1 class="text-2xl font-extrabold text-slate-900">Daftar Akun REKBERLY</h1>
            <p class="text-sm text-slate-600 mt-1">Pilih peran Anda sebagai Penjual atau Pembeli.</p>

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-slate-700 mb-1">Daftar Sebagai</label>
                        <select id="role" name="role" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                            <option value="buyer" @selected(old('role') === 'buyer')>Pembeli</option>
                            <option value="seller" @selected(old('role') === 'seller')>Penjual</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Nomor WhatsApp Aktif</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required placeholder="081234567890 (otomatis dinormalisasi ke 628...)" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required placeholder="Min. 8 karakter" class="w-full rounded-xl border border-slate-300 pl-3.5 pr-14 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                            <button type="button" onclick="toggleRegPassword('password', this)" class="absolute inset-y-0 right-0 pr-3 text-xs font-semibold text-slate-500 hover:text-blue-600">Lihat</button>
                        </div>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" required class="w-full rounded-xl border border-slate-300 pl-3.5 pr-14 py-2.5 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                            <button type="button" onclick="toggleRegPassword('password_confirmation', this)" class="absolute inset-y-0 right-0 pr-3 text-xs font-semibold text-slate-500 hover:text-blue-600">Lihat</button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-blue-600 text-white font-semibold text-sm hover:bg-blue-700 shadow-sm transition">
                    Buat Akun
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-blue-600 hover:underline">Masuk di sini</a>
            </p>
        </div>

        <div class="hidden lg:flex lg:col-span-5 bg-gradient-to-br from-blue-700 to-indigo-800 text-white p-10 flex-col justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Mulai dalam 1 Menit
                </span>
                <h2 class="text-2xl font-extrabold mt-4 leading-snug">Satu Akun untuk<br>Transaksi Aman.</h2>
                <p class="text-sm text-blue-100 mt-3 leading-relaxed">
                    Setiap transaksi dilengkapi nomor referensi unik, verifikasi pembayaran, dan perlindungan sengketa.
                </p>
            </div>
            <div class="p-4 rounded-2xl bg-white/10 border border-white/15 text-xs text-blue-100 space-y-1.5">
                <p class="font-bold text-white">Notifikasi Transaksi Aktif</p>
                <p>Pastikan nomor WhatsApp dan email aktif agar Anda menerima pembaruan status transaksi secara langsung.</p>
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
