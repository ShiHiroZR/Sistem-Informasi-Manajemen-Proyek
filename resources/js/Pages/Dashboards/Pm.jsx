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
                <div className="bg-primary p-6 rounded-xl text-white shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 className="text-xl font-black tracking-wide">Halo, {user?.name} (Project Manager)</h2>
                        <p className="text-xs text-blue-100/90 mt-1 max-w-2xl leading-relaxed">
                            Kelola seluruh siklus proyek pengerjaan: dari pengajuan tender proposal, penyusunan charter, pembagian peran anggota
                            tim, manajemen baseline jadwal &amp; Kanban, hingga serah terima BAST resmi.
                        </p>
                    </div>
                    <div className="flex items-center gap-3 shrink-0">
                        <Link
                            href="/projects?status=open_bidding"
                            className="px-4 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5"
                        >
                            <span>Lihat Proyek Bidding</span>
                            <span>&rarr;</span>
                        </Link>
                    </div>
                </div>

                <div>
                    <div className="flex items-center justify-between mb-4">
                        <div>
                            <h3 className="text-base font-extrabold text-logo-blue uppercase tracking-wider">Proyek yang Anda Pimpin</h3>
                            <p className="text-xs text-slate-500">Proyek aktif di mana Anda dipercaya sebagai Project Manager</p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {myLedProjects.length === 0 ? (
                            <div className="col-span-2 bg-surface rounded-xl border border-dashed border-slate-300">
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
                                    className="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs flex flex-col justify-between"
                                >
                                    <div>
                                        <div className="flex items-center justify-between gap-2 mb-2">
                                            <span className={`px-2.5 py-0.5 text-xs font-bold rounded-md border ${proj.status_badge?.class}`}>
                                                {proj.status_badge?.text}
                                            </span>
                                            <span className="text-xs font-extrabold text-emerald-700">{formatRupiah(proj.budget)}</span>
                                        </div>

                                        <h4 className="text-lg font-extrabold text-logo-blue mb-1">
                                            <Link href={`/projects/${proj.id}`} className="hover:text-accent transition">
                                                {proj.title}
                                            </Link>
                                        </h4>
                                        <p className="text-xs text-slate-500 mb-4">
                                            Product Owner (Dosen): <strong className="text-text-main">{proj.po_name}</strong>
                                        </p>

                                        <ProgressBar value={proj.overall_progress} label="Progres Capaian Task" className="mb-5" />

                                        <div className="grid grid-cols-2 gap-2 text-xs text-text-main mb-4 bg-page p-3 rounded-lg border border-slate-200/60">
                                            {(proj.checklist || []).map((item, idx) => (
                                                <div key={idx} className="flex items-center gap-1.5">
                                                    {item.ok ? (
                                                        <>
                                                            <span className="w-4 h-4 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                                                <Check className="w-2.5 h-2.5" strokeWidth={3} />
                                                            </span>
                                                            <span className="text-emerald-700 font-bold">{item.label}</span>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <span className="w-4 h-4 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                                                                <Clock className="w-2.5 h-2.5" />
                                                            </span>
                                                            <span className="text-slate-600">{item.label}</span>
                                                        </>
                                                    )}
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    {proj.smart_action && (
                                        <div className="pt-3 border-t border-slate-100 space-y-1">
                                            <Link
                                                href={proj.smart_action.url}
                                                className={`w-full py-2.5 px-4 text-center rounded-lg font-bold text-xs active:scale-[0.98] transition flex items-center justify-center gap-2 ${proj.smart_action.class}`}
                                            >
                                                <span>{proj.smart_action.label}</span>
                                                <span>&rarr;</span>
                                            </Link>
                                            {proj.smart_action.hint && (
                                                <p className="text-[10px] text-slate-400 text-center">{proj.smart_action.hint}</p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            ))
                        )}
                    </div>
                </div>

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Riwayat Proposal Bidding Saya</h3>
                                <p className="text-xs text-slate-500">Proposal yang Anda ajukan ke PO Dosen</p>
                            </div>
                            <span className="px-2.5 py-0.5 text-xs font-bold bg-page text-slate-700 rounded-full border">{myProposals.length}</span>
                        </div>
                        <div className="divide-y divide-slate-100">
                            {myProposals.length === 0 ? (
                                <EmptyState
                                    icon="document"
                                    title="Belum ada proposal diajukan"
                                    description="Riwayat pengajuan proposal bidding Anda akan tampil di sini."
                                />
                            ) : (
                                myProposals.map((prop) => (
                                    <div key={prop.id} className="p-4 hover:bg-slate-50 transition">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h4 className="text-sm font-bold text-text-main">{prop.project_title}</h4>
                                                <p className="text-xs text-slate-500 mt-0.5">PO: {prop.po_name}</p>
                                                {prop.score !== null && prop.score !== undefined && (
                                                    <div className="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-primary/10 text-primary text-xs font-black">
                                                        Skor PO: {prop.score} / 100
                                                    </div>
                                                )}
                                                {prop.notes && (
                                                    <p className="text-xs text-slate-600 mt-1.5 italic bg-page p-2 rounded-md border border-slate-200/60">
                                                        Catatan Anda: &ldquo;{prop.notes}&rdquo;
                                                    </p>
                                                )}
                                                {prop.po_notes && (
                                                    <p className="text-xs text-amber-900 mt-1.5 bg-amber-50 p-2 rounded-md border border-amber-200/80">
                                                        Catatan PO: &ldquo;{prop.po_notes}&rdquo;
                                                    </p>
                                                )}
                                            </div>
                                            <div className="text-right shrink-0">
                                                <span
                                                    className={`px-2.5 py-0.5 text-xs font-bold rounded-md border capitalize ${
                                                        PROPOSAL_STATUS_BADGE[prop.status] || PROPOSAL_STATUS_BADGE.submitted
                                                    }`}
                                                >
                                                    {prop.status}
                                                </span>
                                                {prop.project_id && (
                                                    <Link
                                                        href={`/projects/${prop.project_id}#documents`}
                                                        className="block mt-3 text-xs font-bold text-accent hover:underline"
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

                    <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between bg-page">
                            <div>
                                <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proyek Open Bidding Tersedia</h3>
                                <p className="text-xs text-slate-500">
                                    {canSubmitAnyBidding
                                        ? 'Unduh template proposal dan ajukan tawaran'
                                        : 'Daftar tender terbuka (hanya lihat — Anda sedang aktif di proyek)'}
                                </p>
                            </div>
                        </div>
                        <div className="divide-y divide-slate-100">
                            {availableBiddings.length === 0 ? (
                                <EmptyState
                                    icon="folder"
                                    title="Tidak ada proyek open bidding baru"
                                    description="Saat ini belum ada tender proyek baru yang terbuka."
                                />
                            ) : (
                                availableBiddings.map((bidding) => (
                                    <div key={bidding.id} className="p-4 hover:bg-slate-50 transition flex items-center justify-between gap-4">
                                        <div>
                                            <h4 className="text-sm font-bold text-text-main">{bidding.title}</h4>
                                            <p className="text-xs text-slate-500 mt-0.5">
                                                PO: {bidding.po_name} &bull; Budget:{' '}
                                                <strong className="text-emerald-700">
                                                    {bidding.budget > 0 ? formatRupiah(bidding.budget) : 'Budget Bidding'}
                                                </strong>
                                            </p>
                                            {bidding.bidding_deadline_label && (
                                                <p
                                                    className={`text-[11px] font-bold mt-1 ${
                                                        bidding.bid_days !== null && bidding.bid_days <= 3
                                                            ? 'text-rose-600'
                                                            : 'text-brand-orange'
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
                                                className="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover active:scale-95 text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1"
                                            >
                                                <span>Kirim Proposal &rarr;</span>
                                            </Link>
                                        ) : (
                                            <Link
                                                href={`/projects/${bidding.id}`}
                                                className="px-3.5 py-2 rounded-md border border-accent text-accent hover:bg-accent hover:text-white active:scale-95 font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1"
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
