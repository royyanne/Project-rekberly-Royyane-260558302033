@extends('layouts.app')

@section('title', 'Pengaturan Platform — REKBERLY')
@section('header', 'Pengaturan Platform')

@section('content')
<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 space-y-5">
    <div>
        <h2 class="text-lg font-bold text-slate-900">Konfigurasi Platform REKBERLY</h2>
        <p class="text-sm text-slate-600">Setiap perubahan pengaturan wajib menyertakan alasan dan tercatat di Audit Log.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf
        @method('PUT')
        @foreach($settings as $setting)
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ $setting->key }}</label>
                @if($setting->description)
                    <p class="text-xs text-slate-500 mb-1">{{ $setting->description }}</p>
                @endif
                <input name="settings[{{ $setting->key }}]" type="text" value="{{ old("settings.{$setting->key}", $setting->value) }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
            </div>
        @endforeach

        <div class="pt-2 border-t border-slate-100">
            <label class="block text-sm font-medium text-slate-700 mb-1">Alasan Perubahan</label>
            <input name="reason" type="text" required placeholder="Contoh: Pembaruan informasi kontak resmi" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
            Simpan Pengaturan
        </button>
    </form>
</div>
@endsection
