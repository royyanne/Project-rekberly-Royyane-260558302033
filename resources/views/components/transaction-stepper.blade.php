@props(['transaction'])

@php
    $statusValue = $transaction->status->value;

    $steps = [
        1 => 'Kesepakatan Dibuat',
        2 => 'Pembayaran QRIS',
        3 => 'Penyerahan Produk/Akun',
        4 => 'Konfirmasi & Dana Cair',
    ];

    $completedCount = match ($statusValue) {
        'WAITING_BUYER' => 0,
        'WAITING_PAYMENT' => 1,
        'PAID', 'PROCESSING' => 2,
        'SHIPPED' => 3,
        'COMPLETED' => 4,
        default => $transaction->completed_at !== null
            ? 4
            : ($transaction->shipped_at !== null
                ? 3
                : ($transaction->paid_at !== null
                    ? 2
                    : ($transaction->approved_at !== null ? 1 : 0))),
    };

    $activeStep = match ($statusValue) {
        'WAITING_BUYER' => 1,
        'WAITING_PAYMENT' => 2,
        'PAID', 'PROCESSING' => 3,
        'SHIPPED' => 4,
        default => 0,
    };

    $exceptionNotice = match ($statusValue) {
        'DISPUTED' => 'Transaksi sedang dalam peninjauan sengketa oleh mediator REKBERLY.',
        'REFUND_PENDING' => 'Pengajuan refund disetujui — menunggu proses pengembalian dana.',
        'REFUNDED' => 'Dana telah dikembalikan sepenuhnya kepada Pembeli.',
        'CANCELLED' => 'Transaksi ini telah dibatalkan.',
        'REJECTED' => 'Undangan transaksi ditolak oleh Pembeli.',
        'EXPIRED' => 'Transaksi melewati batas waktu yang ditentukan.',
        default => null,
    };
@endphp

<div class="hud-card animate-hud-boot p-5 sm:p-6 mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-5 border-b border-cyan-500/20">
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-[#080E1A] border border-cyan-500/35 font-mono text-xs font-extrabold text-[#00F0FF] tracking-wider shadow-[0_0_14px_-4px_rgba(0,240,255,0.45)]">
                <svg class="w-3.5 h-3.5 text-[#00F0FF]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                </svg>
                {{ $transaction->code }}
            </span>
            <span class="text-xs text-[#94A3B8] font-mono uppercase tracking-wider hidden sm:inline">Escrow Circuit Telemetry</span>
        </div>
        <x-status-badge :status="$transaction->status" />
    </div>

    <div class="overflow-x-auto pb-1">
        <div class="min-w-[600px] flex items-center justify-between">
            @foreach($steps as $index => $label)
                @php
                    $isDone = $index <= $completedCount;
                    $isCurrent = $activeStep === $index;
                @endphp
                <div class="flex items-center {{ $loop->last ? '' : 'flex-1' }}">
                    <div class="flex flex-col items-center text-center min-w-[125px]">
                        @if($isDone)
                            <div class="relative w-10 h-10 rounded-full bg-[#10B981]/20 border-2 border-[#10B981] text-[#10B981] flex items-center justify-center shadow-[0_0_18px_rgba(16,185,129,0.55)]">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-20"></span>
                                <svg class="relative w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        @elseif($isCurrent)
                            <div class="relative w-10 h-10 rounded-full bg-[#00F0FF]/15 border-2 border-[#00F0FF] text-[#00F0FF] flex items-center justify-center shadow-[0_0_22px_rgba(0,240,255,0.75)]">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#00F0FF] opacity-35"></span>
                                <span class="relative text-xs font-mono font-extrabold">{{ $index }}</span>
                            </div>
                        @else
                            <div class="w-10 h-10 rounded-full bg-[#080E1A] border border-cyan-500/20 text-[#94A3B8] flex items-center justify-center text-xs font-mono font-bold">
                                {{ $index }}
                            </div>
                        @endif

                        <span class="mt-2.5 text-xs font-bold leading-tight {{ $isDone ? 'text-[#10B981]' : ($isCurrent ? 'text-[#00F0FF]' : 'text-[#94A3B8]') }}">
                            {{ $label }}
                        </span>
                        <span class="text-[10px] font-mono uppercase tracking-wider mt-0.5 {{ $isDone ? 'text-emerald-400/90' : ($isCurrent ? 'text-[#00F0FF]/90' : 'text-slate-500') }}">
                            {{ $isDone ? 'Selesai' : ($isCurrent ? 'Sedang Berlangsung' : 'Menunggu') }}
                        </span>
                    </div>

                    @if(! $loop->last)
                        <div class="flex-1 h-0.5 mx-2 -mt-6 rounded-full {{ $isDone ? 'bg-gradient-to-r from-[#10B981] via-[#00F0FF] to-[#2563EB] shadow-[0_0_10px_rgba(0,240,255,0.55)]' : 'bg-slate-800/90 border border-cyan-500/10' }}"></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if($exceptionNotice)
        <div class="mt-4 px-4 py-2.5 rounded-xl bg-[#F43F5E]/15 border border-[#F43F5E]/40 text-xs font-semibold text-rose-200">
            {{ $exceptionNotice }}
        </div>
    @endif
</div>
