@php
    $isSeller = $user->isSeller();
    $bubbleMine = $isSeller ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white';
    $subMine = $isSeller ? 'text-emerald-100' : 'text-blue-100';
    $btnClass = $isSeller ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-blue-600 hover:bg-blue-700';
    $borderAccent = $isSeller ? 'border-emerald-500/30' : 'border-blue-500/30';
    $inputFocus = $isSeller ? 'focus:border-emerald-500 focus:ring-emerald-500/15' : 'focus:border-blue-500 focus:ring-blue-500/15';
@endphp

<div class="max-w-3xl mx-auto bg-slate-900/90 rounded-2xl border {{ $borderAccent }} shadow-lg shadow-black/20 overflow-hidden" wire:poll.5s>
    <!-- Header CS Admin -->
    <div class="px-6 py-4 bg-slate-950/70 border-b border-slate-800 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-bold flex items-center justify-center shadow-md shadow-indigo-500/20">
                CS
            </div>
            <div>
                <h2 class="text-sm font-extrabold text-slate-100">Tim Bantuan Admin REKBERLY</h2>
                <p class="text-xs text-emerald-400 flex items-center gap-1.5 mt-0.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Live Support — Siap Membantu Transaksi &amp; Kendala Anda
                </p>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-indigo-500/15 text-indigo-300 border border-indigo-500/30">
            Official Support
        </span>
    </div>

    <!-- Area Obrolan -->
    <div class="p-6 space-y-3 max-h-[440px] overflow-y-auto">
        @forelse($messages as $msg)
            @php
                $isAdminMsg = $msg->sender_id !== $user->id;
            @endphp
            <div wire:key="support-msg-{{ $msg->id }}" class="flex flex-col {{ $isAdminMsg ? 'items-start' : 'items-end' }}">
                <div class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm shadow-xs {{ $isAdminMsg ? 'bg-indigo-500/15 border border-indigo-500/30 text-slate-100 rounded-bl-xs' : $bubbleMine.' rounded-br-xs' }}">
                    <div class="flex items-center gap-2 mb-0.5">
                        @if($isAdminMsg)
                            <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-extrabold uppercase">ADMIN</span>
                        @endif
                        <span class="text-[11px] font-semibold {{ $isAdminMsg ? 'text-indigo-300' : $subMine }}">
                            {{ $msg->sender?->name ?? 'Pengguna Terhapus' }}
                        </span>
                    </div>
                    <p class="whitespace-pre-line">{{ $msg->message }}</p>
                </div>
                <span class="text-[10px] text-slate-500 mt-1 px-1">{{ $msg->created_at->format('d M Y H:i') }}</span>
            </div>
        @empty
            <div class="flex flex-col items-start">
                <div class="max-w-[85%] rounded-2xl rounded-bl-xs px-4 py-3 text-sm bg-indigo-500/15 border border-indigo-500/30 text-slate-100">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[10px] font-extrabold uppercase">ADMIN</span>
                        <span class="text-[11px] font-semibold text-indigo-300">REKBERLY Support</span>
                    </div>
                    <p>Halo {{ $user->name }}! Ada yang bisa kami bantu terkait transaksi rekber, pembayaran QRIS, atau pencairan dana Anda? Silakan tuliskan pesan di bawah ini.</p>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Form Kirim Pesan -->
    <form wire:submit="sendMessage" data-no-disable class="p-4 sm:p-5 bg-slate-950/60 border-t border-slate-800 space-y-2">
        @error('message')
            <p class="text-xs text-rose-400">{{ $message }}</p>
        @enderror
        <div class="flex gap-2.5">
            <input wire:model="message" type="text" required placeholder="Tulis pesan atau pertanyaan ke Admin REKBERLY..." class="flex-1 rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3.5 py-2.5 text-sm {{ $inputFocus }} focus:ring-4 outline-none transition">
            <button type="submit" wire:loading.attr="disabled" wire:target="sendMessage" class="px-5 py-2.5 rounded-xl {{ $btnClass }} text-white text-sm font-semibold active:scale-95 disabled:opacity-60 transition shrink-0">
                <span wire:loading.remove wire:target="sendMessage">Kirim</span>
                <span wire:loading wire:target="sendMessage">Mengirim...</span>
            </button>
        </div>
    </form>
</div>
