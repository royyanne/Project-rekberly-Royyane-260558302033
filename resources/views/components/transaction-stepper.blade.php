@props(['transaction'])

@php
    $statusValue = $transaction->status->value;
    $hasVerifyingPayment = $transaction->payments->contains(fn ($p) => $p->status->value === 'VERIFYING');

    $currentStep = match ($statusValue) {
        'WAITING_BUYER' => 1,
        'WAITING_PAYMENT' => $hasVerifyingPayment ? 3 : 2,
        'PAID', 'PROCESSING' => 4,
        'SHIPPED' => 5,
        'COMPLETED' => 6,
        default => 0,
    };

    $steps = [
        1 => 'Menunggu Pembeli',
        2 => 'Menunggu Pembayaran',
        3 => 'Verifikasi Admin',
        4 => 'Dana Ditahan / Diproses',
        5 => 'Dikirim',
        6 => 'Selesai',
    ];
@endphp

<div class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-5 mb-6 overflow-x-auto animate-fade-in-up">
    <div class="min-w-[640px] flex items-center justify-between gap-2">
        @foreach($steps as $index => $label)
            @php
                $isDone = $currentStep > $index;
                $isCurrent = $currentStep === $index;
            @endphp
            <div class="flex items-center flex-1 last:flex-none">
                <div class="flex flex-col items-center text-center min-w-[90px]">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold border-2 transition-all duration-300
                        {{ $isDone ? 'bg-emerald-600 border-emerald-500 text-white shadow-sm shadow-emerald-500/30' : ($isCurrent ? 'bg-blue-600 border-blue-500 text-white animate-pulse-ring shadow-sm shadow-blue-500/30' : 'bg-slate-800 border-slate-700 text-slate-400') }}">
                        @if($isDone)
                            &#10003;
                        @else
                            {{ $index }}
                        @endif
                    </div>
                    <span class="mt-2 text-[11px] font-semibold leading-tight transition-colors {{ $isDone ? 'text-emerald-400' : ($isCurrent ? 'text-blue-400' : 'text-slate-400') }}">
                        {{ $label }}
                    </span>
                </div>
                @if(! $loop->last)
                    <div class="flex-1 h-1 rounded-full mx-2 -mt-5 transition-all duration-500 {{ $isDone ? 'bg-gradient-to-r from-blue-600 to-emerald-500' : 'bg-slate-800' }}"></div>
                @endif
            </div>
        @endforeach
    </div>
</div>
