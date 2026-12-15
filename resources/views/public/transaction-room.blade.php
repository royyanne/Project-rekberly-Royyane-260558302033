<!DOCTYPE html>
<html lang="id" class="scroll-smooth dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ruang Transaksi #CP-20489 — CrisPay</title>
    <meta name="description" content="Pratinjau interaktif Ruang Transaksi Escrow CrisPay dengan pelacakan status, verifikasi pembayaran QRIS, dan obrolan bukti transaksi.">
    <meta name="theme-color" content="#060B14">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="CrisPay">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="Ruang Transaksi #CP-20489 — CrisPay">
    <meta property="og:description" content="Pratinjau interaktif Ruang Transaksi Escrow CrisPay dengan pelacakan status, verifikasi pembayaran QRIS, dan obrolan bukti transaksi.">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/crispay-logo.png') }}?v=4">
    <meta property="og:image:alt" content="Ruang Transaksi Escrow CrisPay">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Ruang Transaksi #CP-20489 — CrisPay">
    <meta name="twitter:description" content="Pratinjau interaktif Ruang Transaksi Escrow CrisPay dengan pelacakan status, verifikasi pembayaran QRIS, dan obrolan bukti transaksi.">
    <meta name="twitter:image" content="{{ asset('images/crispay-logo.png') }}?v=4">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=3">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Rajdhani:wght@600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/mecha-hud.css') }}?v={{ filemtime(public_path('css/mecha-hud.css')) }}">
    <script defer src="{{ asset('js/mecha-hud.js') }}?v={{ filemtime(public_path('js/mecha-hud.js')) }}"></script>
</head>
<body class="hud-public cyber-grid-bg min-h-screen text-[#F8FAFC] font-inter antialiased overflow-x-hidden">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-cyan-500 focus:text-slate-950 focus:font-bold focus:text-xs">Lewati ke konten utama</a>

    <div class="cyber-grid-layer" aria-hidden="true"></div>
    <div class="cyber-ambient-glow" aria-hidden="true"></div>

    <!-- Top Bar -->
    <header class="sticky top-0 z-40 bg-[#060B14]/88 backdrop-blur-xl border-b border-cyan-500/20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/crispay-mark.png') }}?v=3" alt="Logo CrisPay" class="w-9 h-9 rounded-xl object-cover border border-cyan-500/40 shadow-[0_0_20px_-4px_rgba(6,182,212,0.65)]">
                <span class="font-jakarta text-lg font-extrabold tracking-tight text-white">CrisPay</span>
            </a>
            <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-cyan-500/10 border border-cyan-500/30 text-cyan-300 text-xs font-semibold">
                Ruang Transaksi Escrow &bull; Mode Demo
            </span>
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="hidden sm:inline-flex px-3.5 py-2 rounded-xl border border-slate-700/80 text-xs font-semibold text-slate-300 hover:text-white hover:border-cyan-500/50 transition">Beranda</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-xs font-semibold hover:brightness-110 transition">Dashboard</a>
                @else
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-xs font-semibold hover:brightness-110 transition">Daftar Akun</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

        <!-- 1. Top Status Stepper Bar -->
        <section class="hud-card animate-hud-boot p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-5 border-b border-slate-800/80">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-[#090D16]/80 border border-slate-800 font-mono text-sm font-extrabold text-cyan-300">#CP-20489</span>
                    <span class="text-xs text-slate-400 hidden sm:inline">Akun Valorant Immortal 2 &mdash; Full Skin Bundle</span>
                </div>
                <span id="status-pill" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-cyan-500/15 border border-cyan-500/30 text-cyan-300">
                    <span class="w-2 h-2 rounded-full bg-current animate-pulse"></span>
                    <span id="status-pill-text">Penyerahan Produk/Akun</span>
                </span>
            </div>

            <div class="overflow-x-auto pb-1">
                <div id="stepper" class="min-w-[600px] flex items-center justify-between">
                    @foreach([
                        [1, 'Kesepakatan Dibuat', true, false],
                        [2, 'Pembayaran QRIS', true, false],
                        [3, 'Penyerahan Produk/Akun', false, true],
                        [4, 'Konfirmasi & Dana Cair', false, false],
                    ] as [$stepId, $stepTitle, $isDone, $isCurrent])
                        <div class="flex items-center {{ $stepId < 4 ? 'flex-1' : '' }}">
                            <div class="flex items-center gap-2.5 shrink-0">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-extrabold {{ $isDone ? 'bg-[#10B981] text-slate-950 shadow-[0_0_16px_-2px_rgba(16,185,129,0.75)]' : ($isCurrent ? 'bg-gradient-to-br from-[#3B82F6] to-[#06B6D4] text-white ring-4 ring-cyan-500/20 shadow-[0_0_20px_-2px_rgba(6,182,212,0.75)]' : 'bg-[#090D16] border border-slate-700 text-slate-400') }}">
                                    {{ $isDone ? '✓' : $stepId }}
                                </div>
                                <span class="text-xs font-bold {{ $isCurrent ? 'text-white' : ($isDone ? 'text-[#10B981]' : 'text-slate-400') }}">{{ $stepTitle }}</span>
                            </div>
                            @if($stepId < 4)
                                <div class="flex-1 h-0.5 mx-3 rounded-full {{ $isDone ? 'bg-[#10B981]/60' : 'bg-slate-800' }}"></div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 2. Layout Utama 2 Kolom -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Kolom Kiri: Ruang Obrolan -->
            <section class="lg:col-span-7 hud-card animate-hud-boot overflow-hidden flex flex-col">
                <div class="px-5 py-4 border-b border-slate-800/80 bg-[#090D16]/60 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#3B82F6]/30 to-[#06B6D4]/30 border border-cyan-500/30 text-cyan-300 font-bold text-xs flex items-center justify-center">DS</div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 id="peer-name" class="font-bold text-sm text-white">@digital_store</h2>
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#10B981]">
                                    <span class="w-2 h-2 rounded-full bg-[#10B981] animate-pulse"></span>
                                    Online
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-400">Ruang Obrolan &amp; Bukti Transaksi</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[11px] font-bold text-[#10B981]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                        </svg>
                        Diawasi Sistem CrisPay
                    </span>
                </div>

                <div id="chat-log" class="flex-1 p-5 space-y-4 h-[30rem] overflow-y-auto bg-[#090D16]/40">
                    <div class="mx-auto max-w-xl rounded-xl bg-slate-800/50 border border-slate-700/60 px-4 py-2 text-center">
                        <p class="text-[11px] text-slate-400"><span class="font-bold text-slate-300">Sistem:</span> Ruang transaksi #CP-20489 dibuat. Kesepakatan disetujui kedua pihak.</p>
                    </div>

                    <div class="flex flex-col items-end">
                        <div class="max-w-[85%] rounded-2xl rounded-br-xs px-4 py-2.5 text-sm bg-gradient-to-br from-[#3B82F6] to-[#06B6D4] text-white shadow-md shadow-cyan-950/40">
                            <p class="text-[11px] font-semibold text-cyan-100">@budi_gaming (Pembeli)</p>
                            <p>Halo kak, akun Immortal 2-nya masih ready kan? Saya sudah setuju kesepakatan ya.</p>
                        </div>
                        <span class="text-[10px] text-slate-400 mt-1 px-1">09:12</span>
                    </div>

                    <div class="flex flex-col items-start">
                        <div class="max-w-[85%] rounded-2xl rounded-bl-xs px-4 py-2.5 text-sm bg-[#111827] border border-slate-800 text-slate-100">
                            <p class="text-[11px] font-semibold text-cyan-400">@digital_store (Penjual)</p>
                            <p>Ready kak! Silakan bayar via QRIS dulu, setelah dana ditahan CrisPay saya langsung kirim data login + email bawaan.</p>
                        </div>
                        <span class="text-[10px] text-slate-400 mt-1 px-1">09:14</span>
                    </div>

                    <div class="mx-auto max-w-xl rounded-xl bg-[#10B981]/10 border border-[#10B981]/30 px-4 py-3 text-center">
                        <p class="text-xs font-medium text-emerald-200 leading-relaxed">
                            <span class="font-bold text-[#10B981]">Sistem:</span> Pembayaran sebesar <strong class="text-white">Rp 352.500</strong> via QRIS telah diverifikasi. Dana aman ditahan oleh CrisPay. Penjual dipersilakan menyerahkan data akun.
                        </p>
                    </div>

                    <div class="flex flex-col items-start">
                        <div class="max-w-[85%] rounded-2xl rounded-bl-xs px-4 py-2.5 text-sm bg-[#111827] border border-slate-800 text-slate-100">
                            <p class="text-[11px] font-semibold text-cyan-400">@digital_store (Penjual)</p>
                            <p>Sip, dana sudah masuk CrisPay. Saya siapkan data akun sekarang ya kak, 5 menit lagi saya kirim di sini.</p>
                        </div>
                        <span class="text-[10px] text-slate-400 mt-1 px-1">09:21</span>
                    </div>
                </div>

                <!-- Input Pesan -->
                <div class="p-4 border-t border-slate-800/80 bg-[#090D16]/70 space-y-2.5">
                    <div id="attach-chip" class="hidden items-center gap-2 px-3 py-1.5 rounded-xl bg-cyan-500/15 border border-cyan-500/30 text-xs text-cyan-200 w-fit">
                        <img id="attach-thumb" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Pratinjau lampiran" onerror="this.classList.add('hidden')" class="w-8 h-8 rounded-md object-cover hidden">
                        <span id="attach-name" class="font-medium truncate max-w-[220px]"></span>
                        <button type="button" onclick="clearAttachment()" class="text-slate-400 hover:text-white font-bold px-1" aria-label="Hapus lampiran">&times;</button>
                    </div>
                    <form id="chat-form" class="flex items-center gap-2" onsubmit="sendChatMessage(event)">
                        <input id="chat-file" type="file" accept="image/*,.pdf" class="hidden" onchange="handleChatFile(this)">
                        <button type="button" onclick="document.getElementById('chat-file').click()" title="Unggah gambar / bukti screenshot" aria-label="Unggah bukti gambar"
                                class="p-2.5 rounded-xl border border-slate-700/80 bg-[#111827] text-slate-300 hover:text-[#06B6D4] hover:border-cyan-500/50 transition shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h7"/>
                                <line x1="16" x2="22" y1="5" y2="5"/><line x1="19" x2="19" y1="2" y2="8"/>
                                <circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                            </svg>
                        </button>
                        <input id="chat-input" type="text" placeholder="Tulis pesan atau kirim bukti screenshot..."
                               class="flex-1 rounded-xl border border-slate-700/80 bg-[#111827] text-slate-100 px-3.5 py-2.5 text-sm focus:border-[#06B6D4] focus:ring-4 focus:ring-[#06B6D4]/20 outline-none transition">
                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 sm:px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-sm font-semibold hover:brightness-110 shadow-[0_0_20px_-5px_rgba(6,182,212,0.6)] active:scale-95 transition shrink-0">
                            <span class="hidden sm:inline">Kirim</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m22 2-7 20-4-9-9-4Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M22 2 11 13"/></svg>
                        </button>
                    </form>
                </div>
            </section>

            <!-- Kolom Kanan: Panel Kontrol -->
            <aside class="lg:col-span-5 space-y-6">

                <!-- Kartu Status Dana -->
                <div id="fund-card" class="hud-card hud-card-emerald hud-scanline-card animate-hud-boot p-6 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span id="fund-label" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/40 text-[11px] font-extrabold text-[#10B981] tracking-wider uppercase">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-current opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-current"></span>
                            </span>
                            <span id="fund-label-text">DANA DITAHAN AMAN OLEH CrisPay</span>
                        </span>
                        <svg id="fund-icon" class="w-5 h-5 text-[#10B981]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </div>
                    <p class="font-jakarta text-3xl font-extrabold text-[#F8FAFC] tabular-nums" data-hud-counter>Rp 350.000</p>
                    <p id="fund-desc" class="text-xs text-[#94A3B8]">Total dibayar Rp 352.500 (termasuk admin Rp 2.500). Dana hanya dilepas setelah pembeli konfirmasi.</p>
                </div>

                <!-- Panel Aksi Kontekstual -->
                <div class="hud-card animate-hud-boot p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-jakarta font-bold text-white text-sm">Panel Aksi (Simulasi Peran)</h3>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Demo</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-[#090D16]/80 border border-slate-800">
                        <button type="button" data-role="buyer" onclick="setRole('buyer')" class="role-tab px-2 py-2 rounded-lg text-xs font-semibold transition">Pembeli</button>
                        <button type="button" data-role="seller" onclick="setRole('seller')" class="role-tab px-2 py-2 rounded-lg text-xs font-semibold transition">Penjual</button>
                        <button type="button" data-role="unpaid" onclick="setRole('unpaid')" class="role-tab px-2 py-2 rounded-lg text-xs font-semibold transition">Belum Bayar</button>
                    </div>

                    <!-- Mode Pembeli -->
                    <div id="panel-buyer" class="role-panel space-y-3">
                        <p class="text-xs text-slate-400 leading-relaxed">Cek akun yang dikirim penjual (login, ganti password &amp; email). Jika sudah sesuai, cairkan dana ke penjual.</p>
                        <button id="btn-confirm" type="button" onclick="openModal('confirm-modal')"
                                class="w-full px-5 py-3.5 rounded-xl bg-gradient-to-r from-[#10B981] to-emerald-500 text-slate-950 text-sm font-extrabold hover:brightness-110 shadow-[0_0_24px_-4px_rgba(16,185,129,0.65)] active:scale-95 transition">
                            Konfirmasi Pesanan Sesuai &amp; Cairkan Dana
                        </button>
                        <button id="btn-dispute" type="button" onclick="openModal('dispute-modal')"
                                class="w-full px-5 py-3 rounded-xl border border-rose-500/60 text-rose-300 text-sm font-bold hover:bg-rose-500/15 transition">
                            Ajukan Komplain / Sengketa
                        </button>
                    </div>

                    <!-- Mode Penjual -->
                    <div id="panel-seller" class="role-panel hidden space-y-3">
                        <p class="text-xs text-slate-400 leading-relaxed">Serahkan data akun lewat chat, lalu unggah bukti serah terima agar tercatat oleh sistem.</p>
                        <div>
                            <label for="handover-file" class="block text-xs font-medium text-slate-300 mb-1">Bukti Serah Terima (Screenshot)</label>
                            <input id="handover-file" type="file" accept="image/*,.pdf" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-200 px-3 py-2 text-xs">
                        </div>
                        <input id="handover-note" type="text" placeholder="Catatan: data login dikirim via chat" class="w-full rounded-xl border border-slate-700 bg-[#090D16] text-slate-100 px-3 py-2 text-xs">
                        <button id="btn-shipped" type="button" onclick="markShipped()"
                                class="w-full px-5 py-3 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-sm font-extrabold hover:brightness-110 shadow-[0_0_20px_-4px_rgba(59,130,246,0.6)] transition">
                            Tandai Pesanan Sudah Dikirim
                        </button>
                    </div>

                    <!-- Mode Belum Bayar (QRIS) -->
                    <div id="panel-unpaid" class="role-panel hidden space-y-4">
                        <div class="flex items-center gap-4 p-4 rounded-xl bg-[#090D16]/80 border border-[#06B6D4]/30">
                            <div class="w-28 h-28 rounded-xl bg-white p-2 shrink-0">
                                <svg role="img" viewBox="0 0 36 36" class="w-full h-full text-slate-900" fill="currentColor" aria-label="QRIS Merchant Dummy">
                                    <path d="M2 2h10v10H2V2zm2 2v6h6V4H4zm2 2h2v2H6V6zM24 2h10v10H24V2zm2 2v6h6V4h-6zm2 2h2v2h-2V6zM2 24h10v10H2V24zm2 2v6h6v-6H4zm2 2h2v2H6v-2z"/>
                                    <path d="M14 2h4v2h-4V2zm4 4h4v2h-4V6zm-4 4h2v4h-2v-4zm4 4h4v4h-4v-4zm-4 4h2v2h-2v-2zm6 2h4v2h-4v-2zm6-4h4v4h-4v-4zm-6 8h4v4h-4v-4zm6 4h4v4h-4v-4zm-10 2h2v4h-2v-4zm6-14h2v4h-2v-4zm4-2h4v2h-4v-2zm-14 6h4v2h-4v-2zm0 6h2v4h-2v-4z"/>
                                </svg>
                            </div>
                            <div class="space-y-1.5 min-w-0">
                                <span class="inline-flex px-2 py-0.5 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[10px] font-bold text-[#10B981]">QRIS Terverifikasi Merchant</span>
                                <p class="font-jakarta text-xl font-extrabold text-white tabular-nums">Rp 352.500</p>
                                <p class="text-[11px] text-slate-400">Termasuk admin Rp 2.500</p>
                                <button type="button" onclick="copyNominal(this)" class="px-3 py-1 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 text-[11px] font-bold hover:bg-cyan-500/25 transition">Salin Nominal</button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30">
                            <span class="text-xs font-semibold text-amber-300">Batas Waktu Pembayaran</span>
                            <span id="countdown" class="font-mono text-lg font-extrabold text-amber-300 tabular-nums">15:00</span>
                        </div>
                        <button type="button" onclick="simulatePaid()"
                                class="w-full px-5 py-3 rounded-xl bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white text-sm font-extrabold hover:brightness-110 transition">
                            Simulasikan Pembayaran Berhasil
                        </button>
                    </div>
                </div>

                <!-- Kartu Rincian Kesepakatan -->
                <div class="hud-card animate-hud-boot p-5 space-y-4 hover:-translate-y-1">
                    <div class="pb-3 border-b border-slate-800/80">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#06B6D4]">Rincian Kesepakatan</span>
                        <h3 class="font-jakarta text-lg font-extrabold text-white mt-0.5">Akun Valorant Immortal 2 &mdash; Full Skin Bundle</h3>
                        <span class="inline-flex mt-2 px-2.5 py-0.5 rounded-full bg-cyan-500/10 border border-cyan-500/25 text-[11px] font-semibold text-cyan-300">Jual Beli Akun Game</span>
                    </div>
                    <div class="p-3.5 rounded-xl bg-[#090D16]/75 border border-slate-800 text-xs text-slate-300 leading-relaxed space-y-1">
                        <p class="text-[11px] font-bold text-cyan-400 uppercase tracking-wider">Spesifikasi Akun</p>
                        <p>&bull; Rank Immortal 2 (Act ini), 48 agent unlocked</p>
                        <p>&bull; Skin: Reaver Vandal, Prime Phantom, Elderflame Operator</p>
                        <p>&bull; Email bawaan &amp; full access, bebas ganti password</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div><p class="text-slate-400">Pembeli</p><p class="font-mono font-semibold text-slate-200">@budi_gaming</p></div>
                        <div><p class="text-slate-400">Penjual</p><p class="font-mono font-semibold text-slate-200">@digital_store</p></div>
                        <div><p class="text-slate-400">Dibuat</p><p class="font-semibold text-slate-200">08 Des 2026, 09:10</p></div>
                        <div><p class="text-slate-400">Total Tagihan</p><p class="font-bold text-cyan-300">Rp 352.500</p></div>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <!-- Modal Konfirmasi -->
    <div id="confirm-modal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-xs items-center justify-center p-4">
        <div class="hud-card hud-card-emerald hud-modal-panel max-w-md w-full p-6 space-y-4">
            <h4 class="font-jakarta text-base font-extrabold text-[#F8FAFC]">Konfirmasi Pesanan Sesuai?</h4>
            <p class="text-xs text-[#94A3B8] leading-relaxed">Dana <strong class="text-[#F8FAFC]">Rp 350.000</strong> akan dicairkan ke <strong class="text-[#00F0FF]">@digital_store</strong>. Tindakan ini tidak dapat dibatalkan.</p>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('confirm-modal')" class="px-4 py-2 rounded-xl border border-cyan-500/30 text-xs font-semibold text-[#94A3B8] hover:text-[#F8FAFC]">Cek Ulang</button>
                <button type="button" onclick="confirmRelease()" class="hud-btn px-4 py-2 rounded-xl bg-[#10B981] text-slate-950 text-xs font-extrabold hover:brightness-110">Ya, Cairkan Dana</button>
            </div>
        </div>
    </div>

    <!-- Modal Sengketa -->
    <div id="dispute-modal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-xs items-center justify-center p-4">
        <div class="hud-card hud-card-rose hud-modal-panel max-w-md w-full p-6 space-y-4">
            <h4 class="font-jakarta text-base font-extrabold text-[#F8FAFC]">Ajukan Komplain / Sengketa</h4>
            <select id="dispute-reason" class="w-full rounded-xl px-3 py-2 text-xs">
                <option>Akun tidak sesuai deskripsi</option>
                <option>Data login tidak bisa digunakan</option>
                <option>Akun ditarik kembali (hackback)</option>
                <option>Penjual tidak merespons</option>
            </select>
            <p class="text-xs text-[#94A3B8]">Dana tetap ditahan aman sampai mediator CrisPay memberikan keputusan.</p>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('dispute-modal')" class="px-4 py-2 rounded-xl border border-cyan-500/30 text-xs font-semibold text-[#94A3B8] hover:text-[#F8FAFC]">Batal</button>
                <button type="button" onclick="submitDispute()" class="hud-btn px-4 py-2 rounded-xl bg-[#F43F5E] text-white text-xs font-bold hover:brightness-110">Kirim Komplain</button>
            </div>
        </div>
    </div>

    <script defer src="{{ asset('js/transaction-room.js') }}?v={{ filemtime(public_path('js/transaction-room.js')) }}"></script>
</body>
</html>
