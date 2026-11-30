@extends('layouts.app')

@section('page_title', 'Kelola Pengguna Sistem')

@section('content')
<div class="space-y-6">

    <!-- HEADER & FORM TAMBAH USER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs">
        <div>
            <h2 class="text-base font-extrabold text-logo-blue">Manajemen Pengguna & Penugasan Role</h2>
            <p class="text-xs text-slate-500 mt-0.5">Superadmin mengelola akun Project Owner, calon Project Manager, dan anggota tim.</p>
        </div>

        <button onclick="document.getElementById('add-user-modal').classList.toggle('hidden')"
            class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5">
            <span>+ Tambah Pengguna Baru</span>
            <span>&rarr;</span>
        </button>
    </div>

    <!-- FORM MODAL TAMBAH USER -->
    <div id="add-user-modal" class="hidden bg-surface p-6 rounded-xl border border-blue-200 shadow-md">
        <h3 class="font-extrabold text-sm text-logo-blue mb-4">Pendaftaran Pengguna Baru</h3>
        
        <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="Nama Lengkap" class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1">Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" required placeholder="nama@unesa.ac.id" class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1">Password <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1">Peran (Role) <span class="text-rose-500">*</span></label>
                    <select name="role" required class="w-full px-3 py-2 rounded-md border text-xs bg-white focus:border-accent outline-none">
                        <option value="po">Project Owner</option>
                        <option value="pm">Project Manager</option>
                        <option value="tim">Anggota Tim</option>
                        <option value="user">User</option>
                        <option value="superadmin">Super Admin</option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('add-user-modal').classList.add('hidden')" class="px-3.5 py-1.5 rounded-md border text-xs text-slate-600 hover:bg-slate-50 font-bold">
                    Batal
                </button>
                <button type="submit" class="px-4 py-1.5 rounded-md bg-accent text-white font-bold text-xs hover:bg-accent-hover transition flex items-center gap-1">
                    <span>Daftarkan Pengguna</span>
                    <span>&rarr;</span>
                </button>
            </div>
        </form>
    </div>

    <!-- TABEL USER -->
    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-page border-b border-slate-200 text-slate-600 uppercase tracking-wider font-extrabold text-[11px]">
                    <tr>
                        <th class="p-4">Pengguna</th>
                        <th class="p-4">Role Saat Ini</th>
                        <th class="p-4">Ubah Role</th>
                        <th class="p-4">Terdaftar</th>
                        <th class="p-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-md bg-primary/10 font-bold text-primary flex items-center justify-center text-xs">
                                        {{ substr($u->name, 0, 2) }}
                                    </div>
                                    <div>
                                        <p class="font-extrabold text-text-main">{{ $u->name }}</p>
                                        <p class="text-slate-400 text-[11px]">{{ $u->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-4">
                                <span class="px-2.5 py-0.5 font-bold rounded-md border text-[11px]
                                    @if($u->role === 'superadmin') bg-rose-50 text-rose-700 border-rose-200
                                    @elseif($u->role === 'po') bg-blue-50 text-logo-blue border-blue-200
                                    @elseif($u->role === 'pm') bg-emerald-50 text-emerald-700 border-emerald-300
                                    @elseif($u->role === 'tim') bg-blue-50 text-accent border-blue-200
                                    @else bg-orange-50 text-brand-orange border-orange-200 @endif">
                                    {{ $u->roleLabel() }}
                                </span>
                            </td>
                            <td class="p-4">
                                <form method="POST" action="{{ route('users.update_role', $u) }}" class="flex items-center gap-2">
                                    @csrf
                                    <select name="role" class="px-2 py-1 border rounded-md text-[11px] bg-white outline-none focus:border-accent">
                                        <option value="superadmin" {{ $u->role === 'superadmin' ? 'selected' : '' }}>Superadmin</option>
                                        <option value="po" {{ $u->role === 'po' ? 'selected' : '' }}>PO</option>
                                        <option value="pm" {{ $u->role === 'pm' ? 'selected' : '' }}>PM</option>
                                        <option value="tim" {{ $u->role === 'tim' ? 'selected' : '' }}>Tim</option>
                                        <option value="user" {{ $u->role === 'user' ? 'selected' : '' }}>User</option>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 bg-logo-blue text-white rounded-md text-[11px] font-bold hover:bg-logo-blue-hover transition">
                                        Update
                                    </button>
                                </form>
                            </td>
                            <td class="p-4 text-slate-400 text-[11px]">
                                {{ $u->created_at->translatedFormat('d M Y') }}
                            </td>
                            <td class="p-4 text-center">
                                @if($u->id !== Auth::id() && !$u->isSuperAdmin())
                                    <form method="POST" action="{{ route('users.destroy', $u) }}"
                                          onsubmit="return confirm('Hapus pengguna {{ addslashes($u->name) }}? Tindakan ini tidak dapat dibatalkan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-rose-50 border border-rose-200 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-300 italic">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $users->links() }}
        </div>
    </div>
</div>
@endsection
