@props([
    'deadline',
    'label' => 'Sisa Waktu',
])

@php
    $targetMs = $deadline->timestamp * 1000;
@endphp

<div
    x-data="{
        targetMs: {{ $targetMs }},
        remaining: 0,
        formatted: '',
        isUrgent: false,
        isExpired: false,
        tick() {
            const diff = Math.floor((this.targetMs - Date.now()) / 1000);
            if (diff <= 0) {
                this.remaining = 0;
                this.isExpired = true;
                this.isUrgent = false;
                this.formatted = 'Waktu Habis';
                return;
            }
            this.remaining = diff;
            this.isExpired = false;
            this.isUrgent = diff < 900;
            const hrs = String(Math.floor(diff / 3600)).padStart(2, '0');
            const mins = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
            const secs = String(diff % 60).padStart(2, '0');
            this.formatted = `${hrs}j ${mins}m ${secs}d`;
        }
    }"
    x-init="tick(); setInterval(() => tick(), 1000)"
    :class="isExpired
        ? 'bg-rose-500/15 text-rose-300 border-rose-500/30'
        : (isUrgent
            ? 'bg-amber-500/20 text-amber-300 border-amber-400/50 animate-pulse'
            : 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30')"
    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border tabular-nums"
>
    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <span>{{ $label }}: <span x-text="formatted"></span></span>
</div>
