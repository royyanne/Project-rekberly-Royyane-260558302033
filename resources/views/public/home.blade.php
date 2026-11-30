@extends('layouts.public')

@section('title', 'REKBERLY — Transaksi Nyaman, Semua Jadi Aman.')

@section('content')
<!-- Hero Section -->
<section class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-blue-900 to-blue-700 text-white py-16 sm:py-24">
    <div class="absolute inset-0 bg-[radial-gradient(#ffffff1a_1px,transparent_1px)] [background-size:20px_20px] pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-blue-100 text-xs font-semibold tracking-wide mb-6">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Rekening Bersama Terverifikasi & Terdokumentasi</span>
                </div>
                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                    Transaksi Nyaman,<br>
                    <span class="text-blue-200">Semua Jadi Aman.</span>
                </h1>
                <p class="mt-5 text-base sm:text-lg text-blue-100/90 leading-relaxed max-w-xl">
                    REKBERLY melindungi pembeli dan penjual dengan alur rekening bersama yang transparan—dari undangan transaksi, pembayaran QRIS terverifikasi, pengiriman, hingga pencairan dana.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="px-6 py-3.5 rounded-xl bg-white text-blue-700 font-bold text-sm hover:bg-blue-50 shadow-sm transition">
                        Daftar Gratis Sekarang
                    </a>
                    <a href="{{ route('login') }}" class="px-6 py-3.5 rounded-xl bg-white/10 border border-white/25 text-white font-semibold text-sm hover:bg-white/20 transition">
                        Masuk ke Akun
                    </a>
                </div>
                <div class="mt-8 flex flex-wrap items-center gap-6 text-xs text-blue-100/85">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Dana Ditahan Aman</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Verifikasi Pembayaran Admin</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Resolusi Sengketa Adil</span>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 relative">
                <div class="absolute -inset-4 bg-blue-500/30 rounded-3xl blur-3xl pointer-events-none"></div>

                <div class="relative bg-white text-slate-800 rounded-2xl border border-slate-200/80 shadow-2xl p-6 sm:p-8 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Alur Escrow REKBERLY</p>
                            <h2 class="text-lg font-bold text-slate-900 mt-0.5">4 Langkah Transaksi Aman</h2>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            Terproteksi
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 hover:-translate-y-0.5 hover:border-blue-300 transition space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-extrabold bg-blue-100 text-blue-700">01</span>
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <p class="font-bold text-slate-900">Buat Transaksi</p>
                            <p class="text-xs text-slate-600 leading-relaxed">Penjual membuat transaksi dan membagikan link token aman ke Pembeli.</p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 hover:-translate-y-0.5 hover:border-blue-300 transition space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-extrabold bg-indigo-100 text-indigo-700">02</span>
                                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            </div>
                            <p class="font-bold text-slate-900">Bayar QRIS</p>
                            <p class="text-xs text-slate-600 leading-relaxed">Pembeli menyetujui ketentuan dan membayar via QRIS Merchant terverifikasi.</p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 hover:-translate-y-0.5 hover:border-blue-300 transition space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-extrabold bg-cyan-100 text-cyan-700">03</span>
                                <svg class="w-5 h-5 text-cyan-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                            </div>
                            <p class="font-bold text-slate-900">Barang Dikirim</p>
                            <p class="text-xs text-slate-600 leading-relaxed">Dana ditahan aman; Penjual mengirim barang dan mencatat nomor resi.</p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 hover:-translate-y-0.5 hover:border-blue-300 transition space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-xs font-extrabold bg-emerald-100 text-emerald-700">04</span>
                                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <p class="font-bold text-slate-900">Dana Cair</p>
                            <p class="text-xs text-slate-600 leading-relaxed">Pembeli konfirmasi barang diterima, dana siap dicairkan ke Penjual.</p>
                        </div>
                    </div>

                    <div class="pt-1">
                        <div class="inline-flex items-center gap-2 w-full justify-center px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span>
                            <span class="tabular-nums">Status: Dana Rp 250.000 Ditahan Aman • Terverifikasi QRIS</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Kategori Penggunaan Populer -->
<section class="py-10 bg-white border-b border-slate-200/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-4">
        <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Cocok untuk Berbagai Transaksi</p>
        <div class="flex flex-wrap items-center justify-center gap-2.5 text-xs font-semibold">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                Jual Beli Akun Game
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Jasa Digital / Desain
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-cyan-50 text-cyan-700 border border-cyan-200">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                Barang Elektronik
            </span>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                Tiket / Voucher
            </span>
        </div>
    </div>
</section>

<!-- Kalkulator Simulasi Biaya Rekber Interaktif -->
<section class="py-16 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-5 space-y-3">
            <span class="text-xs font-bold uppercase tracking-widest text-blue-600">Transparansi Biaya</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Kalkulator Biaya Admin Rekber</h2>
            <p class="text-sm text-slate-600 leading-relaxed">
                Hitung estimasi total pembayaran Pembeli dan dana bersih yang diterima Penjual secara real-time sebelum membuat transaksi.
            </p>
            <p class="text-xs text-slate-500">Simulasi menggunakan tarif estimasi 1% (minimal Rp 2.500).</p>
        </div>

        <div class="lg:col-span-7 bg-slate-50 rounded-2xl border border-slate-200/80 p-5 sm:p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="calc-amount" class="block text-xs font-bold text-slate-700 mb-1.5">Nominal Transaksi (Rp)</label>
                    <input id="calc-amount" type="number" min="1000" step="1000" value="100000" oninput="calculateRekberFee()" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-bold tabular-nums focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                </div>
                <div>
                    <label for="calc-payer" class="block text-xs font-bold text-slate-700 mb-1.5">Penanggung Biaya Admin</label>
                    <select id="calc-payer" onchange="calculateRekberFee()" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                        <option value="buyer">Pembeli</option>
                        <option value="seller">Penjual</option>
                        <option value="split">Bagi Dua (50/50)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-200">
                <div class="bg-white rounded-xl border border-slate-200/80 p-3.5">
                    <p class="text-[11px] font-semibold text-slate-500">Estimasi Biaya Admin</p>
                    <p id="calc-fee-output" class="text-base font-extrabold text-slate-900 mt-1 tabular-nums">Rp 2.500</p>
                </div>
                <div class="bg-white rounded-xl border border-blue-200 p-3.5">
                    <p class="text-[11px] font-semibold text-blue-600">Total Bayar Pembeli</p>
                    <p id="calc-buyer-output" class="text-base font-extrabold text-blue-700 mt-1 tabular-nums">Rp 102.500</p>
                </div>
                <div class="bg-white rounded-xl border border-emerald-200 p-3.5">
                    <p class="text-[11px] font-semibold text-emerald-600">Diterima Penjual</p>
                    <p id="calc-seller-output" class="text-base font-extrabold text-emerald-700 mt-1 tabular-nums">Rp 100.000</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Keunggulan REKBERLY -->
<section class="py-12 sm:py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs font-bold uppercase tracking-widest text-blue-600">Keamanan & Kepercayaan</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-2">Mengapa Memilih REKBERLY?</h2>
        <p class="mt-2 text-slate-600 text-sm sm:text-base">Setiap langkah transaksi diawasi dengan validasi backend, riwayat status, dan perlindungan hak akses.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-extrabold mb-4">01</div>
            <h3 class="text-lg font-bold text-slate-900">Terstruktur & Terdokumentasi</h3>
            <p class="mt-2 text-sm text-slate-600 leading-relaxed">Setiap perubahan status dicatat lengkap dengan waktu, aktor, dan alasan pada riwayat status.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-extrabold mb-4">02</div>
            <h3 class="text-lg font-bold text-slate-900">Keamanan Berlapis</h3>
            <p class="mt-2 text-sm text-slate-600 leading-relaxed">Link undangan menggunakan token acak 64-karakter dan hak akses diperiksa ketat di backend.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-extrabold mb-4">03</div>
            <h3 class="text-lg font-bold text-slate-900">Penyelesaian Sengketa Adil</h3>
            <p class="mt-2 text-sm text-slate-600 leading-relaxed">Penjual dan pembeli dapat melampirkan bukti pendukung privat dan berdiskusi bersama admin.</p>
        </div>
    </div>
</section>

<!-- Banner CTA Penutup -->
<section class="py-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="rounded-3xl bg-gradient-to-r from-slate-900 via-blue-900 to-indigo-900 text-white p-8 sm:p-12 flex flex-col lg:flex-row items-center justify-between gap-6 shadow-xl">
        <div class="max-w-xl text-center lg:text-left">
            <h2 class="text-2xl sm:text-3xl font-extrabold">Siap Bertransaksi Lebih Aman?</h2>
            <p class="text-sm sm:text-base text-blue-100 mt-2">Buat akun REKBERLY sekarang dalam hitungan menit dan lindungi setiap transaksi jual beli Anda.</p>
        </div>
        <div class="flex flex-wrap gap-3 shrink-0">
            <a href="{{ route('register') }}" class="px-6 py-3.5 rounded-xl bg-white text-blue-700 font-bold text-sm hover:bg-blue-50 transition">
                Buat Akun Gratis
            </a>
            <a href="{{ route('how-it-works') }}" class="px-6 py-3.5 rounded-xl bg-white/10 border border-white/25 text-white font-semibold text-sm hover:bg-white/20 transition">
                Pelajari Cara Kerja
            </a>
        </div>
    </div>
</section>

<script>
    function formatRupiah(value) {
        return 'Rp ' + Math.round(value).toLocaleString('id-ID');
    }

    function calculateRekberFee() {
        const amountInput = document.getElementById('calc-amount');
        const payerSelect = document.getElementById('calc-payer');
        if (!amountInput || !payerSelect) return;

        const amount = Math.max(0, Number(amountInput.value) || 0);
        const fee = amount > 0 ? Math.max(2500, Math.round(amount * 0.01)) : 0;
        const payer = payerSelect.value;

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

        document.getElementById('calc-fee-output').textContent = formatRupiah(fee);
        document.getElementById('calc-buyer-output').textContent = formatRupiah(buyerTotal);
        document.getElementById('calc-seller-output').textContent = formatRupiah(sellerNet);
    }

    calculateRekberFee();
</script>
@endsection
