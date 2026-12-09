@if(session('success'))
    <div id="rekberly-toast" role="status" class="fixed top-20 right-5 z-50 max-w-sm w-[calc(100%-2.5rem)] hud-card hud-card-emerald hud-modal-panel overflow-hidden translate-x-full opacity-0 transition-all duration-300 ease-out">
        <div class="p-4 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-[#10B981]/20 border border-[#10B981]/40 text-[#10B981] flex items-center justify-center shrink-0 shadow-[0_0_12px_rgba(16,185,129,0.4)]">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div class="flex-1 text-sm font-medium text-[#F8FAFC] pt-0.5">
                <p class="text-[10px] font-mono uppercase tracking-widest text-[#10B981] mb-0.5">System OK</p>
                {{ session('success') }}
            </div>
            <button type="button" onclick="dismissRekberlyToast()" class="min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-[#94A3B8] hover:text-[#00F0FF] text-lg leading-none active:scale-95 transition" aria-label="Tutup">
                &times;
            </button>
        </div>
        <div class="h-1 bg-[#080E1A] w-full">
            <div class="h-full bg-gradient-to-r from-[#10B981] to-[#00F0FF] animate-toast-progress"></div>
        </div>
    </div>

    <script>
        requestAnimationFrame(() => {
            const toast = document.getElementById('rekberly-toast');
            if (toast) {
                toast.classList.remove('translate-x-full', 'opacity-0');
                toast.classList.add('translate-x-0', 'opacity-100');
            }
        });

        function dismissRekberlyToast() {
            const toast = document.getElementById('rekberly-toast');
            if (!toast) return;
            toast.classList.remove('translate-x-0', 'opacity-100');
            toast.classList.add('translate-x-full', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }

        setTimeout(dismissRekberlyToast, 4000);
    </script>
@endif

@if(session('warning'))
    <div class="mb-4 hud-card hud-card-amber hud-modal-panel px-4 py-3.5 text-sm text-amber-200">
        <p class="font-bold mb-0.5 text-amber-300 font-mono uppercase tracking-wider text-xs">[ Peringatan ]</p>
        <p class="text-xs sm:text-sm">{{ session('warning') }}</p>
    </div>
@endif

@if(session('error'))
    <div class="mb-4 hud-card hud-card-rose hud-modal-panel px-4 py-3.5 text-sm text-rose-200">
        <p class="font-bold mb-0.5 text-[#F43F5E] font-mono uppercase tracking-wider text-xs">[ Gagal ]</p>
        <p class="text-xs sm:text-sm">{{ session('error') }}</p>
    </div>
@endif

@if($errors->any())
    <div class="mb-4 hud-card hud-card-rose hud-modal-panel px-4 py-3.5 text-sm text-rose-200">
        <p class="font-bold mb-1 text-[#F43F5E] font-mono uppercase tracking-wider text-xs">[ Alert ] Terdapat kesalahan:</p>
        <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
