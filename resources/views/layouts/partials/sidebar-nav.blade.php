@php
    $isDesktop = ($variant ?? 'desktop') === 'desktop';
    $linkBaseClass = $isDesktop
        ? 'group flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl transition-all duration-200'
        : 'flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl transition';
@endphp

@foreach($primaryNavItems as $item)
    @php
        $badge = (int) ($item['badge'] ?? 0);
        $badgeTone = ($item['badge_tone'] ?? 'cyan') === 'rose'
            ? 'bg-[#F43F5E]/25 text-rose-300 border border-[#F43F5E]/50'
            : 'bg-[#00F0FF]/20 text-[#00F0FF] border border-[#00F0FF]/40';
        $showCountInLabel = ! $isDesktop && ($item['mobile_show_count'] ?? false);
        $displayLabel = $showCountInLabel ? "{$item['label']} ({$badge})" : $item['label'];
    @endphp
    <a href="{{ $item['href'] }}" class="{{ $linkBaseClass }} {{ $item['active'] ? 'hud-nav-active' : 'hud-nav-idle' }}">
        <span class="{{ $isDesktop ? 'group-hover:translate-x-1 transition-transform duration-200' : '' }}">{{ $displayLabel }}</span>
        @if(! $showCountInLabel && $badge > 0)
            <span class="px-2 py-0.5 text-xs font-bold rounded-full animate-pulse {{ $badgeTone }}">
                {{ $badge }}
            </span>
        @endif
    </a>
@endforeach

<div class="pt-3 mt-3 border-t border-slate-800/80 space-y-1.5">
    @foreach($utilityNavItems as $item)
        @php
            $badge = (int) ($item['badge'] ?? 0);
            $badgeTone = ($item['badge_tone'] ?? 'cyan') === 'rose'
                ? 'bg-[#F43F5E]/25 text-rose-300 border border-[#F43F5E]/50'
                : 'bg-[#00F0FF]/20 text-[#00F0FF] border border-[#00F0FF]/40';
            $showCountInLabel = ! $isDesktop && ($item['mobile_show_count'] ?? false);
            $displayLabel = $showCountInLabel ? "{$item['label']} ({$badge})" : $item['label'];
        @endphp
        <a href="{{ $item['href'] }}" class="{{ $linkBaseClass }} {{ $item['active'] ? 'hud-nav-active' : 'hud-nav-idle' }}">
            <span class="{{ $isDesktop ? 'group-hover:translate-x-1 transition-transform duration-200' : '' }}">{{ $displayLabel }}</span>
            @if(! $showCountInLabel && $badge > 0)
                <span class="px-2 py-0.5 text-xs font-bold rounded-full animate-pulse {{ $badgeTone }}">
                    {{ $badge }}
                </span>
            @endif
        </a>
    @endforeach
</div>
