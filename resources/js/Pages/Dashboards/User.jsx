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
                <div className="bg-primary p-6 md:p-8 rounded-2xl text-white shadow-xs relative overflow-hidden">
                    <div className="absolute -right-12 -top-12 w-64 h-64 bg-accent/20 rounded-full blur-3xl pointer-events-none" />
                    <div className="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div>
                            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-amber-400/20 text-amber-200 text-xs font-bold border border-amber-300/30 mb-3">
                                <span className="w-2 h-2 rounded-full bg-brand-orange animate-pulse" />
                                Peran Saat Ini: User
                            </div>
                            <h2 className="text-2xl font-black tracking-wide">Halo, {user?.name}!</h2>
                            <p className="text-xs text-blue-100/90 mt-1 max-w-2xl leading-relaxed">
                                Sistem Manajemen Proyek TEFA DISVA menerapkan peran dinamis berbasis siklus proyek. Anda dapat mengajukan proposal
                                pada proyek terbuka untuk menjadi <strong>Project Manager</strong>, atau menerima undangan dari PM untuk bergabung
                                sebagai <strong>Anggota Tim Pengembang</strong>.
                            </p>
                        </div>
                        <div className="flex items-center gap-3 shrink-0">
                            <Link
                                href="/projects?status=open_bidding"
                                className="px-5 py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-sm transition flex items-center gap-2"
                            >
                                <span>Lihat Proyek Bidding &rarr;</span>
                            </Link>
                        </div>
                    </div>

                    <div className="mt-6 pt-6 border-t border-white/15 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div className="bg-white/10 rounded-lg p-3 border border-white/10">
                            <div className="flex items-center gap-2 font-bold text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[10px] font-black">
                                    1
                                </span>
                                <span>User</span>
                            </div>
                            <p className="text-[11px] text-blue-100/80">Status awal saat mendaftar akun atau saat belum memegang proyek aktif.</p>
                        </div>
                        <div className="bg-white/10 rounded-lg p-3 border border-white/10">
                            <div className="flex items-center gap-2 font-bold text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-black">
                                    2
                                </span>
                                <span>Menjadi PM</span>
                            </div>
                            <p className="text-[11px] text-blue-100/80">Ajukan proposal pengerjaan. Jika dipilih oleh PO, peran Anda otomatis naik menjadi PM.</p>
                        </div>
                        <div className="bg-white/10 rounded-lg p-3 border border-white/10">
                            <div className="flex items-center gap-2 font-bold text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-purple-500 text-white flex items-center justify-center text-[10px] font-black">
                                    3
                                </span>
                                <span>Menjadi Tim</span>
                            </div>
                            <p className="text-[11px] text-blue-100/80">
                                Diundang oleh PM dan menyetujui kontrak kerja &rarr; peran otomatis naik jadi Anggota Tim.
                            </p>
                        </div>
                        <div className="bg-white/10 rounded-lg p-3 border border-white/10">
                            <div className="flex items-center gap-2 font-bold text-white mb-1">
                                <span className="w-5 h-5 rounded-full bg-blue-400 text-white flex items-center justify-center text-[10px] font-black">
                                    4
                                </span>
                                <span>Proyek Selesai</span>
                            </div>
                            <p className="text-[11px] text-blue-100/80">Saat serah terima BAST disetujui, PM &amp; seluruh tim kembali menjadi User.</p>
                        </div>
                    </div>
                </div>

                {pendingInvites.length > 0 && (
                    <div className="bg-orange-50/80 border border-brand-orange/40 rounded-xl p-6 shadow-xs">
                        <div className="flex items-center gap-2 mb-2">
                            <span className="w-2.5 h-2.5 rounded-full bg-brand-orange animate-pulse" />
                            <h3 className="font-black text-brand-orange text-base">
                                Undangan Bergabung ke Tim Proyek ({pendingInvites.length})
                            </h3>
                        </div>
                        <p className="text-xs text-slate-700 mb-4">
                            Project Manager telah mengundang Anda untuk bergabung ke dalam tim pengerjaan proyek TEFA. Silakan tinjau berkas
                            kontrak kerja dan putuskan keikutsertaan Anda:
                        </p>

                        <div className="space-y-3">
                            {pendingInvites.map((inv) => (
                                <div
                                    key={inv.id}
                                    className="bg-surface p-4 rounded-lg border border-brand-orange/30 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                >
                                    <div>
                                        <span className="px-2 py-0.5 text-[11px] font-bold bg-primary/10 text-primary rounded-md">
                                            Peran: {inv.role_in_project}
                                        </span>
                                        <h4 className="text-sm font-extrabold text-logo-blue mt-1">{inv.project_title}</h4>
                                        <p className="text-xs text-slate-500">
                                            PM: <strong className="text-text-main">{inv.pm_name}</strong> &bull; PO:{' '}
                                            <strong className="text-text-main">{inv.po_name}</strong>
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2 shrink-0">
                                        {inv.contract_url && (
                                            <a
                                                href={inv.contract_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="px-3 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition"
                                            >
                                                Unduh Kontrak
                                            </a>
                                        )}
                                        <Link
                                            href={`/team-invites/${inv.id}`}
                                            className="px-4 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1"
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
                    <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between bg-page">
                            <div>
                                <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proposal Bidding Anda</h3>
                                <p className="text-xs text-slate-500">Pengajuan diri Anda sebagai calon Project Manager</p>
                            </div>
                            <span className="px-2.5 py-0.5 text-xs font-bold bg-surface text-slate-700 rounded-full border border-slate-200">
                                {myProposals.length}
                            </span>
                        </div>

                        <div className="divide-y divide-slate-100">
                            {myProposals.length === 0 ? (
                                <EmptyState
                                    icon="document"
                                    title="Belum ada proposal bidding"
                                    description="Pilih salah satu proyek terbuka di sebelah kanan untuk mulai mengajukan diri sebagai PM."
                                />
                            ) : (
                                myProposals.map((prop) => (
                                    <div key={prop.id} className="p-4 hover:bg-slate-50 transition">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <h4 className="text-sm font-bold text-text-main">{prop.project_title}</h4>
                                                <p className="text-xs text-slate-500 mt-0.5">PO Dosen: {prop.po_name}</p>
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

                    <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <div className="p-5 border-b border-slate-100 flex items-center justify-between bg-page">
                            <div>
                                <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider">Proyek Bidding Terbuka</h3>
                                <p className="text-xs text-slate-500">Ajukan proposal untuk menjadi Project Manager</p>
                            </div>
                            <span className="px-2.5 py-0.5 text-xs font-bold bg-accent text-white rounded-full">
                                {openBiddings.length}
                            </span>
                        </div>

                        <div className="divide-y divide-slate-100">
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
                                        className="p-4 hover:bg-slate-50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                                    >
                                        <div>
                                            <h4 className="text-sm font-bold text-text-main">{bidding.title}</h4>
                                            <p className="text-xs text-slate-500 mt-0.5">
                                                PO: <strong className="text-text-main">{bidding.po_name}</strong> &bull; Budget:{' '}
                                                <strong className="text-emerald-700">{formatRupiah(bidding.budget)}</strong>
                                            </p>
                                            {bidding.bidding_deadline_label && (
                                                <p className="text-[11px] text-brand-orange font-bold mt-1">
                                                    Batas Pengajuan: {bidding.bidding_deadline_label}
                                                </p>
                                            )}
                                        </div>
                                        <Link
                                            href={`/projects/${bidding.id}#bidding-form-wrapper`}
                                            className="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center justify-center gap-1"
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
                    <div className="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs">
                        <h3 className="font-extrabold text-logo-blue text-sm uppercase tracking-wider mb-1">
                            Riwayat Portofolio Proyek Selesai
                        </h3>
                        <p className="text-xs text-slate-500 mb-4">Proyek yang telah berhasil Anda selesaikan sebelumnya bersama tim:</p>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {completedProjects.map((cp) => (
                                <div
                                    key={cp.id}
                                    className="p-4 rounded-lg border border-emerald-200 bg-emerald-50/30 flex items-center justify-between gap-4"
                                >
                                    <div>
                                        <span className="px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 text-emerald-800 uppercase">
                                            Selesai (BAST Approved)
                                        </span>
                                        <h4 className="text-sm font-bold text-text-main mt-1">{cp.title}</h4>
                                        <p className="text-xs text-slate-500">Peran: {cp.role_label}</p>
                                    </div>
                                    <Link
                                        href={`/projects/${cp.id}`}
                                        className="px-3 py-1.5 rounded-md bg-white border border-slate-300 hover:bg-slate-50 text-xs font-bold text-slate-700 transition shrink-0"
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
