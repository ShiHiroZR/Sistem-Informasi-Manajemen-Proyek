import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Search, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Pagination from '../../Components/Pagination';

const ROLE_BADGE = {
    superadmin: 'bg-rose-50 text-rose-700 border-error/30',
    po: 'bg-[#0554F2]/[0.08] text-primary border-primary/20',
    pm: 'bg-emerald-50 text-emerald-700 border-success/30',
    tim: 'bg-slate-100 text-text-main border-border',
    user: 'bg-amber-50 text-amber-800 border-warning/30',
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
        <tr className="hover:bg-page transition">
            <td className="px-4 py-3">
                <div className="flex items-center gap-3">
                    <div className="w-8 h-8 rounded-full bg-page border border-border font-medium text-text-main flex items-center justify-center text-xs uppercase shrink-0">
                        {u.name.slice(0, 2)}
                    </div>
                    <div>
                        <p className="font-medium text-text-main text-[13px]">{u.name}</p>
                        <p className="text-text-muted text-[11px]">{u.email}</p>
                    </div>
                </div>
            </td>
            <td className="px-4 py-3">
                <span className={`px-2.5 py-0.5 font-medium rounded-full border text-[11px] ${ROLE_BADGE[u.role] || ROLE_BADGE.user}`}>
                    {u.role_label}
                </span>
            </td>
            <td className="px-4 py-3">
                <form onSubmit={handleUpdateRole} className="flex items-center gap-2">
                    <select
                        value={selectedRole}
                        onChange={(e) => setSelectedRole(e.target.value)}
                        className="px-2.5 py-1 border border-border rounded-[6px] text-[12px] bg-surface"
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
                        className="px-2.5 py-1 border border-border bg-surface hover:border-primary text-primary rounded-[6px] text-[12px] font-medium transition cursor-pointer"
                    >
                        Update
                    </button>
                </form>
            </td>
            <td className="px-4 py-3 text-neutral font-mono text-[11px]">{u.created_at_label}</td>
            <td className="px-4 py-3 text-center">
                {u.can_delete ? (
                    <button
                        type="button"
                        onClick={handleDelete}
                        className="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] border border-error/40 hover:bg-rose-50 text-error font-medium text-[12px] transition cursor-pointer"
                    >
                        <Trash2 className="w-3.5 h-3.5" />
                        <span>Hapus</span>
                    </button>
                ) : (
                    <span className="text-[11px] text-neutral italic">&mdash;</span>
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
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 genesis-card p-6">
                    <div>
                        <h2 className="font-display text-base font-bold text-text-main">Manajemen Pengguna &amp; Penugasan Role</h2>
                        <p className="text-[13px] text-text-muted mt-0.5">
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
                                className="px-3 py-1.5 rounded-[6px] border border-border text-[13px] bg-surface"
                            />
                            <select
                                value={roleFilter}
                                onChange={(e) => setRoleFilter(e.target.value)}
                                className="px-2.5 py-1.5 rounded-[6px] border border-border text-[13px] bg-surface"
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
                                className="px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:bg-page text-[13px] font-medium text-text-main inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <Search className="w-3.5 h-3.5" />
                                <span>Filter</span>
                            </button>
                        </form>

                        <button
                            type="button"
                            onClick={() => setShowAdd((v) => !v)}
                            className="genesis-btn-primary px-4 py-2 text-[13px] shrink-0 flex items-center gap-1.5 cursor-pointer"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Tambah Pengguna Baru</span>
                        </button>
                    </div>
                </div>

                {showAdd && (
                    <div className="genesis-card p-6 border-primary/30 shadow-lg">
                        <h3 className="font-display font-bold text-sm text-text-main mb-4">Pendaftaran Pengguna Baru</h3>
                        <form onSubmit={handleAddSubmit} className="space-y-4">
                            {Object.keys(errors).length > 0 && (
                                <div className="p-3 rounded-[8px] bg-rose-50 border border-error/30 text-rose-900 text-[12px]">
                                    {Object.values(errors).join(', ')}
                                </div>
                            )}
                            <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div>
                                    <label className="block text-[12px] font-medium text-text-main mb-1">
                                        Nama Lengkap <span className="text-error">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        required
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        placeholder="Nama Lengkap"
                                        className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px]"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[12px] font-medium text-text-main mb-1">
                                        Email <span className="text-error">*</span>
                                    </label>
                                    <input
                                        type="email"
                                        required
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        placeholder="nama@unesa.ac.id"
                                        className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px]"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[12px] font-medium text-text-main mb-1">
                                        Password <span className="text-error">*</span>
                                    </label>
                                    <input
                                        type="password"
                                        required
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        placeholder="Minimal 6 karakter"
                                        className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px]"
                                    />
                                </div>
                                <div>
                                    <label className="block text-[12px] font-medium text-text-main mb-1">
                                        Peran (Role) <span className="text-error">*</span>
                                    </label>
                                    <select
                                        required
                                        value={data.role}
                                        onChange={(e) => setData('role', e.target.value)}
                                        className="w-full px-3 py-2 rounded-[6px] border border-border text-[13px] bg-surface"
                                    >
                                        <option value="po">Project Owner</option>
                                        <option value="pm">Project Manager</option>
                                        <option value="tim">Anggota Tim</option>
                                        <option value="user">User</option>
                                        <option value="superadmin">Super Admin</option>
                                    </select>
                                </div>
                            </div>
                            <div className="flex justify-end gap-2 pt-3 border-t border-border">
                                <button
                                    type="button"
                                    onClick={() => setShowAdd(false)}
                                    className="px-3.5 py-2 rounded-[6px] border border-border text-[12px] text-text-main hover:bg-page font-medium cursor-pointer"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="genesis-btn-primary px-4 py-2 text-[12px] flex items-center gap-1 cursor-pointer"
                                >
                                    <span>{processing ? 'Menyimpan...' : 'Daftarkan Pengguna →'}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                )}

                <div className="genesis-card">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-[13px]">
                            <thead className="bg-page border-b border-border text-text-muted uppercase tracking-wider font-medium text-[11px]">
                                <tr>
                                    <th className="px-4 py-3">Pengguna</th>
                                    <th className="px-4 py-3">Role Saat Ini</th>
                                    <th className="px-4 py-3">Ubah Role</th>
                                    <th className="px-4 py-3">Terdaftar</th>
                                    <th className="px-4 py-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {items.map((u) => (
                                    <UserRow key={u.id} u={u} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="p-4 border-t border-border">
                        <Pagination links={users?.links} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
