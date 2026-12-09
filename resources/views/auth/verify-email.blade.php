@extends('layouts.app')

@section('title', 'Verifikasi Email — REKBERLY')
@section('header', 'Verifikasi Alamat Email')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="hud-card hud-card-amber animate-hud-boot p-6 sm:p-8 space-y-5">
        <div class="space-y-2">
            <p class="text-[11px] font-mono font-bold uppercase tracking-wider text-amber-300">[ Email Verification Required ]</p>
            <h2 class="text-xl font-extrabold text-slate-100">Verifikasi Alamat Email Anda</h2>
            <p class="text-sm text-slate-300 leading-relaxed">
                Kami telah mengirimkan tautan verifikasi ke <strong class="text-cyan-300">{{ $user->email }}</strong>.
                Klik tautan tersebut untuk mengaktifkan akses penuh akun, termasuk klaim undangan transaksi berbasis email pembeli.
            </p>
        </div>

        <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 text-xs text-slate-300 space-y-1">
            <p>Belum menerima email verifikasi atau baru saja mengubah alamat email di profil?</p>
            <p class="text-slate-400">Periksa folder Spam/Promosi, atau kirim ulang tautan verifikasi di bawah ini.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="hud-btn px-5 py-2.5 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:brightness-110 transition">
                    Kirim Ulang Tautan Verifikasi
                </button>
            </form>

            <a href="{{ route('profile.edit') }}" class="px-4 py-2.5 rounded-xl border border-slate-700 bg-slate-900 text-slate-200 text-xs font-semibold hover:bg-slate-800 transition">
                Ubah Alamat Email di Profil
            </a>
        </div>
    </div>
</div>
@endsection
