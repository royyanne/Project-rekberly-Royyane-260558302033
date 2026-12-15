// CrisPay landing page interactions (mobile nav, fee calculator, FAQ accordion).
// Requires global PLATFORM_FEE_PERCENT defined inline by the Blade view.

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
    calculateCrisPayFee();
}

function setCalcAmount(amount) {
    const input = document.getElementById('calc-amount-display');
    if (!input) return;
    input.value = formatDigitsId(amount);
    calculateCrisPayFee();
}


function calculatePlatformFee(amount) {
    if (amount <= 0 || PLATFORM_FEE_PERCENT <= 0) return 0;
    return Math.round(amount * (PLATFORM_FEE_PERCENT / 100));
}

function calculateCrisPayFee() {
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

calculateCrisPayFee();
