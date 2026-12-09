@extends('layouts.app')

@section('title', 'Buat Transaksi — REKBERLY')
@section('header', 'Buat Transaksi Baru')

@section('content')
@php
    $initialTitle = old('title', $prefill['title'] ?? '');
    $initialDescription = old('description', $prefill['description'] ?? '');
    $initialAmount = old('amount', $prefill['amount'] ?? '');
    $initialFeeBearer = old('fee_bearer', $prefill['fee_bearer'] ?? 'buyer');
    if (! in_array($initialFeeBearer, ['buyer', 'seller', 'split'], true)) {
        $initialFeeBearer = 'buyer';
    }
@endphp
<div
    class="max-w-3xl"
    x-data="{
        amount: @js($initialAmount !== '' ? (string) $initialAmount : ''),
        feeBearer: @js($initialFeeBearer),
        feePercent: {{ (float) ($feePercentage ?? 0) }},
        get numericAmount() {
            const parsed = Number(this.amount);
            return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
        },
        get totalFee() {
            return Math.round(this.numericAmount * (this.feePercent / 100));
        },
        get buyerTotal() {
            if (this.feeBearer === 'seller') return this.numericAmount;
            if (this.feeBearer === 'split') return this.numericAmount + Math.round(this.totalFee / 2);
            return this.numericAmount + this.totalFee;
        },
        get sellerFee() {
            if (this.feeBearer === 'seller') return this.totalFee;
            if (this.feeBearer === 'split') return this.totalFee - Math.round(this.totalFee / 2);
            return 0;
        },
        get sellerNet() {
            return Math.max(0, this.numericAmount - this.sellerFee);
        },
        formatRupiah(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(val)));
        },
        approvalDeadline: @js(old('approval_deadline', now()->addDays(2)->format('Y-m-d\TH:i'))),
        paymentDeadline: @js(old('payment_deadline', now()->addDays(4)->format('Y-m-d\TH:i'))),
        approvalPreset: 48,
        paymentPreset: 48,
        formatLocalDatetime(date) {
            const pad = (n) => String(n).padStart(2, '0');
            return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
        },
        setApprovalPreset(hours) {
            this.approvalPreset = hours;
            const target = new Date(Date.now() + hours * 3600 * 1000);
            this.approvalDeadline = this.formatLocalDatetime(target);
            const payDate = new Date(this.paymentDeadline);
            if (isNaN(payDate.getTime()) || payDate.getTime() <= target.getTime()) {
                this.setPaymentPreset(this.paymentPreset || 24);
            }
        },
        setPaymentPreset(hours) {
            this.paymentPreset = hours;
            const appDate = new Date(this.approvalDeadline);
            const baseMs = !isNaN(appDate.getTime()) ? Math.max(Date.now(), appDate.getTime()) : Date.now();
            const target = new Date(baseMs + hours * 3600 * 1000);
            this.paymentDeadline = this.formatLocalDatetime(target);
        }
    }"
>
    <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-6 sm:p-8 shadow-lg shadow-black/20">
        <h2 class="text-lg font-bold text-slate-100">Informasi Transaksi REKBERLY</h2>
        <p class="text-sm text-slate-400 mt-1">Setelah disimpan, sistem akan membuat ID unik dan link undangan aman untuk dikirim ke pembeli.</p>

        <form method="POST" action="{{ route('seller.transactions.store') }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="title" class="block text-sm font-medium text-slate-300 mb-1">Nama Barang / Jasa</label>
                <input id="title" name="title" type="text" value="{{ $initialTitle }}" required placeholder="Contoh: MacBook Pro M3 14 Inch" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-300 mb-1">Deskripsi Transaksi</label>
                <textarea id="description" name="description" rows="4" required placeholder="Jelaskan kondisi barang, kelengkapan, atau lingkup jasa secara detail..." class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">{{ $initialDescription }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="amount" class="block text-sm font-medium text-slate-300 mb-1">Harga Transaksi (Rp)</label>
                    <input id="amount" name="amount" type="number" min="1000" step="1" value="{{ $initialAmount }}" x-model="amount" required placeholder="1500000" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm tabular-nums focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                </div>
                <div>
                    <label for="fee_bearer" class="block text-sm font-medium text-slate-300 mb-1">Penanggung Biaya Admin ({{ $feePercentage }}%)</label>
                    <select id="fee_bearer" name="fee_bearer" x-model="feeBearer" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        <option value="buyer">Ditanggung Pembeli</option>
                        <option value="seller">Ditanggung Penjual</option>
                        <option value="split">Dibagi Dua (50:50)</option>
                    </select>
                </div>
            </div>

            <!-- Kalkulator Rincian Dana Bersih Real-Time -->
            <div class="rounded-2xl border border-emerald-500/30 bg-gradient-to-br from-emerald-950/50 via-slate-900 to-teal-950/40 p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">Pratinjau Rincian Dana</span>
                    <span class="text-[11px] text-slate-400">Tarif Admin: <strong class="text-slate-200">{{ $feePercentage }}%</strong></span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                    <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                        <p class="text-[11px] text-slate-400">Total Dibayar Pembeli</p>
                        <p class="font-bold text-slate-100 tabular-nums mt-0.5" x-text="formatRupiah(buyerTotal)">Rp 0</p>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800">
                        <p class="text-[11px] text-slate-400">Potongan Biaya Admin Penjual</p>
                        <p class="font-bold text-amber-300 tabular-nums mt-0.5" x-text="formatRupiah(sellerFee)">Rp 0</p>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30">
                        <p class="text-[11px] text-emerald-300 font-semibold">Estimasi Dana Bersih Penjual</p>
                        <p class="text-lg font-extrabold text-emerald-400 tabular-nums mt-0.5" x-text="formatRupiah(sellerNet)">Rp 0</p>
                    </div>
                </div>
            </div>

            <div>
                <label for="buyer_name" class="block text-sm font-medium text-slate-300 mb-1">Nama Pembeli</label>
                <input id="buyer_name" name="buyer_name" type="text" value="{{ old('buyer_name') }}" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="buyer_email" class="block text-sm font-medium text-slate-300 mb-1">Email Pembeli</label>
                    <input id="buyer_email" name="buyer_email" type="email" value="{{ old('buyer_email') }}" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                </div>
                <div>
                    <label for="buyer_phone" class="block text-sm font-medium text-slate-300 mb-1">Kontak / WhatsApp Pembeli</label>
                    <input id="buyer_phone" name="buyer_phone" type="text" value="{{ old('buyer_phone') }}" placeholder="081234567890" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <label for="approval_deadline" class="block text-sm font-medium text-slate-300">Batas Waktu Persetujuan</label>
                    <input id="approval_deadline" name="approval_deadline" type="datetime-local" x-model="approvalDeadline" @input="approvalPreset = null" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach([1, 3, 12, 24, 48] as $h)
                            <button
                                type="button"
                                @click="setApprovalPreset({{ $h }})"
                                :class="approvalPreset === {{ $h }} ? 'bg-emerald-600 text-white border-emerald-500 shadow-xs' : 'bg-slate-950 text-slate-300 border-slate-700 hover:border-emerald-500/50 hover:text-emerald-300'"
                                class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition"
                            >
                                +{{ $h }} Jam
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="space-y-2">
                    <label for="payment_deadline" class="block text-sm font-medium text-slate-300">Batas Waktu Pembayaran</label>
                    <input id="payment_deadline" name="payment_deadline" type="datetime-local" x-model="paymentDeadline" @input="paymentPreset = null" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach([2, 6, 24, 48, 72] as $h)
                            <button
                                type="button"
                                @click="setPaymentPreset({{ $h }})"
                                :class="paymentPreset === {{ $h }} ? 'bg-emerald-600 text-white border-emerald-500 shadow-xs' : 'bg-slate-950 text-slate-300 border-slate-700 hover:border-emerald-500/50 hover:text-emerald-300'"
                                class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition"
                            >
                                +{{ $h }} Jam
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <label for="terms" class="block text-sm font-medium text-slate-300 mb-1">Ketentuan Transaksi (Opsional)</label>
                <textarea id="terms" name="terms" rows="3" placeholder="Contoh: Garansi personal 3 hari setelah barang diterima, wajib video unboxing." class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">{{ old('terms') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('seller.transactions.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-700 text-sm font-semibold text-slate-300 hover:bg-slate-800 transition">Batal</a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">Simpan & Buat Link</button>
            </div>
        </form>
    </div>
</div>
@endsection
