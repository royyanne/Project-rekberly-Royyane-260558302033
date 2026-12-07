@extends('layouts.app')

@section('title', "Admin Pengajuan Refund #{$dispute->id} — REKBERLY")
@section('header', "Detail Refund #{$dispute->id}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-slate-500">{{ $dispute->transaction->code }}</p>
                    <h2 class="text-xl font-bold text-slate-900">{{ $dispute->category }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Pelapor: {{ $dispute->opener->name }}</p>
                </div>
                <x-status-badge :status="$dispute->status" />
            </div>
            <p class="text-sm text-slate-700 whitespace-pre-line">{{ $dispute->description }}</p>

            @if($dispute->evidence_paths)
                <div class="pt-3 border-t border-slate-100">
                    <p class="text-xs font-semibold text-slate-600 uppercase mb-2">Bukti Pendukung</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($dispute->evidence_paths as $idx => $path)
                            <a href="{{ route('disputes.evidence', [$dispute, basename($path)]) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-blue-500/15 border border-blue-500/30 hover:bg-blue-500/25 text-xs font-semibold text-blue-300 transition">
                                Bukti #{{ $idx + 1 }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h3 class="font-bold text-slate-900">Keputusan Administrator</h3>
            <p class="text-xs text-amber-300 bg-amber-500/15 border border-amber-500/30 rounded-xl p-3">
                Catatan: Perubahan status ke Refund Pending / Resolved tidak otomatis mentransfer dana nyata. Refund nyata hanya dilakukan melalui mekanisme resmi penyedia pembayaran.
            </p>
            <form method="POST" action="{{ route('admin.disputes.resolve', $dispute) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Status Pengajuan Refund</label>
                    <select name="status" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                        <option value="UNDER_REVIEW" @selected($dispute->status->value === 'UNDER_REVIEW')>Dalam Peninjauan Admin</option>
                        <option value="RESOLVED_BUYER" @selected($dispute->status->value === 'RESOLVED_BUYER')>Selesai (Memihak Pembeli -> Refund Pending)</option>
                        <option value="RESOLVED_SELLER" @selected($dispute->status->value === 'RESOLVED_SELLER')>Selesai (Memihak Penjual -> Completed)</option>
                        <option value="CLOSED" @selected($dispute->status->value === 'CLOSED')>Ditutup</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Admin</label>
                    <textarea name="admin_notes" rows="2" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('admin_notes', $dispute->admin_notes) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Keputusan Resmi</label>
                    <textarea name="resolution_decision" rows="3" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">{{ old('resolution_decision', $dispute->resolution_decision) }}</textarea>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                    Simpan Keputusan & Catat Audit Log
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 h-fit space-y-3 text-sm">
        <h3 class="font-bold text-slate-900">Info Transaksi</h3>
        <p><span class="text-slate-500">Kode:</span> <span class="font-mono font-semibold">{{ $dispute->transaction->code }}</span></p>
        <p><span class="text-slate-500">Total:</span> <strong>{{ $dispute->transaction->formattedTotalAmount() }}</strong></p>
        <p><span class="text-slate-500">Penjual:</span> {{ $dispute->transaction->seller->name }}</p>
        <p><span class="text-slate-500">Pembeli:</span> {{ $dispute->transaction->buyer?->name ?? $dispute->transaction->buyer_name }}</p>
    </div>
</div>
@endsection
