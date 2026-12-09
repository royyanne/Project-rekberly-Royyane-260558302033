@props([
    'transaction',
    'accent' => 'blue',
    'placeholder' => 'Tulis pesan atau kirim bukti transaksi...',
    'counterpartyName' => null,
])

@php
    $viewer = auth()->user();
    $peerName = $counterpartyName ?? ($viewer && $viewer->id === $transaction->seller_id
        ? ($transaction->buyer?->name ?? $transaction->buyer_name)
        : ($transaction->seller?->name ?? 'Penjual Terhapus'));
    $peerRole = $viewer && $viewer->id === $transaction->seller_id ? 'Pembeli' : 'Penjual';

    $bubbleMine = $accent === 'emerald'
        ? 'bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-md shadow-emerald-950/40'
        : 'bg-gradient-to-br from-[#3B82F6] to-[#06B6D4] text-white shadow-md shadow-cyan-950/40';
    $subMine = $accent === 'emerald' ? 'text-emerald-100' : 'text-cyan-100';
    $btnClass = $accent === 'emerald'
        ? 'bg-gradient-to-r from-emerald-600 to-teal-500 hover:brightness-110 shadow-[0_0_20px_-5px_rgba(16,185,129,0.6)]'
        : 'bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] hover:brightness-110 shadow-[0_0_20px_-5px_rgba(6,182,212,0.6)]';
    $inputFocus = $accent === 'emerald'
        ? 'focus:border-emerald-500 focus:ring-emerald-500/20'
        : 'focus:border-[#06B6D4] focus:ring-[#06B6D4]/20';

    $isPaidOrBeyond = in_array(
        $transaction->status->value,
        ['PAID', 'PROCESSING', 'SHIPPED', 'COMPLETED', 'DISPUTED', 'REFUND_PENDING', 'REFUNDED'],
        true,
    );

    $initialMessages = $transaction->messages->map(fn ($msg) => [
        'id' => $msg->id,
        'user_id' => $msg->user_id,
        'user_name' => $msg->user?->name ?? 'Pengguna Terhapus',
        'role_label' => $msg->user?->role->label() ?? '-',
        'message' => $msg->message,
        'attachment_url' => $msg->attachment_path
            ? route('transactions.messages.attachment', [$transaction, $msg])
            : null,
        'is_image' => $msg->attachment_path !== null && ! str_ends_with(strtolower($msg->attachment_path), '.pdf'),
        'created_at' => $msg->created_at->format('d M Y H:i'),
    ])->values();
@endphp

<div
    class="hud-card animate-hud-boot overflow-hidden flex flex-col"
    x-data="{
        currentUserId: {{ auth()->id() }},
        messages: @js($initialMessages),
        attachmentName: '',
        handleFileSelect(event) {
            const file = event.target?.files?.[0];
            this.attachmentName = file ? file.name : '';
        },
        clearAttachment() {
            if (this.$refs.attachmentInput) {
                this.$refs.attachmentInput.value = '';
            }
            this.attachmentName = '';
        },
        poll() {
            if (document.hidden) return;
            fetch(@js(route('transactions.messages.index', $transaction)), { headers: { 'Accept': 'application/json' } })
                .then(r => r.ok ? r.json() : null)
                .then(d => {
                    if (d && Array.isArray(d.messages)) {
                        const prevLast = this.messages.length ? this.messages[this.messages.length - 1].id : null;
                        const nextLast = d.messages.length ? d.messages[d.messages.length - 1].id : null;
                        if (d.messages.length !== this.messages.length || prevLast !== nextLast) {
                            this.messages = d.messages;
                        }
                    }
                })
                .catch(() => {});
        }
    }"
    x-init="setInterval(() => poll(), 12000)"
>
    <!-- Chat Header -->
    <div class="px-5 py-4 border-b border-slate-800/80 bg-[#090D16]/60 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#3B82F6]/30 to-[#06B6D4]/30 border border-cyan-500/30 text-cyan-300 font-bold text-xs flex items-center justify-center shrink-0">
                {{ strtoupper(mb_substr($peerName, 0, 2)) }}
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-sm text-white truncate">{{ $peerName }}</h3>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#10B981] shrink-0">
                        <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                        Online
                    </span>
                </div>
                <p class="text-[11px] text-slate-400">{{ $peerRole }} &bull; Ruang Obrolan &amp; Bukti Transaksi</p>
            </div>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[11px] font-bold text-[#10B981]">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
            </svg>
            Diawasi Sistem Rekber
        </span>
    </div>

    <!-- Riwayat Chat & Pesan Sistem Otomatis -->
    <div class="p-5 space-y-4 max-h-[28rem] overflow-y-auto bg-[#090D16]/40">
        <!-- Pesan Sistem: Pembayaran Diverifikasi -->
        @if($isPaidOrBeyond)
            <div class="mx-auto max-w-xl rounded-xl bg-[#10B981]/10 border border-[#10B981]/30 px-4 py-3 text-center">
                <p class="text-xs font-medium text-emerald-200 leading-relaxed">
                    <span class="font-bold text-[#10B981]">Sistem:</span> Pembayaran sebesar <strong class="text-white">{{ $transaction->formattedTotalAmount() }}</strong> via QRIS telah diverifikasi. Dana aman ditahan oleh REKBERLY. Penjual dipersilakan menyerahkan data akun/produk.
                </p>
            </div>
        @endif

        @if($transaction->shipment)
            <div class="mx-auto max-w-xl rounded-xl bg-cyan-500/10 border border-cyan-500/30 px-4 py-2.5 text-center">
                <p class="text-xs font-medium text-cyan-200 leading-relaxed">
                    <span class="font-bold text-[#06B6D4]">Sistem:</span> Penjual telah menyerahkan/mengirim pesanan ({{ $transaction->shipment->courier_name }} &mdash; {{ $transaction->shipment->tracking_number }}). Pembeli dipersilakan memeriksa lalu melakukan konfirmasi.
                </p>
            </div>
        @endif

        @if($transaction->status->value === 'COMPLETED')
            <div class="mx-auto max-w-xl rounded-xl bg-[#10B981]/15 border border-[#10B981]/40 px-4 py-2.5 text-center">
                <p class="text-xs font-medium text-emerald-200 leading-relaxed">
                    <span class="font-bold text-[#10B981]">Sistem:</span> Pesanan telah dikonfirmasi selesai. Dana sedang diproses untuk dicairkan ke rekening Penjual.
                </p>
            </div>
        @endif

        <template x-if="messages.length === 0">
            <div class="py-8 text-center">
                <p class="text-xs text-slate-400">Belum ada pesan. Gunakan ruang obrolan ini untuk koordinasi dan mengirim bukti serah terima dengan aman.</p>
            </div>
        </template>

        <template x-for="msg in messages" :key="msg.id">
            <div class="flex flex-col" :class="msg.user_id === currentUserId ? 'items-end' : 'items-start'">
                <div
                    class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm space-y-2"
                    :class="msg.user_id === currentUserId ? '{{ $bubbleMine }} rounded-br-xs' : 'bg-[#111827] border border-slate-800 text-slate-100 rounded-bl-xs'"
                >
                    <p
                        class="text-[11px] font-semibold"
                        :class="msg.user_id === currentUserId ? '{{ $subMine }}' : 'text-cyan-400'"
                        x-text="`${msg.user_name} (${msg.role_label})`"
                    ></p>

                    <template x-if="msg.message">
                        <p class="whitespace-pre-line break-words leading-relaxed" x-text="msg.message"></p>
                    </template>

                    <template x-if="msg.attachment_url && msg.is_image">
                        <a :href="msg.attachment_url" target="_blank" rel="noopener noreferrer" class="block mt-1">
                            <img :src="msg.attachment_url" alt="Bukti lampiran chat" class="max-h-52 rounded-xl border border-white/15 object-cover hover:opacity-90 transition">
                        </a>
                    </template>

                    <template x-if="msg.attachment_url && !msg.is_image">
                        <a :href="msg.attachment_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-black/30 border border-white/15 text-xs font-semibold hover:bg-black/40 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span>Lihat Lampiran PDF</span>
                        </a>
                    </template>
                </div>
                <span class="text-[10px] text-slate-500 mt-1 px-1" x-text="msg.created_at"></span>
            </div>
        </template>
    </div>

    <!-- Form Input Pesan & Upload Screenshot -->
    <div class="p-4 border-t border-slate-800/80 bg-[#090D16]/70">
        @can('sendMessage', $transaction)
            <form method="POST" action="{{ route('transactions.messages.store', $transaction) }}" enctype="multipart/form-data" class="space-y-2.5">
                @csrf
                <input type="file" name="attachment" x-ref="attachmentInput" accept=".jpg,.jpeg,.png,.webp,.pdf" @change="handleFileSelect($event)" class="hidden">

                <div x-show="attachmentName !== ''" x-cloak class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-xs text-cyan-200">
                    <svg class="w-3.5 h-3.5 text-[#06B6D4]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                    <span class="font-medium truncate max-w-[220px]" x-text="attachmentName"></span>
                    <button type="button" @click="clearAttachment()" class="text-slate-400 hover:text-white font-bold px-1" aria-label="Hapus lampiran">&times;</button>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" @click="$refs.attachmentInput.click()" title="Unggah gambar atau bukti screenshot" aria-label="Unggah bukti gambar"
                            class="p-2.5 rounded-xl border border-slate-700/80 bg-[#111827] text-slate-300 hover:text-[#06B6D4] hover:border-cyan-500/50 transition shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7"/>
                            <line x1="16" x2="22" y1="5" y2="5"/><line x1="19" x2="19" y1="2" y2="8"/>
                            <circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                        </svg>
                    </button>

                    <input name="message" type="text" :required="attachmentName === ''" placeholder="{{ $placeholder }}"
                           class="flex-1 rounded-xl border border-slate-700/80 bg-[#111827] text-slate-100 px-3.5 py-2.5 text-sm {{ $inputFocus }} focus:ring-4 outline-none transition">

                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 sm:px-5 py-2.5 rounded-xl {{ $btnClass }} text-white text-sm font-semibold active:scale-95 transition shrink-0">
                        <span class="hidden sm:inline">Kirim</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m22 2-7 20-4-9-9-4Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 2 11 13"/>
                        </svg>
                    </button>
                </div>
            </form>
        @else
            <p class="text-xs text-slate-400">Setujui undangan transaksi terlebih dahulu untuk mengirim pesan.</p>
        @endcan
    </div>
</div>
