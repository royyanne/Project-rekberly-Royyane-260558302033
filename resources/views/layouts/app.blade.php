<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — REKBERLY')</title>
    <meta name="theme-color" content="#060B14">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Rajdhani:wght@600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/mecha-hud.css') }}?v={{ filemtime(public_path('css/mecha-hud.css')) }}">
    <script defer src="{{ asset('js/mecha-hud.js') }}?v={{ filemtime(public_path('js/mecha-hud.js')) }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js" integrity="sha384-9Ax3MmS9AClxJyd5/zafcXXjxmwFhZCdsT6HJoJjarvCaAkJlk5QDzjLJm+Wdx5F" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
</head>
@php
    $user = auth()->user();
    $unreadCount = $layoutUnreadCount ?? 0;
    $unreadSupportCount = $layoutUnreadSupportCount ?? 0;
    $latestNotifications = $layoutLatestNotifications ?? collect();
    $verifyingPaymentsCount = $layoutVerifyingPaymentsCount ?? 0;
    $initials = $user
        ? collect(explode(' ', trim($user->name)))->filter()->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('')
        : 'R';

    $searchRoute = match ($user?->role?->value) {
        'admin' => route('admin.transactions.index'),
        'seller' => route('seller.transactions.index'),
        default => route('buyer.transactions.index'),
    };

    $roleSubLabel = match ($user?->role?->value) {
        'admin' => 'Command Core // Admin',
        'seller' => 'Merchant Unit // Penjual',
        default => 'Escrow Unit // Pembeli',
    };

    $primaryNavItems = [];
    $utilityNavItems = [];

    if ($user) {
        $primaryNavItems = match (true) {
            $user->isAdmin() => [
                ['label' => 'Dashboard Admin', 'href' => route('admin.dashboard'), 'active' => request()->routeIs('admin.dashboard')],
                ['label' => 'Manajemen Pengguna', 'href' => route('admin.users.index'), 'active' => request()->routeIs('admin.users.*')],
                ['label' => 'Daftar Transaksi', 'href' => route('admin.transactions.index'), 'active' => request()->routeIs('admin.transactions.*')],
                ['label' => 'Verifikasi Pembayaran', 'href' => route('admin.payments.index'), 'active' => request()->routeIs('admin.payments.*'), 'badge' => $verifyingPaymentsCount, 'badge_tone' => 'cyan'],
                ['label' => 'Pencairan & Refund', 'href' => route('admin.payouts.index'), 'active' => request()->routeIs('admin.payouts.*')],
                ['label' => 'Pusat Sengketa & Refund', 'href' => route('admin.disputes.index'), 'active' => request()->routeIs('admin.disputes.*')],
                ['label' => 'Chat Pengguna', 'href' => route('admin.support-chats.index'), 'active' => request()->routeIs('admin.support-chats.*'), 'badge' => $unreadSupportCount, 'badge_tone' => 'rose', 'mobile_show_count' => true],
                ['label' => 'Audit Log', 'href' => route('admin.audit-logs.index'), 'active' => request()->routeIs('admin.audit-logs.*')],
                ['label' => 'Pengaturan QRIS', 'href' => route('admin.settings.qris.edit'), 'active' => request()->routeIs('admin.settings.qris.*')],
                ['label' => 'Pengaturan Platform', 'href' => route('admin.settings.index'), 'active' => request()->routeIs('admin.settings.index')],
                ['label' => 'Pengumuman Sistem', 'href' => route('admin.announcement.edit'), 'active' => request()->routeIs('admin.announcement.*')],
            ],
            $user->isSeller() => [
                ['label' => 'Dashboard Penjual', 'href' => route('seller.dashboard'), 'active' => request()->routeIs('seller.dashboard')],
                ['label' => 'Buat Transaksi', 'href' => route('seller.transactions.create'), 'active' => request()->routeIs('seller.transactions.create')],
                ['label' => 'Daftar Transaksi', 'href' => route('seller.transactions.index'), 'active' => request()->routeIs('seller.transactions.index') || request()->routeIs('seller.transactions.show')],
                ['label' => 'Riwayat Transaksi', 'href' => route('seller.transactions.history'), 'active' => request()->routeIs('seller.transactions.history')],
                ['label' => 'Riwayat Pencairan', 'href' => route('seller.payouts.index'), 'active' => request()->routeIs('seller.payouts.*')],
                ['label' => 'Sengketa & Refund', 'href' => route('disputes.index'), 'active' => request()->routeIs('disputes.*')],
            ],
            default => [
                ['label' => 'Dashboard Pembeli', 'href' => route('buyer.dashboard'), 'active' => request()->routeIs('buyer.dashboard')],
                ['label' => 'Undangan Transaksi', 'href' => route('buyer.invitations.index'), 'active' => request()->routeIs('buyer.invitations.*')],
                ['label' => 'Transaksi Berjalan', 'href' => route('buyer.transactions.index'), 'active' => request()->routeIs('buyer.transactions.index') || request()->routeIs('buyer.transactions.show') || request()->routeIs('buyer.transactions.pay')],
                ['label' => 'Riwayat Transaksi', 'href' => route('buyer.transactions.history'), 'active' => request()->routeIs('buyer.transactions.history')],
                ['label' => 'Pengembalian Dana', 'href' => route('buyer.refunds.index'), 'active' => request()->routeIs('buyer.refunds.*') || request()->routeIs('buyer.payouts.*')],
                ['label' => 'Sengketa & Refund', 'href' => route('disputes.index'), 'active' => request()->routeIs('disputes.*')],
            ],
        };

        if (! $user->isAdmin()) {
            $utilityNavItems[] = ['label' => 'Chat Admin', 'href' => route('support.chat'), 'active' => request()->routeIs('support.chat*'), 'badge' => $unreadSupportCount, 'badge_tone' => 'rose', 'mobile_show_count' => true];
        }

        $utilityNavItems[] = ['label' => 'Notifikasi', 'href' => route('notifications.index'), 'active' => request()->routeIs('notifications.*'), 'badge' => $unreadCount, 'badge_tone' => 'cyan', 'mobile_show_count' => true];
        $utilityNavItems[] = ['label' => 'Profil', 'href' => route('profile.edit'), 'active' => request()->routeIs('profile.*')];
    }
@endphp
<body class="dark-app hud-command cyber-grid-bg min-h-screen text-[#F8FAFC] antialiased font-sans overflow-x-hidden">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-cyan-500 focus:text-slate-950 focus:font-bold focus:text-xs">Lewati ke konten utama</a>
    <div class="cyber-grid-layer" aria-hidden="true"></div>
    <div class="cyber-ambient-glow" aria-hidden="true"></div>

    <div class="min-h-screen flex relative z-10">
        <!-- Sidebar Desktop -->
        <aside class="hidden lg:flex lg:flex-col lg:w-72 bg-[#070D19]/92 backdrop-blur-xl text-[#F8FAFC] border-r border-cyan-500/20 shrink-0 shadow-[4px_0_30px_-10px_rgba(0,240,255,0.18)]">
            <div class="h-16 flex items-center justify-between px-6 border-b border-cyan-500/20">
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#2563EB] to-[#00F0FF] text-slate-950 flex items-center justify-center shadow-[0_0_20px_-2px_rgba(0,240,255,0.75)] group-hover:scale-105 transition-transform duration-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-lg font-extrabold tracking-wider text-[#F8FAFC]">REKBERLY</span>
                        <span class="block text-[10px] font-mono uppercase tracking-[0.16em] text-[#00F0FF] leading-none">{{ $roleSubLabel }}</span>
                    </div>
                </a>
                <span class="relative flex h-2.5 w-2.5" title="Sistem Online">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#10B981] shadow-[0_0_8px_#10B981]"></span>
                </span>
            </div>

            <div class="p-4 border-b border-cyan-500/15">
                <div class="hud-card p-3.5 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#2563EB]/30 to-[#00F0FF]/25 border border-[#00F0FF]/40 text-[#00F0FF] font-extrabold text-sm flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#00F0FF]/15 text-[#00F0FF] border border-[#00F0FF]/35">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#10B981] animate-pulse"></span>
                            {{ $user->role->label() }}
                        </span>
                        <p class="text-sm font-bold text-[#F8FAFC] truncate mt-1">{{ $user->name }}</p>
                        <p class="text-xs text-[#94A3B8] truncate">{{ $user->email }}</p>
                    </div>
                </div>
            </div>

            <nav class="flex-1 p-4 space-y-1.5 text-sm font-medium overflow-y-auto">
                @include('layouts.partials.sidebar-nav', [
                    'primaryNavItems' => $primaryNavItems,
                    'utilityNavItems' => $utilityNavItems,
                    'variant' => 'desktop',
                ])
            </nav>

            <div class="p-4 border-t border-cyan-500/15">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="hud-btn w-full px-3.5 py-2.5 rounded-xl text-sm font-semibold text-rose-300 border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500/20 text-left active:scale-95 transition">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 h-16 bg-[#060B14]/88 backdrop-blur-xl border-b border-cyan-500/20 flex items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" onclick="toggleMobileDrawer()" class="lg:hidden p-2 rounded-xl border border-cyan-500/30 bg-[#0B1324]/80 text-[#00F0FF] hover:bg-cyan-500/10 active:scale-95 transition" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="text-sm sm:text-base font-extrabold tracking-wide text-[#F8FAFC] truncate flex items-center gap-1.5">
                        <span class="text-[#00F0FF] font-mono">[</span>
                        <span class="truncate">@yield('header', 'Dashboard')</span>
                        <span class="text-[#00F0FF] font-mono">]</span>
                    </h1>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Futuristic Topbar Search -->
                    <form method="GET" action="{{ $searchRoute }}" class="hidden md:flex items-center relative">
                        <span class="absolute left-3 text-[#00F0FF]/80 pointer-events-none">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input
                            name="search"
                            type="text"
                            value="{{ request('search') }}"
                            placeholder="Cari kode / transaksi..."
                            class="w-52 lg:w-64 rounded-xl bg-[#080E1A] border border-cyan-500/25 pl-9 pr-3 py-1.5 text-xs text-[#F8FAFC] placeholder:text-[#94A3B8] focus:border-[#00F0FF] focus:ring-1 focus:ring-cyan-400 outline-none"
                        >
                    </form>

                    <div
                        class="relative"
                        id="notification-wrapper"
                        x-data="{
                            unreadCount: {{ $unreadCount }},
                            poll() {
                                if (document.hidden) return;
                                fetch(@js(route('notifications.unread-summary')), { headers: { 'Accept': 'application/json' } })
                                    .then(r => r.ok ? r.json() : null)
                                    .then(d => { if (d && typeof d.unread_count === 'number') this.unreadCount = d.unread_count; })
                                    .catch(() => {});
                            }
                        }"
                        x-init="setInterval(() => poll(), 12000)"
                    >
                        <button type="button" onclick="toggleNotificationDropdown()" class="relative p-2 rounded-xl border border-cyan-500/25 bg-[#0B1324]/85 text-[#94A3B8] hover:text-[#00F0FF] hover:border-[#00F0FF]/60 active:scale-95 transition" :class="unreadCount > 0 ? 'animate-pulse-ring' : ''" title="Notifikasi" aria-label="Notifikasi">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span x-cloak x-show="unreadCount > 0" x-text="unreadCount > 99 ? '99+' : unreadCount" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#F43F5E] text-white text-[10px] font-bold flex items-center justify-center shadow-[0_0_10px_rgba(244,63,94,0.7)]">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        </button>

                        <div id="notification-dropdown" class="hidden origin-top-right scale-95 opacity-0 transition-all ease-out duration-200 absolute right-0 mt-2 w-80 sm:w-96 hud-card hud-modal-panel text-[#F8FAFC] z-50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-cyan-500/20 flex items-center justify-between">
                                <span class="text-sm font-bold text-[#F8FAFC]">Notifikasi (<span x-text="unreadCount">{{ $unreadCount }}</span>)</span>
                                <form x-cloak x-show="unreadCount > 0" method="POST" action="{{ route('notifications.read-all') }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-[#00F0FF] hover:underline">
                                        Tandai Semua Dibaca
                                    </button>
                                </form>
                            </div>

                            <div class="divide-y divide-cyan-500/15 max-h-80 overflow-y-auto">
                                @forelse($latestNotifications as $notif)
                                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-3 hover:bg-cyan-500/10 transition {{ $notif->isRead() ? 'bg-transparent' : 'bg-[#00F0FF]/10' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="text-xs font-bold text-[#F8FAFC]">{{ $notif->title }}</p>
                                                @if(! $notif->isRead())
                                                    <span class="w-2 h-2 rounded-full bg-[#00F0FF] shrink-0 mt-1 shadow-[0_0_8px_#00F0FF]"></span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-[#94A3B8] mt-0.5 line-clamp-2">{{ $notif->message }}</p>
                                            <p class="text-[11px] text-slate-500 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                                        </button>
                                    </form>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-[#94A3B8]">Belum ada notifikasi.</div>
                                @endforelse
                            </div>

                            <a href="{{ route('notifications.index') }}" class="block px-4 py-2.5 bg-[#080E1A]/90 border-t border-cyan-500/20 text-center text-xs font-semibold text-[#00F0FF] hover:bg-cyan-500/10">
                                Lihat Semua Notifikasi
                            </a>
                        </div>
                    </div>

                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 pl-3 border-l border-cyan-500/20 group">
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#2563EB] to-[#00F0FF] text-slate-950 text-xs font-extrabold flex items-center justify-center shadow-[0_0_12px_rgba(0,240,255,0.45)] group-hover:scale-105 transition-transform">
                            {{ $initials }}
                        </div>
                        <span class="text-sm font-semibold text-[#F8FAFC] group-hover:text-[#00F0FF] hidden sm:inline transition">
                            {{ $user->name }}
                        </span>
                    </a>
                </div>
            </header>

            <!-- Mobile Sidebar Drawer Overlay -->
            <div id="mobile-sidebar-backdrop" onclick="toggleMobileDrawer()" class="hidden fixed inset-0 z-40 bg-black/70 backdrop-blur-xs lg:hidden transition-opacity duration-200"></div>
            <div id="mobile-sidebar" class="hidden fixed inset-y-0 left-0 z-50 w-72 bg-[#070D19]/95 backdrop-blur-xl text-[#F8FAFC] border-r border-cyan-500/25 shadow-2xl lg:hidden flex flex-col -translate-x-full transition-transform duration-200 ease-out">
                <div class="h-16 flex items-center justify-between px-5 border-b border-cyan-500/20">
                    <span class="text-lg font-extrabold tracking-wider text-[#F8FAFC]">REKBERLY <span class="text-[#00F0FF] text-xs font-mono">HUD</span></span>
                    <button type="button" onclick="toggleMobileDrawer()" class="p-2 rounded-xl text-[#94A3B8] hover:text-[#00F0FF]" aria-label="Tutup Menu">&times;</button>
                </div>
                <nav class="flex-1 overflow-y-auto p-4 space-y-1.5 text-sm font-medium">
                    @include('layouts.partials.sidebar-nav', [
                        'primaryNavItems' => $primaryNavItems,
                        'utilityNavItems' => $utilityNavItems,
                        'variant' => 'mobile',
                    ])
                </nav>
                <form method="POST" action="{{ route('logout') }}" class="p-4 border-t border-cyan-500/20">
                    @csrf
                    <button type="submit" class="hud-btn w-full text-left px-3.5 py-2.5 rounded-xl text-rose-300 border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500/20 font-semibold transition">Keluar</button>
                </form>
            </div>

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto" id="main-content">
                @include('components.flash-messages')
                @if($user && ! $user->hasVerifiedEmail() && ! request()->routeIs('verification.*'))
                    <div class="mb-5 hud-card hud-card-amber p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs sm:text-sm text-amber-200">
                            <p class="font-bold text-amber-300">Alamat Email Belum Terverifikasi</p>
                            <p class="text-xs text-amber-200/80 mt-0.5">
                                Email <strong class="text-slate-100">{{ $user->email }}</strong> belum diverifikasi. Silakan verifikasi email Anda untuk klaim undangan transaksi dan keamanan akun penuh.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('verification.send') }}">
                                @csrf
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400 transition">
                                    Kirim Ulang Tautan Verifikasi
                                </button>
                            </form>
                            <a href="{{ route('verification.notice') }}" class="px-3.5 py-2 rounded-xl border border-amber-500/40 text-amber-200 text-xs font-semibold hover:bg-amber-500/15 transition">
                                Detail
                            </a>
                        </div>
                    </div>
                @endif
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

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
            if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') return;
            if (form.hasAttribute('data-no-disable')) return;

            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
                if (button.disabled) return;
                button.disabled = true;
                button.classList.add('opacity-70', 'cursor-wait');
                if (button.tagName === 'BUTTON' && !button.dataset.noLoadingText) {
                    button.dataset.originalText = button.textContent || '';
                    button.setAttribute('aria-busy', 'true');
                }
            });
        });
    </script>
</body>
</html>
