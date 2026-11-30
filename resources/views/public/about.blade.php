@extends('layouts.public')

@section('title', 'Tentang REKBERLY')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-10 space-y-6">
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Tentang REKBERLY</h1>
        <p class="text-slate-600 leading-relaxed">
            <strong>REKBERLY</strong> ("Transaksi Nyaman, Semua Jadi Aman.") adalah platform rekening bersama yang dirancang untuk membantu pembeli dan penjual melakukan transaksi daring secara terstruktur, transparan, dan terdokumentasi.
        </p>
        <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900">
            <strong>Catatan Versi 1.0:</strong> Saat ini REKBERLY berjalan dalam <em>mode development dan simulasi pembayaran</em>. Belum ada penerimaan uang sungguhan, QRIS nyata, ataupun pencairan dana otomatis yang diaktifkan sebelum persetujuan resmi penyedia pembayaran berlisensi.
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <h3 class="font-bold text-slate-900">Untuk Penjual</h3>
                <p class="text-sm text-slate-600 mt-1">Buat transaksi dengan detail lengkap, bagikan link aman ke pembeli, dan catat nomor resi pengiriman.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                <h3 class="font-bold text-slate-900">Untuk Pembeli</h3>
                <p class="text-sm text-slate-600 mt-1">Tinjau ketentuan sebelum menyetujui, pantau status pengiriman, dan konfirmasi saat barang diterima.</p>
            </div>
        </div>
    </div>
</div>
@endsection
