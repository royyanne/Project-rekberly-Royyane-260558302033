@extends('layouts.app')

@section('title', 'Dashboard Pembeli — REKBERLY')
@section('header', 'Dashboard Pembeli')

@section('content')
<div class="space-y-6">
    <x-system-announcement />
    <!-- Buyer Protection Banner + Active Escrow + Quick Join -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-blue-600 via-blue-700 to-cyan-600 text-white p-6 sm:p-8 shadow-md">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center relative z-10">
            <div class="lg:col-span-7 space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center animate-float-slow shrink-0">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-blue-100">Buyer Protection Active</p>
                        <h2 class="text-xl sm:text-2xl font-extrabold">Halo, {{ auth()->user()->name }}</h2>
                    </div>
                </div>

                <p class="text-sm text-blue-100">
                    Total Dana Aman yang Sedang Ditahan (Active Escrow):
                    <span class="block sm:inline text-xl font-extrabold text-white tabular-nums sm:ml-1">
                        Rp {{ number_format($stats['active_escrow_total'], 0, ',', '.') }}
                    </span>
                </p>

                <div class="flex flex-wrap gap-2.5 pt-1">
                    <a href="{{ route('buyer.invitations.index') }}" class="px-4 py-2 rounded-xl bg-white text-blue-700 text-xs sm:text-sm font-bold hover:bg-blue-50 active:scale-95 transition shadow-xs">
                        Undangan ({{ $stats['invitations'] }})
                    </a>
                    <a href="{{ route('buyer.transactions.index') }}" class="px-4 py-2 rounded-xl bg-white/15 border border-white/25 text-white text-xs sm:text-sm font-semibold hover:bg-white/25 active:scale-95 transition">
                        Transaksi Berjalan
                    </a>
                </div>
            </div>

            <!-- Quick Join Input -->
            <div class="lg:col-span-5 bg-slate-900/40 backdrop-blur-xs border border-white/20 rounded-2xl p-4 sm:p-5 space-y-2.5">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-100">Masuk Cepat ke Transaksi</p>
                <p class="text-xs text-blue-100/90">Tempel kode transaksi (contoh: <span class="font-mono">RKB-...</span>) atau link undangan dari Penjual:</p>
                <form method="POST" action="{{ route('buyer.quick-join') }}" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input name="reference" type="text" required placeholder="Kode atau link /t/..." class="flex-1 rounded-xl border border-white/30 bg-slate-950/90 text-slate-100 px-3.5 py-2 text-xs sm:text-sm placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-white">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-white text-blue-700 text-xs sm:text-sm font-bold hover:bg-blue-50 active:scale-95 transition shrink-0">
                        Buka
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3.5">
        @foreach([
            ['Undangan Baru', $stats['invitations'], 'text-amber-400', 'bg-amber-500/15 text-amber-400'],
            ['Menunggu Bayar', $stats['waiting_payment'], 'text-blue-400', 'bg-blue-500/15 text-blue-400'],
            ['Diproses', $stats['processing'], 'text-indigo-400', 'bg-indigo-500/15 text-indigo-400'],
            ['Dikirim', $stats['shipped'], 'text-cyan-400', 'bg-cyan-500/15 text-cyan-400'],
            ['Perlu Konfirmasi', $stats['waiting_confirmation'], 'text-sky-400', 'bg-sky-500/15 text-sky-400'],
            ['Selesai', $stats['completed'], 'text-emerald-400', 'bg-emerald-500/15 text-emerald-400'],
            ['Bermasalah', $stats['problematic'], 'text-rose-400', 'bg-rose-500/15 text-rose-400'],
        ] as [$label, $value, $color, $iconBg])
            <div style="animation-delay: {{ $loop->index * 45 }}ms" class="group animate-fade-in-up bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-4 flex flex-col justify-between hover:-translate-y-1 hover:shadow-blue-500/10 hover:border-blue-500/50 transition-all duration-300">
                <div class="flex items-start justify-between gap-1.5">
                    <p class="text-xs font-semibold text-slate-400">{{ $label }}</p>
                    <span class="w-6 h-6 rounded-lg {{ $iconBg }} flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform duration-200">
                        <span class="w-2 h-2 rounded-full bg-current"></span>
                    </span>
                </div>
                <p class="text-2xl font-extrabold mt-2 tabular-nums {{ $color }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <!-- Interactive Transaction Cards -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base sm:text-lg font-extrabold text-slate-100">Transaksi Terbaru Anda</h3>
            <a href="{{ route('buyer.transactions.index') }}" class="text-sm font-semibold text-blue-400 hover:underline">Lihat Semua</a>
        </div>

        @if($recentTransactions->isEmpty())
            <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-blue-500/15 text-blue-400 mx-auto flex items-center justify-center mb-3 animate-float-slow">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <p class="font-bold text-slate-100">Belum ada transaksi pembelian</p>
                <p class="text-xs text-slate-400 mt-1">Tempel kode atau link undangan dari Penjual di kolom atas untuk memulai transaksi aman.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($recentTransactions as $tx)
                    @php
                        $progress = match ($tx->status->value) {
                            'WAITING_BUYER' => 18,
                            'WAITING_PAYMENT' => 35,
                            'PAID', 'PROCESSING' => 60,
                            'SHIPPED' => 82,
                            'COMPLETED' => 100,
                            default => 100,
                        };
                        $barColor = match ($tx->status->value) {
                            'COMPLETED' => 'bg-emerald-500',
                            'DISPUTED', 'REJECTED', 'CANCELLED' => 'bg-rose-500',
                            default => 'bg-blue-600',
                        };
                    @endphp
                    <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-5 hover:border-blue-500/50 hover:shadow-blue-500/10 transition-all duration-200 flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-mono text-xs font-semibold text-slate-400">{{ $tx->code }}</p>
                                    <h4 class="font-bold text-slate-100 mt-0.5">{{ $tx->title }}</h4>
                                    <p class="text-xs text-slate-400 mt-0.5">Penjual: {{ $tx->seller->name }}</p>
                                </div>
                                <x-status-badge :status="$tx->status" />
                            </div>

                            <div class="w-full h-1.5 rounded-full bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $progress }}%"></div>
                            </div>

                            @if($tx->status->value === 'WAITING_BUYER')
                                <div>
                                    <x-deadline-countdown :deadline="$tx->approval_deadline" label="Sisa Waktu Persetujuan" />
                                </div>
                            @elseif($tx->status->value === 'WAITING_PAYMENT')
                                <div>
                                    <x-deadline-countdown :deadline="$tx->payment_deadline" label="Sisa Waktu Bayar" />
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-2 border-t border-slate-800">
                            <span class="text-base font-extrabold text-slate-100 tabular-nums">{{ $tx->formattedTotalAmount() }}</span>
                            <div class="flex items-center gap-2">
                                @if($tx->status->value === 'WAITING_PAYMENT')
                                    <a href="{{ route('buyer.transactions.pay', $tx) }}" class="px-3.5 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 active:scale-95 transition">
                                        Bayar QRIS Sekarang
                                    </a>
                                @elseif($tx->status->value === 'SHIPPED')
                                    <a href="{{ route('buyer.transactions.show', $tx) }}" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 active:scale-95 transition">
                                        Konfirmasi Barang Diterima
                                    </a>
                                @else
                                    <a href="{{ route('buyer.transactions.show', $tx) }}" class="px-3.5 py-1.5 rounded-xl border border-slate-700 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
                                        Detail
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
