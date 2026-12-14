@extends('layouts.app')

@section('title', "Ruang Transaksi {$transaction->code} — REKBERLY")
@section('header', "Ruang Transaksi {$transaction->code}")

@section('content')
@php
    $sellerTrust = $transaction->seller->sellerTrustSummary();
    $openDispute = $transaction->disputes->first(fn ($d) => ! $d->status->isResolved());
    $statusValue = $transaction->status->value;
    $isEscrowHeld = in_array($statusValue, ['PAID', 'PROCESSING', 'SHIPPED', 'DISPUTED', 'REFUND_PENDING'], true);
@endphp

<!-- 0. Authoritative Connection & Sync Guard -->
<x-transaction-sync-guard :transaction="$transaction" />

<!-- 1. Top Status Stepper Bar (4 Tahap Horizontal) -->
<x-transaction-stepper :transaction="$transaction" />

<!-- 2. Layout Utama 2 Kolom (7 Kolom Kiri / 5 Kolom Kanan) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    <!-- Kolom Kiri (7 Kolom): Ruang Obrolan & Bukti Transaksi + Pengiriman + Ulasan -->
    <div class="lg:col-span-7 space-y-6">
        <x-transaction-chat
            :transaction="$transaction"
            accent="blue"
            placeholder="Tulis pesan atau kirim screenshot bukti ke penjual..."
        />

        @if($transaction->shipment)
            <div class="rounded-2xl border border-cyan-500/30 bg-[#111827]/80 backdrop-blur-md p-6 space-y-4 shadow-xl shadow-black/30">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#06B6D4]">Serah Terima &amp; Pengiriman</span>
                        <h3 class="font-bold text-white mt-0.5">Informasi Pengiriman</h3>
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
                            class="px-3.5 py-1.5 rounded-xl bg-[#10B981] text-slate-950 text-xs font-bold hover:brightness-110 transition"
                        >
                            Lacak Paket
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm pt-3 border-t border-slate-800/80">
                    <div>
                        <p class="text-xs text-slate-400">Kurir / Media</p>
                        <p class="font-semibold text-slate-100">{{ $transaction->shipment->courier_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Nomor Resi / Ref</p>
                        <p class="font-mono font-bold text-[#06B6D4]">{{ $transaction->shipment->tracking_number }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400">Tanggal Kirim</p>
                        <p class="font-medium text-slate-200">{{ $transaction->shipment->shipped_date->format('d M Y') }}</p>
                    </div>
                </div>
                @if($transaction->shipment->notes)
                    <p class="text-xs text-slate-300 bg-[#090D16]/70 border border-slate-800 rounded-xl p-3">Catatan: {{ $transaction->shipment->notes }}</p>
                @endif
                @if($transaction->shipment->proof_path)
                    <div class="pt-1">
                        <a href="{{ route('transactions.shipment.proof', $transaction) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-cyan-300 text-xs font-semibold hover:bg-slate-700 transition">
                            Lihat Foto Bukti Serah Terima / Resi
                        </a>
                    </div>
                @endif
            </div>
        @endif

        @if($statusValue === 'COMPLETED')
            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-amber-500/30 shadow-xl shadow-black/30 p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-white">Rating &amp; Ulasan Penjual</h3>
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
                            <select id="rating" name="rating" required class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3.5 py-2.5 text-sm">
                                <option value="5">&#9733;&#9733;&#9733;&#9733;&#9733; (5 - Sangat Puas)</option>
                                <option value="4">&#9733;&#9733;&#9733;&#9733; (4 - Puas)</option>
                                <option value="3">&#9733;&#9733;&#9733; (3 - Cukup)</option>
                                <option value="2">&#9733;&#9733; (2 - Kurang)</option>
                                <option value="1">&#9733; (1 - Buruk)</option>
                            </select>
                        </div>
                        <div>
                            <label for="comment" class="block text-xs font-semibold text-slate-300 mb-1">Ulasan Singkat (Opsional)</label>
                            <textarea id="comment" name="comment" rows="2" placeholder="Bagikan pengalaman transaksi Anda dengan penjual ini..." class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3.5 py-2 text-sm"></textarea>
                        </div>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400 active:scale-95 transition">
                            Kirim Ulasan Penjual
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-slate-800/80 p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Riwayat Pembayaran</h3>
                @forelse($transaction->payments as $payment)
                    <div class="p-3 rounded-xl bg-[#090D16]/75 border border-slate-800 text-xs space-y-1">
                        <div class="flex justify-between font-semibold text-slate-200 gap-2">
                            <span class="font-mono truncate">{{ $payment->payment_reference }}</span>
                            <span class="text-cyan-300 shrink-0">{{ $payment->status->label() }}</span>
                        </div>
                        <p class="text-slate-400">{{ $payment->formattedAmount() }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada percobaan pembayaran.</p>
                @endforelse
            </div>

            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-slate-800/80 p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Riwayat Status</h3>
                <div class="space-y-2.5 max-h-48 overflow-y-auto pr-1">
                    @foreach($transaction->statusHistories as $history)
                        <div class="border-l-2 border-[#06B6D4] pl-3 text-xs">
                            <p class="font-semibold text-slate-200">{{ $history->to_status }}</p>
                            @if($history->reason)
                                <p class="text-slate-400 mt-0.5">{{ $history->reason }}</p>
                            @endif
                            <p class="text-slate-500 mt-0.5">{{ $history->created_at->format('d M Y H:i') }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan (5 Kolom): Panel Kontrol & Rincian Escrow -->
    <div class="lg:col-span-5 space-y-6">

        <!-- Kartu Status Dana -->
        @if($isEscrowHeld)
            <div class="hud-card hud-card-emerald hud-scanline-card animate-hud-boot p-6 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/45 text-[11px] font-extrabold text-[#10B981] tracking-wider uppercase">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-[#10B981]"></span>
                        </span>
                        DANA DITAHAN AMAN OLEH REKBERLY
                    </span>
                    <svg class="w-5 h-5 text-[#10B981] shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>
                <p class="text-3xl font-extrabold text-[#F8FAFC] tabular-nums">{{ $transaction->formattedAmount() }}</p>
                <p class="text-xs text-[#94A3B8]">
                    Total dibayar: <strong class="text-[#F8FAFC]">{{ $transaction->formattedTotalAmount() }}</strong> &bull; Garansi 100% uang kembali bila penjual wanprestasi.
                </p>
            </div>
        @else
            <div class="hud-card animate-hud-boot p-6 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-[#00F0FF]">Status Dana Escrow</span>
                    <x-status-badge :status="$transaction->status" />
                </div>
                <p class="text-2xl font-extrabold text-[#F8FAFC] tabular-nums">{{ $transaction->formattedTotalAmount() }}</p>
                <p class="text-xs text-[#94A3B8]">
                    @if($statusValue === 'COMPLETED')
                        Transaksi selesai &mdash; dana telah dilepas ke antrean pencairan Penjual.
                    @elseif($statusValue === 'REFUNDED')
                        Dana telah dikembalikan ke Pembeli.
                    @elseif($statusValue === 'WAITING_PAYMENT')
                        Menunggu pembayaran masuk ke rekening bersama REKBERLY.
                    @else
                        Nominal kesepakatan transaksi ({{ $transaction->formattedAmount() }}).
                    @endif
                </p>
            </div>
        @endif

        <!-- Panel Tombol Aksi Kontekstual Pembeli -->
        @can('respondInvitation', $transaction)
            <div class="bg-amber-500/15 border border-amber-500/30 rounded-2xl p-5 space-y-3">
                <p class="font-bold text-amber-300 text-sm">Menunggu Persetujuan Anda</p>
                <p class="text-xs text-amber-200/80">Silakan tinjau undangan sebelum {{ $transaction->approval_deadline->format('d M Y H:i') }}.</p>
                <x-deadline-countdown :deadline="$transaction->approval_deadline" label="Sisa Waktu Persetujuan" />
                <a href="{{ $transaction->invitationUrl() }}" class="block w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-xs font-bold hover:brightness-110 transition">
                    Buka Halaman Persetujuan
                </a>
            </div>
        @endcan

        @can('pay', $transaction)
            <div class="bg-[#111827]/90 border border-[#06B6D4]/40 rounded-2xl p-5 space-y-4 shadow-[0_0_24px_-8px_rgba(6,182,212,0.45)]">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#06B6D4]">Menunggu Pembayaran QRIS</p>
                        <p class="text-lg font-extrabold text-white tabular-nums mt-0.5">{{ $transaction->formattedTotalAmount() }}</p>
                    </div>
                    @if($qrisImageUrl)
                        <div class="qris-qr-frame w-14 h-14 rounded-xl bg-white p-1 shrink-0 border border-cyan-400">
                            <img src="{{ $qrisImageUrl }}" alt="QRIS Merchant" class="w-full h-full object-contain">
                        </div>
                    @endif
                </div>
                <x-deadline-countdown :deadline="$transaction->payment_deadline" label="Sisa Waktu Bayar" />
                <a href="{{ route('buyer.transactions.pay', $transaction) }}" class="block w-full text-center px-4 py-3 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-xs font-bold hover:brightness-110 shadow-[0_0_20px_-4px_rgba(6,182,212,0.6)] transition">
                    Lanjut ke Pembayaran QRIS
                </a>
            </div>
        @endcan

        @if(in_array($statusValue, ['PAID', 'PROCESSING'], true))
            <div class="hud-card animate-hud-boot p-5 space-y-2 border border-cyan-500/30">
                <h3 class="font-bold text-cyan-300 text-sm">Menunggu Penyerahan / Pengiriman Penjual</h3>
                <p class="text-xs text-[#94A3B8] leading-relaxed">
                    Dana Anda aman ditahan oleh REKBERLY. Tombol <strong class="text-[#10B981]">Konfirmasi Pesanan Sesuai &amp; Cairkan Dana</strong> akan otomatis muncul di sini setelah Penjual mengisi detail pengiriman dan menekan <em>Tandai Pesanan Sudah Dikirim</em>.
                </p>
            </div>
        @endif

        @can('confirmReceipt', $transaction)
            <div class="hud-card hud-card-emerald animate-hud-boot p-5 space-y-3">
                <h3 class="font-bold text-[#10B981] text-sm">Aksi Konfirmasi Penerimaan</h3>
                <p class="text-xs text-[#94A3B8] leading-relaxed">Pastikan akun/produk sudah Anda cek dan sesuai deskripsi sebelum mencairkan dana ke Penjual.</p>
                <button type="button" onclick="document.getElementById('confirm-receipt-modal').classList.remove('hidden')"
                        class="hud-btn w-full px-5 py-3.5 rounded-xl bg-gradient-to-r from-[#10B981] to-emerald-500 text-slate-950 text-sm font-extrabold hover:brightness-110 shadow-[0_0_24px_-4px_rgba(16,185,129,0.65)] active:scale-95 transition">
                    Konfirmasi Pesanan Sesuai &amp; Cairkan Dana
                </button>
            </div>

            <div id="confirm-receipt-modal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="hud-card hud-card-emerald hud-modal-panel max-w-md w-full p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-[#F8FAFC]">Konfirmasi Barang Diterima?</h3>
                        <button type="button" onclick="document.getElementById('confirm-receipt-modal').classList.add('hidden')" class="text-[#94A3B8] hover:text-[#00F0FF] text-lg">&times;</button>
                    </div>
                    <p class="text-xs text-[#94A3B8] leading-relaxed">
                        Dengan mengonfirmasi, Anda menyatakan barang/jasa untuk transaksi <strong class="font-mono text-[#00F0FF]">{{ $transaction->code }}</strong> telah diterima sesuai ketentuan dan dana dapat diteruskan ke Penjual. Tindakan ini tidak dapat dibatalkan.
                    </p>
                    <form method="POST" action="{{ route('buyer.transactions.confirm', $transaction) }}" class="space-y-3">
                        @csrf
                        <input name="notes" type="text" placeholder="Catatan penerimaan (opsional)" class="w-full rounded-xl px-3.5 py-2 text-sm">
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" onclick="document.getElementById('confirm-receipt-modal').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-cyan-500/30 text-xs font-semibold text-[#94A3B8] hover:text-[#F8FAFC]">Cek Ulang</button>
                            <button type="submit" class="hud-btn px-4 py-2 rounded-xl bg-[#10B981] text-slate-950 text-xs font-extrabold hover:brightness-110">Ya, Barang Sudah Sesuai</button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan

        @if($transaction->status->canBeDisputed())
            <div class="hud-card hud-card-rose animate-hud-boot p-5 space-y-3">
                <h3 class="font-bold text-[#F43F5E] text-sm">Ada Kendala Transaksi?</h3>
                <p class="text-xs text-[#94A3B8]">Jika barang/akun tidak dikirim atau tidak sesuai deskripsi, buka komplain resmi agar dana ditahan dan ditinjau Admin.</p>
                <a href="{{ route('disputes.create', $transaction) }}" class="hud-action-btn block w-full text-center px-4 py-2.5 rounded-xl border border-[#F43F5E]/60 text-rose-300 text-xs font-bold hover:bg-[#F43F5E]/15 transition">
                    Ajukan Komplain / Sengketa
                </a>
            </div>
        @endif

        @if($openDispute)
            <div class="hud-card hud-card-rose animate-hud-boot p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-[#F43F5E] text-sm">Pengajuan Refund / Sengketa Aktif</h3>
                    <x-status-badge :status="$openDispute->status" />
                </div>
                <p class="text-xs text-[#94A3B8]">Kategori: <strong class="text-[#F8FAFC]">{{ $openDispute->category }}</strong></p>
                <div class="flex flex-col gap-2">
                    <a href="{{ route('disputes.show', $openDispute) }}" class="hud-action-btn block w-full text-center px-4 py-2 rounded-xl bg-[#080E1A] border border-cyan-500/30 text-[#F8FAFC] text-xs font-semibold transition">
                        Buka Ruang Diskusi Refund
                    </a>
                    @can('cancelByBuyer', $openDispute)
                        <div x-data="{ confirmCancel: false }">
                            <button
                                type="button"
                                @click="confirmCancel = true"
                                class="hud-btn w-full px-4 py-2 rounded-xl border border-[#F59E0B]/40 bg-[#F59E0B]/15 text-amber-300 text-xs font-bold hover:bg-[#F59E0B]/25 transition"
                            >
                                Batalkan Pengajuan Refund
                            </button>
                            <div x-show="confirmCancel" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="hud-card hud-card-amber hud-modal-panel max-w-md w-full p-6 space-y-4">
                                    <h4 class="text-base font-extrabold text-[#F8FAFC]">Batalkan Pengajuan Refund?</h4>
                                    <p class="text-xs text-[#94A3B8] leading-relaxed">
                                        Pengajuan refund akan ditutup dan transaksi <strong class="font-mono text-[#00F0FF]">{{ $transaction->code }}</strong> akan dikembalikan ke status aktif sebelumnya.
                                    </p>
                                    <div class="flex justify-end gap-2 pt-1">
                                        <button type="button" @click="confirmCancel = false" class="px-4 py-2 rounded-xl border border-cyan-500/30 text-xs font-semibold text-[#94A3B8] hover:text-[#F8FAFC]">Batal</button>
                                        <form method="POST" action="{{ route('buyer.disputes.cancel', $openDispute) }}">
                                            @csrf
                                            <button type="submit" class="hud-btn px-4 py-2 rounded-xl bg-[#F59E0B] text-slate-950 text-xs font-extrabold hover:brightness-110">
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

        <!-- Kartu Rincian Kesepakatan -->
        <div class="hud-card animate-hud-boot p-5 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-3 border-b border-slate-800/80">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#06B6D4]">Rincian Kesepakatan</span>
                    <h2 class="text-lg font-extrabold text-white mt-0.5">{{ $transaction->title }}</h2>
                    <div class="flex flex-wrap items-center gap-2 mt-1.5">
                        <span class="text-xs text-slate-400">Penjual: <strong class="text-slate-200">{{ $transaction->seller->name }}</strong></span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-300 border border-amber-500/30">
                            &#9733; {{ $sellerTrust['average_rating'] !== null ? number_format($sellerTrust['average_rating'], 1) : 'Baru' }} ({{ $sellerTrust['completed_count'] }} Transaksi Selesai)
                        </span>
                    </div>
                </div>
                <a href="{{ route('transactions.receipt', $transaction) }}" target="_blank" class="px-3 py-1.5 rounded-xl border border-slate-700 bg-slate-900 text-slate-200 text-xs font-semibold hover:bg-slate-800 transition">
                    Cetak / Simpan Bukti Transaksi
                </a>
            </div>

            <div class="text-xs text-slate-300 whitespace-pre-line leading-relaxed">{{ $transaction->description }}</div>

            @if($transaction->terms)
                <div class="p-3.5 rounded-xl bg-[#090D16]/75 border border-slate-800">
                    <p class="text-[11px] font-bold text-cyan-400 uppercase tracking-wider">Ketentuan Kesepakatan</p>
                    <p class="text-xs text-slate-300 mt-1 whitespace-pre-line">{{ $transaction->terms }}</p>
                </div>
            @endif

            @php
                $buyerFeeShare = $transaction->buyerFeeShare();
                $sellerFeeShare = $transaction->sellerFeeShare();
            @endphp
            <div class="p-3.5 rounded-xl bg-[#090D16]/75 border border-slate-800 space-y-2 text-xs">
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
                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-400">
                        <span>Biaya Platform Ditanggung Penjual</span>
                        <span class="tabular-nums">Rp {{ number_format($sellerFeeShare, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800">
                    <span class="text-slate-300 font-semibold">Total Tagihan Pembeli</span>
                    <span class="font-bold text-cyan-300 tabular-nums">{{ $transaction->formattedTotalAmount() }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="text-slate-400">Estimasi Dana Bersih Penjual</span>
                    <span class="font-semibold text-emerald-300 tabular-nums">{{ $transaction->formattedSellerNetAmount() }}</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-800/80 text-xs">
                <div>
                    <p class="text-slate-400">Dibuat</p>
                    <p class="font-semibold text-slate-200">{{ $transaction->created_at->format('d M Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Batas Pembayaran</p>
                    <p class="font-semibold text-slate-200">{{ $transaction->payment_deadline->format('d M Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Dibayar Pada</p>
                    <p class="font-semibold text-slate-200">{{ $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i') : '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Total Tagihan</p>
                    <p class="font-bold text-cyan-300">{{ $transaction->formattedTotalAmount() }}</p>
                </div>
            </div>
        </div>

        <x-shipping-address-card :address="$transaction->shipping_address" />

        @if($transaction->payouts->isNotEmpty())
            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-slate-800/80 p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Status Pencairan / Refund</h3>
                @foreach($transaction->payouts as $payout)
                    <div class="p-3 rounded-xl bg-[#090D16]/75 border border-slate-800 text-xs space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-slate-100">{{ $payout->formattedAmount() }}</span>
                            <x-status-badge :status="$payout->status" />
                        </div>
                        <p class="text-slate-400">{{ $payout->type->label() }}</p>
                        @if($payout->reference)
                            <p class="font-mono text-slate-400">Ref: {{ $payout->reference }}</p>
                        @endif
                        @if($payout->proof_path && $payout->recipient_id === auth()->id())
                            <a href="{{ route('buyer.payouts.proof', $payout) }}" target="_blank" class="inline-block font-semibold text-[#06B6D4] hover:underline">
                                Lihat Bukti Transfer
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
