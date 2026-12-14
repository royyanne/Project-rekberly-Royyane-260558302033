@extends('layouts.app')

@section('title', 'Dashboard Penjual — REKBERLY')
@section('header', 'Dashboard Penjual')

@section('content')
<div class="space-y-6">
    <x-system-announcement />

    <!-- Hero Welcome Card Penjual -->
    <div class="hud-card animate-hud-boot p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-mono font-bold uppercase tracking-[0.2em] text-[#10B981]">[ Portal Penjual REKBERLY ]</p>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#F8FAFC] mt-1">Halo, {{ auth()->user()->name }}</h2>
            <p class="text-sm text-[#94A3B8] mt-1">
                Anda memiliki <strong class="text-[#00F0FF] tabular-nums" data-hud-counter>{{ $stats['processing'] }}</strong> pesanan siap diproses/kirim dan <strong class="text-[#10B981] tabular-nums" data-hud-counter>{{ $stats['completed'] }}</strong> transaksi selesai.
            </p>
        </div>
        <a href="{{ route('seller.transactions.create') }}" class="hud-btn inline-flex items-center justify-center px-5 py-3 rounded-xl bg-gradient-to-r from-[#10B981] to-[#00F0FF] text-slate-950 text-sm font-extrabold active:scale-95 shadow-[0_0_24px_-4px_rgba(16,185,129,0.6)] transition shrink-0">
            + Buat Transaksi Baru
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3.5">
        @foreach([
            ['Total Transaksi', $stats['total'], 'text-[#F8FAFC]', 'bg-[#00F0FF]/15 text-[#00F0FF]'],
            ['Menunggu Pembeli', $stats['waiting_buyer'], 'text-[#F59E0B]', 'bg-[#F59E0B]/15 text-[#F59E0B]'],
            ['Menunggu Bayar', $stats['waiting_payment'], 'text-blue-400', 'bg-[#2563EB]/20 text-blue-300'],
            ['Diproses', $stats['processing'], 'text-teal-300', 'bg-teal-500/15 text-teal-300'],
            ['Dikirim', $stats['shipped'], 'text-[#00F0FF]', 'bg-[#00F0FF]/15 text-[#00F0FF]'],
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

    <div class="hud-card animate-hud-boot overflow-hidden">
        <div class="px-6 py-4 border-b border-cyan-500/20 flex items-center justify-between">
            <h3 class="font-extrabold text-[#F8FAFC]">Transaksi Terbaru</h3>
            <a href="{{ route('seller.transactions.index') }}" class="text-sm font-semibold text-[#00F0FF] hover:underline">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs">
                    <tr>
                        <th class="px-6 py-3">Kode</th>
                        <th class="px-6 py-3">Barang / Jasa</th>
                        <th class="px-6 py-3">Pembeli</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @forelse($recentTransactions as $tx)
                        <tr data-sync-tx-row="{{ $tx->id }}" data-sync-status="{{ $tx->status->value }}">
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold text-[#00F0FF]">{{ $tx->code }}</td>
                            <td class="px-6 py-3.5 font-medium text-[#F8FAFC]">{{ $tx->title }}</td>
                            <td class="px-6 py-3.5 text-[#94A3B8]">{{ $tx->buyer_name }}</td>
                            <td class="px-6 py-3.5 font-semibold tabular-nums text-[#F8FAFC]">{{ $tx->formattedTotalAmount() }}</td>
                            <td class="px-6 py-3.5"><div data-sync-status-badge><x-status-badge :status="$tx->status" /></div></td>
                            <td class="px-6 py-3.5 text-right">
                                <a href="{{ route('seller.transactions.show', $tx) }}" class="hud-action-btn inline-flex items-center px-3 py-1 rounded-lg border border-cyan-500/35 bg-cyan-500/10 text-[#00F0FF] text-xs font-semibold transition">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-[#10B981]/15 border border-[#10B981]/35 text-[#10B981] mx-auto flex items-center justify-center mb-3 animate-float-slow">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                </div>
                                <p class="font-bold text-[#F8FAFC]">Belum ada transaksi penjualan</p>
                                <p class="text-xs text-[#94A3B8] mt-1">Mulai buat transaksi rekber pertama Anda untuk dikirimkan ke Pembeli.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kartu Skor Reputasi & Ulasan Terbaru -->
    <div class="hud-card hud-card-emerald animate-hud-boot p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-cyan-500/20 pb-4">
            <div>
                <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-[#10B981]">[ Kepercayaan Pembeli ]</span>
                <h3 class="text-lg font-extrabold text-[#F8FAFC] mt-0.5">Reputasi & Ulasan Pembeli</h3>
            </div>
            <div class="flex items-center gap-3 px-4 py-2.5 rounded-xl bg-[#10B981]/15 border border-[#10B981]/40">
                <span class="text-2xl font-extrabold text-[#F59E0B] tabular-nums">
                    &#9733; {{ $trustSummary['average_rating'] !== null ? number_format($trustSummary['average_rating'], 1) : 'Baru' }}
                </span>
                <div class="text-xs">
                    <p class="font-bold text-[#F8FAFC]">{{ $trustSummary['review_count'] }} Ulasan</p>
                    <p class="text-[#10B981]">{{ $trustSummary['completed_count'] }} Transaksi Selesai</p>
                </div>
            </div>
        </div>

        @if($recentReviews->isEmpty())
            <p class="text-sm text-[#94A3B8]">Belum ada ulasan dari pembeli. Ulasan akan muncul setelah pembeli menyelesaikan transaksi dan memberikan rating.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($recentReviews as $review)
                    <div class="p-4 rounded-xl bg-[#080E1A]/90 border border-cyan-500/20 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#F8FAFC] truncate">{{ $review->buyer->name }}</p>
                            <span class="text-xs font-bold text-[#F59E0B] shrink-0">&#9733; {{ $review->rating }}/5</span>
                        </div>
                        <p class="text-[11px] font-semibold text-[#10B981] truncate">{{ $review->transaction->title }}</p>
                        @if($review->comment)
                            <p class="text-xs text-[#CBD5E1] leading-relaxed">"{{ $review->comment }}"</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
