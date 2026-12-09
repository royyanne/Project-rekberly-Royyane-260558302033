@extends('layouts.app')

@section('title', "Undangan Transaksi {$transaction->code} — REKBERLY")
@section('header', 'Undangan Transaksi')

@section('content')
<div class="max-w-3xl mx-auto hud-card p-6 sm:p-8 space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-mono text-xs font-semibold text-cyan-400">{{ $transaction->code }}</p>
            <h2 class="text-2xl font-bold text-slate-100 mt-1">{{ $transaction->title }}</h2>
            @php $sellerTrust = $transaction->seller->sellerTrustSummary(); @endphp
            <div class="flex flex-wrap items-center gap-2 mt-1">
                <p class="text-sm text-slate-400">Penjual: <span class="font-semibold text-slate-100">{{ $transaction->seller->name }}</span></p>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                    &#9733; {{ $sellerTrust['average_rating'] !== null ? number_format($sellerTrust['average_rating'], 1) : 'Baru' }} ({{ $sellerTrust['completed_count'] }} Transaksi Selesai)
                </span>
            </div>
        </div>
        <x-status-badge :status="$transaction->status" />
    </div>

    <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 space-y-2 text-sm">
        <p class="font-semibold text-slate-100">Deskripsi Transaksi</p>
        <p class="text-slate-300 whitespace-pre-line">{{ $transaction->description }}</p>
    </div>

    @if($transaction->terms)
        <div class="p-4 rounded-xl bg-blue-500/15 border border-cyan-500/30 space-y-1 text-sm">
            <p class="font-semibold text-cyan-300">Ketentuan Transaksi</p>
            <p class="text-slate-200 whitespace-pre-line">{{ $transaction->terms }}</p>
        </div>
    @endif

    @php
        $buyerFeeShare = $transaction->buyerFeeShare();
        $sellerFeeShare = $transaction->sellerFeeShare();
    @endphp
    <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 space-y-2 text-xs">
        <div class="flex items-center justify-between gap-2">
            <span class="text-slate-400">Nominal Barang / Jasa</span>
            <span class="font-semibold text-slate-100 tabular-nums">{{ $transaction->formattedAmount() }}</span>
        </div>
        <div class="flex items-center justify-between gap-2">
            <span class="text-slate-400">Penanggung Biaya Admin</span>
            <span class="font-semibold text-cyan-300">{{ $transaction->feeBearerLabel() }}</span>
        </div>
        <div class="flex items-center justify-between gap-2">
            <span class="text-slate-400">Biaya Platform (Bagian Pembeli)</span>
            <span class="font-semibold text-slate-200 tabular-nums">Rp {{ number_format($buyerFeeShare, 0, ',', '.') }}</span>
        </div>
        @if($sellerFeeShare > 0)
            <div class="flex items-center justify-between gap-2">
                <span class="text-slate-400">Biaya Platform Ditanggung Penjual</span>
                <span class="font-semibold text-slate-300 tabular-nums">Rp {{ number_format($sellerFeeShare, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800">
            <span class="text-slate-300 font-semibold">Estimasi Dana Bersih Penjual</span>
            <span class="font-bold text-emerald-400 tabular-nums">{{ $transaction->formattedSellerNetAmount() }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-b border-slate-800 py-4 text-sm">
        <div>
            <p class="text-xs text-slate-400">Total Tagihan Pembeli</p>
            <p class="text-lg font-bold text-cyan-300 tabular-nums">{{ $transaction->formattedTotalAmount() }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-400">Batas Persetujuan</p>
            <p class="font-medium text-slate-100">{{ $transaction->approval_deadline->format('d M Y H:i') }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-400">Platform</p>
            <p class="font-medium text-slate-100">REKBERLY Escrow</p>
        </div>
    </div>

    @can('respondInvitation', $transaction)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
            <form
                method="POST"
                action="{{ route('buyer.transactions.approve', $transaction) }}"
                class="space-y-3"
                x-data="{ shippingAddress: @js((string) old('shipping_address', auth()->user()->default_address ?? '')) }"
            >
                @csrf
                <div>
                    <label for="shipping_address" class="block text-xs font-semibold text-slate-300 mb-1">
                        Alamat Pengiriman Lengkap <span class="text-rose-400">*</span>
                    </label>
                    <textarea
                        id="shipping_address"
                        name="shipping_address"
                        rows="3"
                        required
                        x-model="shippingAddress"
                        placeholder="Masukkan alamat lengkap penerima (jalan, kecamatan, kota, kode pos)..."
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3 py-2 text-xs"
                    ></textarea>
                    @error('shipping_address')
                        <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button
                    type="submit"
                    :disabled="shippingAddress.trim().length < 10"
                    :class="shippingAddress.trim().length < 10 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-blue-700'"
                    class="w-full py-3 px-4 rounded-xl bg-blue-600 text-white font-semibold text-sm transition"
                >
                    SETUJUI TRANSAKSI
                </button>
                <p x-show="shippingAddress.trim().length < 10" class="text-[11px] text-amber-300">
                    Isi alamat lengkap (min. 10 karakter) untuk mengaktifkan tombol setuju.
                </p>
            </form>

            <form method="POST" action="{{ route('buyer.transactions.reject', $transaction) }}" class="flex flex-col justify-end gap-2">
                @csrf
                <input name="rejection_reason" type="text" placeholder="Alasan penolakan (opsional)" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3 py-2 text-xs">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl border border-rose-500/40 text-rose-300 font-semibold text-sm hover:bg-rose-500/15 transition">
                    TOLAK TRANSAKSI
                </button>
            </form>
        </div>
    @else
        @php
            $detailUrl = match (true) {
                auth()->user()->isAdmin() => route('admin.transactions.show', $transaction),
                auth()->user()->isSeller() => route('seller.transactions.show', $transaction),
                default => route('buyer.transactions.show', $transaction),
            };
        @endphp
        <div class="p-4 rounded-xl bg-slate-800/70 border border-slate-700 text-sm text-slate-200">
            Undangan ini sudah diproses atau tidak dapat disetujui lagi.
            <a href="{{ $detailUrl }}" class="font-semibold text-blue-400 hover:underline ml-1">Lihat Detail Transaksi</a>
        </div>
    @endcan
</div>
@endsection
