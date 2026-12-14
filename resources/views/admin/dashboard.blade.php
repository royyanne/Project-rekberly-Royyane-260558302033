@extends('layouts.app')

@section('title', 'Dashboard Admin — REKBERLY')
@section('header', 'Dashboard Admin')

@section('content')
<div class="space-y-6">
    <!-- Hero Welcome Card Admin Command Center -->
    <div class="hud-card animate-hud-boot p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-mono font-bold uppercase tracking-[0.2em] text-[#00F0FF]">[ REKBERLY Command Center ]</p>
            <h2 class="text-xl sm:text-2xl font-extrabold text-[#F8FAFC] mt-1">Selamat Datang, {{ auth()->user()->name }}</h2>
            <p class="text-sm text-[#94A3B8] mt-1">
                Total <strong class="text-[#00F0FF] tabular-nums" data-hud-counter>{{ $stats['total_transactions'] }}</strong> transaksi tercatat dan <strong class="text-[#F59E0B] tabular-nums" data-hud-counter>{{ $stats['disputed'] }}</strong> pengajuan refund aktif perlu pengawasan.
            </p>
        </div>
        <a href="{{ route('admin.payments.index') }}" class="hud-btn inline-flex items-center justify-center px-5 py-3 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-extrabold shadow-[0_0_24px_-4px_rgba(0,240,255,0.65)] active:scale-95 transition shrink-0">
            Verifikasi Pembayaran QRIS
        </a>
    </div>

    <!-- 10 Metric Telemetry Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        @foreach([
            ['Total Pengguna', $stats['total_users'], 'text-[#F8FAFC]', 'bg-[#00F0FF]/15 text-[#00F0FF] border-[#00F0FF]/35'],
            ['Total Penjual', $stats['total_sellers'], 'text-[#10B981]', 'bg-[#10B981]/15 text-[#10B981] border-[#10B981]/35'],
            ['Total Pembeli', $stats['total_buyers'], 'text-[#00F0FF]', 'bg-[#2563EB]/20 text-[#00F0FF] border-[#00F0FF]/35'],
            ['Total Transaksi', $stats['total_transactions'], 'text-[#F8FAFC]', 'bg-[#00F0FF]/15 text-[#00F0FF] border-[#00F0FF]/35'],
            ['Menunggu Persetujuan', $stats['waiting_buyer'], 'text-[#F59E0B]', 'bg-[#F59E0B]/15 text-[#F59E0B] border-[#F59E0B]/35'],
            ['Menunggu Pembayaran', $stats['waiting_payment'], 'text-blue-400', 'bg-[#2563EB]/20 text-blue-300 border-blue-400/35'],
            ['Sedang Diproses/Kirim', $stats['processing'], 'text-[#00F0FF]', 'bg-[#00F0FF]/15 text-[#00F0FF] border-[#00F0FF]/35'],
            ['Transaksi Selesai', $stats['completed'], 'text-[#10B981]', 'bg-[#10B981]/15 text-[#10B981] border-[#10B981]/35'],
            ['Dalam Proses Refund', $stats['disputed'], 'text-[#F43F5E]', 'bg-[#F43F5E]/15 text-[#F43F5E] border-[#F43F5E]/35'],
            ['Batal / Ditolak / Exp', $stats['cancelled_or_rejected'], 'text-[#94A3B8]', 'bg-slate-800/80 text-[#94A3B8] border-slate-700'],
        ] as [$label, $value, $color, $iconBg])
            <div style="animation-delay: {{ $loop->index * 50 }}ms" class="group hud-card hud-scanline-card animate-hud-boot p-4 flex flex-col justify-between hover:-translate-y-1">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#94A3B8]">{{ $label }}</p>
                    <span class="w-7 h-7 rounded-lg border {{ $iconBg }} flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform duration-200">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </span>
                </div>
                <p class="text-2xl font-extrabold mt-2 tabular-nums {{ $color }}" data-hud-counter>{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <!-- Analitik Keuangan & Grafik Batang Hologram -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 grid grid-cols-1 gap-4">
            <div class="hud-card hud-scanline-card animate-hud-boot p-5 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-mono font-bold uppercase tracking-wider text-[#00F0FF]">Total GMV Terverifikasi</p>
                    <p class="text-2xl font-extrabold text-[#F8FAFC] tabular-nums mt-1" data-hud-counter>Rp {{ number_format($financials['gmv_total'], 0, ',', '.') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-[#2563EB]/20 text-[#00F0FF] border border-[#00F0FF]/35">GMV</span>
            </div>
            <div class="hud-card hud-scanline-card animate-hud-boot p-5 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-mono font-bold uppercase tracking-wider text-[#00F0FF]">Dana Tertahan (Escrow Hold)</p>
                    <p class="text-2xl font-extrabold text-[#00F0FF] tabular-nums mt-1" data-hud-counter>Rp {{ number_format($financials['escrow_hold'], 0, ',', '.') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-[#00F0FF]/15 text-[#00F0FF] border border-[#00F0FF]/35">ESCROW</span>
            </div>
            <div class="hud-card hud-card-emerald hud-scanline-card animate-hud-boot p-5 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-mono font-bold uppercase tracking-wider text-[#10B981]">Pendapatan Biaya Admin</p>
                    <p class="text-2xl font-extrabold text-[#10B981] tabular-nums mt-1" data-hud-counter>Rp {{ number_format($financials['fee_revenue'], 0, ',', '.') }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-mono font-bold bg-[#10B981]/15 text-[#10B981] border border-[#10B981]/40">FEE</span>
            </div>
        </div>

        <div class="lg:col-span-7 hud-card animate-hud-boot p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <p class="text-[11px] font-mono uppercase tracking-[0.16em] text-[#00F0FF]">Hologram Telemetry // 6 Months</p>
                    <h2 class="font-extrabold text-[#F8FAFC] mt-0.5">Tren Transaksi 6 Bulan Terakhir</h2>
                    <p class="text-xs text-[#94A3B8]">Volume transaksi dan GMV terverifikasi per bulan</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-[#080E1A] border border-cyan-500/30 font-mono text-[10px] text-[#00F0FF]">LIVE MATRIX</span>
            </div>
            @php
                $maxMonthlyGmv = max(1, (float) $monthlyTrend->max('gmv'));
            @endphp
            <div class="grid grid-cols-6 gap-3 items-end h-44 pt-4">
                @foreach($monthlyTrend as $item)
                    @php
                        $heightPct = $item['gmv'] > 0 ? max(14, (int) round(($item['gmv'] / $maxMonthlyGmv) * 100)) : 8;
                    @endphp
                    <div class="flex flex-col items-center justify-end h-full gap-2">
                        <span class="text-[11px] font-mono font-bold text-[#00F0FF] tabular-nums">{{ $item['count'] }} tx</span>
                        <div class="w-full max-w-[44px] hud-bar-track rounded-xl h-28 flex items-end overflow-hidden p-1">
                            <div class="w-full rounded-lg hud-bar-fill transition-all duration-700" style="height: {{ $heightPct }}%"></div>
                        </div>
                        <span class="text-[10px] font-mono font-semibold text-[#94A3B8] text-center">{{ $item['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 hud-card animate-hud-boot overflow-hidden">
            <div class="px-6 py-4 border-b border-cyan-500/20 flex items-center justify-between">
                <h2 class="font-extrabold text-[#F8FAFC]">Transaksi Terbaru</h2>
                <a href="{{ route('admin.transactions.index') }}" class="text-xs font-semibold text-[#00F0FF] hover:underline">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-cyan-500/15">
                        @forelse($recentTransactions as $tx)
                            <tr data-sync-tx-row="{{ $tx->id }}" data-sync-status="{{ $tx->status->value }}">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-[#00F0FF]">{{ $tx->code }}</td>
                                <td class="px-5 py-3.5 font-medium text-[#F8FAFC]">{{ $tx->title }}</td>
                                <td class="px-5 py-3.5 font-semibold tabular-nums text-[#F8FAFC]">{{ $tx->formattedTotalAmount() }}</td>
                                <td class="px-5 py-3.5"><div data-sync-status-badge><x-status-badge :status="$tx->status" /></div></td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.transactions.show', $tx) }}" class="hud-action-btn inline-flex items-center px-3 py-1 rounded-lg border border-cyan-500/35 bg-cyan-500/10 text-[#00F0FF] text-xs font-semibold transition">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-[#94A3B8]">
                                    <p class="font-semibold text-[#F8FAFC]">Belum ada transaksi tercatat</p>
                                    <p class="text-xs mt-1">Transaksi yang dibuat oleh Penjual akan muncul di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="hud-card animate-hud-boot p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-[#F8FAFC]">Pengajuan Refund Terbaru</h2>
                <a href="{{ route('admin.disputes.index') }}" class="text-xs font-semibold text-[#00F0FF] hover:underline">Semua</a>
            </div>
            <div class="space-y-3">
                @forelse($openDisputes as $dispute)
                    <a href="{{ route('admin.disputes.show', $dispute) }}" class="block p-3.5 rounded-xl bg-[#080E1A]/85 border border-cyan-500/20 hover:border-[#00F0FF]/60 hover:bg-cyan-500/10 transition">
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-mono font-semibold text-[#00F0FF]">{{ $dispute->transaction->code }}</span>
                            <x-status-badge :status="$dispute->status" />
                        </div>
                        <p class="text-sm font-semibold text-[#F8FAFC] mt-1.5">{{ $dispute->category }}</p>
                        <p class="text-xs text-[#94A3B8] mt-0.5">Oleh: {{ $dispute->opener->name }}</p>
                    </a>
                @empty
                    <div class="py-8 text-center text-[#94A3B8] text-xs">
                        <p class="font-semibold text-[#F8FAFC]">Tidak ada pengajuan refund aktif</p>
                        <p class="mt-1">Semua transaksi berjalan lancar.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
