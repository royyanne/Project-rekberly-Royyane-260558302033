@props(['status'])

@php
    $isRadarActive = in_array($status->value, ['VERIFYING', 'PAID', 'PROCESSING', 'SHIPPED', 'WAITING_BUYER', 'UNPAID', 'COMPLETED', 'RELEASED', 'DISBURSED'], true);
    $isEmeraldPulse = in_array($status->value, ['PAID', 'COMPLETED', 'RELEASED', 'DISBURSED'], true);
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $status->badgeClasses() }}">
    <span class="relative flex h-2 w-2 shrink-0">
        @if($isRadarActive)
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $isEmeraldPulse ? 'bg-[#10B981]' : 'bg-current' }} opacity-70"></span>
        @endif
        <span class="relative inline-flex rounded-full h-2 w-2 {{ $isEmeraldPulse ? 'bg-[#10B981] shadow-[0_0_8px_#10B981]' : 'bg-current' }}"></span>
    </span>
    <span>{{ $status->label() }}</span>
</span>
