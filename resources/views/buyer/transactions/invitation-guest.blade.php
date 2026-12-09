@extends('layouts.public')

@section('title', "Undangan Transaksi {$transaction->code} — REKBERLY")

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="hud-card p-6 sm:p-8 space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs font-semibold text-cyan-400">{{ $transaction->code }}</p>
                <h1 class="text-2xl font-bold text-slate-100 mt-1">{{ $transaction->title }}</h1>
                <p class="text-sm text-slate-400 mt-1">Penjual: <span class="font-semibold text-slate-200">{{ $transaction->seller->name }}</span></p>
            </div>
            <x-status-badge :status="$transaction->status" />
        </div>

        <p class="text-sm text-slate-300">{{ $transaction->description }}</p>

        <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 flex items-center justify-between">
            <span class="text-sm text-slate-400">Total Transaksi</span>
            <span class="text-lg font-bold text-cyan-300 tabular-nums">{{ $transaction->formattedTotalAmount() }}</span>
        </div>

        <div class="p-4 rounded-xl bg-blue-500/15 border border-cyan-500/30 text-sm text-slate-200 space-y-3">
            <p>Untuk menyetujui atau menolak transaksi ini, silakan masuk menggunakan akun Pembeli dengan email <strong class="text-cyan-300">{{ $transaction->maskedBuyerEmail() }}</strong>.</p>
            <div class="flex gap-3">
                <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 transition">Masuk</a>
                <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl border border-cyan-500/40 text-cyan-300 text-xs font-semibold hover:bg-cyan-500/15 transition">Daftar Akun Pembeli</a>
            </div>
        </div>
    </div>
</div>
@endsection
