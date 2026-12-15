@extends('layouts.app')

@section('title', 'Daftar Transaksi Penjual — CrisPay')
@section('header', 'Daftar Transaksi')

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="search" type="text" value="{{ $search ?? '' }}" placeholder="Cari kode, judul, atau pembeli..." class="rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3.5 py-2 text-sm w-60">
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3 py-2 text-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">Cari</button>
        </form>
        <a href="{{ route('seller.transactions.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">
            + Buat Transaksi
        </a>
    </div>

    <div class="hud-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Kode</th>
                        <th class="px-6 py-3">Judul</th>
                        <th class="px-6 py-3">Pembeli</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @forelse($transactions as $tx)
                        <tr class="transition-colors" data-sync-tx-row="{{ $tx->id }}" data-sync-status="{{ $tx->status->value }}">
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold text-cyan-400">{{ $tx->code }}</td>
                            <td class="px-6 py-3.5 font-medium text-slate-100">{{ $tx->title }}</td>
                            <td class="px-6 py-3.5 text-slate-300">{{ $tx->buyer_name }}<br><span class="text-xs text-slate-400">{{ $tx->buyer_email }}</span></td>
                            <td class="px-6 py-3.5 font-semibold text-slate-100 tabular-nums">{{ $tx->formattedTotalAmount() }}</td>
                            <td class="px-6 py-3.5"><div data-sync-status-badge><x-status-badge :status="$tx->status" /></div></td>
                            <td class="px-6 py-3.5 text-right space-x-2">
                                <a href="{{ route('seller.transactions.create', ['title' => $tx->title, 'description' => $tx->description, 'amount' => (int) round((float) $tx->amount), 'fee_bearer' => $tx->resolvedFeeBearer()]) }}" class="text-emerald-400 font-semibold hover:underline">Buat Ulang</a>
                                <a href="{{ route('seller.transactions.show', $tx) }}" class="text-cyan-400 font-semibold hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400">Tidak ada transaksi ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-800/80">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
