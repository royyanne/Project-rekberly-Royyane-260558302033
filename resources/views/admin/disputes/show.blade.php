@extends('layouts.app')

@section('title', "Admin Pengajuan Refund #{$dispute->id} — REKBERLY")
@section('header', "Detail Refund #{$dispute->id}")

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="hud-card p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-cyan-400">{{ $dispute->transaction->code }}</p>
                    <h2 class="text-xl font-bold text-slate-100">{{ $dispute->category }}</h2>
                    <p class="text-xs text-slate-400 mt-1">Pelapor: {{ $dispute->opener->name }}</p>
                </div>
                <x-status-badge :status="$dispute->status" />
            </div>
            <p class="text-sm text-slate-300 whitespace-pre-line">{{ $dispute->description }}</p>

            @if($dispute->evidence_paths)
                <div class="pt-3 border-t border-slate-800">
                    <p class="text-xs font-semibold text-slate-400 uppercase mb-2">Bukti Pendukung</p>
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

        <div class="hud-card p-6 space-y-4">
            <h3 class="font-bold text-slate-100">Diskusi &amp; Bukti Lanjutan</h3>
            <div class="space-y-3">
                @forelse($dispute->messages as $msg)
                    <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 text-sm">
                        <div class="flex justify-between text-xs text-slate-400 mb-1">
                            <span class="font-semibold text-slate-200">{{ $msg->user?->name ?? 'Pengguna Terhapus' }} ({{ $msg->user?->role?->label() ?? '-' }})</span>
                            <span>{{ $msg->created_at->format('d M Y H:i') }}</span>
                        </div>
                        <p class="text-slate-300 whitespace-pre-line">{{ $msg->message }}</p>
                        @if($msg->attachment_path)
                            <a href="{{ route('disputes.evidence', [$dispute, basename($msg->attachment_path)]) }}" target="_blank" class="inline-block mt-2 text-xs font-semibold text-cyan-400 hover:underline">
                                Lihat Lampiran
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada pesan diskusi lanjutan.</p>
                @endforelse
            </div>

            @if(! $dispute->status->isResolved())
                <form method="POST" action="{{ route('disputes.messages.store', $dispute) }}" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-slate-800">
                    @csrf
                    <textarea name="message" rows="2" required placeholder="Tulis tanggapan atau permintaan klarifikasi untuk penjual/pembeli..." class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm"></textarea>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <input name="attachment" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="text-xs rounded-lg border border-slate-700 bg-slate-950 text-slate-300 px-2 py-1.5">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">Kirim Pesan Admin</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="hud-card p-6 space-y-4">
            <h3 class="font-bold text-slate-100">Keputusan Administrator</h3>
            @if($dispute->status->isResolved())
                <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-sm space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-emerald-300">Keputusan Final: {{ $dispute->status->label() }}</span>
                        @if($dispute->resolved_at)
                            <span class="text-xs text-slate-400">{{ $dispute->resolved_at->format('d M Y H:i') }} {{ $dispute->resolver ? 'oleh '.$dispute->resolver->name : '' }}</span>
                        @endif
                    </div>
                    @if($dispute->buyer_refund_amount !== null && $dispute->seller_payout_amount !== null)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 text-xs">
                            <div class="p-2.5 rounded-lg bg-slate-950/70 border border-cyan-500/25">
                                <p class="text-slate-400">Refund Parsial Pembeli</p>
                                <p class="font-bold text-cyan-300 tabular-nums mt-0.5">Rp {{ number_format((float) $dispute->buyer_refund_amount, 0, ',', '.') }}</p>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-950/70 border border-emerald-500/25">
                                <p class="text-slate-400">Pencairan Parsial Penjual</p>
                                <p class="font-bold text-emerald-300 tabular-nums mt-0.5">Rp {{ number_format((float) $dispute->seller_payout_amount, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    @endif
                    @if($dispute->resolution_decision)
                        <p class="text-slate-100 whitespace-pre-line">{{ $dispute->resolution_decision }}</p>
                    @endif
                    @if($dispute->admin_notes)
                        <p class="text-xs text-slate-300 border-t border-emerald-500/20 pt-2">Catatan Admin: {{ $dispute->admin_notes }}</p>
                    @endif
                </div>
            @else
                <p class="text-xs text-amber-300 bg-amber-500/15 border border-amber-500/30 rounded-xl p-3">
                    Catatan: Perubahan status ke Refund Pending / Resolved tidak otomatis mentransfer dana nyata. Refund nyata hanya dilakukan melalui mekanisme resmi penyedia pembayaran.
                </p>
                <form
                    method="POST"
                    action="{{ route('admin.disputes.resolve', $dispute) }}"
                    class="space-y-4"
                    x-data="{
                        status: @js(old('status', $dispute->status->value === 'OPEN' ? 'UNDER_REVIEW' : $dispute->status->value)),
                        totalPool: {{ (float) $dispute->transaction->total_amount }},
                        buyerRefund: @js((string) old('buyer_refund_amount', '')),
                        get sellerShare() {
                            const val = Number(this.buyerRefund);
                            if (!Number.isFinite(val) || val <= 0 || val >= this.totalPool) return 0;
                            return Math.max(0, this.totalPool - val);
                        },
                        formatRp(v) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(Math.max(0, v)));
                        }
                    }"
                >
                    @csrf
                    <div>
                        <label for="dispute_status" class="block text-sm font-medium text-slate-300 mb-1">Status Pengajuan Refund</label>
                        <select id="dispute_status" name="status" x-model="status" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
                            <option value="UNDER_REVIEW">Dalam Peninjauan Admin</option>
                            <option value="RESOLVED_BUYER">Selesai (Memihak Pembeli -> Refund Pending)</option>
                            <option value="RESOLVED_SELLER">Selesai (Memihak Penjual -> Completed)</option>
                            <option value="RESOLVED_PARTIAL">Selesai (Refund Parsial -> Bagi Dana Pembeli &amp; Penjual)</option>
                            <option value="CLOSED">Ditutup</option>
                        </select>
                    </div>
                    <div x-show="status === 'RESOLVED_PARTIAL'" x-cloak class="p-4 rounded-xl bg-cyan-500/10 border border-cyan-500/30 space-y-3">
                        <div>
                            <label for="buyer_refund_amount" class="block text-xs font-semibold text-cyan-300 mb-1">
                                Nominal Refund Parsial untuk Pembeli (Rp) — Maks. &lt; {{ $dispute->transaction->formattedTotalAmount() }}
                            </label>
                            <input
                                id="buyer_refund_amount"
                                name="buyer_refund_amount"
                                type="number"
                                min="1"
                                max="{{ max(1, (int) floor((float) $dispute->transaction->total_amount) - 1) }}"
                                step="1"
                                x-model="buyerRefund"
                                :required="status === 'RESOLVED_PARTIAL'"
                                placeholder="Contoh: {{ max(1, (int) round((float) $dispute->transaction->total_amount / 2)) }}"
                                class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm tabular-nums"
                            >
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div class="p-2.5 rounded-lg bg-slate-950/80 border border-slate-800">
                                <p class="text-slate-400">Refund Pembeli</p>
                                <p class="font-bold text-cyan-300 tabular-nums" x-text="formatRp(Number(buyerRefund) || 0)">Rp 0</p>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-950/80 border border-slate-800">
                                <p class="text-slate-400">Sisa Pencairan Penjual</p>
                                <p class="font-bold text-emerald-300 tabular-nums" x-text="formatRp(sellerShare)">Rp 0</p>
                            </div>
                        </div>
                    </div>
                    <div>
                        <label for="admin_notes" class="block text-sm font-medium text-slate-300 mb-1">Catatan Admin</label>
                        <textarea id="admin_notes" name="admin_notes" rows="2" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm">{{ old('admin_notes', $dispute->admin_notes) }}</textarea>
                    </div>
                    <div>
                        <label for="resolution_decision" class="block text-sm font-medium text-slate-300 mb-1">
                            Keputusan Resmi
                            <span x-show="status === 'UNDER_REVIEW'" x-cloak class="text-xs text-slate-400 font-normal">(Opsional saat Dalam Peninjauan)</span>
                        </label>
                        <textarea id="resolution_decision" name="resolution_decision" rows="3" :required="status !== 'UNDER_REVIEW'" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm">{{ old('resolution_decision', $dispute->resolution_decision) }}</textarea>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                        Simpan Keputusan & Catat Audit Log
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="hud-card p-5 h-fit space-y-3 text-sm text-slate-300">
        <h3 class="font-bold text-slate-100">Info Transaksi</h3>
        <p><span class="text-slate-400">Kode:</span> <span class="font-mono font-semibold text-cyan-400">{{ $dispute->transaction->code }}</span></p>
        <p><span class="text-slate-400">Total:</span> <strong class="text-slate-100">{{ $dispute->transaction->formattedTotalAmount() }}</strong></p>
        <p><span class="text-slate-400">Penjual:</span> <span class="text-slate-200">{{ $dispute->transaction->seller->name }}</span></p>
        <p><span class="text-slate-400">Pembeli:</span> <span class="text-slate-200">{{ $dispute->transaction->buyer?->name ?? $dispute->transaction->buyer_name }}</span></p>
    </div>
</div>
@endsection
