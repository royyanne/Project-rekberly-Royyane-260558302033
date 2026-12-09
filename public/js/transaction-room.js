// REKBERLY interactive transaction-room preview (demo state, chat simulation, fund status).

const STEP_LABELS = ['Kesepakatan Dibuat', 'Pembayaran QRIS', 'Penyerahan Produk/Akun', 'Konfirmasi & Dana Cair'];
const state = { completed: 2, active: 3, role: 'buyer', disputed: false, finished: false, timer: null, seconds: 900, pendingFile: null };

function nowTime() {
    const d = new Date();
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}

function createCheckSvg() {
    const svgNs = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNs, 'svg');
    svg.setAttribute('class', 'relative w-4 h-4');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2.6');
    svg.setAttribute('viewBox', '0 0 24 24');
    const path = document.createElementNS(svgNs, 'path');
    path.setAttribute('stroke-linecap', 'round');
    path.setAttribute('stroke-linejoin', 'round');
    path.setAttribute('d', 'M5 13l4 4L19 7');
    svg.appendChild(path);
    return svg;
}

function renderStepper() {
    const container = document.getElementById('stepper');
    const fragment = document.createDocumentFragment();

    STEP_LABELS.forEach((label, i) => {
        const index = i + 1;
        const isDone = index <= state.completed;
        const isCurrent = !isDone && index === state.active;

        const row = document.createElement('div');
        row.className = `flex items-center ${index < STEP_LABELS.length ? 'flex-1' : ''}`;

        const item = document.createElement('div');
        item.className = 'flex flex-col items-center text-center min-w-[120px]';

        const badge = document.createElement('div');
        if (isDone) {
            badge.className = 'relative w-10 h-10 rounded-full bg-[#10B981]/20 border-2 border-[#10B981] text-[#10B981] flex items-center justify-center shadow-[0_0_18px_rgba(16,185,129,0.55)]';
            const ping = document.createElement('span');
            ping.className = 'animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-20';
            badge.appendChild(ping);
            badge.appendChild(createCheckSvg());
        } else if (isCurrent) {
            badge.className = 'relative w-10 h-10 rounded-full bg-[#00F0FF]/15 border-2 border-[#00F0FF] text-[#00F0FF] flex items-center justify-center shadow-[0_0_22px_rgba(0,240,255,0.75)]';
            const ping = document.createElement('span');
            ping.className = 'animate-ping absolute inline-flex h-full w-full rounded-full bg-[#00F0FF] opacity-35';
            const num = document.createElement('span');
            num.className = 'relative text-xs font-mono font-extrabold';
            num.textContent = String(index);
            badge.appendChild(ping);
            badge.appendChild(num);
        } else {
            badge.className = 'w-10 h-10 rounded-full bg-[#080E1A] border border-cyan-500/20 text-[#94A3B8] flex items-center justify-center text-xs font-mono font-bold';
            badge.textContent = String(index);
        }

        const labelEl = document.createElement('span');
        labelEl.className = `mt-2 text-xs font-semibold leading-tight ${isDone ? 'text-[#10B981]' : (isCurrent ? 'text-[#00F0FF]' : 'text-[#94A3B8]')}`;
        labelEl.textContent = label;

        const subEl = document.createElement('span');
        subEl.className = 'text-[10px] mt-0.5 text-slate-400';
        subEl.textContent = isDone ? 'Selesai' : (isCurrent ? 'Sedang Berlangsung' : 'Menunggu');

        item.append(badge, labelEl, subEl);
        row.appendChild(item);

        if (index < STEP_LABELS.length) {
            const connector = document.createElement('div');
            connector.className = `flex-1 h-0.5 mx-2 -mt-6 rounded-full ${isDone ? 'bg-gradient-to-r from-[#10B981] via-[#00F0FF] to-[#2563EB] shadow-[0_0_10px_rgba(0,240,255,0.55)]' : 'bg-slate-800/90 border border-cyan-500/10'}`;
            row.appendChild(connector);
        }

        fragment.appendChild(row);
    });

    container.replaceChildren(fragment);

    const pill = document.getElementById('status-pill');
    const pillText = document.getElementById('status-pill-text');
    let pillClass = 'bg-cyan-500/15 border-cyan-500/30 text-cyan-300';
    let text = STEP_LABELS[Math.max(0, state.active - 1)] || 'Selesai';
    if (state.finished) { pillClass = 'bg-[#10B981]/15 border-[#10B981]/30 text-[#10B981]'; text = 'Transaksi Selesai'; }
    if (state.disputed) { pillClass = 'bg-rose-500/15 border-rose-500/30 text-rose-300'; text = 'Dalam Sengketa'; }
    pill.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border ${pillClass}`;
    pillText.textContent = text;
}

function setFundCard(mode) {
    const card = document.getElementById('fund-card');
    const label = document.getElementById('fund-label');
    const labelText = document.getElementById('fund-label-text');
    const icon = document.getElementById('fund-icon');
    const desc = document.getElementById('fund-desc');
    const styles = {
        held: ['hud-card-emerald', 'bg-[#10B981]/15 border-[#10B981]/40 text-[#10B981]', 'text-[#10B981]', 'DANA DITAHAN AMAN OLEH REKBERLY', 'Total dibayar Rp 352.500 (termasuk admin Rp 2.500). Dana hanya dilepas setelah pembeli konfirmasi.'],
        unpaid: ['hud-card-amber', 'bg-[#F59E0B]/15 border-[#F59E0B]/40 text-[#F59E0B]', 'text-[#F59E0B]', 'MENUNGGU PEMBAYARAN QRIS', 'Silakan scan QRIS dan bayar Rp 352.500 sebelum batas waktu berakhir.'],
        released: ['', 'bg-[#00F0FF]/15 border-[#00F0FF]/40 text-[#00F0FF]', 'text-[#00F0FF]', 'DANA DICAIRKAN KE PENJUAL', 'Pembeli telah mengonfirmasi. Dana sedang diproses ke rekening @digital_store.'],
        disputed: ['hud-card-rose', 'bg-[#F43F5E]/15 border-[#F43F5E]/40 text-[#F43F5E]', 'text-[#F43F5E]', 'DANA DIBEKUKAN — SENGKETA', 'Dana tetap ditahan aman hingga mediator REKBERLY memutuskan sengketa.'],
    }[mode];
    card.className = `hud-card hud-scanline-card p-6 space-y-3 transition-all duration-300 ${styles[0]}`;
    label.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full border text-[11px] font-extrabold tracking-wider uppercase ${styles[1]}`;
    icon.setAttribute('class', `w-5 h-5 ${styles[2]}`);
    labelText.textContent = styles[3];
    desc.textContent = styles[4];
}

function appendSystemMessage(text, tone = 'emerald') {
    const tones = {
        emerald: ['bg-[#10B981]/10 border-[#10B981]/30 text-emerald-200', 'text-[#10B981]'],
        cyan: ['bg-cyan-500/10 border-cyan-500/30 text-cyan-200', 'text-[#06B6D4]'],
        rose: ['bg-rose-500/10 border-rose-500/30 text-rose-200', 'text-rose-400'],
    }[tone];
    const el = document.createElement('div');
    el.className = `mx-auto max-w-xl rounded-xl border px-4 py-3 text-center ${tones[0]}`;
    const p = document.createElement('p');
    p.className = 'text-xs font-medium leading-relaxed';
    const prefix = document.createElement('span');
    prefix.className = `font-bold ${tones[1]}`;
    prefix.textContent = 'Sistem:';
    p.append(prefix, document.createTextNode(' ' + String(text)));
    el.appendChild(p);
    appendToLog(el);
}

function appendBubble(sender, text, imageUrl = null, fileName = null) {
    const isBuyer = sender === 'buyer';
    const wrap = document.createElement('div');
    wrap.className = `flex flex-col ${isBuyer ? 'items-end' : 'items-start'}`;

    const bubble = document.createElement('div');
    bubble.className = `max-w-[85%] rounded-2xl px-4 py-2.5 text-sm space-y-1 ${isBuyer ? 'rounded-br-xs bg-gradient-to-br from-[#3B82F6] to-[#06B6D4] text-white shadow-md shadow-cyan-950/40' : 'rounded-bl-xs bg-[#111827] border border-slate-800 text-slate-100'}`;

    const nameEl = document.createElement('p');
    nameEl.className = `text-[11px] font-semibold ${isBuyer ? 'text-cyan-100' : 'text-cyan-400'}`;
    nameEl.textContent = isBuyer ? '@budi_gaming (Pembeli)' : '@digital_store (Penjual)';
    bubble.appendChild(nameEl);

    if (text) {
        const textEl = document.createElement('p');
        textEl.className = 'whitespace-pre-line break-words';
        textEl.textContent = String(text);
        bubble.appendChild(textEl);
    }

    if (imageUrl && String(imageUrl).startsWith('data:image/')) {
        const img = document.createElement('img');
        img.src = imageUrl;
        img.alt = 'Bukti lampiran';
        img.className = 'mt-1 max-h-52 rounded-xl border border-white/15 object-cover';
        bubble.appendChild(img);
    } else if (fileName) {
        const chip = document.createElement('span');
        chip.className = 'inline-flex mt-1 px-3 py-1.5 rounded-lg bg-black/30 border border-white/15 text-xs font-semibold';
        chip.textContent = `📎 ${String(fileName)}`;
        bubble.appendChild(chip);
    }

    const timeEl = document.createElement('span');
    timeEl.className = 'text-[10px] text-slate-400 mt-1 px-1';
    timeEl.textContent = nowTime();

    wrap.append(bubble, timeEl);
    appendToLog(wrap);
}

function appendToLog(el) {
    const log = document.getElementById('chat-log');
    log.appendChild(el);
    log.scrollTop = log.scrollHeight;
}

function handleChatFile(input) {
    const file = input.files?.[0];
    if (!file) return;
    const chip = document.getElementById('attach-chip');
    const thumb = document.getElementById('attach-thumb');
    document.getElementById('attach-name').textContent = file.name;
    chip.classList.remove('hidden');
    chip.classList.add('inline-flex');
    state.pendingFile = { name: file.name, url: null };
    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            state.pendingFile.url = e.target?.result || null;
            thumb.src = state.pendingFile.url;
            thumb.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    } else {
        thumb.classList.add('hidden');
    }
}

function clearAttachment() {
    const chip = document.getElementById('attach-chip');
    chip.classList.add('hidden');
    chip.classList.remove('inline-flex');
    document.getElementById('attach-thumb').classList.add('hidden');
    document.getElementById('chat-file').value = '';
    state.pendingFile = null;
}

function sendChatMessage(event) {
    event.preventDefault();
    const input = document.getElementById('chat-input');
    const text = input.value.trim();
    if (!text && !state.pendingFile) return;
    const sender = state.role === 'seller' ? 'seller' : 'buyer';
    appendBubble(sender, text, state.pendingFile?.url || null, state.pendingFile && !state.pendingFile.url ? state.pendingFile.name : null);
    input.value = '';
    clearAttachment();
}

function setRole(role) {
    state.role = role;
    document.querySelectorAll('.role-tab').forEach((tab) => {
        const active = tab.dataset.role === role;
        tab.className = `role-tab px-2 py-2 rounded-lg text-xs font-semibold transition ${active ? 'bg-gradient-to-r from-[#3B82F6] to-[#06B6D4] text-white shadow-[0_0_14px_-4px_rgba(6,182,212,0.7)]' : 'text-slate-400 hover:text-white'}`;
    });
    document.querySelectorAll('.role-panel').forEach((panel) => panel.classList.add('hidden'));
    document.getElementById(`panel-${role}`).classList.remove('hidden');
    document.getElementById('peer-name').textContent = role === 'seller' ? '@budi_gaming' : '@digital_store';

    if (role === 'unpaid') {
        state.completed = 1;
        state.active = 2;
        setFundCard('unpaid');
        startCountdown();
    } else {
        stopCountdown();
        if (!state.finished && !state.disputed) {
            state.completed = Math.max(state.completed, 2);
            state.active = state.completed + 1;
            setFundCard('held');
        }
    }
    renderStepper();
}

function startCountdown() {
    stopCountdown();
    state.seconds = 900;
    updateCountdown();
    state.timer = setInterval(() => {
        state.seconds = Math.max(0, state.seconds - 1);
        updateCountdown();
        if (state.seconds === 0) stopCountdown();
    }, 1000);
}

function stopCountdown() {
    if (state.timer) { clearInterval(state.timer); state.timer = null; }
}

function updateCountdown() {
    const m = String(Math.floor(state.seconds / 60)).padStart(2, '0');
    const s = String(state.seconds % 60).padStart(2, '0');
    document.getElementById('countdown').textContent = `${m}:${s}`;
}

function copyNominal(btn) {
    navigator.clipboard?.writeText('352500');
    const original = btn.textContent;
    btn.textContent = 'Tersalin!';
    setTimeout(() => { btn.textContent = original; }, 1500);
}

function simulatePaid() {
    stopCountdown();
    appendSystemMessage('Pembayaran sebesar Rp 352.500 via QRIS telah diverifikasi. Dana aman ditahan oleh REKBERLY. Penjual dipersilakan menyerahkan data akun.');
    setRole('buyer');
}

function markShipped() {
    const fileInput = document.getElementById('handover-file');
    const note = document.getElementById('handover-note').value.trim() || 'Data akun sudah saya kirim via chat ya kak, silakan dicek.';
    const file = fileInput.files?.[0];
    const finish = (imageUrl) => {
        appendBubble('seller', note, imageUrl, file && !imageUrl ? file.name : null);
        appendSystemMessage('Penjual telah menandai pesanan sudah dikirim beserta bukti serah terima. Pembeli dipersilakan mengecek akun lalu konfirmasi.', 'cyan');
        state.completed = 3;
        state.active = 4;
        renderStepper();
        fileInput.value = '';
        document.getElementById('handover-note').value = '';
        document.getElementById('btn-shipped').textContent = 'Pesanan Sudah Ditandai Dikirim ✓';
    };
    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => finish(e.target?.result || null);
        reader.readAsDataURL(file);
    } else {
        finish(null);
    }
}

function openModal(id) {
    const modal = document.getElementById(id);
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeModal(id) {
    const modal = document.getElementById(id);
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function confirmRelease() {
    closeModal('confirm-modal');
    if (state.finished || state.disputed) return;
    state.finished = true;
    state.completed = 4;
    state.active = 0;
    setFundCard('released');
    renderStepper();
    appendSystemMessage('Pembeli mengonfirmasi pesanan sesuai. Dana Rp 350.000 dicairkan ke penjual. Transaksi selesai — terima kasih telah menggunakan REKBERLY!');
    document.getElementById('btn-confirm').disabled = true;
    document.getElementById('btn-confirm').classList.add('opacity-60', 'cursor-not-allowed');
    document.getElementById('btn-dispute').disabled = true;
    document.getElementById('btn-dispute').classList.add('opacity-40', 'cursor-not-allowed');
}

function submitDispute() {
    closeModal('dispute-modal');
    if (state.finished || state.disputed) return;
    state.disputed = true;
    const reason = document.getElementById('dispute-reason').value;
    setFundCard('disputed');
    renderStepper();
    appendSystemMessage(`Pembeli mengajukan komplain: "${reason}". Dana dibekukan dan mediator REKBERLY akan meninjau bukti kedua pihak.`, 'rose');
}

setRole('buyer');
