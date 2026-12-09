(function () {
    'use strict';

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function initHudBoot() {
        const bootItems = document.querySelectorAll('.animate-hud-boot');
        bootItems.forEach((el, index) => {
            if (!el.style.animationDelay) {
                el.style.animationDelay = `${Math.min(index, 14) * 50}ms`;
            }
        });
    }

    function formatValue(val, originalText) {
        const trimmed = originalText.trim();
        const isCurrency = /^Rp\s*/i.test(trimmed);
        const hasPercent = /%$/.test(trimmed);
        const hasPlus = /\+$/.test(trimmed);
        const decimalMatch = trimmed.match(/[\.,](\d+)/);
        const isDecimalRating = !isCurrency && /^\d+\.\d+$/.test(trimmed.replace(/[^\d.]/g, ''));

        let formatted;
        if (isDecimalRating && decimalMatch) {
            formatted = val.toFixed(1);
        } else {
            const rounded = Math.round(val);
            formatted = new Intl.NumberFormat('id-ID').format(rounded);
        }

        if (isCurrency) {
            return `Rp ${formatted}`;
        }
        if (hasPercent) {
            return `${formatted}%`;
        }
        if (hasPlus) {
            return `${formatted}+`;
        }
        return formatted;
    }

    function parseTarget(text) {
        const trimmed = text.trim();
        if (/^Rp\s*/i.test(trimmed)) {
            const digits = trimmed.replace(/[^\d]/g, '');
            return digits ? parseInt(digits, 10) : null;
        }
        if (/^\d+\.\d+/.test(trimmed)) {
            const num = parseFloat(trimmed.replace(/[^\d.]/g, ''));
            return Number.isFinite(num) ? num : null;
        }
        const digits = trimmed.replace(/[^\d]/g, '');
        if (!digits) {
            return null;
        }
        return parseInt(digits, 10);
    }

    function animateCounter(el) {
        if (el.dataset.hudCounted === '1') {
            return;
        }
        el.dataset.hudCounted = '1';

        const original = el.dataset.hudTargetText || el.textContent.trim();
        const target = el.dataset.hudTarget !== undefined
            ? parseFloat(el.dataset.hudTarget)
            : parseTarget(original);

        if (target === null || Number.isNaN(target) || target === 0 || prefersReducedMotion) {
            return;
        }

        const duration = 800;
        const startTime = performance.now();

        function tick(now) {
            const elapsed = now - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = target * eased;

            if (progress < 1) {
                el.textContent = formatValue(current, original);
                requestAnimationFrame(tick);
            } else {
                el.textContent = original;
            }
        }

        el.textContent = formatValue(0, original);
        requestAnimationFrame(tick);
    }

    function initHudCounters() {
        const counters = document.querySelectorAll('[data-hud-counter]');
        if (!counters.length) {
            return;
        }

        if (!('IntersectionObserver' in window)) {
            counters.forEach(animateCounter);
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        counters.forEach((el) => observer.observe(el));
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initHudBoot();
            initHudCounters();
        });
    } else {
        initHudBoot();
        initHudCounters();
    }
})();
