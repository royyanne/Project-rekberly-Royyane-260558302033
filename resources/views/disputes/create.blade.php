@extends('layouts.app')

@section('title', "Ajukan Refund {$transaction->code} — REKBERLY")
@section('header', "Ajukan Refund — {$transaction->code}")

@section('content')
<div class="max-w-2xl space-y-5">
    @if(auth()->user()->isBuyer() && ! auth()->user()->bankAccounts()->exists())
        <div class="rounded-2xl bg-amber-500/15 border border-amber-500/30 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <p class="text-sm font-bold text-amber-300">Rekening / E-Wallet Refund Belum Diatur</p>
                <p class="text-xs text-amber-200/80">Anda belum menyimpan rekening bank atau e-wallet tujuan pengembalian dana. Atur terlebih dahulu agar pencairan refund tidak tertahan jika pengajuan refund disetujui.</p>
            </div>
            <a href="{{ route('buyer.refunds.index') }}" class="px-4 py-2.5 rounded-xl bg-amber-500 text-slate-950 text-xs font-extrabold hover:bg-amber-400 transition shrink-0 text-center">
                Atur Rekening Refund Sekarang
            </a>
        </div>
    @endif

    <div class="hud-card p-6 sm:p-8 space-y-5">
        <div>
            <h2 class="text-lg font-bold text-slate-100">Formulir Pengajuan Refund</h2>
            <p class="text-sm text-slate-400 mt-1">Transaksi: <strong class="text-slate-100">{{ $transaction->title }}</strong> ({{ $transaction->formattedTotalAmount() }})</p>
        </div>

        <form method="POST" action="{{ route('disputes.store', $transaction) }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label for="category" class="block text-sm font-medium text-slate-300 mb-1">Kategori Masalah</label>
                <select id="category" name="category" required class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">
                    <option value="Barang tidak dikirim">Barang tidak dikirim</option>
                    <option value="Barang tidak sesuai deskripsi">Barang tidak sesuai deskripsi</option>
                    <option value="Barang rusak">Barang rusak</option>
                    <option value="Barang tidak diterima">Barang tidak diterima</option>
                    <option value="Masalah lainnya">Masalah lainnya</option>
                </select>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-300 mb-1">Deskripsi Masalah</label>
                <textarea id="description" name="description" rows="4" required placeholder="Jelaskan kronologi masalah secara objektif dan rinci..." class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm">{{ old('description') }}</textarea>
            </div>

            <div>
                <label for="evidences" class="block text-sm font-medium text-slate-300 mb-1">Bukti Pendukung (JPG, PNG, WEBP, PDF — maks. 2MB/file, maks. 5 file)</label>
                <input id="evidences" name="evidences[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-300 px-3 py-2 text-sm">
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700">
                Ajukan Refund
            </button>
        </form>
    </div>
</div>
@endsection
