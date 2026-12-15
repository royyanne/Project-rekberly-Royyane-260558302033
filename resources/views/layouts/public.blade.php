<!DOCTYPE html>
<html lang="id" class="dark scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CrisPay — Transaksi Game & Jasa Digital, Dijamin 100% Aman')</title>
    <meta name="description" content="@yield('meta_description', 'CrisPay — Platform rekening bersama (escrow) terpercaya untuk transaksi game, produk, dan jasa digital dengan proteksi dana aman dan transparan.')">
    <meta name="theme-color" content="#060B14">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CrisPay">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="@yield('title', 'CrisPay — Transaksi Game & Jasa Digital, Dijamin 100% Aman')">
    <meta property="og:description" content="@yield('meta_description', 'CrisPay — Platform rekening bersama (escrow) terpercaya untuk transaksi game, produk, dan jasa digital dengan proteksi dana aman dan transparan.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/crispay-logo.png') }}?v=5">
    <meta property="og:image:alt" content="CrisPay — Platform Rekening Bersama & Escrow Aman">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'CrisPay — Transaksi Game & Jasa Digital, Dijamin 100% Aman')">
    <meta name="twitter:description" content="@yield('meta_description', 'CrisPay — Platform rekening bersama (escrow) terpercaya untuk transaksi game, produk, dan jasa digital dengan proteksi dana aman dan transparan.')">
    <meta name="twitter:image" content="{{ asset('images/crispay-logo.png') }}?v=5">
    <meta name="robots" content="index, follow">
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
<body class="dark-app hud-public cyber-grid-bg min-h-screen text-[#F8FAFC] antialiased flex flex-col font-sans overflow-x-hidden" data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-cyan-500 focus:text-slate-950 focus:font-bold focus:text-xs">Lewati ke konten utama</a>
    <div class="cyber-grid-layer" aria-hidden="true"></div>
    <div class="cyber-ambient-glow" aria-hidden="true"></div>

    <header class="bg-[#060B14]/88 backdrop-blur-xl border-b border-cyan-500/20 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <img src="{{ asset('images/crispay-mark.png') }}?v=5" alt="Logo CrisPay" class="w-9 h-9 rounded-xl object-cover border border-cyan-500/40 shadow-[0_0_20px_-2px_rgba(0,240,255,0.65)] group-hover:scale-105 transition">
                    <div>
                        <span class="text-lg font-extrabold tracking-wider text-[#F8FAFC]">CrisPay</span>
                        <span class="hidden sm:block text-[11px] text-[#00F0FF]/80 leading-none font-mono">Transaksi Nyaman, Semua Jadi Aman.</span>
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-[#94A3B8]">
                    <a href="{{ route('home') }}" class="hover:text-[#00F0FF] transition">Beranda</a>
                    <a href="{{ route('how-it-works') }}" class="hover:text-[#00F0FF] transition">Cara Kerja</a>
                    <a href="{{ route('about') }}" class="hover:text-[#00F0FF] transition">Tentang</a>
                    <a href="{{ route('faq') }}" class="hover:text-[#00F0FF] transition">FAQ</a>
                    <a href="{{ route('contact') }}" class="hover:text-[#00F0FF] transition">Kontak</a>
                </nav>

                <div class="hidden md:flex items-center gap-3">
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
                        <span data-connection-label>Online</span>
                    </button>
                    @auth
                        <a href="{{ route('dashboard') }}" class="hud-btn inline-flex items-center px-4 py-2 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-bold shadow-[0_0_18px_-4px_rgba(0,240,255,0.65)] transition">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hud-btn px-4 py-2 rounded-xl border border-cyan-500/30 text-sm font-semibold text-[#F8FAFC] hover:bg-cyan-500/10 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="hud-btn px-4 py-2 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-bold shadow-[0_0_18px_-4px_rgba(0,240,255,0.65)] transition">
                            Daftar Akun
                        </a>
                    @endauth
                </div>

                <button type="button" onclick="document.getElementById('mobile-nav').classList.toggle('hidden')" class="md:hidden p-2 rounded-xl border border-cyan-500/30 text-[#00F0FF] hover:bg-cyan-500/10" aria-label="Menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <div id="mobile-nav" class="hidden md:hidden border-t border-cyan-500/20 bg-[#060B14]/95 px-4 py-4 space-y-2">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-[#94A3B8] hover:text-[#00F0FF] hover:bg-cyan-500/10">Beranda</a>
            <a href="{{ route('how-it-works') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-[#94A3B8] hover:text-[#00F0FF] hover:bg-cyan-500/10">Cara Kerja</a>
            <a href="{{ route('about') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-[#94A3B8] hover:text-[#00F0FF] hover:bg-cyan-500/10">Tentang</a>
            <a href="{{ route('faq') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-[#94A3B8] hover:text-[#00F0FF] hover:bg-cyan-500/10">FAQ</a>
            <a href="{{ route('contact') }}" class="block px-3 py-2 rounded-xl text-sm font-medium text-[#94A3B8] hover:text-[#00F0FF] hover:bg-cyan-500/10">Kontak</a>
            <div class="pt-2 border-t border-cyan-500/20 flex flex-col gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="hud-btn w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-bold">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="hud-btn w-full text-center px-4 py-2.5 rounded-xl border border-cyan-500/30 text-sm font-semibold text-[#F8FAFC]">Masuk</a>
                    <a href="{{ route('register') }}" class="hud-btn w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-bold">Daftar Akun</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1 relative z-10">
        @if($errors->any())
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
                @include('components.flash-messages')
            </div>
        @else
            @include('components.flash-messages')
        @endif
        @yield('content')
    </main>

    <footer class="relative z-10 bg-[#060B14]/90 border-t border-cyan-500/20 text-[#94A3B8] mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5 mb-3">
                        <img src="{{ asset('images/crispay-mark.png') }}?v=5" alt="Logo CrisPay" class="w-8 h-8 rounded-xl object-cover border border-cyan-500/40 shadow-[0_0_16px_-2px_rgba(0,240,255,0.55)]">
                        <span class="text-lg font-extrabold text-[#F8FAFC] tracking-wider">CrisPay</span>
                    </div>
                    <p class="text-sm text-[#94A3B8] max-w-md leading-relaxed">
                        "Transaksi Nyaman, Semua Jadi Aman." — Platform rekening bersama terstruktur, transparan, dan terdokumentasi untuk melindungi penjual dan pembeli.
                    </p>
                </div>
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-widest text-[#00F0FF] mb-3">Navigasi</h4>
                    <ul class="space-y-0.5 text-sm">
                        <li><a href="{{ route('about') }}" class="inline-flex items-center min-h-[36px] hover:text-[#00F0FF] transition">Tentang CrisPay</a></li>
                        <li><a href="{{ route('how-it-works') }}" class="inline-flex items-center min-h-[36px] hover:text-[#00F0FF] transition">Cara Kerja</a></li>
                        <li><a href="{{ route('faq') }}" class="inline-flex items-center min-h-[36px] hover:text-[#00F0FF] transition">FAQ</a></li>
                        <li><a href="{{ route('contact') }}" class="inline-flex items-center min-h-[36px] hover:text-[#00F0FF] transition">Kontak</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-widest text-[#00F0FF] mb-3">Legal</h4>
                    <ul class="space-y-0.5 text-sm">
                        <li><a href="{{ route('terms') }}" class="inline-flex items-center min-h-[36px] hover:text-[#00F0FF] transition">Syarat &amp; Ketentuan</a></li>
                        <li><a href="{{ route('privacy') }}" class="inline-flex items-center min-h-[36px] hover:text-[#00F0FF] transition">Kebijakan Privasi</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-cyan-500/15 mt-10 pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} CrisPay. Seluruh hak cipta dilindungi.</p>
                <p class="font-mono text-[#00F0FF]/70">ESCROW COMMAND ARCHITECTURE</p>
            </div>
        </div>
    </footer>
</body>
</html>
