@extends('layouts.app')

@section('title', 'Chat Pengguna (CS) — REKBERLY')
@section('header', 'Kotak Masuk Chat Pengguna (CS)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Panel Kiri: Daftar Percakapan Pengguna -->
    <div class="lg:col-span-4 bg-slate-900/90 rounded-2xl border border-slate-800 shadow-lg shadow-black/20 overflow-hidden flex flex-col">
        <div class="px-5 py-4 border-b border-slate-800 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-100">Daftar Pengguna</h2>
                <span class="text-xs font-semibold text-indigo-400">{{ $conversations->total() }} Percakapan</span>
            </div>
            <form method="GET" action="{{ route('admin.support-chats.index') }}" class="flex gap-2">
                <label for="support-chat-search" class="sr-only">Cari pengguna atau pesan</label>
                <input id="support-chat-search" name="search" type="text" value="{{ $search ?? '' }}" placeholder="Cari nama, email, atau pesan..." class="flex-1 rounded-lg border border-slate-700 bg-slate-950/70 text-slate-100 px-3 py-1.5 text-xs focus:border-indigo-500 outline-none">
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition">Cari</button>
            </form>
        </div>

        <div class="divide-y divide-slate-800 max-h-[540px] overflow-y-auto">
            @forelse($conversations as $convUser)
                @php
                    $isSelected = $activeUser && $activeUser->id === $convUser->id;
                    $lastMsg = $convUser->supportMessages->first();
                    $roleBadgeClass = $convUser->isSeller()
                        ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'
                        : 'bg-blue-500/15 text-blue-300 border-blue-500/30';
                @endphp
                <a
                    href="{{ route('admin.support-chats.index', array_filter(['user' => $convUser->id, 'search' => $search ?? null, 'page' => request('page')])) }}"
                    class="block px-5 py-4 transition {{ $isSelected ? 'bg-indigo-600/20 border-l-4 border-l-indigo-500' : 'hover:bg-slate-800/60' }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-100 truncate">{{ $convUser->name }}</p>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $roleBadgeClass }}">
                                {{ $convUser->isSeller() ? 'PENJUAL' : 'PEMBELI' }}
                            </span>
                        </div>
                        @if($convUser->unread_count > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white shrink-0">
                                {{ $convUser->unread_count }}
                            </span>
                        @endif
                    </div>
                    @if($lastMsg)
                        <p class="text-xs text-slate-400 mt-2 truncate">{{ $lastMsg->message }}</p>
                    @endif
                </a>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    Belum ada pesan bantuan yang cocok.
                </div>
            @endforelse
        </div>
        @if($conversations->hasPages())
            <div class="px-4 py-3 border-t border-slate-800">
                {{ $conversations->links() }}
            </div>
        @endif
    </div>

    <!-- Panel Kanan: Ruang Balas Pesan -->
    <div class="lg:col-span-8 bg-slate-900/90 rounded-2xl border border-indigo-500/30 shadow-lg shadow-black/20 overflow-hidden flex flex-col">
        @if($activeUser)
            <div
                class="flex flex-col flex-1"
                x-data="{
                    messages: @js($messages),
                    poll() {
                        if (document.hidden) return;
                        fetch(@js(route('admin.support-chats.messages', $activeUser)), { headers: { 'Accept': 'application/json' } })
                            .then(r => r.ok ? r.json() : null)
                            .then(d => {
                                if (d && Array.isArray(d.messages) && d.messages.length !== this.messages.length) {
                                    this.messages = d.messages;
                                }
                            })
                            .catch(() => {});
                    }
                }"
                x-init="setInterval(() => poll(), 10000)"
            >
                <div class="px-6 py-4 bg-slate-950/70 border-b border-slate-800 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-100">{{ $activeUser->name }}</h3>
                        <p class="text-xs text-slate-400">{{ $activeUser->email }} &middot; {{ $activeUser->isSeller() ? 'Penjual' : 'Pembeli' }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-indigo-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse"></span>
                        Live CS
                    </span>
                </div>

                <div class="p-6 space-y-3 max-h-[420px] min-h-[300px] overflow-y-auto flex-1">
                    <template x-for="msg in messages" :key="msg.id">
                        <div class="flex flex-col" :class="msg.is_admin ? 'items-end' : 'items-start'">
                            <div
                                class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm shadow-xs"
                                :class="msg.is_admin ? 'bg-indigo-600 text-white rounded-br-xs' : 'bg-slate-800 text-slate-100 rounded-bl-xs'"
                            >
                                <p
                                    class="text-[11px] font-semibold mb-0.5"
                                    :class="msg.is_admin ? 'text-indigo-100' : 'text-slate-400'"
                                    x-text="msg.is_admin ? `${msg.sender_name} (ADMIN)` : msg.sender_name"
                                ></p>
                                <p class="whitespace-pre-line" x-text="msg.message"></p>
                            </div>
                            <span class="text-[10px] text-slate-500 mt-1 px-1" x-text="msg.created_at"></span>
                        </div>
                    </template>
                </div>

                <form method="POST" action="{{ route('admin.support-chats.store', $activeUser) }}" class="p-4 sm:p-5 bg-slate-950/60 border-t border-slate-800 flex gap-2.5">
                    @csrf
                    <input name="message" type="text" required placeholder="Tulis balasan Admin untuk {{ $activeUser->name }}..." class="flex-1 rounded-xl border border-slate-700 bg-slate-900 text-slate-100 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 outline-none transition">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 active:scale-95 transition shrink-0">
                        Kirim Balasan
                    </button>
                </form>
            </div>
        @else
            <div class="p-12 text-center text-sm text-slate-400">
                Pilih percakapan pengguna di panel sebelah kiri untuk membalas pesan.
            </div>
        @endif
    </div>
</div>
@endsection
