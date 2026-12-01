import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Search, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Pagination from '../../Components/Pagination';

const ROLE_BADGE = {
    superadmin: 'bg-rose-50 text-rose-700 border-rose-200',
    po: 'bg-blue-50 text-logo-blue border-blue-200',
    pm: 'bg-emerald-50 text-emerald-700 border-emerald-300',
    tim: 'bg-blue-50 text-accent border-blue-200',
    user: 'bg-orange-50 text-brand-orange border-orange-200',
};

function UserRow({ u }) {
    const [selectedRole, setSelectedRole] = useState(u.role);
    const [updating, setUpdating] = useState(false);

    const handleUpdateRole = (e) => {
        e.preventDefault();
        setUpdating(true);
        router.post(
            `/users/${u.id}/role`,
            { role: selectedRole },
            {
                preserveScroll: true,
                onFinish: () => setUpdating(false),
            }
        );
    };

    const handleDelete = () => {
        if (!window.confirm(`Hapus pengguna ${u.name}? Tindakan ini tidak dapat dibatalkan.`)) return;
        router.delete(`/users/${u.id}`, { preserveScroll: true });
    };

    return (
        <tr className="hover:bg-slate-50/60 transition">
            <td className="p-4">
                <div className="flex items-center gap-3">
                    <div className="w-8 h-8 rounded-md bg-primary/10 font-bold text-primary flex items-center justify-center text-xs uppercase">
                        {u.name.slice(0, 2)}
                    </div>
                    <div>
                        <p className="font-extrabold text-text-main">{u.name}</p>
                        <p className="text-slate-400 text-[11px]">{u.email}</p>
                    </div>
                </div>
            </td>
            <td className="p-4">
                <span className={`px-2.5 py-0.5 font-bold rounded-md border text-[11px] ${ROLE_BADGE[u.role] || ROLE_BADGE.user}`}>
                    {u.role_label}
                </span>
            </td>
            <td className="p-4">
                <form onSubmit={handleUpdateRole} className="flex items-center gap-2">
                    <select
                        value={selectedRole}
                        onChange={(e) => setSelectedRole(e.target.value)}
                        className="px-2 py-1 border rounded-md text-[11px] bg-white outline-none focus:border-accent"
                    >
                        <option value="superadmin">Superadmin</option>
                        <option value="po">PO</option>
                        <option value="pm">PM</option>
                        <option value="tim">Tim</option>
                        <option value="user">User</option>
                    </select>
                    <button
                        type="submit"
                        disabled={updating}
                        className="px-2.5 py-1 bg-logo-blue text-white rounded-md text-[11px] font-bold hover:bg-logo-blue-hover transition cursor-pointer"
                    >
                        Update
                    </button>
                </form>
            </td>
            <td className="p-4 text-slate-400 text-[11px]">{u.created_at_label}</td>
            <td className="p-4 text-center">
                {u.can_delete ? (
                    <button
                        type="button"
                        onClick={handleDelete}
                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-rose-50 border border-rose-200 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition cursor-pointer"
                    >
                        <Trash2 className="w-3.5 h-3.5" />
                        <span>Hapus</span>
                    </button>
                ) : (
                    <span className="text-[11px] text-slate-300 italic">&mdash;</span>
                )}
            </td>
        </tr>
    );
}

export default function UsersIndex({ users, filters = {} }) {
    const [showAdd, setShowAdd] = useState(false);
    const [search, setSearch] = useState(filters.search || '');
    const [roleFilter, setRoleFilter] = useState(filters.role || '');

    const { data, setData, post, processing, reset, errors } = useForm({
        name: '',
        email: '',
        password: '',
        role: 'po',
    });

    const items = users?.data || [];

    const handleAddSubmit = (e) => {
        e.preventDefault();
        post('/users', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setShowAdd(false);
            },
        });
    };

    const handleFilter = (e) => {
        e.preventDefault();
        router.get(
            '/users',
            {
                ...(search ? { search } : {}),
                ...(roleFilter ? { role: roleFilter } : {}),
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    return (
        <AppLayout pageTitle="Kelola Pengguna Sistem">
            <Head title="Kelola Pengguna Sistem" />

            <div className="space-y-6">
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs">
                    <div>
                        <h2 className="text-base font-extrabold text-logo-blue">Manajemen Pengguna &amp; Penugasan Role</h2>
                        <p className="text-xs text-slate-500 mt-0.5">
                            Superadmin mengelola akun Project Owner, calon Project Manager, dan anggota tim.
                        </p>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        <form onSubmit={handleFilter} className="flex flex-wrap items-center gap-2">
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari nama / email..."
                                className="px-3 py-1.5 rounded-md border text-xs outline-none focus:border-accent"
                            />
                            <select
                                value={roleFilter}
                                onChange={(e) => setRoleFilter(e.target.value)}
                                className="px-2.5 py-1.5 rounded-md border text-xs bg-white outline-none focus:border-accent"
                            >
                                <option value="">Semua Role</option>
                                <option value="superadmin">Superadmin</option>
                                <option value="po">Project Owner</option>
                                <option value="pm">Project Manager</option>
                                <option value="tim">Anggota Tim</option>
                                <option value="user">User</option>
                            </select>
                            <button
                                type="submit"
                                className="px-3 py-1.5 rounded-md border border-slate-300 bg-page hover:bg-slate-100 text-xs font-bold text-slate-700 inline-flex items-center gap-1 cursor-pointer"
                            >
                                <Search className="w-3.5 h-3.5" />
                                <span>Filter</span>
                            </button>
                        </form>

                        <button
                            type="button"
                            onClick={() => setShowAdd((v) => !v)}
                            className="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5 cursor-pointer"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Tambah Pengguna Baru</span>
                        </button>
                    </div>
                </div>

                {showAdd && (
                    <div className="bg-surface p-6 rounded-xl border border-blue-200 shadow-md">
                        <h3 className="font-extrabold text-sm text-logo-blue mb-4">Pendaftaran Pengguna Baru</h3>
                        <form onSubmit={handleAddSubmit} className="space-y-4">
                            {Object.keys(errors).length > 0 && (
                                <div className="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                                    {Object.values(errors).join(', ')}
                                </div>
                            )}
                            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1">
                                        Nama Lengkap <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        placeholder="Nama Lengkap"
                                        className="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1">
                                        Email <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        required
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        placeholder="nama@unesa.ac.id"
                                        className="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1">
                                        Password <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        required
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        placeholder="Minimal 6 karakter"
                                        className="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-text-main mb-1">
                                        Peran (Role) <span className="text-rose-500">*</span>
                                    </label>
                                    <select
                                        required
                                        value={data.role}
                                        onChange={(e) => setData('role', e.target.value)}
                                        className="w-full px-3 py-2 rounded-md border text-xs bg-white focus:border-accent outline-none"
                                    >
                                        <option value="po">Project Owner</option>
                                        <option value="pm">Project Manager</option>
                                        <option value="tim">Anggota Tim</option>
                                        <option value="user">User</option>
                                        <option value="superadmin">Super Admin</option>
                                    </select>
                                </div>
                            </div>
                            <div className="flex justify-end gap-2 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => setShowAdd(false)}
                                    className="px-3.5 py-1.5 rounded-md border text-xs text-slate-600 hover:bg-slate-50 font-bold cursor-pointer"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="px-4 py-1.5 rounded-md bg-accent text-white font-bold text-xs hover:bg-accent-hover transition flex items-center gap-1 cursor-pointer"
                                >
                                    <span>{processing ? 'Menyimpan...' : 'Daftarkan Pengguna →'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs">
                            <thead className="bg-page border-b border-slate-200 text-slate-600 uppercase tracking-wider font-extrabold text-[11px]">
                                <tr>
                                    <th className="p-4">Pengguna</th>
                                    <th className="p-4">Role Saat Ini</th>
                                    <th className="p-4">Ubah Role</th>
                                    <th className="p-4">Terdaftar</th>
                                    <th className="p-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {items.map((u) => (
                                    <UserRow key={u.id} u={u} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="p-4 border-t border-slate-100">
                        <Pagination links={users?.links} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
