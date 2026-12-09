@props([
    'address' => null,
])

@if(filled($address))
    <div class="hud-card animate-hud-boot p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-[11px] font-mono font-bold uppercase tracking-wider text-[#00F0FF]">Tujuan Pengiriman</p>
                <h3 class="font-bold text-[#F8FAFC] text-sm">Alamat Pengiriman</h3>
            </div>
            <button
                type="button"
                x-data="{ copied: false }"
                @click="navigator.clipboard?.writeText(@js($address)); copied = true; setTimeout(() => copied = false, 1800)"
                class="hud-btn px-3 py-1.5 rounded-xl bg-[#00F0FF]/15 border border-[#00F0FF]/35 text-[#00F0FF] text-xs font-bold hover:bg-[#00F0FF]/25 transition shrink-0"
            >
                <span x-text="copied ? 'Tersalin!' : 'Salin Alamat'">Salin Alamat</span>
            </button>
        </div>
        <p class="text-sm text-[#F8FAFC] whitespace-pre-line leading-relaxed bg-[#080E1A] rounded-xl p-3.5 border border-cyan-500/20">{{ $address }}</p>
    </div>
@endif
