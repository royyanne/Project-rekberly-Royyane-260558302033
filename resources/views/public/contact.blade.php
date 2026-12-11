@extends('layouts.public')

@section('title', 'Kontak — REKBERLY')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="hud-card p-6 sm:p-10 space-y-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-100">Hubungi REKBERLY</h1>
            <p class="text-sm text-slate-300 mt-2">Jika Anda membutuhkan bantuan terkait transaksi, verifikasi pembayaran, atau sengketa, silakan hubungi tim dukungan resmi kami melalui kanal berikut:</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1 text-sm">
            <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                <p class="font-semibold text-slate-100">Live Chat Dukungan</p>
                <p class="text-slate-300 mt-1">Tersedia langsung di dalam akun Anda untuk penanganan transaksi terverifikasi.</p>
                <div class="mt-3">
                    @auth
                        <a href="{{ route('support.chat') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-[#00F0FF]/15 border border-[#00F0FF]/40 text-[#00F0FF] text-xs font-bold hover:bg-[#00F0FF]/25 transition">
                            Buka Live Chat CS
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-3.5 py-2 rounded-lg bg-[#00F0FF]/15 border border-[#00F0FF]/40 text-[#00F0FF] text-xs font-bold hover:bg-[#00F0FF]/25 transition">
                            Masuk untuk Chat CS
                        </a>
                    @endauth
                </div>
            </div>

            <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                <p class="font-semibold text-slate-100">Jam Operasional</p>
                <p class="text-slate-300 mt-1">{{ $supportContacts['hours'] }}</p>
            </div>

            @if(! empty($supportContacts['email']))
                <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                    <p class="font-semibold text-slate-100">Email Resmi</p>
                    <a href="mailto:{{ $supportContacts['email'] }}" class="inline-block text-cyan-300 hover:text-cyan-200 hover:underline mt-1 break-all">
                        {{ $supportContacts['email'] }}
                    </a>
                </div>
            @endif

            @if(! empty($supportContacts['whatsapp_url']))
                <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                    <p class="font-semibold text-slate-100">WhatsApp Resmi</p>
                    <a href="{{ $supportContacts['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-block text-emerald-300 hover:text-emerald-200 hover:underline mt-1">
                        {{ $supportContacts['whatsapp_display'] }}
                    </a>
                </div>
            @endif

            @if(! empty($supportContacts['telegram_url']))
                <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                    <p class="font-semibold text-slate-100">Telegram Resmi</p>
                    <a href="{{ $supportContacts['telegram_url'] }}" target="_blank" rel="noopener noreferrer" class="inline-block text-cyan-300 hover:text-cyan-200 hover:underline mt-1">
                        {{ $supportContacts['telegram_handle'] }}
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
