@extends('layouts.public')

@section('title', "Undangan Transaksi {$transaction->code} — REKBERLY")

@section('content')
<div class="max-w-2xl mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 space-y-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs font-semibold text-slate-500">{{ $transaction->code }}</p>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $transaction->title }}</h1>
                <p class="text-sm text-slate-600 mt-1">Penjual: <span class="font-semibold">{{ $transaction->seller->name }}</span></p>
            </div>
            <x-status-badge :status="$transaction->status" />
        </div>

        <p class="text-sm text-slate-600">{{ $transaction->description }}</p>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
            <span class="text-sm text-slate-600">Total Transaksi</span>
            <span class="text-lg font-bold text-slate-900">{{ $transaction->formattedTotalAmount() }}</span>
        </div>

        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-sm text-blue-900 space-y-3">
            <p>Untuk menyetujui atau menolak transaksi ini, silakan masuk menggunakan akun Pembeli dengan email <strong>{{ $transaction->buyer_email }}</strong>.</p>
            <div class="flex gap-3">
                <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">Masuk</a>
                <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl border border-blue-300 text-blue-700 text-xs font-semibold hover:bg-blue-100">Daftar Akun Pembeli</a>
            </div>
        </div>
    </div>
</div>
@endsection
