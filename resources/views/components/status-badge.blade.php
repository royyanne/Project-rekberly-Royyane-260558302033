@props(['status'])

@php
    $isUrgent = in_array($status->value, ['VERIFYING', 'PAID', 'SHIPPED', 'WAITING_BUYER', 'UNPAID'], true);
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $status->badgeClasses() }}">
    <span class="relative flex h-2 w-2 shrink-0">
        @if($isUrgent)
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-current opacity-60"></span>
        @endif
        <span class="relative inline-flex rounded-full h-2 w-2 bg-current"></span>
    </span>
    <span>{{ $status->label() }}</span>
</span>
