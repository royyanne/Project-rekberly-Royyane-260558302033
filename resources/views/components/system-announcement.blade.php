@php
    $isActive = (string) \App\Models\PlatformSetting::getValue('announcement_active', '0') === '1';
    $type = (string) \App\Models\PlatformSetting::getValue('announcement_type', 'info');
    $title = trim((string) \App\Models\PlatformSetting::getValue('announcement_title', 'Info Operasional REKBERLY'));
    $message = trim((string) \App\Models\PlatformSetting::getValue('announcement_message', ''));

    $styles = match ($type) {
        'warning' => [
            'wrapper' => 'bg-amber-500/15 border-amber-500/40 text-amber-100',
            'icon' => 'bg-amber-500/20 text-amber-300',
            'title' => 'text-amber-300',
        ],
        'danger' => [
            'wrapper' => 'bg-rose-500/15 border-rose-500/40 text-rose-100',
            'icon' => 'bg-rose-500/20 text-rose-300',
            'title' => 'text-rose-300',
        ],
        default => [
            'wrapper' => 'bg-blue-500/15 border-cyan-500/40 text-blue-100',
            'icon' => 'bg-cyan-500/20 text-cyan-300',
            'title' => 'text-cyan-300',
        ],
    };
@endphp

@if($isActive && $message !== '')
    <div
        x-data="{ open: true }"
        x-show="open"
        x-transition
        class="rounded-2xl border p-4 sm:p-5 flex items-start justify-between gap-4 shadow-lg shadow-black/20 {{ $styles['wrapper'] }}"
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
                <p class="text-xs sm:text-sm mt-0.5 leading-relaxed whitespace-pre-line">{{ $message }}</p>
            </div>
        </div>
        <button
            type="button"
            @click="open = false"
            class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition shrink-0"
            aria-label="Tutup Pengumuman"
        >
            &times;
        </button>
    </div>
@endif
