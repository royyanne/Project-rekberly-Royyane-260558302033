@extends('layouts.app')

@section('title', 'Riwayat Pencairan Dana — REKBERLY')
@section('header', 'Riwayat Pencairan Dana')

@section('content')
<div class="space-y-6">
    <!-- Rekening & E-Wallet Pencairan Utama (Seller) -->
    <div class="bg-slate-900/90 rounded-2xl border border-emerald-500/30 shadow-lg shadow-black/20 p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-800 pb-4">
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">Pencairan Dana Penjual</span>
            <h2 class="text-lg font-extrabold text-slate-100 mt-0.5">Rekening & E-Wallet Pencairan Utama</h2>
            <p class="text-xs text-slate-400 mt-0.5">Digunakan Admin sebagai rekening tujuan transfer saat transaksi selesai dan dana dicairkan ke Anda.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($bankAccounts as $account)
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 via-emerald-700 to-teal-600 text-white p-5 shadow-md shadow-emerald-950/40 flex flex-col justify-between min-h-[160px]">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-6 rounded-md bg-amber-300/90 border border-amber-200/80 flex items-center justify-center">
                                <div class="w-5 h-3.5 border border-amber-700/40 rounded-xs"></div>
                            </div>
                            <span class="text-sm font-extrabold tracking-wide">{{ $account->bank_name }}</span>
                        </div>
                        @if($account->is_primary)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/20 text-white border border-white/30">
                                Utama
                            </span>
                        @endif
                    </div>

                    <div class="my-4">
                        <p class="font-mono text-lg font-bold tracking-widest tabular-nums">{{ $account->account_number }}</p>
                        <p class="text-xs text-emerald-100 uppercase tracking-wider mt-1">a.n. {{ $account->account_holder_name }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-white/15">
                        @if(! $account->is_primary)
                            <form method="POST" action="{{ route('profile.bank-accounts.primary', $account) }}" onsubmit="const pwd = window.prompt('Masukkan kata sandi akun Anda untuk menjadikan rekening ini sebagai rekening utama:'); if (!pwd) return false; this.querySelector('input[name=current_password]').value = pwd; return true;">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="current_password" value="">
                                <button type="submit" class="px-3 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-white text-xs font-semibold transition">
                                    Jadikan Utama
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('profile.bank-accounts.destroy', $account) }}" onsubmit="const pwd = window.prompt('Masukkan kata sandi akun Anda untuk menghapus rekening {{ $account->bank_name }} ({{ $account->account_number }}):'); if (!pwd) return false; this.querySelector('input[name=current_password]').value = pwd; return true;">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="current_password" value="">
                            <button type="submit" class="px-3 py-1 rounded-lg bg-rose-500/80 hover:bg-rose-500 text-white text-xs font-semibold transition">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 p-6 rounded-2xl bg-emerald-500/10 border border-dashed border-emerald-500/30 text-center text-sm text-slate-300">
                    Belum ada Rekening Bank atau E-Wallet pencairan tersimpan. Tambahkan di bawah ini agar Admin dapat mencairkan dana penjualan Anda.
                </div>
            @endforelse
        </div>

        <form method="POST" action="{{ route('profile.bank-accounts.store') }}" class="p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-4">
            @csrf
            <h3 class="text-sm font-bold text-slate-100">Tambah Rekening Bank / E-Wallet Pencairan</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label for="bank_name" class="block text-xs font-semibold text-slate-300 mb-1">Bank / E-Wallet</label>
                    <select id="bank_name" name="bank_name" required class="w-full rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3 py-2.5 text-sm">
                        <option value="">Pilih Bank / E-Wallet</option>
                        @foreach(['BCA', 'BRI', 'Mandiri', 'BNI', 'Seabank', 'Jago', 'DANA', 'GoPay', 'OVO', 'ShopeePay'] as $provider)
                            <option value="{{ $provider }}">{{ $provider }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="account_number" class="block text-xs font-semibold text-slate-300 mb-1">Nomor Rekening / HP E-Wallet</label>
                    <input id="account_number" name="account_number" type="text" required placeholder="Contoh: 081234567890" class="w-full rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="account_holder_name" class="block text-xs font-semibold text-slate-300 mb-1">Nama Pemilik Rekening</label>
                    <input id="account_holder_name" name="account_holder_name" type="text" required placeholder="Sesuai buku tabungan / akun" class="w-full rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="bank_current_password" class="block text-xs font-semibold text-slate-300 mb-1">Konfirmasi Kata Sandi</label>
                    <input id="bank_current_password" name="current_password" type="password" autocomplete="current-password" required placeholder="Kata sandi akun Anda" class="w-full rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3 py-2.5 text-sm">
                </div>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <label for="seller_bank_is_primary" class="inline-flex items-center gap-2 text-xs font-medium text-slate-300">
                    <input id="seller_bank_is_primary" type="checkbox" name="is_primary" value="1" class="rounded border-slate-600 bg-slate-900 text-emerald-500">
                    <span>Jadikan Rekening Pencairan Utama</span>
                </label>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 active:scale-95 transition">
                    + Simpan Rekening Pencairan
                </button>
            </div>
        </form>
    </div>

    <div class="hud-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Kode Transaksi</th>
                        <th class="px-6 py-3">Jenis</th>
                        <th class="px-6 py-3">Rekening Tujuan</th>
                        <th class="px-6 py-3">Nominal</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Referensi &amp; Waktu</th>
                        <th class="px-6 py-3 text-right">Bukti &amp; Konfirmasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @forelse($payouts as $payout)
                        <tr x-data="{ confirmOpen: false, reportOpen: false }" class="hover:bg-emerald-500/10 transition-colors">
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold">
                                <a href="{{ route('seller.transactions.show', $payout->transaction) }}" class="text-emerald-400 hover:underline">
                                    {{ $payout->transaction->code }}
                                </a>
                            </td>
                            <td class="px-6 py-3.5"><x-status-badge :status="$payout->type" /></td>
                            <td class="px-6 py-3.5 text-xs">
                                @if($payout->bankAccount)
                                    <p class="font-semibold text-slate-100">{{ $payout->bankAccount->bank_name }} — {{ $payout->bankAccount->account_number }}</p>
                                    <p class="text-slate-400">a.n. {{ $payout->bankAccount->account_holder_name }}</p>
                                @else
                                    <span class="text-amber-400 font-semibold">Belum ada rekening</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 font-bold text-slate-100 tabular-nums">{{ $payout->formattedAmount() }}</td>
                            <td class="px-6 py-3.5 space-y-1">
                                <x-status-badge :status="$payout->status" />
                                @if($payout->isConfirmedByRecipient())
                                    <p class="text-[11px] font-semibold text-emerald-400">Dikonfirmasi Diterima</p>
                                @elseif($payout->isReportedByRecipient())
                                    <p class="text-[11px] font-semibold text-amber-400">Kendala Dilaporkan</p>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-xs text-slate-300">
                                @if($payout->reference)
                                    <p class="font-mono font-semibold text-slate-100">{{ $payout->reference }}</p>
                                @endif
                                <p>{{ $payout->processed_at ? $payout->processed_at->format('d M Y H:i') : '-' }}</p>
                                @if($payout->isConfirmedByRecipient())
                                    <p class="text-[11px] text-emerald-400/90">Diterima: {{ $payout->recipient_confirmed_at->format('d M Y H:i') }}</p>
                                @elseif($payout->isReportedByRecipient())
                                    <p class="text-[11px] text-amber-300/90 max-w-[200px] truncate" title="{{ $payout->recipient_report_reason }}">Lapor: {{ $payout->recipient_report_reason }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    @if($payout->proof_path)
                                        <a href="{{ route('seller.payouts.proof', $payout) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 text-xs font-semibold hover:bg-cyan-500/25">
                                            Bukti
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">Belum tersedia</span>
                                    @endif

                                    @can('confirmReceipt', $payout)
                                        <button type="button" @click="confirmOpen = true" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500 transition">
                                            Konfirmasi Diterima
                                        </button>
                                    @endcan

                                    @can('reportIssue', $payout)
                                        <button type="button" @click="reportOpen = true" class="px-2.5 py-1.5 rounded-lg border border-amber-500/40 bg-amber-500/10 text-amber-300 text-xs font-semibold hover:bg-amber-500/20 transition">
                                            Lapor Kendala
                                        </button>
                                    @endcan
                                </div>

                                @can('confirmReceipt', $payout)
                                    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4 text-left">
                                        <div class="hud-card hud-modal-panel max-w-md w-full p-6 space-y-4">
                                            <h4 class="text-base font-extrabold text-emerald-300">Konfirmasi Dana Diterima</h4>
                                            <p class="text-xs text-slate-300">Konfirmasi bahwa dana sebesar <strong>{{ $payout->formattedAmount() }}</strong> ({{ $payout->transaction->code }}) sudah masuk ke rekening Anda.</p>
                                            <form method="POST" action="{{ route('seller.payouts.confirm', $payout) }}" class="space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-300 mb-1">Catatan (Opsional)</label>
                                                    <input name="notes" type="text" placeholder="Dana sudah masuk dengan sesuai" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                                                </div>
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" @click="confirmOpen = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300">Batal</button>
                                                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-extrabold hover:bg-emerald-500">Ya, Dana Sudah Masuk</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endcan

                                @can('reportIssue', $payout)
                                    <div x-show="reportOpen" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4 text-left">
                                        <div class="hud-card hud-card-amber hud-modal-panel max-w-md w-full p-6 space-y-4">
                                            <h4 class="text-base font-extrabold text-amber-300">Laporkan Kendala Pencairan</h4>
                                            <p class="text-xs text-slate-300">Laporkan kepada Admin jika dana sebesar <strong>{{ $payout->formattedAmount() }}</strong> belum masuk atau tidak sesuai.</p>
                                            <form method="POST" action="{{ route('seller.payouts.report', $payout) }}" class="space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block text-xs font-medium text-slate-300 mb-1">Detail Kendala (Wajib, min 10 karakter)</label>
                                                    <textarea name="reason" rows="3" required minlength="10" placeholder="Jelaskan kendala pencairan yang Anda alami..." class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs"></textarea>
                                                </div>
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" @click="reportOpen = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300">Batal</button>
                                                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:brightness-110">Kirim Laporan</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-400">Belum ada riwayat pencairan dana.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-cyan-500/15">{{ $payouts->links() }}</div>
    </div>
</div>
@endsection
