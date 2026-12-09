@extends('layouts.app')

@section('title', 'Profil — REKBERLY')
@section('header', 'Profil & Pengaturan Akun')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="hud-card p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold text-slate-100">Informasi Profil</h2>
            @if($user->hasVerifiedEmail())
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                    Email Terverifikasi
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                    Email Belum Terverifikasi
                </span>
            @endif
        </div>

        @if(! $user->hasVerifiedEmail())
            <div class="p-3.5 rounded-xl bg-amber-500/15 border border-amber-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs text-amber-200">
                    Alamat email Anda belum terverifikasi. Verifikasi email diperlukan untuk klaim undangan transaksi berbasis email pembeli.
                </p>
                <form method="POST" action="{{ route('verification.send') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400 transition">
                        Kirim Ulang Verifikasi
                    </button>
                </form>
            </div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="profile_name" class="block text-sm font-medium text-slate-300 mb-1">Nama Lengkap</label>
                <input id="profile_name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="profile_email" class="block text-sm font-medium text-slate-300 mb-1">Email</label>
                <input id="profile_email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
                <p class="text-xs text-slate-400 mt-1">Mengubah alamat email akan mereset status verifikasi dan mengirimkan tautan verifikasi baru.</p>
            </div>
            <div>
                <label for="profile_current_password" class="block text-sm font-medium text-slate-300 mb-1">Kata Sandi Saat Ini (Wajib jika mengubah email)</label>
                <input id="profile_current_password" name="current_password" type="password" autocomplete="current-password" placeholder="Kosongkan jika email tidak diubah" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="profile_phone" class="block text-sm font-medium text-slate-300 mb-1">Nomor WhatsApp Aktif</label>
                <input id="profile_phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" autocomplete="tel" required placeholder="081234567890" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
                <p class="text-xs text-slate-400 mt-1">Digunakan untuk notifikasi transaksi (format 08... otomatis dinormalisasi ke 628...).</p>
            </div>
            <div>
                <label for="default_address" class="block text-sm font-medium text-slate-300 mb-1">Alamat Pengiriman Default (Opsional)</label>
                <textarea id="default_address" name="default_address" rows="3" placeholder="Contoh: Jl. Sudirman No. 10, Kec. Menteng, Jakarta Pusat 10310" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">{{ old('default_address', $user->default_address) }}</textarea>
                <p class="text-xs text-slate-400 mt-1">Otomatis terisi saat Anda menyetujui transaksi barang fisik.</p>
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 active:scale-95 transition">Simpan Profil</button>
        </form>
    </div>

    <div class="hud-card p-6 space-y-4 h-fit">
        <h2 class="text-lg font-bold text-slate-100">Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-300 mb-1">Kata Sandi Saat Ini</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="new_password" class="block text-sm font-medium text-slate-300 mb-1">Kata Sandi Baru</label>
                <input id="new_password" name="password" type="password" autocomplete="new-password" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-300 mb-1">Konfirmasi Kata Sandi Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 border border-cyan-500/30 text-slate-100 text-sm font-semibold hover:bg-slate-700 active:scale-95 transition">Perbarui Kata Sandi</button>
        </form>
    </div>
</div>
@endsection
