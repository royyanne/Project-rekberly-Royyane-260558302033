@extends('layouts.app')

@section('title', 'Manajemen Pengguna — REKBERLY')
@section('header', 'Manajemen Pengguna')

@section('content')
<div class="space-y-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <input name="search" type="text" value="{{ $search }}" placeholder="Cari nama atau email..." class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
        <select name="role" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Role</option>
            @foreach($roles as $role)
                <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3">Nama</th>
                        <th class="px-6 py-3">Email & HP</th>
                        <th class="px-6 py-3">Role</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-6 py-3.5 font-medium text-slate-900">{{ $u->name }}</td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $u->email }}<br><span class="text-xs text-slate-400">{{ $u->phone ?? '-' }}</span></td>
                            <td class="px-6 py-3.5 font-semibold text-xs uppercase">{{ $u->role->label() }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border border-rose-500/30' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5">
                                @if($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="flex items-center gap-2">
                                        @csrf
                                        <input name="reason" type="text" required placeholder="Alasan tindakan..." class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs w-40">
                                        <button type="submit" class="px-3 py-1 rounded-lg text-xs font-semibold {{ $u->is_active ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white' }}">
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $users->links() }}</div>
    </div>
</div>
@endsection
