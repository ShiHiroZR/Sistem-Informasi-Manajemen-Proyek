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

    const handleDeleteProject = () => {
        const msg =
            project.status === 'draft'
                ? 'Apakah Anda yakin ingin menghapus draf proyek ini?'
                : 'PERINGATAN:\nApakah Anda yakin ingin menghapus proyek ini?\nSeluruh data proyek akan diarsipkan (soft delete).';
        if (!window.confirm(msg)) return;
        router.delete(`/projects/${project.id}`);
    };

    const bastNeedsRev = !permissions.is_privileged && ['revision', 'rejected'].includes(project.bast_approval?.status);

    return (
        <AppLayout pageTitle={`Detail Proyek: ${project.title}`}>
            <Head title={`Detail Proyek: ${project.title}`} />

            <div className="space-y-6">
                {/* BREADCRUMB */}
                <nav className="flex items-center gap-2 text-[12px] text-text-muted" aria-label="Breadcrumb">
                    <Link href="/projects" className="hover:text-primary font-medium transition flex items-center gap-1">
                        <ChevronLeft className="w-3.5 h-3.5" />
                        <span>Daftar Proyek</span>
                    </Link>
                    <span className="text-border">/</span>
                    <span className="text-text-main font-medium truncate max-w-md">{project.title}</span>
                </nav>

                {/* ARSIP READ-ONLY */}
                {project.is_read_only && (
                    <div className="p-4 rounded-[12px] bg-emerald-50 border border-success/30 text-emerald-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-[8px] bg-success text-white flex items-center justify-center shrink-0">
                                <Check className="w-5 h-5" />
                            </div>
                            <div>
                                <h3 className="font-display text-xs font-bold text-emerald-950 uppercase tracking-wider">
                                    Proyek Selesai &bull; Arsip Resmi TEFA (Read-Only)
                                </h3>
                                <p className="text-[12px] text-emerald-800 mt-0.5">
                                    BAST telah disahkan oleh Product Owner. Seluruh berkas dan riwayat proyek terkunci permanen sebagai portofolio.
                                </p>
                            </div>
                        </div>
                        <span className="px-3 py-1 rounded-full bg-emerald-700 text-white text-[11px] font-medium shrink-0 self-start sm:self-center">
                            Arsip Terkunci
                        </span>
                    </div>
                )}

                {/* CALLOUT KHUSUS PM: LANGKAH 1 PEMBENTUKAN TIM */}
                {permissions.is_pm && project.status === 'on_going' && project.is_recruiting_team && (
                    <div className="p-4 rounded-[12px] border border-warning/35 bg-amber-50/70 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div className="flex items-start gap-3">
                            <div className="w-9 h-9 rounded-[8px] bg-warning text-white flex items-center justify-center shrink-0">
                                <Users className="w-5 h-5" />
                            </div>
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-warning text-white uppercase tracking-wider">
                                        Tahap 1: Pembentukan Tim
                                    </span>
                                    <h3 className="font-display text-xs font-bold text-amber-900">
                                        {project.max_team_size !== null
                                            ? `Lengkapi Anggota Tim (${project.accepted_team_count}/${project.max_team_size} Orang Terisi)`
                                            : 'Langkah Awal: Rekrut Anggota Tim Pengembang'}
                                    </h3>
                                </div>
                                <p className="text-[12px] text-amber-900/90 mt-1 leading-relaxed">
                                    Anda hanya dapat merekrut user berstatus{' '}
                                    <strong className="font-medium">tersedia (tidak sedang aktif di proyek lain)</strong>. Setelah seluruh kuota tim menyetujui kontrak dan
                                    terisi, alur proyek berlanjut ke Papan Jadwal.
                                </p>
                            </div>
                        </div>
                        <button
                            type="button"
                            onClick={() => openDocSection('kontrak')}
                            className="genesis-btn-primary px-4 py-2 text-[12px] shrink-0 flex items-center gap-1.5 cursor-pointer"
                        >
                            <span>Pilih Anggota Tim &rarr;</span>
                        </button>
                    </div>
                )}

                {/* HEADER PROYEK & TAB NAV */}
                <div className="genesis-card">
                    <div className="p-6 space-y-5">
                        <div className="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                            <div className="space-y-2.5 flex-1 min-w-0">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className={`px-2.5 py-0.5 text-[11px] rounded-full border ${project.status_badge?.class}`}>
                                        {project.status_badge?.text}
                                    </span>
                                </div>

                                <h1 className="font-display text-xl sm:text-2xl font-bold text-text-main leading-snug">{project.title}</h1>

                                {permissions.is_privileged && (
                                    <p className="text-[13px] text-text-muted leading-relaxed max-w-3xl">
                                        {project.status === 'draft' && (
                                            <>
                                                Draf proyek masih tertutup. Tinjau spesifikasi lalu klik <strong className="font-medium text-text-main">Buka Bidding</strong> agar calon
                                                PM dapat mengajukan proposal.
                                            </>
                                        )}
                                        {project.status === 'open_bidding' && (
                                            <>
                                                Tender terbuka sedang berlangsung (<strong className="font-medium text-text-main">{proposals.length} proposal</strong> masuk). Bandingkan
                                                penawaran anggaran, durasi, tim, dan draf milestone pada papan evaluasi di bawah.
                                            </>
                                        )}
                                        {project.status === 'closed' &&
                                            'Bidding telah ditutup. Silakan tinjau seluruh penawaran yang masuk dan tetapkan Project Manager terpilih.'}
                                        {project.status === 'on_going' &&
                                            'Proyek sedang berjalan (On Going). Pantau kemajuan task & milestone di Papan Jadwal dan tinjau Change Request bila ada.'}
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
                                                    className="px-3.5 py-2 rounded-[6px] border border-border bg-surface hover:border-primary text-text-main hover:text-primary font-medium text-[12px] transition flex items-center gap-1.5"
                                                >
                                                    <Edit3 className="w-4 h-4" />
                                                    <span>Edit Draf</span>
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={handleOpenBidding}
                                                    className="genesis-btn-primary px-4 py-2 text-[12px] cursor-pointer"
                                                >
                                                    ⚡ Buka Bidding Sekarang
                                                </button>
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
                                                    className="genesis-btn-primary px-3.5 py-2 text-[12px] cursor-pointer"
                                                >
                                                    📥 Tinjau Proposal ({proposals.length})
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={handleCloseBidding}
                                                    className="px-3.5 py-2 rounded-[6px] border border-warning/40 bg-amber-50 hover:bg-amber-100 text-amber-900 font-medium text-[12px] transition cursor-pointer"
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
                                                className="genesis-btn-primary px-4 py-2 text-[12px] cursor-pointer"
                                            >
                                                Rekrut Anggota Tim &rarr;
                                            </button>
                                        )}
                                        {(headerAction.stage === 'bast' || project.status === 'handover') && (
                                            <button
                                                type="button"
                                                onClick={() => openDocSection('bast')}
                                                className={`px-4 py-2 rounded-[6px] font-medium text-[12px] transition cursor-pointer ${
                                                    bastNeedsRev
                                                        ? 'border border-error/40 text-error bg-rose-50 hover:bg-rose-100'
                                                        : 'border border-success/40 text-emerald-800 bg-emerald-50 hover:bg-emerald-100'
                                                }`}
                                            >
                                                {permissions.is_privileged
                                                    ? 'Periksa & Sahkan BAST →'
                                                    : bastNeedsRev
                                                    ? 'Revisi Dokumen BAST →'
                                                    : 'Serah Terima →'}
                                            </button>
                                        )}
                                        {['on_going', 'handover', 'selesai'].includes(project.status) && !project.is_recruiting_team && (
                                            <Link
                                                href={`/projects/${project.id}/schedules`}
                                                className="genesis-btn-primary px-4 py-2 text-[12px]"
                                            >
                                                📋 Papan Jadwal
                                            </Link>
                                        )}
                                    </>
                                )}

                                {permissions.can_delete_project && (
                                    <button
                                        type="button"
                                        onClick={handleDeleteProject}
                                        className="px-3.5 py-2 rounded-[6px] border border-error/40 text-error hover:bg-rose-50 font-medium text-[12px] transition flex items-center gap-1.5 cursor-pointer"
                                    >
                                        <Trash2 className="w-4 h-4" />
                                        <span>{project.status === 'draft' ? 'Hapus Draf' : 'Hapus Proyek'}</span>
                                    </button>
                                )}
                            </div>
                        </div>

                        {/* META STATS STRIP */}
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-4 border-t border-border">
                            <div className="bg-page px-4 py-3 rounded-[8px] border border-border">
                                <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider block">Product Owner:</span>
                                <span className="text-[13px] font-medium text-text-main mt-0.5 block truncate">{project.po.name}</span>
                            </div>

                            {isInvolved && project.pm ? (
                                <div className="bg-page px-4 py-3 rounded-[8px] border border-border">
                                    <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider block">Project Manager:</span>
                                    <span className="text-[13px] font-medium text-text-main mt-0.5 block truncate">{project.pm.name}</span>
                                </div>
                            ) : !isInvolved && myProposal ? (
                                <div className="bg-page px-4 py-3 rounded-[8px] border border-border">
                                    <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider block">
                                        Status Proposal Anda:
                                    </span>
                                    <span
                                        className={`text-[13px] font-medium mt-0.5 block truncate capitalize ${
                                            myProposal.status === 'accepted'
                                                ? 'text-emerald-700'
                                                : myProposal.status === 'rejected'
                                                ? 'text-error'
                                                : myProposal.status === 'revision'
                                                ? 'text-amber-700'
                                                : 'text-primary'
                                        }`}
                                    >
                                        {myProposal.status}
                                    </span>
                                </div>
                            ) : (
                                <div className="bg-page px-4 py-3 rounded-[8px] border border-border">
                                    <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider block">
                                        Partisipasi Tender:
                                    </span>
                                    <span className="text-[13px] font-medium text-text-main mt-0.5 block truncate">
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

                            <div className="bg-page px-4 py-3 rounded-[8px] border border-border">
                                <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider block">
                                    {isInvolved ? 'Anggaran & Durasi' : 'Anggaran Proyek'}
                                </span>
                                <div className="flex items-center gap-2 mt-0.5">
                                    <span className="text-[13px] font-medium text-emerald-700">
                                        {(isInvolved || isBiddingOpen) && project.budget > 0
                                            ? formatRupiah(project.budget)
                                            : 'Budget Bidding'}
                                    </span>
                                    {isInvolved && project.estimated_duration > 0 && (
                                        <span className="text-[12px] text-text-muted">&bull; {project.estimated_duration} Hari</span>
                                    )}
                                </div>
                            </div>

                            {isInvolved ? (
                                <div className="bg-page px-4 py-3 rounded-[8px] border border-border flex flex-col justify-center">
                                    <ProgressBar value={project.overall_progress} label="Progres Pengerjaan" />
                                </div>
                            ) : (
                                <div className="bg-page px-4 py-3 rounded-[8px] border border-border">
                                    <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider block">Target Selesai</span>
                                    <span className="text-[13px] font-medium text-text-main mt-0.5 block truncate">
                                        {project.target_end_date_label || '-'}
                                    </span>
                                </div>
                            )}
                        </div>
                    </div>

                    {showFullTabs && (
                        <div className="px-6 bg-page border-t border-border flex items-center gap-1 overflow-x-auto text-[13px] font-medium">
                            <button
                                type="button"
                                onClick={() => setActiveTab('detail')}
                                className={`whitespace-nowrap px-4 py-3.5 border-b-2 transition flex items-center gap-2 cursor-pointer ${
                                    activeTab === 'detail'
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-text-muted hover:text-text-main hover:border-border'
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
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-text-muted hover:text-text-main hover:border-border'
                                }`}
                            >
                                <FileText className="w-4 h-4 shrink-0" />
                                <span>Bidding &amp; Dokumen Proyek</span>
                                <span className="px-2 py-0.5 text-[10px] bg-[#0554F2]/[0.08] text-primary rounded-full font-medium">Hub</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setActiveTab('changes')}
                                className={`whitespace-nowrap px-4 py-3.5 border-b-2 transition flex items-center gap-2 cursor-pointer ${
                                    activeTab === 'changes'
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-text-muted hover:text-text-main hover:border-border'
                                }`}
                            >
                                <ArrowLeftRight className="w-4 h-4 shrink-0" />
                                <span>Perubahan Proyek</span>
                                <span className="px-2 py-0.5 text-[10px] bg-slate-200/80 text-text-main rounded-full font-medium">
                                    {changeRequests.length}
                                </span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setActiveTab('comments')}
                                className={`whitespace-nowrap px-4 py-3.5 border-b-2 transition flex items-center gap-2 cursor-pointer ${
                                    activeTab === 'comments'
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-text-muted hover:text-text-main hover:border-border'
                                }`}
                            >
                                <MessageSquare className="w-4 h-4 shrink-0" />
                                <span>Diskusi &amp; Catatan</span>
                                <span className="px-2 py-0.5 text-[10px] bg-slate-200/80 text-text-main rounded-full font-medium">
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
                            <div className="genesis-card divide-y divide-border">
                                <div className="p-6 space-y-3">
                                    <h3 className="font-display font-bold text-xs text-text-muted uppercase tracking-wider">Deskripsi Proyek</h3>
                                    <p className="text-[14px] text-text-main leading-relaxed whitespace-pre-line">{project.description}</p>
                                </div>
                                {project.requirements && (
                                    <div className="p-6 space-y-3 bg-page/50">
                                        <h3 className="font-display font-bold text-xs text-text-muted uppercase tracking-wider">
                                            Kebutuhan &amp; Ruang Lingkup Sistem (Requirements)
                                        </h3>
                                        <div className="p-4 rounded-[8px] bg-surface border border-border font-mono text-[13px] text-text-main leading-relaxed whitespace-pre-line">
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
                                        <div className="genesis-card p-6 space-y-4">
                                            <div className="flex items-center justify-between pb-3 border-b border-border">
                                                <div>
                                                    <h3 className="font-display font-bold text-sm text-text-main tracking-tight">
                                                        Susunan Tim Pengembang
                                                    </h3>
                                                    <p className="text-xs text-text-muted mt-0.5">
                                                        Anggota tim yang ditugaskan dalam pengerjaan proyek ini
                                                    </p>
                                                </div>
                                                {showFullTabs && (
                                                    <button
                                                        type="button"
                                                        onClick={() => openDocSection('kontrak')}
                                                        className="text-xs text-primary hover:underline font-medium cursor-pointer"
                                                    >
                                                        Kelola Tim &amp; Kontrak &rarr;
                                                    </button>
                                                )}
                                            </div>

                                            <div className="divide-y divide-border border border-border rounded-[12px] overflow-hidden">
                                                <div className="p-3.5 bg-page flex items-center justify-between">
                                                    <div className="flex items-center gap-3">
                                                        <div className="w-9 h-9 rounded-full bg-brand text-white font-display font-bold flex items-center justify-center text-xs shrink-0">
                                                            PM
                                                        </div>
                                                        <div>
                                                            <h4 className="text-xs font-semibold text-text-main">{project.pm.name}</h4>
                                                            <p className="text-[11px] text-text-muted">
                                                                Ketua Tim / Project Manager &bull; {project.pm.email}
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-primary/10 text-primary">
                                                        Project Manager
                                                    </span>
                                                </div>

                                                {(() => {
                                                    const activeTeamMembers = (project.team_members || []).filter(
                                                        (tm) => tm.status === 'accepted'
                                                    );
                                                    return activeTeamMembers.length === 0 ? (
                                                        <div className="p-4 text-center text-xs text-neutral">
                                                            Belum ada anggota tim tambahan yang tergabung.
                                                        </div>
                                                    ) : (
                                                        activeTeamMembers.map((tm) => (
                                                            <div
                                                                key={tm.id}
                                                                className="p-3.5 flex items-center justify-between hover:bg-page transition"
                                                            >
                                                                <div className="flex items-center gap-3">
                                                                    <div className="w-9 h-9 rounded-full bg-slate-100 text-text-main font-semibold flex items-center justify-center text-xs uppercase shrink-0">
                                                                        {tm.user_name.slice(0, 2)}
                                                                    </div>
                                                                    <div>
                                                                        <h4 className="text-xs font-semibold text-text-main">{tm.user_name}</h4>
                                                                        <p className="text-[11px] text-text-muted">
                                                                            {tm.role_in_project} &bull; {tm.user_email}
                                                                        </p>
                                                                    </div>
                                                                </div>
                                                                <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                                    Aktif
                                                                </span>
                                                            </div>
                                                        ))
                                                    );
                                                })()}
                                            </div>
                                        </div>

                                        <div className="genesis-card p-6 space-y-4">
                                            <div className="flex items-center justify-between pb-3 border-b border-border">
                                                <div>
                                                    <h3 className="font-display font-bold text-sm text-text-main tracking-tight">
                                                        Milestone &amp; Target Pelaksanaan
                                                    </h3>
                                                    <p className="text-xs text-text-muted mt-0.5">
                                                        Tahapan penting pengerjaan proyek dari baseline jadwal
                                                    </p>
                                                </div>
                                                {['on_going', 'handover', 'selesai'].includes(project.status) && !project.is_recruiting_team && (
                                                    <Link
                                                        href={`/projects/${project.id}/schedules`}
                                                        className="text-xs text-primary hover:underline font-medium"
                                                    >
                                                        Lihat di Papan Jadwal &rarr;
                                                    </Link>
                                                )}
                                            </div>

                                            <div className="space-y-3">
                                                {(project.milestones || []).length === 0 ? (
                                                    <div className="bg-page rounded-[12px] border border-dashed border-border">
                                                        <EmptyState
                                                            icon="task"
                                                            title="Belum ada milestone ditentukan"
                                                            description={
                                                                project.is_recruiting_team
                                                                    ? 'Lengkapi seluruh anggota tim terlebih dahulu sebelum menyusun jadwal dan task proyek.'
                                                                    : 'Susun tahapan milestone dan task proyek pada Papan Jadwal.'
                                                            }
                                                            actionLabel={!project.is_recruiting_team ? 'Susun Jadwal Sekarang' : ''}
                                                            actionUrl={!project.is_recruiting_team ? `/projects/${project.id}/schedules` : ''}
                                                        />
                                                    </div>
                                                ) : (
                                                    project.milestones.map((ms) => (
                                                        <div
                                                            key={ms.id}
                                                            className="p-3.5 rounded-[10px] border border-border bg-page flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                                                        >
                                                            <div className="space-y-1">
                                                                <div className="flex items-center gap-2">
                                                                    <h4 className="text-xs font-semibold text-text-main">{ms.title}</h4>
                                                                    <span className="text-[11px] text-text-muted font-mono">
                                                                        ({ms.tasks_count} task)
                                                                    </span>
                                                                </div>
                                                                <p className="text-[11px] text-text-muted">
                                                                    Target: {ms.end_date_full_label || '-'}
                                                                </p>
                                                            </div>
                                                            <div className="flex items-center gap-3">
                                                                <div className="w-32">
                                                                    <ProgressBar value={ms.progress} />
                                                                </div>
                                                                <span className="text-xs font-mono font-semibold text-text-main min-w-10 text-right">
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
                                    <div className="genesis-card p-5 space-y-1.5">
                                        <h4 className="font-display font-bold text-xs text-text-main uppercase tracking-wider">
                                            Susunan Tim &amp; Jadwal Milestone Resmi
                                        </h4>
                                        <p className="text-xs text-text-muted leading-relaxed">
                                            Susunan anggota tim pengembang dan jadwal milestone resmi proyek akan ditetapkan bersama Project Manager
                                            pemenang tender setelah proses bidding selesai.
                                        </p>
                                    </div>
                                )
                            )}
                        </div>

                        {/* SIDE CARD */}
                        <div className="space-y-6 lg:sticky lg:top-20 self-start">
                            <div className="genesis-card p-5 space-y-4">
                                <h3 className="font-display font-bold text-xs text-text-main uppercase tracking-wider pb-3 border-b border-border">
                                    {isInvolved ? 'Jadwal & Sumber Daya' : 'Informasi Proyek'}
                                </h3>

                                <div className="space-y-3 text-xs">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-text-muted">Kontak PO:</span>
                                        <span className="font-medium text-text-main truncate">{project.po.email}</span>
                                    </div>

                                    {project.pm && isInvolved && (
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-text-muted">Kontak PM:</span>
                                            <span className="font-medium text-text-main truncate">{project.pm.email}</span>
                                        </div>
                                    )}

                                    {project.target_end_date_label && (
                                        <div className="pt-2.5 border-t border-border flex items-center justify-between gap-2">
                                            <span className="text-text-muted">Target Selesai:</span>
                                            {!['selesai', 'cancelled'].includes(project.status) &&
                                            project.days_left !== null &&
                                            project.days_left < 0 ? (
                                                <span className="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-medium text-[11px]">
                                                    {project.target_end_date_label} (Terlewat)
                                                </span>
                                            ) : !['selesai', 'cancelled'].includes(project.status) &&
                                              project.days_left !== null &&
                                              project.days_left <= 7 ? (
                                                <span className="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-medium text-[11px]">
                                                    {project.target_end_date_label} (
                                                    {project.days_left === 0 ? 'Hari Ini' : `H-${project.days_left}`})
                                                </span>
                                            ) : (
                                                <span className="font-medium text-text-main">{project.target_end_date_label}</span>
                                            )}
                                        </div>
                                    )}

                                    {project.bidding_deadline_label && project.status === 'open_bidding' && (
                                        <div className="pt-2.5 border-t border-border flex items-center justify-between gap-2">
                                            <span className="text-text-muted">Batas Bidding:</span>
                                            <span className="font-medium text-amber-700">{project.bidding_deadline_label}</span>
                                        </div>
                                    )}

                                    {project.template && (
                                        <div className="pt-3 border-t border-border space-y-2">
                                            <span className="text-text-muted block text-[11px]">Template Proposal Resmi:</span>
                                            <a
                                                href={`/templates/${project.template.id}/download`}
                                                className="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-[6px] bg-surface text-primary hover:bg-primary/5 font-medium transition text-xs border border-border"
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
                                                className="w-full genesis-btn-primary py-2 px-3 text-xs flex items-center justify-center gap-1.5 cursor-pointer"
                                            >
                                                <span>Buka Hub Dokumen Lengkap &rarr;</span>
                                            </button>
                                        </div>
                                    )}
                                </div>
                            </div>

                            {showFullTabs && (
                                <div className="genesis-card p-5 space-y-3">
                                    <h4 className="font-display font-bold text-xs text-text-main uppercase tracking-wider pb-2 border-b border-border">
                                        Status Dokumen Alur
                                    </h4>

                                    <div className="space-y-1.5 text-xs">
                                        <button
                                            type="button"
                                            onClick={() => openDocSection('proposal')}
                                            className="w-full flex items-center justify-between py-2 px-2.5 rounded-[6px] hover:bg-page transition text-left cursor-pointer"
                                        >
                                            <span className="text-text-muted font-medium">1. Proposal Tender</span>
                                            <span
                                                className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full ${
                                                    project.pm ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-primary/10 text-primary'
                                                }`}
                                            >
                                                {project.pm ? 'PM Terpilih' : 'Proses Bidding'}
                                            </span>
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => openDocSection('charter')}
                                            className="w-full flex items-center justify-between py-2 px-2.5 rounded-[6px] hover:bg-page transition text-left border-t border-border cursor-pointer"
                                        >
                                            <span className="text-text-muted font-medium">2. Project Charter</span>
                                            {project.charter_approval ? (
                                                <span
                                                    className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border ${project.charter_approval.status_badge?.class}`}
                                                >
                                                    {project.charter_approval.status_badge?.text}
                                                </span>
                                            ) : (
                                                <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-slate-100 text-text-muted">
                                                    Draft
                                                </span>
                                            )}
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() => openDocSection('kontrak')}
                                            className="w-full flex items-center justify-between py-2 px-2.5 rounded-[6px] hover:bg-page transition text-left border-t border-border cursor-pointer"
                                        >
                                            <span className="text-text-muted font-medium">3. Kontrak Tim</span>
                                            <span
                                                className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full ${
                                                    project.accepted_team_count > 0
                                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                        : 'bg-slate-100 text-text-muted'
                                                }`}
                                            >
                                                {project.accepted_team_count} Aktif
                                            </span>
                                        </button>

                                        {(project.bast_approval || ['handover', 'selesai'].includes(project.status)) && (
                                            <button
                                                type="button"
                                                onClick={() => openDocSection('bast')}
                                                className="w-full flex items-center justify-between py-2 px-2.5 rounded-[6px] hover:bg-page transition text-left border-t border-border cursor-pointer"
                                            >
                                                <span className="text-text-muted font-medium">4. BAST Serah Terima</span>
                                                {project.bast_approval ? (
                                                    <span
                                                        className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border ${project.bast_approval.status_badge?.class}`}
                                                    >
                                                        {project.bast_approval.status_badge?.text}
                                                    </span>
                                                ) : (
                                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-amber-50 text-amber-800 border border-amber-200">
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
