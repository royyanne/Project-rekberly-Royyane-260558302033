@php
    $isActive = (string) \App\Models\PlatformSetting::getValue('announcement_active', '0') === '1';
    $type = (string) \App\Models\PlatformSetting::getValue('announcement_type', 'info');
    $title = trim((string) \App\Models\PlatformSetting::getValue('announcement_title', 'Info Operasional REKBERLY'));
    $message = trim((string) \App\Models\PlatformSetting::getValue('announcement_message', ''));

    $styles = match ($type) {
        'warning' => [
            'card' => 'hud-card-amber',
            'icon' => 'bg-[#F59E0B]/20 border border-[#F59E0B]/40 text-[#F59E0B]',
            'title' => 'text-[#F59E0B]',
        ],
        'danger' => [
            'card' => 'hud-card-rose',
            'icon' => 'bg-[#F43F5E]/20 border border-[#F43F5E]/40 text-[#F43F5E]',
            'title' => 'text-[#F43F5E]',
        ],
        default => [
            'card' => '',
            'icon' => 'bg-[#00F0FF]/15 border border-[#00F0FF]/35 text-[#00F0FF]',
            'title' => 'text-[#00F0FF]',
        ],
    };
@endphp

@if($isActive && $message !== '')
    <div
        x-data="{ open: true }"
        x-show="open"
        x-transition
        class="hud-card animate-hud-boot {{ $styles['card'] }} p-4 sm:p-5 flex items-start justify-between gap-4"
    >
        <div class="flex items-start gap-3.5 min-w-0">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $styles['icon'] }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
            </div>
            <div class="min-w-0">
                @if($title !== '')
                    <p class="text-sm font-extrabold {{ $styles['title'] }}">{{ $title }}</p>
                @endif
                <p class="text-xs sm:text-sm text-[#F8FAFC] mt-0.5 leading-relaxed whitespace-pre-line">{{ $message }}</p>
            </div>
        </div>
        <button
            type="button"
            @click="open = false"
            class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#94A3B8] hover:text-[#00F0FF] hover:bg-cyan-500/10 transition shrink-0"
            aria-label="Tutup Pengumuman"
        >
            &times;
        </button>
    </div>
@endif
