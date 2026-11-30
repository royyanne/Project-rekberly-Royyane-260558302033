@extends('layouts.app')

@section('title', 'Dashboard Admin — REKBERLY')
@section('header', 'Dashboard Admin')

@section('content')
<div class="space-y-6">
    <!-- Hero Welcome Card Admin Command Center -->
    <div class="rounded-2xl bg-gradient-to-r from-slate-800 via-indigo-900 to-slate-900 text-white p-6 sm:p-7 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-indigo-300">REKBERLY Command Center</p>
            <h2 class="text-xl sm:text-2xl font-extrabold mt-1">Selamat Datang, {{ auth()->user()->name }}</h2>
            <p class="text-sm text-slate-300 mt-1">
                Total <strong class="text-white tabular-nums">{{ $stats['total_transactions'] }}</strong> transaksi tercatat dan <strong class="text-white tabular-nums">{{ $stats['disputed'] }}</strong> pengajuan refund aktif perlu pengawasan.
            </p>
        </div>
        <a href="{{ route('admin.payments.index') }}" class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-indigo-500 text-white text-sm font-bold hover:bg-indigo-400 active:scale-95 shadow-xs transition shrink-0">
            Verifikasi Pembayaran QRIS
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        @foreach([
            ['Total Pengguna', $stats['total_users'], 'text-slate-100', 'bg-slate-800 text-slate-300'],
            ['Total Penjual', $stats['total_sellers'], 'text-emerald-400', 'bg-emerald-500/15 text-emerald-400'],
            ['Total Pembeli', $stats['total_buyers'], 'text-indigo-400', 'bg-indigo-500/15 text-indigo-400'],
            ['Total Transaksi', $stats['total_transactions'], 'text-slate-100', 'bg-slate-800 text-slate-300'],
            ['Menunggu Persetujuan', $stats['waiting_buyer'], 'text-amber-400', 'bg-amber-500/15 text-amber-400'],
            ['Menunggu Pembayaran', $stats['waiting_payment'], 'text-blue-400', 'bg-blue-500/15 text-blue-400'],
            ['Sedang Diproses/Kirim', $stats['processing'], 'text-cyan-400', 'bg-cyan-500/15 text-cyan-400'],
            ['Transaksi Selesai', $stats['completed'], 'text-emerald-400', 'bg-emerald-500/15 text-emerald-400'],
            ['Dalam Proses Refund', $stats['disputed'], 'text-rose-400', 'bg-rose-500/15 text-rose-400'],
            ['Batal / Ditolak / Exp', $stats['cancelled_or_rejected'], 'text-slate-400', 'bg-slate-800 text-slate-400'],
        ] as [$label, $value, $color, $iconBg])
            <div style="animation-delay: {{ $loop->index * 40 }}ms" class="group animate-fade-in-up bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-4 flex flex-col justify-between hover:-translate-y-1 hover:shadow-indigo-500/10 hover:border-indigo-500/50 transition-all duration-300">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-400">{{ $label }}</p>
                    <span class="w-7 h-7 rounded-xl {{ $iconBg }} flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform duration-200">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-extrabold mt-2 tabular-nums {{ $color }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <!-- Analitik Keuangan & Pendapatan Fee -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 grid grid-cols-1 gap-4">
            <div class="bg-slate-900/90 rounded-2xl border border-indigo-500/30 p-5 flex items-center justify-between shadow-lg shadow-black/20">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-indigo-400">Total GMV Terverifikasi</p>
                    <p class="text-2xl font-extrabold text-slate-100 tabular-nums mt-1">Rp {{ number_format($financials['gmv_total'], 0, ',', '.') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30">GMV</span>
            </div>
            <div class="bg-slate-900/90 rounded-2xl border border-cyan-500/30 p-5 flex items-center justify-between shadow-lg shadow-black/20">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-cyan-400">Dana Tertahan (Escrow Hold)</p>
                    <p class="text-2xl font-extrabold text-cyan-300 tabular-nums mt-1">Rp {{ number_format($financials['escrow_hold'], 0, ',', '.') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-cyan-500/15 text-cyan-300 border border-cyan-500/30">Escrow</span>
            </div>
            <div class="bg-slate-900/90 rounded-2xl border border-emerald-500/30 p-5 flex items-center justify-between shadow-lg shadow-black/20">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-400">Pendapatan Biaya Admin</p>
                    <p class="text-2xl font-extrabold text-emerald-400 tabular-nums mt-1">Rp {{ number_format($financials['fee_revenue'], 0, ',', '.') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">Fee</span>
            </div>
        </div>

        <div class="lg:col-span-7 bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-bold text-slate-100">Tren Transaksi 6 Bulan Terakhir</h2>
                    <p class="text-xs text-slate-400">Volume transaksi dan nilai nominal per bulan</p>
                </div>
            </div>
            @php
                $maxMonthlyGmv = max(1, (float) $monthlyTrend->max('gmv'));
            @endphp
            <div class="grid grid-cols-6 gap-3 items-end h-44 pt-4">
                @foreach($monthlyTrend as $item)
                    @php
                        $heightPct = $item['gmv'] > 0 ? max(12, (int) round(($item['gmv'] / $maxMonthlyGmv) * 100)) : 6;
                    @endphp
                    <div class="flex flex-col items-center justify-end h-full gap-2">
                        <span class="text-[11px] font-bold text-slate-300 tabular-nums">{{ $item['count'] }} tx</span>
                        <div class="w-full max-w-[42px] bg-slate-800/80 rounded-xl h-28 flex items-end overflow-hidden p-1">
                            <div class="w-full rounded-lg bg-gradient-to-t from-indigo-600 to-violet-500 transition-all duration-500" style="height: {{ $heightPct }}%"></div>
                        </div>
                        <span class="text-[10px] font-semibold text-slate-400 text-center">{{ $item['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between">
                <h2 class="font-bold text-slate-100">Transaksi Terbaru</h2>
                <a href="{{ route('admin.transactions.index') }}" class="text-xs font-semibold text-indigo-400 hover:underline">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-800/60 text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($recentTransactions as $tx)
                            <tr class="hover:bg-indigo-500/10 transition-colors">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-300">{{ $tx->code }}</td>
                                <td class="px-5 py-3.5 font-medium text-slate-100">{{ $tx->title }}</td>
                                <td class="px-5 py-3.5 font-semibold tabular-nums text-slate-100">{{ $tx->formattedTotalAmount() }}</td>
                                <td class="px-5 py-3.5"><x-status-badge :status="$tx->status" /></td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.transactions.show', $tx) }}" class="text-indigo-400 font-semibold hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-400">
                                    <p class="font-semibold text-slate-300">Belum ada transaksi tercatat</p>
                                    <p class="text-xs mt-1">Transaksi yang dibuat oleh Penjual akan muncul di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-100">Pengajuan Refund Terbaru</h2>
                <a href="{{ route('admin.disputes.index') }}" class="text-xs font-semibold text-indigo-400 hover:underline">Semua</a>
            </div>
            <div class="space-y-3">
                @forelse($openDisputes as $dispute)
                    <a href="{{ route('admin.disputes.show', $dispute) }}" class="block p-3.5 rounded-xl border border-slate-800 hover:border-indigo-500/50 hover:bg-indigo-500/10 transition">
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-mono font-semibold text-slate-700">{{ $dispute->transaction->code }}</span>
                            <x-status-badge :status="$dispute->status" />
                        </div>
                        <p class="text-sm font-semibold text-slate-900 mt-1.5">{{ $dispute->category }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">Oleh: {{ $dispute->opener->name }}</p>
                    </a>
                @empty
                    <div class="py-8 text-center text-slate-500 text-xs">
                        <p class="font-semibold text-slate-700">Tidak ada pengajuan refund aktif</p>
                        <p class="mt-1">Semua transaksi berjalan lancar.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
