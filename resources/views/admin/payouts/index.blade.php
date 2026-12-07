@extends('layouts.app')

@section('title', 'Pencairan & Refund — REKBERLY')
@section('header', 'Manajemen Pencairan & Refund')

@section('content')
<div class="space-y-4">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <select name="status" onchange="this.form.submit()" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
            <option value="">Semua Status</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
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
                <tbody class="divide-y divide-slate-100">
                    @forelse($payouts as $payout)
                        <tr class="hover:bg-slate-50 align-top">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold">
                                <a href="{{ route('admin.transactions.show', $payout->transaction) }}" class="text-blue-600 hover:underline">
                                    {{ $payout->transaction->code }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5"><x-status-badge :status="$payout->type" /></td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-900">{{ $payout->recipient->name }}</p>
                                <p class="text-xs text-slate-500">{{ $payout->recipient->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                @if($payout->bankAccount)
                                    <p class="font-semibold text-slate-900">{{ $payout->bankAccount->bank_name }}</p>
                                    <p class="font-mono text-slate-700">{{ $payout->bankAccount->account_number }}</p>
                                    <p class="text-slate-500">a.n. {{ $payout->bankAccount->account_holder_name }}</p>
                                @else
                                    <span class="text-amber-400 font-semibold">Belum ada rekening</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-bold text-slate-900">{{ $payout->formattedAmount() }}</td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :status="$payout->status" />
                                @if($payout->reference)
                                    <p class="text-[11px] font-mono text-slate-500 mt-1">Ref: {{ $payout->reference }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right space-y-2">
                                @if($payout->status->value === 'PENDING')
                                    <button type="button" onclick="document.getElementById('payout-modal-{{ $payout->id }}').classList.remove('hidden')" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">
                                        Tandai Sudah Ditransfer
                                    </button>

                                    <!-- Modal Upload Bukti Transfer -->
                                    <div id="payout-modal-{{ $payout->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 text-left">
                                        <div class="animate-modal-zoom bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 space-y-4 shadow-2xl">
                                            <div class="flex items-center justify-between">
                                                <h3 class="font-bold text-slate-900">Konfirmasi Transfer {{ $payout->transaction->code }}</h3>
                                                <button type="button" onclick="document.getElementById('payout-modal-{{ $payout->id }}').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                                            </div>
                                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                                                <p><span class="text-slate-500">Penerima:</span> <strong>{{ $payout->recipient->name }}</strong></p>
                                                <p><span class="text-slate-500">Nominal:</span> <strong>{{ $payout->formattedAmount() }}</strong></p>
                                                @if($payout->bankAccount)
                                                    <p><span class="text-slate-500">Rekening:</span> {{ $payout->bankAccount->bank_name }} - {{ $payout->bankAccount->account_number }} ({{ $payout->bankAccount->account_holder_name }})</p>
                                                @endif
                                            </div>
                                            <form method="POST" action="{{ route('admin.payouts.process', $payout) }}" enctype="multipart/form-data" class="space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Referensi Transfer</label>
                                                    <input name="reference" type="text" required placeholder="TRF-20261130-001" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Bukti Transfer (JPG/PNG/WEBP/PDF, maks 2MB)</label>
                                                    <input name="proof" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-700 mb-1">Catatan (Opsional)</label>
                                                    <textarea name="notes" rows="2" placeholder="Catatan transfer admin..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                                                </div>
                                                <div class="flex justify-end gap-2 pt-2">
                                                    <button type="button" onclick="document.getElementById('payout-modal-{{ $payout->id }}').classList.add('hidden')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700">Batal</button>
                                                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Simpan & Tandai Ditransfer</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @elseif($payout->proof_path)
                                    <a href="{{ route('admin.payouts.proof', $payout) }}" target="_blank" class="text-xs font-semibold text-blue-600 hover:underline">
                                        Lihat Bukti
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada antrean pencairan atau refund.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $payouts->links() }}</div>
    </div>
</div>
@endsection
