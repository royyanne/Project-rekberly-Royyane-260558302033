@extends('layouts.app')

@section('title', 'Profil — REKBERLY')
@section('header', 'Profil & Pengaturan Akun')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">Informasi Profil</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                <input name="name" type="text" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input name="email" type="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1">Nomor WhatsApp Aktif</label>
                <input name="phone" type="text" value="{{ old('phone', $user->phone) }}" required placeholder="081234567890" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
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

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                <input name="current_password" type="password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi Baru</label>
                <input name="password" type="password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                <input name="password_confirmation" type="password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 active:scale-95 transition">Perbarui Kata Sandi</button>
        </form>
    </div>
</div>
@endsection
