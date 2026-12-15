<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mode Offline — REKBERLY</title>
    <meta name="theme-color" content="#060B14">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=3">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=3">
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/mecha-hud.css') }}">
</head>
<body class="dark-app hud-public cyber-grid-bg min-h-screen text-[#F8FAFC] antialiased font-sans flex flex-col justify-center items-center p-4 sm:p-6">
    <div class="cyber-grid-layer" aria-hidden="true"></div>
    <div class="cyber-ambient-glow" aria-hidden="true"></div>

    <main class="relative z-10 w-full max-w-xl">
        <div class="hud-card p-6 sm:p-8 space-y-6 border border-rose-500/35 shadow-[0_0_40px_-15px_rgba(244,63,94,0.45)]">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/rekberly-mark.png') }}?v=3" alt="Logo REKBERLY" class="w-9 h-9 rounded-xl object-cover border border-cyan-500/40">
                    <div>
                        <span class="text-base font-extrabold tracking-wider text-[#F8FAFC]">REKBERLY</span>
                        <span class="block text-[10px] font-mono uppercase tracking-[0.16em] text-[#00F0FF]">Escrow Shield</span>
                    </div>
                </a>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-500/15 text-rose-300 border border-rose-500/35">
                    <span class="w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span>
                    Offline
                </span>
            </div>

            <div class="text-center space-y-3 py-2">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-500/15 border border-rose-500/35 text-rose-400 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M8.53 16.11a6 6 0 016.95 0M5 12.55a11 11 0 015.17-2.39M10.71 5.05A16 16 0 0122.58 9M1.42 9a15.91 15.91 0 014.7-2.88M12 20h.01"/>
                    </svg>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white">Koneksi Internet Terputus</h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Perangkat Anda sedang tidak terhubung ke internet. Halaman ini akan otomatis mencoba menyambungkan kembali begitu jaringan pulih.
                </p>
            </div>

            <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 p-4 text-xs text-amber-200 space-y-1.5">
                <p class="font-bold text-amber-300">Proteksi Keamanan Transaksi Aktif</p>
                <p class="leading-relaxed">
                    Demi keamanan dana rekber Anda, data transaksi pribadi tidak disimpan di cache offline dan seluruh tindakan pembayaran atau perubahan status diblokir sampai koneksi terverifikasi kembali oleh server.
                </p>
            </div>

            <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-[11px] font-mono uppercase tracking-wider text-emerald-300">Kontak Darurat Admin</p>
                    <p class="text-sm font-extrabold text-white tracking-wide mt-0.5">+62 858-9245-6669</p>
                    <p class="text-xs text-slate-300 mt-0.5">Bisa dihubungi lewat Telepon atau SMS meski tanpa internet.</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="tel:+6285892456669" class="px-3.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-xs font-bold hover:bg-emerald-500/30 transition">Telepon</a>
                    <a href="sms:+6285892456669" class="px-3.5 py-2 rounded-xl bg-slate-800/90 border border-slate-600/60 text-slate-200 text-xs font-bold hover:bg-slate-700/90 transition">SMS</a>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <button
                    type="button"
                    id="offline-retry-btn"
                    onclick="retryConnection()"
                    class="hud-btn flex-1 px-4 py-3 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-extrabold text-center hover:brightness-110 transition"
                >
                    Coba Sambungkan Kembali
                </button>
                <a
                    href="{{ route('home') }}"
                    class="hud-btn flex-1 px-4 py-3 rounded-xl border border-cyan-500/35 bg-cyan-500/10 text-cyan-200 text-sm font-bold text-center hover:bg-cyan-500/20 transition"
                >
                    Buka Beranda Offline
                </a>
            </div>

            <div class="pt-4 border-t border-cyan-500/15 space-y-2">
                <p class="text-[11px] font-mono uppercase tracking-wider text-slate-400">Halaman Informasi yang Tersedia Offline:</p>
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('how-it-works') }}" class="px-3 py-1.5 rounded-lg bg-slate-900/80 border border-slate-700/80 text-slate-300 hover:text-[#00F0FF] hover:border-cyan-500/40 transition">Cara Kerja</a>
                    <a href="{{ route('faq') }}" class="px-3 py-1.5 rounded-lg bg-slate-900/80 border border-slate-700/80 text-slate-300 hover:text-[#00F0FF] hover:border-cyan-500/40 transition">FAQ</a>
                    <a href="{{ route('terms') }}" class="px-3 py-1.5 rounded-lg bg-slate-900/80 border border-slate-700/80 text-slate-300 hover:text-[#00F0FF] hover:border-cyan-500/40 transition">Syarat &amp; Ketentuan</a>
                    <a href="{{ route('privacy') }}" class="px-3 py-1.5 rounded-lg bg-slate-900/80 border border-slate-700/80 text-slate-300 hover:text-[#00F0FF] hover:border-cyan-500/40 transition">Kebijakan Privasi</a>
                </div>
            </div>

            <p id="offline-status-msg" class="text-center text-xs font-mono text-slate-400" aria-live="polite">
                Menunggu koneksi internet kembali...
            </p>
        </div>
    </main>

    <script>
        async function retryConnection() {
            const msg = document.getElementById('offline-status-msg');
            const btn = document.getElementById('offline-retry-btn');
            if (msg) msg.textContent = 'Memeriksa koneksi ke server REKBERLY...';
            if (btn) btn.disabled = true;

            try {
                const res = await fetch('/health/ping?_t=' + Date.now(), { cache: 'no-store' });
                if (res.ok) {
                    if (msg) msg.textContent = 'Koneksi pulih! Mengarahkan kembali...';
                    window.location.reload();
                    return;
                }
                if (res.status >= 500) {
                    window.location.href = '/server-error';
                    return;
                }
            } catch {
                if (msg) msg.textContent = 'Masih offline. Pastikan Wi-Fi atau data seluler aktif.';
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        window.addEventListener('online', () => {
            retryConnection();
        });
    </script>
</body>
</html>
