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
                            <td class="px-6 py-3.5 font-medium text-slate-900">
                                <a href="{{ route('admin.users.show', $u) }}" class="text-indigo-400 hover:underline font-semibold">
                                    {{ $u->name }}
                                </a>
                            </td>
                            <td class="px-6 py-3.5 text-slate-600">{{ $u->email }}<br><span class="text-xs text-slate-400">{{ $u->phone ?? '-' }}</span></td>
                            <td class="px-6 py-3.5 font-semibold text-xs uppercase">{{ $u->role->label() }}</td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border border-rose-500/30' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Diblokir' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.users.show', $u) }}" class="px-3 py-1 rounded-lg border border-indigo-500/40 bg-indigo-500/15 text-indigo-300 text-xs font-semibold hover:bg-indigo-500/25 transition">
                                        Detail
                                    </a>
                                    @if($u->id !== auth()->id() && ! $u->isAdmin())
                                        <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <input name="reason" type="text" required placeholder="Alasan blokir/buka..." class="rounded-lg border border-slate-700 bg-slate-950 text-slate-100 px-2.5 py-1 text-xs w-36">
                                            <button type="submit" class="px-3 py-1 rounded-lg text-xs font-semibold {{ $u->is_active ? 'bg-amber-500 text-slate-950 hover:bg-amber-400' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                                                {{ $u->is_active ? 'Blokir' : 'Buka Blokir' }}
                                            </button>
                                        </form>
                                        <div x-data="{ openDelete: false }">
                                            <button type="button" @click="openDelete = true" class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition">
                                                Hapus
                                            </button>
                                            <div x-show="openDelete" x-cloak class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
                                                <div class="bg-slate-900 rounded-2xl border border-slate-800 max-w-md w-full p-6 space-y-4 shadow-2xl">
                                                    <h4 class="text-base font-extrabold text-slate-100">Hapus Akun {{ $u->name }}?</h4>
                                                    <p class="text-xs text-slate-400 leading-relaxed">
                                                        Akun {{ $u->role->label() }} ini akan dihapus dari sistem (soft delete). Riwayat transaksi yang sudah selesai tetap tersimpan untuk keperluan audit.
                                                    </p>
                                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="space-y-3">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input name="reason" type="text" required placeholder="Alasan penghapusan akun (min. 5 karakter)..." class="w-full rounded-xl border border-slate-700 bg-slate-950 text-slate-100 px-3.5 py-2 text-xs">
                                                        <div class="flex justify-end gap-2">
                                                            <button type="button" @click="openDelete = false" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-semibold text-slate-300 hover:bg-slate-800">Batal</button>
                                                            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold hover:bg-rose-700">Ya, Hapus Akun</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @elseif($u->id === auth()->id())
                                        <span class="text-xs text-slate-400">Akun Anda</span>
                                    @endif
                                </div>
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
