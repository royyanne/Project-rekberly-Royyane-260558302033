<section id="faq" class="py-12 sm:py-16 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-10">
        <span class="text-xs font-bold uppercase tracking-widest text-[#06B6D4]">Pertanyaan Umum</span>
        <h2 class="font-jakarta text-2xl sm:text-3xl font-extrabold text-white mt-2">Sering Ditanyakan (FAQ)</h2>
    </div>

    <div class="space-y-3">
        @foreach([
            ['Bagaimana cara kerja sistem penahanan dana di REKBERLY?', 'Saat pembeli membayar via QRIS atau metode pembayaran resmi, dana tidak langsung diteruskan ke penjual melainkan ditahan aman oleh sistem escrow REKBERLY. Dana baru dilepas setelah pembeli mengonfirmasi barang, akun, atau jasa diterima sesuai kesepakatan.'],
            ['Berapa lama proses pencairan dana ke rekening atau e-wallet penjual?', 'Begitu pembeli menekan tombol Konfirmasi Penerimaan (atau batas konfirmasi otomatis berakhir tanpa sengketa), antrean pencairan langsung dibuat dan diproses cepat oleh tim REKBERLY ke rekening bank atau e-wallet tujuan penjual.'],
            ['Bagaimana jika akun game atau barang yang dikirim tidak sesuai deskripsi?', 'Pembeli dapat langsung membuka pengajuan sengketa/refund dari halaman detail transaksi dengan melampirkan bukti screenshot, video unboxing, atau dokumen PDF. Dana tetap ditahan sampai mediator admin meninjau bukti dan memberi keputusan adil.'],
            ['Metode pembayaran apa saja yang didukung?', 'REKBERLY mendukung pembayaran instan melalui QRIS Merchant resmi yang kompatibel dengan seluruh aplikasi mobile banking (BCA, Mandiri, BRI, BNI, dll.) serta e-wallet populer (GoPay, OVO, DANA, ShopeePay).'],
            ['Apakah ada batas minimal dan maksimal transaksi?', 'Transaksi dapat dimulai dari nominal minimal Rp 1.000 hingga batas maksimal Rp 1.000.000.000 per ruang transaksi dengan struktur biaya admin yang transparan.'],
        ] as $index => [$q, $a])
            <div class="hud-card animate-hud-boot overflow-hidden hover:-translate-y-1">
                <button type="button" onclick="toggleFaqItem({{ $index }})" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}" id="faq-btn-{{ $index }}"
                        class="w-full px-6 py-4 text-left flex items-center justify-between gap-4">
                    <span class="font-jakarta text-sm sm:text-base font-bold text-white">{{ $q }}</span>
                    <svg id="faq-icon-{{ $index }}" class="w-4 h-4 text-[#06B6D4] shrink-0 transition-transform duration-300 {{ $index === 0 ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                    </svg>
                </button>
                <div id="faq-body-{{ $index }}" class="{{ $index === 0 ? '' : 'hidden' }} px-6 pb-5 text-sm text-slate-400 leading-relaxed border-t border-slate-800/60 pt-3">
                    {{ $a }}
                </div>
            </div>
        @endforeach
    </div>
</section>
