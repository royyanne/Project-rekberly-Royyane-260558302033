<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — REKBERLY')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
@php
    $user = auth()->user();
    $unreadCount = $user ? $user->unreadAppNotificationsCount() : 0;
    $unreadSupportCount = $user
        ? ($user->isAdmin()
            ? \App\Models\SupportMessage::query()->where('is_read_by_admin', false)->distinct('user_id')->count('user_id')
            : $user->unreadSupportMessagesCount())
        : 0;
    $latestNotifications = $user ? $user->appNotifications()->latest()->limit(5)->get() : collect();
    $initials = $user
        ? collect(explode(' ', trim($user->name)))->filter()->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('')
        : 'R';

    $theme = match ($user?->role?->value) {
        'admin' => [
            'brandSub' => 'text-indigo-400',
            'logoBox' => 'bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-500/20',
            'profileCard' => 'bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-500/20',
            'profileSub' => 'text-indigo-100',
            'activeMenu' => 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/25',
            'inactiveMenu' => 'text-slate-300 hover:bg-slate-800/80 hover:text-white',
            'avatar' => 'bg-gradient-to-br from-indigo-600 to-violet-600 text-white',
            'badgeActiveText' => 'bg-white text-indigo-700',
            'badgeIdle' => 'bg-indigo-500 text-white',
        ],
        'seller' => [
            'brandSub' => 'text-emerald-400',
            'logoBox' => 'bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-500/20',
            'profileCard' => 'bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-lg shadow-emerald-500/20',
            'profileSub' => 'text-emerald-100',
            'activeMenu' => 'bg-emerald-600 text-white shadow-lg shadow-emerald-500/25',
            'inactiveMenu' => 'text-slate-300 hover:bg-slate-800/80 hover:text-emerald-300',
            'avatar' => 'bg-gradient-to-br from-emerald-600 to-teal-600 text-white',
            'badgeActiveText' => 'bg-white text-emerald-700',
            'badgeIdle' => 'bg-emerald-500 text-white',
        ],
        default => [
            'brandSub' => 'text-cyan-400',
            'logoBox' => 'bg-gradient-to-br from-blue-600 to-cyan-600 text-white shadow-lg shadow-blue-500/20',
            'profileCard' => 'bg-gradient-to-br from-blue-600 to-cyan-600 text-white shadow-lg shadow-blue-500/20',
            'profileSub' => 'text-blue-100',
            'activeMenu' => 'bg-blue-600 text-white shadow-lg shadow-blue-500/25',
            'inactiveMenu' => 'text-slate-300 hover:bg-slate-800/80 hover:text-cyan-300',
            'avatar' => 'bg-gradient-to-br from-blue-600 to-cyan-600 text-white',
            'badgeActiveText' => 'bg-white text-blue-700',
            'badgeIdle' => 'bg-blue-500 text-white',
        ],
    };
@endphp
<body class="dark-app min-h-screen bg-slate-950 text-slate-100 antialiased font-sans">
    <div class="min-h-screen flex">
        <!-- Sidebar Desktop -->
        <aside class="hidden lg:flex lg:flex-col lg:w-72 bg-slate-900 text-slate-200 border-r border-slate-800 shrink-0">
            <div class="h-16 flex items-center gap-3 px-6 border-b border-slate-800">
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <div class="w-9 h-9 rounded-xl {{ $theme['logoBox'] }} flex items-center justify-center group-hover:scale-105 transition-transform duration-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-lg font-extrabold tracking-tight text-white">REKBERLY</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-widest {{ $theme['brandSub'] }} leading-none">Escrow Platform</span>
                    </div>
                </a>
            </div>

            <div class="p-4 border-b border-slate-800">
                <div class="{{ $theme['profileCard'] }} rounded-2xl p-3.5 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-xs text-white font-bold text-sm flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/20 text-white">
                            {{ $user->role->label() }}
                        </span>
                        <p class="text-sm font-bold text-white truncate mt-0.5">{{ $user->name }}</p>
                        <p class="text-xs {{ $theme['profileSub'] }} truncate">{{ $user->email }}</p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 p-4 space-y-1.5 text-sm font-medium overflow-y-auto">
                @if($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.dashboard') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Dashboard Admin</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.users.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Manajemen Pengguna</span>
                    </a>
                    <a href="{{ route('admin.transactions.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.transactions.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Daftar Transaksi</span>
                    </a>
                    @php
                        $verifyingPaymentsCount = \App\Models\Payment::query()
                            ->where('status', \App\Enums\PaymentStatus::Verifying)
                            ->count();
                    @endphp
                    <a href="{{ route('admin.payments.index') }}" class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.payments.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Verifikasi Pembayaran</span>
                        @if($verifyingPaymentsCount > 0)
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full animate-pulse {{ request()->routeIs('admin.payments.*') ? $theme['badgeActiveText'] : $theme['badgeIdle'] }}">
                                {{ $verifyingPaymentsCount }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('admin.payouts.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.payouts.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Pencairan & Refund</span>
                    </a>
                    <a href="{{ route('admin.disputes.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.disputes.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Pusat Refund</span>
                    </a>
                    <a href="{{ route('admin.support-chats.index') }}" class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.support-chats.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Chat Pengguna</span>
                        @if($unreadSupportCount > 0)
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full animate-pulse {{ request()->routeIs('admin.support-chats.*') ? $theme['badgeActiveText'] : 'bg-rose-600 text-white' }}">
                                {{ $unreadSupportCount }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.audit-logs.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Audit Log</span>
                    </a>
                    <a href="{{ route('admin.settings.qris.edit') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.settings.qris.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Pengaturan QRIS</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.settings.index') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Pengaturan Platform</span>
                    </a>
                    <a href="{{ route('admin.announcement.edit') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.announcement.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Pengumuman Sistem</span>
                    </a>
                @elseif($user->isSeller())
                    <a href="{{ route('seller.dashboard') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('seller.dashboard') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Dashboard Penjual</span>
                    </a>
                    <a href="{{ route('seller.transactions.create') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('seller.transactions.create') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Buat Transaksi</span>
                    </a>
                    <a href="{{ route('seller.transactions.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('seller.transactions.index') || request()->routeIs('seller.transactions.show') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Daftar Transaksi</span>
                    </a>
                    <a href="{{ route('seller.transactions.history') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('seller.transactions.history') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Riwayat Transaksi</span>
                    </a>
                    <a href="{{ route('seller.payouts.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('seller.payouts.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Riwayat Pencairan</span>
                    </a>
                    <a href="{{ route('disputes.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('disputes.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Refund</span>
                    </a>
                @else
                    <a href="{{ route('buyer.dashboard') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('buyer.dashboard') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Dashboard Pembeli</span>
                    </a>
                    <a href="{{ route('buyer.invitations.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('buyer.invitations.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Undangan Transaksi</span>
                    </a>
                    <a href="{{ route('buyer.transactions.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('buyer.transactions.index') || request()->routeIs('buyer.transactions.show') || request()->routeIs('buyer.transactions.pay') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Transaksi Berjalan</span>
                    </a>
                    <a href="{{ route('buyer.transactions.history') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('buyer.transactions.history') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Riwayat Transaksi</span>
                    </a>
                    <a href="{{ route('buyer.refunds.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('buyer.refunds.*') || request()->routeIs('buyer.payouts.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Pengembalian Dana</span>
                    </a>
                    <a href="{{ route('disputes.index') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('disputes.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Refund</span>
                    </a>
                @endif

                <div class="pt-3 mt-3 border-t border-slate-800 space-y-1.5">
                    @if(! $user->isAdmin())
                        <a href="{{ route('support.chat') }}" class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('support.chat*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                            <span class="group-hover:translate-x-1 transition-transform duration-200">Chat Admin</span>
                            @if($unreadSupportCount > 0)
                                <span class="px-2 py-0.5 text-xs font-bold rounded-full animate-pulse {{ request()->routeIs('support.chat*') ? $theme['badgeActiveText'] : 'bg-rose-600 text-white' }}">
                                    {{ $unreadSupportCount }}
                                </span>
                            @endif
                        </a>
                    @endif
                    <a href="{{ route('notifications.index') }}" class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('notifications.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Notifikasi</span>
                        @if($unreadCount > 0)
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full animate-pulse {{ request()->routeIs('notifications.*') ? $theme['badgeActiveText'] : 'bg-rose-600 text-white' }}">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('profile.edit') }}" class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-all duration-200 {{ request()->routeIs('profile.*') ? $theme['activeMenu'] : $theme['inactiveMenu'] }}">
                        <span class="group-hover:translate-x-1 transition-transform duration-200">Profil</span>
                    </a>
                </div>
            </nav>

            <div class="p-4 border-t border-slate-800">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full px-3.5 py-2.5 rounded-xl text-sm font-semibold text-rose-400 hover:bg-slate-800 text-left active:scale-95 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-16 bg-slate-900/85 backdrop-blur-md border-b border-slate-800 flex items-center justify-between px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="toggleMobileDrawer()" class="lg:hidden p-2 rounded-xl text-slate-300 hover:bg-slate-800 active:scale-95 transition" aria-label="Menu">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="text-base sm:text-lg font-bold text-slate-100 truncate">@yield('header', 'Dashboard')</h1>
                </div>

                <div class="flex items-center gap-3">
                    <div
                        class="relative"
                        id="notification-wrapper"
                        x-data="{
                            unreadCount: {{ $unreadCount }},
                            poll() {
                                fetch(@js(route('notifications.unread-summary')), { headers: { 'Accept': 'application/json' } })
                                    .then(r => r.ok ? r.json() : null)
                                    .then(d => { if (d && typeof d.unread_count === 'number') this.unreadCount = d.unread_count; })
                                    .catch(() => {});
                            }
                        }"
                        x-init="setInterval(() => poll(), 12000)"
                    >
                        <button type="button" onclick="toggleNotificationDropdown()" class="relative p-2 rounded-xl text-slate-300 hover:bg-slate-800 active:scale-95 transition" :class="unreadCount > 0 ? 'animate-pulse-ring' : ''" title="Notifikasi" aria-label="Notifikasi">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount" class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        </button>

                        <div id="notification-dropdown" class="hidden origin-top-right scale-95 opacity-0 transition-all ease-out duration-200 absolute right-0 mt-2 w-80 sm:w-96 bg-slate-900 border border-slate-800 text-slate-200 rounded-2xl shadow-2xl shadow-black/50 z-50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-800 flex items-center justify-between">
                                <span class="text-sm font-bold text-slate-100">Notifikasi (<span x-text="unreadCount">{{ $unreadCount }}</span>)</span>
                                @if($unreadCount > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-blue-400 hover:underline">
                                            Tandai Semua Dibaca
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="divide-y divide-slate-800 max-h-80 overflow-y-auto">
                                @forelse($latestNotifications as $notif)
                                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-3 hover:bg-slate-800/70 transition {{ $notif->isRead() ? 'bg-slate-900' : 'bg-blue-500/10' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-xs font-bold text-slate-100">{{ $notif->title }}</p>
                                                @if(! $notif->isRead())
                                                    <span class="w-2 h-2 rounded-full bg-blue-400 shrink-0 mt-1"></span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-400 mt-0.5 line-clamp-2">{{ $notif->message }}</p>
                                            <p class="text-[11px] text-slate-500 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                                        </button>
                                    </form>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-slate-400">Belum ada notifikasi.</div>
                                @endforelse
                            </div>

                            <a href="{{ route('notifications.index') }}" class="block px-4 py-2.5 bg-slate-950/60 border-t border-slate-800 text-center text-xs font-semibold text-blue-400 hover:bg-slate-800">
                                Lihat Semua Notifikasi
                            </a>
                        </div>
                    </div>

                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 pl-2 border-l border-slate-800 group">
                        <div class="w-8 h-8 rounded-xl {{ $theme['avatar'] }} text-xs font-bold flex items-center justify-center group-hover:scale-105 transition-transform">
                            {{ $initials }}
                        </div>
                        <span class="text-sm font-semibold text-slate-200 group-hover:text-white hidden sm:inline transition">
                            {{ $user->name }}
                        </span>
                    </a>
                </div>
            </header>

            <!-- Mobile Sidebar Drawer Overlay -->
            <div id="mobile-sidebar-backdrop" onclick="toggleMobileDrawer()" class="hidden fixed inset-0 z-40 bg-black/60 backdrop-blur-xs lg:hidden transition-opacity duration-200"></div>
            <div id="mobile-sidebar" class="hidden fixed inset-y-0 left-0 z-50 w-72 bg-slate-900 text-slate-200 border-r border-slate-800 shadow-2xl lg:hidden flex flex-col -translate-x-full transition-transform duration-200 ease-out">
                <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800">
                    <span class="text-lg font-extrabold text-white">REKBERLY</span>
                    <button type="button" onclick="toggleMobileDrawer()" class="p-2 rounded-xl text-slate-400 hover:text-white" aria-label="Tutup Menu">&times;</button>
                </div>
                <div class="flex-1 overflow-y-auto p-4 space-y-1.5 text-sm font-medium">
                    <a href="{{ route('dashboard') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Dashboard</a>
                    @if($user->isSeller())
                        <a href="{{ route('seller.transactions.create') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Buat Transaksi</a>
                        <a href="{{ route('seller.transactions.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Daftar Transaksi</a>
                        <a href="{{ route('seller.payouts.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Riwayat Pencairan</a>
                    @elseif($user->isBuyer())
                        <a href="{{ route('buyer.invitations.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Undangan Transaksi</a>
                        <a href="{{ route('buyer.transactions.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Transaksi Berjalan</a>
                        <a href="{{ route('buyer.refunds.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Pengembalian Dana</a>
                    @elseif($user->isAdmin())
                        <a href="{{ route('admin.users.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Pengguna</a>
                        <a href="{{ route('admin.transactions.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Transaksi</a>
                        <a href="{{ route('admin.payments.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Verifikasi Pembayaran</a>
                        <a href="{{ route('admin.payouts.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Pencairan & Refund</a>
                        <a href="{{ route('admin.disputes.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Pusat Refund</a>
                        <a href="{{ route('admin.support-chats.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Chat Pengguna ({{ $unreadSupportCount }})</a>
                        <a href="{{ route('admin.settings.qris.edit') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Pengaturan QRIS</a>
                        <a href="{{ route('admin.announcement.edit') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Pengumuman Sistem</a>
                    @endif
                    @if(! $user->isAdmin())
                        <a href="{{ route('support.chat') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Chat Admin ({{ $unreadSupportCount }})</a>
                    @endif
                    <a href="{{ route('disputes.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Refund</a>
                    <a href="{{ route('notifications.index') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Notifikasi ({{ $unreadCount }})</a>
                    <a href="{{ route('profile.edit') }}" class="block px-3.5 py-2.5 rounded-xl {{ $theme['inactiveMenu'] }} transition">Profil</a>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="p-4 border-t border-slate-800">
                    @csrf
                    <button type="submit" class="w-full text-left px-3.5 py-2.5 rounded-xl text-rose-400 hover:bg-slate-800 font-semibold transition">Keluar</button>
                </form>
            </div>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto animate-fade-in-up">
                @include('components.flash-messages')
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        function toggleMobileDrawer() {
            const drawer = document.getElementById('mobile-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            if (!drawer || !backdrop) return;

            const isHidden = drawer.classList.contains('hidden');
            if (isHidden) {
                drawer.classList.remove('hidden');
                backdrop.classList.remove('hidden');
                requestAnimationFrame(() => drawer.classList.remove('-translate-x-full'));
            } else {
                drawer.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                setTimeout(() => drawer.classList.add('hidden'), 200);
            }
        }

        function toggleNotificationDropdown() {
            const dropdown = document.getElementById('notification-dropdown');
            if (!dropdown) return;
            const isHidden = dropdown.classList.contains('hidden');
            if (isHidden) {
                dropdown.classList.remove('hidden');
                requestAnimationFrame(() => {
                    dropdown.classList.remove('scale-95', 'opacity-0');
                    dropdown.classList.add('scale-100', 'opacity-100');
                });
            } else {
                dropdown.classList.remove('scale-100', 'opacity-100');
                dropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => dropdown.classList.add('hidden'), 200);
            }
        }

        document.addEventListener('click', function (event) {
            const wrapper = document.getElementById('notification-wrapper');
            const dropdown = document.getElementById('notification-dropdown');
            if (wrapper && dropdown && !wrapper.contains(event.target) && !dropdown.classList.contains('hidden')) {
                dropdown.classList.remove('scale-100', 'opacity-100');
                dropdown.classList.add('scale-95', 'opacity-0');
                setTimeout(() => dropdown.classList.add('hidden'), 200);
            }
        });
    </script>
</body>
</html>
