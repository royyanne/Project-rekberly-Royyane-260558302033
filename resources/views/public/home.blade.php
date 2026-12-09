<!DOCTYPE html>
<html lang="id" class="scroll-smooth dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>REKBERLY — Transaksi Game & Jasa Digital, Dijamin 100% Aman</title>
    <meta name="description" content="REKBERLY adalah platform rekening bersama (escrow) untuk transaksi game dan jasa digital. Transaksi nyaman, dana aman ditahan, verifikasi QRIS, dan mediasi sengketa transparan.">
    <meta name="theme-color" content="#060B14">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="REKBERLY — Transaksi Game & Jasa Digital, Dijamin 100% Aman">
    <meta property="og:description" content="Platform rekening bersama (escrow) terpercaya untuk jual-beli akun game, item digital, dan jasa freelance.">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Rajdhani:wght@600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/mecha-hud.css') }}?v={{ filemtime(public_path('css/mecha-hud.css')) }}">
    <script defer src="{{ asset('js/mecha-hud.js') }}?v={{ filemtime(public_path('js/mecha-hud.js')) }}"></script>
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "WebApplication",
            "name": "REKBERLY",
            "url": "{{ url('/') }}",
            "applicationCategory": "FinanceApplication",
            "operatingSystem": "Web",
            "description": "Platform rekening bersama (escrow) terpercaya untuk transaksi game dan jasa digital."
        }
    </script>
</head>
<body class="hud-public cyber-grid-bg min-h-screen text-[#F8FAFC] font-inter antialiased overflow-x-hidden selection:bg-cyan-500/30 selection:text-cyan-200">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-cyan-500 focus:text-slate-950 focus:font-bold focus:text-xs">Lewati ke konten utama</a>

    <!-- Animated Cyber Grid Pattern -->
    <div class="cyber-grid-layer" aria-hidden="true"></div>
    <div class="cyber-ambient-glow" aria-hidden="true"></div>

    <!-- 1. Navbar (Sticky Glassmorphism) -->
    <header class="sticky top-0 z-50 bg-[#060B14]/88 backdrop-blur-xl border-b border-cyan-500/20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-18 py-3">
                <!-- Left: Logo -->
                <a href="{{ route('home') }}" class="flex items-center gap-3 group shrink-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#3B82F6] to-[#06B6D4] text-white flex items-center justify-center shadow-[0_0_20px_-4px_rgba(6,182,212,0.65)] group-hover:scale-105 transition-transform duration-300">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>
                    <div>
                        <span class="font-jakarta text-lg font-extrabold tracking-tight text-white block leading-none">REKBERLY</span>
                        <span class="hidden sm:block text-[11px] text-slate-400 mt-1 leading-none">Transaksi Nyaman, Semua Jadi Aman.</span>
                    </div>
                </a>

                <!-- Center: Smooth-Scroll Navigation -->
                <nav class="hidden lg:flex items-center gap-7 text-sm font-medium text-slate-300">
                    <a href="#beranda" class="hover:text-[#06B6D4] transition-colors">Beranda</a>
                    <a href="#cara-kerja" class="hover:text-[#06B6D4] transition-colors">Cara Kerja</a>
                    <a href="#kalkulator" class="hover:text-[#06B6D4] transition-colors">Kalkulator</a>
                    <a href="#testimoni" class="hover:text-[#06B6D4] transition-colors">Testimoni</a>
                    <a href="#faq" class="hover:text-[#06B6D4] transition-colors">FAQ</a>
                </nav>

                <!-- Right: Auth Buttons -->
                <div class="hidden md:flex items-center gap-3 shrink-0">
                    @auth
                        <a href="{{ route('dashboard') }}" class="hud-btn px-5 py-2.5 bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-extrabold shadow-[0_0_24px_-4px_rgba(0,240,255,0.65)] hover:brightness-110 transition-all">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hud-btn px-4 py-2.5 border border-cyan-500/35 bg-[#080E1A] text-sm font-semibold text-[#F8FAFC] hover:border-[#00F0FF] transition-all">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="hud-btn px-5 py-2.5 bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-extrabold shadow-[0_0_24px_-4px_rgba(0,240,255,0.65)] hover:brightness-110 transition-all">
                            Daftar Akun
                        </a>
                    @endauth
                </div>

                <!-- Mobile Hamburger -->
                <button type="button" id="mobile-menu-btn" onclick="toggleMobileLandingNav()" aria-expanded="false" aria-label="Buka Menu"
                        class="lg:hidden p-2.5 rounded-xl border border-slate-800 bg-[#111827]/80 text-slate-300 hover:text-white hover:border-cyan-500/40 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu Drawer -->
        <div id="mobile-landing-nav" class="hidden lg:hidden border-t border-slate-800/80 bg-[#090D16]/95 backdrop-blur-xl px-4 py-4 space-y-1.5">
            <a href="#beranda" onclick="toggleMobileLandingNav(true)" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/70 hover:text-[#06B6D4] transition">Beranda</a>
            <a href="#cara-kerja" onclick="toggleMobileLandingNav(true)" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/70 hover:text-[#06B6D4] transition">Cara Kerja</a>
            <a href="#kalkulator" onclick="toggleMobileLandingNav(true)" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/70 hover:text-[#06B6D4] transition">Kalkulator</a>
            <a href="#testimoni" onclick="toggleMobileLandingNav(true)" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/70 hover:text-[#06B6D4] transition">Testimoni</a>
            <a href="#faq" onclick="toggleMobileLandingNav(true)" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:bg-slate-800/70 hover:text-[#06B6D4] transition">FAQ</a>
            <div class="pt-3 mt-2 border-t border-slate-800 flex flex-col sm:flex-row gap-2.5">
                @auth
                    <a href="{{ route('dashboard') }}" class="w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-sm font-semibold">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="w-full text-center px-4 py-2.5 rounded-xl border border-slate-700 text-sm font-semibold text-slate-200 hover:bg-slate-800/60">Masuk</a>
                    <a href="{{ route('register') }}" class="w-full text-center px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-sm font-semibold">Daftar Akun</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="relative z-10">

        <!-- 2. Hero Section -->
        <section id="beranda" class="relative pt-14 pb-16 sm:pt-20 sm:pb-24 overflow-hidden">
            <!-- Soft Radial Cyan Glow -->
            <div class="pointer-events-none absolute -top-24 left-1/2 -translate-x-1/2 w-[820px] h-[480px] rounded-full opacity-40 blur-3xl"
                 style="background: radial-gradient(circle, rgba(6, 182, 212, 0.36) 0%, rgba(59, 130, 246, 0.22) 45%, rgba(9, 13, 22, 0) 75%);"
                 aria-hidden="true">
            </div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">

                    <!-- Kolom Kiri: Value Proposition -->
                    <div class="lg:col-span-6 space-y-6 animate-hud-boot">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-[#00F0FF]/10 border border-[#00F0FF]/45 text-[#00F0FF] text-xs font-mono font-bold tracking-wider uppercase shadow-[0_0_18px_-6px_rgba(0,240,255,0.55)]">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-[#10B981]"></span>
                            </span>
                            <span>[ ESCROW COMMAND ] &bull; Rekening Bersama Terverifikasi &amp; Aman</span>
                        </div>

                        <h1 class="hud-display text-4xl sm:text-5xl lg:text-[3.4rem] font-bold tracking-tight text-[#F8FAFC] leading-[1.08]">
                            Transaksi Game &amp; Jasa Digital,
                            <span class="bg-gradient-to-r from-[#00F0FF] via-[#2563EB] to-cyan-300 bg-clip-text text-transparent">
                                Dijamin 100% Aman.
                            </span>
                        </h1>

                        <p class="text-base sm:text-lg text-slate-400 leading-relaxed max-w-xl">
                            Platform Rekber terpercaya untuk jual beli akun game, item, jasa digital, dan elektronik. Dana pembeli ditahan aman, verifikasi QRIS instan, pencairan cepat.
                        </p>

                        <!-- Grup Tombol CTA -->
                        <div class="flex flex-wrap items-center gap-3.5 pt-1">
                            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                               class="hud-btn inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 font-extrabold text-sm shadow-[0_0_30px_-4px_rgba(0,240,255,0.75)] hover:brightness-110 hover:-translate-y-0.5 transition-all duration-300">
                                <span>Mulai Transaksi Sekarang</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                                </svg>
                            </a>
                            <a href="#cara-kerja"
                               class="hud-btn inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-[#0B1324]/85 border border-cyan-500/30 text-[#F8FAFC] font-semibold text-sm hover:border-[#00F0FF] hover:-translate-y-0.5 transition-all duration-300">
                                <span>Pelajari Cara Kerja</span>
                            </a>
                            <a href="{{ route('transaction-room.preview') }}"
                               class="hud-btn inline-flex items-center gap-2 px-4 py-3.5 rounded-xl bg-[#00F0FF]/10 border border-[#00F0FF]/35 text-[#00F0FF] font-semibold text-sm hover:bg-[#00F0FF]/15 hover:-translate-y-0.5 transition-all duration-300">
                                <svg class="w-4 h-4 text-[#00F0FF]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                                <span>Lihat Demo Ruang Transaksi</span>
                            </a>
                        </div>

                        <!-- Trust Micro-badges -->
                        <div class="pt-2 flex flex-wrap items-center gap-x-6 gap-y-2.5 text-xs font-medium text-slate-300">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] flex items-center justify-center shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <span>Dana Ditahan Aman</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] flex items-center justify-center shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <span>Verifikasi Otomatis</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] flex items-center justify-center shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <span>Resolusi Sengketa 24/7</span>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Interactive UI Mockup Cards -->
                    <div class="lg:col-span-6 relative lg:pb-10 lg:pr-6">
                        <div class="pointer-events-none absolute -inset-4 bg-gradient-to-tr from-[#3B82F6]/20 via-[#06B6D4]/15 to-[#10B981]/15 rounded-3xl blur-2xl" aria-hidden="true"></div>

                        <!-- Kartu Utama: Status Transaksi -->
                        <div class="hud-card animate-hud-boot p-5 sm:p-6 hover:-translate-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-800/80">
                                <div>
                                    <p class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Escrow Live Monitor</p>
                                    <p class="font-jakarta font-extrabold text-base text-white font-mono mt-0.5">#RB-20489</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] text-xs font-semibold">
                                    <span class="relative flex h-2 w-2">
                                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-75"></span>
                                        <span class="relative inline-flex rounded-full h-2 w-2 bg-[#10B981]"></span>
                                    </span>
                                    Dana Ditahan Aman
                                </span>
                            </div>

                            <!-- Detail Transaksi -->
                            <div class="grid grid-cols-2 gap-3 py-4 border-b border-slate-800/80 text-xs">
                                <div class="p-3 rounded-xl bg-[#090D16]/70 border border-slate-800/80">
                                    <p class="text-slate-400">Jumlah</p>
                                    <p class="font-jakarta font-bold text-sm text-white tabular-nums mt-0.5">Rp 350.000</p>
                                </div>
                                <div class="p-3 rounded-xl bg-[#090D16]/70 border border-slate-800/80">
                                    <p class="text-slate-400">Kategori</p>
                                    <p class="font-semibold text-cyan-300 mt-0.5 truncate">Jual Beli Akun Game</p>
                                </div>
                                <div class="p-3 rounded-xl bg-[#090D16]/70 border border-slate-800/80">
                                    <p class="text-slate-400">Pembeli</p>
                                    <p class="font-mono font-semibold text-slate-200 mt-0.5">@budi_gaming</p>
                                </div>
                                <div class="p-3 rounded-xl bg-[#090D16]/70 border border-slate-800/80">
                                    <p class="text-slate-400">Penjual</p>
                                    <p class="font-mono font-semibold text-slate-200 mt-0.5">@digital_store</p>
                                </div>
                            </div>

                            <!-- 4 Langkah Progress Vertikal -->
                            <div class="pt-4 space-y-3 text-xs">
                                <!-- 1. Selesai (centang biru) -->
                                <div class="flex items-center gap-3">
                                    <div class="w-7 h-7 rounded-lg bg-[#3B82F6]/20 border border-[#3B82F6]/40 text-[#3B82F6] flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                    <div class="flex-1 flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-200">1. Undangan dibuat</span>
                                        <span class="text-[11px] font-semibold text-[#3B82F6]">Selesai</span>
                                    </div>
                                </div>

                                <!-- 2. Selesai (centang biru) -->
                                <div class="flex items-center gap-3">
                                    <div class="w-7 h-7 rounded-lg bg-[#3B82F6]/20 border border-[#3B82F6]/40 text-[#3B82F6] flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                    <div class="flex-1 flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-200">2. Pembayaran QRIS Berhasil</span>
                                        <span class="text-[11px] font-semibold text-[#3B82F6]">Selesai</span>
                                    </div>
                                </div>

                                <!-- 3. Aktif (ikon gembok hijau menyala) -->
                                <div class="flex items-center gap-3 p-2.5 -mx-2.5 rounded-xl bg-[#10B981]/10 border border-[#10B981]/30">
                                    <div class="w-7 h-7 rounded-lg bg-[#10B981]/20 border border-[#10B981]/50 text-[#10B981] flex items-center justify-center shrink-0 shadow-[0_0_14px_rgba(16,185,129,0.5)]">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                        </svg>
                                    </div>
                                    <div class="flex-1 flex items-center justify-between gap-2">
                                        <span class="font-bold text-white">3. Dana Ditahan Rekber</span>
                                        <span class="text-[11px] font-bold text-[#10B981]">Aktif</span>
                                    </div>
                                </div>

                                <!-- 4. Menunggu (ikon jam pasir abu-abu) -->
                                <div class="flex items-center gap-3 opacity-80">
                                    <div class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-700 text-slate-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 22h14M5 2h14M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/>
                                        </svg>
                                    </div>
                                    <div class="flex-1 flex items-center justify-between gap-2">
                                        <span class="font-medium text-slate-400">4. Penyerahan Akun &amp; Konfirmasi</span>
                                        <span class="text-[11px] font-medium text-slate-400">Menunggu</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Kartu Melayang Kanan: QRIS Verification Card -->
                        <div class="mt-4 lg:mt-0 lg:absolute lg:-right-2 lg:-bottom-2 lg:w-68 hud-card hud-card-emerald animate-hud-boot p-4 hover:-translate-y-1">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] text-[10px] font-bold">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    QRIS Terverifikasi Merchant
                                </span>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="w-16 h-16 rounded-xl bg-white p-1.5 shrink-0 shadow-inner">
                                    <svg role="img" viewBox="0 0 36 36" class="w-full h-full text-slate-900" fill="currentColor" aria-label="QRIS Merchant Dummy">
                                        <path d="M2 2h10v10H2V2zm2 2v6h6V4H4zm2 2h2v2H6V6zM24 2h10v10H24V2zm2 2v6h6V4h-6zm2 2h2v2h-2V6zM2 24h10v10H2V24zm2 2v6h6v-6H4zm2 2h2v2H6v-2z"/>
                                        <path d="M14 2h4v2h-4V2zm4 4h4v2h-4V6zm-4 4h2v4h-2v-4zm4 4h4v4h-4v-4zm-4 4h2v2h-2v-2zm6 2h4v2h-4v-2zm6-4h4v4h-4v-4zm-6 8h4v4h-4v-4zm6 4h4v4h-4v-4zm-10 2h2v4h-2v-4zm6-14h2v4h-2v-4zm4-2h4v2h-4v-2zm-14 6h4v2h-4v-2zm0 6h2v4h-2v-4z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold text-[#10B981] leading-snug">Pembayaran Berhasil &amp; Dana Aman</p>
                                    <p class="font-jakarta text-sm font-extrabold text-white tabular-nums mt-1">Rp 352.500</p>
                                    <p class="text-[10px] text-slate-400">(Termasuk Admin Rp 2.500)</p>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- 3. Kategori Transaksi Bar (Bottom Hero Strip) -->
        <section class="border-y border-slate-800/80 bg-[#111827]/45 backdrop-blur-md py-7">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row items-center justify-between gap-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400 text-center lg:text-left">
                    DIDUKUNG UNTUK BERBAGAI TRANSAKSI
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3 text-xs font-semibold">
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#111827]/80 border border-slate-800 text-slate-200 hover:border-cyan-500/40 hover:-translate-y-0.5 transition-all duration-300">
                        <svg class="w-4 h-4 text-[#06B6D4]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/>
                            <line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/>
                            <path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/>
                        </svg>
                        <span>Jual Beli Akun Game</span>
                    </span>

                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#111827]/80 border border-slate-800 text-slate-200 hover:border-blue-500/40 hover:-translate-y-0.5 transition-all duration-300">
                        <svg class="w-4 h-4 text-[#3B82F6]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m18 16 4-4-4-4M6 8l-4 4 4 4m8.5-12-5 16"/>
                        </svg>
                        <span>Jasa Digital &amp; Coding</span>
                    </span>

                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#111827]/80 border border-slate-800 text-slate-200 hover:border-cyan-500/40 hover:-translate-y-0.5 transition-all duration-300">
                        <svg class="w-4 h-4 text-[#06B6D4]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>
                        </svg>
                        <span>Barang Elektronik</span>
                    </span>

                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#111827]/80 border border-slate-800 text-slate-200 hover:border-emerald-500/40 hover:-translate-y-0.5 transition-all duration-300">
                        <svg class="w-4 h-4 text-[#10B981]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>
                        </svg>
                        <span>Voucher &amp; Top Up</span>
                    </span>
                </div>
            </div>
        </section>

        <!-- 4. Section Cara Kerja (4 Langkah Transparan) -->
        <section id="cara-kerja" class="py-16 sm:py-24 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="inline-block text-xs font-bold uppercase tracking-widest text-[#06B6D4]">Alur Escrow Transparan</span>
                <h2 class="font-jakarta text-2xl sm:text-4xl font-extrabold text-white mt-2">Cara Kerja REKBERLY dalam 4 Langkah</h2>
                <p class="mt-3 text-sm sm:text-base text-slate-400">
                    Proses terstruktur dari pembuatan ruang transaksi hingga dana cair agar penjual dan pembeli sama-sama terlindungi.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach([
                    ['01', 'Buat Ruang Transaksi', 'Penjual atau pembeli membuat room dan membagikan link undangan.', 'text-[#3B82F6]', 'bg-[#3B82F6]/15 border-[#3B82F6]/30', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['02', 'Pembeli Bayar via QRIS', 'Dana ditransfer ke rekening bersama REKBERLY dan terverifikasi otomatis.', 'text-[#06B6D4]', 'bg-[#06B6D4]/15 border-[#06B6D4]/30', 'M3 3h6v6H3V3zm12 0h6v6h-6V3zM3 15h6v6H3v-6zm13 0h2v2h-2v-2zm4 0h1v4h-4v-1m-1-3v-1m2 5h2'],
                    ['03', 'Penjual Kirim Produk/Akun', 'Penjual menyerahkan akun game, file jasa, atau resi pengiriman dengan aman.', 'text-[#3B82F6]', 'bg-[#3B82F6]/15 border-[#3B82F6]/30', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                    ['04', 'Konfirmasi & Dana Cair', 'Pembeli mengonfirmasi pesanan sesuai, dana langsung dicairkan ke penjual.', 'text-[#10B981]', 'bg-[#10B981]/15 border-[#10B981]/30', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ] as [$num, $title, $desc, $iconText, $iconBox, $svgPath])
                    <div class="group hud-card animate-hud-boot overflow-hidden p-6 hover:-translate-y-1">
                        <span class="pointer-events-none select-none font-jakarta text-7xl font-extrabold text-white/[0.04] absolute -top-2 right-3 leading-none group-hover:text-cyan-400/[0.08] transition-colors">
                            {{ $num }}
                        </span>
                        <div class="w-11 h-11 rounded-xl border {{ $iconBox }} {{ $iconText }} flex items-center justify-center mb-5 relative z-10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $svgPath }}"/>
                            </svg>
                        </div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Langkah {{ $num }}</p>
                        <h3 class="font-jakarta text-lg font-bold text-white mb-2 relative z-10">{{ $title }}</h3>
                        <p class="text-sm text-slate-400 leading-relaxed relative z-10">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 5. Section Kalkulator Biaya Admin Interaktif -->
        <section id="kalkulator" class="py-12 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="hud-card animate-hud-boot overflow-hidden p-6 sm:p-10 hover:-translate-y-1">
                <div class="pointer-events-none absolute -right-24 -top-24 w-72 h-72 rounded-full bg-[#06B6D4]/10 blur-3xl" aria-hidden="true"></div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start relative">
                    <!-- Kiri: Info & Skema Tarif -->
                    <div class="lg:col-span-5 space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-300 text-xs font-semibold">
                            Transparansi Biaya
                        </span>
                        <h2 class="font-jakarta text-2xl sm:text-3xl font-extrabold text-white">
                            Kalkulator Biaya Admin Rekber
                        </h2>
                        <p class="text-sm text-slate-400 leading-relaxed">
                            Hitung biaya admin REKBERLY, total pembayaran pembeli, serta dana bersih yang diterima penjual secara real-time.
                        </p>

                        @php
                            $activeFeePercentage = max(0.0, (float) ($feePercentage ?? config('rekberly.default_fee_percentage', 0)));
                            $defaultCalcAmount = 250000;
                            $defaultCalcFee = $activeFeePercentage > 0 ? round($defaultCalcAmount * ($activeFeePercentage / 100)) : 0;
                            $defaultCalcBuyerTotal = $defaultCalcAmount + $defaultCalcFee;
                        @endphp
                        <div class="bg-[#090D16]/75 border border-slate-800/90 rounded-2xl p-4 space-y-2 text-xs">
                            <p class="font-bold text-slate-200 mb-1">Skema Tarif Biaya Admin Aktif:</p>
                            <div class="flex justify-between text-slate-400">
                                <span>Tarif Biaya Platform</span>
                                <span class="font-semibold text-cyan-300">
                                    {{ $activeFeePercentage > 0 ? rtrim(rtrim(number_format($activeFeePercentage, 2, '.', ''), '0'), '.').'% dari nominal transaksi' : 'Gratis (0%)' }}
                                </span>
                            </div>
                            <div class="flex justify-between text-slate-400">
                                <span>Opsi Penanggung Biaya</span>
                                <span class="font-semibold text-slate-200">Pembeli / Penjual / Bagi Dua (50:50)</span>
                            </div>
                            <p class="text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                                Tarif ini disinkronkan langsung dengan pengaturan platform REKBERLY yang berlaku saat pembuatan transaksi.
                            </p>
                        </div>
                    </div>

                    <!-- Kanan: Form Kalkulator & Output -->
                    <div class="lg:col-span-7 bg-[#090D16]/80 border border-slate-800/90 rounded-2xl p-5 sm:p-6 space-y-5">
                        <!-- Input Nominal Format Rupiah Otomatis -->
                        <div>
                            <label for="calc-amount-display" class="block text-xs font-semibold text-slate-300 mb-2">Nominal Transaksi</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-sm font-bold text-cyan-400 pointer-events-none">Rp</span>
                                <input id="calc-amount-display" type="text" inputmode="numeric" value="250.000"
                                       oninput="handleAmountInput(this)"
                                       placeholder="250.000"
                                       class="w-full rounded-xl border border-slate-700 bg-[#111827] text-white pl-11 pr-4 py-3 text-base font-extrabold tabular-nums focus:border-[#06B6D4] focus:ring-2 focus:ring-[#06B6D4]/20 outline-none transition">
                            </div>

                            <!-- Tombol Cepat -->
                            <div class="flex flex-wrap gap-2 mt-3">
                                @foreach([
                                    [50000, 'Rp 50.000'],
                                    [250000, 'Rp 250.000'],
                                    [1000000, 'Rp 1.000.000'],
                                    [5000000, 'Rp 5.000.000'],
                                ] as [$presetVal, $presetLabel])
                                    <button type="button"
                                            data-preset="{{ $presetVal }}"
                                            onclick="setCalcAmount({{ $presetVal }})"
                                            class="calc-preset-btn px-3.5 py-1.5 rounded-xl border border-slate-700/80 bg-[#111827] text-xs font-semibold text-slate-300 hover:border-cyan-500/50 hover:text-white transition-all">
                                        {{ $presetLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Pilihan Penanggung Biaya Admin (Radio/Toggle) -->
                        <div>
                            <p class="text-xs font-semibold text-slate-300 mb-2">Penanggung Biaya Admin</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach([
                                    ['buyer', 'Ditanggung Pembeli'],
                                    ['seller', 'Ditanggung Penjual'],
                                    ['split', 'Bagi Dua (50:50)'],
                                ] as [$payerValue, $payerLabel])
                                    <label class="cursor-pointer">
                                        <input type="radio" name="calc_payer" value="{{ $payerValue }}" {{ $payerValue === 'buyer' ? 'checked' : '' }}
                                               onchange="calculateRekberFee()" class="peer sr-only">
                                        <span class="block text-center px-3 py-2.5 rounded-xl border border-slate-700/80 bg-[#111827] text-xs font-semibold text-slate-300 peer-checked:border-[#06B6D4] peer-checked:bg-cyan-500/15 peer-checked:text-cyan-300 hover:border-slate-600 transition-all">
                                            {{ $payerLabel }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Hasil Rincian Real-time -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-800/80">
                            <div class="bg-[#111827]/90 rounded-xl border border-slate-800 p-4 hover:-translate-y-1 transition-all duration-300">
                                <p class="text-[11px] font-semibold text-slate-400">Nominal Transaksi</p>
                                <p id="calc-nominal-output" class="font-jakarta text-lg font-extrabold text-white mt-1 tabular-nums">Rp 250.000</p>
                            </div>
                            <div class="bg-[#111827]/90 rounded-xl border border-slate-800 p-4 hover:-translate-y-1 transition-all duration-300">
                                <p class="text-[11px] font-semibold text-slate-400">Biaya Admin</p>
                                <p id="calc-fee-output" class="font-jakarta text-lg font-extrabold text-amber-300 mt-1 tabular-nums">Rp {{ number_format($defaultCalcFee, 0, ',', '.') }}</p>
                            </div>
                            <div class="bg-[#111827]/90 rounded-xl border border-[#3B82F6]/35 p-4 hover:-translate-y-1 transition-all duration-300">
                                <p class="text-[11px] font-semibold text-[#06B6D4]">Total Bayar Pembeli</p>
                                <p id="calc-buyer-output" class="font-jakarta text-lg font-extrabold text-[#06B6D4] mt-1 tabular-nums">Rp {{ number_format($defaultCalcBuyerTotal, 0, ',', '.') }}</p>
                            </div>
                            <div class="bg-[#111827]/90 rounded-xl border border-[#10B981]/35 p-4 hover:-translate-y-1 transition-all duration-300">
                                <p class="text-[11px] font-semibold text-[#10B981]">Dana Bersih Diterima Penjual</p>
                                <p id="calc-seller-output" class="font-jakarta text-lg font-extrabold text-[#10B981] mt-1 tabular-nums">Rp 250.000</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. Section Testimoni & Statistik Kepercayaan -->
        <section id="testimoni" class="py-12 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="text-xs font-bold uppercase tracking-widest text-[#06B6D4]">Kepercayaan Komunitas</span>
                <h2 class="font-jakarta text-2xl sm:text-3xl font-extrabold text-white mt-2">Dipercaya Ribuan Gamer &amp; Kreator Digital</h2>
            </div>

            <!-- Bar Statistik Singkat -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-10">
                <div class="hud-card hud-scanline-card animate-hud-boot p-5 text-center hover:-translate-y-1">
                    <p class="font-jakarta text-2xl sm:text-3xl font-extrabold text-[#00F0FF] tabular-nums" data-hud-counter>10.000+</p>
                    <p class="text-xs font-semibold text-[#94A3B8] mt-1">Transaksi Sukses</p>
                </div>
                <div class="hud-card hud-card-emerald hud-scanline-card animate-hud-boot p-5 text-center hover:-translate-y-1">
                    <p class="font-jakarta text-2xl sm:text-3xl font-extrabold text-[#10B981]">Rp 2,5 Miliar+</p>
                    <p class="text-xs font-semibold text-[#94A3B8] mt-1">Dana Diamankan</p>
                </div>
                <div class="hud-card hud-scanline-card animate-hud-boot p-5 text-center hover:-translate-y-1">
                    <p class="font-jakarta text-2xl sm:text-3xl font-extrabold text-[#F59E0B]">4.9/5</p>
                    <p class="text-xs font-semibold text-[#94A3B8] mt-1">Rating Pengguna</p>
                </div>
            </div>

            <!-- Grid 3 Kartu Testimoni -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach([
                    ['@kevinn_val', 'Akun Valorant', 'Beli akun Valorant Immortal skin lengkap jadi tenang banget. Pembayaran QRIS langsung kebaca, data akun dicek aman baru dana dilepas ke penjual.'],
                    ['@nadia.uiux', 'Jasa Desain UI', 'Klien dari luar kota langsung percaya pakai REKBERLY buat proyek desain aplikasi. Progress rapi, begitu file Figma diterima dana cepat cair ke rekening.'],
                    ['@dimas_gadget', 'iPhone Second', 'Transaksi iPhone 15 Pro bekas mulus lancar tanpa drama. Resi pengiriman tercatat jelas dan ada garansi penahanan dana sebelum barang saya cek fisik.'],
                ] as [$handle, $category, $quote])
                    <div class="hud-card animate-hud-boot p-6 flex flex-col justify-between gap-4 hover:-translate-y-1">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div role="img" class="flex items-center gap-1 text-amber-400" aria-label="Rating 5 dari 5 bintang">
                                    @for($i = 0; $i < 5; $i++)
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                    @endfor
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/10 border border-cyan-500/25 text-[11px] font-semibold text-cyan-300">
                                    {{ $category }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-300 leading-relaxed">"{{ $quote }}"</p>
                        </div>

                        <div class="pt-3 border-t border-slate-800/80 flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-white">{{ $handle }}</span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[10px] font-bold text-[#10B981]">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                Transaksi Terverifikasi
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 7. Section FAQ Accordion Interaktif -->
        <section id="faq" class="py-12 sm:py-16 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-10">
                <span class="text-xs font-bold uppercase tracking-widest text-[#06B6D4]">Pertanyaan Umum</span>
                <h2 class="font-jakarta text-2xl sm:text-3xl font-extrabold text-white mt-2">Sering Ditanyakan (FAQ)</h2>
            </div>

            <div class="space-y-3">
                @foreach([
                    ['Bagaimana cara kerja sistem penahanan dana di REKBERLY?', 'Saat pembeli membayar via QRIS atau metode pembayaran resmi, dana tidak langsung diteruskan ke penjual melainkan ditahan aman oleh sistem escrow REKBERLY. Dana baru dilepas setelah pembeli mengonfirmasi barang, akun, atau jasa diterima sesuai kesepakatan.'],
                    ['Berapa lama proses pencairan dana ke rekening atau e-wallet penjual?', 'Begitu pembeli menekan tombol Konfirmasi Penerimaan (atau batas konfirmasi otomatis berakhir tanpa sengketa), antrean pencairan langsung dibuat dan diproses cepat oleh tim REKBERLY ke rekening bank atau e-wallet tujuan penjual.'],
                    ['Bagaimana jika akun game atau barang yang dikirim tidak sesuai deskripsi?', 'Pembeli dapat langsung membuka pengajuan sengketa/refund dari halaman detail transaksi dengan melampirkan bukti screenshot, video unboxing, atau dokumen PDF. Dana tetap ditahan sampai mediator admin meninjau bukti dan memberi keputusan adil.'],
                    ['Metode pembayaran apa saja yang didukung?', 'REKBERLY mendukung pembayaran instan melalui QRIS Merchant resmi yang kompatibel dengan seluruh aplikasi mobile banking (BCA, Mandiri, BRI, BNI, dll.) serta e-wallet populer (GoPay, OVO, DANA, ShopeePay).'],
                    ['Apakah ada batas minimal dan maksimal transaksi?', 'Transaksi dapat dimulai dari nominal minimal Rp 1.000 hingga batas maksimal Rp 1.000.000.000 per ruang transaksi dengan struktur biaya admin yang transparan.'],
                ] as $index => [$q, $a])
                    <div class="hud-card animate-hud-boot overflow-hidden hover:-translate-y-1">
                        <button type="button" onclick="toggleFaqItem({{ $index }})" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}" id="faq-btn-{{ $index }}"
                                class="w-full px-6 py-4 text-left flex items-center justify-between gap-4">
                            <span class="font-jakarta text-sm sm:text-base font-bold text-white">{{ $q }}</span>
                            <svg id="faq-icon-{{ $index }}" class="w-4 h-4 text-[#06B6D4] shrink-0 transition-transform duration-300 {{ $index === 0 ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>
                        <div id="faq-body-{{ $index }}" class="{{ $index === 0 ? '' : 'hidden' }} px-6 pb-5 text-sm text-slate-400 leading-relaxed border-t border-slate-800/60 pt-3">
                            {{ $a }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

    </main>

    <!-- 8. Footer Minimalis -->
    <footer class="relative z-10 border-t border-slate-800/80 bg-[#090D16]/95 mt-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
                <div class="md:col-span-5 space-y-3">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#3B82F6] to-[#06B6D4] text-white flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                            </svg>
                        </div>
                        <span class="font-jakarta text-base font-extrabold text-white tracking-tight">REKBERLY</span>
                    </a>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-sm">
                        Platform rekening bersama modern untuk melindungi transaksi akun game, jasa digital, voucher, dan barang elektronik dengan penahanan dana terverifikasi.
                    </p>
                </div>

                <div class="md:col-span-4 space-y-2.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-300">Tautan Cepat</p>
                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-400">
                        <a href="#cara-kerja" class="hover:text-[#06B6D4] transition-colors">Cara Kerja</a>
                        <a href="#kalkulator" class="hover:text-[#06B6D4] transition-colors">Kalkulator</a>
                        <a href="{{ route('terms') }}" class="hover:text-[#06B6D4] transition-colors">Syarat &amp; Ketentuan</a>
                        <a href="{{ route('privacy') }}" class="hover:text-[#06B6D4] transition-colors">Kebijakan Privasi</a>
                    </div>
                </div>

                <div class="md:col-span-3 space-y-2.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-300">Bantuan Resmi</p>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <a href="https://wa.me/628110000001" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] font-semibold hover:bg-[#10B981]/25 transition">
                            <span>WhatsApp</span>
                        </a>
                        <a href="https://t.me/rekberly_support" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#06B6D4]/15 border border-[#06B6D4]/30 text-[#06B6D4] font-semibold hover:bg-[#06B6D4]/25 transition">
                            <span>Telegram</span>
                        </a>
                        <a href="{{ route('contact') }}" class="inline-flex items-center px-3 py-2 rounded-xl border border-slate-800 text-slate-300 hover:border-slate-700 hover:text-white transition">
                            Kontak
                        </a>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-800/80 mt-8 pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} REKBERLY. Seluruh hak cipta dilindungi.</p>
                <p>Transaksi Nyaman, Semua Jadi Aman.</p>
            </div>
        </div>
    </footer>

    <script>
        function toggleMobileLandingNav(forceClose = false) {
            const nav = document.getElementById('mobile-landing-nav');
            const btn = document.getElementById('mobile-menu-btn');
            if (!nav) return;

            if (forceClose) {
                nav.classList.add('hidden');
                if (btn) btn.setAttribute('aria-expanded', 'false');
                return;
            }

            const isNowHidden = nav.classList.toggle('hidden');
            if (btn) btn.setAttribute('aria-expanded', String(!isNowHidden));
        }

        function formatDigitsId(number) {
            if (!number || number <= 0) return '';
            return Math.round(number).toLocaleString('id-ID');
        }

        function formatRupiah(value) {
            return 'Rp ' + Math.round(Math.max(0, value)).toLocaleString('id-ID');
        }

        function parseAmountInput() {
            const input = document.getElementById('calc-amount-display');
            if (!input) return 0;
            const digits = String(input.value || '').replace(/\D+/g, '');
            return digits === '' ? 0 : Number(digits);
        }

        function handleAmountInput(input) {
            const digits = String(input.value || '').replace(/\D+/g, '');
            const numeric = digits === '' ? 0 : Number(digits);
            input.value = numeric > 0 ? formatDigitsId(numeric) : '';
            calculateRekberFee();
        }

        function setCalcAmount(amount) {
            const input = document.getElementById('calc-amount-display');
            if (!input) return;
            input.value = formatDigitsId(amount);
            calculateRekberFee();
        }

        const PLATFORM_FEE_PERCENT = {{ (float) ($feePercentage ?? config('rekberly.default_fee_percentage', 0)) }};

        function calculatePlatformFee(amount) {
            if (amount <= 0 || PLATFORM_FEE_PERCENT <= 0) return 0;
            return Math.round(amount * (PLATFORM_FEE_PERCENT / 100));
        }

        function calculateRekberFee() {
            const amount = parseAmountInput();
            const fee = calculatePlatformFee(amount);
            const selectedPayer = document.querySelector('input[name="calc_payer"]:checked');
            const payer = selectedPayer ? selectedPayer.value : 'buyer';

            let buyerTotal = amount;
            let sellerNet = amount;

            if (payer === 'buyer') {
                buyerTotal = amount + fee;
            } else if (payer === 'seller') {
                sellerNet = Math.max(0, amount - fee);
            } else if (payer === 'split') {
                const half = Math.round(fee / 2);
                buyerTotal = amount + half;
                sellerNet = Math.max(0, amount - (fee - half));
            }

            document.getElementById('calc-nominal-output').textContent = formatRupiah(amount);
            document.getElementById('calc-fee-output').textContent = formatRupiah(fee);
            document.getElementById('calc-buyer-output').textContent = formatRupiah(buyerTotal);
            document.getElementById('calc-seller-output').textContent = formatRupiah(sellerNet);

            document.querySelectorAll('.calc-preset-btn').forEach((btn) => {
                const isMatch = Number(btn.dataset.preset) === amount;
                btn.classList.toggle('border-[#06B6D4]', isMatch);
                btn.classList.toggle('bg-cyan-500/15', isMatch);
                btn.classList.toggle('text-cyan-300', isMatch);
                btn.classList.toggle('border-slate-700/80', !isMatch);
                btn.classList.toggle('bg-[#111827]', !isMatch);
                btn.classList.toggle('text-slate-300', !isMatch);
            });
        }

        function toggleFaqItem(index) {
            const body = document.getElementById(`faq-body-${index}`);
            const icon = document.getElementById(`faq-icon-${index}`);
            const btn = document.getElementById(`faq-btn-${index}`);
            if (!body) return;

            const isHidden = body.classList.toggle('hidden');
            if (icon) {
                icon.classList.toggle('rotate-180', !isHidden);
            }
            if (btn) {
                btn.setAttribute('aria-expanded', String(!isHidden));
            }
        }

        calculateRekberFee();
    </script>
</body>
</html>
