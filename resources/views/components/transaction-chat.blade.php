@props([
    'transaction',
    'accent' => 'blue',
    'placeholder' => 'Tulis pesan...',
])

@php
    $bubbleMine = $accent === 'emerald' ? 'bg-emerald-600 text-white' : 'bg-blue-600 text-white';
    $subMine = $accent === 'emerald' ? 'text-emerald-100' : 'text-blue-100';
    $btnClass = $accent === 'emerald'
        ? 'bg-emerald-600 hover:bg-emerald-700'
        : 'bg-blue-600 hover:bg-blue-700';
    $inputFocus = $accent === 'emerald'
        ? 'focus:border-emerald-500 focus:ring-emerald-500/15'
        : 'focus:border-blue-500 focus:ring-blue-500/15';
    $initialMessages = $transaction->messages->map(fn ($msg) => [
        'id' => $msg->id,
        'user_id' => $msg->user_id,
        'user_name' => $msg->user?->name ?? 'Pengguna Terhapus',
        'role_label' => $msg->user?->role->label() ?? '-',
        'message' => $msg->message,
        'created_at' => $msg->created_at->format('d M Y H:i'),
    ])->values();
@endphp

<div
    class="bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 p-6 space-y-4"
    x-data="{
        currentUserId: {{ auth()->id() }},
        messages: @js($initialMessages),
        poll() {
            fetch(@js(route('transactions.messages.index', $transaction)), { headers: { 'Accept': 'application/json' } })
                .then(r => r.ok ? r.json() : null)
                .then(d => {
                    if (d && Array.isArray(d.messages) && d.messages.length !== this.messages.length) {
                        this.messages = d.messages;
                    }
                })
                .catch(() => {});
        }
    }"
    x-init="setInterval(() => poll(), 12000)"
>
    <div class="flex items-center justify-between gap-2">
        <h3 class="font-bold text-slate-100">Diskusi Transaksi</h3>
        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-400">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
            Live
        </span>
    </div>

    <div class="space-y-3 max-h-72 overflow-y-auto px-1">
        <template x-if="messages.length === 0">
            <p class="text-sm text-slate-400">Belum ada pesan pada transaksi ini.</p>
        </template>

        <template x-for="msg in messages" :key="msg.id">
            <div class="flex flex-col" :class="msg.user_id === currentUserId ? 'items-end' : 'items-start'">
                <div
                    class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm shadow-xs"
                    :class="msg.user_id === currentUserId ? '{{ $bubbleMine }} rounded-br-xs' : 'bg-slate-800 text-slate-100 rounded-bl-xs'"
                >
                    <p
                        class="text-[11px] font-semibold mb-0.5"
                        :class="msg.user_id === currentUserId ? '{{ $subMine }}' : 'text-slate-400'"
                        x-text="`${msg.user_name} (${msg.role_label})`"
                    ></p>
                    <p x-text="msg.message"></p>
                </div>
                <span class="text-[10px] text-slate-500 mt-1 px-1" x-text="msg.created_at"></span>
            </div>
        </template>
    </div>

    <form method="POST" action="{{ route('transactions.messages.store', $transaction) }}" class="flex gap-2 pt-2 border-t border-slate-800">
        @csrf
        <input name="message" type="text" required placeholder="{{ $placeholder }}" class="flex-1 rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm {{ $inputFocus }} focus:ring-4 outline-none transition">
        <button type="submit" class="px-5 py-2.5 rounded-xl {{ $btnClass }} text-white text-sm font-semibold active:scale-95 transition">Kirim</button>
    </form>
</div>
