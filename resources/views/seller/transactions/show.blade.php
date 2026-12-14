@extends('layouts.app')

@section('title', "Ruang Transaksi {$transaction->code} — REKBERLY")
@section('header', "Ruang Transaksi {$transaction->code}")

@section('content')
@php
    $openDispute = $transaction->disputes->first(fn ($d) => ! $d->status->isResolved());
    $statusValue = $transaction->status->value;
    $isEscrowHeld = in_array($statusValue, ['PAID', 'PROCESSING', 'SHIPPED', 'DISPUTED', 'REFUND_PENDING'], true);
    $buyerFeeShare = $transaction->buyerFeeShare();
    $sellerFeeShare = $transaction->sellerFeeShare();
@endphp

<!-- 0. Authoritative Connection & Sync Guard -->
<x-transaction-sync-guard :transaction="$transaction" />

<!-- 1. Top Status Stepper Bar (4 Tahap Horizontal) -->
<x-transaction-stepper :transaction="$transaction" />

<!-- 2. Layout Utama 2 Kolom (7 Kolom Kiri / 5 Kolom Kanan) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    <!-- Kolom Kiri (7 Kolom): Ruang Obrolan & Bukti Transaksi + Link Undangan + Pengiriman -->
    <div class="lg:col-span-7 space-y-6">
        <x-transaction-chat
            :transaction="$transaction"
            accent="emerald"
            placeholder="Tulis pesan atau kirim data akun/bukti ke pembeli..."
        />

        <!-- Link Undangan -->
        <div class="bg-[#111827]/80 backdrop-blur-md border border-[#3B82F6]/35 rounded-2xl p-5 shadow-xl shadow-black/25">
            <p class="text-xs font-bold text-[#06B6D4] uppercase tracking-wider">Link Undangan Pembeli</p>
            <p class="text-xs text-slate-400 mt-0.5">Bagikan link unik ini hanya kepada pembeli yang dituju.</p>
            <div class="mt-3 flex flex-col sm:flex-row gap-2">
                <input id="invitation-link" type="text" readonly value="{{ $transaction->invitationUrl() }}" class="flex-1 rounded-xl border border-slate-700 bg-[#090D16] px-3 py-2 text-xs font-mono text-slate-200">
                <button type="button" onclick="copyInvitationLink(this)" class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-xs font-semibold hover:brightness-110 transition">
                    Salin Link
                </button>
                @if($statusValue === 'WAITING_BUYER')
                    @php
                        $rawBuyerPhone = preg_replace('/\D+/', '', (string) ($transaction->buyer_phone ?? ''));
                        $waBuyerPhone = str_starts_with($rawBuyerPhone, '0') ? '62'.substr($rawBuyerPhone, 1) : $rawBuyerPhone;
                        $waInviteText = urlencode("Halo {$transaction->buyer_name}, berikut undangan transaksi rekber REKBERLY ({$transaction->code}) untuk {$transaction->title} senilai {$transaction->formattedTotalAmount()}. Silakan tinjau & setujui melalui link berikut: {$transaction->invitationUrl()}");
                        $waInviteUrl = $waBuyerPhone !== '' ? "https://wa.me/{$waBuyerPhone}?text={$waInviteText}" : "https://wa.me/?text={$waInviteText}";
                    @endphp
                    <a href="{{ $waInviteUrl }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-[#10B981] text-slate-950 text-xs font-bold hover:brightness-110 text-center transition">
                        Kirim via WhatsApp
                    </a>
                @endif
            </div>
        </div>

        @if($transaction->shipment)
            <div x-data="{ editShipmentOpen: false }" class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-cyan-500/30 p-6 space-y-4 shadow-xl shadow-black/25">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-bold text-white text-sm">Bukti Serah Terima / Informasi Pengiriman</h3>
                    @can('updateShipment', $transaction)
                        <button type="button" @click="editShipmentOpen = true" class="px-3 py-1.5 rounded-xl border border-cyan-500/40 bg-cyan-500/15 text-cyan-300 text-xs font-semibold hover:bg-cyan-500/25 transition">
                            Perbarui Resi / Bukti
                        </button>
                    @endcan
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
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
                    <p class="text-xs text-slate-300 bg-[#090D16]/75 border border-slate-800 rounded-xl p-3">Catatan: {{ $transaction->shipment->notes }}</p>
                @endif
                @if($transaction->shipment->proof_path)
                    <a href="{{ route('transactions.shipment.proof', $transaction) }}" target="_blank" class="inline-block px-3.5 py-1.5 rounded-xl bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] text-xs font-semibold hover:bg-[#10B981]/25 transition">
                        Lihat Foto Bukti Serah Terima / Resi
                    </a>
                @endif

                @can('updateShipment', $transaction)
                    <div x-show="editShipmentOpen" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                        <div class="hud-card hud-modal-panel max-w-lg w-full p-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-base font-extrabold text-[#F8FAFC]">Perbarui Informasi Pengiriman</h4>
                                <button type="button" @click="editShipmentOpen = false" class="text-slate-400 hover:text-white text-lg" aria-label="Tutup modal">&times;</button>
                            </div>
                            <p class="text-xs text-slate-400">Perubahan resi atau bukti serah terima akan dicatat di riwayat transaksi dan diberitahukan kepada Pembeli.</p>
                            <form method="POST" action="{{ route('seller.transactions.shipment.update', $transaction) }}" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                @method('PUT')
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Jasa Pengiriman / Media</label>
                                        <input name="courier_name" type="text" value="{{ old('courier_name', $transaction->shipment->courier_name) }}" required class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Nomor Resi / Ref Serah Terima</label>
                                        <input name="tracking_number" type="text" value="{{ old('tracking_number', $transaction->shipment->tracking_number) }}" required class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Tanggal Kirim</label>
                                        <input name="shipped_date" type="date" value="{{ old('shipped_date', $transaction->shipment->shipped_date->format('Y-m-d')) }}" required class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-slate-300 mb-1">Catatan (Opsional)</label>
                                        <input name="notes" type="text" value="{{ old('notes', $transaction->shipment->notes) }}" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Ganti Bukti Serah Terima / Resi (Opsional, maks 2MB)</label>
                                    <input name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-200 px-3 py-2 text-xs">
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="editShipmentOpen = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:text-white">Batal</button>
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-xs font-extrabold hover:brightness-110">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endcan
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
                        <p class="text-slate-400">{{ $payment->formattedAmount() }} ({{ $payment->gateway }})</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada percobaan pembayaran.</p>
                @endforelse
            </div>

            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-slate-800/80 p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Riwayat Status</h3>
                <div class="space-y-2.5 max-h-48 overflow-y-auto pr-1">
                    @foreach($transaction->statusHistories as $history)
                        <div class="border-l-2 border-[#10B981] pl-3 text-xs">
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
                    Estimasi pencairan bersih penjual: <strong class="text-[#10B981]">{{ $transaction->formattedSellerNetAmount() }}</strong>. Dana aman hingga pembeli mengonfirmasi pesanan.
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
                    Estimasi dana bersih penjual: <strong class="text-[#F8FAFC]">{{ $transaction->formattedSellerNetAmount() }}</strong>
                </p>
            </div>
        @endif

        <!-- Panel Tombol Aksi Kontekstual Penjual: Konfirmasi Pesanan, Tolak Berbayar & Pengiriman -->
        @if(in_array($statusValue, ['PAID', 'PROCESSING'], true))
            <div x-data="{ processModalOpen: false, rejectModalOpen: false, deliveryMode: 'physical', courier: '', tracking: '' }" class="hud-card animate-hud-boot p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-white text-sm">Konfirmasi &amp; Penyerahan Pesanan</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            {{ $statusValue === 'PAID' ? 'Pembayaran pembeli telah terverifikasi. Konfirmasi proses pesanan atau langsung kirim barang/akun.' : 'Pesanan sedang diproses. Lengkapi info pengiriman/serah terima di bawah.' }}
                        </p>
                    </div>
                </div>

                @if($statusValue === 'PAID')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 p-3 rounded-xl bg-[#090D16]/75 border border-indigo-500/30">
                        <button type="button" @click="processModalOpen = true" class="px-3.5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-500 transition">
                            Konfirmasi &amp; Mulai Proses
                        </button>
                        <button type="button" @click="rejectModalOpen = true" class="px-3.5 py-2.5 rounded-xl border border-rose-500/40 bg-rose-500/10 text-rose-300 text-xs font-bold hover:bg-rose-500/20 transition">
                            Tolak Pesanan (Refund)
                        </button>
                    </div>
                @else
                    <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-[#090D16]/75 border border-sky-500/30">
                        <span class="text-xs font-semibold text-sky-300">Pesanan telah dikonfirmasi sedang diproses.</span>
                        <button type="button" @click="rejectModalOpen = true" class="px-3 py-1.5 rounded-lg border border-rose-500/40 bg-rose-500/10 text-rose-300 text-[11px] font-semibold hover:bg-rose-500/20 transition shrink-0">
                            Batalkan &amp; Refund
                        </button>
                    </div>
                @endif

                <!-- Mode Produk Fisik vs Digital -->
                <div class="space-y-2 pt-1 border-t border-slate-800/80">
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="deliveryMode = 'physical'" :class="deliveryMode === 'physical' ? 'border-cyan-400 bg-cyan-500/15 text-cyan-300' : 'border-slate-700 bg-[#090D16] text-slate-400'" class="px-3 py-2 rounded-xl border text-xs font-semibold transition">
                            Produk Fisik (Kurir)
                        </button>
                        <button type="button" @click="deliveryMode = 'digital'" :class="deliveryMode === 'digital' ? 'border-cyan-400 bg-cyan-500/15 text-cyan-300' : 'border-slate-700 bg-[#090D16] text-slate-400'" class="px-3 py-2 rounded-xl border text-xs font-semibold transition">
                            Produk Digital / Akun
                        </button>
                    </div>
                    <div x-show="deliveryMode === 'physical'" class="flex flex-wrap gap-1.5">
                        @foreach(['JNE', 'J&T Express', 'SiCepat', 'AnterAja', 'Pos Indonesia'] as $presetCourier)
                            <button type="button" @click="courier = '{{ $presetCourier }}'" class="px-2.5 py-1 rounded-lg bg-[#090D16] border border-slate-700/80 text-[11px] text-slate-300 hover:border-cyan-500/50 hover:text-white transition">{{ $presetCourier }}</button>
                        @endforeach
                    </div>
                    <div x-show="deliveryMode === 'digital'" x-cloak class="flex flex-wrap gap-1.5">
                        @foreach(['Chat REKBERLY', 'Email Pembeli', 'Google Drive', 'Transfer Akun Langsung'] as $presetMedia)
                            <button type="button" @click="courier = '{{ $presetMedia }}'; if (!tracking) tracking = 'DIGITAL-{{ $transaction->code }}'" class="px-2.5 py-1 rounded-lg bg-[#090D16] border border-slate-700/80 text-[11px] text-slate-300 hover:border-cyan-500/50 hover:text-white transition">{{ $presetMedia }}</button>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('seller.transactions.shipment.store', $transaction) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1" x-text="deliveryMode === 'digital' ? 'Media Serah Terima' : 'Jasa Pengiriman / Kurir'"></label>
                            <input name="courier_name" x-model="courier" type="text" required :placeholder="deliveryMode === 'digital' ? 'Chat REKBERLY / Email' : 'JNE / J&T / SiCepat'" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1" x-text="deliveryMode === 'digital' ? 'Kode / Referensi Serah Terima' : 'Nomor Resi Pengiriman'"></label>
                            <input name="tracking_number" x-model="tracking" type="text" required :placeholder="deliveryMode === 'digital' ? 'DIGITAL-{{ $transaction->code }}' : 'JP1234567890'" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Tanggal Kirim / Serah Terima</label>
                            <input name="shipped_date" type="date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1">Catatan (Opsional)</label>
                            <input name="notes" type="text" placeholder="Data akun / packing aman" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1">Unggah Bukti Serah Terima / Resi (JPG, PNG, WEBP, PDF maks 2MB)</label>
                        <input name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-200 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="w-full px-4 py-3 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-xs font-extrabold hover:brightness-110 shadow-[0_0_20px_-4px_rgba(59,130,246,0.6)] transition">
                        Konfirmasi &amp; Tandai Pesanan Sudah Dikirim
                    </button>
                </form>

                <!-- Modal Konfirmasi Terima & Proses Pesanan -->
                @if($statusValue === 'PAID')
                    <div x-show="processModalOpen" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                        <div class="hud-card hud-modal-panel max-w-md w-full p-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-base font-extrabold text-[#F8FAFC]">Konfirmasi Proses Pesanan</h4>
                                <button type="button" @click="processModalOpen = false" class="text-slate-400 hover:text-white text-lg" aria-label="Tutup modal">&times;</button>
                            </div>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                Dengan mengonfirmasi, Anda menyatakan siap memproses pesanan <strong class="font-mono text-cyan-300">{{ $transaction->code }}</strong>. Pembeli akan menerima notifikasi otomatis.
                            </p>
                            <form method="POST" action="{{ route('seller.transactions.process', $transaction) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Estimasi Tanggal Kirim (Opsional)</label>
                                    <input name="estimated_ship_date" type="date" min="{{ now()->format('Y-m-d') }}" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan untuk Pembeli (Opsional)</label>
                                    <textarea name="seller_notes" rows="2" placeholder="Contoh: Barang sedang dipacking dan akan dikirim sore ini..." class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs"></textarea>
                                </div>
                                <div class="flex justify-end gap-2 pt-2">
                                    <button type="button" @click="processModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:text-white">Batal</button>
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-extrabold hover:bg-indigo-500">Ya, Konfirmasi &amp; Proses</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- Modal Tolak Pesanan Berbayar (Auto Refund) -->
                <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                    <div class="hud-card hud-card-amber hud-modal-panel max-w-md w-full p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-base font-extrabold text-rose-300">Tolak Pesanan &amp; Refund Pembeli?</h4>
                            <button type="button" @click="rejectModalOpen = false" class="text-slate-400 hover:text-white text-lg" aria-label="Tutup modal">&times;</button>
                        </div>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Jika stok habis atau pesanan tidak dapat dipenuhi, transaksi <strong class="font-mono text-cyan-300">{{ $transaction->code }}</strong> akan dibatalkan dan dana pembeli sebesar <strong>{{ $transaction->formattedTotalAmount() }}</strong> otomatis masuk antrean pengembalian (refund).
                        </p>
                        <form method="POST" action="{{ route('seller.transactions.reject-paid', $transaction) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1">Alasan Penolakan / Pembatalan (Wajib)</label>
                                <textarea name="reason" rows="3" required minlength="5" placeholder="Jelaskan alasan pembatalan pesanan (minimal 5 karakter)..." class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs"></textarea>
                            </div>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:text-white">Kembali</button>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-extrabold hover:bg-rose-500">Ya, Tolak &amp; Refund Dana</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        @can('cancelBySeller', $transaction)
            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-slate-800/80 p-5 space-y-3">
                <h3 class="font-bold text-slate-100 text-sm">Batalkan Transaksi?</h3>
                <p class="text-xs text-slate-400">Anda dapat membatalkan transaksi ini selama pembeli belum melakukan pembayaran.</p>
                <form method="POST" action="{{ route('seller.transactions.cancel', $transaction) }}" class="space-y-2.5">
                    @csrf
                    <input name="reason" type="text" placeholder="Alasan pembatalan (opsional)" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                    <button type="submit" onclick="return confirm('Yakin ingin membatalkan transaksi ini?')" class="w-full px-4 py-2 rounded-xl border border-rose-500/40 text-rose-300 text-xs font-semibold hover:bg-rose-500/15 transition">
                        Batalkan Transaksi
                    </button>
                </form>
            </div>
        @endcan

        @if($transaction->status->canBeDisputed())
            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-rose-500/30 p-5 space-y-3">
                <h3 class="font-bold text-rose-300 text-sm">Bantuan &amp; Pengajuan Sengketa</h3>
                <p class="text-xs text-slate-400">Jika ada kendala pengiriman atau perselisihan dengan pembeli, ajukan peninjauan kepada Admin REKBERLY.</p>
                <a href="{{ route('disputes.create', $transaction) }}" class="block w-full text-center px-4 py-2.5 rounded-xl border border-rose-500/60 text-rose-300 text-xs font-bold hover:bg-rose-500/15 transition">
                    Ajukan Komplain / Sengketa
                </a>
            </div>
        @endif

        @if($openDispute)
            <div class="bg-[#111827]/90 rounded-2xl border border-rose-500/40 p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-rose-300 text-sm">Pengajuan Refund / Sengketa Aktif</h3>
                    <x-status-badge :status="$openDispute->status" />
                </div>
                <p class="text-xs text-slate-400">Kategori: <strong class="text-slate-200">{{ $openDispute->category }}</strong></p>
                <a href="{{ route('disputes.show', $openDispute) }}" class="block w-full text-center px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold hover:bg-slate-700 transition">
                    Buka Ruang Diskusi Refund
                </a>
            </div>
        @endif

        <!-- Kartu Rincian Kesepakatan -->
        <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-slate-800/80 p-5 space-y-4 shadow-xl shadow-black/30">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-3 border-b border-slate-800/80">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#06B6D4]">Rincian Kesepakatan</span>
                    <h2 class="text-lg font-extrabold text-white mt-0.5">{{ $transaction->title }}</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('seller.transactions.create', ['title' => $transaction->title, 'description' => $transaction->description, 'amount' => (int) round((float) $transaction->amount), 'fee_bearer' => $transaction->resolvedFeeBearer()]) }}" class="px-3 py-1.5 rounded-xl border border-emerald-500/40 bg-emerald-500/15 text-emerald-300 text-xs font-semibold hover:bg-emerald-500/25 transition">
                        Buat Ulang
                    </a>
                    <a href="{{ route('transactions.receipt', $transaction) }}" target="_blank" class="px-3 py-1.5 rounded-xl border border-slate-700 bg-slate-900 text-slate-200 text-xs font-semibold hover:bg-slate-800 transition">
                        Cetak / Simpan Bukti Transaksi
                    </a>
                </div>
            </div>

            <div class="text-xs text-slate-300 whitespace-pre-line leading-relaxed">{{ $transaction->description }}</div>

            @if($transaction->terms)
                <div class="p-3.5 rounded-xl bg-[#090D16]/75 border border-slate-800">
                    <p class="text-[11px] font-bold text-cyan-400 uppercase tracking-wider">Ketentuan Kesepakatan</p>
                    <p class="text-xs text-slate-300 mt-1 whitespace-pre-line">{{ $transaction->terms }}</p>
                </div>
            @endif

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
                    <span class="text-slate-400">Total Biaya Platform</span>
                    <span class="font-semibold text-slate-200 tabular-nums">{{ $transaction->formattedFeeAmount() }}</span>
                </div>
                @if((float) $transaction->fee_amount > 0)
                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-400">
                        <span>Rincian Beban Biaya (Pembeli / Penjual)</span>
                        <span class="tabular-nums">Rp {{ number_format($buyerFeeShare, 0, ',', '.') }} / Rp {{ number_format($sellerFeeShare, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800">
                    <span class="text-slate-300 font-semibold">Total Tagihan Pembeli</span>
                    <span class="font-bold text-cyan-300 tabular-nums">{{ $transaction->formattedTotalAmount() }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-emerald-300 font-semibold">Estimasi Dana Bersih Penjual</span>
                    <span class="font-extrabold text-emerald-400 tabular-nums">{{ $transaction->formattedSellerNetAmount() }}</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-800/80 text-xs">
                <div>
                    <p class="text-slate-400">Pembeli</p>
                    <p class="font-semibold text-slate-200">{{ $transaction->buyer_name }}</p>
                    <p class="text-slate-500 truncate">{{ $transaction->buyer_email }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Total Tagihan</p>
                    <p class="font-bold text-cyan-300">{{ $transaction->formattedTotalAmount() }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Batas Persetujuan</p>
                    <p class="font-medium text-slate-200">{{ $transaction->approval_deadline->format('d M Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-slate-400">Batas Pembayaran</p>
                    <p class="font-medium text-slate-200">{{ $transaction->payment_deadline->format('d M Y H:i') }}</p>
                </div>
            </div>
        </div>

        <x-shipping-address-card :address="$transaction->shipping_address" />

        @if($transaction->payouts->isNotEmpty())
            <div class="bg-[#111827]/80 backdrop-blur-md rounded-2xl border border-slate-800/80 p-5 space-y-3">
                <h3 class="font-bold text-white text-sm">Status Pencairan Dana</h3>
                @foreach($transaction->payouts as $payout)
                    <div x-data="{ confirmPayoutOpen: false, reportPayoutOpen: false }" class="p-3 rounded-xl bg-[#090D16]/75 border border-slate-800 text-xs space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-100">{{ $payout->formattedAmount() }}</span>
                            <x-status-badge :status="$payout->status" />
                        </div>
                        @if($payout->bankAccount)
                            <p class="text-slate-400">{{ $payout->bankAccount->bank_name }} &mdash; {{ $payout->bankAccount->account_number }}</p>
                        @endif
                        @if($payout->reference)
                            <p class="font-mono text-slate-400">Ref: {{ $payout->reference }}</p>
                        @endif
                        @if($payout->isConfirmedByRecipient())
                            <div class="p-2 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px]">
                                <strong>Dana Dikonfirmasi Diterima</strong> ({{ $payout->recipient_confirmed_at->format('d M Y H:i') }})
                                @if($payout->recipient_confirmation_notes)
                                    <p class="text-emerald-200/80 mt-0.5">{{ $payout->recipient_confirmation_notes }}</p>
                                @endif
                            </div>
                        @elseif($payout->isReportedByRecipient())
                            <div class="p-2 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-300 text-[11px]">
                                <strong>Kendala Dilaporkan</strong> ({{ $payout->recipient_reported_at->format('d M Y H:i') }})
                                <p class="text-amber-200/80 mt-0.5">{{ $payout->recipient_report_reason }}</p>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @if($payout->proof_path && $payout->recipient_id === auth()->id())
                                <a href="{{ route('seller.payouts.proof', $payout) }}" target="_blank" class="px-2.5 py-1 rounded-lg bg-cyan-500/15 border border-cyan-500/30 font-semibold text-[#06B6D4] hover:bg-cyan-500/25">
                                    Lihat Bukti Transfer
                                </a>
                            @endif
                            @can('confirmReceipt', $payout)
                                <button type="button" @click="confirmPayoutOpen = true" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-500 transition">
                                    Konfirmasi Dana Diterima
                                </button>
                            @endcan
                            @can('reportIssue', $payout)
                                <button type="button" @click="reportPayoutOpen = true" class="px-2.5 py-1 rounded-lg border border-amber-500/40 bg-amber-500/10 text-amber-300 font-semibold hover:bg-amber-500/20 transition">
                                    Lapor Belum Masuk
                                </button>
                            @endcan
                        </div>

                        @can('confirmReceipt', $payout)
                            <div x-show="confirmPayoutOpen" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="hud-card hud-modal-panel max-w-md w-full p-6 space-y-4">
                                    <h4 class="text-base font-extrabold text-emerald-300">Konfirmasi Dana Pencairan Diterima</h4>
                                    <p class="text-xs text-slate-300">Pastikan dana sebesar <strong>{{ $payout->formattedAmount() }}</strong> sudah masuk ke rekening tujuan Anda sebelum mengonfirmasi.</p>
                                    <form method="POST" action="{{ route('seller.payouts.confirm', $payout) }}" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-medium text-slate-300 mb-1">Catatan (Opsional)</label>
                                            <input name="notes" type="text" placeholder="Dana sudah masuk dengan sesuai" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="confirmPayoutOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300">Batal</button>
                                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-extrabold hover:bg-emerald-500">Ya, Dana Sudah Masuk</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endcan

                        @can('reportIssue', $payout)
                            <div x-show="reportPayoutOpen" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="hud-card hud-card-amber hud-modal-panel max-w-md w-full p-6 space-y-4">
                                    <h4 class="text-base font-extrabold text-amber-300">Laporkan Kendala Pencairan</h4>
                                    <p class="text-xs text-slate-300">Laporkan ke Admin jika dana sebesar <strong>{{ $payout->formattedAmount() }}</strong> belum masuk atau nominal tidak sesuai.</p>
                                    <form method="POST" action="{{ route('seller.payouts.report', $payout) }}" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-medium text-slate-300 mb-1">Detail Kendala (Wajib, min 10 karakter)</label>
                                            <textarea name="reason" rows="3" required minlength="10" placeholder="Contoh: Sudah dicek mutasi rekening namun dana belum masuk..." class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs"></textarea>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="reportPayoutOpen = false" class="px-3.5 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300">Batal</button>
                                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:brightness-110">Kirim Laporan ke Admin</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script>
    function copyInvitationLink(btn) {
        const input = document.getElementById('invitation-link');
        if (!input) return;
        const value = input.value;
        const showCopied = () => {
            const original = btn.textContent;
            btn.textContent = 'Tersalin!';
            btn.classList.add('bg-emerald-600');
            setTimeout(() => {
                btn.textContent = original;
                btn.classList.remove('bg-emerald-600');
            }, 1800);
        };

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(value).then(showCopied).catch(() => {
                input.select();
                input.setSelectionRange(0, value.length);
                document.execCommand('copy');
                showCopied();
            });
            return;
        }

        input.select();
        input.setSelectionRange(0, value.length);
        document.execCommand('copy');
        showCopied();
    }
</script>
@endsection
