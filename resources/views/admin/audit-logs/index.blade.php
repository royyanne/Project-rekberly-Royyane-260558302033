@extends('layouts.app')

@section('title', 'Audit Log Admin — REKBERLY')
@section('header', 'Audit Log Administratif')

@section('content')
<div class="hud-card p-5 mb-6">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div class="lg:col-span-2">
            <label for="audit-search" class="block text-xs font-semibold text-slate-300 mb-1">Cari Log</label>
            <input id="audit-search" name="search" type="text" value="{{ $search }}" placeholder="Nama admin, aksi, atau alasan..." class="w-full rounded-xl border border-slate-700 bg-slate-950/70 text-slate-100 px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="audit-action" class="block text-xs font-semibold text-slate-300 mb-1">Filter Aksi</label>
            <select id="audit-action" name="action" class="w-full rounded-xl border border-slate-700 bg-slate-950/70 text-slate-100 px-3 py-2 text-sm">
                <option value="">Semua Aksi</option>
                @foreach($availableActions as $itemAction)
                    <option value="{{ $itemAction }}" @selected($action === $itemAction)>{{ $itemAction }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="audit-from" class="block text-xs font-semibold text-slate-300 mb-1">Dari Tanggal</label>
            <input id="audit-from" name="from" type="date" value="{{ $from }}" class="w-full rounded-xl border border-slate-700 bg-slate-950/70 text-slate-100 px-3 py-2 text-sm">
        </div>
        <div class="flex gap-2">
            <div class="flex-1">
                <label for="audit-to" class="block text-xs font-semibold text-slate-300 mb-1">Sampai</label>
                <input id="audit-to" name="to" type="date" value="{{ $to }}" class="w-full rounded-xl border border-slate-700 bg-slate-950/70 text-slate-100 px-3 py-2 text-sm">
            </div>
        </div>
        <div class="sm:col-span-2 lg:col-span-5 flex flex-wrap gap-2 pt-1">
            <button type="submit" class="px-4 py-2 rounded-xl bg-cyan-500 text-slate-950 text-xs font-bold hover:bg-cyan-400 transition">
                Terapkan Filter
            </button>
            @if($search !== '' || $action !== '' || $from !== '' || $to !== '')
                <a href="{{ route('admin.audit-logs.index') }}" class="px-4 py-2 rounded-xl border border-slate-700 text-slate-300 text-xs font-semibold hover:bg-slate-800 transition">
                    Reset
                </a>
            @endif
        </div>
    </form>
</div>

<div class="hud-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Waktu</th>
                    <th class="px-6 py-3">Admin</th>
                    <th class="px-6 py-3">Aksi</th>
                    <th class="px-6 py-3">Target</th>
                    <th class="px-6 py-3">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-cyan-500/15">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-6 py-3.5 text-xs text-slate-400">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-6 py-3.5 font-medium text-slate-100">{{ $log->admin?->name ?? 'Admin Terhapus' }}</td>
                        <td class="px-6 py-3.5 font-mono text-xs font-semibold text-cyan-400">{{ $log->action }}</td>
                        <td class="px-6 py-3.5 text-xs text-slate-300">{{ $log->target_type ? class_basename($log->target_type).' #'.$log->target_id : '-' }}</td>
                        <td class="px-6 py-3.5 text-xs text-slate-200">{{ $log->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-slate-400">Belum ada audit log.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-cyan-500/15">{{ $logs->links() }}</div>
</div>
@endsection
