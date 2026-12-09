@extends('layouts.app')

@section('title', 'Manajemen Pengguna — REKBERLY')
@section('header', 'Manajemen Pengguna')

@section('content')
<div class="space-y-4">
    <form method="GET" class="flex flex-wrap gap-2">
        <label for="admin-users-search" class="sr-only">Cari nama atau email</label>
        <input id="admin-users-search" name="search" type="text" value="{{ $search }}" placeholder="Cari nama atau email..." class="rounded-xl px-3.5 py-2 text-sm">
        <label for="admin-users-role" class="sr-only">Filter role</label>
        <select id="admin-users-role" name="role" class="rounded-xl px-3 py-2 text-sm">
            <option value="">Semua Role</option>
            @foreach($roles as $role)
                <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="hud-btn px-4 py-2 rounded-xl bg-gradient-to-r from-[#2563EB] to-[#00F0FF] text-slate-950 text-sm font-extrabold">Filter</button>
    </form>

    <div class="hud-card animate-hud-boot overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs">
                    <tr>
                        <th class="px-6 py-3">Nama</th>
                        <th class="px-6 py-3">Email &amp; HP</th>
                        <th class="px-6 py-3">Role</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cyan-500/15">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-6 py-3.5 font-medium text-[#F8FAFC]">
                                <a href="{{ route('admin.users.show', $u) }}" class="text-[#00F0FF] hover:underline font-semibold">
                                    {{ $u->name }}
                                </a>
                            </td>
                            <td class="px-6 py-3.5 text-[#94A3B8]">{{ $u->email }}<br><span class="text-xs text-slate-500">{{ $u->phone ?? '-' }}</span></td>
                            <td class="px-6 py-3.5 font-mono font-semibold text-xs uppercase text-[#CBD5E1]">{{ $u->role->label() }}</td>
                            <td class="px-6 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-[#10B981]/15 text-[#10B981] border border-[#10B981]/35' : 'bg-[#F43F5E]/15 text-[#F43F5E] border border-[#F43F5E]/35' }}">
                                    <span class="relative flex h-2 w-2">
                                        @if($u->is_active)
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#10B981] opacity-65"></span>
                                        @endif
                                        <span class="relative inline-flex rounded-full h-2 w-2 {{ $u->is_active ? 'bg-[#10B981]' : 'bg-[#F43F5E]' }}"></span>
                                    </span>
                                    {{ $u->is_active ? 'Aktif' : 'Diblokir' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.users.show', $u) }}" class="hud-action-btn px-3 py-1 rounded-lg border border-cyan-500/40 bg-cyan-500/10 text-[#00F0FF] text-xs font-semibold transition">
                                        Detail
                                    </a>
                                    @if($u->id !== auth()->id() && ! $u->isAdmin())
                                        <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <input name="reason" type="text" required placeholder="Alasan blokir/buka..." class="rounded-lg px-2.5 py-1 text-xs w-36">
                                            <button type="submit" class="hud-btn px-3 py-1 rounded-lg text-xs font-semibold {{ $u->is_active ? 'bg-[#F59E0B] text-slate-950 hover:brightness-110' : 'bg-[#10B981] text-slate-950 hover:brightness-110' }}">
                                                {{ $u->is_active ? 'Blokir' : 'Buka Blokir' }}
                                            </button>
                                        </form>
                                        <div x-data="{ openDelete: false }">
                                            <button type="button" @click="openDelete = true" class="hud-btn px-3 py-1 rounded-lg border border-[#F43F5E]/50 bg-[#F43F5E]/20 hover:bg-[#F43F5E]/35 text-rose-200 text-xs font-semibold transition">
                                                Hapus
                                            </button>
                                            <div x-show="openDelete" x-cloak class="fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
                                                <div class="hud-card hud-card-rose hud-modal-panel max-w-md w-full p-6 space-y-4">
                                                    <h4 class="text-base font-extrabold text-[#F8FAFC]">Hapus Akun {{ $u->name }}?</h4>
                                                    <p class="text-xs text-[#94A3B8] leading-relaxed">
                                                        Akun {{ $u->role->label() }} ini akan dihapus dari sistem (soft delete). Riwayat transaksi yang sudah selesai tetap tersimpan untuk keperluan audit.
                                                    </p>
                                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="space-y-3">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input name="reason" type="text" required placeholder="Alasan penghapusan akun (min. 5 karakter)..." class="w-full rounded-xl px-3.5 py-2 text-xs">
                                                        <div class="flex justify-end gap-2">
                                                            <button type="button" @click="openDelete = false" class="px-4 py-2 rounded-xl border border-cyan-500/30 text-xs font-semibold text-[#94A3B8] hover:text-[#F8FAFC]">Batal</button>
                                                            <button type="submit" class="hud-btn px-4 py-2 rounded-xl bg-[#F43F5E] text-white text-xs font-bold hover:brightness-110">Ya, Hapus Akun</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @elseif($u->id === auth()->id())
                                        <span class="text-xs text-[#94A3B8]">Akun Anda</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-cyan-500/20">{{ $users->links() }}</div>
    </div>
</div>
@endsection
