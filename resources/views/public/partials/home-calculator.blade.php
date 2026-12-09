<section id="kalkulator" class="py-12 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="hud-card animate-hud-boot overflow-hidden p-6 sm:p-10 hover:-translate-y-1">
        <div class="pointer-events-none absolute -right-24 -top-24 w-72 h-72 rounded-full bg-[#06B6D4]/10 blur-3xl" aria-hidden="true"></div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start relative">
            <!-- Kiri: Info & Skema Tarif -->
            <div class="lg:col-span-5 space-y-4">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-300 text-xs font-semibold">
                    Transparansi Biaya
                </span>
                <h2 class="font-jakarta text-2xl sm:text-3xl font-extrabold text-white">
                    Kalkulator Biaya Admin Rekber
                </h2>
                <p class="text-sm text-slate-400 leading-relaxed">
                    Hitung biaya admin REKBERLY, total pembayaran pembeli, serta dana bersih yang diterima penjual secara real-time.
                </p>

                @php
                    $activeFeePercentage = max(0.0, (float) ($feePercentage ?? config('rekberly.default_fee_percentage', 0)));
                    $defaultCalcAmount = 250000;
                    $defaultCalcFee = $activeFeePercentage > 0 ? round($defaultCalcAmount * ($activeFeePercentage / 100)) : 0;
                    $defaultCalcBuyerTotal = $defaultCalcAmount + $defaultCalcFee;
                @endphp
                <div class="bg-[#090D16]/75 border border-slate-800/90 rounded-2xl p-4 space-y-2 text-xs">
                    <p class="font-bold text-slate-200 mb-1">Skema Tarif Biaya Admin Aktif:</p>
                    <div class="flex justify-between text-slate-400">
                        <span>Tarif Biaya Platform</span>
                        <span class="font-semibold text-cyan-300">
                            {{ $activeFeePercentage > 0 ? rtrim(rtrim(number_format($activeFeePercentage, 2, '.', ''), '0'), '.').'% dari nominal transaksi' : 'Gratis (0%)' }}
                        </span>
                    </div>
                    <div class="flex justify-between text-slate-400">
                        <span>Opsi Penanggung Biaya</span>
                        <span class="font-semibold text-slate-200">Pembeli / Penjual / Bagi Dua (50:50)</span>
                    </div>
                    <p class="text-[11px] text-slate-400 pt-1 border-t border-slate-800/80">
                        Tarif ini disinkronkan langsung dengan pengaturan platform REKBERLY yang berlaku saat pembuatan transaksi.
                    </p>
                </div>
            </div>

            <!-- Kanan: Form Kalkulator & Output -->
            <div class="lg:col-span-7 bg-[#090D16]/80 border border-slate-800/90 rounded-2xl p-5 sm:p-6 space-y-5">
                <!-- Input Nominal Format Rupiah Otomatis -->
                <div>
                    <label for="calc-amount-display" class="block text-xs font-semibold text-slate-300 mb-2">Nominal Transaksi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-sm font-bold text-cyan-400 pointer-events-none">Rp</span>
                        <input id="calc-amount-display" type="text" inputmode="numeric" value="250.000"
                               oninput="handleAmountInput(this)"
                               placeholder="250.000"
                               class="w-full rounded-xl border border-slate-700 bg-[#111827] text-white pl-11 pr-4 py-3 text-base font-extrabold tabular-nums focus:border-[#06B6D4] focus:ring-2 focus:ring-[#06B6D4]/20 outline-none transition">
                    </div>

                    <!-- Tombol Cepat -->
                    <div class="flex flex-wrap gap-2 mt-3">
                        @foreach([
                            [50000, 'Rp 50.000'],
                            [250000, 'Rp 250.000'],
                            [1000000, 'Rp 1.000.000'],
                            [5000000, 'Rp 5.000.000'],
                        ] as [$presetVal, $presetLabel])
                            <button type="button"
                                    data-preset="{{ $presetVal }}"
                                    onclick="setCalcAmount({{ $presetVal }})"
                                    class="calc-preset-btn min-h-[36px] min-w-[44px] px-3.5 py-2 rounded-xl border border-slate-700/80 bg-[#111827] text-xs font-semibold text-slate-300 hover:border-cyan-500/50 hover:text-white transition-all">
                                {{ $presetLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Pilihan Penanggung Biaya Admin (Radio/Toggle) -->
                <div>
                    <p class="text-xs font-semibold text-slate-300 mb-2">Penanggung Biaya Admin</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        @foreach([
                            ['buyer', 'Ditanggung Pembeli'],
                            ['seller', 'Ditanggung Penjual'],
                            ['split', 'Bagi Dua (50:50)'],
                        ] as [$payerValue, $payerLabel])
                            <label class="cursor-pointer">
                                <input type="radio" name="calc_payer" value="{{ $payerValue }}" {{ $payerValue === 'buyer' ? 'checked' : '' }}
                                       onchange="calculateRekberFee()" class="peer sr-only">
                                <span class="min-h-[40px] flex items-center justify-center text-center px-3 py-2.5 rounded-xl border border-slate-700/80 bg-[#111827] text-xs font-semibold text-slate-300 peer-checked:border-[#06B6D4] peer-checked:bg-cyan-500/15 peer-checked:text-cyan-300 hover:border-slate-600 transition-all">
                                    {{ $payerLabel }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Hasil Rincian Real-time -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-800/80">
                    <div class="bg-[#111827]/90 rounded-xl border border-slate-800 p-4 hover:-translate-y-1 transition-all duration-300">
                        <p class="text-[11px] font-semibold text-slate-400">Nominal Transaksi</p>
                        <p id="calc-nominal-output" class="font-jakarta text-lg font-extrabold text-white mt-1 tabular-nums">Rp 250.000</p>
                    </div>
                    <div class="bg-[#111827]/90 rounded-xl border border-slate-800 p-4 hover:-translate-y-1 transition-all duration-300">
                        <p class="text-[11px] font-semibold text-slate-400">Biaya Admin</p>
                        <p id="calc-fee-output" class="font-jakarta text-lg font-extrabold text-amber-300 mt-1 tabular-nums">Rp {{ number_format($defaultCalcFee, 0, ',', '.') }}</p>
                    </div>
                    <div class="bg-[#111827]/90 rounded-xl border border-[#3B82F6]/35 p-4 hover:-translate-y-1 transition-all duration-300">
                        <p class="text-[11px] font-semibold text-[#06B6D4]">Total Bayar Pembeli</p>
                        <p id="calc-buyer-output" class="font-jakarta text-lg font-extrabold text-[#06B6D4] mt-1 tabular-nums">Rp {{ number_format($defaultCalcBuyerTotal, 0, ',', '.') }}</p>
                    </div>
                    <div class="bg-[#111827]/90 rounded-xl border border-[#10B981]/35 p-4 hover:-translate-y-1 transition-all duration-300">
                        <p class="text-[11px] font-semibold text-[#10B981]">Dana Bersih Diterima Penjual</p>
                        <p id="calc-seller-output" class="font-jakarta text-lg font-extrabold text-[#10B981] mt-1 tabular-nums">Rp 250.000</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
