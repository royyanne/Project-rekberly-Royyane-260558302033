<section id="testimoni" class="py-12 sm:py-20 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-2xl mx-auto mb-10">
        <span class="text-xs font-bold uppercase tracking-widest text-[#06B6D4]">Kepercayaan Komunitas</span>
        <h2 class="font-jakarta text-2xl sm:text-3xl font-extrabold text-white mt-2">Dipercaya Ribuan Gamer &amp; Kreator Digital</h2>
    </div>

    <!-- Bar Statistik Singkat -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-10">
        <div class="hud-card hud-scanline-card animate-hud-boot p-5 text-center hover:-translate-y-1">
            <p class="font-jakarta text-2xl sm:text-3xl font-extrabold text-[#00F0FF] tabular-nums" data-hud-counter>10.000+</p>
            <p class="text-xs font-semibold text-[#94A3B8] mt-1">Transaksi Sukses</p>
        </div>
        <div class="hud-card hud-card-emerald hud-scanline-card animate-hud-boot p-5 text-center hover:-translate-y-1">
            <p class="font-jakarta text-2xl sm:text-3xl font-extrabold text-[#10B981]">Rp 2,5 Miliar+</p>
            <p class="text-xs font-semibold text-[#94A3B8] mt-1">Dana Diamankan</p>
        </div>
        <div class="hud-card hud-scanline-card animate-hud-boot p-5 text-center hover:-translate-y-1">
            <p class="font-jakarta text-2xl sm:text-3xl font-extrabold text-[#F59E0B]">4.9/5</p>
            <p class="text-xs font-semibold text-[#94A3B8] mt-1">Rating Pengguna</p>
        </div>
    </div>

    <!-- Grid 3 Kartu Testimoni -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach([
            ['@kevinn_val', 'Akun Valorant', 'Beli akun Valorant Immortal skin lengkap jadi tenang banget. Pembayaran QRIS langsung kebaca, data akun dicek aman baru dana dilepas ke penjual.'],
            ['@nadia.uiux', 'Jasa Desain UI', 'Klien dari luar kota langsung percaya pakai REKBERLY buat proyek desain aplikasi. Progress rapi, begitu file Figma diterima dana cepat cair ke rekening.'],
            ['@dimas_gadget', 'iPhone Second', 'Transaksi iPhone 15 Pro bekas mulus lancar tanpa drama. Resi pengiriman tercatat jelas dan ada garansi penahanan dana sebelum barang saya cek fisik.'],
        ] as [$handle, $category, $quote])
            <div class="hud-card animate-hud-boot p-6 flex flex-col justify-between gap-4 hover:-translate-y-1">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div role="img" class="flex items-center gap-1 text-amber-400" aria-label="Rating 5 dari 5 bintang">
                            @for($i = 0; $i < 5; $i++)
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            @endfor
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-cyan-500/10 border border-cyan-500/25 text-[11px] font-semibold text-cyan-300">
                            {{ $category }}
                        </span>
                    </div>
                    <p class="text-sm text-slate-300 leading-relaxed">"{{ $quote }}"</p>
                </div>

                <div class="pt-3 border-t border-slate-800/80 flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold text-white">{{ $handle }}</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[10px] font-bold text-[#10B981]">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        Transaksi Terverifikasi
                    </span>
                </div>
            </div>
        @endforeach
    </div>
</section>
