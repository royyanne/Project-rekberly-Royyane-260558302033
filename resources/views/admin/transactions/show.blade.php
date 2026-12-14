@extends('layouts.app')

@section('title', "Admin Transaksi {$transaction->code} — REKBERLY")
@section('header', "Detail Transaksi {$transaction->code}")

@section('content')
<x-transaction-sync-guard :transaction="$transaction" />

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="hud-card p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-cyan-400">{{ $transaction->code }}</p>
                    <h2 class="text-xl font-bold text-slate-100">{{ $transaction->title }}</h2>
                </div>
                <x-status-badge :status="$transaction->status" />
            </div>
            <p class="text-sm text-slate-300 whitespace-pre-line">{{ $transaction->description }}</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-800 text-sm">
                <div><p class="text-xs text-slate-400">Penjual</p><p class="font-semibold text-slate-100">{{ $transaction->seller->name }}</p></div>
                <div><p class="text-xs text-slate-400">Pembeli</p><p class="font-semibold text-slate-100">{{ $transaction->buyer?->name ?? $transaction->buyer_name }}</p></div>
                <div><p class="text-xs text-slate-400">Penanggung Biaya</p><p class="font-semibold text-cyan-300">{{ $transaction->feeBearerLabel() }}</p></div>
                <div><p class="text-xs text-slate-400">Nominal Barang/Jasa</p><p class="font-semibold text-slate-100 tabular-nums">{{ $transaction->formattedAmount() }}</p></div>
                <div><p class="text-xs text-slate-400">Biaya Admin</p><p class="font-semibold text-slate-200 tabular-nums">{{ $transaction->formattedFeeAmount() }}</p></div>
                <div><p class="text-xs text-slate-400">Total Pembayaran</p><p class="font-bold text-cyan-300 tabular-nums">{{ $transaction->formattedTotalAmount() }}</p></div>
                <div><p class="text-xs text-slate-400">Estimasi Dana Bersih Penjual</p><p class="font-bold text-emerald-400 tabular-nums">{{ $transaction->formattedSellerNetAmount() }}</p></div>
            </div>
        </div>

        <x-shipping-address-card :address="$transaction->shipping_address" />

        @php
            $hasPendingOrPaidPayment = $transaction->payments->contains(
                fn ($p) => in_array($p->status->value, ['VERIFYING', 'PAID'], true)
            );
        @endphp

        @if(in_array($transaction->status->value, ['WAITING_BUYER', 'WAITING_PAYMENT', 'DISPUTED'], true))
            <div class="hud-card p-6 space-y-3">
                <h3 class="font-bold text-slate-100 text-sm">Tindakan Administratif: Batalkan Transaksi</h3>
                @if($transaction->status->value === 'WAITING_PAYMENT' && $hasPendingOrPaidPayment)
                    <p class="text-xs text-amber-300 bg-amber-500/15 border border-amber-500/30 rounded-xl p-3">
                        Transaksi ini memiliki bukti pembayaran QRIS yang sedang menunggu verifikasi. Verifikasi atau tolak bukti pembayaran di menu <a href="{{ route('admin.payments.index') }}" class="font-bold underline">Verifikasi Pembayaran</a> terlebih dahulu sebelum membatalkan transaksi.
                    </p>
                @else
                    <p class="text-xs text-slate-400">
                        {{ $transaction->status->value === 'DISPUTED' ? 'Pembatalan transaksi berstatus sengketa akan menutup pengajuan refund aktif, mengubah status menjadi Menunggu Refund (REFUND_PENDING), dan membuat antrean refund ke pembeli hingga dana selesai ditransfer (REFUNDED).' : 'Pembatalan wajib menyertakan alasan dan akan dicatat dalam Audit Log.' }}
                    </p>
                    <form method="POST" action="{{ route('admin.transactions.cancel', $transaction) }}" class="flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input name="reason" type="text" required placeholder="Alasan pembatalan administratif..." class="flex-1 rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">Batalkan Transaksi</button>
                    </form>
                @endif
            </div>
        @endif

        <div class="hud-card p-6 space-y-3">
            <h3 class="font-bold text-slate-100">Riwayat Pembayaran</h3>
            @forelse($transaction->payments as $payment)
                <div class="p-3 rounded-xl bg-slate-950/75 border border-slate-800 text-xs flex justify-between items-center gap-3">
                    <div>
                        <p class="font-mono font-semibold text-slate-100">{{ $payment->payment_reference }}</p>
                        <p class="text-slate-400">{{ $payment->gateway }} / {{ $payment->method }} — {{ $payment->formattedAmount() }}</p>
                    </div>
                    <x-status-badge :status="$payment->status" />
                </div>
            @empty
                <p class="text-sm text-slate-400">Belum ada pembayaran.</p>
            @endforelse
        </div>
    </div>

    <div class="hud-card p-5 h-fit space-y-3">
        <h3 class="font-bold text-slate-100 text-sm">Riwayat Status</h3>
        <div class="space-y-3">
            @foreach($transaction->statusHistories as $history)
                <div class="border-l-2 border-cyan-400 pl-3 text-xs">
                    <p class="font-semibold text-slate-100">{{ $history->to_status }}</p>
                    @if($history->reason)
                        <p class="text-slate-300 mt-0.5">{{ $history->reason }}</p>
                    @endif
                    <p class="text-slate-400 mt-0.5">{{ $history->created_at->format('d M Y H:i') }} {{ $history->changer ? 'oleh '.$history->changer->name : '' }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
