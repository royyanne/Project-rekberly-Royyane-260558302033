@extends('layouts.public')

@section('title', 'Cara Kerja — REKBERLY')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#00F0FF] mb-6">Cara Kerja REKBERLY</h1>
    <div class="space-y-4">
        @foreach([
            ['1. Penjual Membuat Transaksi', 'Penjual mengisi nama barang/jasa, deskripsi, harga, identitas pembeli, serta batas waktu persetujuan dan pembayaran.'],
            ['2. Pembeli Membuka Link Undangan', 'Pembeli meninjau detail transaksi melalui link token acak dan memilih Setujui atau Tolak.'],
            ['3. Pembayaran Terverifikasi', 'Setelah disetujui, pembeli melakukan pembayaran sesuai instruksi di halaman transaksi. Status PAID diberikan setelah pembayaran terverifikasi.'],
            ['4. Penjual Mengirim Pesanan', 'Penjual memproses pesanan dan memasukkan nama kurir serta nomor resi pengiriman.'],
            ['5. Pembeli Mengonfirmasi Penerimaan', 'Setelah barang diterima sesuai deskripsi, pembeli menekan tombol Konfirmasi Barang Diterima sehingga transaksi selesai.'],
            ['6. Resolusi Sengketa', 'Jika terjadi kendala, pembeli atau penjual dapat membuka sengketa dengan bukti pendukung untuk ditinjau Admin.'],
        ] as [$title, $desc])
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="text-lg font-bold text-blue-700">{{ $title }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $desc }}</p>
            </div>
        @endforeach
    </div>
</div>
@endsection
