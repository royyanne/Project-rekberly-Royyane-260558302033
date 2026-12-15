@extends('layouts.app')

@section('title', 'Verifikasi Pembayaran — CrisPay')
@section('header', 'Verifikasi Pembayaran & Log Webhook')

@section('content')
<div class="space-y-8">
    <!-- Antrean Verifikasi Pembayaran Manual QRIS -->
    <div class="hud-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-800/80 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-slate-100">Antrean Verifikasi Pembayaran (QRIS Manual)</h2>
                <p class="text-xs text-slate-400">Periksa kesesuaian nominal dan bukti transfer sebelum mengonfirmasi lunas.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/15 text-blue-300 border border-blue-500/30">
                {{ $verifyingPayments->count() }} Menunggu
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs">
                    <tr>
                        <th class="px-5 py-3">Transaksi</th>
                        <th class="px-5 py-3">Pembeli</th>
                        <th class="px-5 py-3">Nominal Tagihan</th>
                        <th class="px-5 py-3">Waktu Unggah</th>
                        <th class="px-5 py-3">Bukti Bayar</th>
                        <th class="px-5 py-3 text-right">Keputusan Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @forelse($verifyingPayments as $vp)
                        <tr class="align-top">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.transactions.show', $vp->transaction) }}" class="font-mono text-xs font-bold text-[#00F0FF] hover:underline">
                                    {{ $vp->transaction->code }}
                                </a>
                                <p class="text-xs text-[#94A3B8] mt-0.5">{{ $vp->payment_reference }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-[#F8FAFC]">{{ $vp->payer?->name ?? $vp->transaction->buyer_name }}</p>
                                @if($vp->sender_notes)
                                    <p class="text-xs text-[#94A3B8] mt-0.5">Catatan: {{ $vp->sender_notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-bold text-[#F8FAFC] tabular-nums">{{ $vp->formattedAmount() }}</td>
                            <td class="px-5 py-4 text-xs text-[#94A3B8]">{{ $vp->uploaded_at?->format('d M Y H:i') ?? $vp->created_at->format('d M Y H:i') }}</td>
                            <td class="px-5 py-4">
                                @if($vp->proof_path)
                                    <a href="{{ route('admin.payments.proof', $vp) }}" target="_blank" class="hud-action-btn inline-flex items-center px-3 py-1.5 rounded-lg bg-[#00F0FF]/15 border border-[#00F0FF]/35 text-xs font-semibold text-[#00F0FF] transition">
                                        Lihat Bukti Bayar
                                    </a>
                                @else
                                    <span class="text-xs text-slate-500">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right space-y-2">
                                <form method="POST" action="{{ route('admin.payments.approve', $vp) }}" onsubmit="return confirm('Yakin menyetujui pembayaran {{ $vp->transaction->code }} sebesar {{ $vp->formattedAmount() }} dan menandainya LUNAS?')">
                                    @csrf
                                    <button type="submit" class="hud-btn px-3.5 py-1.5 rounded-lg bg-[#10B981] text-slate-950 text-xs font-extrabold hover:brightness-110">
                                        Terima &amp; Konfirmasi Lunas
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.payments.reject', $vp) }}" class="flex items-center justify-end gap-1.5" onsubmit="return confirm('Yakin ingin menolak bukti pembayaran {{ $vp->transaction->code }}?')">
                                    @csrf
                                    <label for="reject-reason-{{ $vp->id }}" class="sr-only">Alasan penolakan</label>
                                    <input id="reject-reason-{{ $vp->id }}" name="reason" type="text" required placeholder="Alasan penolakan..." class="rounded-lg px-2.5 py-1 text-xs w-40">
                                    <button type="submit" class="hud-btn px-3 py-1 rounded-lg border border-[#F43F5E]/45 text-rose-300 text-xs font-semibold hover:bg-[#F43F5E]/15">
                                        Tolak Bukti Bayar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-[#94A3B8]">Tidak ada bukti pembayaran yang menunggu verifikasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Semua Pembayaran -->
    <div class="hud-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-800/80">
            <h2 class="font-bold text-slate-100">Riwayat Pembayaran</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Referensi</th>
                        <th class="px-6 py-3">Transaksi</th>
                        <th class="px-6 py-3">Metode</th>
                        <th class="px-6 py-3">Nominal</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @forelse($payments as $payment)
                        <tr>
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold text-cyan-400">{{ $payment->payment_reference }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-200">{{ $payment->transaction?->code ?? '-' }}</td>
                            <td class="px-6 py-3.5 text-slate-300">{{ $payment->gateway }}</td>
                            <td class="px-6 py-3.5 font-semibold text-slate-100 tabular-nums">{{ $payment->formattedAmount() }}</td>
                            <td class="px-6 py-3.5"><x-status-badge :status="$payment->status" /></td>
                            <td class="px-6 py-3.5 text-xs text-slate-400">{{ $payment->created_at->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-slate-400">Belum ada data pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-800/80">{{ $payments->links() }}</div>
    </div>

    <!-- Log Webhook -->
    <div class="hud-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-800/80">
            <h2 class="font-bold text-slate-100">Log Webhook Pembayaran</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Provider</th>
                        <th class="px-6 py-3">Event ID</th>
                        <th class="px-6 py-3">Referensi</th>
                        <th class="px-6 py-3">Signature</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Diterima</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @forelse($webhooks as $wh)
                        <tr>
                            <td class="px-6 py-3.5 font-semibold text-slate-100">{{ $wh->provider }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-300">{{ $wh->event_id }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-300">{{ $wh->payment_reference ?? '-' }}</td>
                            <td class="px-6 py-3.5 text-xs {{ $wh->signature_valid ? 'text-emerald-300' : 'text-rose-300' }}">{{ $wh->signature_valid ? 'Valid' : 'Invalid' }}</td>
                            <td class="px-6 py-3.5 font-semibold text-xs text-slate-200">{{ $wh->status }}</td>
                            <td class="px-6 py-3.5 text-xs text-slate-400">{{ $wh->received_at->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-slate-400">Belum ada log webhook.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-800/80">{{ $webhooks->links() }}</div>
    </div>
</div>
@endsection
