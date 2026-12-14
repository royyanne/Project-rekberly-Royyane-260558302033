<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gangguan Server — REKBERLY</title>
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
        <div class="hud-card p-6 sm:p-8 space-y-6 border border-amber-500/40 shadow-[0_0_40px_-15px_rgba(245,158,11,0.45)]">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/rekberly-mark.png') }}?v=3" alt="Logo REKBERLY" class="w-9 h-9 rounded-xl object-cover border border-cyan-500/40">
                    <div>
                        <span class="text-base font-extrabold tracking-wider text-[#F8FAFC]">REKBERLY</span>
                        <span class="block text-[10px] font-mono uppercase tracking-[0.16em] text-[#00F0FF]">System Status</span>
                    </div>
                </a>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/15 text-amber-300 border border-amber-500/35">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    Gangguan Server
                </span>
            </div>

            <div class="text-center space-y-3 py-2">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-500/15 border border-amber-500/35 text-amber-400 flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                    </svg>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white">{{ $errorTitle ?? 'Server REKBERLY Sedang Tidak Dapat Diakses' }}</h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    {{ $errorDescription ?? 'Koneksi internet Anda terdeteksi aktif, namun server kami sedang mengalami gangguan sementara atau pemeliharaan. Jangan khawatir, seluruh dana dan transaksi Anda tetap tercatat aman di sistem.' }}
                </p>
            </div>

            <div class="rounded-xl bg-cyan-500/10 border border-cyan-500/30 p-4 text-xs text-cyan-200 space-y-1.5">
                <p class="font-bold text-cyan-300">Status Transaksi Tidak Ditampilkan Tanpa Verifikasi</p>
                <p class="leading-relaxed">
                    Untuk mencegah informasi yang tidak akurat, REKBERLY tidak menampilkan status transaksi sebelum server kembali dapat diverifikasi. Hindari mengirim ulang pembayaran hingga server kembali normal.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <button
                    type="button"
                    id="server-retry-btn"
                    onclick="checkServerRecovery()"
                    class="hud-btn flex-1 px-4 py-3 rounded-xl bg-gradient-to-r from-amber-500 to-cyan-400 text-slate-950 text-sm font-extrabold text-center hover:brightness-110 transition"
                >
                    Periksa Ulang Server
                </button>
                <a
                    href="{{ route('home') }}"
                    class="hud-btn flex-1 px-4 py-3 rounded-xl border border-cyan-500/35 bg-cyan-500/10 text-cyan-200 text-sm font-bold text-center hover:bg-cyan-500/20 transition"
                >
                    Kembali ke Beranda
                </a>
            </div>

            <p id="server-status-msg" class="text-center text-xs font-mono text-slate-400" aria-live="polite">
                Memeriksa pemulihan server secara otomatis setiap 10 detik...
            </p>
        </div>
    </main>

    <script>
        async function checkServerRecovery() {
            const msg = document.getElementById('server-status-msg');
            const btn = document.getElementById('server-retry-btn');

            if (!navigator.onLine) {
                window.location.href = '/offline';
                return;
            }

            if (msg) msg.textContent = 'Menghubungi server REKBERLY...';
            if (btn) btn.disabled = true;

            try {
                const res = await fetch('/health/ping?_t=' + Date.now(), { cache: 'no-store' });
                if (res.ok) {
                    if (msg) msg.textContent = 'Server kembali normal! Memuat ulang...';
                    if (window.location.pathname === '/server-error') {
                        window.location.href = '/';
                    } else {
                        window.location.reload();
                    }
                    return;
                }
                if (msg) msg.textContent = 'Server masih dalam pemulihan (HTTP ' + res.status + '). Mencoba lagi otomatis...';
            } catch {
                if (msg) msg.textContent = navigator.onLine
                    ? 'Server belum merespons. Mencoba lagi otomatis...'
                    : 'Koneksi internet terputus.';
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        setInterval(() => {
            if (!document.hidden && navigator.onLine) {
                checkServerRecovery();
            }
        }, 10000);
    </script>
</body>
</html>
