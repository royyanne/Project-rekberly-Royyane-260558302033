<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk Transaksi {{ $transaction->code }} — REKBERLY</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=3">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; color: #0f172a !important; }
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 antialiased font-sans py-8 px-4">
    <div class="max-w-2xl mx-auto space-y-4">
        <div class="no-print flex items-center justify-between gap-3">
            <a href="{{ auth()->user()->isSeller() ? route('seller.transactions.show', $transaction) : (auth()->user()->isBuyer() ? route('buyer.transactions.show', $transaction) : route('admin.transactions.show', $transaction)) }}" class="px-4 py-2 rounded-xl border border-slate-700 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
                &larr; Kembali ke Detail Transaksi
            </a>
            <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 shadow-sm transition">
                Cetak / Simpan PDF
            </button>
        </div>

        <div class="bg-white text-slate-900 rounded-2xl border border-slate-200 shadow-xl p-6 sm:p-10 space-y-6 relative overflow-hidden">
            <!-- Header Struk -->
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-blue-600 text-white font-extrabold flex items-center justify-center text-sm">R</span>
                        <span class="text-xl font-extrabold tracking-tight text-slate-900">REKBERLY</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Struk Bukti Transaksi Escrow Resmi</p>
                </div>
                <div class="text-right">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Kode Transaksi</p>
                    <p class="font-mono text-sm font-extrabold text-slate-900">{{ $transaction->code }}</p>
                    <p class="text-xs text-slate-500 mt-1">Dicetak: {{ now()->format('d M Y H:i') }}</p>
                </div>
            </div>

            <!-- Stempel Status -->
            @php
                $buyerFeeShare = $transaction->buyerFeeShare();
                $sellerFeeShare = $transaction->sellerFeeShare();
                $stamp = match ($transaction->status) {
                    \App\Enums\TransactionStatus::Paid,
                    \App\Enums\TransactionStatus::Processing,
                    \App\Enums\TransactionStatus::Shipped,
                    \App\Enums\TransactionStatus::Completed => [
                        'label' => 'TERVERIFIKASI REKBERLY',
                        'classes' => 'border-emerald-600 text-emerald-700',
                    ],
                    \App\Enums\TransactionStatus::WaitingBuyer => [
                        'label' => 'MENUNGGU PERSETUJUAN',
                        'classes' => 'border-amber-500 text-amber-700',
                    ],
                    \App\Enums\TransactionStatus::WaitingPayment => [
                        'label' => 'MENUNGGU PEMBAYARAN',
                        'classes' => 'border-amber-500 text-amber-700',
                    ],
                    \App\Enums\TransactionStatus::Disputed => [
                        'label' => 'DALAM SENGKETA / REFUND',
                        'classes' => 'border-rose-500 text-rose-700',
                    ],
                    \App\Enums\TransactionStatus::RefundPending => [
                        'label' => 'MENUNGGU REFUND',
                        'classes' => 'border-orange-500 text-orange-700',
                    ],
                    \App\Enums\TransactionStatus::Refunded => [
                        'label' => 'DANA DIKEMBALIKAN',
                        'classes' => 'border-purple-600 text-purple-700',
                    ],
                    \App\Enums\TransactionStatus::Cancelled,
                    \App\Enums\TransactionStatus::Rejected,
                    \App\Enums\TransactionStatus::Expired => [
                        'label' => 'TIDAK AKTIF / DIBATALKAN',
                        'classes' => 'border-rose-500 text-rose-700',
                    ],
                };
            @endphp
            <div class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Status Escrow</p>
                    <p class="text-base font-extrabold text-slate-900 mt-0.5">{{ $transaction->status->label() }}</p>
                </div>
                <div class="px-3.5 py-1.5 rounded-lg border-2 {{ $stamp['classes'] }} font-extrabold text-xs uppercase tracking-widest rotate-[-2deg]">
                    {{ $stamp['label'] }}
                </div>
            </div>

            <!-- Informasi Pihak -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="p-4 rounded-xl border border-slate-200">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Penjual</p>
                    <p class="font-bold text-slate-900 mt-1">{{ $transaction->seller?->name ?? 'Penjual Terhapus' }}</p>
                    <p class="text-xs text-slate-500">{{ $transaction->seller?->email ?? '-' }}</p>
                </div>
                <div class="p-4 rounded-xl border border-slate-200">
                    <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Pembeli</p>
                    <p class="font-bold text-slate-900 mt-1">{{ $transaction->buyer?->name ?? $transaction->buyer_name }}</p>
                    <p class="text-xs text-slate-500">{{ $transaction->buyer?->email ?? $transaction->buyer_email }}</p>
                </div>
            </div>

            <!-- Rincian Transaksi & Nominal -->
            <div class="space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Rincian Transaksi</h2>
                <div class="rounded-xl border border-slate-200 overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <tbody class="divide-y divide-slate-200">
                            <tr>
                                <td class="px-4 py-3 text-slate-600">Barang / Jasa</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ $transaction->title }}</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3 text-slate-600">Nominal Barang / Jasa</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-900">{{ $transaction->formattedAmount() }}</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3 text-slate-600">Penanggung Biaya Admin</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ $transaction->feeBearerLabel() }}</td>
                            </tr>
                            @if((float) $transaction->fee_amount > 0)
                                <tr>
                                    <td class="px-4 py-3 text-slate-600">Biaya Admin / Platform (Total)</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-900">{{ $transaction->formattedFeeAmount() }}</td>
                                </tr>
                                <tr>
                                    <td class="px-4 py-3 text-slate-500 text-xs">Bagian Dibayar Pembeli</td>
                                    <td class="px-4 py-3 text-right font-medium tabular-nums text-slate-700 text-xs">
                                        {{ $buyerFeeShare > 0 ? 'Rp '.number_format($buyerFeeShare, 0, ',', '.') : 'Rp 0' }}
                                    </td>
                                </tr>
                                @if($sellerFeeShare > 0)
                                    <tr>
                                        <td class="px-4 py-3 text-slate-500 text-xs">Potongan Biaya Ditanggung Penjual</td>
                                        <td class="px-4 py-3 text-right font-medium tabular-nums text-slate-700 text-xs">Rp {{ number_format($sellerFeeShare, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                            @else
                                <tr>
                                    <td class="px-4 py-3 text-slate-600">Biaya Admin / Platform</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-slate-900">Rp 0</td>
                                </tr>
                            @endif
                            <tr class="bg-slate-50">
                                <td class="px-4 py-3.5 font-extrabold text-slate-900">Total Pembayaran Pembeli</td>
                                <td class="px-4 py-3.5 text-right font-extrabold text-blue-700 tabular-nums">{{ $transaction->formattedTotalAmount() }}</td>
                            </tr>
                            <tr class="bg-emerald-50/70">
                                <td class="px-4 py-3 font-bold text-emerald-900">Estimasi Dana Bersih Penjual</td>
                                <td class="px-4 py-3 text-right font-extrabold text-emerald-700 tabular-nums">{{ $transaction->formattedSellerNetAmount() }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Timeline Singkat -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs pt-2 border-t border-slate-200">
                <div>
                    <p class="text-slate-500">Dibuat</p>
                    <p class="font-semibold text-slate-800">{{ $transaction->created_at->format('d M Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Dibayar</p>
                    <p class="font-semibold text-slate-800">{{ $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i') : '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Dikirim</p>
                    <p class="font-semibold text-slate-800">{{ $transaction->shipped_at ? $transaction->shipped_at->format('d M Y H:i') : '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-500">Selesai</p>
                    <p class="font-semibold text-slate-800">{{ $transaction->completed_at ? $transaction->completed_at->format('d M Y H:i') : '-' }}</p>
                </div>
            </div>

            <p class="text-[11px] text-slate-400 text-center pt-4 border-t border-slate-100">
                Dokumen ini diterbitkan secara elektronik oleh sistem REKBERLY dan sah sebagai bukti transaksi resmi.
            </p>
        </div>
    </div>
</body>
</html>
