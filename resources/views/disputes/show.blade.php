@extends('layouts.app')

@section('title', "Detail Refund #{$dispute->id} — REKBERLY")
@section('header', "Detail Refund #{$dispute->id}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-slate-500">{{ $dispute->transaction->code }}</p>
                    <h2 class="text-xl font-bold text-slate-900">{{ $dispute->category }}</h2>
                    <p class="text-xs text-slate-500 mt-1">Diajukan oleh {{ $dispute->opener->name }} pada {{ $dispute->created_at->format('d M Y H:i') }}</p>
                </div>
                <x-status-badge :status="$dispute->status" />
            </div>

            <p class="text-sm text-slate-700 whitespace-pre-line">{{ $dispute->description }}</p>

            @if($dispute->evidence_paths)
                <div class="pt-3 border-t border-slate-100">
                    <p class="text-xs font-semibold text-slate-600 uppercase mb-2">Bukti Lampiran (Privat)</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($dispute->evidence_paths as $idx => $path)
                            <a href="{{ route('disputes.evidence', [$dispute, basename($path)]) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-blue-500/15 border border-blue-500/30 hover:bg-blue-500/25 text-xs font-semibold text-blue-300 transition">
                                Lihat Bukti #{{ $idx + 1 }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($dispute->resolution_decision)
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-sm">
                    <p class="font-bold text-emerald-900">Keputusan Admin</p>
                    <p class="text-emerald-800 mt-1">{{ $dispute->resolution_decision }}</p>
                    @if($dispute->admin_notes)
                        <p class="text-xs text-emerald-700 mt-1">Catatan: {{ $dispute->admin_notes }}</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h3 class="font-bold text-slate-900">Diskusi Pengajuan Refund</h3>
            <div class="space-y-3">
                @forelse($dispute->messages as $msg)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-sm">
                        <div class="flex justify-between text-xs text-slate-500 mb-1">
                            <span class="font-semibold text-slate-800">{{ $msg->user->name }} ({{ $msg->user->role->label() }})</span>
                            <span>{{ $msg->created_at->format('d M Y H:i') }}</span>
                        </div>
                        <p class="text-slate-700">{{ $msg->message }}</p>
                        @if($msg->attachment_path)
                            <a href="{{ route('disputes.evidence', [$dispute, basename($msg->attachment_path)]) }}" target="_blank" class="inline-block mt-2 text-xs font-semibold text-blue-600 hover:underline">
                                Lihat Lampiran
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada pesan balasan.</p>
                @endforelse
            </div>

            @can('reply', $dispute)
                <form method="POST" action="{{ route('disputes.messages.store', $dispute) }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100">
                    @csrf
                    <textarea name="message" rows="2" required placeholder="Tulis tanggapan Anda..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm"></textarea>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <input name="attachment" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="text-xs rounded-lg border px-2 py-1.5">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">Kirim Balasan</button>
                    </div>
                </form>
            @endcan
        </div>
    </div>

        <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-5 h-fit space-y-4 text-sm">
            <h3 class="font-bold text-slate-100">Ringkasan Transaksi</h3>
            <div class="space-y-1.5 text-xs">
                <p><span class="text-slate-400">Judul:</span> <strong class="text-slate-100">{{ $dispute->transaction->title }}</strong></p>
                <p><span class="text-slate-400">Total:</span> <strong class="text-slate-100">{{ $dispute->transaction->formattedTotalAmount() }}</strong></p>
                <p><span class="text-slate-400">Penjual:</span> <span class="text-slate-200">{{ $dispute->transaction->seller->name }}</span></p>
                <p><span class="text-slate-400">Pembeli:</span> <span class="text-slate-200">{{ $dispute->transaction->buyer?->name ?? $dispute->transaction->buyer_name }}</span></p>
            </div>

            @can('cancelByBuyer', $dispute)
                <div x-data="{ confirmOpen: false }" class="pt-4 border-t border-slate-800 space-y-2.5">
                    <p class="text-xs text-slate-400">Masalah sudah selesai dengan Penjual? Anda dapat membatalkan pengajuan refund ini.</p>
                    <button
                        type="button"
                        @click="confirmOpen = true"
                        class="w-full px-4 py-2.5 rounded-xl border border-amber-500/40 bg-amber-500/15 text-amber-300 text-xs font-bold hover:bg-amber-500/25 transition"
                    >
                        Batalkan Pengajuan Refund
                    </button>

                    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
                        <div class="bg-slate-900 rounded-2xl border border-slate-800 max-w-md w-full p-6 space-y-4 shadow-2xl">
                            <h4 class="text-base font-extrabold text-slate-100">Batalkan Pengajuan Refund?</h4>
                            <p class="text-xs text-slate-400 leading-relaxed">
                                Pengajuan refund akan ditutup sebagai dibatalkan oleh Pembeli dan status transaksi <strong class="font-mono text-slate-200">{{ $dispute->transaction->code }}</strong> akan dikembalikan ke alur aktif sebelumnya.
                            </p>
                            <div class="flex justify-end gap-2 pt-1">
                                <button type="button" @click="confirmOpen = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:bg-slate-800">Batal</button>
                                <form method="POST" action="{{ route('buyer.disputes.cancel', $dispute) }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400">
                                        Ya, Batalkan Pengajuan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endcan
        </div>
</div>
@endsection
