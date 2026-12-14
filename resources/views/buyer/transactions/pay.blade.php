@extends('layouts.app')

@section('title', "Pembayaran {$transaction->code} — REKBERLY")
@section('header', 'Pembayaran QRIS Merchant')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <x-transaction-sync-guard :transaction="$transaction" />

    <!-- Digital Receipt HUD Card -->
    <div class="hud-card animate-hud-boot overflow-hidden">
        <div class="bg-gradient-to-r from-[#08152E] via-[#0E244D] to-[#08152E] border-b border-cyan-500/25 px-6 py-5 text-[#F8FAFC] flex items-center justify-between">
            <div>
                <p class="font-mono text-xs text-[#00F0FF]">{{ $transaction->code }}</p>
                <h2 class="text-lg font-extrabold mt-0.5">{{ $transaction->title }}</h2>
                <p class="text-xs text-[#94A3B8] mt-0.5">Penjual: {{ $transaction->seller->name }}</p>
            </div>
            <div class="text-right">
                <p class="text-[11px] font-mono uppercase tracking-wider text-[#00F0FF]">Total Tagihan</p>
                <p class="text-xl font-extrabold tabular-nums text-[#F8FAFC]">{{ $transaction->formattedTotalAmount() }}</p>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            <div class="flex items-center justify-between gap-2 px-4 py-2.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs font-semibold text-emerald-300">
                <span>&#10003; Garansi 100% Uang Kembali jika Penjual wanprestasi</span>
                <span class="text-emerald-400 font-bold">Buyer Protection</span>
            </div>

            @php
                $buyerFeeShare = $transaction->buyerFeeShare();
                $sellerFeeShare = $transaction->sellerFeeShare();
                $isVerifyingManual = $latestManualPayment && $latestManualPayment->status->value === 'VERIFYING';
            @endphp
            <div class="p-4 rounded-2xl bg-slate-800/60 border border-slate-700/80 space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-400">Nominal Barang/Jasa</span>
                    <span class="font-semibold text-slate-100 tabular-nums">{{ $transaction->formattedAmount() }}</span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-slate-400">Penanggung Biaya Admin</span>
                    <span class="font-semibold text-cyan-300">{{ $transaction->feeBearerLabel() }}</span>
                </div>
                @if((float) $transaction->fee_amount > 0)
                    <div class="flex justify-between">
                        <span class="text-slate-400">Biaya Platform (Bagian Pembeli)</span>
                        <span class="font-semibold text-slate-100 tabular-nums">
                            {{ $buyerFeeShare > 0 ? 'Rp '.number_format($buyerFeeShare, 0, ',', '.') : 'Rp 0 (Ditanggung Penjual)' }}
                        </span>
                    </div>
                    @if($sellerFeeShare > 0)
                        <div class="flex justify-between text-xs">
                            <span class="text-slate-400">Biaya Platform Ditanggung Penjual</span>
                            <span class="text-slate-300 tabular-nums">Rp {{ number_format($sellerFeeShare, 0, ',', '.') }}</span>
                        </div>
                    @endif
                @endif
                <div class="flex items-center justify-between border-t border-slate-700/80 pt-2.5 text-base">
                    <span class="font-bold text-slate-100">Total Pembayaran</span>
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-blue-400 tabular-nums">{{ $transaction->formattedTotalAmount() }}</span>
                        <button type="button" onclick="copyNominal(this, '{{ (int) round((float) $transaction->total_amount) }}')" class="px-3 py-1 rounded-xl bg-blue-500/15 border border-blue-500/30 text-blue-300 text-xs font-bold hover:bg-blue-500/25 transition">
                            Salin Nominal
                        </button>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <p class="text-xs text-slate-400">Batas pembayaran: {{ $transaction->payment_deadline->format('d M Y H:i') }}</p>
                    <x-deadline-countdown :deadline="$transaction->payment_deadline" label="Sisa Waktu Bayar" />
                </div>
            </div>

            <!-- QRIS Merchant Resmi Admin -->
            <div class="border border-blue-500/30 bg-blue-500/10 rounded-2xl p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[11px] font-bold text-blue-400 uppercase tracking-wider">QRIS Merchant Resmi</p>
                        <h3 class="text-base font-extrabold text-slate-100 mt-0.5">{{ $qrisMerchantName }}</h3>
                    </div>
                    @if($latestManualPayment)
                        <x-status-badge :status="$latestManualPayment->status" />
                    @endif
                </div>

                @if($qrisImageUrl)
                    <div class="flex flex-col items-center">
                        <div class="qris-qr-frame relative p-3 rounded-xl bg-white border-2 border-dashed border-blue-400 shadow-md overflow-hidden">
                            <img src="{{ $qrisImageUrl }}" alt="QRIS {{ $qrisMerchantName }}" class="w-56 h-56 object-contain">
                            <div class="pointer-events-none absolute left-3 right-3 h-0.5 bg-gradient-to-r from-blue-500 via-emerald-400 to-blue-500 shadow-[0_0_8px_rgba(16,185,129,0.8)] animate-scan-line"></div>
                        </div>
                        <span class="text-[11px] text-slate-400 mt-2">Scan menggunakan Mobile Banking atau E-Wallet</span>
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-amber-500/15 border border-amber-500/30 text-xs text-amber-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p>Gambar QRIS Merchant belum diunggah oleh Admin. Hubungi Admin CS untuk bantuan pembayaran atau gunakan metode alternatif di bawah jika tersedia.</p>
                        <a href="{{ route('support.chat') }}" class="px-3.5 py-2 rounded-xl bg-amber-500 text-slate-950 font-extrabold text-xs hover:bg-amber-400 transition shrink-0 text-center">
                            Hubungi Admin CS
                        </a>
                    </div>
                @endif

                <p class="text-xs text-slate-300 leading-relaxed whitespace-pre-line bg-slate-900/80 rounded-xl p-3.5 border border-slate-700/80">{{ $qrisInstructions }}</p>

                @if($latestManualPayment && $latestManualPayment->status->value === 'VERIFYING')
                    <div class="p-4 rounded-xl bg-blue-500/15 border border-blue-500/30 text-sm text-blue-200 space-y-1">
                        <p class="font-bold">Bukti Pembayaran Sedang Diverifikasi Admin</p>
                        <p class="text-xs">Referensi: <span class="font-mono font-semibold">{{ $latestManualPayment->payment_reference }}</span> — Diunggah {{ $latestManualPayment->uploaded_at?->format('d M Y H:i') }}</p>
                        <a href="{{ route('admin.payments.proof', $latestManualPayment) }}" target="_blank" class="inline-block mt-1 text-xs font-semibold text-blue-300 hover:underline">
                            Lihat Bukti yang Diunggah
                        </a>
                    </div>
                @else
                    @if($latestManualPayment && $latestManualPayment->status->value === 'UNPAID' && $latestManualPayment->failure_reason)
                        <div class="p-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300">
                            <strong>Bukti Pembayaran Sebelumnya Ditolak:</strong> {{ $latestManualPayment->failure_reason }}. Silakan unggah ulang bukti transfer yang valid.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('buyer.transactions.pay.upload-proof', $transaction) }}" enctype="multipart/form-data" class="space-y-4 pt-2 border-t border-blue-500/20">
                        @csrf
                        <div>
                            <label for="proof" class="block text-xs font-bold text-slate-300 mb-1.5">Unggah Bukti Pembayaran QRIS (JPG, PNG, WEBP, PDF — maks 2MB)</label>
                            <label for="proof" class="flex flex-col items-center justify-center w-full border-2 border-dashed border-slate-700 rounded-2xl p-5 bg-slate-900/70 hover:border-blue-500 hover:bg-blue-500/10 cursor-pointer transition">
                                <svg class="w-8 h-8 text-blue-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                                <span id="proof-file-label" class="text-xs font-semibold text-slate-300">Klik atau seret file bukti transfer ke sini</span>
                                <input id="proof" name="proof" type="file" required accept=".jpg,.jpeg,.png,.webp,.pdf" onchange="previewProofFile(this)" class="sr-only">
                            </label>
                            <img id="proof-preview" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Pratinjau Bukti Transfer" onerror="this.classList.add('hidden')" class="hidden mt-3 max-h-48 mx-auto rounded-xl border border-slate-700 shadow-xs">
                        </div>
                        <div>
                            <label for="sender_notes" class="block text-xs font-bold text-slate-300 mb-1">Catatan Pengirim (Opsional)</label>
                            <input id="sender_notes" name="sender_notes" type="text" value="{{ old('sender_notes') }}" placeholder="Contoh: Transfer dari BCA Mobile a.n. Siti" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
                        </div>
                        <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-blue-600 text-white font-bold text-sm hover:bg-blue-700 shadow-sm shadow-blue-500/20 transition">
                            Kirim Bukti Pembayaran
                        </button>
                    </form>
                @endif
            </div>

            @if(! $isVerifyingManual && $gatewayName === 'midtrans')
                <div class="border-t border-slate-800 pt-5 space-y-3">
                    <p class="text-xs font-semibold text-slate-400 uppercase">Alternatif Otomatis (Midtrans Snap)</p>
                    @if($gatewayError)
                        <div class="p-4 rounded-xl bg-rose-500/15 border border-rose-500/30 text-sm text-rose-300">
                            {{ $gatewayError }}
                        </div>
                    @elseif($snapToken)
                        <button id="pay-button" type="button" class="w-full py-3 px-4 rounded-xl bg-slate-800 border border-slate-700 text-white font-semibold text-sm hover:bg-slate-700 transition">
                            Bayar Sekarang (QRIS / Virtual Account)
                        </button>
                        <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
                        <script>
                            document.getElementById('pay-button')?.addEventListener('click', function () {
                                if (typeof window.snap === 'undefined') {
                                    alert('Midtrans Snap JS belum termuat.');
                                    return;
                                }
                                window.snap.pay(@json($snapToken), {
                                    onSuccess: function () { window.location.href = @json(route('buyer.transactions.show', $transaction)); },
                                    onPending: function () { window.location.href = @json(route('buyer.transactions.show', $transaction)); },
                                    onError: function () { alert('Pembayaran gagal diproses oleh Midtrans.'); }
                                });
                            });
                        </script>
                    @endif
                </div>
            @elseif(! $isVerifyingManual && $simulationAllowed)
                <details class="border-t border-slate-800 pt-4">
                    <summary class="text-xs font-semibold text-slate-400 cursor-pointer hover:text-slate-200">Opsi Simulasi Sandbox (Mode Development)</summary>
                    <div class="mt-3 space-y-2">
                        <form method="POST" action="{{ route('buyer.transactions.pay.simulate', $transaction) }}">
                            @csrf
                            <input type="hidden" name="scenario" value="success">
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 text-white font-semibold text-xs hover:bg-emerald-700 transition">
                                Simulasi Pembayaran Berhasil (PAID)
                            </button>
                        </form>
                        <form method="POST" action="{{ route('buyer.transactions.pay.simulate', $transaction) }}">
                            @csrf
                            <input type="hidden" name="scenario" value="failed">
                            <button type="submit" class="w-full py-2 px-4 rounded-xl border border-rose-500/40 text-rose-300 font-semibold text-xs hover:bg-rose-500/15 transition">
                                Simulasi Pembayaran Gagal (FAILED)
                            </button>
                        </form>
                        <form method="POST" action="{{ route('buyer.transactions.pay.simulate', $transaction) }}">
                            @csrf
                            <input type="hidden" name="scenario" value="expired">
                            <button type="submit" class="w-full py-2 px-4 rounded-xl border border-slate-700 text-slate-300 font-semibold text-xs hover:bg-slate-800 transition">
                                Simulasi Pembayaran Kedaluwarsa (EXPIRED)
                            </button>
                        </form>
                    </div>
                </details>
            @endif
        </div>
    </div>
</div>

<script>
    function copyNominal(btn, amount) {
        navigator.clipboard?.writeText(amount);
        const original = btn.textContent;
        btn.textContent = 'Tersalin!';
        btn.classList.add('scale-105', 'bg-emerald-500/20', 'text-emerald-300');
        setTimeout(() => {
            btn.textContent = original;
            btn.classList.remove('scale-105', 'bg-emerald-500/20', 'text-emerald-300');
        }, 1800);
    }

    function previewProofFile(input) {
        const label = document.getElementById('proof-file-label');
        const preview = document.getElementById('proof-preview');
        const file = input.files?.[0];
        if (!file) return;

        if (label) {
            label.textContent = file.name;
        }

        const emptyImg = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

        if (preview && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target?.result || emptyImg;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        } else if (preview) {
            preview.src = emptyImg;
            preview.classList.add('hidden');
        }
    }
</script>
@endsection
