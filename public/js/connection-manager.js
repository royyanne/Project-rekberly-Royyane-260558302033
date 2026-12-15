/**
 * REKBERLY Connection Manager, Offline Protection & Authoritative Sync Engine
 * - Distinguishes user internet offline vs REKBERLY server disruption
 * - Auto-reconnects with adaptive backoff
 * - Blocks transaction mutations when offline or server is unreachable
 * - Injects idempotency keys on mutating forms to prevent duplicate transactions
 * - Synchronizes authoritative transaction status from database on reconnect
 */
(function () {
    'use strict';

    if (window.RekberlyConnection) {
        return;
    }

    const PING_URL = '/health/ping';
    const PING_TIMEOUT_MS = 6000;
    const HEARTBEAT_INTERVAL_MS = 45000;
    const RETRY_DELAYS_MS = [3000, 5000, 8000, 15000];
    const EMERGENCY_CONTACT_DISPLAY = '+62 858-9245-6669';
    const EMERGENCY_CONTACT_TEL = '+6285892456669';

    const state = {
        status: navigator.onLine ? 'online' : 'offline', // 'online' | 'offline' | 'server_error' | 'reconnecting'
        wasDisconnected: !navigator.onLine,
        retryAttempt: 0,
        retryTimer: null,
        heartbeatTimer: null,
        hideBannerTimer: null,
        isChecking: false,
        isSyncing: false,
        lastServerTime: null,
    };

    function generateIdempotencyKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'rkb-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
    }

    function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) {
            return;
        }
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {
                // Silent fail on unsupported environments (e.g. insecure non-localhost HTTP)
            });
        });
    }

    function isProtectedMutationForm(form) {
        if (!(form instanceof HTMLFormElement)) {
            return false;
        }
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') {
            return false;
        }
        const action = form.getAttribute('action') || '';
        if (action.endsWith('/logout')) {
            return false;
        }
        return true;
    }

    function attachIdempotencyKeys(root) {
        const scope = root || document;
        scope.querySelectorAll('form').forEach(function (form) {
            if (!isProtectedMutationForm(form)) {
                return;
            }
            if (form.hasAttribute('wire:submit') || form.hasAttribute('wire:submit.prevent')) {
                return;
            }
            if (!form.querySelector('input[name="_idempotency_key"]')) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = '_idempotency_key';
                input.value = generateIdempotencyKey();
                form.appendChild(input);
            }
        });
    }

    function setFormsLocked(locked, reason) {
        document.querySelectorAll('form').forEach(function (form) {
            if (!isProtectedMutationForm(form)) {
                return;
            }

            if (locked) {
                form.dataset.connectionLocked = 'true';
                form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])').forEach(function (btn) {
                    if (btn.disabled && btn.dataset.offlineLocked !== 'true') {
                        return;
                    }
                    btn.disabled = true;
                    btn.dataset.offlineLocked = 'true';
                    btn.classList.add('opacity-50', 'cursor-not-allowed');
                    if (reason) {
                        btn.setAttribute('title', reason);
                    }
                });
            } else {
                delete form.dataset.connectionLocked;
                form.querySelectorAll('[data-offline-locked="true"]').forEach(function (btn) {
                    btn.disabled = false;
                    delete btn.dataset.offlineLocked;
                    btn.classList.remove('opacity-50', 'cursor-not-allowed');
                    btn.removeAttribute('title');
                });
            }
        });

        // Toggle inline unverified-status warnings on transaction pages
        document.querySelectorAll('[data-unverified-warning]').forEach(function (el) {
            if (locked) {
                el.classList.remove('hidden');
                const textEl = el.querySelector('[data-unverified-warning-text]');
                if (textEl) {
                    textEl.textContent = state.status === 'server_error'
                        ? 'Server REKBERLY sedang tidak dapat diakses. Status transaksi di layar belum terverifikasi ulang dan semua tindakan transaksi dikunci sementara.'
                        : 'Koneksi internet terputus. Status transaksi di layar adalah tampilan terakhir sebelum offline dan tindakan transaksi dikunci demi keamanan dana Anda.';
                }
            } else {
                el.classList.add('hidden');
            }
        });
    }

    function updateIndicators() {
        const config = {
            online: {
                label: 'Online',
                title: 'Terhubung ke server REKBERLY',
                dotClass: 'bg-[#10B981] shadow-[0_0_8px_#10B981]',
                pingClass: 'bg-[#10B981]',
                pillClass: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
                showPing: true,
            },
            offline: {
                label: 'Offline',
                title: 'Koneksi internet terputus',
                dotClass: 'bg-[#F43F5E] shadow-[0_0_8px_#F43F5E]',
                pingClass: 'bg-[#F43F5E]',
                pillClass: 'border-rose-500/40 bg-rose-500/15 text-rose-300',
                showPing: true,
            },
            server_error: {
                label: 'Gangguan Server',
                title: 'Internet aktif, namun server REKBERLY tidak dapat diakses',
                dotClass: 'bg-[#F59E0B] shadow-[0_0_8px_#F59E0B]',
                pingClass: 'bg-[#F59E0B]',
                pillClass: 'border-amber-500/40 bg-amber-500/15 text-amber-300',
                showPing: true,
            },
            reconnecting: {
                label: 'Menyambungkan...',
                title: 'Mencoba menghubungkan kembali ke server REKBERLY',
                dotClass: 'bg-[#00F0FF] shadow-[0_0_8px_#00F0FF]',
                pingClass: 'bg-[#00F0FF]',
                pillClass: 'border-cyan-500/40 bg-cyan-500/15 text-cyan-300',
                showPing: true,
            },
        }[state.status];

        document.querySelectorAll('[data-connection-indicator]').forEach(function (el) {
            el.setAttribute('title', config.title);
            el.dataset.connectionState = state.status;

            if (el.dataset.indicatorVariant === 'pill') {
                el.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border transition-colors ' + config.pillClass;
            }

            const dot = el.querySelector('[data-connection-dot]');
            const ping = el.querySelector('[data-connection-ping]');
            const label = el.querySelector('[data-connection-label]');

            if (dot) {
                dot.className = 'relative inline-flex rounded-full h-2 w-2 ' + config.dotClass;
            }
            if (ping) {
                ping.className = (config.showPing ? 'animate-ping ' : 'hidden ') + 'absolute inline-flex h-full w-full rounded-full opacity-75 ' + config.pingClass;
            }
            if (label) {
                label.textContent = config.label;
            }
        });
    }

    function showBanner(type, title, message, options) {
        const opts = options || {};
        let banner = document.getElementById('rekberly-connection-banner');
        if (!banner) {
            banner = document.createElement('div');
            banner.id = 'rekberly-connection-banner';
            banner.setAttribute('role', 'status');
            banner.setAttribute('aria-live', 'polite');
            banner.className = 'fixed bottom-4 right-4 left-4 sm:left-auto sm:max-w-md z-[90] transition-all duration-300';
            document.body.appendChild(banner);
        }

        if (state.hideBannerTimer) {
            clearTimeout(state.hideBannerTimer);
            state.hideBannerTimer = null;
        }

        const styles = {
            offline: {
                wrap: 'border-rose-500/45 bg-[#0B1120]/95 shadow-[0_12px_36px_-10px_rgba(244,63,94,0.55)]',
                badge: 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                badgeText: 'OFFLINE',
                titleClass: 'text-rose-200',
            },
            server_error: {
                wrap: 'border-amber-500/45 bg-[#0B1120]/95 shadow-[0_12px_36px_-10px_rgba(245,158,11,0.5)]',
                badge: 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                badgeText: 'SERVER',
                titleClass: 'text-amber-200',
            },
            reconnecting: {
                wrap: 'border-cyan-500/45 bg-[#0B1120]/95 shadow-[0_12px_36px_-10px_rgba(0,240,255,0.45)]',
                badge: 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40',
                badgeText: 'SYNC',
                titleClass: 'text-cyan-200',
            },
            online: {
                wrap: 'border-emerald-500/45 bg-[#0B1120]/95 shadow-[0_12px_36px_-10px_rgba(16,185,129,0.5)]',
                badge: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                badgeText: 'ONLINE',
                titleClass: 'text-emerald-200',
            },
        }[type] || {
            wrap: 'border-cyan-500/40 bg-[#0B1120]/95',
            badge: 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40',
            badgeText: 'INFO',
            titleClass: 'text-white',
        };

        const actionsHtml = [];
        if (opts.showRetry) {
            actionsHtml.push(
                '<button type="button" data-banner-action="retry" class="px-3 py-1.5 rounded-lg bg-cyan-500/20 border border-cyan-400/40 text-cyan-200 text-xs font-bold hover:bg-cyan-500/30 transition">Coba Sambungkan</button>'
            );
        }
        if (opts.showServerPage) {
            actionsHtml.push(
                '<a href="/server-error" class="px-3 py-1.5 rounded-lg bg-amber-500/20 border border-amber-400/40 text-amber-200 text-xs font-bold hover:bg-amber-500/30 transition">Halaman Gangguan</a>'
            );
        }
        if (opts.showReload) {
            actionsHtml.push(
                '<button type="button" data-banner-action="reload" class="px-3 py-1.5 rounded-lg bg-emerald-500 text-slate-950 text-xs font-extrabold hover:brightness-110 transition">Muat Ulang</button>'
            );
        }

        const emergencyHtml = opts.showEmergencyContact
            ? '<div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2.5 flex flex-wrap items-center justify-between gap-2">' +
                '<div class="min-w-0">' +
                    '<p class="text-[10px] font-mono uppercase tracking-wider text-emerald-300">Kontak Darurat Admin</p>' +
                    '<p class="text-xs font-bold text-white tracking-wide">' + EMERGENCY_CONTACT_DISPLAY + '</p>' +
                '</div>' +
                '<div class="flex items-center gap-1.5 shrink-0">' +
                    '<a href="tel:' + EMERGENCY_CONTACT_TEL + '" class="px-2.5 py-1 rounded-lg bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 text-[11px] font-bold hover:bg-emerald-500/30 transition">Telepon</a>' +
                    '<a href="sms:' + EMERGENCY_CONTACT_TEL + '" class="px-2.5 py-1 rounded-lg bg-slate-800/90 border border-slate-600/60 text-slate-200 text-[11px] font-bold hover:bg-slate-700/90 transition">SMS</a>' +
                '</div>' +
              '</div>'
            : '';

        banner.innerHTML =
            '<div class="rounded-2xl border backdrop-blur-xl p-4 space-y-2.5 ' + styles.wrap + '">' +
                '<div class="flex items-start justify-between gap-3">' +
                    '<div class="flex items-center gap-2 min-w-0">' +
                        '<span class="px-2 py-0.5 rounded-md border text-[10px] font-mono font-bold tracking-wider shrink-0 ' + styles.badge + '">' + styles.badgeText + '</span>' +
                        '<p class="text-xs sm:text-sm font-extrabold truncate ' + styles.titleClass + '"></p>' +
                    '</div>' +
                    (opts.dismissible !== false
                        ? '<button type="button" data-banner-action="close" class="text-slate-400 hover:text-white text-base leading-none px-1" aria-label="Tutup">&times;</button>'
                        : '') +
                '</div>' +
                '<p class="text-xs text-slate-300 leading-relaxed" data-banner-msg></p>' +
                emergencyHtml +
                (actionsHtml.length > 0 ? '<div class="flex flex-wrap items-center gap-2 pt-0.5">' + actionsHtml.join('') + '</div>' : '') +
            '</div>';

        const titleNode = banner.querySelector('.' + styles.titleClass.split(' ')[0]);
        const msgNode = banner.querySelector('[data-banner-msg]');
        if (titleNode) titleNode.textContent = title;
        if (msgNode) msgNode.textContent = message;

        banner.classList.remove('hidden', 'opacity-0', 'translate-y-2');

        const retryBtn = banner.querySelector('[data-banner-action="retry"]');
        if (retryBtn) {
            retryBtn.addEventListener('click', function () {
                checkConnection({ manual: true });
            });
        }

        const reloadBtn = banner.querySelector('[data-banner-action="reload"]');
        if (reloadBtn) {
            reloadBtn.addEventListener('click', function () {
                window.location.reload();
            });
        }

        const closeBtn = banner.querySelector('[data-banner-action="close"]');
        if (closeBtn) {
            closeBtn.addEventListener('click', hideBanner);
        }

        if (opts.autoHideMs) {
            state.hideBannerTimer = setTimeout(hideBanner, opts.autoHideMs);
        }
    }

    function hideBanner() {
        const banner = document.getElementById('rekberly-connection-banner');
        if (banner) {
            banner.classList.add('opacity-0', 'translate-y-2');
            setTimeout(function () {
                banner.classList.add('hidden');
            }, 220);
        }
    }

    function scheduleRetry() {
        if (state.retryTimer) {
            clearTimeout(state.retryTimer);
            state.retryTimer = null;
        }
        const delay = RETRY_DELAYS_MS[Math.min(state.retryAttempt, RETRY_DELAYS_MS.length - 1)];
        state.retryAttempt += 1;

        state.retryTimer = setTimeout(function () {
            if (!document.hidden) {
                checkConnection({ autoRetry: true });
            } else {
                scheduleRetry();
            }
        }, delay);
    }

    function clearRetryTimer() {
        if (state.retryTimer) {
            clearTimeout(state.retryTimer);
            state.retryTimer = null;
        }
        state.retryAttempt = 0;
    }

    async function syncTransactionsFromServer() {
        if (state.isSyncing) {
            return { changed: false };
        }
        if (document.body.dataset.authenticated !== 'true') {
            return { changed: false };
        }

        state.isSyncing = true;
        let anyChanged = false;

        try {
            // 1. Single transaction detail / payment page sync
            const detailContainer = document.querySelector('[data-sync-transaction-id]');
            if (detailContainer) {
                const txId = detailContainer.dataset.syncTransactionId;
                const currentStatus = detailContainer.dataset.syncStatus || '';
                const currentPaymentStatus = detailContainer.dataset.syncPaymentStatus || '';
                const currentUpdatedAt = detailContainer.dataset.syncUpdatedAt || '';

                const res = await fetch('/sync/transactions/' + encodeURIComponent(txId) + '?_t=' + Date.now(), {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                });

                if (res.ok) {
                    const data = await res.json();
                    if (data && data.verified && data.transaction) {
                        const tx = data.transaction;
                        const statusChanged = tx.status !== currentStatus;
                        const paymentChanged = (tx.payment_status || '') !== currentPaymentStatus;
                        const updatedChanged = currentUpdatedAt !== '' && tx.updated_at && tx.updated_at !== currentUpdatedAt;

                        if (statusChanged || paymentChanged || updatedChanged) {
                            anyChanged = true;
                            // Keep stale forms locked so stale UI cannot overwrite server state
                            setFormsLocked(true, 'Status transaksi telah berubah di server. Memuat ulang data terbaru...');
                            showBanner(
                                'online',
                                'Status Transaksi Diperbarui',
                                'Status terbaru dari server: ' + tx.status_label + '. Memuat ulang halaman agar tampilan sesuai database...',
                                { showReload: true, dismissible: false }
                            );
                            setTimeout(function () {
                                window.location.reload();
                            }, 1600);
                            return { changed: true, reloaded: true };
                        }
                    }
                }
            }

            // 2. Dashboard / list pages batch sync
            const rowNodes = Array.from(document.querySelectorAll('[data-sync-tx-row]'));
            if (rowNodes.length > 0) {
                const ids = rowNodes
                    .map(function (node) { return node.dataset.syncTxRow; })
                    .filter(Boolean)
                    .slice(0, 30);

                if (ids.length > 0) {
                    const res = await fetch('/sync/transactions?ids=' + encodeURIComponent(ids.join(',')) + '&_t=' + Date.now(), {
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { Accept: 'application/json' },
                    });

                    if (res.ok) {
                        const data = await res.json();
                        if (data && data.verified && Array.isArray(data.transactions)) {
                            const map = new Map();
                            data.transactions.forEach(function (tx) {
                                map.set(String(tx.id), tx);
                            });

                            rowNodes.forEach(function (node) {
                                const fresh = map.get(String(node.dataset.syncTxRow));
                                if (!fresh) return;
                                if (node.dataset.syncStatus && node.dataset.syncStatus !== fresh.status) {
                                    anyChanged = true;
                                    node.dataset.syncStatus = fresh.status;
                                    const badgeWrapper = node.querySelector('[data-sync-status-badge]');
                                    if (badgeWrapper) {
                                        badgeWrapper.innerHTML =
                                            '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border ' +
                                            fresh.status_badge_classes +
                                            '"><span class="relative inline-flex rounded-full h-2 w-2 bg-current"></span><span></span></span>';
                                        const textSpan = badgeWrapper.querySelector('span > span:last-child');
                                        if (textSpan) {
                                            textSpan.textContent = fresh.status_label;
                                        }
                                    }
                                }
                            });
                        }
                    }
                }
            }

            // 3. Notify Livewire components (NotificationBell, TransactionChat, SupportChat) to refresh
            if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
                window.Livewire.dispatch('connection-restored');
            }

            return { changed: anyChanged, reloaded: false };
        } catch {
            return { changed: false, error: true };
        } finally {
            state.isSyncing = false;
        }
    }

    function applyState(nextStatus, options) {
        const opts = options || {};
        const prevStatus = state.status;
        state.status = nextStatus;

        updateIndicators();

        if (nextStatus === 'offline') {
            state.wasDisconnected = true;
            setFormsLocked(true, 'Tindakan transaksi diblokir saat koneksi internet terputus.');
            showBanner(
                'offline',
                'Koneksi Internet Terputus',
                'Mode offline aktif. Tindakan transaksi dan pembayaran dikunci sementara untuk melindungi dana Anda. Sistem akan menyambung otomatis saat internet kembali.',
                { showRetry: true, showEmergencyContact: true, dismissible: false }
            );
            scheduleRetry();
        } else if (nextStatus === 'server_error') {
            state.wasDisconnected = true;
            setFormsLocked(true, 'Tindakan transaksi diblokir sementara karena server tidak dapat diakses.');
            showBanner(
                'server_error',
                'Server REKBERLY Tidak Dapat Diakses',
                'Koneksi internet Anda aktif, namun server sedang mengalami gangguan sementara. Status transaksi tidak diubah secara offline dan akan disinkronkan otomatis saat server pulih.',
                { showRetry: true, showServerPage: true, showEmergencyContact: true, dismissible: false }
            );
            scheduleRetry();
        } else if (nextStatus === 'reconnecting') {
            showBanner(
                'reconnecting',
                'Menyambungkan Kembali...',
                'Memeriksa koneksi dengan server REKBERLY dan mengambil status transaksi terbaru...',
                { dismissible: false }
            );
        } else if (nextStatus === 'online') {
            clearRetryTimer();
            const recovered = state.wasDisconnected || prevStatus === 'offline' || prevStatus === 'server_error' || prevStatus === 'reconnecting';
            state.wasDisconnected = false;

            if (recovered) {
                syncTransactionsFromServer().then(function (result) {
                    if (result && result.reloaded) {
                        return;
                    }
                    setFormsLocked(false);
                    if (result && result.changed) {
                        showBanner(
                            'online',
                            'Koneksi Pulih & Data Tersinkronisasi',
                            'Status transaksi terbaru telah diambil dari server dan tampilan diperbarui.',
                            { showReload: true, autoHideMs: 8000 }
                        );
                    } else {
                        showBanner(
                            'online',
                            'Koneksi Kembali Terhubung',
                            'Terhubung kembali ke server REKBERLY. Status transaksi terverifikasi.',
                            { autoHideMs: 4500 }
                        );
                    }
                });
            } else if (opts.manual) {
                setFormsLocked(false);
                syncTransactionsFromServer().then(function (result) {
                    if (result && result.reloaded) {
                        return;
                    }
                    showBanner(
                        'online',
                        'Koneksi Stabil',
                        'Server REKBERLY aktif dan data transaksi sudah sesuai database.',
                        { autoHideMs: 3500 }
                    );
                });
            } else {
                setFormsLocked(false);
            }
        }

        window.dispatchEvent(new CustomEvent('rekberly:connection-change', {
            detail: { status: nextStatus, previous: prevStatus },
        }));
    }

    async function checkConnection(options) {
        const opts = options || {};
        if (state.isChecking) {
            return state.status;
        }

        if (!navigator.onLine) {
            applyState('offline', opts);
            return 'offline';
        }

        state.isChecking = true;
        if (opts.manual || state.wasDisconnected) {
            applyState('reconnecting', opts);
        }

        const controller = new AbortController();
        const timeoutId = setTimeout(function () {
            controller.abort();
        }, PING_TIMEOUT_MS);

        try {
            const response = await fetch(PING_URL + '?_t=' + Date.now(), {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            clearTimeout(timeoutId);

            if (response.status >= 500) {
                applyState('server_error', opts);
                return 'server_error';
            }

            if (response.ok) {
                const payload = await response.json().catch(function () { return null; });
                if (payload && payload.status === 'ok') {
                    state.lastServerTime = payload.server_time || null;
                    applyState('online', opts);
                    return 'online';
                }
                applyState('server_error', opts);
                return 'server_error';
            }

            applyState('server_error', opts);
            return 'server_error';
        } catch {
            clearTimeout(timeoutId);
            if (!navigator.onLine) {
                applyState('offline', opts);
                return 'offline';
            }
            applyState('server_error', opts);
            return 'server_error';
        } finally {
            state.isChecking = false;
        }
    }

    function bindGlobalGuards() {
        // Block any protected form submission when offline or server is unreachable (capture phase)
        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!isProtectedMutationForm(form)) {
                return;
            }

            if (state.status !== 'online' || !navigator.onLine) {
                event.preventDefault();
                event.stopImmediatePropagation();

                const isOffline = !navigator.onLine || state.status === 'offline';
                showBanner(
                    isOffline ? 'offline' : 'server_error',
                    isOffline ? 'Tindakan Diblokir (Offline)' : 'Tindakan Diblokir (Gangguan Server)',
                    isOffline
                        ? 'Transaksi tidak dapat diproses saat koneksi internet terputus. Tunggu hingga koneksi kembali online.'
                        : 'Server REKBERLY sedang tidak dapat diakses. Transaksi ditahan agar tidak terjadi status ganda atau tidak terverifikasi.',
                    { showRetry: true, showServerPage: !isOffline }
                );
                return;
            }

            // Ensure fresh idempotency key exists right before submission
            if (!form.hasAttribute('wire:submit') && !form.hasAttribute('wire:submit.prevent')) {
                let keyInput = form.querySelector('input[name="_idempotency_key"]');
                if (!keyInput) {
                    keyInput = document.createElement('input');
                    keyInput.type = 'hidden';
                    keyInput.name = '_idempotency_key';
                    keyInput.value = generateIdempotencyKey();
                    form.appendChild(keyInput);
                }
            }
        }, true);

        window.addEventListener('offline', function () {
            applyState('offline');
        });

        window.addEventListener('online', function () {
            checkConnection({ autoRetry: true });
        });

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && (state.status !== 'online' || !navigator.onLine)) {
                checkConnection({ autoRetry: true });
            }
        });

        // Hook into Livewire network failures if Livewire is loaded
        document.addEventListener('livewire:init', function () {
            if (!window.Livewire || typeof window.Livewire.hook !== 'function') {
                return;
            }
            window.Livewire.hook('request', function ({ fail }) {
                fail(function ({ status, preventDefault }) {
                    if (!navigator.onLine) {
                        preventDefault();
                        applyState('offline');
                    } else if (status >= 500 || status === 0) {
                        preventDefault();
                        applyState('server_error');
                    }
                });
            });
        });
    }

    function init() {
        registerServiceWorker();
        attachIdempotencyKeys(document);
        bindGlobalGuards();
        updateIndicators();

        if (!navigator.onLine) {
            applyState('offline');
        }

        // Periodic lightweight heartbeat only when tab is visible and online
        state.heartbeatTimer = setInterval(function () {
            if (!document.hidden && state.status === 'online') {
                checkConnection({ heartbeat: true });
            }
        }, HEARTBEAT_INTERVAL_MS);
    }

    window.RekberlyConnection = {
        getStatus: function () { return state.status; },
        checkNow: function () { return checkConnection({ manual: true }); },
        syncNow: function () { return syncTransactionsFromServer(); },
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
