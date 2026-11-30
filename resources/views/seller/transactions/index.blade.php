@extends('layouts.app')

@section('title', 'Daftar Transaksi Penjual — REKBERLY')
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

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Kode</th>
                        <th class="px-6 py-3">Judul</th>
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
                            <td class="px-6 py-3.5 text-slate-600">{{ $tx->buyer_name }}<br><span class="text-xs text-slate-400">{{ $tx->buyer_email }}</span></td>
                            <td class="px-6 py-3.5 font-semibold">{{ $tx->formattedTotalAmount() }}</td>
                            <td class="px-6 py-3.5"><x-status-badge :status="$tx->status" /></td>
                            <td class="px-6 py-3.5 text-right space-x-2">
                                <a href="{{ route('seller.transactions.create', ['title' => $tx->title, 'description' => $tx->description, 'amount' => (int) round((float) $tx->amount)]) }}" class="text-emerald-400 font-semibold hover:underline">Buat Ulang</a>
                                <a href="{{ route('seller.transactions.show', $tx) }}" class="text-blue-400 font-semibold hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-500">Tidak ada transaksi ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
