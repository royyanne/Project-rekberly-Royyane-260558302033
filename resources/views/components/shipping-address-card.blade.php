@props([
    'address' => null,
])

@if(filled($address))
    <div class="bg-slate-900/90 rounded-2xl border border-cyan-500/30 shadow-lg shadow-black/20 p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-cyan-400">Tujuan Pengiriman</p>
                <h3 class="font-bold text-slate-100 text-sm">Alamat Pengiriman</h3>
            </div>
            <button
                type="button"
                x-data="{ copied: false }"
                @click="navigator.clipboard?.writeText(@js($address)); copied = true; setTimeout(() => copied = false, 1800)"
                class="px-3 py-1.5 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 text-xs font-bold hover:bg-cyan-500/25 transition shrink-0"
            >
                <span x-text="copied ? 'Tersalin!' : 'Salin Alamat'">Salin Alamat</span>
            </button>
        </div>
        <p class="text-sm text-slate-200 whitespace-pre-line leading-relaxed bg-slate-950/70 rounded-xl p-3.5 border border-slate-800">{{ $address }}</p>
    </div>
@endif
