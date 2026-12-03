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
        const msg =
            proj.status === 'draft'
                ? `Apakah Anda yakin ingin menghapus draf proyek '${proj.title}'?`
                : `PERINGATAN:\nApakah Anda yakin ingin menghapus proyek '${proj.title}'?\nData proyek akan diarsipkan (soft delete).`;
        if (!window.confirm(msg)) return;
        router.delete(`/projects/${proj.id}`, { preserveScroll: true });
    };

    return (
        <AppLayout pageTitle="Daftar Proyek">
            <Head title="Daftar Proyek" />

            <div className="space-y-6">
                <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 genesis-card p-5">
                    <form onSubmit={handleFilter} className="flex flex-wrap items-center gap-3 flex-1">
                        <div className="relative flex-1 min-w-[220px]">
                            <input
                                type="text"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari judul proyek..."
                                className="w-full pl-9 pr-3 py-2 text-[13px] rounded-[6px] border border-border bg-surface"
                            />
                            <Search className="w-4 h-4 text-neutral absolute left-3 top-2.5" />
                        </div>

                        <select
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className="px-3 py-2 text-[13px] rounded-[6px] border border-border bg-surface"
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
                            className="px-4 py-2 rounded-[6px] border border-border bg-surface hover:bg-page text-text-main text-[13px] font-medium transition cursor-pointer"
                        >
                            Filter
                        </button>

                        {hasFilter && (
                            <Link href="/projects" className="text-[13px] text-text-muted hover:text-primary underline font-medium">
                                Reset
                            </Link>
                        )}
                    </form>

                    {canCreate && (
                        <Link
                            href="/projects/create"
                            className="genesis-btn-primary px-4 py-2 text-[13px] shrink-0 flex items-center gap-2"
                        >
                            <Plus className="w-4 h-4" />
                            <span>Buat Proyek Baru &rarr;</span>
                        </Link>
                    )}
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    {items.length === 0 ? (
                        <div className="col-span-full genesis-card border-dashed">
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
                                className="genesis-card-interactive p-5 flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-center justify-between gap-2 mb-3">
                                        <span className={`px-2.5 py-0.5 text-[11px] rounded-full border ${proj.status_badge?.class}`}>
                                            {proj.status_badge?.text}
                                        </span>
                                        <span className="text-[12px] font-medium text-emerald-700">
                                            {proj.budget > 0 ? formatRupiah(proj.budget) : 'Budget Bidding'}
                                        </span>
                                    </div>

                                    <h3 className="font-display font-bold text-base text-text-main mb-1.5 leading-snug">
                                        <Link href={`/projects/${proj.id}`} className="hover:text-primary transition">
                                            {proj.title}
                                        </Link>
                                    </h3>
                                    <p className="text-[13px] text-text-muted line-clamp-2 mb-4 leading-relaxed">{proj.description}</p>

                                    <div className="space-y-1.5 text-[12px] text-text-main bg-page p-3 rounded-[8px] mb-4 border border-border">
                                        <div className="flex justify-between gap-2">
                                            <span className="text-text-muted">PO (Dosen):</span>
                                            <span className="font-medium text-text-main truncate">{proj.po_name}</span>
                                        </div>
                                        <div className="flex justify-between gap-2">
                                            <span className="text-text-muted">Project Manager:</span>
                                            <span className="font-medium text-text-main truncate">{proj.pm_name}</span>
                                        </div>
                                        <div className="flex justify-between gap-2">
                                            <span className="text-text-muted">Durasi Pengerjaan:</span>
                                            <span className="font-medium text-text-main">
                                                {proj.estimated_duration > 0 ? `${proj.estimated_duration} Hari` : 'Ditentukan Bidding'}
                                            </span>
                                        </div>

                                        {proj.target_end_date_label && (
                                            <div className="flex justify-between items-center gap-2">
                                                <span className="text-text-muted">Target Selesai:</span>
                                                {!proj.is_terminal && proj.days_left !== null && proj.days_left < 0 ? (
                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-50 border border-error/30 text-error font-medium text-[11px]">
                                                        {proj.target_end_date_label} (Terlewat {Math.abs(proj.days_left)}h)
                                                    </span>
                                                ) : !proj.is_terminal && proj.days_left !== null && proj.days_left <= 7 ? (
                                                    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 border border-warning/30 text-amber-800 font-medium text-[11px]">
                                                        {proj.target_end_date_label} ({proj.days_left === 0 ? 'Hari Ini!' : `H-${proj.days_left}`})
                                                    </span>
                                                ) : (
                                                    <span className="font-medium text-text-main">{proj.target_end_date_label}</span>
                                                )}
                                            </div>
                                        )}

                                        {proj.status === 'open_bidding' && proj.bidding_deadline_label && (
                                            <div
                                                className={`flex justify-between items-center font-medium pt-1.5 border-t border-border ${
                                                    proj.bid_days_left !== null && proj.bid_days_left <= 3
                                                        ? 'text-error'
                                                        : 'text-warning'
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
                                                className={`flex items-center justify-center gap-1.5 flex-1 py-2 text-center text-[12px] transition ${proj.smart_action.class}`}
                                            >
                                                <span>{proj.smart_action.label}</span>
                                                <span>&rarr;</span>
                                            </Link>
                                        )}

                                        {proj.can_edit_draft && (
                                            <Link
                                                href={`/projects/${proj.id}/edit`}
                                                className="p-2 rounded-[6px] border border-border bg-surface text-text-main hover:border-primary hover:text-primary transition"
                                                title="Edit Draf Proyek"
                                            >
                                                <Edit3 className="w-4 h-4" />
                                            </Link>
                                        )}

                                        {proj.can_delete && (
                                            <button
                                                type="button"
                                                onClick={() => handleDelete(proj)}
                                                className="p-2 rounded-[6px] border border-error/40 text-error hover:bg-rose-50 transition cursor-pointer shrink-0"
                                                title={proj.status === 'draft' ? 'Hapus Draf Proyek' : 'Hapus Proyek'}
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
