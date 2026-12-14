@props(['transaction'])

@php
    $latestPaymentStatus = $transaction->latestPayment?->status?->value ?? '';
@endphp

<div
    data-sync-transaction-id="{{ $transaction->id }}"
    data-sync-status="{{ $transaction->status->value }}"
    data-sync-payment-status="{{ $latestPaymentStatus }}"
    data-sync-updated-at="{{ $transaction->updated_at?->toIso8601String() ?? '' }}"
>
    <div
        data-unverified-warning
        role="alert"
        class="hidden mb-5 rounded-2xl border border-amber-500/45 bg-amber-500/12 backdrop-blur-md px-4 py-3.5 text-amber-100 shadow-lg shadow-amber-950/30"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 w-8 h-8 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                    </svg>
                </span>
                <div class="space-y-0.5">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-amber-300">Status Belum Terverifikasi Ulang</p>
                    <p data-unverified-warning-text class="text-xs text-amber-100/90 leading-relaxed">
                        Koneksi tidak tersedia. Status transaksi di layar belum dapat diverifikasi ulang dengan server dan semua tindakan transaksi dikunci sementara.
                    </p>
                </div>
            </div>
            <button
                type="button"
                onclick="window.RekberlyConnection?.checkNow()"
                class="px-3.5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400 transition shrink-0"
            >
                Periksa Koneksi
            </button>
        </div>
    </div>
</div>
