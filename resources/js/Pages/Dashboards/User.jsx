import React from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import { EmptyState, PROPOSAL_STATUS_BADGE, formatRupiah } from '../../Components/DashboardUI';

export default function UserDashboard({ openBiddings = [], myProposals = [], pendingInvites = [], completedProjects = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;

    return (
        <AppLayout pageTitle="Dashboard User - DISVA SIM Manajemen Proyek">
            <Head title="Dashboard User" />

            <div className="space-y-8">
                <div className="genesis-dot-grid p-6 md:p-8 rounded-[12px] text-white relative overflow-hidden">
                    <div className="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div>
                            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-white text-xs font-medium border border-white/20 mb-3">
                                <span className="w-2 h-2 rounded-full bg-warning animate-pulse" />
                                Peran Saat Ini: User
                            </div>
                            <h2 className="font-display text-2xl font-bold text-white">Halo, {user?.name}!</h2>
                            <p className="text-[13px] text-white/85 mt-1 max-w-2xl leading-relaxed">
                                Sistem Manajemen Proyek TEFA DISVA menerapkan peran dinamis berbasis siklus proyek. Anda dapat mengajukan proposal
                                pada proyek terbuka untuk menjadi <strong className="font-medium text-white">Project Manager</strong>, atau menerima undangan dari PM untuk bergabung
                                sebagai <strong className="font-medium text-white">Anggota Tim Pengembang</strong>.
                            </p>
                        </div>
                        <div className="flex items-center gap-3 shrink-0">
                            <Link
                                href="/projects?status=open_bidding"
                                className="genesis-btn-primary px-5 py-2.5 text-[13px] flex items-center gap-2"
                            >
                                <span>Lihat Proyek Bidding &rarr;</span>
                            </Link>
                        </div>
                    </div>

                    <div className="mt-6 pt-6 border-t border-white/15 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div className="bg-white/10 rounded-[8px] p-3 border border-white/15">
                            <div className="flex items-center gap-2 font-medium text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-warning text-white flex items-center justify-center text-[10px] font-bold">
                                    1
                                </span>
                                <span>User</span>
                            </div>
                            <p className="text-[11px] text-white/80">Status awal saat mendaftar akun atau saat belum memegang proyek aktif.</p>
                        </div>
                        <div className="bg-white/10 rounded-[8px] p-3 border border-white/15">
                            <div className="flex items-center gap-2 font-medium text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-success text-white flex items-center justify-center text-[10px] font-bold">
                                    2
                                </span>
                                <span>Menjadi PM</span>
                            </div>
                            <p className="text-[11px] text-white/80">Ajukan proposal pengerjaan. Jika dipilih oleh PO, peran Anda otomatis naik menjadi PM.</p>
                        </div>
                        <div className="bg-white/10 rounded-[8px] p-3 border border-white/15">
                            <div className="flex items-center gap-2 font-medium text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-primary text-white flex items-center justify-center text-[10px] font-bold">
                                    3
                                </span>
                                <span>Menjadi Tim</span>
                            </div>
                            <p className="text-[11px] text-white/80">
                                Diundang oleh PM dan menyetujui kontrak kerja &rarr; peran otomatis naik jadi Anggota Tim.
                            </p>
                        </div>
                        <div className="bg-white/10 rounded-[8px] p-3 border border-white/15">
                            <div className="flex items-center gap-2 font-medium text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-white/25 text-white flex items-center justify-center text-[10px] font-bold">
                                    4
                                </span>
                                <span>Proyek Selesai</span>
                            </div>
                            <p className="text-[11px] text-white/80">Saat serah terima BAST disetujui, PM &amp; seluruh tim kembali menjadi User.</p>
                        </div>
                    </div>
                </div>

                {pendingInvites.length > 0 && (
                    <div className="bg-amber-50/70 border border-warning/35 rounded-[12px] p-6">
                        <div className="flex items-center gap-2 mb-2">
                            <span className="w-2 h-2 rounded-full bg-warning animate-pulse" />
                            <h3 className="font-display font-bold text-amber-900 text-base">
                                Undangan Bergabung ke Tim Proyek ({pendingInvites.length})
                            </h3>
                        </div>
                        <p className="text-[13px] text-amber-900/90 mb-4">
                            Project Manager telah mengundang Anda untuk bergabung ke dalam tim pengerjaan proyek TEFA. Silakan tinjau berkas
                            kontrak kerja dan putuskan keikutsertaan Anda:
                        </p>

                        <div className="space-y-3">
                            {pendingInvites.map((inv) => (
                                <div
                                    key={inv.id}
                                    className="genesis-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                >
                                    <div>
                                        <span className="px-2.5 py-0.5 text-[11px] font-medium bg-slate-100 border border-border text-text-main rounded-full">
                                            Peran: {inv.role_in_project}
                                        </span>
                                        <h4 className="font-display text-sm font-bold text-text-main mt-1.5">{inv.project_title}</h4>
                                        <p className="text-[12px] text-text-muted">
                                            PM: <strong className="text-text-main font-medium">{inv.pm_name}</strong> &bull; PO:{' '}
                                            <strong className="text-text-main font-medium">{inv.po_name}</strong>
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2 shrink-0">
                                        {inv.contract_url && (
                                            <a
                                                href={inv.contract_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:bg-page text-text-main font-medium text-[12px] transition"
                                            >
                                                Unduh Kontrak
                                            </a>
                                        )}
                                        <Link
                                            href={`/team-invites/${inv.id}`}
                                            className="genesis-btn-primary px-4 py-1.5 text-[12px] flex items-center gap-1"
                                        >
                                            <span>Tinjau &amp; Putuskan &rarr;</span>
                                        </Link>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div className="genesis-card">
                        <div className="p-5 border-b border-border flex items-center justify-between bg-page">
                            <div>
                                <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Proposal Bidding Anda</h3>
                                <p className="text-[12px] text-text-muted mt-0.5">Pengajuan diri Anda sebagai calon Project Manager</p>
                            </div>
                            <span className="px-2.5 py-0.5 text-[11px] font-medium bg-surface text-text-muted rounded-full border border-border">
                                {myProposals.length}
                            </span>
                        </div>

                        <div className="divide-y divide-border">
                            {myProposals.length === 0 ? (
                                <EmptyState
                                    icon="document"
                                    title="Belum ada proposal bidding"
                                    description="Pilih salah satu proyek terbuka di sebelah kanan untuk mulai mengajukan diri sebagai PM."
                                />
                            ) : (
                                myProposals.map((prop) => (
                                    <div key={prop.id} className="p-4 hover:bg-page transition">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h4 className="font-display text-sm font-bold text-text-main">{prop.project_title}</h4>
                                                <p className="text-[12px] text-text-muted mt-0.5">PO Dosen: {prop.po_name}</p>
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
                                                        Lihat Status &rarr;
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
                                <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider">Proyek Bidding Terbuka</h3>
                                <p className="text-[12px] text-text-muted mt-0.5">Ajukan proposal untuk menjadi Project Manager</p>
                            </div>
                            <span className="px-2.5 py-0.5 text-[11px] font-medium bg-warning text-white rounded-full">
                                {openBiddings.length}
                            </span>
                        </div>

                        <div className="divide-y divide-border">
                            {openBiddings.length === 0 ? (
                                <EmptyState
                                    icon="folder"
                                    title="Belum ada proyek open bidding"
                                    description="Saat ini belum ada proyek baru yang membuka tender penawaran."
                                />
                            ) : (
                                openBiddings.map((bidding) => (
                                    <div
                                        key={bidding.id}
                                        className="p-4 hover:bg-page transition flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                    >
                                        <div>
                                            <h4 className="font-display text-sm font-bold text-text-main">{bidding.title}</h4>
                                            <p className="text-[12px] text-text-muted mt-0.5">
                                                PO: <strong className="text-text-main font-medium">{bidding.po_name}</strong> &bull; Budget:{' '}
                                                <strong className="text-emerald-700 font-medium">{formatRupiah(bidding.budget)}</strong>
                                            </p>
                                            {bidding.bidding_deadline_label && (
                                                <p className="text-[11px] text-warning font-medium mt-1">
                                                    Batas Pengajuan: {bidding.bidding_deadline_label}
                                                </p>
                                            )}
                                        </div>
                                        <Link
                                            href={`/projects/${bidding.id}#bidding-form-wrapper`}
                                            className="genesis-btn-primary px-3.5 py-2 text-[12px] shrink-0 flex items-center justify-center gap-1"
                                        >
                                            <span>Ajukan Jadi PM &rarr;</span>
                                        </Link>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>

                {completedProjects.length > 0 && (
                    <div className="genesis-card p-6">
                        <h3 className="font-display font-bold text-text-main text-sm uppercase tracking-wider mb-1">
                            Riwayat Portofolio Proyek Selesai
                        </h3>
                        <p className="text-[12px] text-text-muted mb-4">Proyek yang telah berhasil Anda selesaikan sebelumnya bersama tim:</p>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {completedProjects.map((cp) => (
                                <div
                                    key={cp.id}
                                    className="p-4 rounded-[8px] border border-success/30 bg-emerald-50/30 flex items-center justify-between gap-4"
                                >
                                    <div>
                                        <span className="px-2.5 py-0.5 text-[10px] font-medium rounded-full bg-emerald-50 border border-success/30 text-emerald-700 uppercase">
                                            Selesai (BAST Approved)
                                        </span>
                                        <h4 className="font-display text-sm font-bold text-text-main mt-1.5">{cp.title}</h4>
                                        <p className="text-[12px] text-text-muted">Peran: {cp.role_label}</p>
                                    </div>
                                    <Link
                                        href={`/projects/${cp.id}`}
                                        className="px-3 py-1.5 rounded-[6px] bg-surface border border-border hover:bg-page text-[12px] font-medium text-text-main transition shrink-0"
                                    >
                                        Lihat Arsip &rarr;
                                    </Link>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
