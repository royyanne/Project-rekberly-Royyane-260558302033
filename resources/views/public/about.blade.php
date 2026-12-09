@extends('layouts.public')

@section('title', 'Tentang REKBERLY')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="hud-card p-6 sm:p-10 space-y-6">
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-100">Tentang REKBERLY</h1>
        <p class="text-slate-300 leading-relaxed">
            <strong class="text-white">REKBERLY</strong> ("Transaksi Nyaman, Semua Jadi Aman.") adalah platform rekening bersama yang dirancang untuk membantu pembeli dan penjual melakukan transaksi daring secara terstruktur, transparan, dan terdokumentasi.
        </p>
        <div class="rounded-xl bg-blue-500/15 border border-cyan-500/30 p-4 text-sm text-cyan-100">
            <strong class="text-cyan-300">Transparansi &amp; Keamanan Dana:</strong> Setiap transaksi di REKBERLY dilengkapi pelacakan status terstruktur, verifikasi pembayaran oleh sistem/admin, bukti pengiriman, serta mekanisme penyelesaian sengketa dan refund yang terdokumentasi.
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
            <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                <h2 class="font-bold text-slate-100">Untuk Penjual</h2>
                <p class="text-sm text-slate-300 mt-1">Buat transaksi dengan detail lengkap, bagikan link aman ke pembeli, dan catat nomor resi pengiriman.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800">
                <h2 class="font-bold text-slate-100">Untuk Pembeli</h2>
                <p class="text-sm text-slate-300 mt-1">Tinjau ketentuan sebelum menyetujui, pantau status pengiriman, dan konfirmasi saat barang diterima.</p>
            </div>
        </div>
    </div>
</div>
@endsection
