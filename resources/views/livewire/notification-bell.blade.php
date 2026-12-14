<div
    class="relative"
    id="notification-wrapper"
    x-data="{ open: false }"
    @click.outside="open = false"
    wire:poll.15s
>
    <button
        type="button"
        @click="open = !open"
        class="relative p-2 rounded-xl border border-cyan-500/25 bg-[#0B1324]/85 text-[#94A3B8] hover:text-[#00F0FF] hover:border-[#00F0FF]/60 active:scale-95 transition {{ $unreadCount > 0 ? 'animate-pulse-ring' : '' }}"
        title="Notifikasi"
        aria-label="Notifikasi"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if($unreadCount > 0)
            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#F43F5E] text-white text-[10px] font-bold flex items-center justify-center shadow-[0_0_10px_rgba(244,63,94,0.7)]">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        id="notification-dropdown"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="origin-top-right absolute right-0 mt-2 w-80 sm:w-96 hud-card hud-modal-panel text-[#F8FAFC] z-50 overflow-hidden"
    >
        <div class="px-4 py-3 border-b border-cyan-500/20 flex items-center justify-between gap-2">
            <span class="text-sm font-bold text-[#F8FAFC]">Notifikasi ({{ $unreadCount }})</span>
            @if($unreadCount > 0)
                <button
                    type="button"
                    wire:click="markAllRead"
                    wire:loading.attr="disabled"
                    class="text-xs font-semibold text-[#00F0FF] hover:underline disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="markAllRead">Tandai Semua Dibaca</span>
                    <span wire:loading wire:target="markAllRead">Menyimpan...</span>
                </button>
            @endif
        </div>

        <div class="divide-y divide-cyan-500/15 max-h-80 overflow-y-auto">
            @forelse($latestNotifications as $notif)
                <button
                    type="button"
                    wire:key="notif-{{ $notif->id }}"
                    wire:click="markRead({{ $notif->id }})"
                    class="w-full text-left px-4 py-3 hover:bg-cyan-500/10 transition {{ $notif->isRead() ? 'bg-transparent' : 'bg-[#00F0FF]/10' }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-bold text-[#F8FAFC]">{{ $notif->title }}</p>
                        @if(! $notif->isRead())
                            <span class="w-2 h-2 rounded-full bg-[#00F0FF] shrink-0 mt-1 shadow-[0_0_8px_#00F0FF]"></span>
                        @endif
                    </div>
                    <p class="text-xs text-[#94A3B8] mt-0.5 line-clamp-2">{{ $notif->message }}</p>
                    <p class="text-[11px] text-slate-500 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                </button>
            @empty
                <div class="px-4 py-6 text-center text-xs text-[#94A3B8]">Belum ada notifikasi.</div>
            @endforelse
        </div>

        <a href="{{ route('notifications.index') }}" class="block px-4 py-2.5 bg-[#080E1A]/90 border-t border-cyan-500/20 text-center text-xs font-semibold text-[#00F0FF] hover:bg-cyan-500/10">
            Lihat Semua Notifikasi
        </a>
    </div>
</div>
