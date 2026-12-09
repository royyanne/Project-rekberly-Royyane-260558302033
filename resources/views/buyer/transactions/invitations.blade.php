@extends('layouts.app')

@section('title', 'Undangan Transaksi — REKBERLY')
@section('header', 'Undangan Transaksi')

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
                    <th class="px-6 py-3">Batas Persetujuan</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-cyan-500/15">
                @forelse($invitations as $tx)
                    <tr class="transition-colors">
                        <td class="px-6 py-3.5 font-mono text-xs font-semibold text-cyan-400">{{ $tx->code }}</td>
                        <td class="px-6 py-3.5 font-medium text-slate-100">{{ $tx->title }}</td>
                        <td class="px-6 py-3.5 text-slate-300">{{ $tx->seller->name }}</td>
                        <td class="px-6 py-3.5 font-semibold text-slate-100 tabular-nums">{{ $tx->formattedTotalAmount() }}</td>
                        <td class="px-6 py-3.5 text-slate-300">{{ $tx->approval_deadline->format('d M Y H:i') }}</td>
                        <td class="px-6 py-3.5 text-right">
                            <a href="{{ $tx->invitationUrl() }}" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">Buka Undangan</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-400">Tidak ada undangan transaksi yang menunggu persetujuan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-cyan-500/15">{{ $invitations->links() }}</div>
</div>
@endsection
