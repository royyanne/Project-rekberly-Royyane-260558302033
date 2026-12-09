@extends('layouts.app')

@section('title', 'Riwayat Transaksi Pembeli — REKBERLY')
@section('header', 'Riwayat Transaksi')

@section('content')
<div class="hud-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Kode</th>
                    <th class="px-6 py-3">Barang / Jasa</th>
                    <th class="px-6 py-3">Penjual</th>
                    <th class="px-6 py-3">Total</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-cyan-500/15">
                @forelse($transactions as $tx)
                    <tr class="transition-colors">
                        <td class="px-6 py-3.5 font-mono text-xs font-semibold text-cyan-400">{{ $tx->code }}</td>
                        <td class="px-6 py-3.5 font-medium text-slate-100">{{ $tx->title }}</td>
                        <td class="px-6 py-3.5 text-slate-300">{{ $tx->seller->name }}</td>
                        <td class="px-6 py-3.5 font-semibold text-slate-100 tabular-nums">{{ $tx->formattedTotalAmount() }}</td>
                        <td class="px-6 py-3.5"><x-status-badge :status="$tx->status" /></td>
                        <td class="px-6 py-3.5 text-right">
                            <a href="{{ route('buyer.transactions.show', $tx) }}" class="text-cyan-400 font-semibold hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">Belum ada riwayat transaksi selesai.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-cyan-500/15">{{ $transactions->links() }}</div>
</div>
@endsection
