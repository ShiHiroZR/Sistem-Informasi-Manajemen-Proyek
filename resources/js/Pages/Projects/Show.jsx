import React, { useEffect, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, ChevronLeft, Download, Edit3, Info, MessageSquare, FileText, ArrowLeftRight, Trash2, Users } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import BaselineHistoryModal from '../../Components/BaselineHistoryModal';
import { EmptyState, ProgressBar, formatRupiah } from '../../Components/DashboardUI';
import { CandidateBiddingSection, MyProposalStatusCard, PoTenderBoard } from '../../Components/Projects/BiddingSection';
import DocumentHubTab from '../../Components/Projects/DocumentHubTab';
import ChangeRequestTab from '../../Components/Projects/ChangeRequestTab';
import CommentsTab from '../../Components/Projects/CommentsTab';

export default function ProjectsShow({
    project,
    proposals = [],
    myProposal = null,
    changeRequests = [],
    scheduleVersions = [],
    activeBaselineLabel = null,
    activeDocSection = 'proposal',
    headerAction = null,
    charterTemplate = null,
    kontrakTemplate = null,
    bastTemplate = null,
    allProposalTemplates = [],
    availableUsersForTeam = [],
    permissions = {},
}) {
    const { auth, errors = {} } = usePage().props;
    const currentUser = auth?.user;

    const isBiddingOpen = project.status === 'open_bidding';
    const isInvolved = Boolean(permissions.is_involved);
    const showFullTabs = Boolean(permissions.show_full_tabs);

    const hasCrErrors = [
        'type',
        'reason',
        'amount',
        'change_kind',
        'attachment',
        'proposed_duration',
        'proposed_target_end_date',
        'milestone_changes',
    ].some((k) => Boolean(errors[k]));

    const resolveInitialState = () => {
        if (hasCrErrors && showFullTabs) {
            return { tab: 'changes', doc: activeDocSection, openBidding: false };
        }
        if (typeof window !== 'undefined') {
            const hash = window.location.hash.replace('#', '');
            if (showFullTabs && ['documents', 'changes', 'comments', 'detail'].includes(hash)) {
                return { tab: hash, doc: activeDocSection, openBidding: false };
            }
            if (showFullTabs && hash.startsWith('section-')) {
                const sec = hash.replace('section-', '');
                if (['proposal', 'charter', 'kontrak', 'bast'].includes(sec)) {
                    return { tab: 'documents', doc: sec, openBidding: false };
                }
            }
            if (hash === 'bidding-form-wrapper') {
                return { tab: 'detail', doc: activeDocSection, openBidding: true };
            }
        }
        return { tab: 'detail', doc: activeDocSection, openBidding: false };
    };

    const initialState = resolveInitialState();
    const [activeTab, setActiveTab] = useState(initialState.tab);
    const [openDoc, setOpenDoc] = useState({
        proposal: initialState.doc === 'proposal',
        charter: initialState.doc === 'charter',
        kontrak: initialState.doc === 'kontrak',
        bast: initialState.doc === 'bast',
    });
    const [historyOpen, setHistoryOpen] = useState(false);

    useEffect(() => {
        if (typeof window === 'undefined') return;
        const hash = window.location.hash.replace('#', '');
        if (hash === 'bidding-form-wrapper' || hash === 'bidding-section' || hash === 'po-tender-board') {
            window.setTimeout(() => {
                document.getElementById(hash)?.scrollIntoView({ behavior: 'smooth' });
            }, 80);
        } else if (hash.startsWith('section-') && showFullTabs) {
            window.setTimeout(() => {
                document.getElementById(hash)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 80);
        }
    }, [showFullTabs]);

    const openDocSection = (key, shouldScroll = true) => {
        if (!showFullTabs) return;
        setActiveTab('documents');
        setOpenDoc({
            proposal: key === 'proposal',
            charter: key === 'charter',
            kontrak: key === 'kontrak',
            bast: key === 'bast',
        });
        if (shouldScroll && typeof window !== 'undefined') {
            window.setTimeout(() => {
                document.getElementById(`section-${key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 60);
        }
    };

    const toggleDocSection = (key) => {
        setOpenDoc((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const handleOpenBidding = () => {
        if (!window.confirm('Buka tender bidding untuk proyek ini? Calon PM akan dapat melihat dan mengirimkan proposal.')) return;
        router.post(`/projects/${project.id}/open-bidding`, {}, { preserveScroll: true });
    };

    const handleCloseBidding = () => {
        if (!window.confirm('Tutup bidding sekarang? Calon PM tidak akan dapat mengirimkan proposal lagi.')) return;
        router.post(`/projects/${project.id}/close-bidding`, {}, { preserveScroll: true });
    };

    const handleDeleteProject = (isSuperadminAction = false) => {
        const msg = isSuperadminAction
            ? 'PERINGATAN SUPER ADMIN:\nApakah Anda yakin ingin menghapus proyek ini?\nSeluruh data proyek akan diarsipkan (soft delete).'
            : 'Apakah Anda yakin ingin menghapus draf proyek ini?';
        if (!window.confirm(msg)) return;
        router.delete(`/projects/${project.id}`);
    };

    const bastNeedsRev = !permissions.is_privileged && ['revision', 'rejected'].includes(project.bast_approval?.status);

    return (
        <AppLayout pageTitle={`Detail Proyek: ${project.title}`}>
            <Head title={`Detail Proyek: ${project.title}`} />

            <div className="space-y-6">
                {/* BREADCRUMB */}
                <nav className="flex items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
                    <Link href="/projects" className="hover:text-accent font-semibold transition flex items-center gap-1">
                        <ChevronLeft className="w-3.5 h-3.5" />
                        <span>Daftar Proyek</span>
                    </Link>
                    <span className="text-slate-300">/</span>
                    <span className="text-text-main font-semibold truncate max-w-md">{project.title}</span>
                </nav>

                {/* ARSIP READ-ONLY */}
                {project.is_read_only && (
                    <div className="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                        <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                <Check className="w-5 h-5" />
                            </div>
                            <div>
                                <h3 className="text-xs font-extrabold text-emerald-950 uppercase tracking-wider">
                                    Proyek Selesai &bull; Arsip Resmi TEFA (Read-Only)
                                </h3>
                                <p className="text-xs text-emerald-800 mt-0.5">
                                    BAST telah disahkan oleh Product Owner. Seluruh berkas dan riwayat proyek terkunci permanen sebagai portofolio.
                                </p>
                            </div>
                        </div>
                        <span className="px-3 py-1 rounded-md bg-emerald-700 text-white text-[11px] font-bold shrink-0 self-start sm:self-center">
                            Arsip Terkunci
                        </span>
                    </div>
                )}

                {/* CALLOUT KHUSUS PM: LANGKAH 1 PEMBENTUKAN TIM */}
                {permissions.is_pm && project.status === 'on_going' && project.is_recruiting_team && (
                    <div className="p-4 rounded-xl border border-brand-orange/40 bg-orange-50/70 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div className="flex items-start gap-3">
                            <div className="w-9 h-9 rounded-lg bg-brand-orange text-white flex items-center justify-center shrink-0">
                                <Users className="w-5 h-5" />
                            </div>
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="px-2 py-0.5 rounded text-[10px] font-black bg-brand-orange text-white uppercase tracking-wider">
                                        Tahap 1: Pembentukan Tim
                                    </span>
                                    <h3 className="text-xs font-extrabold text-brand-orange">
                                        {project.max_team_size !== null
                                            ? `Lengkapi Anggota Tim (${project.accepted_team_count}/${project.max_team_size} Orang Terisi)`
                                            : 'Langkah Awal: Rekrut Anggota Tim Pengembang'}
                                    </h3>
                                </div>
                                <p className="text-xs text-slate-700 mt-1 leading-relaxed">
                                    Anda hanya dapat merekrut user berstatus{' '}
                                    <strong>tersedia (tidak sedang aktif di proyek lain)</strong>. Setelah seluruh kuota tim menyetujui kontrak dan
                                    terisi, alur proyek berlanjut ke Papan Kanban.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={() => openDocSection('kontrak')}
                            className="px-4 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover active:scale-[0.98] text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5 cursor-pointer"
                        >
                            <span>Pilih Anggota Tim &rarr;</span>
                        </button>
                    </div>
                )}

                {/* HEADER PROYEK & TAB NAV */}
                <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div className="p-6 space-y-5">
                        <div className="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                            <div className="space-y-2.5 flex-1 min-w-0">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className={`px-2.5 py-0.5 text-xs font-bold rounded-md border ${project.status_badge?.class}`}>
                                        {project.status_badge?.text}
                                    </span>
                                    {permissions.is_privileged && (
                                        <span className="px-2.5 py-0.5 rounded-md text-[11px] font-extrabold bg-logo-blue text-white uppercase tracking-wider">
                                            Mode Product Owner
                                        </span>
                                    )}
                                </div>

                                <h1 className="text-xl sm:text-2xl font-black text-primary leading-snug">{project.title}</h1>

                                {permissions.is_privileged && (
                                    <p className="text-xs text-slate-600 leading-relaxed max-w-3xl">
                                        {project.status === 'draft' && (
                                            <>
                                                Draf proyek masih tertutup. Tinjau spesifikasi lalu klik <strong>Buka Bidding</strong> agar calon
                                                PM dapat mengajukan proposal.
                                            </>
                                        )}
                                        {project.status === 'open_bidding' && (
                                            <>
                                                Tender terbuka sedang berlangsung (<strong>{proposals.length} proposal</strong> masuk). Bandingkan
                                                penawaran anggaran, durasi, tim, dan draf milestone pada papan evaluasi di bawah.
                                            </>
                                        )}
                                        {project.status === 'closed' &&
                                            'Bidding telah ditutup. Silakan tinjau seluruh penawaran yang masuk dan tetapkan Project Manager terpilih.'}
                                        {project.status === 'on_going' &&
                                            'Proyek sedang berjalan (On Going). Pantau kemajuan task & milestone di Papan Kanban dan tinjau Change Request bila ada.'}
                                        {project.status === 'handover' &&
                                            'Pengerjaan selesai 100%! Tinjau dan sahkan berkas BAST dari PM untuk menutup proyek.'}
                                        {project.status === 'selesai' &&
                                            'Proyek selesai dan disahkan melalui BAST. Seluruh berkas tersimpan sebagai portofolio TEFA.'}
                                    </p>
                                )}
                            </div>

                            {/* AKSI HEADER */}
                            <div className="flex flex-wrap items-center gap-2 shrink-0">
                                {permissions.is_privileged && (
                                    <>
                                        {project.status === 'draft' && (
                                            <>
                                                <Link
                                                    href={`/projects/${project.id}/edit`}
                                                    className="px-3.5 py-2 rounded-md border border-blue-200 bg-blue-50/70 hover:bg-blue-100 text-blue-700 font-bold text-xs transition flex items-center gap-1.5"
                                                >
                                                    <Edit3 className="w-4 h-4" />
                                                    <span>Edit Draf</span>
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={handleOpenBidding}
                                                    className="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition cursor-pointer"
                                                >
                                                    ⚡ Buka Bidding Sekarang
                                                </button>
                                                {!permissions.is_superadmin && (
                                                    <button
                                                        type="button"
                                                        onClick={() => handleDeleteProject(false)}
                                                        className="px-3 py-2 rounded-md bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 font-bold text-xs transition flex items-center gap-1 cursor-pointer"
                                                    >
                                                        <Trash2 className="w-4 h-4" />
                                                        <span>Hapus</span>
                                                    </button>
                                                )}
                                            </>
                                        )}

                                        {project.status === 'open_bidding' && (
                                            <>
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        setActiveTab('detail');
                                                        window.setTimeout(
                                                            () =>
                                                                document
                                                                    .getElementById('po-tender-board')
                                                                    ?.scrollIntoView({ behavior: 'smooth' }),
                                                            50
                                                        );
                                                    }}
                                                    className="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition cursor-pointer"
                                                >
                                                    📥 Tinjau Proposal ({proposals.length})
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={handleCloseBidding}
                                                    className="px-3.5 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover text-white font-bold text-xs shadow-xs transition cursor-pointer"
                                                >
                                                    ⏹ Tutup Bidding
                                                </button>
                                            </>
                                        )}
                                    </>
                                )}

                                {headerAction && (
                                    <>
                                        {headerAction.stage === 'rekrut_tim' && (
                                            <button
                                                type="button"
                                                onClick={() => openDocSection('kontrak')}
                                                className="px-4 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover text-white font-bold text-xs shadow-xs transition cursor-pointer"
                                            >
                                                Rekrut Anggota Tim &rarr;
                                            </button>
                                        )}
                                        {(headerAction.stage === 'bast' || project.status === 'handover') && (
                                            <button
                                                type="button"
                                                onClick={() => openDocSection('bast')}
                                                className={`px-4 py-2 rounded-md text-white font-bold text-xs shadow-xs transition cursor-pointer ${
                                                    bastNeedsRev ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-700 hover:bg-emerald-800'
                                                }`}
                                            >
                                                {permissions.is_privileged
                                                    ? 'Periksa & Sahkan BAST →'
                                                    : bastNeedsRev
                                                    ? 'Revisi Dokumen BAST →'
                                                    : 'Serah Terima →'}
                                            </button>
                                        )}
                                        <Link
                                            href={`/projects/${project.id}/schedules`}
                                            className="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition"
                                        >
                                            📋 Papan Jadwal &amp; Kanban
                                        </Link>
                                    </>
                                )}

                                {permissions.is_superadmin && (
                                    <button
                                        type="button"
                                        onClick={() => handleDeleteProject(true)}
                                        className="px-3.5 py-2 rounded-md bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 font-bold text-xs shadow-2xs transition flex items-center gap-1.5 cursor-pointer"
                                    >
                                        <Trash2 className="w-4 h-4" />
                                        <span>Hapus Proyek</span>
                                    </button>
                                )}
                            </div>
                        </div>

                        {/* META STATS STRIP */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-4 border-t border-slate-100">
                            <div className="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                                <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Product Owner:</span>
                                <span className="text-xs font-bold text-text-main mt-0.5 block truncate">{project.po.name}</span>
                            </div>

                            {isInvolved && project.pm ? (
                                <div className="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                                    <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Project Manager:</span>
                                    <span className="text-xs font-bold text-text-main mt-0.5 block truncate">{project.pm.name}</span>
                                </div>
                            ) : !isInvolved && myProposal ? (
                                <div className="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                                    <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">
                                        Status Proposal Anda:
                                    </span>
                                    <span
                                        className={`text-xs font-extrabold mt-0.5 block truncate capitalize ${
                                            myProposal.status === 'accepted'
                                                ? 'text-emerald-700'
                                                : myProposal.status === 'rejected'
                                                ? 'text-rose-700'
                                                : myProposal.status === 'revision'
                                                ? 'text-amber-700'
                                                : 'text-accent'
                                        }`}
                                    >
                                        {myProposal.status}
                                    </span>
                                </div>
                            ) : (
                                <div className="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                                    <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">
                                        Partisipasi Tender:
                                    </span>
                                    <span className="text-xs font-bold text-accent mt-0.5 block truncate">
                                        {project.status === 'draft'
                                            ? 'Tahap Persiapan Draf'
                                            : permissions.is_privileged
                                            ? `${proposals.length} Proposal Masuk`
                                            : project.status === 'open_bidding'
                                            ? 'Tender Terbuka'
                                            : 'Tender Ditutup'}
                                    </span>
                                </div>
                            )}

                            <div className="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                                <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">
                                    {isInvolved ? 'Anggaran & Durasi' : 'Anggaran Proyek'}
                                </span>
                                <div className="flex items-center gap-2 mt-0.5">
                                    <span className="text-xs font-extrabold text-emerald-700">
                                        {(isInvolved || isBiddingOpen) && project.budget > 0
                                            ? formatRupiah(project.budget)
                                            : 'Budget Bidding'}
                                    </span>
                                    {isInvolved && project.estimated_duration > 0 && (
                                        <span className="text-[11px] text-slate-500">&bull; {project.estimated_duration} Hari</span>
                                    )}
                                </div>
                            </div>

                            {isInvolved ? (
                                <div className="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60 flex flex-col justify-center">
                                    <ProgressBar value={project.overall_progress} label="Progres Pengerjaan" />
                                </div>
                            ) : (
                                <div className="bg-page/80 px-4 py-3 rounded-lg border border-slate-200/60">
                                    <span className="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Target Selesai</span>
                                    <span className="text-xs font-bold text-text-main mt-0.5 block truncate">
                                        {project.target_end_date_label || '-'}
                                    </span>
                                </div>
                            )}
                        </div>
                    </div>

                    {showFullTabs && (
                        <div className="px-6 bg-slate-50/70 border-t border-slate-200/80 flex items-center gap-1 overflow-x-auto text-xs font-bold">
                            <button
                                type="button"
                                onClick={() => setActiveTab('detail')}
                                className={`whitespace-nowrap px-4 py-3.5 border-b-2 transition flex items-center gap-2 cursor-pointer ${
                                    activeTab === 'detail'
                                        ? 'border-accent text-accent'
                                        : 'border-transparent text-slate-500 hover:text-text-main hover:border-slate-300'
                                }`}
                            >
                                <Info className="w-4 h-4 shrink-0" />
                                <span>Detail &amp; Kebutuhan Proyek</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setActiveTab('documents')}
                                className={`whitespace-nowrap px-4 py-3.5 border-b-2 transition flex items-center gap-2 cursor-pointer ${
                                    activeTab === 'documents'
                                        ? 'border-accent text-accent'
                                        : 'border-transparent text-slate-500 hover:text-text-main hover:border-slate-300'
                                }`}
                            >
                                <FileText className="w-4 h-4 shrink-0" />
                                <span>Bidding &amp; Dokumen Proyek</span>
                                <span className="px-1.5 py-0.5 text-[10px] bg-accent/10 text-accent rounded-md font-extrabold">Hub</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setActiveTab('changes')}
                                className={`whitespace-nowrap px-4 py-3.5 border-b-2 transition flex items-center gap-2 cursor-pointer ${
                                    activeTab === 'changes'
                                        ? 'border-accent text-accent'
                                        : 'border-transparent text-slate-500 hover:text-text-main hover:border-slate-300'
                                }`}
                            >
                                <ArrowLeftRight className="w-4 h-4 shrink-0" />
                                <span>Perubahan Proyek</span>
                                <span className="px-1.5 py-0.5 text-[10px] bg-slate-200/80 text-slate-700 rounded-md font-bold">
                                    {changeRequests.length}
                                </span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setActiveTab('comments')}
                                className={`whitespace-nowrap px-4 py-3.5 border-b-2 transition flex items-center gap-2 cursor-pointer ${
                                    activeTab === 'comments'
                                        ? 'border-accent text-accent'
                                        : 'border-transparent text-slate-500 hover:text-text-main hover:border-slate-300'
                                }`}
                            >
                                <MessageSquare className="w-4 h-4 shrink-0" />
                                <span>Diskusi &amp; Catatan</span>
                                <span className="px-1.5 py-0.5 text-[10px] bg-slate-200/80 text-slate-700 rounded-md font-bold">
                                    {(project.comments || []).length}
                                </span>
                            </button>
                        </div>
                    )}
                </div>

                {/* TAB 1: DETAIL & KEBUTUHAN PROYEK */}
                {activeTab === 'detail' && (
                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div className="lg:col-span-2 space-y-6">
                            <div className="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden divide-y divide-slate-100">
                                <div className="p-6 space-y-3">
                                    <h3 className="font-extrabold text-xs text-logo-blue uppercase tracking-wider">Deskripsi Proyek</h3>
                                    <p className="text-sm text-text-main leading-relaxed whitespace-pre-line">{project.description}</p>
                                </div>
                                {project.requirements && (
                                    <div className="p-6 space-y-3 bg-slate-50/40">
                                        <h3 className="font-extrabold text-xs text-logo-blue uppercase tracking-wider">
                                            Kebutuhan &amp; Ruang Lingkup Sistem (Requirements)
                                        </h3>
                                        <div className="p-4 rounded-lg bg-white border border-slate-200/80 font-mono text-xs text-text-main leading-relaxed whitespace-pre-line">
                                            {project.requirements}
                                        </div>
                                    </div>
                                )}
                            </div>

                            {permissions.is_privileged && ['open_bidding', 'closed'].includes(project.status) && (
                                <PoTenderBoard project={project} proposals={proposals} allProposalTemplates={allProposalTemplates} />
                            )}

                            {isBiddingOpen && !permissions.is_po && (
                                <CandidateBiddingSection
                                    project={project}
                                    myProposal={myProposal}
                                    charterTemplate={charterTemplate}
                                    permissions={permissions}
                                    showFormInitially={initialState.openBidding}
                                />
                            )}

                            {!isBiddingOpen && !isInvolved && myProposal && <MyProposalStatusCard myProposal={myProposal} />}

                            {isInvolved && (
                                project.pm ? (
                                    <>
                                        <div className="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-4">
                                            <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                                                <div>
                                                    <h3 className="font-extrabold text-sm text-logo-blue uppercase tracking-wider">
                                                        Susunan Tim Pengembang
                                                    </h3>
                                                    <p className="text-[11px] text-slate-500">
                                                        Anggota tim yang ditugaskan dalam pengerjaan proyek ini
                                                    </p>
                                                </div>
                                                {showFullTabs && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openDocSection('kontrak')}
                                                        className="text-xs text-accent hover:underline font-bold cursor-pointer"
                                                    >
                                                        Kelola Tim &amp; Kontrak &rarr;
                                                    </button>
                                                )}
                                            </div>

                                            <div className="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                                                <div className="p-3.5 bg-slate-50/50 flex items-center justify-between">
                                                    <div className="flex items-center gap-3">
                                                        <div className="w-9 h-9 rounded-md bg-accent text-white font-bold flex items-center justify-center text-xs">
                                                            PM
                                                        </div>
                                                        <div>
                                                            <h4 className="text-xs font-bold text-text-main">{project.pm.name}</h4>
                                                            <p className="text-[11px] text-slate-500">
                                                                Ketua Tim / Project Manager &bull; {project.pm.email}
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <span className="px-2.5 py-0.5 text-[10px] font-bold rounded-md bg-accent/10 text-accent border border-accent/20">
                                                        Project Manager
                                                    </span>
                                                </div>

                                                {(project.team_members || []).length === 0 ? (
                                                    <div className="p-4 text-center text-xs text-slate-400">
                                                        Belum ada anggota tim tambahan.
                                                    </div>
                                                ) : (
                                                    project.team_members.map((tm) => (
                                                        <div
                                                            key={tm.id}
                                                            className="p-3.5 flex items-center justify-between hover:bg-slate-50 transition"
                                                        >
                                                            <div className="flex items-center gap-3">
                                                                <div className="w-9 h-9 rounded-md bg-slate-100 text-slate-700 font-bold flex items-center justify-center text-xs uppercase">
                                                                    {tm.user_name.slice(0, 2)}
                                                                </div>
                                                                <div>
                                                                    <h4 className="text-xs font-bold text-text-main">{tm.user_name}</h4>
                                                                    <p className="text-[11px] text-slate-500">
                                                                        {tm.role_in_project} &bull; {tm.user_email}
                                                                    </p>
                                                                </div>
                                                            </div>
                                                            <span
                                                                className={`px-2 py-0.5 text-[10px] font-bold rounded-md border ${
                                                                    tm.status === 'accepted'
                                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                                        : tm.status === 'rejected'
                                                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                                        : 'bg-orange-50 text-brand-orange border-orange-200'
                                                                }`}
                                                            >
                                                                {tm.status === 'accepted'
                                                                    ? 'Aktif'
                                                                    : tm.status === 'rejected'
                                                                    ? 'Ditolak'
                                                                    : 'Menunggu'}
                                                            </span>
                                                        </div>
                                                    ))
                                                )}
                                            </div>
                                        </div>

                                        <div className="bg-surface rounded-xl border border-slate-200/80 p-6 shadow-xs space-y-4">
                                            <div className="flex items-center justify-between pb-3 border-b border-slate-100">
                                                <div>
                                                    <h3 className="font-extrabold text-sm text-logo-blue uppercase tracking-wider">
                                                        Milestone &amp; Target Pelaksanaan
                                                    </h3>
                                                    <p className="text-[11px] text-slate-500">
                                                        Tahapan penting pengerjaan proyek dari baseline jadwal
                                                    </p>
                                                </div>
                                                {project.status !== 'open_bidding' && (
                                                    <Link
                                                        href={`/projects/${project.id}/schedules`}
                                                        className="text-xs text-accent hover:underline font-bold"
                                                    >
                                                        Lihat di Papan Kanban &rarr;
                                                    </Link>
                                                )}
                                            </div>

                                            <div className="space-y-3">
                                                {(project.milestones || []).length === 0 ? (
                                                    <div className="bg-page rounded-lg border border-dashed border-slate-200">
                                                        <EmptyState
                                                            icon="task"
                                                            title="Belum ada milestone ditentukan"
                                                            description="Susun tahapan milestone dan task proyek pada Papan Jadwal & Kanban."
                                                            actionLabel="Susun Jadwal Sekarang"
                                                            actionUrl={`/projects/${project.id}/schedules`}
                                                        />
                                                    </div>
                                                ) : (
                                                    project.milestones.map((ms) => (
                                                        <div
                                                            key={ms.id}
                                                            className="p-3.5 rounded-lg border border-slate-200/80 bg-page/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                                                        >
                                                            <div className="space-y-1">
                                                                <div className="flex items-center gap-2">
                                                                    <h4 className="text-xs font-bold text-text-main">{ms.title}</h4>
                                                                    <span className="text-[10px] text-slate-500 font-mono">
                                                                        ({ms.tasks_count} task)
                                                                    </span>
                                                                </div>
                                                                <p className="text-[11px] text-slate-500">
                                                                    Target: {ms.end_date_full_label || '-'}
                                                                </p>
                                                            </div>
                                                            <div className="flex items-center gap-3">
                                                                <div className="w-32">
                                                                    <ProgressBar value={ms.progress} />
                                                                </div>
                                                                <span className="text-xs font-extrabold text-logo-blue min-w-10 text-right">
                                                                    {ms.progress}%
                                                                </span>
                                                            </div>
                                                        </div>
                                                    ))
                                                )}
                                            </div>
                                        </div>
                                    </>
                                ) : (
                                    <div className="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-1.5">
                                        <h4 className="font-bold text-xs text-logo-blue uppercase tracking-wider">
                                            Susunan Tim &amp; Jadwal Milestone Resmi
                                        </h4>
                                        <p className="text-xs text-slate-500 leading-relaxed">
                                            Susunan anggota tim pengembang dan jadwal milestone resmi proyek akan ditetapkan bersama Project Manager
                                            pemenang tender setelah proses bidding selesai.
                                        </p>
                                    </div>
                                )
                            )}
                        </div>

                        {/* SIDE CARD */}
                        <div className="space-y-6 lg:sticky lg:top-24 self-start">
                            <div className="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-4">
                                <h3 className="font-extrabold text-xs text-logo-blue uppercase tracking-wider pb-3 border-b border-slate-100">
                                    {isInvolved ? 'Jadwal & Sumber Daya' : 'Informasi Proyek'}
                                </h3>

                                <div className="space-y-3 text-xs">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-slate-400">Kontak PO:</span>
                                        <span className="font-medium text-slate-700 truncate">{project.po.email}</span>
                                    </div>

                                    {project.pm && isInvolved && (
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-slate-400">Kontak PM:</span>
                                            <span className="font-medium text-slate-700 truncate">{project.pm.email}</span>
                                        </div>
                                    )}

                                    {project.target_end_date_label && (
                                        <div className="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                            <span className="text-slate-400">Target Selesai:</span>
                                            {!['selesai', 'cancelled'].includes(project.status) &&
                                            project.days_left !== null &&
                                            project.days_left < 0 ? (
                                                <span className="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[11px]">
                                                    {project.target_end_date_label} (Terlewat)
                                                </span>
                                            ) : !['selesai', 'cancelled'].includes(project.status) &&
                                              project.days_left !== null &&
                                              project.days_left <= 7 ? (
                                                <span className="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[11px]">
                                                    {project.target_end_date_label} (
                                                    {project.days_left === 0 ? 'Hari Ini' : `H-${project.days_left}`})
                                                </span>
                                            ) : (
                                                <span className="font-bold text-text-main">{project.target_end_date_label}</span>
                                            )}
                                        </div>
                                    )}

                                    {project.bidding_deadline_label && project.status === 'open_bidding' && (
                                        <div className="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                            <span className="text-slate-400">Batas Bidding:</span>
                                            <span className="font-bold text-brand-orange">{project.bidding_deadline_label}</span>
                                        </div>
                                    )}

                                    {project.template && (
                                        <div className="pt-3 border-t border-slate-100 space-y-2">
                                            <span className="text-slate-400 block text-[11px]">Template Proposal Resmi:</span>
                                            <a
                                                href={`/templates/${project.template.id}/download`}
                                                className="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold transition text-xs border border-blue-200"
                                            >
                                                <Download className="w-4 h-4" />
                                                <span>Unduh Template Proposal</span>
                                            </a>
                                        </div>
                                    )}

                                    {showFullTabs && (
                                        <div className="pt-2">
                                            <button
                                                type="button"
                                                onClick={() => setActiveTab('documents')}
                                                className="w-full py-2 px-3 rounded-md bg-primary hover:bg-primary-hover text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer"
                                            >
                                                <span>Buka Hub Dokumen Lengkap &rarr;</span>
                                            </button>
                                        </div>
                                    )}
                                </div>
                            </div>

                            {showFullTabs && (
                                <div className="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs space-y-3">
                                    <h4 className="font-extrabold text-xs text-logo-blue uppercase tracking-wider pb-2 border-b border-slate-100">
                                        Status Dokumen Alur
                                    </h4>

                                    <div className="space-y-2 text-xs">
                                        <button
                                            type="button"
                                            onClick={() => openDocSection('proposal')}
                                            className="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left cursor-pointer"
                                        >
                                            <span className="text-slate-600 font-medium">1. Proposal Tender</span>
                                            <span
                                                className={`px-2 py-0.5 text-[10px] font-bold rounded-md ${
                                                    project.pm ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-accent'
                                                }`}
                                            >
                                                {project.pm ? 'PM Terpilih' : 'Proses Bidding'}
                                            </span>
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => openDocSection('charter')}
                                            className="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left border-t border-slate-100 cursor-pointer"
                                        >
                                            <span className="text-slate-600 font-medium">2. Project Charter</span>
                                            {project.charter_approval ? (
                                                <span
                                                    className={`px-2 py-0.5 text-[10px] font-bold rounded-md border ${project.charter_approval.status_badge?.class}`}
                                                >
                                                    {project.charter_approval.status_badge?.text}
                                                </span>
                                            ) : (
                                                <span className="px-2 py-0.5 text-[10px] font-medium rounded-md bg-slate-100 text-slate-500">
                                                    Draft
                                                </span>
                                            )}
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => openDocSection('kontrak')}
                                            className="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left border-t border-slate-100 cursor-pointer"
                                        >
                                            <span className="text-slate-600 font-medium">3. Kontrak Tim</span>
                                            <span
                                                className={`px-2 py-0.5 text-[10px] font-bold rounded-md ${
                                                    project.accepted_team_count > 0
                                                        ? 'bg-emerald-50 text-emerald-700'
                                                        : 'bg-slate-100 text-slate-500'
                                                }`}
                                            >
                                                {project.accepted_team_count} Aktif
                                            </span>
                                        </button>

                                        {(project.bast_approval || ['handover', 'selesai'].includes(project.status)) && (
                                            <button
                                                type="button"
                                                onClick={() => openDocSection('bast')}
                                                className="w-full flex items-center justify-between py-2 px-2 rounded-md hover:bg-slate-50 transition text-left border-t border-slate-100 cursor-pointer"
                                            >
                                                <span className="text-slate-600 font-medium">4. BAST Serah Terima</span>
                                                {project.bast_approval ? (
                                                    <span
                                                        className={`px-2 py-0.5 text-[10px] font-bold rounded-md border ${project.bast_approval.status_badge?.class}`}
                                                    >
                                                        {project.bast_approval.status_badge?.text}
                                                    </span>
                                                ) : (
                                                    <span className="px-2 py-0.5 text-[10px] font-medium rounded-md bg-amber-50 text-amber-700 border border-amber-200">
                                                        Tahap Handover
                                                    </span>
                                                )}
                                            </button>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {showFullTabs && activeTab === 'documents' && (
                    <DocumentHubTab
                        project={project}
                        proposals={proposals}
                        charterTemplate={charterTemplate}
                        kontrakTemplate={kontrakTemplate}
                        bastTemplate={bastTemplate}
                        allProposalTemplates={allProposalTemplates}
                        availableUsersForTeam={availableUsersForTeam}
                        permissions={permissions}
                        activeDocSection={activeDocSection}
                        openDoc={openDoc}
                        onToggleDoc={toggleDocSection}
                        onSelectDocPill={(k) => openDocSection(k)}
                        onJumpToBiddingForm={() => {
                            setActiveTab('detail');
                            window.setTimeout(
                                () => document.getElementById('bidding-section')?.scrollIntoView({ behavior: 'smooth' }),
                                60
                            );
                        }}
                    />
                )}

                {showFullTabs && activeTab === 'changes' && (
                    <ChangeRequestTab
                        project={project}
                        changeRequests={changeRequests}
                        scheduleVersionsCount={scheduleVersions.length}
                        activeBaselineLabel={activeBaselineLabel}
                        permissions={permissions}
                        onOpenBaselineHistory={() => setHistoryOpen(true)}
                    />
                )}

                {showFullTabs && activeTab === 'comments' && (
                    <CommentsTab projectId={project.id} comments={project.comments || []} isReadOnly={project.is_read_only} />
                )}
            </div>

            {isInvolved && (
                <BaselineHistoryModal
                    open={historyOpen}
                    onClose={() => setHistoryOpen(false)}
                    projectTitle={project.title}
                    versions={scheduleVersions}
                />
            )}
        </AppLayout>
    );
}
