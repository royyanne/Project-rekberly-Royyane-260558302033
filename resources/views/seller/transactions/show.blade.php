@extends('layouts.app')

@section('title', "Transaksi {$transaction->code} — REKBERLY")
@section('header', "Detail Transaksi {$transaction->code}")

@section('content')
<x-transaction-stepper :transaction="$transaction" />

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs font-semibold text-slate-500">{{ $transaction->code }}</p>
                    <h2 class="text-xl font-bold text-slate-900 mt-0.5">{{ $transaction->title }}</h2>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <x-status-badge :status="$transaction->status" />
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <a href="{{ route('seller.transactions.create', ['title' => $transaction->title, 'description' => $transaction->description, 'amount' => (int) round((float) $transaction->amount)]) }}" class="px-3 py-1.5 rounded-xl border border-emerald-500/40 bg-emerald-500/15 text-emerald-300 text-xs font-semibold hover:bg-emerald-500/25 transition">
                            Buat Ulang
                        </a>
                        <a href="{{ route('transactions.receipt', $transaction) }}" target="_blank" class="px-3 py-1.5 rounded-xl border border-slate-700 bg-slate-800/80 text-slate-200 text-xs font-semibold hover:bg-slate-700 transition">
                            Cetak / Simpan Bukti Transaksi
                        </a>
                    </div>
                </div>
            </div>

            <p class="text-sm text-slate-600 whitespace-pre-line">{{ $transaction->description }}</p>

            @if($transaction->terms)
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <p class="text-xs font-semibold text-slate-500 uppercase">Ketentuan Transaksi</p>
                    <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ $transaction->terms }}</p>
                </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-2 border-t border-slate-100 text-sm">
                <div>
                    <p class="text-xs text-slate-500">Harga</p>
                    <p class="font-bold text-slate-900">{{ $transaction->formattedTotalAmount() }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Pembeli</p>
                    <p class="font-semibold text-slate-900">{{ $transaction->buyer_name }}</p>
                    <p class="text-xs text-slate-500">{{ $transaction->buyer_email }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Batas Persetujuan</p>
                    <p class="font-medium text-slate-800">{{ $transaction->approval_deadline->format('d M Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Batas Pembayaran</p>
                    <p class="font-medium text-slate-800">{{ $transaction->payment_deadline->format('d M Y H:i') }}</p>
                </div>
            </div>
        </div>

        <x-shipping-address-card :address="$transaction->shipping_address" />

        <!-- Link Undangan -->
        <div class="bg-blue-500/15 border border-blue-500/30 rounded-2xl p-5">
            <p class="text-xs font-bold text-blue-300 uppercase tracking-wide">Link Undangan Pembeli</p>
            <p class="text-xs text-blue-200/80 mt-0.5">Bagikan link unik ini hanya kepada pembeli yang dituju.</p>
            <div class="mt-3 flex flex-col sm:flex-row gap-2">
                <input id="invitation-link" type="text" readonly value="{{ $transaction->invitationUrl() }}" class="flex-1 rounded-xl border border-blue-500/30 bg-slate-950 px-3 py-2 text-xs font-mono text-slate-200">
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('invitation-link').value)" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">
                    Salin Link
                </button>
                @if($transaction->status->value === 'WAITING_BUYER')
                    @php
                        $rawBuyerPhone = preg_replace('/\D+/', '', (string) ($transaction->buyer_phone ?? ''));
                        $waBuyerPhone = str_starts_with($rawBuyerPhone, '0') ? '62'.substr($rawBuyerPhone, 1) : $rawBuyerPhone;
                        $waInviteText = urlencode("Halo {$transaction->buyer_name}, berikut undangan transaksi rekber REKBERLY ({$transaction->code}) untuk {$transaction->title} senilai {$transaction->formattedTotalAmount()}. Silakan tinjau & setujui melalui link berikut: {$transaction->invitationUrl()}");
                        $waInviteUrl = $waBuyerPhone !== '' ? "https://wa.me/{$waBuyerPhone}?text={$waInviteText}" : "https://wa.me/?text={$waInviteText}";
                    @endphp
                    <a href="{{ $waInviteUrl }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 text-center transition">
                        Kirim via WhatsApp
                    </a>
                @endif
            </div>
        </div>

        <!-- Proses & Pengiriman -->
        @if(in_array($transaction->status->value, ['PAID', 'PROCESSING'], true))
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900">Pemrosesan & Pengiriman Pesanan</h3>
                    @if($transaction->status->value === 'PAID')
                        <form method="POST" action="{{ route('seller.transactions.process', $transaction) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                                Mulai Proses Pesanan
                            </button>
                        </form>
                    @endif
                </div>

                <form method="POST" action="{{ route('seller.transactions.shipment.store', $transaction) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Jasa Pengiriman</label>
                            <input name="courier_name" type="text" required placeholder="JNE / J&T / SiCepat" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Nomor Resi</label>
                            <input name="tracking_number" type="text" required placeholder="JP1234567890" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal Kirim</label>
                            <input name="shipped_date" type="date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Catatan Pengiriman (Opsional)</label>
                        <input name="notes" type="text" placeholder="Packing kayu + bubble wrap" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Foto Bukti Packing / Resi (Opsional — JPG, PNG, WEBP, PDF maks 2MB)</label>
                        <input name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-200 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
                        Simpan Pengiriman & Tandai Dikirim
                    </button>
                </form>
            </div>
        @endif

        @if($transaction->shipment)
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h3 class="font-bold text-slate-900 mb-3">Informasi Pengiriman</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-500">Kurir</p>
                        <p class="font-semibold">{{ $transaction->shipment->courier_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Nomor Resi</p>
                        <p class="font-mono font-semibold">{{ $transaction->shipment->tracking_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Tanggal Kirim</p>
                        <p class="font-medium">{{ $transaction->shipment->shipped_date->format('d M Y') }}</p>
                    </div>
                </div>
                @if($transaction->shipment->notes)
                    <p class="mt-3 text-xs text-slate-400">Catatan: {{ $transaction->shipment->notes }}</p>
                @endif
                @if($transaction->shipment->proof_path)
                    <a href="{{ route('transactions.shipment.proof', $transaction) }}" target="_blank" class="inline-block mt-3 px-3 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-semibold hover:bg-emerald-500/25">
                        Lihat Foto Bukti Packing / Resi
                    </a>
                @endif
            </div>
        @endif

        <!-- Pesan Transaksi -->
        <x-transaction-chat :transaction="$transaction" accent="emerald" placeholder="Tulis pesan untuk pembeli..." />
    </div>

    <div class="space-y-6">
        @php
            $openDispute = $transaction->disputes->first(fn ($d) => ! $d->status->isResolved());
        @endphp
        @if($openDispute)
            <div class="bg-slate-900/90 rounded-2xl border border-rose-500/30 p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-rose-300 text-sm">Pengajuan Refund Aktif</h3>
                    <x-status-badge :status="$openDispute->status" />
                </div>
                <p class="text-xs text-slate-400">Kategori: <strong class="text-slate-200">{{ $openDispute->category }}</strong></p>
                <a href="{{ route('disputes.show', $openDispute) }}" class="block w-full text-center px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold hover:bg-slate-700 transition">
                    Buka Ruang Diskusi Refund
                </a>
            </div>
        @endif

        <!-- Aksi Pembatalan Penjual (Sebelum Pembayaran) -->
        @can('cancelBySeller', $transaction)
            <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-5 space-y-3">
                <h3 class="font-bold text-slate-100 text-sm">Batalkan Transaksi?</h3>
                <p class="text-xs text-slate-400">Anda dapat membatalkan transaksi ini selama pembeli belum melakukan pembayaran.</p>
                <form method="POST" action="{{ route('seller.transactions.cancel', $transaction) }}" class="space-y-2.5">
                    @csrf
                    <input name="reason" type="text" placeholder="Alasan pembatalan (opsional)" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3 py-2 text-xs">
                    <button type="submit" onclick="return confirm('Yakin ingin membatalkan transaksi ini?')" class="w-full px-4 py-2 rounded-xl border border-rose-500/40 text-rose-300 text-xs font-semibold hover:bg-rose-500/15 transition">
                        Batalkan Transaksi
                    </button>
                </form>
            </div>
        @endcan

        <!-- Aksi Pengajuan Refund -->
        @if($transaction->status->canBeDisputed())
            <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-5 space-y-3">
                <h3 class="font-bold text-slate-100 text-sm">Bantuan & Pengajuan Refund</h3>
                <p class="text-xs text-slate-400">Jika ada kendala dengan transaksi ini, Anda dapat mengajukan refund/pembatalan kepada Admin REKBERLY.</p>
                <a href="{{ route('disputes.create', $transaction) }}" class="block w-full text-center px-4 py-2 rounded-xl border border-rose-500/40 text-rose-300 text-xs font-semibold hover:bg-rose-500/15 transition">
                    Ajukan Refund
                </a>
            </div>
        @endif

        <!-- Riwayat Pembayaran -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h3 class="font-bold text-slate-900 text-sm">Riwayat Pembayaran</h3>
            @forelse($transaction->payments as $payment)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <div class="flex justify-between font-semibold">
                        <span>{{ $payment->payment_reference }}</span>
                        <span>{{ $payment->status->label() }}</span>
                    </div>
                    <p class="text-slate-600">{{ $payment->formattedAmount() }} ({{ $payment->gateway }})</p>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada percobaan pembayaran.</p>
            @endforelse
        </div>

        <!-- Riwayat Pencairan Dana -->
        @if($transaction->payouts->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="font-bold text-slate-900 text-sm">Status Pencairan Dana</h3>
                @foreach($transaction->payouts as $payout)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-900">{{ $payout->formattedAmount() }}</span>
                            <x-status-badge :status="$payout->status" />
                        </div>
                        @if($payout->bankAccount)
                            <p class="text-slate-600">{{ $payout->bankAccount->bank_name }} — {{ $payout->bankAccount->account_number }}</p>
                        @endif
                        @if($payout->reference)
                            <p class="font-mono text-slate-500">Ref: {{ $payout->reference }}</p>
                        @endif
                        @if($payout->proof_path && $payout->recipient_id === auth()->id())
                            <a href="{{ route('seller.payouts.proof', $payout) }}" target="_blank" class="inline-block font-semibold text-blue-400 hover:underline">
                                Lihat Bukti Transfer
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Riwayat Status -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h3 class="font-bold text-slate-900 text-sm">Riwayat Status</h3>
            <div class="space-y-3">
                @foreach($transaction->statusHistories as $history)
                    <div class="border-l-2 border-blue-500 pl-3 text-xs">
                        <p class="font-semibold text-slate-900">{{ $history->to_status }}</p>
                        @if($history->reason)
                            <p class="text-slate-600 mt-0.5">{{ $history->reason }}</p>
                        @endif
                        <p class="text-slate-400 mt-0.5">{{ $history->created_at->format('d M Y H:i') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
