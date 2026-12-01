import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Edit3, Plus, Search, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import Pagination from '../../Components/Pagination';
import { EmptyState, ProgressBar, formatRupiah } from '../../Components/DashboardUI';

export default function ProjectsIndex({ projects, filters = {}, canCreate = false }) {
    const [search, setSearch] = useState(filters.search || '');
    const [status, setStatus] = useState(filters.status || '');

    const items = projects?.data || [];
    const hasFilter = Boolean(filters.search || filters.status);

    const handleFilter = (e) => {
        e.preventDefault();
        router.get(
            '/projects',
            {
                ...(search ? { search } : {}),
                ...(status ? { status } : {}),
            },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handleDelete = (proj) => {
        const msg = proj.can_superadmin_delete
            ? 'PERINGATAN SUPER ADMIN:\nApakah Anda yakin ingin menghapus proyek ini?\nData proyek akan diarsipkan (soft delete).'
            : 'Apakah Anda yakin ingin menghapus draf proyek ini?';
        if (!window.confirm(msg)) return;
        router.delete(`/projects/${proj.id}`, { preserveScroll: true });
    };

    return (
        <AppLayout pageTitle="Daftar Proyek">
            <Head title="Daftar Proyek" />

            <div className="space-y-6">
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface p-5 rounded-xl border border-slate-200/80 shadow-xs">
                    <form onSubmit={handleFilter} className="flex flex-wrap items-center gap-3 flex-1">
                        <div className="relative flex-1 min-w-[220px]">
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari judul proyek..."
                                className="w-full pl-9 pr-3 py-2 text-xs rounded-md border border-slate-300 focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none"
                            />
                            <Search className="w-4 h-4 text-slate-400 absolute left-3 top-2" />
                        </div>

                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="px-3 py-2 text-xs rounded-md border border-slate-300 bg-white focus:border-accent outline-none"
                        >
                            <option value="">Semua Status</option>
                            <option value="draft">Draft</option>
                            <option value="open_bidding">Open Bidding</option>
                            <option value="closed">Bidding Closed</option>
                            <option value="awarded">Awarded</option>
                            <option value="planning">Planning</option>
                            <option value="on_going">On Going</option>
                            <option value="handover">Handover</option>
                            <option value="selesai">Selesai (Arsip)</option>
                        </select>

                        <button
                            type="submit"
                            className="px-4 py-2 bg-logo-blue hover:bg-logo-blue-hover text-white rounded-md text-xs font-bold transition cursor-pointer"
                        >
                            Filter
                        </button>

                        {hasFilter && (
                            <Link href="/projects" className="text-xs text-slate-500 hover:text-accent underline font-semibold">
                                Reset
                            </Link>
                        )}
                    </form>

                    {canCreate && (
                        <Link
                            href="/projects/create"
                            className="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-2"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Buat Proyek Baru &rarr;</span>
                        </Link>
                    )}
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    {items.length === 0 ? (
                        <div className="col-span-full bg-surface rounded-xl border border-dashed border-slate-300">
                            <EmptyState
                                icon="folder"
                                title="Tidak ada proyek ditemukan"
                                description="Belum ada proyek yang sesuai dengan kriteria pencarian atau filter Anda saat ini."
                                actionLabel={hasFilter ? 'Reset Filter' : ''}
                                actionUrl={hasFilter ? '/projects' : ''}
                            />
                        </div>
                    ) : (
                        items.map((proj) => (
                            <div
                                key={proj.id}
                                className="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between hover:shadow-md transition"
                            >
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-3">
                                        <span className={`px-2.5 py-0.5 text-[11px] font-bold rounded-md border ${proj.status_badge?.class}`}>
                                            {proj.status_badge?.text}
                                        </span>
                                        <span className="text-xs font-extrabold text-emerald-700">
                                            {proj.budget > 0 ? formatRupiah(proj.budget) : 'Budget Bidding'}
                                        </span>
                                    </div>

                                    <h3 className="font-extrabold text-base text-logo-blue mb-1.5 leading-snug">
                                        <Link href={`/projects/${proj.id}`} className="hover:text-accent transition">
                                            {proj.title}
                                        </Link>
                                    </h3>
                                    <p className="text-xs text-slate-500 line-clamp-2 mb-4 leading-relaxed">{proj.description}</p>

                                    <div className="space-y-1.5 text-xs text-text-main bg-page p-3 rounded-lg mb-4 border border-slate-200/60">
                                        <div className="flex justify-between">
                                            <span className="text-slate-400">PO (Dosen):</span>
                                            <span className="font-semibold text-text-main">{proj.po_name}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-slate-400">Project Manager:</span>
                                            <span className="font-semibold text-text-main">{proj.pm_name}</span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span className="text-slate-400">Durasi Pengerjaan:</span>
                                            <span className="font-semibold text-text-main">
                                                {proj.estimated_duration > 0 ? `${proj.estimated_duration} Hari` : 'Ditentukan Bidding'}
                                            </span>
                                        </div>

                                        {proj.target_end_date_label && (
                                            <div className="flex justify-between items-center">
                                                <span className="text-slate-400">Target Selesai:</span>
                                                {!proj.is_terminal && proj.days_left !== null && proj.days_left < 0 ? (
                                                    <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[11px]">
                                                        {proj.target_end_date_label} (Terlewat {Math.abs(proj.days_left)}h)
                                                    </span>
                                                ) : !proj.is_terminal && proj.days_left !== null && proj.days_left <= 7 ? (
                                                    <span className="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[11px]">
                                                        {proj.target_end_date_label} ({proj.days_left === 0 ? 'Hari Ini!' : `H-${proj.days_left}`})
                                                    </span>
                                                ) : (
                                                    <span className="font-semibold text-amber-800">{proj.target_end_date_label}</span>
                                                )}
                                            </div>
                                        )}

                                        {proj.status === 'open_bidding' && proj.bidding_deadline_label && (
                                            <div
                                                className={`flex justify-between items-center font-bold pt-1 border-t border-slate-200/40 ${
                                                    proj.bid_days_left !== null && proj.bid_days_left <= 3
                                                        ? 'text-rose-600'
                                                        : 'text-brand-orange'
                                                }`}
                                            >
                                                <span>Batas Bidding:</span>
                                                <span>
                                                    {proj.bidding_deadline_label}
                                                    {proj.bid_days_left !== null && proj.bid_days_left >= 0 && proj.bid_days_left <= 3 && (
                                                        <> ({proj.bid_days_left === 0 ? 'Hari Ini' : `H-${proj.bid_days_left}`})</>
                                                    )}
                                                </span>
                                            </div>
                                        )}
                                    </div>
                                </div>

                                <div>
                                    {proj.is_involved && (
                                        <ProgressBar value={proj.overall_progress} label="Progres Pengerjaan" className="mb-4" />
                                    )}

                                    <div className="flex items-center gap-2">
                                        {proj.smart_action && (
                                            <Link
                                                href={proj.smart_action.url}
                                                className={`flex items-center justify-center gap-1.5 flex-1 py-2 text-center rounded-md font-bold text-xs active:scale-[0.98] transition ${proj.smart_action.class}`}
                                            >
                                                <span>{proj.smart_action.label}</span>
                                                <span>&rarr;</span>
                                            </Link>
                                        )}

                                        {proj.can_edit_draft && (
                                            <Link
                                                href={`/projects/${proj.id}/edit`}
                                                className="p-2 rounded-md border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white transition"
                                                title="Edit Draf Proyek"
                                            >
                                                <Edit3 className="w-4 h-4" />
                                            </Link>
                                        )}

                                        {(proj.can_delete_draft || proj.can_superadmin_delete) && (
                                            <button
                                                type="button"
                                                onClick={() => handleDelete(proj)}
                                                className="p-2 rounded-md border border-rose-200 bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition cursor-pointer shrink-0"
                                                title={proj.can_superadmin_delete ? 'Hapus Proyek (Super Admin)' : 'Hapus Draf Proyek'}
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        ))
                    )}
                </div>

                <div className="mt-4">
                    <Pagination links={projects?.links} />
                </div>
            </div>
        </AppLayout>
    );
}
