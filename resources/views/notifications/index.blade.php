@extends('layouts.app')

@section('title', 'Notifikasi — REKBERLY')
@section('header', 'Pusat Notifikasi')

@section('content')
<div class="max-w-4xl space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 text-xs font-semibold">
            <a href="{{ route('notifications.index') }}" class="px-3.5 py-1.5 rounded-lg transition {{ $filter !== 'unread' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                Semua
            </a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="px-3.5 py-1.5 rounded-lg transition {{ $filter === 'unread' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                Belum Dibaca ({{ $unreadCount }})
            </a>
        </div>

        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Tandai Semua Sudah Dibaca
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100 overflow-hidden">
        @forelse($notifications as $notification)
            @php
                $categoryBadge = match (true) {
                    str_starts_with($notification->type, 'payment') => ['bg-emerald-500/15 text-emerald-300', 'Rp'],
                    str_starts_with($notification->type, 'dispute') => ['bg-rose-500/15 text-rose-300', '!'],
                    str_starts_with($notification->type, 'payout') => ['bg-purple-500/15 text-purple-300', 'TF'],
                    str_starts_with($notification->type, 'order') => ['bg-cyan-500/15 text-cyan-300', 'OK'],
                    default => ['bg-blue-500/15 text-blue-300', 'TX'],
                };
            @endphp
            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $notification->isRead() ? 'bg-slate-900/60' : 'bg-blue-500/10' }}">
                <div class="flex items-start gap-3.5">
                    <div class="w-9 h-9 rounded-xl {{ $categoryBadge[0] }} flex items-center justify-center text-xs font-bold shrink-0">
                        {{ $categoryBadge[1] }}
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            @if(! $notification->isRead())
                                <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
                            @endif
                            <h3 class="font-bold text-sm text-slate-900">{{ $notification->title }}</h3>
                        </div>
                        <p class="text-sm text-slate-600 mt-1">{{ $notification->message }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-lg {{ $notification->action_url ? 'bg-blue-600 text-white hover:bg-blue-700' : 'border border-slate-300 text-slate-700 hover:bg-slate-50' }} text-xs font-semibold transition">
                        {{ $notification->action_url ? 'Lihat Detail' : 'Tandai Dibaca' }}
                    </button>
                </form>
            </div>
        @empty
            <div class="p-8 text-center text-sm text-slate-500">
                {{ $filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.' }}
            </div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
@endsection
