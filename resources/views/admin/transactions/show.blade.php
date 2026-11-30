@extends('layouts.app')

@section('title', "Admin Transaksi {$transaction->code} — REKBERLY")
@section('header', "Detail Transaksi {$transaction->code}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-slate-500">{{ $transaction->code }}</p>
                    <h2 class="text-xl font-bold text-slate-900">{{ $transaction->title }}</h2>
                </div>
                <x-status-badge :status="$transaction->status" />
            </div>
            <p class="text-sm text-slate-600 whitespace-pre-line">{{ $transaction->description }}</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-100 text-sm">
                <div><p class="text-xs text-slate-500">Penjual</p><p class="font-semibold">{{ $transaction->seller->name }}</p></div>
                <div><p class="text-xs text-slate-500">Pembeli</p><p class="font-semibold">{{ $transaction->buyer?->name ?? $transaction->buyer_name }}</p></div>
                <div><p class="text-xs text-slate-500">Total</p><p class="font-bold">{{ $transaction->formattedTotalAmount() }}</p></div>
            </div>
        </div>

        <x-shipping-address-card :address="$transaction->shipping_address" />

        @if(in_array($transaction->status->value, ['WAITING_BUYER', 'WAITING_PAYMENT'], true))
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
                <h3 class="font-bold text-slate-900 text-sm">Tindakan Administratif: Batalkan Transaksi</h3>
                <p class="text-xs text-slate-600">Pembatalan wajib menyertakan alasan dan akan dicatat dalam Audit Log.</p>
                <form method="POST" action="{{ route('admin.transactions.cancel', $transaction) }}" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input name="reason" type="text" required placeholder="Alasan pembatalan administratif..." class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">Batalkan Transaksi</button>
                </form>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-3">
            <h3 class="font-bold text-slate-900">Riwayat Pembayaran</h3>
            @forelse($transaction->payments as $payment)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs flex justify-between">
                    <div>
                        <p class="font-mono font-semibold">{{ $payment->payment_reference }}</p>
                        <p class="text-slate-600">{{ $payment->gateway }} / {{ $payment->method }} — {{ $payment->formattedAmount() }}</p>
                    </div>
                    <x-status-badge :status="$payment->status" />
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada pembayaran.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit space-y-3">
        <h3 class="font-bold text-slate-900 text-sm">Riwayat Status</h3>
        <div class="space-y-3">
            @foreach($transaction->statusHistories as $history)
                <div class="border-l-2 border-blue-500 pl-3 text-xs">
                    <p class="font-semibold text-slate-900">{{ $history->to_status }}</p>
                    @if($history->reason)
                        <p class="text-slate-600 mt-0.5">{{ $history->reason }}</p>
                    @endif
                    <p class="text-slate-400 mt-0.5">{{ $history->created_at->format('d M Y H:i') }} {{ $history->changer ? 'oleh '.$history->changer->name : '' }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
