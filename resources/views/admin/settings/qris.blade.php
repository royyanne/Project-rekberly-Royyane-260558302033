@extends('layouts.app')

@section('title', 'Pengaturan QRIS Merchant — REKBERLY')
@section('header', 'Pengaturan QRIS Merchant')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="hud-card p-6 sm:p-8 space-y-6">
        <div>
            <h2 class="text-lg font-bold text-slate-100">QRIS Merchant Resmi Admin</h2>
            <p class="text-sm text-slate-400 mt-1">Gambar QRIS, nama merchant, dan instruksi ini akan ditampilkan kepada Pembeli pada halaman pembayaran.</p>
        </div>

        @if($imageUrl)
            <div class="p-4 rounded-xl bg-slate-950/75 border border-slate-800 flex flex-col sm:flex-row items-center gap-4">
                <img src="{{ $imageUrl }}" alt="QRIS Merchant REKBERLY" class="qris-qr-frame w-44 h-44 object-contain rounded-xl border border-cyan-500/40 bg-white p-2">
                <div class="text-sm space-y-1">
                    <p class="font-bold text-slate-100">{{ $merchantName }}</p>
                    <p class="text-xs text-slate-400">Gambar QRIS aktif saat ini. Unggah file baru di bawah jika ingin menggantinya.</p>
                </div>
            </div>
        @else
            <div class="p-4 rounded-xl bg-amber-500/15 border border-amber-500/30 text-sm text-amber-300">
                Belum ada gambar QRIS Merchant yang diunggah. Silakan unggah gambar QRIS resmi terlebih dahulu.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.qris.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="qris_merchant_name" class="block text-sm font-medium text-slate-300 mb-1">Nama Merchant QRIS</label>
                <input id="qris_merchant_name" name="qris_merchant_name" type="text" value="{{ old('qris_merchant_name', $merchantName) }}" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label for="qris_image" class="block text-sm font-medium text-slate-300 mb-1">Upload Gambar QRIS (JPG / PNG / WEBP, maks 2MB)</label>
                <input id="qris_image" name="qris_image" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="qris_instructions" class="block text-sm font-medium text-slate-300 mb-1">Instruksi Pembayaran</label>
                <textarea id="qris_instructions" name="qris_instructions" rows="4" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">{{ old('qris_instructions', $instructions) }}</textarea>
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                Simpan Pengaturan QRIS
            </button>
        </form>
    </div>
</div>
@endsection
