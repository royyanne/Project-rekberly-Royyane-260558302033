@extends('layouts.app')

@section('title', 'Pencairan & Refund — REKBERLY')
@section('header', 'Manajemen Pencairan & Refund')

@section('content')
<div class="space-y-4">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm">
            <option value="">Semua Status</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </form>

    <div class="hud-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3">Transaksi</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Penerima</th>
                        <th class="px-5 py-3">Rekening Tujuan</th>
                        <th class="px-5 py-3">Nominal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @forelse($payouts as $payout)
                        <tr class="align-top transition-colors">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold">
                                @if($payout->transaction)
                                    <a href="{{ route('admin.transactions.show', $payout->transaction) }}" class="text-cyan-400 hover:underline">
                                        {{ $payout->transaction->code }}
                                    </a>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5"><x-status-badge :status="$payout->type" /></td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-100">{{ $payout->recipient?->name ?? 'Pengguna Terhapus' }}</p>
                                <p class="text-xs text-slate-400">{{ $payout->recipient?->email ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                @if($payout->bankAccount)
                                    <p class="font-semibold text-slate-100">{{ $payout->bankAccount->bank_name }}</p>
                                    <p class="font-mono text-cyan-300">{{ $payout->bankAccount->account_number }}</p>
                                    <p class="text-slate-400">a.n. {{ $payout->bankAccount->account_holder_name }}</p>
                                @else
                                    <span class="text-amber-400 font-semibold">Belum ada rekening</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-bold text-slate-100 tabular-nums">{{ $payout->formattedAmount() }}</td>
                            <td class="px-5 py-3.5 space-y-1">
                                <x-status-badge :status="$payout->status" />
                                @if($payout->reference)
                                    <p class="text-[11px] font-mono text-slate-400 mt-1">Ref: {{ $payout->reference }}</p>
                                @endif
                                @if($payout->isConfirmedByRecipient())
                                    <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[10px] font-bold">
                                        Dikonfirmasi Penerima ({{ $payout->recipient_confirmed_at->format('d/m H:i') }})
                                    </span>
                                @elseif($payout->isReportedByRecipient())
                                    <div class="p-1.5 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-300 text-[10px]">
                                        <p class="font-bold">Dilaporkan Belum Masuk</p>
                                        <p class="text-amber-200/90 mt-0.5">{{ $payout->recipient_report_reason }}</p>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-y-2">
                                @if($payout->status->value === 'PENDING')
                                    <button type="button" onclick="document.getElementById('payout-modal-{{ $payout->id }}').classList.remove('hidden')" class="hud-btn px-3 py-1.5 rounded-lg bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-xs font-bold">
                                        Tandai Sudah Ditransfer
                                    </button>

                                    <!-- Modal Upload Bukti Transfer -->
                                    <div id="payout-modal-{{ $payout->id }}" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4 text-left">
                                        <div class="hud-card hud-modal-panel max-w-md w-full p-6 space-y-4">
                                            <div class="flex items-center justify-between">
                                                <h3 class="font-bold text-[#00F0FF]">Konfirmasi Transfer {{ $payout->transaction->code }}</h3>
                                                <button type="button" onclick="document.getElementById('payout-modal-{{ $payout->id }}').classList.add('hidden')" class="text-[#94A3B8] hover:text-[#00F0FF] text-lg" aria-label="Tutup modal konfirmasi transfer">&times;</button>
                                            </div>
                                            <div class="p-3 rounded-xl bg-[#080E1A] border border-cyan-500/20 text-xs space-y-1 text-[#CBD5E1]">
                                                <p><span class="text-[#94A3B8]">Penerima:</span> <strong class="text-[#F8FAFC]">{{ $payout->recipient->name }}</strong></p>
                                                <p><span class="text-[#94A3B8]">Nominal:</span> <strong class="text-[#10B981]">{{ $payout->formattedAmount() }}</strong></p>
                                                @if($payout->bankAccount)
                                                    <p><span class="text-[#94A3B8]">Rekening:</span> {{ $payout->bankAccount->bank_name }} - {{ $payout->bankAccount->account_number }} ({{ $payout->bankAccount->account_holder_name }})</p>
                                                @endif
                                            </div>
                                            <form method="POST" action="{{ route('admin.payouts.process', $payout) }}" enctype="multipart/form-data" class="space-y-3">
                                                @csrf
                                                <div>
                                                    <label for="payout-ref-{{ $payout->id }}" class="block text-xs font-medium text-[#CBD5E1] mb-1">Referensi Transfer</label>
                                                    <input id="payout-ref-{{ $payout->id }}" name="reference" type="text" required placeholder="TRF-20261130-001" class="w-full rounded-xl px-3 py-2 text-sm">
                                                </div>
                                                <div>
                                                    <label for="payout-proof-{{ $payout->id }}" class="block text-xs font-medium text-[#CBD5E1] mb-1">Bukti Transfer (JPG/PNG/WEBP/PDF, maks 2MB)</label>
                                                    <input id="payout-proof-{{ $payout->id }}" name="proof" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-xl px-3 py-2 text-xs">
                                                </div>
                                                <div>
                                                    <label for="payout-notes-{{ $payout->id }}" class="block text-xs font-medium text-[#CBD5E1] mb-1">Catatan (Opsional)</label>
                                                    <textarea id="payout-notes-{{ $payout->id }}" name="notes" rows="2" placeholder="Catatan transfer admin..." class="w-full rounded-xl px-3 py-2 text-sm"></textarea>
                                                </div>
                                                <div class="flex justify-end gap-2 pt-2">
                                                    <button type="button" onclick="document.getElementById('payout-modal-{{ $payout->id }}').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-cyan-500/30 text-xs font-semibold text-[#94A3B8] hover:text-[#F8FAFC]">Batal</button>
                                                    <button type="submit" class="hud-btn px-4 py-2 rounded-xl bg-[#10B981] text-slate-950 text-xs font-extrabold hover:brightness-110">Simpan &amp; Tandai Ditransfer</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @elseif($payout->proof_path)
                                    <a href="{{ route('admin.payouts.proof', $payout) }}" target="_blank" class="text-xs font-semibold text-cyan-400 hover:underline">
                                        Lihat Bukti
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-400">Belum ada antrean pencairan atau refund.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-cyan-500/15">{{ $payouts->links() }}</div>
    </div>
</div>
@endsection
