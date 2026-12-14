@extends('layouts.app')

@section('title', 'Dashboard Pembeli — REKBERLY')
@section('header', 'Dashboard Pembeli')

@section('content')
<div class="space-y-6">
    <x-system-announcement />

    <!-- Buyer Protection HUD Command Banner + Quick Join -->
    <div class="hud-card animate-hud-boot p-6 sm:p-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-7 space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-[#00F0FF]/15 border border-[#00F0FF]/40 text-[#00F0FF] flex items-center justify-center animate-float-slow shrink-0 shadow-[0_0_18px_-3px_rgba(0,240,255,0.5)]">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-mono font-bold uppercase tracking-[0.18em] text-[#00F0FF]">[ Buyer Protection Active ]</p>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-[#F8FAFC]">Halo, {{ auth()->user()->name }}</h2>
                    </div>
                </div>

                <p class="text-sm text-[#94A3B8]">
                    Total Dana Aman yang Sedang Ditahan (Active Escrow):
                    <span class="block sm:inline text-xl font-extrabold text-[#10B981] tabular-nums sm:ml-1" data-hud-counter>
                        Rp {{ number_format($stats['active_escrow_total'], 0, ',', '.') }}
                    </span>
                </p>

                <div class="flex flex-wrap gap-2.5 pt-1">
                    <a href="{{ route('buyer.invitations.index') }}" class="hud-btn px-4 py-2 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-xs sm:text-sm font-extrabold shadow-[0_0_18px_-4px_rgba(0,240,255,0.6)] active:scale-95 transition">
                        Undangan ({{ $stats['invitations'] }})
                    </a>
                    <a href="{{ route('buyer.transactions.index') }}" class="hud-action-btn px-4 py-2 rounded-xl bg-[#080E1A] border border-cyan-500/35 text-[#00F0FF] text-xs sm:text-sm font-semibold active:scale-95 transition">
                        Transaksi Berjalan
                    </a>
                </div>
            </div>

            <!-- Quick Join Input -->
            <div class="lg:col-span-5 bg-[#080E1A]/90 border border-cyan-500/25 rounded-2xl p-4 sm:p-5 space-y-2.5">
                <p class="text-xs font-mono font-bold uppercase tracking-wider text-[#00F0FF]">Masuk Cepat ke Transaksi</p>
                <p class="text-xs text-[#94A3B8]">Tempel kode transaksi (contoh: <span class="font-mono text-[#00F0FF]">RKB-...</span>) atau link undangan dari Penjual:</p>
                <form method="POST" action="{{ route('buyer.quick-join') }}" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input name="reference" type="text" required placeholder="Kode atau link /t/..." class="flex-1 rounded-xl px-3.5 py-2 text-xs sm:text-sm">
                    <button type="submit" class="hud-btn px-4 py-2 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-xs sm:text-sm font-extrabold active:scale-95 transition shrink-0">
                        Buka
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3.5">
        @foreach([
            ['Undangan Baru', $stats['invitations'], 'text-[#F59E0B]', 'bg-[#F59E0B]/15 text-[#F59E0B]'],
            ['Menunggu Bayar', $stats['waiting_payment'], 'text-blue-400', 'bg-[#2563EB]/20 text-blue-300'],
            ['Diproses', $stats['processing'], 'text-indigo-400', 'bg-indigo-500/15 text-indigo-300'],
            ['Dikirim', $stats['shipped'], 'text-[#00F0FF]', 'bg-[#00F0FF]/15 text-[#00F0FF]'],
            ['Perlu Konfirmasi', $stats['waiting_confirmation'], 'text-sky-400', 'bg-sky-500/15 text-sky-300'],
            ['Selesai', $stats['completed'], 'text-[#10B981]', 'bg-[#10B981]/15 text-[#10B981]'],
            ['Bermasalah', $stats['problematic'], 'text-[#F43F5E]', 'bg-[#F43F5E]/15 text-[#F43F5E]'],
        ] as [$label, $value, $color, $iconBg])
            <div style="animation-delay: {{ $loop->index * 50 }}ms" class="group hud-card hud-scanline-card animate-hud-boot p-4 flex flex-col justify-between hover:-translate-y-1">
                <div class="flex items-start justify-between gap-1.5">
                    <p class="text-[11px] font-semibold text-[#94A3B8]">{{ $label }}</p>
                    <span class="w-6 h-6 rounded-lg {{ $iconBg }} flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform duration-200">
                        <span class="w-2 h-2 rounded-full bg-current"></span>
                    </span>
                </div>
                <p class="text-2xl font-extrabold mt-2 tabular-nums {{ $color }}" data-hud-counter>{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <!-- Interactive Transaction Cards -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base sm:text-lg font-extrabold text-[#F8FAFC]">Transaksi Terbaru Anda</h3>
            <a href="{{ route('buyer.transactions.index') }}" class="text-sm font-semibold text-[#00F0FF] hover:underline">Lihat Semua</a>
        </div>

        @if($recentTransactions->isEmpty())
            <div class="hud-card animate-hud-boot p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-[#00F0FF]/15 border border-[#00F0FF]/35 text-[#00F0FF] mx-auto flex items-center justify-center mb-3 animate-float-slow">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <p class="font-bold text-[#F8FAFC]">Belum ada transaksi pembelian</p>
                <p class="text-xs text-[#94A3B8] mt-1">Tempel kode atau link undangan dari Penjual di kolom atas untuk memulai transaksi aman.</p>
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
                            'COMPLETED' => 'bg-gradient-to-r from-[#10B981] to-[#00F0FF]',
                            'DISPUTED', 'REJECTED', 'CANCELLED' => 'bg-[#F43F5E]',
                            default => 'hud-bar-fill',
                        };
                    @endphp
                    <div class="hud-card animate-hud-boot p-5 flex flex-col justify-between gap-4 hover:-translate-y-0.5" data-sync-tx-row="{{ $tx->id }}" data-sync-status="{{ $tx->status->value }}">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-mono text-xs font-semibold text-[#00F0FF]">{{ $tx->code }}</p>
                                    <h4 class="font-bold text-[#F8FAFC] mt-0.5">{{ $tx->title }}</h4>
                                    <p class="text-xs text-[#94A3B8] mt-0.5">Penjual: {{ $tx->seller->name }}</p>
                                </div>
                                <div data-sync-status-badge><x-status-badge :status="$tx->status" /></div>
                            </div>

                            <div class="space-y-1">
                                <div class="flex justify-between text-[11px] font-mono text-[#94A3B8]">
                                    <span>PROGRESS ESCROW</span>
                                    <span class="text-[#00F0FF]">{{ $progress }}%</span>
                                </div>
                                <div class="h-2 hud-bar-track rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $barColor }} transition-all duration-500" style="width: {{ $progress }}%"></div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-3 border-t border-cyan-500/15">
                            <p class="text-sm font-extrabold text-[#F8FAFC] tabular-nums">{{ $tx->formattedTotalAmount() }}</p>
                            <div class="flex items-center gap-2">
                                @can('pay', $tx)
                                    <a href="{{ route('buyer.transactions.pay', $tx) }}" class="hud-btn px-3 py-1.5 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-xs font-extrabold transition">
                                        Bayar Sekarang
                                    </a>
                                @endcan
                                <a href="{{ route('buyer.transactions.show', $tx) }}" class="hud-action-btn px-3 py-1.5 rounded-xl border border-cyan-500/35 bg-[#080E1A] text-xs font-semibold text-[#00F0FF] transition">
                                    Detail
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
