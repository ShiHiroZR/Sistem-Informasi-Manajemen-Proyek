import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { Check, Clock } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { EmptyState, ProgressBar, PROPOSAL_STATUS_BADGE, formatRupiah } from '../../Components/DashboardUI';

export default function PmDashboard({
    myLedProjects = [],
    availableBiddings = [],
    myProposals = [],
    canSubmitAnyBidding = false,
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    return (
        <AppLayout pageTitle="Dashboard Project Manager">
            <Head title="Dashboard Project Manager" />

            <div className="space-y-8">
                <div className="genesis-dot-grid p-6 rounded-[12px] text-white flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 className="font-display text-xl font-bold text-white">Halo, {user?.name} (Project Manager)</h2>
                        <p className="text-[13px] text-white/85 mt-1 max-w-2xl leading-relaxed">
                            Kelola seluruh siklus proyek pengerjaan: dari pengajuan tender proposal, penyusunan charter, pembagian peran anggota
                            tim, manajemen baseline &amp; papan jadwal, hingga serah terima BAST resmi.
                        </p>
                    </div>
                    <div className="flex items-center gap-3 shrink-0">
                        <Link
                            href="/projects?status=open_bidding"
                            className="genesis-btn-primary px-4 py-2.5 text-[13px] flex items-center gap-1.5"
                        >
                            <span>Lihat Proyek Bidding</span>
                            <span>&rarr;</span>
                        </Link>
                    </div>
                </div>

                <div>
                    <div className="flex items-center justify-between mb-4">
                        <div>
                            <h3 className="font-display text-base font-bold text-text-main uppercase tracking-wider">Proyek yang Anda Pimpin</h3>
                            <p className="text-[13px] text-text-muted mt-0.5">Proyek aktif di mana Anda dipercaya sebagai Project Manager</p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {myLedProjects.length === 0 ? (
                            <div className="col-span-2 genesis-card border-dashed">
                                <EmptyState
                                    icon="folder"
                                    title="Belum ada proyek aktif yang Anda pimpin"
                                    description="Silakan ajukan proposal pada proyek yang sedang membuka tender (Open Bidding)."
                                    actionLabel="Cari Proyek Bidding"
                                    actionUrl="/projects?status=open_bidding"
                                />
                            </div>
                        ) : (
                            myLedProjects.map((proj) => (
                                <div
                                    key={proj.id}
                                    className="genesis-card-interactive p-6 flex flex-col justify-between"
                                >
                                    <div>
                                        <div className="flex items-center justify-between gap-2 mb-2.5">
                                            <span className={`px-2.5 py-0.5 text-[11px] rounded-full border ${proj.status_badge?.class}`}>
                                                {proj.status_badge?.text}
                                            </span>
                                            <span className="text-[13px] font-medium text-emerald-700">{formatRupiah(proj.budget)}</span>
                                        </div>

                                        <h4 className="font-display text-lg font-bold text-text-main mb-1">
                                            <Link href={`/projects/${proj.id}`} className="hover:text-primary transition">
                                                {proj.title}
                                            </Link>
                                        </h4>
                                        <p className="text-[12px] text-text-muted mb-4">
                                            Product Owner (Dosen): <strong className="text-text-main font-medium">{proj.po_name}</strong>
                                        </p>

                                        <ProgressBar value={proj.overall_progress} label="Progres Capaian Task" className="mb-5" />

                                        <div className="grid grid-cols-2 gap-2 text-[12px] text-text-main mb-4 bg-page p-3 rounded-[8px] border border-border">
                                            {(proj.checklist || []).map((item, idx) => (
                                                <div key={idx} className="flex items-center gap-1.5">
                                                    {item.ok ? (
                                                        <>
                                                            <span className="w-4 h-4 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                                                <Check className="w-2.5 h-2.5" strokeWidth={2.5} />
                                                            </span>
                                                            <span className="text-emerald-700 font-medium">{item.label}</span>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <span className="w-4 h-4 rounded-full bg-amber-100 text-warning flex items-center justify-center shrink-0">
                                                                <Clock className="w-2.5 h-2.5" />
                                                            </span>
                                                            <span className="text-text-muted">{item.label}</span>
                                                        </>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    {proj.smart_action && (
                                        <div className="pt-3 border-t border-border space-y-1.5">
                                            <Link
                                                href={proj.smart_action.url}
                                                className={`w-full py-2.5 px-4 text-center text-[13px] transition flex items-center justify-center gap-2 ${proj.smart_action.class}`}
                                            >
                                                <span>{proj.smart_action.label}</span>
                                                <span>&rarr;</span>
                                            </Link>
                                            {proj.smart_action.hint && (
                                                <p className="text-[11px] text-neutral text-center">{proj.smart_action.hint}</p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div className="genesis-card">
                        <div className="p-5 border-b border-border flex items-center justify-between">
                            <div>
                                <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Riwayat Proposal Bidding Saya</h3>
                                <p className="text-[12px] text-text-muted mt-0.5">Proposal yang Anda ajukan ke PO Dosen</p>
                            </div>
                            <span className="px-2.5 py-0.5 text-[11px] font-medium bg-slate-100 text-text-muted rounded-full border border-border">
                                {myProposals.length}
                            </span>
                        </div>
                        <div className="divide-y divide-border">
                            {myProposals.length === 0 ? (
                                <EmptyState
                                    icon="document"
                                    title="Belum ada proposal diajukan"
                                    description="Riwayat pengajuan proposal bidding Anda akan tampil di sini."
                                />
                            ) : (
                                myProposals.map((prop) => (
                                    <div key={prop.id} className="p-4 hover:bg-page transition">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h4 className="font-display text-sm font-bold text-text-main">{prop.project_title}</h4>
                                                <p className="text-[12px] text-text-muted mt-0.5">PO: {prop.po_name}</p>
                                                {prop.score !== null && prop.score !== undefined && (
                                                    <div className="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 border border-border text-text-main text-[11px] font-medium">
                                                        Skor PO: {prop.score} / 100
                                                    </div>
                                                )}
                                                {prop.notes && (
                                                    <p className="text-[12px] text-text-muted mt-1.5 italic bg-page p-2.5 rounded-[6px] border border-border">
                                                        Catatan Anda: &ldquo;{prop.notes}&rdquo;
                                                    </p>
                                                )}
                                                {prop.po_notes && (
                                                    <p className="text-[12px] text-amber-900 mt-1.5 bg-amber-50 p-2.5 rounded-[6px] border border-warning/30">
                                                        Catatan PO: &ldquo;{prop.po_notes}&rdquo;
                                                    </p>
                                                )}
                                            </div>
                                            <div className="text-right shrink-0">
                                                <span
                                                    className={`px-2.5 py-0.5 text-[11px] font-medium border capitalize ${
                                                        PROPOSAL_STATUS_BADGE[prop.status] || PROPOSAL_STATUS_BADGE.submitted
                                                    }`}
                                                >
                                                    {prop.status}
                                                </span>
                                                {prop.project_id && (
                                                    <Link
                                                        href={`/projects/${prop.project_id}#documents`}
                                                        className="block mt-3 text-[12px] font-medium text-primary hover:underline"
                                                    >
                                                        Buka Dokumen &rarr;
                                                    </Link>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    <div className="genesis-card">
                        <div className="p-5 border-b border-border flex items-center justify-between bg-page">
                            <div>
                                <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Proyek Open Bidding Tersedia</h3>
                                <p className="text-[12px] text-text-muted mt-0.5">
                                    {canSubmitAnyBidding
                                        ? 'Unduh template proposal dan ajukan tawaran'
                                        : 'Daftar tender terbuka (hanya lihat — Anda sedang aktif di proyek)'}
                                </p>
                            </div>
                        </div>
                        <div className="divide-y divide-border">
                            {availableBiddings.length === 0 ? (
                                <EmptyState
                                    icon="folder"
                                    title="Tidak ada proyek open bidding baru"
                                    description="Saat ini belum ada tender proyek baru yang terbuka."
                                />
                            ) : (
                                availableBiddings.map((bidding) => (
                                    <div key={bidding.id} className="p-4 hover:bg-page transition flex items-center justify-between gap-4">
                                        <div>
                                            <h4 className="font-display text-sm font-bold text-text-main">{bidding.title}</h4>
                                            <p className="text-[12px] text-text-muted mt-0.5">
                                                PO: {bidding.po_name} &bull; Budget:{' '}
                                                <strong className="text-emerald-700 font-medium">
                                                    {bidding.budget > 0 ? formatRupiah(bidding.budget) : 'Budget Bidding'}
                                                </strong>
                                            </p>
                                            {bidding.bidding_deadline_label && (
                                                <p
                                                    className={`text-[11px] font-medium mt-1 ${
                                                        bidding.bid_days !== null && bidding.bid_days <= 3
                                                            ? 'text-error'
                                                            : 'text-warning'
                                                    }`}
                                                >
                                                    Batas Bidding: {bidding.bidding_deadline_label}
                                                    {bidding.bid_days !== null && bidding.bid_days >= 0 && bidding.bid_days <= 3 && (
                                                        <> ({bidding.bid_days === 0 ? 'Hari Ini' : `H-${bidding.bid_days}`})</>
                                                    )}
                                                </p>
                                            )}
                                        </div>
                                        {bidding.can_submit_bidding ? (
                                            <Link
                                                href={`/projects/${bidding.id}#bidding-form-wrapper`}
                                                className="genesis-btn-primary px-3.5 py-2 text-[12px] shrink-0 flex items-center gap-1"
                                            >
                                                <span>Kirim Proposal &rarr;</span>
                                            </Link>
                                        ) : (
                                            <Link
                                                href={`/projects/${bidding.id}`}
                                                className="px-3.5 py-2 rounded-[6px] border border-border bg-surface hover:border-primary text-primary font-medium text-[12px] transition shrink-0 flex items-center gap-1"
                                            >
                                                <span>Lihat Detail &rarr;</span>
                                            </Link>
                                        )}
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
