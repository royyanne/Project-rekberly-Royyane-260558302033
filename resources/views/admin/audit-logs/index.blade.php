@extends('layouts.app')

@section('title', 'Audit Log Admin — REKBERLY')
@section('header', 'Audit Log Administratif')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Waktu</th>
                    <th class="px-6 py-3">Admin</th>
                    <th class="px-6 py-3">Aksi</th>
                    <th class="px-6 py-3">Target</th>
                    <th class="px-6 py-3">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-6 py-3.5 text-xs text-slate-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-6 py-3.5 font-medium">{{ $log->admin->name }}</td>
                        <td class="px-6 py-3.5 font-mono text-xs font-semibold">{{ $log->action }}</td>
                        <td class="px-6 py-3.5 text-xs text-slate-600">{{ $log->target_type ? class_basename($log->target_type).' #'.$log->target_id : '-' }}</td>
                        <td class="px-6 py-3.5 text-xs text-slate-700">{{ $log->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Belum ada audit log.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $logs->links() }}</div>
</div>
@endsection
