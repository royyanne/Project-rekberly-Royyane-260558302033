<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — CrisPay')</title>
    <meta name="description" content="@yield('meta_description', 'CrisPay — Platform rekening bersama (escrow) terpercaya untuk transaksi game, produk, dan jasa digital dengan proteksi dana aman dan transparan.')">
    <meta name="theme-color" content="#060B14">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CrisPay">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="@yield('title', 'Dashboard — CrisPay')">
    <meta property="og:description" content="@yield('meta_description', 'CrisPay — Platform rekening bersama (escrow) terpercaya untuk transaksi game, produk, dan jasa digital dengan proteksi dana aman dan transparan.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/crispay-logo.png') }}?v=5">
    <meta property="og:image:alt" content="CrisPay — Platform Rekening Bersama & Escrow Aman">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Dashboard — CrisPay')">
    <meta name="twitter:description" content="@yield('meta_description', 'CrisPay — Platform rekening bersama (escrow) terpercaya untuk transaksi game, produk, dan jasa digital dengan proteksi dana aman dan transparan.')">
    <meta name="twitter:image" content="{{ asset('images/crispay-logo.png') }}?v=5">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=5">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=5">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=5">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Rajdhani:wght@600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/mecha-hud.css') }}?v={{ filemtime(public_path('css/mecha-hud.css')) }}">
    <script defer src="{{ asset('js/mecha-hud.js') }}?v={{ filemtime(public_path('js/mecha-hud.js')) }}"></script>
    <script defer src="{{ asset('js/connection-manager.js') }}?v={{ filemtime(public_path('js/connection-manager.js')) }}"></script>
</head>
@php
    $user = auth()->user();
    $unreadCount = $layoutUnreadCount ?? 0;
    $unreadSupportCount = $layoutUnreadSupportCount ?? 0;
    $latestNotifications = $layoutLatestNotifications ?? collect();
    $verifyingPaymentsCount = $layoutVerifyingPaymentsCount ?? 0;
    $initials = $user
        ? collect(explode(' ', trim($user->name)))->filter()->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))->take(2)->implode('')
        : 'C';

    $searchRoute = match ($user?->role?->value) {
        'admin' => route('admin.transactions.index'),
        'seller' => route('seller.transactions.index'),
        default => route('buyer.transactions.index'),
    };

    $roleSubLabel = match ($user?->role?->value) {
        'admin' => 'Admin Panel • CrisPay',
        'seller' => 'Portal Penjual • CrisPay',
        default => 'Portal Pembeli • CrisPay',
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
<body class="dark-app hud-command cyber-grid-bg min-h-screen text-[#F8FAFC] antialiased font-sans overflow-x-hidden" data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-cyan-500 focus:text-slate-950 focus:font-bold focus:text-xs">Lewati ke konten utama</a>
    <div class="cyber-grid-layer" aria-hidden="true"></div>
    <div class="cyber-ambient-glow" aria-hidden="true"></div>

    <div class="min-h-screen flex relative z-10">
        <!-- Sidebar Desktop -->
        <aside class="hidden lg:flex lg:flex-col lg:w-72 bg-[#070D19]/92 backdrop-blur-xl text-[#F8FAFC] border-r border-cyan-500/20 shrink-0 shadow-[4px_0_30px_-10px_rgba(0,240,255,0.18)]">
            <div class="h-16 flex items-center justify-between px-6 border-b border-cyan-500/20">
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/crispay-mark.png') }}?v=5" alt="Logo CrisPay" class="w-9 h-9 rounded-xl object-cover border border-cyan-500/40 shadow-[0_0_20px_-2px_rgba(0,240,255,0.65)] group-hover:scale-105 transition-transform duration-200">
                    <div>
                        <span class="text-lg font-extrabold tracking-wider text-[#F8FAFC]">CrisPay</span>
                        <span class="block text-[10px] font-mono uppercase tracking-[0.16em] text-[#00F0FF] leading-none">{{ $roleSubLabel }}</span>
                    </div>
                </a>
                <span class="relative flex h-2.5 w-2.5" title="Terhubung ke server CrisPay" data-connection-indicator data-indicator-variant="dot">
                    <span data-connection-ping class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                    <span data-connection-dot class="relative inline-flex rounded-full h-2.5 w-2.5 bg-[#10B981] shadow-[0_0_8px_#10B981]"></span>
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

                <div class="flex items-center gap-2.5 sm:gap-3">
                    <!-- Live Online / Offline Status Pill -->
                    <button
                        type="button"
                        onclick="window.CrisPayConnection?.checkNow()"
                        data-connection-indicator
                        data-indicator-variant="pill"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border border-emerald-500/30 bg-emerald-500/10 text-emerald-300 transition-colors"
                        title="Terhubung ke server CrisPay"
                    >
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span data-connection-ping class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                            <span data-connection-dot class="relative inline-flex rounded-full h-2 w-2 bg-[#10B981] shadow-[0_0_8px_#10B981]"></span>
                        </span>
                        <span data-connection-label class="hidden xs:inline sm:inline">Online</span>
                    </button>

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

                    <livewire:notification-bell />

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
                    <span class="text-lg font-extrabold tracking-wider text-[#F8FAFC]">CrisPay <span class="text-[#00F0FF] text-xs font-mono">HUD</span></span>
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

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
            if (form.hasAttribute('wire:submit') || form.hasAttribute('wire:submit.prevent')) return;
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
