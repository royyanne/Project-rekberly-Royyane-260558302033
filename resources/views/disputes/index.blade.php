@extends('layouts.app')

@section('title', 'Daftar Pengajuan Refund — REKBERLY')
@section('header', 'Daftar Pengajuan Refund')

@section('content')
<div class="hud-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Transaksi</th>
                    <th class="px-6 py-3">Kategori</th>
                    <th class="px-6 py-3">Diajukan Oleh</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-cyan-500/15">
                @forelse($disputes as $dispute)
                    <tr class="transition-colors">
                        <td class="px-6 py-3.5 font-mono text-xs font-semibold text-cyan-400">{{ $dispute->transaction->code }}<br><span class="font-sans text-slate-300 font-normal">{{ $dispute->transaction->title }}</span></td>
                        <td class="px-6 py-3.5 text-slate-100">{{ $dispute->category }}</td>
                        <td class="px-6 py-3.5 text-slate-300">{{ $dispute->opener->name }}</td>
                        <td class="px-6 py-3.5"><x-status-badge :status="$dispute->status" /></td>
                        <td class="px-6 py-3.5 text-right">
                            <a href="{{ route('disputes.show', $dispute) }}" class="text-cyan-400 font-semibold hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-slate-400">Belum ada pengajuan refund.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-cyan-500/15">{{ $disputes->links() }}</div>
</div>
@endsection
