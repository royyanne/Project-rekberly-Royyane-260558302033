@extends('layouts.app')

@section('title', 'Pengaturan Platform — REKBERLY')
@section('header', 'Pengaturan Platform')

@section('content')
<div class="max-w-3xl hud-card p-6 sm:p-8 space-y-5">
    <div>
        <h2 class="text-lg font-bold text-slate-100">Konfigurasi Platform REKBERLY</h2>
        <p class="text-sm text-slate-400">Setiap perubahan pengaturan wajib menyertakan alasan dan tercatat di Audit Log.</p>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4">
        @csrf
        @method('PUT')
        @foreach($settings as $setting)
            <div>
                <label for="setting_{{ $setting->key }}" class="block text-sm font-medium text-slate-300 mb-1">{{ $setting->key }}</label>
                @if($setting->description)
                    <p class="text-xs text-slate-400 mb-1">{{ $setting->description }}</p>
                @endif
                <input id="setting_{{ $setting->key }}" name="settings[{{ $setting->key }}]" type="text" value="{{ old("settings.{$setting->key}", $setting->value) }}" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm">
            </div>
        @endforeach

        <div class="pt-2 border-t border-slate-800">
            <label for="settings_reason" class="block text-sm font-medium text-slate-300 mb-1">Alasan Perubahan</label>
            <input id="settings_reason" name="reason" type="text" required placeholder="Contoh: Pembaruan informasi kontak resmi" class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-sm">
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
            Simpan Pengaturan
        </button>
    </form>
</div>
@endsection
