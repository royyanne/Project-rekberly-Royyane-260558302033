@extends('layouts.public')

@section('title', 'Kontak — REKBERLY')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="hud-card p-6 sm:p-10 space-y-4">
        <h1 class="text-2xl font-bold text-slate-100">Hubungi REKBERLY</h1>
        <p class="text-sm text-slate-300">Jika Anda membutuhkan bantuan terkait transaksi atau akun, silakan hubungi tim dukungan kami melalui kanal resmi berikut:</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 text-sm">
            <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                <p class="font-semibold text-slate-100">Email Dukungan</p>
                <p class="text-cyan-300 mt-1">support@rekberly.local</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                <p class="font-semibold text-slate-100">Jam Operasional</p>
                <p class="text-slate-300 mt-1">Senin - Jumat, 09.00 - 17.00 WIB</p>
            </div>
        </div>
    </div>
</div>
@endsection
