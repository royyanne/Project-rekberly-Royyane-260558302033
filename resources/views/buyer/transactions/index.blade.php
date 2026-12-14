@extends('layouts.app')

@section('title', 'Daftar Transaksi Pembeli — REKBERLY')
@section('header', 'Transaksi Pembeli')

@section('content')
<div class="space-y-5">
    <!-- Interactive Pill Filter Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach([
                ['', 'Semua', $tabCounts['all']],
                ['waiting_buyer', 'Menunggu Persetujuan', $tabCounts['waiting_buyer']],
                ['waiting_payment', 'Belum Bayar', $tabCounts['waiting_payment']],
                ['in_progress', 'Sedang Diproses/Dikirim', $tabCounts['in_progress']],
                ['completed', 'Selesai', $tabCounts['completed']],
            ] as [$tabKey, $tabLabel, $count])
                @php $isActive = $tab === $tabKey && $statusFilter === ''; @endphp
                <a href="{{ route('buyer.transactions.index', $tabKey !== '' ? ['tab' => $tabKey] : []) }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-semibold border transition {{ $isActive ? 'bg-blue-600 text-white border-blue-500 shadow-xs' : 'bg-slate-900/90 text-slate-300 border-slate-700 hover:border-cyan-500/50 hover:text-cyan-300' }}">
                    <span>{{ $tabLabel }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-800 text-slate-300' }}">{{ $count }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            @if($tab !== '')
                <input type="hidden" name="tab" value="{{ $tab }}">
            @endif
            <input name="search" type="text" value="{{ $search ?? '' }}" placeholder="Cari kode, judul, atau penjual..." class="rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3 py-2 text-xs font-semibold w-52">
            <select name="status" onchange="const t = this.form.querySelector('input[name=tab]'); if (t) t.disabled = true; this.form.submit()" class="rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-xs font-semibold text-slate-200">
                <option value="">Filter Status Lainnya</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition">Cari</button>
        </form>
    </div>

    @if($transactions->isEmpty())
        <div class="hud-card p-12 text-center">
            <p class="font-bold text-slate-100">Tidak ada transaksi pada kategori ini</p>
            <p class="text-xs text-slate-400 mt-1">Coba pilih tab lain atau buka undangan transaksi dari Penjual.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($transactions as $tx)
                <div class="hud-card p-5 transition-all flex flex-col justify-between gap-4" data-sync-tx-row="{{ $tx->id }}" data-sync-status="{{ $tx->status->value }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono text-xs font-semibold text-slate-400">{{ $tx->code }}</p>
                            <h3 class="font-bold text-slate-100 mt-0.5">{{ $tx->title }}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Penjual: {{ $tx->seller->name }}</p>
                        </div>
                        <div data-sync-status-badge><x-status-badge :status="$tx->status" /></div>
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

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-800">
                        <span class="text-base font-extrabold text-slate-100 tabular-nums">{{ $tx->formattedTotalAmount() }}</span>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($tx->status->value === 'WAITING_PAYMENT')
                                <a href="{{ route('buyer.transactions.pay', $tx) }}" class="px-3.5 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition">
                                    Bayar QRIS Sekarang
                                </a>
                            @elseif($tx->status->value === 'WAITING_BUYER')
                                <a href="{{ $tx->invitationUrl() }}" class="px-3.5 py-1.5 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold hover:bg-amber-400 transition">
                                    Tinjau Undangan
                                </a>
                            @elseif($tx->status->value === 'COMPLETED')
                                @php
                                    $rawPhone = preg_replace('/\D+/', '', (string) ($tx->seller->phone ?? ''));
                                    $waPhone = str_starts_with($rawPhone, '0') ? '62'.substr($rawPhone, 1) : $rawPhone;
                                    $waMessage = urlencode("Halo {$tx->seller->name}, saya ingin order lagi seperti transaksi {$tx->code} ({$tx->title}) melalui REKBERLY.");
                                    $waUrl = $waPhone !== '' ? "https://wa.me/{$waPhone}?text={$waMessage}" : "https://wa.me/?text={$waMessage}";
                                @endphp
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-bold hover:bg-emerald-500/25 transition">
                                    Hubungi / Order Lagi
                                </a>
                            @endif
                            <a href="{{ route('buyer.transactions.show', $tx) }}" class="px-3.5 py-1.5 rounded-xl border border-slate-700 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
                                Detail
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div>{{ $transactions->links() }}</div>
</div>
@endsection
