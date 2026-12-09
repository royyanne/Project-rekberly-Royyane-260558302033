@extends('layouts.app')

@section('title', "Detail Pengguna: {$user->name} — REKBERLY")
@section('header', 'Detail Pengguna')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl border border-slate-700 bg-slate-900 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
            &larr; Kembali ke Manajemen Pengguna
        </a>
    </div>

    <!-- Profil Ringkas & Aksi Status -->
    <div class="bg-slate-900/90 rounded-2xl border border-indigo-500/30 shadow-lg shadow-black/20 p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-indigo-500/15 text-indigo-300 border border-indigo-500/30">
                    {{ $user->role->label() }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $user->is_active ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border-rose-500/30' }}">
                    {{ $user->is_active ? 'Aktif' : 'Diblokir' }}
                </span>
                <span class="text-xs text-slate-400">Bergabung {{ $user->created_at->format('d M Y') }}</span>
            </div>
            <h2 class="text-2xl font-extrabold text-slate-100">{{ $user->name }}</h2>
            <div class="flex flex-wrap gap-x-6 gap-y-1 text-xs text-slate-400">
                <span>Email: <strong class="text-slate-200">{{ $user->email }}</strong></span>
                <span>WhatsApp: <strong class="text-slate-200">{{ $user->phone ?? '-' }}</strong></span>
            </div>
            @if($user->default_address)
                <p class="text-xs text-slate-400 pt-1">
                    Alamat Default: <span class="text-slate-200">{{ $user->default_address }}</span>
                </p>
            @endif
        </div>

        @if($user->id !== auth()->id() && ! $user->isAdmin())
            <div class="flex flex-col gap-2 shrink-0">
                <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    @csrf
                    <input name="reason" type="text" required placeholder="Alasan blokir / buka blokir..." class="rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-xs w-full sm:w-56">
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $user->is_active ? 'bg-amber-500 hover:bg-amber-400 text-slate-950' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                        {{ $user->is_active ? 'Blokir Akun' : 'Buka Blokir' }}
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm-message="Yakin ingin menghapus akun {{ $user->name }}?" onsubmit="return confirm(this.dataset.confirmMessage)" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    @csrf
                    @method('DELETE')
                    <input name="reason" type="text" required placeholder="Alasan penghapusan akun..." class="rounded-xl border border-rose-500/30 bg-slate-950 text-slate-100 px-3.5 py-2 text-xs w-full sm:w-56">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">
                        Hapus Akun
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- KPI Ringkasan Aktivitas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-4">
            <p class="text-xs font-semibold text-slate-400">Total Transaksi</p>
            <p class="text-2xl font-extrabold text-slate-100 tabular-nums mt-1">{{ $stats['total_transactions'] }}</p>
        </div>
        <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-4">
            <p class="text-xs font-semibold text-slate-400">Transaksi Selesai</p>
            <p class="text-2xl font-extrabold text-emerald-400 tabular-nums mt-1">{{ $stats['completed_transactions'] }}</p>
        </div>
        <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-4">
            <p class="text-xs font-semibold text-slate-400">Pengajuan Refund</p>
            <p class="text-2xl font-extrabold text-rose-400 tabular-nums mt-1">{{ $stats['dispute_count'] }}</p>
        </div>
        <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-4">
            <p class="text-xs font-semibold text-slate-400">Volume Selesai</p>
            <p class="text-xl font-extrabold text-indigo-400 tabular-nums mt-1">Rp {{ number_format($stats['total_volume'], 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Rekening Bank / E-Wallet -->
        <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-5 space-y-4 h-fit">
            <h3 class="font-bold text-slate-100 text-sm">Rekening Bank & E-Wallet Tersimpan</h3>
            @forelse($user->bankAccounts as $account)
                <div class="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 space-y-1 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-100">{{ $account->bank_name }}</span>
                        @if($account->is_primary)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">Utama</span>
                        @endif
                    </div>
                    <p class="font-mono text-indigo-300 font-semibold">{{ $account->account_number }}</p>
                    <p class="text-slate-400">a.n. {{ $account->account_holder_name }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada rekening bank atau e-wallet tersimpan.</p>
            @endforelse

            @if($trustSummary)
                <div class="pt-4 border-t border-slate-800 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-slate-100 text-sm">Reputasi Penjual</h3>
                        <span class="text-xs font-bold text-amber-400">
                            &#9733; {{ $trustSummary['average_rating'] !== null ? number_format($trustSummary['average_rating'], 1) : 'Baru' }} ({{ $trustSummary['review_count'] }} Ulasan)
                        </span>
                    </div>
                    @forelse($reviews as $review)
                        <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800 text-xs space-y-1">
                            <div class="flex justify-between">
                                <span class="font-semibold text-slate-200">{{ $review->buyer->name }}</span>
                                <span class="text-amber-400 font-bold">&#9733; {{ $review->rating }}/5</span>
                            </div>
                            @if($review->comment)
                                <p class="text-slate-400">"{{ $review->comment }}"</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada ulasan pembeli.</p>
                    @endforelse
                </div>
            @endif
        </div>

        <!-- Riwayat Transaksi Terkait -->
        <div class="lg:col-span-2 bg-slate-900/90 rounded-2xl border border-slate-800 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between">
                <h3 class="font-bold text-slate-100 text-sm">Riwayat Transaksi Terkait (15 Terbaru)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-800/60 text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">Total</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-indigo-500/10 transition-colors">
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-300">{{ $tx->code }}</td>
                                <td class="px-5 py-3.5 font-medium text-slate-100">{{ $tx->title }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-400">
                                    {{ $tx->seller_id === $user->id ? 'Penjual' : 'Pembeli' }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold tabular-nums text-slate-100">{{ $tx->formattedTotalAmount() }}</td>
                                <td class="px-5 py-3.5"><x-status-badge :status="$tx->status" /></td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.transactions.show', $tx) }}" class="text-indigo-400 font-semibold hover:underline text-xs">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-xs text-slate-400">Pengguna ini belum memiliki transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
