@extends('layouts.app')

@section('title', 'Pengumuman Sistem — REKBERLY')
@section('header', 'Papan Pengumuman Sistem Global')

@section('content')
<div
    class="max-w-3xl space-y-6"
    x-data="{
        active: {{ old('announcement_active', $active) ? 'true' : 'false' }},
        type: @js(old('announcement_type', $type)),
        title: @js(old('announcement_title', $title)),
        message: @js(old('announcement_message', $message)),
        get bannerClass() {
            if (this.type === 'warning') return 'bg-amber-500/15 border-amber-500/40 text-amber-200';
            if (this.type === 'danger') return 'bg-rose-500/15 border-rose-500/40 text-rose-200';
            return 'bg-blue-500/15 border-cyan-500/40 text-blue-100';
        },
        get iconClass() {
            if (this.type === 'warning') return 'bg-amber-500/20 text-amber-300';
            if (this.type === 'danger') return 'bg-rose-500/20 text-rose-300';
            return 'bg-cyan-500/20 text-cyan-300';
        },
        get titleClass() {
            if (this.type === 'warning') return 'text-amber-300';
            if (this.type === 'danger') return 'text-rose-300';
            return 'text-cyan-300';
        }
    }"
>
    <!-- Live Preview -->
    <div class="bg-slate-900/90 rounded-2xl border border-indigo-500/30 p-5 space-y-3 shadow-lg shadow-black/20">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-400">Live Preview Banner</span>
            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full border" :class="active ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-slate-800 text-slate-400 border-slate-700'" x-text="active ? 'Aktif (Tampil di Dashboard)' : 'Nonaktif (Disembunyikan)'"></span>
        </div>

        <div class="rounded-2xl border p-4 flex items-start gap-3.5 transition-all duration-200" :class="bannerClass">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="iconClass">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-extrabold" :class="titleClass" x-text="title || 'Info Operasional REKBERLY'"></p>
                <p class="text-xs mt-0.5 leading-relaxed whitespace-pre-line" x-text="message || 'Isi pesan pengumuman akan tampil di sini...'"></p>
            </div>
        </div>
    </div>

    <!-- Form Pengaturan Pengumuman -->
    <div class="bg-slate-900/90 rounded-2xl border border-slate-800 p-6 sm:p-8 shadow-lg shadow-black/20">
        <h2 class="text-lg font-bold text-slate-100">Konfigurasi Pengumuman Sistem</h2>
        <p class="text-xs text-slate-400 mt-1">Pengumuman yang aktif akan tampil di bagian paling atas Dashboard Pembeli dan Dashboard Penjual.</p>

        <form method="POST" action="{{ route('admin.announcement.update') }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')

            <label class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-950/70 border border-slate-800 cursor-pointer">
                <div>
                    <p class="text-sm font-bold text-slate-100">Aktifkan Papan Pengumuman</p>
                    <p class="text-xs text-slate-400 mt-0.5">Nyalakan sakelar ini untuk menayangkan banner ke seluruh Pembeli dan Penjual.</p>
                </div>
                <div class="relative inline-flex items-center">
                    <input type="checkbox" name="announcement_active" value="1" x-model="active" class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-700 rounded-full peer peer-checked:bg-indigo-600 after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"></div>
                </div>
            </label>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Jenis / Warna Banner</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition" :class="type === 'info' ? 'bg-blue-500/15 border-cyan-500/50 text-cyan-300' : 'bg-slate-950/70 border-slate-800 text-slate-300'">
                        <input type="radio" name="announcement_type" value="info" x-model="type" class="text-indigo-500">
                        <span class="text-xs font-bold">Informasi (Biru/Cyan)</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition" :class="type === 'warning' ? 'bg-amber-500/15 border-amber-500/50 text-amber-300' : 'bg-slate-950/70 border-slate-800 text-slate-300'">
                        <input type="radio" name="announcement_type" value="warning" x-model="type" class="text-amber-500">
                        <span class="text-xs font-bold">Peringatan (Amber)</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition" :class="type === 'danger' ? 'bg-rose-500/15 border-rose-500/50 text-rose-300' : 'bg-slate-950/70 border-slate-800 text-slate-300'">
                        <input type="radio" name="announcement_type" value="danger" x-model="type" class="text-rose-500">
                        <span class="text-xs font-bold">Penting / Gangguan (Rose)</span>
                    </label>
                </div>
            </div>

            <div>
                <label for="announcement_title" class="block text-sm font-medium text-slate-300 mb-1">Judul Pengumuman (Opsional)</label>
                <input id="announcement_title" name="announcement_title" type="text" x-model="title" placeholder="Contoh: Info Operasional REKBERLY" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>

            <div>
                <label for="announcement_message" class="block text-sm font-medium text-slate-300 mb-1">Isi Pesan Pengumuman</label>
                <textarea id="announcement_message" name="announcement_message" rows="3" x-model="message" placeholder="Contoh: Info: Pencairan dana hari Minggu libur, diproses pada hari Senin." class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none"></textarea>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 active:scale-95 transition">
                    Simpan Pengumuman
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
