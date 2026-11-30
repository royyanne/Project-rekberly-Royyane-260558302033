@extends('layouts.app')

@section('title', 'Dashboard Penjual — REKBERLY')
@section('header', 'Dashboard Penjual')

@section('content')
<div class="space-y-6">
    <x-system-announcement />
    <!-- Hero Welcome Card Penjual -->
    <div class="rounded-2xl bg-gradient-to-r from-emerald-600 via-emerald-700 to-teal-600 text-white p-6 sm:p-7 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-100">Portal Penjual REKBERLY</p>
            <h2 class="text-xl sm:text-2xl font-extrabold mt-1">Halo, {{ auth()->user()->name }}</h2>
            <p class="text-sm text-emerald-100 mt-1">
                Anda memiliki <strong class="text-white tabular-nums">{{ $stats['processing'] }}</strong> pesanan siap diproses/kirim dan <strong class="text-white tabular-nums">{{ $stats['completed'] }}</strong> transaksi selesai.
            </p>
        </div>
        <a href="{{ route('seller.transactions.create') }}" class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-white text-emerald-700 text-sm font-bold hover:bg-emerald-50 active:scale-95 shadow-xs transition shrink-0">
            + Buat Transaksi Baru
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3.5">
        @foreach([
            ['Total Transaksi', $stats['total'], 'text-slate-100', 'bg-slate-800 text-slate-300'],
            ['Menunggu Pembeli', $stats['waiting_buyer'], 'text-amber-400', 'bg-amber-500/15 text-amber-400'],
            ['Menunggu Bayar', $stats['waiting_payment'], 'text-blue-400', 'bg-blue-500/15 text-blue-400'],
            ['Diproses', $stats['processing'], 'text-teal-400', 'bg-teal-500/15 text-teal-400'],
            ['Dikirim', $stats['shipped'], 'text-cyan-400', 'bg-cyan-500/15 text-cyan-400'],
            ['Selesai', $stats['completed'], 'text-emerald-400', 'bg-emerald-500/15 text-emerald-400'],
            ['Bermasalah', $stats['problematic'], 'text-rose-400', 'bg-rose-500/15 text-rose-400'],
        ] as [$label, $value, $color, $iconBg])
            <div style="animation-delay: {{ $loop->index * 45 }}ms" class="group animate-fade-in-up bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-4 flex flex-col justify-between hover:-translate-y-1 hover:shadow-emerald-500/10 hover:border-emerald-500/50 transition-all duration-300">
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

    <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between">
            <h3 class="font-bold text-slate-100">Transaksi Terbaru</h3>
            <a href="{{ route('seller.transactions.index') }}" class="text-sm font-semibold text-emerald-400 hover:underline">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-800/60 text-slate-400 text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Kode</th>
                        <th class="px-6 py-3">Barang / Jasa</th>
                        <th class="px-6 py-3">Pembeli</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse($recentTransactions as $tx)
                        <tr class="hover:bg-emerald-500/10 transition-colors">
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold text-slate-300">{{ $tx->code }}</td>
                            <td class="px-6 py-3.5 font-medium text-slate-100">{{ $tx->title }}</td>
                            <td class="px-6 py-3.5 text-slate-400">{{ $tx->buyer_name }}</td>
                            <td class="px-6 py-3.5 font-semibold tabular-nums text-slate-100">{{ $tx->formattedTotalAmount() }}</td>
                            <td class="px-6 py-3.5"><x-status-badge :status="$tx->status" /></td>
                            <td class="px-6 py-3.5 text-right">
                                <a href="{{ route('seller.transactions.show', $tx) }}" class="text-emerald-400 font-semibold hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-emerald-500/15 text-emerald-400 mx-auto flex items-center justify-center mb-3 animate-float-slow">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                </div>
                                <p class="font-bold text-slate-100">Belum ada transaksi penjualan</p>
                                <p class="text-xs text-slate-400 mt-1">Mulai buat transaksi rekber pertama Anda untuk dikirimkan ke Pembeli.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kartu Skor Reputasi & Ulasan Terbaru -->
    <div class="bg-slate-900/90 rounded-2xl border border-emerald-500/30 shadow-lg shadow-black/20 p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">Kepercayaan Pembeli</span>
                <h3 class="text-lg font-extrabold text-slate-100 mt-0.5">Reputasi & Ulasan Pembeli</h3>
            </div>
            <div class="flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-emerald-500/15 border border-emerald-500/30">
                <span class="text-2xl font-extrabold text-amber-400 tabular-nums">
                    &#9733; {{ $trustSummary['average_rating'] !== null ? number_format($trustSummary['average_rating'], 1) : 'Baru' }}
                </span>
                <div class="text-xs">
                    <p class="font-bold text-slate-100">{{ $trustSummary['review_count'] }} Ulasan</p>
                    <p class="text-emerald-300">{{ $trustSummary['completed_count'] }} Transaksi Selesai</p>
                </div>
            </div>
        </div>

        @if($recentReviews->isEmpty())
            <p class="text-sm text-slate-400">Belum ada ulasan dari pembeli. Ulasan akan muncul setelah pembeli menyelesaikan transaksi dan memberikan rating.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($recentReviews as $review)
                    <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-slate-100 truncate">{{ $review->buyer->name }}</p>
                            <span class="text-xs font-bold text-amber-400 shrink-0">&#9733; {{ $review->rating }}/5</span>
                        </div>
                        <p class="text-[11px] font-semibold text-emerald-400 truncate">{{ $review->transaction->title }}</p>
                        @if($review->comment)
                            <p class="text-xs text-slate-300 leading-relaxed">"{{ $review->comment }}"</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
