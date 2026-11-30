@if(session('success'))
    <div id="rekberly-toast" role="status" class="fixed top-20 right-5 z-50 max-w-sm w-[calc(100%-2.5rem)] bg-slate-900 border border-emerald-500/40 rounded-2xl shadow-2xl shadow-black/40 overflow-hidden translate-x-full opacity-0 transition-all duration-300 ease-out">
        <div class="p-4 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div class="flex-1 text-sm font-medium text-slate-100 pt-0.5">
                {{ session('success') }}
            </div>
            <button type="button" onclick="dismissRekberlyToast()" class="text-slate-400 hover:text-slate-200 text-lg leading-none px-1 active:scale-95 transition" aria-label="Tutup">
                &times;
            </button>
        </div>
        <div class="h-1 bg-slate-800 w-full">
            <div class="h-full bg-emerald-500 animate-toast-progress"></div>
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

@if($errors->any())
    <div class="mb-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 px-4 py-3.5 text-sm text-rose-200 animate-fade-in-up">
        <p class="font-semibold mb-1 text-rose-100">Terdapat kesalahan:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
