@extends('layouts.public')

@section('title', 'FAQ — REKBERLY')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#00F0FF] mb-6">Pertanyaan yang Sering Diajukan (FAQ)</h1>
    <div class="space-y-4">
        @foreach([
            ['Bagaimana cara pembayaran di REKBERLY?', 'Pembeli melakukan pembayaran melalui QRIS Merchant resmi atau metode pembayaran aktif yang tersedia pada halaman pembayaran transaksi, lalu menunggu verifikasi sistem/Admin.'],
            ['Siapa saja yang bisa melihat transaksi saya?', 'Hanya penjual pembuat transaksi, pembeli yang ditunjuk melalui email/undangan, dan admin REKBERLY yang berwenang.'],
            ['Bagaimana jika barang yang diterima rusak atau tidak sesuai?', 'Anda dapat mengajukan sengketa selama status transaksi memenuhi syarat (PAID, PROCESSING, atau SHIPPED) dengan melampirkan bukti foto/PDF.'],
            ['Apakah penjual bisa mengubah status pembayaran sendiri?', 'Tidak. Status pembayaran hanya dapat berubah melalui verifikasi layanan pembayaran di backend.'],
        ] as [$q, $a])
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="font-bold text-slate-900">{{ $q }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $a }}</p>
            </div>
        @endforeach
    </div>
</div>
@endsection
