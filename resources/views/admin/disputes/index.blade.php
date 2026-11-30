@extends('layouts.app')

@section('title', 'Manajemen Pengajuan Refund — REKBERLY')
@section('header', 'Daftar Pengajuan Refund')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">ID</th>
                    <th class="px-6 py-3">Transaksi</th>
                    <th class="px-6 py-3">Kategori</th>
                    <th class="px-6 py-3">Pelapor</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($disputes as $dispute)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-3.5 font-semibold">#{{ $dispute->id }}</td>
                        <td class="px-6 py-3.5 font-mono text-xs">{{ $dispute->transaction->code }}</td>
                        <td class="px-6 py-3.5">{{ $dispute->category }}</td>
                        <td class="px-6 py-3.5 text-slate-600">{{ $dispute->opener->name }}</td>
                        <td class="px-6 py-3.5"><x-status-badge :status="$dispute->status" /></td>
                        <td class="px-6 py-3.5 text-right">
                            <a href="{{ route('admin.disputes.show', $dispute) }}" class="text-blue-600 font-semibold hover:underline">Tinjau</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">Belum ada pengajuan refund.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $disputes->links() }}</div>
</div>
@endsection
