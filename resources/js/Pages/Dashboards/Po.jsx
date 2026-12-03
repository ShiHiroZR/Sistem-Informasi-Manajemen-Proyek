import React from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Edit3, Plus, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { EmptyState, ProgressBar, formatRupiah } from '../../Components/DashboardUI';

export default function PoDashboard({ stats = {}, myProjects = [], pendingProposals = [], pendingChangeRequests = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const handleDeleteProject = (proj) => {
        const msg =
            proj.status === 'draft'
                ? `Hapus draf proyek '${proj.title}'?`
                : `PERINGATAN:\nApakah Anda yakin ingin menghapus proyek '${proj.title}'?\nData proyek akan diarsipkan (soft delete).`;
        if (!window.confirm(msg)) return;
        router.delete(`/projects/${proj.id}`, { preserveScroll: true });
    };

    return (
        <AppLayout pageTitle="Dashboard Project Owner">
            <Head title="Dashboard Project Owner" />

            <div className="space-y-8">
                <div className="genesis-dot-grid flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-6 rounded-[12px] text-white">
                    <div>
                        <h2 className="font-display text-xl font-bold text-white">Selamat Datang, {user?.name}</h2>
                        <p className="text-[13px] text-white/85 mt-1 max-w-2xl leading-relaxed">
                            Anda memiliki wewenang mengelola tender proyek, menetapkan PM pemenang, menyetujui dokumen formal (Charter,
                            Kontrak, &amp; BAST), serta memantau perkembangan deliverables secara READ-ONLY.
                        </p>
                    </div>
                    <Link
                        href="/projects/create"
                        className="genesis-btn-primary inline-flex items-center gap-2 px-4 py-2.5 text-[13px] shrink-0"
                    >
                        <Plus className="w-4 h-4" />
                        <span>Buat Proyek Baru &rarr;</span>
                    </Link>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-4 gap-5">
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Total Proyek Saya</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{stats.total ?? 0}</h3>
                        <p className="text-[12px] text-text-muted mt-2">Dosen Pemilik Tender</p>
                    </div>
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Tahap Bidding</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{stats.open_bidding ?? 0}</h3>
                        <p className="text-[12px] text-text-muted mt-2">Tender sedang menerima proposal</p>
                    </div>
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Pengerjaan Aktif</p>
                        <h3 className="font-display text-2xl font-bold text-text-main mt-1">{stats.on_going ?? 0}</h3>
                        <p className="text-[12px] text-text-muted mt-2">On Going / Planning / Handover</p>
                    </div>
                    <div className="genesis-card p-5">
                        <p className="text-[11px] font-medium text-text-muted uppercase tracking-wider">Proyek Selesai</p>
                        <h3 className="font-display text-2xl font-bold text-emerald-700 mt-1">{stats.completed ?? 0}</h3>
                        <p className="text-[12px] text-text-muted mt-2">Arsip Portofolio &amp; BAST Resmi</p>
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {/* PROPOSAL MASUK */}
                    <div className="genesis-card">
                        <div className="p-4 px-5 border-b border-border flex items-center justify-between bg-page">
                            <div className="flex items-center gap-2">
                                <span className="w-2 h-2 rounded-full bg-warning animate-pulse" />
                                <h3 className="font-display font-bold text-text-main text-xs uppercase tracking-wider">
                                    Proposal Masuk Butuh Penilaian (Fase 1)
                                </h3>
                            </div>
                            <span className="px-2.5 py-0.5 text-[11px] font-medium bg-warning text-white rounded-full">
                                {pendingProposals.length}
                            </span>
                        </div>
                        <div className="divide-y divide-border max-h-80 overflow-y-auto">
                            {pendingProposals.length === 0 ? (
                                <EmptyState
                                    icon="document"
                                    title="Belum ada proposal menunggu review"
                                    description="Proposal dari calon PM pada tahap Open Bidding akan muncul di sini."
                                />
                            ) : (
                                pendingProposals.map((prop) => (
                                    <div key={prop.id} className="p-4 hover:bg-page transition">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <span className="text-[12px] font-medium text-text-muted">{prop.project_title}</span>
                                                <h4 className="font-display text-sm font-bold text-text-main mt-0.5">PM: {prop.pm_name}</h4>
                                                <p className="text-[11px] text-neutral mt-1">Diajukan: {prop.created_at_label}</p>
                                            </div>
                                            <div className="text-right shrink-0">
                                                {prop.latest_document && (
                                                    <a
                                                        href={`/documents/${prop.latest_document.id}/download`}
                                                        className="inline-flex items-center gap-1 px-2.5 py-1 text-[12px] font-medium rounded-[6px] border border-border bg-surface hover:bg-page text-text-main transition"
                                                    >
                                                        Unduh Dokumen (v{prop.latest_document.version})
                                                    </a>
                                                )}
                                                {prop.project_id && (
                                                    <Link
                                                        href={`/projects/${prop.project_id}#documents`}
                                                        className="block mt-2 text-[12px] font-medium text-primary hover:underline"
                                                    >
                                                        Cek Detail &rarr;
                                                    </Link>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    {/* PERMOHONAN PERUBAHAN CR */}
                    <div className="genesis-card">
                        <div className="p-4 px-5 border-b border-border flex items-center justify-between bg-page">
                            <div className="flex items-center gap-2">
                                <span className="w-2 h-2 rounded-full bg-primary" />
                                <h3 className="font-display font-bold text-text-main text-xs uppercase tracking-wider">
                                    Permohonan Perubahan / CR Menunggu (Fase 2)
                                </h3>
                            </div>
                            <span className="px-2.5 py-0.5 text-[11px] font-medium bg-slate-100 border border-border text-text-main rounded-full">
                                {pendingChangeRequests.length}
                            </span>
                        </div>
                        <div className="divide-y divide-border max-h-80 overflow-y-auto">
                            {pendingChangeRequests.length === 0 ? (
                                <EmptyState
                                    icon="task"
                                    title="Tidak ada permohonan CR menunggu"
                                    description="Permohonan perubahan jadwal atau dana dari PM akan muncul di sini."
                                />
                            ) : (
                                pendingChangeRequests.map((cr) => (
                                    <div key={cr.id} className="p-4 hover:bg-page transition">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <span
                                                    className={`inline-block px-2.5 py-0.5 text-[10px] font-medium uppercase rounded-full border ${
                                                        cr.type === 'budget'
                                                            ? 'bg-emerald-50 text-emerald-700 border-success/30'
                                                            : 'bg-amber-50 text-amber-800 border-warning/30'
                                                    }`}
                                                >
                                                    Perubahan {cr.type}
                                                </span>
                                                <h4 className="font-display text-[13px] font-bold text-text-main mt-1">{cr.project_title}</h4>
                                                <p className="text-[12px] text-text-muted mt-1 line-clamp-2">&ldquo;{cr.reason}&rdquo;</p>
                                                <p className="text-[11px] text-neutral mt-1">Diajukan oleh: {cr.requester_name}</p>
                                            </div>
                                            {cr.project_id && (
                                                <Link
                                                    href={`/projects/${cr.project_id}#changes`}
                                                    className="shrink-0 px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:border-primary text-primary font-medium text-[12px] transition"
                                                >
                                                    Putuskan &rarr;
                                                </Link>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>

                {/* PROYEK SAYA */}
                <div className="genesis-card">
                    <div className="p-5 border-b border-border flex items-center justify-between">
                        <div>
                            <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Proyek Kelolaan Saya</h3>
                            <p className="text-[12px] text-text-muted mt-0.5">Pantau progres deliverables dan tonggak capaian (milestone)</p>
                        </div>
                    </div>
                    <div className="divide-y divide-border">
                        {myProjects.length === 0 ? (
                            <EmptyState
                                icon="folder"
                                title="Anda belum membuat proyek"
                                description="Mulai proyek baru untuk membuka tender bidding kepada calon Project Manager."
                                actionLabel="Buat Proyek Baru"
                                actionUrl="/projects/create"
                            />
                        ) : (
                            myProjects.map((proj) => (
                                <div
                                    key={proj.id}
                                    className="p-5 hover:bg-page transition flex flex-col md:flex-row md:items-center justify-between gap-4"
                                >
                                    <div className="space-y-1">
                                        <div className="flex items-center gap-2">
                                            <span className={`px-2.5 py-0.5 text-[11px] rounded-full border ${proj.status_badge?.class}`}>
                                                {proj.status_badge?.text}
                                            </span>
                                            <span className="text-[12px] text-text-muted">Budget: {formatRupiah(proj.budget)}</span>
                                        </div>
                                        <h4 className="font-display text-base font-bold text-text-main">
                                            <Link href={`/projects/${proj.id}`} className="hover:text-primary transition">
                                                {proj.title}
                                            </Link>
                                        </h4>
                                        <p className="text-[12px] text-text-muted">
                                            PM: <strong className="text-text-main font-medium">{proj.pm_name}</strong> &bull; Durasi: {proj.estimated_duration}{' '}
                                            Hari
                                        </p>
                                    </div>

                                    <div className="flex items-center gap-4 min-w-[220px]">
                                        <ProgressBar value={proj.overall_progress} label="Progres Capaian" className="w-full" />
                                        <div className="flex items-center gap-1.5 shrink-0">
                                            {proj.status === 'draft' && (
                                                <Link
                                                    href={`/projects/${proj.id}/edit`}
                                                    className="p-2 rounded-[6px] border border-border bg-surface text-text-main hover:border-primary hover:text-primary transition"
                                                    title="Edit Draf"
                                                >
                                                    <Edit3 className="w-4 h-4" />
                                                </Link>
                                            )}
                                            <button
                                                type="button"
                                                onClick={() => handleDeleteProject(proj)}
                                                className="p-2 rounded-[6px] border border-error/40 text-error hover:bg-rose-50 transition cursor-pointer"
                                                title={proj.status === 'draft' ? 'Hapus Draf' : 'Hapus Proyek'}
                                            >
                                                <Trash2 className="w-4 h-4" />
                                            </button>
                                            <Link
                                                href={`/projects/${proj.id}`}
                                                className="px-3.5 py-2 rounded-[6px] border border-border bg-surface hover:border-primary text-primary font-medium text-[12px] transition flex items-center gap-1"
                                            >
                                                <span>Detail</span>
                                                <span>&rarr;</span>
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
