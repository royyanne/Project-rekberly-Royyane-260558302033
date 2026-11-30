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
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-mono text-xs font-semibold text-slate-400">{{ $transaction->code }}</p>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                            &#10003; Garansi 100% Uang Kembali
                        </span>
                    </div>
                    <h2 class="text-xl font-bold text-slate-100 mt-1">{{ $transaction->title }}</h2>
                    @php $sellerTrust = $transaction->seller->sellerTrustSummary(); @endphp
                    <div class="flex flex-wrap items-center gap-2 mt-1">
                        <p class="text-sm text-slate-400">Penjual: <span class="font-semibold text-slate-200">{{ $transaction->seller->name }}</span></p>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                            &#9733; {{ $sellerTrust['average_rating'] !== null ? number_format($sellerTrust['average_rating'], 1) : 'Baru' }} ({{ $sellerTrust['completed_count'] }} Transaksi Selesai)
                        </span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <x-status-badge :status="$transaction->status" />
                    <a href="{{ route('transactions.receipt', $transaction) }}" target="_blank" class="px-3 py-1.5 rounded-xl border border-slate-700 bg-slate-800/80 text-slate-200 text-xs font-semibold hover:bg-slate-700 transition">
                        Cetak / Simpan Bukti Transaksi
                    </a>
                </div>
            </div>

            <p class="text-sm text-slate-600 whitespace-pre-line">{{ $transaction->description }}</p>

            @if($transaction->terms)
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <p class="text-xs font-semibold text-slate-500 uppercase">Ketentuan Transaksi</p>
                    <p class="text-sm text-slate-700 mt-1 whitespace-pre-line">{{ $transaction->terms }}</p>
                </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100 text-sm">
                <div>
                    <p class="text-xs text-slate-500">Total Pembayaran</p>
                    <p class="font-bold text-slate-900">{{ $transaction->formattedTotalAmount() }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Batas Pembayaran</p>
                    <p class="font-medium">{{ $transaction->payment_deadline->format('d M Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500">Dibayar Pada</p>
                    <p class="font-medium">{{ $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i') : '-' }}</p>
                </div>
            </div>
        </div>

        <x-shipping-address-card :address="$transaction->shipping_address" />

        @can('respondInvitation', $transaction)
            <div class="bg-amber-500/15 border border-amber-500/30 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1.5">
                    <p class="font-bold text-amber-300 text-sm">Menunggu Persetujuan Anda</p>
                    <p class="text-xs text-amber-200/80">Silakan tinjau undangan sebelum {{ $transaction->approval_deadline->format('d M Y H:i') }}.</p>
                    <x-deadline-countdown :deadline="$transaction->approval_deadline" label="Sisa Waktu Persetujuan" />
                </div>
                <a href="{{ $transaction->invitationUrl() }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 shrink-0">Buka Halaman Persetujuan</a>
            </div>
        @endcan

        @can('pay', $transaction)
            <div class="bg-blue-500/15 border border-blue-500/30 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1.5">
                    <p class="font-bold text-blue-300 text-sm">Menunggu Pembayaran</p>
                    <p class="text-xs text-blue-200/80">Total yang harus dibayar: <strong class="text-blue-200">{{ $transaction->formattedTotalAmount() }}</strong></p>
                    <x-deadline-countdown :deadline="$transaction->payment_deadline" label="Sisa Waktu Bayar" />
                </div>
                <a href="{{ route('buyer.transactions.pay', $transaction) }}" class="px-4 py-2.5 rounded-xl bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700 shrink-0">
                    Lanjut ke Pembayaran
                </a>
            </div>
        @endcan

        @if($transaction->shipment)
            <div class="rounded-2xl border border-cyan-500/30 bg-gradient-to-br from-cyan-950/50 via-slate-900/90 to-emerald-950/40 p-6 space-y-4 shadow-lg shadow-black/20">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-cyan-400">Status Pengiriman</span>
                        <h3 class="font-bold text-slate-100">Informasi Pengiriman</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            x-data="{ copied: false }"
                            @click="navigator.clipboard?.writeText(@js($transaction->shipment->tracking_number)); copied = true; setTimeout(() => copied = false, 1800)"
                            class="px-3 py-1.5 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 text-xs font-bold hover:bg-cyan-500/25 transition"
                        >
                            <span x-text="copied ? 'Tersalin!' : 'Salin Resi'">Salin Resi</span>
                        </button>
                        <a
                            href="https://www.google.com/search?q={{ urlencode('cek resi '.$transaction->shipment->courier_name.' '.$transaction->shipment->tracking_number) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition"
                        >
                            Lacak Paket
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm pt-2 border-t border-cyan-500/20">
                    <div>
                        <p class="text-xs text-slate-400">Kurir</p>
                        <p class="font-semibold text-slate-100">{{ $transaction->shipment->courier_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Nomor Resi</p>
                        <p class="font-mono font-bold text-cyan-300">{{ $transaction->shipment->tracking_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Tanggal Kirim</p>
                        <p class="font-medium text-slate-200">{{ $transaction->shipment->shipped_date->format('d M Y') }}</p>
                    </div>
                </div>
                @if($transaction->shipment->proof_path)
                    <div class="pt-2 border-t border-cyan-500/20">
                        <a href="{{ route('transactions.shipment.proof', $transaction) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-slate-800 border border-slate-700 text-cyan-300 text-xs font-semibold hover:bg-slate-700 transition">
                            Lihat Foto Bukti Packing / Resi
                        </a>
                    </div>
                @endif
            </div>
        @endif

        @can('confirmReceipt', $transaction)
            <div class="bg-emerald-500/15 border border-emerald-500/30 rounded-2xl p-6 space-y-3">
                <h3 class="font-bold text-emerald-300">Konfirmasi Penerimaan Barang</h3>
                <p class="text-sm text-emerald-200/80">Pastikan barang sudah Anda terima dan sesuai dengan deskripsi sebelum menekan tombol konfirmasi.</p>
                <button type="button" onclick="document.getElementById('confirm-receipt-modal').classList.remove('hidden')" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 active:scale-95 transition">
                    Konfirmasi Barang Diterima
                </button>
            </div>

            <!-- Modal Konfirmasi Tegas -->
            <div id="confirm-receipt-modal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="animate-modal-zoom bg-slate-900 rounded-2xl border border-slate-800 max-w-md w-full p-6 space-y-4 shadow-2xl">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-slate-100">Konfirmasi Barang Diterima?</h3>
                        <button type="button" onclick="document.getElementById('confirm-receipt-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-200 text-lg">&times;</button>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Dengan mengonfirmasi, Anda menyatakan barang/jasa untuk transaksi <strong class="font-mono text-slate-200">{{ $transaction->code }}</strong> telah diterima sesuai ketentuan dan dana dapat diteruskan ke Penjual. Tindakan ini tidak dapat dibatalkan.
                    </p>
                    <form method="POST" action="{{ route('buyer.transactions.confirm', $transaction) }}" class="space-y-3">
                        @csrf
                        <input name="notes" type="text" placeholder="Catatan penerimaan (opsional)" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm">
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" onclick="document.getElementById('confirm-receipt-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:bg-slate-800">Cek Ulang</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">Ya, Barang Sudah Sesuai</button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan

        @if($transaction->status->value === 'COMPLETED')
            <div class="bg-slate-900/90 rounded-2xl border border-amber-500/30 shadow-lg shadow-black/20 p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-slate-100">Rating & Ulasan Penjual</h3>
                    <span class="text-xs font-semibold text-amber-400">Trust Score</span>
                </div>

                @if($transaction->review)
                    <div class="p-4 rounded-xl bg-amber-500/10 border border-amber-500/30 space-y-2">
                        <div class="flex items-center gap-1 text-amber-400 text-base">
                            @for($i = 1; $i <= 5; $i++)
                                <span>{{ $i <= $transaction->review->rating ? '★' : '☆' }}</span>
                            @endfor
                            <span class="ml-2 text-xs font-bold text-slate-200">{{ $transaction->review->rating }}/5</span>
                        </div>
                        @if($transaction->review->comment)
                            <p class="text-sm text-slate-200">{{ $transaction->review->comment }}</p>
                        @endif
                        <p class="text-[11px] text-slate-400">Diulas pada {{ $transaction->review->created_at->format('d M Y H:i') }}</p>
                    </div>
                @else
                    <form method="POST" action="{{ route('buyer.transactions.reviews.store', $transaction) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="rating" class="block text-xs font-semibold text-slate-300 mb-1.5">Beri Bintang (1–5)</label>
                            <select id="rating" name="rating" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
                                <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5 - Sangat Puas)</option>
                                <option value="4">&#9733;&#9733;&#9733;&#9733; (4 - Puas)</option>
                                <option value="3">&#9733;&#9733;&#9733; (3 - Cukup)</option>
                                <option value="2">&#9733;&#9733; (2 - Kurang)</option>
                                <option value="1">&#9733; (1 - Buruk)</option>
                            </select>
                        </div>
                        <div>
                            <label for="comment" class="block text-xs font-semibold text-slate-300 mb-1">Ulasan Singkat (Opsional)</label>
                            <textarea id="comment" name="comment" rows="2" placeholder="Bagikan pengalaman transaksi Anda dengan penjual ini..." class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm"></textarea>
                        </div>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400 active:scale-95 transition">
                            Kirim Ulasan Penjual
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <!-- Pesan Transaksi -->
        <x-transaction-chat :transaction="$transaction" accent="blue" placeholder="Tulis pesan untuk penjual..." />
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
                <div class="flex flex-col gap-2">
                    <a href="{{ route('disputes.show', $openDispute) }}" class="block w-full text-center px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold hover:bg-slate-700 transition">
                        Buka Ruang Diskusi Refund
                    </a>
                    @can('cancelByBuyer', $openDispute)
                        <div x-data="{ confirmCancel: false }">
                            <button
                                type="button"
                                @click="confirmCancel = true"
                                class="w-full px-4 py-2 rounded-xl border border-amber-500/40 bg-amber-500/15 text-amber-300 text-xs font-bold hover:bg-amber-500/25 transition"
                            >
                                Batalkan Pengajuan Refund
                            </button>
                            <div x-show="confirmCancel" x-cloak class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="bg-slate-900 rounded-2xl border border-slate-800 max-w-md w-full p-6 space-y-4 shadow-2xl">
                                    <h4 class="text-base font-extrabold text-slate-100">Batalkan Pengajuan Refund?</h4>
                                    <p class="text-xs text-slate-400 leading-relaxed">
                                        Pengajuan refund akan ditutup dan transaksi <strong class="font-mono text-slate-200">{{ $transaction->code }}</strong> akan dikembalikan ke status aktif sebelumnya.
                                    </p>
                                    <div class="flex justify-end gap-2 pt-1">
                                        <button type="button" @click="confirmCancel = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:bg-slate-800">Batal</button>
                                        <form method="POST" action="{{ route('buyer.disputes.cancel', $openDispute) }}">
                                            @csrf
                                            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400">
                                                Ya, Batalkan Pengajuan
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endcan
                </div>
            </div>
        @endif

        @if($transaction->status->canBeDisputed())
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="font-bold text-slate-900 text-sm">Kendala Transaksi?</h3>
                <p class="text-xs text-slate-600">Jika barang tidak dikirim, rusak, atau tidak sesuai, ajukan refund agar ditinjau Admin.</p>
                <a href="{{ route('disputes.create', $transaction) }}" class="block w-full text-center px-4 py-2 rounded-xl border border-rose-500/40 text-rose-300 text-xs font-semibold hover:bg-rose-500/15 transition">
                    Ajukan Refund
                </a>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
            <h3 class="font-bold text-slate-900 text-sm">Riwayat Pembayaran</h3>
            @forelse($transaction->payments as $payment)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                    <div class="flex justify-between font-semibold">
                        <span>{{ $payment->payment_reference }}</span>
                        <span>{{ $payment->status->label() }}</span>
                    </div>
                    <p class="text-slate-600">{{ $payment->formattedAmount() }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-500">Belum ada percobaan pembayaran.</p>
            @endforelse
        </div>

        @if($transaction->payouts->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="font-bold text-slate-900 text-sm">Status Pencairan / Refund</h3>
                @foreach($transaction->payouts as $payout)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-900">{{ $payout->formattedAmount() }}</span>
                            <x-status-badge :status="$payout->status" />
                        </div>
                        <p class="text-slate-500">{{ $payout->type->label() }}</p>
                        @if($payout->reference)
                            <p class="font-mono text-slate-500">Ref: {{ $payout->reference }}</p>
                        @endif
                        @if($payout->proof_path && $payout->recipient_id === auth()->id())
                            <a href="{{ route('buyer.payouts.proof', $payout) }}" target="_blank" class="inline-block font-semibold text-blue-600 hover:underline">
                                Lihat Bukti Transfer
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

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
