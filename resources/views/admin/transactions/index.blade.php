@extends('layouts.app')

@section('title', 'Daftar Transaksi Admin — REKBERLY')
@section('header', 'Manajemen Transaksi')

@section('content')
<div class="space-y-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="search" type="text" value="{{ $search }}" placeholder="Cari kode, judul, atau email pembeli..." class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm w-64">
        <select name="status" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700 transition">Filter</button>
        <a href="{{ route('admin.transactions.export', ['search' => $search, 'status' => $statusFilter]) }}" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
            Export CSV
        </a>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Kode</th>
                        <th class="px-6 py-3">Judul</th>
                        <th class="px-6 py-3">Penjual</th>
                        <th class="px-6 py-3">Pembeli</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold">{{ $tx->code }}</td>
                            <td class="px-6 py-3.5 font-medium text-slate-900">{{ $tx->title }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $tx->seller->name }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $tx->buyer?->name ?? $tx->buyer_name }}</td>
                            <td class="px-6 py-3.5 font-semibold">{{ $tx->formattedTotalAmount() }}</td>
                            <td class="px-6 py-3.5"><x-status-badge :status="$tx->status" /></td>
                            <td class="px-6 py-3.5 text-right">
                                <a href="{{ route('admin.transactions.show', $tx) }}" class="text-blue-600 font-semibold hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">Tidak ada transaksi ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
