<!DOCTYPE html>
<html lang="id" class="scroll-smooth dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CrisPay — Transaksi Game & Jasa Digital, Dijamin 100% Aman</title>
    <meta name="description" content="CrisPay adalah platform rekening bersama (escrow) terpercaya untuk transaksi game, akun, item, dan jasa digital. Dana ditahan aman, verifikasi QRIS instan, dan mediasi sengketa transparan.">
    <meta name="theme-color" content="#060B14">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CrisPay">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="CrisPay — Transaksi Game & Jasa Digital, Dijamin 100% Aman">
    <meta property="og:description" content="Platform rekening bersama (escrow) terpercaya untuk jual-beli akun game, item digital, dan jasa freelance dengan proteksi dana aman dan verifikasi QRIS.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/crispay-logo.png') }}?v=5">
    <meta property="og:image:alt" content="CrisPay — Transaksi Game & Jasa Digital, Dijamin 100% Aman">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="CrisPay — Transaksi Game & Jasa Digital, Dijamin 100% Aman">
    <meta name="twitter:description" content="Platform rekening bersama (escrow) terpercaya untuk jual-beli akun game, item digital, dan jasa freelance dengan proteksi dana aman dan verifikasi QRIS.">
    <meta name="twitter:image" content="{{ asset('images/crispay-logo.png') }}?v=5">
    <meta name="robots" content="index, follow">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=5">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=5">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=5">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Rajdhani:wght@600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/mecha-hud.css') }}?v={{ filemtime(public_path('css/mecha-hud.css')) }}">
    <script defer src="{{ asset('js/mecha-hud.js') }}?v={{ filemtime(public_path('js/mecha-hud.js')) }}"></script>
    <script defer src="{{ asset('js/connection-manager.js') }}?v={{ filemtime(public_path('js/connection-manager.js')) }}"></script>
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "WebApplication",
            "name": "CrisPay",
            "url": "{{ url('/') }}",
            "applicationCategory": "FinanceApplication",
            "operatingSystem": "Web",
            "description": "Platform rekening bersama (escrow) terpercaya untuk transaksi game dan jasa digital."
        }
    </script>
</head>
<body class="hud-public cyber-grid-bg min-h-screen text-[#F8FAFC] font-inter antialiased overflow-x-hidden selection:bg-cyan-500/30 selection:text-cyan-200" data-authenticated="{{ auth()->check() ? 'true' : 'false' }}">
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
                    <img src="{{ asset('images/crispay-mark.png') }}?v=5" alt="Logo CrisPay" class="w-10 h-10 rounded-xl object-cover border border-cyan-500/40 shadow-[0_0_20px_-4px_rgba(6,182,212,0.65)] group-hover:scale-105 transition-transform duration-300">
                    <div>
                        <span class="font-jakarta text-lg font-extrabold tracking-tight text-white block leading-none">CrisPay</span>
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
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-sky-400/10 border border-sky-300/30 text-sky-200 text-xs font-semibold tracking-wide backdrop-blur-md shadow-[0_4px_20px_-6px_rgba(56,189,248,0.35)]">
                            <span class="relative flex h-2 w-2 shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#2DD4BF] opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-[#2DD4BF]"></span>
                            </span>
                            <span>LIVE ESCROW &bull; Rekening Bersama Terverifikasi &amp; Aman</span>
                        </div>

                        <h1 class="hud-display text-4xl sm:text-5xl lg:text-[3.4rem] font-extrabold tracking-tight text-[#F8FAFC] leading-[1.1]">
                            Transaksi Game &amp; Jasa Digital,
                            <span class="bg-gradient-to-r from-[#E0F2FE] via-[#67E8F9] to-[#38BDF8] bg-clip-text text-transparent">
                                Dijamin 100% Aman.
                            </span>
                        </h1>

                        <p class="text-base sm:text-lg text-slate-300/90 leading-relaxed max-w-xl">
                            Platform CrisPay terpercaya untuk jual beli akun game, item, jasa digital, dan elektronik. Dana pembeli ditahan aman, verifikasi QRIS instan, pencairan cepat.
                        </p>

                        <!-- Grup Tombol CTA -->
                        <div class="flex flex-wrap items-center gap-3.5 pt-1">
                            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                               class="hud-btn inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-gradient-to-r from-[#0284C7] via-[#0EA5E9] to-[#38BDF8] text-slate-950 font-extrabold text-sm shadow-[0_12px_32px_-8px_rgba(56,189,248,0.55)] hover:brightness-110 hover:-translate-y-0.5 transition-all duration-300">
                                <span>Mulai Transaksi Sekarang</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                                </svg>
                            </a>
                            <a href="#cara-kerja"
                               class="hud-btn inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-slate-900/65 backdrop-blur-md border border-sky-200/20 text-[#F8FAFC] font-semibold text-sm hover:border-sky-300/50 hover:-translate-y-0.5 transition-all duration-300">
                                <span>Pelajari Cara Kerja</span>
                            </a>
                            <a href="{{ route('transaction-room.preview') }}"
                               class="hud-btn inline-flex items-center gap-2 px-4 py-3.5 rounded-xl bg-sky-400/10 backdrop-blur-md border border-sky-300/30 text-sky-200 font-semibold text-sm hover:bg-sky-400/15 hover:-translate-y-0.5 transition-all duration-300">
                                <svg class="w-4 h-4 text-sky-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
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
                                    <p class="font-jakarta font-extrabold text-base text-white font-mono mt-0.5">#CP-20489</p>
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
                                        <span class="font-bold text-white">3. Dana Ditahan CrisPay</span>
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
                <h2 class="font-jakarta text-2xl sm:text-4xl font-extrabold text-white mt-2">Cara Kerja CrisPay dalam 4 Langkah</h2>
                <p class="mt-3 text-sm sm:text-base text-slate-400">
                    Proses terstruktur dari pembuatan ruang transaksi hingga dana cair agar penjual dan pembeli sama-sama terlindungi.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach([
                    ['01', 'Buat Ruang Transaksi', 'Penjual atau pembeli membuat room dan membagikan link undangan.', 'text-[#3B82F6]', 'bg-[#3B82F6]/15 border-[#3B82F6]/30', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                    ['02', 'Pembeli Bayar via QRIS', 'Dana ditransfer ke rekening bersama CrisPay dan terverifikasi otomatis.', 'text-[#06B6D4]', 'bg-[#06B6D4]/15 border-[#06B6D4]/30', 'M3 3h6v6H3V3zm12 0h6v6h-6V3zM3 15h6v6H3v-6zm13 0h2v2h-2v-2zm4 0h1v4h-4v-1m-1-3v-1m2 5h2'],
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
        @include('public.partials.home-calculator')


        <!-- 6. Section Testimoni & Statistik Kepercayaan -->
        @include('public.partials.home-testimonials')


        <!-- 7. Section FAQ Accordion Interaktif -->
        @include('public.partials.home-faq')

    </main>

    <!-- 8. Footer Minimalis -->
    <footer class="relative z-10 border-t border-slate-800/80 bg-[#090D16]/95 mt-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
                <div class="md:col-span-5 space-y-3">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                        <img src="{{ asset('images/crispay-mark.png') }}?v=5" alt="Logo CrisPay" class="w-8 h-8 rounded-xl object-cover border border-cyan-500/40">
                        <span class="font-jakarta text-base font-extrabold text-white tracking-tight">CrisPay</span>
                    </a>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-sm">
                        Platform rekening bersama modern untuk melindungi transaksi akun game, jasa digital, voucher, dan barang elektronik dengan penahanan dana terverifikasi.
                    </p>
                </div>

                <div class="md:col-span-4 space-y-2.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-300">Tautan Cepat</p>
                    <div class="grid grid-cols-2 gap-1 text-xs text-slate-400">
                        <a href="#cara-kerja" class="min-h-[36px] inline-flex items-center hover:text-[#06B6D4] transition-colors">Cara Kerja</a>
                        <a href="#kalkulator" class="min-h-[36px] inline-flex items-center hover:text-[#06B6D4] transition-colors">Kalkulator</a>
                        <a href="{{ route('terms') }}" class="min-h-[36px] inline-flex items-center hover:text-[#06B6D4] transition-colors">Syarat &amp; Ketentuan</a>
                        <a href="{{ route('privacy') }}" class="min-h-[36px] inline-flex items-center hover:text-[#06B6D4] transition-colors">Kebijakan Privasi</a>
                    </div>
                </div>

                <div class="md:col-span-3 space-y-2.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-300">Bantuan Resmi</p>
                    <div class="flex flex-wrap gap-2 text-xs">
                        @if(! empty($supportContacts['whatsapp_url']))
                            <a href="{{ $supportContacts['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] font-semibold hover:bg-[#10B981]/25 transition">
                                <span>WhatsApp</span>
                            </a>
                        @endif
                        @if(! empty($supportContacts['telegram_url']))
                            <a href="{{ $supportContacts['telegram_url'] }}" target="_blank" rel="noopener noreferrer"
                               class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#06B6D4]/15 border border-[#06B6D4]/30 text-[#06B6D4] font-semibold hover:bg-[#06B6D4]/25 transition">
                                <span>Telegram</span>
                            </a>
                        @endif
                        <a href="{{ route('contact') }}" class="min-h-[36px] inline-flex items-center px-3 py-2 rounded-xl border border-slate-800 text-slate-300 hover:border-slate-700 hover:text-white transition">
                            Pusat Kontak
                        </a>
                        @auth
                            <a href="{{ route('support.chat') }}" class="min-h-[36px] inline-flex items-center px-3 py-2 rounded-xl bg-[#00F0FF]/10 border border-[#00F0FF]/35 text-[#00F0FF] font-semibold hover:bg-[#00F0FF]/20 transition">
                                Live Chat CS
                            </a>
                        @endauth
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-800/80 mt-8 pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} CrisPay. Seluruh hak cipta dilindungi.</p>
                <p>Transaksi Nyaman, Semua Jadi Aman.</p>
            </div>
        </div>
    </footer>

    <script>
        const PLATFORM_FEE_PERCENT = {{ (float) ($feePercentage ?? config('crispay.default_fee_percentage', 0)) }};
    </script>
    <script defer src="{{ asset('js/home-landing.js') }}?v={{ filemtime(public_path('js/home-landing.js')) }}"></script>
</body>
</html>
