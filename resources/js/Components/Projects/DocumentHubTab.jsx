import React, { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { ChevronDown, Download, Search, X } from 'lucide-react';
import { ProposalRevisionInlineForm } from './BiddingSection';
import { PROPOSAL_STATUS_BADGE, formatRupiah } from '../DashboardUI';

const DOC_PILLS = [
    { key: 'proposal', label: '1. Proposal & Bidding' },
    { key: 'charter', label: '2. Project Charter' },
    { key: 'kontrak', label: '3. Kontrak Tim' },
    { key: 'bast', label: '4. BAST' },
];

export default function DocumentHubTab({
    project,
    proposals = [],
    charterTemplate = null,
    kontrakTemplate = null,
    bastTemplate = null,
    allProposalTemplates = [],
    availableUsersForTeam = [],
    permissions = {},
    activeDocSection = 'proposal',
    openDoc,
    onToggleDoc,
    onSelectDocPill,
    onJumpToBiddingForm,
}) {
    const [showPoTplSetting, setShowPoTplSetting] = useState(false);
    const [userSearchQuery, setUserSearchQuery] = useState('');
    const [inviteClientError, setInviteClientError] = useState('');
    const [bastReviewClientError, setBastReviewClientError] = useState('');

    const tplForm = useForm({
        proposal_template_file: null,
        template_id: project.template?.id ? String(project.template.id) : '',
    });

    const charterUploadForm = useForm({ file: null, notes: '' });
    const charterReviewForm = useForm({ status: 'approved', notes: '' });
    const teamInviteForm = useForm({ user_id: '', role_in_project: '', contract_file: null });
    const bastUploadForm = useForm({ file: null, notes: '' });
    const bastReviewForm = useForm({ status: 'approved', notes: '', signed_file: null });

    const selectedInviteUser = availableUsersForTeam.find((au) => String(au.id) === String(teamInviteForm.data.user_id)) || null;
    const trimmedUserQuery = userSearchQuery.trim().toLowerCase();
    const filteredInviteUsers = trimmedUserQuery
        ? availableUsersForTeam
              .filter(
                  (au) =>
                      au.name.toLowerCase().includes(trimmedUserQuery) ||
                      au.email.toLowerCase().includes(trimmedUserQuery) ||
                      (au.role_label || '').toLowerCase().includes(trimmedUserQuery)
              )
              .slice(0, 12)
        : [];

    const bastApproval = project.bast_approval;
    const bastRevisionNeeded = Boolean(bastApproval && ['revision', 'rejected'].includes(bastApproval.status));

    const handleAward = (prop) => {
        if (
            !window.confirm(
                `Pilih ${prop.pm_name} sebagai PM pemenang tender proyek ini? Seluruh berkas terlampir (Proposal, Project Charter, & Baseline V1) akan otomatis disetujui.`
            )
        ) {
            return;
        }
        router.post(`/projects/${project.id}/award`, { proposal_id: prop.id }, { preserveScroll: true });
    };

    const submitTpl = (e) => {
        e.preventDefault();
        tplForm.post(`/projects/${project.id}/update-template`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                tplForm.setData('proposal_template_file', null);
                setShowPoTplSetting(false);
            },
        });
    };

    const submitCharter = (e) => {
        e.preventDefault();
        charterUploadForm.post(`/projects/${project.id}/charter`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => charterUploadForm.reset(),
        });
    };

    const submitCharterReview = (e) => {
        e.preventDefault();
        charterReviewForm.post(`/projects/${project.id}/charter/review`, { preserveScroll: true });
    };

    const submitInvite = (e) => {
        e.preventDefault();
        if (!teamInviteForm.data.user_id) {
            setInviteClientError('Silakan cari dan pilih calon anggota tim terlebih dahulu.');
            return;
        }
        setInviteClientError('');
        teamInviteForm.post(`/projects/${project.id}/team/invite`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                teamInviteForm.reset();
                setUserSearchQuery('');
            },
        });
    };

    const submitBastUpload = (e) => {
        e.preventDefault();
        bastUploadForm.post(`/projects/${project.id}/bast`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => bastUploadForm.reset(),
        });
    };

    const submitBastReview = (e) => {
        e.preventDefault();
        if (bastReviewForm.data.status === 'approved' && !bastReviewForm.data.signed_file) {
            setBastReviewClientError('Harap unggah dokumen BAST yang sudah ditandatangani sebelum menyetujui BAST.');
            return;
        }
        setBastReviewClientError('');
        bastReviewForm.post(`/projects/${project.id}/bast/review`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                bastReviewForm.reset();
                setBastReviewClientError('');
            },
        });
    };

    return (
        <div className="space-y-4">
            {/* HEADER HUB */}
            <div className="genesis-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h3 className="font-display text-sm font-bold text-text-main tracking-tight">
                        Pusat Bidding &amp; Berkas Dokumen Proyek
                    </h3>
                    <p className="text-xs text-text-muted mt-0.5">
                        Tahap dokumen yang sedang aktif terbuka otomatis. Klik judul kartu lain untuk membuka atau menutup rinciannya.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-1.5 text-xs shrink-0">
                    {DOC_PILLS.map((pill) => (
                        <button
                            key={pill.key}
                            type="button"
                            onClick={() => onSelectDocPill(pill.key)}
                            className={`px-3 py-1.5 rounded-full border font-medium transition cursor-pointer ${
                                openDoc[pill.key]
                                    ? 'bg-primary text-white border-primary'
                                    : 'bg-surface hover:bg-page border-border text-text-main'
                            }`}
                        >
                            {pill.label}
                        </button>
                    ))}
                </div>
            </div>

            {/* 1. PROPOSAL & BIDDING */}
            <div
                id="section-proposal"
                className={`genesis-card overflow-hidden ${
                    activeDocSection === 'proposal' ? 'border-primary/40 ring-1 ring-primary/15' : ''
                }`}
            >
                <div
                    onClick={() => onToggleDoc('proposal')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-page transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-[8px] bg-primary/10 text-primary font-mono font-bold flex items-center justify-center text-sm shrink-0">
                            1
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-display font-bold text-sm sm:text-base text-text-main tracking-tight">
                                    Tender &amp; Proposal Bidding (Fase 1)
                                </h3>
                                <span
                                    className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border ${
                                        project.pm
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            : 'bg-primary/10 text-primary border-primary/20'
                                    }`}
                                >
                                    {project.pm ? 'PM Terpilih' : `${proposals.length} Proposal`}
                                </span>
                                {activeDocSection === 'proposal' && (
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-primary text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-xs text-text-muted truncate mt-0.5">
                                PM mengunggah proposal &amp; charter, PO mengevaluasi dan menetapkan pemenang tender.
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {project.template && (
                            <a
                                href={`/templates/${project.template.id}/download`}
                                className="px-3 py-1.5 rounded-[6px] bg-surface text-primary hover:bg-primary/5 font-medium text-xs transition flex items-center gap-1.5 border border-border"
                            >
                                <Download className="w-3.5 h-3.5" />
                                <span>Template Proposal</span>
                            </a>
                        )}
                        {permissions.is_privileged && !project.is_read_only && (
                            <button
                                type="button"
                                onClick={() => {
                                    if (!openDoc.proposal) onToggleDoc('proposal');
                                    setShowPoTplSetting((v) => !v);
                                }}
                                className="px-3 py-1.5 rounded-[6px] bg-surface border border-border hover:bg-page text-text-main font-medium text-xs transition cursor-pointer"
                            >
                                Atur Template
                            </button>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('proposal')}
                            className="p-1.5 rounded-[6px] text-text-muted hover:text-text-main hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.proposal ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.proposal && (
                    <div className="px-6 pb-6 pt-4 border-t border-border space-y-5">
                        {showPoTplSetting && permissions.is_privileged && !project.is_read_only && (
                            <div className="bg-page border border-border p-5 rounded-[10px] space-y-3">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <h4 className="font-display font-bold text-sm text-text-main">
                                            Pengaturan File Template Proposal (Product Owner)
                                        </h4>
                                        <p className="text-xs text-text-muted">
                                            Unggah file template proposal baru atau pilih dari repositori template yang ada.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setShowPoTplSetting(false)}
                                        className="text-xs text-text-muted hover:text-text-main font-medium cursor-pointer"
                                    >
                                        ✕ Tutup
                                    </button>
                                </div>

                                <form onSubmit={submitTpl} className="space-y-3">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">
                                                Unggah File Template Baru (DOCX/PDF)
                                            </label>
                                            <input
                                                type="file"
                                                accept=".pdf,.doc,.docx"
                                                onChange={(e) => tplForm.setData('proposal_template_file', e.target.files?.[0] || null)}
                                                className="w-full text-xs text-text-muted file:mr-2 file:py-1.5 file:px-3 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">Atau Pilih dari Repositori</label>
                                            <select
                                                value={tplForm.data.template_id}
                                                onChange={(e) => tplForm.setData('template_id', e.target.value)}
                                                className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                            >
                                                <option value="">-- Tetap Gunakan Template Saat Ini --</option>
                                                {allProposalTemplates.map((apt) => (
                                                    <option key={apt.id} value={apt.id}>
                                                        {apt.name} ({apt.original_name})
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                    <div className="flex justify-end">
                                        <button
                                            type="submit"
                                            disabled={tplForm.processing}
                                            className="genesis-btn-primary px-4 py-2 text-xs cursor-pointer"
                                        >
                                            Simpan Perubahan Template &rarr;
                                        </button>
                                    </div>
                                </form>
                            </div>
                        )}

                        {!permissions.is_po && project.status === 'open_bidding' && (
                            <div className="bg-page p-4 rounded-[10px] border border-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h4 className="font-display font-bold text-xs text-text-main">
                                        Tertarik Mengajukan Diri Sebagai Project Manager?
                                    </h4>
                                    <p className="text-xs text-text-muted mt-0.5">
                                        Formulir lengkap pengajuan proposal, tawaran anggaran, durasi, anggota tim, draf charter, dan milestone tersedia
                                        di tab Detail Proyek.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={onJumpToBiddingForm}
                                    className="genesis-btn-primary px-3.5 py-1.5 text-xs shrink-0 cursor-pointer"
                                >
                                    Buka Formulir Bidding &rarr;
                                </button>
                            </div>
                        )}

                        <div className="space-y-4">
                            <h4 className="font-display font-bold text-xs text-text-muted uppercase tracking-wider">
                                {permissions.is_privileged
                                    ? `Daftar Proposal Peserta Tender (${proposals.length})`
                                    : 'Status Pengajuan Proposal Anda'}
                            </h4>

                            {proposals.length === 0 ? (
                                <div className="p-8 text-center bg-page rounded-[10px] border border-dashed border-border text-neutral text-xs">
                                    Belum ada proposal yang masuk untuk proyek ini.
                                </div>
                            ) : (
                                proposals.map((prop) => (
                                    <div
                                        key={prop.id}
                                        className={`bg-surface border rounded-[12px] p-5 transition ${
                                            prop.status === 'accepted' ? 'border-emerald-300 bg-emerald-50/20' : 'border-border'
                                        }`}
                                    >
                                        <div className="flex flex-col md:flex-row md:items-start justify-between gap-4">
                                            <div className="space-y-2 flex-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="font-semibold text-sm text-text-main">{prop.pm_name}</span>
                                                    <span
                                                        className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border capitalize ${
                                                            PROPOSAL_STATUS_BADGE[prop.status] || PROPOSAL_STATUS_BADGE.submitted
                                                        }`}
                                                    >
                                                        {prop.status}
                                                    </span>
                                                    {prop.score !== null && prop.score !== undefined && (
                                                        <span className="px-2.5 py-0.5 text-[11px] font-mono font-semibold rounded-full bg-brand text-white">
                                                            Skor: {prop.score}/100
                                                        </span>
                                                    )}
                                                </div>

                                                <p className="text-[11px] text-text-muted">Diajukan: {prop.created_at_label}</p>

                                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2 py-1 text-xs">
                                                    <div className="bg-page p-2.5 rounded-[8px] border border-border">
                                                        <span className="text-[10px] text-text-muted block uppercase font-semibold">Tawaran Budget</span>
                                                        <span className="font-semibold text-emerald-700">{formatRupiah(prop.offered_budget)}</span>
                                                    </div>
                                                    <div className="bg-page p-2.5 rounded-[8px] border border-border">
                                                        <span className="text-[10px] text-text-muted block uppercase font-semibold">
                                                            Waktu Pengerjaan
                                                        </span>
                                                        <span className="font-semibold text-text-main">{prop.offered_duration} Hari</span>
                                                    </div>
                                                    <div className="bg-page p-2.5 rounded-[8px] border border-border">
                                                        <span className="text-[10px] text-text-muted block uppercase font-semibold">Tim</span>
                                                        <span className="font-semibold text-text-main">{prop.team_size} Orang</span>
                                                    </div>
                                                </div>

                                                {prop.milestones_data?.length > 0 && (
                                                    <div className="pt-1">
                                                        <p className="text-[10px] font-semibold text-text-muted uppercase tracking-wider mb-1">
                                                            Rencana Milestone yang Diajukan Calon PM:
                                                        </p>
                                                        <div className="divide-y divide-border border border-border rounded-[8px] text-[11px] bg-page overflow-hidden">
                                                            {prop.milestones_data.map((ms, i) => (
                                                                <div key={i} className="p-2 flex items-center justify-between">
                                                                    <span className="font-medium text-text-main">{ms.title}</span>
                                                                    <span className="font-mono text-text-muted">{ms.date_range_label}</span>
                                                                </div>
                                                            ))}
                                                        </div>
                                                    </div>
                                                )}

                                                {prop.notes && (
                                                    <div className="text-xs text-text-main bg-page p-2.5 rounded-[8px] border border-border">
                                                        <strong>Catatan Calon PM:</strong> {prop.notes}
                                                    </div>
                                                )}
                                                {prop.po_notes && (
                                                    <div className="text-xs text-amber-900 bg-amber-50 p-2.5 rounded-[8px] border border-amber-200">
                                                        <strong>Catatan Review PO:</strong> {prop.po_notes}
                                                    </div>
                                                )}

                                                <div className="pt-2">
                                                    <p className="text-[10px] font-semibold text-text-muted uppercase tracking-wider mb-1">
                                                        Berkas Terlampir (Proposal &amp; Charter):
                                                    </p>
                                                    <div className="flex flex-wrap gap-2">
                                                        {(prop.documents || []).map((doc) => (
                                                            <a
                                                                key={doc.id}
                                                                href={`/documents/${doc.id}/download`}
                                                                className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] text-xs font-medium bg-page border border-border hover:bg-slate-100 text-text-main transition"
                                                            >
                                                                <span className="capitalize">
                                                                    {doc.document_type} v{doc.version}
                                                                </span>
                                                                <span className="text-text-muted text-[11px]">({doc.original_name})</span>
                                                                <span>📥</span>
                                                            </a>
                                                        ))}
                                                    </div>
                                                </div>
                                            </div>

                                            {permissions.is_privileged && !project.is_read_only && (() => {
                                                const isWinner = prop.status === 'accepted' || project.pm?.id === prop.pm_id;
                                                const isRejected = !isWinner && prop.status === 'rejected';
                                                const canAward = !isWinner && !isRejected && ['open_bidding', 'closed'].includes(project.status);

                                                return (
                                                    <div className="w-full md:w-72 bg-page p-4 rounded-[12px] border border-border flex flex-col justify-between gap-3 shrink-0">
                                                        <div>
                                                            <h5 className="font-display text-xs font-bold text-text-main uppercase tracking-wider mb-1">
                                                                Keputusan Tender
                                                            </h5>
                                                            <p className="text-[11px] text-text-muted leading-relaxed">
                                                                {isWinner
                                                                    ? 'Kandidat ini telah ditetapkan sebagai Project Manager terpilih untuk proyek ini.'
                                                                    : isRejected
                                                                      ? 'Proposal kandidat ini tidak terpilih karena Product Owner telah menetapkan Project Manager lain.'
                                                                      : canAward
                                                                        ? 'Tetapkan kandidat ini sebagai Project Manager terpilih untuk proyek.'
                                                                        : 'Proses tender untuk proyek ini telah selesai.'}
                                                            </p>
                                                        </div>

                                                        {isWinner ? (
                                                            <div className="w-full py-2 px-3 rounded-[8px] bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold text-xs flex items-center justify-center gap-1.5">
                                                                <span>✓ PM Pemenang Terpilih</span>
                                                            </div>
                                                        ) : isRejected ? (
                                                            <div className="w-full py-2 px-3 rounded-[8px] bg-rose-50 border border-rose-200 text-rose-700 font-semibold text-xs flex items-center justify-center gap-1.5">
                                                                <span>✕ Proposal Tidak Terpilih</span>
                                                            </div>
                                                        ) : canAward ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => handleAward(prop)}
                                                                className="w-full genesis-btn-primary py-2.5 text-xs flex items-center justify-center gap-1.5 cursor-pointer"
                                                            >
                                                                <span>🏆 Tetapkan Sebagai PM</span>
                                                            </button>
                                                        ) : (
                                                            <div className="w-full py-2 px-3 rounded-[8px] bg-slate-100 border border-border text-text-muted font-medium text-xs text-center">
                                                                Tender Telah Selesai
                                                            </div>
                                                        )}
                                                    </div>
                                                );
                                            })()}

                                            {!permissions.is_privileged && prop.status === 'revision' && !project.is_read_only && (
                                                <div className="w-full md:w-72 bg-amber-50 p-4 rounded-[10px] border border-amber-200 space-y-2 shrink-0">
                                                    <h5 className="font-display text-xs font-bold text-amber-900">PO Meminta Revisi Proposal</h5>
                                                    <p className="text-[11px] text-amber-800">
                                                        Unggah berkas revisi terbaru Anda di sini (otomatis Versi{' '}
                                                        {(prop.latest_document_version || 1) + 1}):
                                                    </p>
                                                    <ProposalRevisionInlineForm proposal={prop} />
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                )}
            </div>

            {/* 2. PROJECT CHARTER */}
            <div
                id="section-charter"
                className={`genesis-card overflow-hidden ${
                    activeDocSection === 'charter' ? 'border-primary/40 ring-1 ring-primary/15' : ''
                }`}
            >
                <div
                    onClick={() => onToggleDoc('charter')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-page transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-[8px] bg-primary/10 text-primary font-mono font-bold flex items-center justify-center text-sm shrink-0">
                            2
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-display font-bold text-sm sm:text-base text-text-main tracking-tight">
                                    Project Charter / Piagam Proyek (Fase 2)
                                </h3>
                                {project.charter_approval ? (
                                    <span
                                        className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border ${project.charter_approval.status_badge?.class}`}
                                    >
                                        {project.charter_approval.status_badge?.text}
                                    </span>
                                ) : (
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-slate-100 text-text-muted">
                                        Belum Ditetapkan
                                    </span>
                                )}
                                {activeDocSection === 'charter' && (
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-primary text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-xs text-text-muted truncate mt-0.5">
                                Piagam proyek berisi tujuan, ruang lingkup, risiko, dan pengesahan antara PO dan PM.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {charterTemplate && (
                            <a
                                href={`/templates/${charterTemplate.id}/download`}
                                className="px-3 py-1.5 rounded-[6px] bg-surface text-primary hover:bg-primary/5 font-medium text-xs transition flex items-center gap-1.5 border border-border shrink-0"
                            >
                                <Download className="w-3.5 h-3.5" />
                                <span>Template Charter</span>
                            </a>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('charter')}
                            className="p-1.5 rounded-[6px] text-text-muted hover:text-text-main hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.charter ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.charter && (
                    <div className="px-6 pb-6 pt-4 border-t border-border space-y-5">
                        <div className="bg-page p-5 rounded-[10px] border border-border flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <div className="flex items-center gap-2 mb-1">
                                    <span className="text-xs font-medium text-text-muted">Status Persetujuan Charter:</span>
                                    {project.charter_approval ? (
                                        <span
                                            className={`px-2.5 py-0.5 text-xs font-medium rounded-full border ${project.charter_approval.status_badge?.class}`}
                                        >
                                            {project.charter_approval.status_badge?.text}
                                        </span>
                                    ) : (
                                        <span className="px-2.5 py-0.5 text-xs font-medium rounded-full bg-slate-200 text-text-muted">
                                            Belum Ditetapkan
                                        </span>
                                    )}
                                </div>
                                {project.latest_charter_document && (
                                    <>
                                        <p className="text-xs text-text-main">
                                            Berkas Terkini: <strong>{project.latest_charter_document.original_name}</strong> (Versi{' '}
                                            {project.latest_charter_document.version})
                                        </p>
                                        {project.charter_approval?.notes && (
                                            <p className="text-xs text-text-muted mt-1 italic">
                                                Catatan PO: &ldquo;{project.charter_approval.notes}&rdquo;
                                            </p>
                                        )}
                                    </>
                                )}
                            </div>

                            {project.latest_charter_document && (
                                <a
                                    href={`/documents/${project.latest_charter_document.id}/download`}
                                    className="genesis-btn-primary px-4 py-2 text-xs shrink-0 flex items-center gap-1.5"
                                >
                                    <Download className="w-4 h-4" />
                                    <span>Unduh Berkas Charter (v{project.latest_charter_document.version})</span>
                                </a>
                            )}
                        </div>

                        {permissions.is_pm && !project.is_read_only && (
                            <div className="border border-border rounded-[10px] p-5 bg-surface">
                                <h4 className="font-display font-bold text-sm text-text-main mb-1">Unggah / Perbarui Berkas Project Charter</h4>
                                <p className="text-xs text-text-muted mb-3">
                                    Versi dokumen akan otomatis meningkat setiap kali Anda mengunggah berkas revisi baru.
                                </p>

                                <form onSubmit={submitCharter} className="space-y-3">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">
                                                File Charter (PDF / DOCX) <span className="text-error">*</span>
                                            </label>
                                            <input
                                                type="file"
                                                required
                                                accept=".pdf,.doc,.docx"
                                                onChange={(e) => charterUploadForm.setData('file', e.target.files?.[0] || null)}
                                                className="w-full text-xs text-text-muted file:mr-3 file:py-2 file:px-4 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">
                                                Catatan Pengajuan (Opsional)
                                            </label>
                                            <input
                                                type="text"
                                                value={charterUploadForm.data.notes}
                                                onChange={(e) => charterUploadForm.setData('notes', e.target.value)}
                                                placeholder="Catatan untuk evaluasi PO..."
                                                className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                            />
                                        </div>
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={charterUploadForm.processing}
                                        className="genesis-btn-primary px-4 py-2 text-xs cursor-pointer"
                                    >
                                        {charterUploadForm.processing ? 'Mengunggah...' : 'Unggah Dokumen Charter →'}
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions.is_privileged && project.latest_charter_document && !project.is_read_only && (
                            project.charter_approval?.status === 'approved' ? (
                                <div className="border border-emerald-200 bg-emerald-50/70 rounded-[10px] p-4 flex items-center justify-between gap-3 text-xs">
                                    <div>
                                        <h4 className="font-semibold text-emerald-900">✓ Project Charter Telah Disetujui (Approved)</h4>
                                        <p className="text-emerald-800 mt-0.5">
                                            Project Charter resmi disahkan oleh {project.charter_approval.reviewer_name || 'Product Owner'}
                                            {project.charter_approval.reviewed_at_label && (
                                                <> pada {project.charter_approval.reviewed_at_label}</>
                                            )}
                                            .
                                        </p>
                                    </div>
                                    <span className="px-2.5 py-0.5 rounded-full bg-emerald-600 text-white font-medium text-[11px] shrink-0">
                                        Approved
                                    </span>
                                </div>
                            ) : (
                                <div className="border border-border bg-page rounded-[10px] p-5">
                                    <h4 className="font-display font-bold text-sm text-text-main mb-1">Persetujuan Project Charter (Product Owner)</h4>
                                    <p className="text-xs text-text-muted mb-3">
                                        Tinjau piagam proyek. Jika disetujui, proyek resmi beralih ke tahap pelaksanaan (On Going).
                                    </p>

                                    <form onSubmit={submitCharterReview} className="space-y-3">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label className="block text-xs font-medium text-text-main mb-1">
                                                    Keputusan Approval <span className="text-error">*</span>
                                                </label>
                                                <select
                                                    required
                                                    value={charterReviewForm.data.status}
                                                    onChange={(e) => charterReviewForm.setData('status', e.target.value)}
                                                    className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                                >
                                                    <option value="approved">Setujui Project Charter (Lanjut On Going)</option>
                                                    <option value="revision">Minta Revisi Dokumen</option>
                                                    <option value="rejected">Tolak Project Charter</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label className="block text-xs font-medium text-text-main mb-1">Catatan Evaluasi PO</label>
                                                <input
                                                    type="text"
                                                    value={charterReviewForm.data.notes}
                                                    onChange={(e) => charterReviewForm.setData('notes', e.target.value)}
                                                    placeholder="Catatan atau masukan untuk PM..."
                                                    className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                                />
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={charterReviewForm.processing}
                                            className="genesis-btn-primary px-4 py-2 text-xs cursor-pointer"
                                        >
                                            Simpan Keputusan Review Charter &rarr;
                                        </button>
                                    </form>
                                </div>
                            )
                        )}

                        <div>
                            <h4 className="font-display font-bold text-xs text-text-muted uppercase tracking-wider mb-2">
                                Riwayat Versi Berkas Project Charter:
                            </h4>
                            <div className="divide-y divide-border border border-border rounded-[10px] overflow-hidden">
                                {(project.charter_documents || []).length === 0 ? (
                                    <div className="p-6 text-center text-neutral text-xs bg-page">
                                        Belum ada file Project Charter yang diunggah.
                                    </div>
                                ) : (
                                    project.charter_documents.map((cDoc) => (
                                        <div key={cDoc.id} className="p-3.5 flex items-center justify-between text-xs hover:bg-page transition">
                                            <div className="flex items-center gap-2">
                                                <span className="font-semibold text-text-main">Versi {cDoc.version}</span>
                                                <span className="text-text-muted">&mdash; {cDoc.original_name}</span>
                                                <span className="text-neutral text-[11px]">({cDoc.created_at_label})</span>
                                            </div>
                                            <a href={`/documents/${cDoc.id}/download`} className="text-primary hover:underline font-medium">
                                                Unduh File &darr;
                                            </a>
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </div>

            {/* 3. KONTRAK KERJA TIM */}
            <div
                id="section-kontrak"
                className={`genesis-card overflow-hidden ${
                    activeDocSection === 'kontrak' ? 'border-primary/40 ring-1 ring-primary/15' : ''
                }`}
            >
                <div
                    onClick={() => onToggleDoc('kontrak')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-page transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-[8px] bg-amber-50 text-warning font-mono font-bold flex items-center justify-center text-sm shrink-0">
                            3
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-display font-bold text-sm sm:text-base text-text-main tracking-tight">
                                    Kontrak Kerja Anggota Tim (Fase 3)
                                </h3>
                                {project.max_team_size !== null ? (
                                    <span
                                        className={`px-2.5 py-0.5 rounded-full text-[11px] font-medium border ${
                                            project.is_team_full
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-primary/10 text-primary border-primary/20'
                                        }`}
                                    >
                                        Kuota Tim: {project.accepted_team_count} / {project.max_team_size} Orang
                                        {project.pending_invite_count > 0 && ` (${project.pending_invite_count} Menunggu)`}
                                    </span>
                                ) : (
                                    <span
                                        className={`px-2.5 py-0.5 rounded-full text-[11px] font-medium border ${
                                            project.accepted_team_count > 0
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-slate-100 text-text-muted border-border'
                                        }`}
                                    >
                                        {project.accepted_team_count} Anggota Aktif
                                    </span>
                                )}
                                {activeDocSection === 'kontrak' && (
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-primary text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-xs text-text-muted truncate mt-0.5">
                                PM mengundang user &amp; melampirkan berkas kontrak kerja; anggota tim menyetujui lewat inbox.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {kontrakTemplate && (
                            <a
                                href={`/templates/${kontrakTemplate.id}/download`}
                                className="px-3 py-1.5 rounded-[6px] bg-surface text-primary hover:bg-primary/5 font-medium text-xs transition flex items-center gap-1.5 border border-border shrink-0"
                            >
                                <Download className="w-3.5 h-3.5" />
                                <span>Template Kontrak</span>
                            </a>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('kontrak')}
                            className="p-1.5 rounded-[6px] text-text-muted hover:text-text-main hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.kontrak ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.kontrak && (
                    <div className="px-6 pb-6 pt-4 border-t border-border space-y-5">
                        {permissions.is_pm && !project.is_read_only && (
                            project.is_team_full ? (
                                <div className="p-4 rounded-[10px] border border-emerald-200 bg-emerald-50/70 text-xs text-emerald-900 space-y-1">
                                    <p className="font-semibold">
                                        🔒 Kuota Anggota Tim Sudah Terpenuhi ({project.accepted_team_count} / {project.max_team_size} Orang)
                                    </p>
                                    <p className="text-[11px] text-emerald-800">
                                        Jumlah anggota tim aktif sudah mencapai batas maksimal yang ditetapkan saat pengajuan bidding. Anda tidak
                                        dapat mengundang anggota tambahan melebihi kuota tersebut.
                                    </p>
                                </div>
                            ) : (
                                <div className="bg-page p-5 rounded-[10px] border border-border space-y-3">
                                    <div>
                                        <h4 className="font-display font-bold text-sm text-text-main mb-1">
                                            Undang Anggota Tim &amp; Lampirkan Kontrak Kerja
                                        </h4>
                                        <p className="text-xs text-text-muted">
                                            Pilih calon anggota (user), tentukan posisinya, dan sertakan berkas kontrak kerja.
                                        </p>
                                    </div>

                                    {project.max_team_size !== null &&
                                        project.pending_invite_count > 0 &&
                                        project.accepted_team_count + project.pending_invite_count >= project.max_team_size && (
                                            <div className="p-3 rounded-[8px] bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                                <strong>Perhatian:</strong> Tersisa{' '}
                                                <strong>{project.max_team_size - project.accepted_team_count}</strong> slot anggota tim dan saat ini
                                                sudah ada <strong>{project.pending_invite_count}</strong> undangan menunggu konfirmasi.
                                            </div>
                                        )}

                                    <form onSubmit={submitInvite} className="space-y-4">
                                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <div>
                                                <label className="block text-xs font-medium text-text-main mb-1">
                                                    Cari &amp; Pilih User / Calon Anggota <span className="text-error">*</span>
                                                </label>
                                                {selectedInviteUser ? (
                                                    <div className="flex items-center justify-between gap-2 px-3 py-2 rounded-[6px] border border-emerald-300 bg-emerald-50/70 text-xs">
                                                        <div className="min-w-0">
                                                            <p className="font-semibold text-emerald-950 truncate">{selectedInviteUser.name}</p>
                                                            <p className="text-[11px] text-emerald-800 truncate">
                                                                [{selectedInviteUser.role_label}] &bull; {selectedInviteUser.email}
                                                            </p>
                                                        </div>
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                teamInviteForm.setData('user_id', '');
                                                                setUserSearchQuery('');
                                                            }}
                                                            className="px-2 py-1 rounded-[6px] bg-surface border border-emerald-200 text-emerald-800 hover:bg-rose-50 hover:text-error hover:border-rose-200 text-[11px] font-medium flex items-center gap-1 shrink-0 cursor-pointer"
                                                        >
                                                            <X className="w-3 h-3" />
                                                            <span>Ganti</span>
                                                        </button>
                                                    </div>
                                                ) : (
                                                    <div className="relative">
                                                        <Search className="w-3.5 h-3.5 text-neutral absolute left-3 top-2.5 pointer-events-none" />
                                                        <input
                                                            type="text"
                                                            value={userSearchQuery}
                                                            disabled={availableUsersForTeam.length === 0}
                                                            onChange={(e) => {
                                                                setUserSearchQuery(e.target.value);
                                                                setInviteClientError('');
                                                            }}
                                                            placeholder={
                                                                availableUsersForTeam.length === 0
                                                                    ? 'Tidak ada user tersedia'
                                                                    : 'Ketik nama atau email user...'
                                                            }
                                                            className="w-full pl-8 pr-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none disabled:bg-slate-100"
                                                        />
                                                        {trimmedUserQuery !== '' && (
                                                            <div className="mt-1.5 border border-border rounded-[8px] bg-surface shadow-sm max-h-48 overflow-y-auto divide-y divide-border">
                                                                {filteredInviteUsers.length === 0 ? (
                                                                    <div className="p-2.5 text-[11px] text-neutral text-center">
                                                                        Tidak ada user tersedia yang cocok.
                                                                    </div>
                                                                ) : (
                                                                    filteredInviteUsers.map((au) => (
                                                                        <button
                                                                            key={au.id}
                                                                            type="button"
                                                                            onClick={() => {
                                                                                teamInviteForm.setData('user_id', String(au.id));
                                                                                setUserSearchQuery('');
                                                                                setInviteClientError('');
                                                                            }}
                                                                            className="w-full text-left px-3 py-2 hover:bg-page transition flex items-center justify-between gap-2 cursor-pointer"
                                                                        >
                                                                            <div className="min-w-0">
                                                                                <p className="text-xs font-semibold text-text-main truncate">
                                                                                    {au.name}
                                                                                </p>
                                                                                <p className="text-[11px] text-text-muted truncate">
                                                                                    {au.email} &bull; {au.role_label}
                                                                                </p>
                                                                            </div>
                                                                            <span className="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-medium shrink-0">
                                                                                Pilih
                                                                            </span>
                                                                        </button>
                                                                    ))
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>
                                                )}
                                                {(inviteClientError || teamInviteForm.errors.user_id) && (
                                                    <p className="text-[11px] text-error font-medium mt-1">
                                                        {inviteClientError || teamInviteForm.errors.user_id}
                                                    </p>
                                                )}
                                                {availableUsersForTeam.length === 0 ? (
                                                    <p className="text-[11px] text-amber-800 bg-amber-50 p-1.5 rounded-[6px] border border-amber-200 mt-1">
                                                        ⚠️ Seluruh user saat ini sedang aktif bertugas di dalam proyek lain.
                                                    </p>
                                                ) : !selectedInviteUser && trimmedUserQuery === '' ? (
                                                    <p className="text-[11px] text-text-muted mt-1">
                                                        * Ketik nama atau email user untuk menampilkan hasil pencarian calon anggota tim yang tersedia.
                                                    </p>
                                                ) : null}
                                            </div>
                                            <div>
                                                <label className="block text-xs font-medium text-text-main mb-1">
                                                    Peran dalam Proyek <span className="text-error">*</span>
                                                </label>
                                                <input
                                                    type="text"
                                                    required
                                                    value={teamInviteForm.data.role_in_project}
                                                    onChange={(e) => teamInviteForm.setData('role_in_project', e.target.value)}
                                                    placeholder="Contoh: Frontend Developer"
                                                    className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs outline-none"
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-xs font-medium text-text-main mb-1">
                                                    Lampirkan Kontrak Kerja (PDF/DOCX) <span className="text-error">*</span>
                                                </label>
                                                <input
                                                    type="file"
                                                    required
                                                    accept=".pdf,.doc,.docx"
                                                    onChange={(e) => teamInviteForm.setData('contract_file', e.target.files?.[0] || null)}
                                                    className="w-full text-xs text-text-muted file:mr-2 file:py-1.5 file:px-3 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary file:text-white"
                                                />
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={teamInviteForm.processing}
                                            className="genesis-btn-primary px-4 py-2 text-xs cursor-pointer"
                                        >
                                            {teamInviteForm.processing ? 'Mengirim...' : 'Kirim Undangan & Kontrak Kerja →'}
                                        </button>
                                    </form>
                                </div>
                            )
                        )}

                        <div className="divide-y divide-border border border-border rounded-[10px] overflow-hidden">
                            {(() => {
                                const visibleMembers = (project.team_members || []).filter((tm) => tm.status !== 'rejected');
                                return visibleMembers.length === 0 ? (
                                    <div className="p-8 text-center text-neutral text-xs bg-page">
                                        Belum ada anggota tim yang aktif atau menunggu konfirmasi pada proyek ini.
                                    </div>
                                ) : (
                                    visibleMembers.map((tm) => (
                                        <div
                                            key={tm.id}
                                            className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-page transition"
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

                                            <div className="flex items-center gap-3 shrink-0">
                                                <span
                                                    className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border ${
                                                        tm.status === 'accepted'
                                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                            : 'bg-amber-50 text-amber-800 border-amber-200'
                                                    }`}
                                                >
                                                    {tm.status === 'accepted' ? 'Kontrak Disahkan' : 'Menunggu Konfirmasi'}
                                                </span>
                                                {tm.contract_url && (
                                                    <a
                                                        href={tm.contract_url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="px-3 py-1.5 rounded-[6px] bg-surface border border-border hover:bg-page text-text-main font-medium text-xs transition flex items-center gap-1"
                                                    >
                                                        <span>Unduh Kontrak 📄</span>
                                                    </a>
                                                )}
                                            </div>
                                        </div>
                                    ))
                                );
                            })()}
                        </div>
                    </div>
                )}
            </div>

            {/* 4. SERAH TERIMA & BAST */}
            <div
                id="section-bast"
                className={`genesis-card overflow-hidden ${
                    activeDocSection === 'bast' ? 'border-primary/40 ring-1 ring-primary/15' : ''
                }`}
            >
                <div
                    onClick={() => onToggleDoc('bast')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-page transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-[8px] bg-emerald-50 text-emerald-700 font-mono font-bold flex items-center justify-center text-sm shrink-0">
                            4
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-display font-bold text-sm sm:text-base text-text-main tracking-tight">
                                    Penyelesaian Proyek &amp; Dokumen BAST (Fase 4)
                                </h3>
                                {bastApproval ? (
                                    <span
                                        className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border ${bastApproval.status_badge?.class}`}
                                    >
                                        {bastApproval.status_badge?.text}
                                    </span>
                                ) : project.overall_progress < 100 && !project.is_read_only ? (
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-rose-50 text-rose-700 border border-rose-200">
                                        Terkunci ({project.overall_progress}%)
                                    </span>
                                ) : (
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Siap Serah Terima
                                    </span>
                                )}
                                {activeDocSection === 'bast' && (
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-primary text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-xs text-text-muted truncate mt-0.5">
                                PM mengunggah BAST bertandatangan setelah progres mencapai 100% dan PO mengesahkan serah terima.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {bastTemplate && (
                            <a
                                href={`/templates/${bastTemplate.id}/download`}
                                className="px-3 py-1.5 rounded-[6px] bg-surface text-primary hover:bg-primary/5 font-medium text-xs transition flex items-center gap-1.5 border border-border shrink-0"
                            >
                                <Download className="w-3.5 h-3.5" />
                                <span>Template BAST</span>
                            </a>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('bast')}
                            className="p-1.5 rounded-[6px] text-text-muted hover:text-text-main hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.bast ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.bast && (
                    <div className="px-6 pb-6 pt-4 border-t border-border space-y-5">
                        {bastApproval && (
                            bastRevisionNeeded ? (
                                <div className="p-4 sm:p-5 rounded-[10px] border border-rose-200 bg-rose-50/70 text-rose-950 space-y-2.5 text-xs">
                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span className="text-base">⚠️</span>
                                            <h4 className="font-display font-bold text-sm text-rose-950">
                                                {bastApproval.status === 'rejected'
                                                    ? 'Dokumen BAST Ditolak — Silakan Perbaiki & Ajukan Ulang'
                                                    : 'Dokumen BAST Ditolak / Perlu Revisi — Silakan Perbaiki & Unggah Ulang'}
                                            </h4>
                                        </div>
                                        <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full border bg-rose-100 text-rose-800 border-rose-300 self-start sm:self-auto">
                                            {bastApproval.status_badge?.text}
                                        </span>
                                    </div>
                                    <p className="text-[11px] text-rose-900 leading-relaxed">
                                        Product Owner (<strong>{bastApproval.reviewer_name || project.po.name}</strong>) belum dapat mengesahkan
                                        dokumen BAST
                                        {project.latest_bast_document && (
                                            <>
                                                {' '}
                                                (<strong>Versi {project.latest_bast_document.version}</strong>)
                                            </>
                                        )}
                                        {bastApproval.reviewed_at_label && <> pada {bastApproval.reviewed_at_label}</>}. Silakan perbaiki dokumen
                                        BAST Anda dan unggah ulang versi terbaru melalui form di bawah ini.
                                    </p>
                                    <div className="p-3 rounded-[8px] bg-surface border border-rose-200 text-rose-950">
                                        <span className="text-[10px] font-semibold uppercase tracking-wider text-rose-700 block mb-0.5">
                                            Catatan Revisi dari Product Owner:
                                        </span>
                                        <p className="text-xs font-medium">
                                            {bastApproval.notes ||
                                                'Tidak ada catatan spesifik. Mohon periksa kembali kelengkapan isi serta tanda tangan dokumen BAST.'}
                                        </p>
                                    </div>
                                </div>
                            ) : bastApproval.status === 'submitted' ? (
                                <div className="p-4 rounded-[10px] border border-primary/20 bg-primary/5 text-text-main text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <p className="font-semibold">
                                            ⏳ Dokumen BAST (Versi {project.latest_bast_document?.version ?? 1}) Sedang Ditinjau Product Owner
                                        </p>
                                        <p className="text-[11px] text-text-muted mt-0.5">
                                            Menunggu persetujuan dan pengesahan akhir dari PO sebelum proyek resmi ditutup sebagai selesai.
                                        </p>
                                    </div>
                                    <span
                                        className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border shrink-0 self-start sm:self-auto ${bastApproval.status_badge?.class}`}
                                    >
                                        {bastApproval.status_badge?.text}
                                    </span>
                                </div>
                            ) : bastApproval.status === 'approved' ? (
                                <div className="p-4 rounded-[10px] border border-emerald-200 bg-emerald-50/70 text-emerald-950 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <p className="font-semibold">✓ Dokumen BAST Telah Disetujui &amp; Proyek Resmi Selesai</p>
                                        <p className="text-[11px] text-emerald-800 mt-0.5">
                                            Disahkan oleh <strong>{bastApproval.reviewer_name || project.po.name}</strong>
                                            {bastApproval.reviewed_at_label && <> pada {bastApproval.reviewed_at_label}</>}.
                                            {bastApproval.notes && <> Catatan PO: &ldquo;{bastApproval.notes}&rdquo;</>}
                                        </p>
                                    </div>
                                    <span className="px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-emerald-600 text-white shrink-0 self-start sm:self-auto">
                                        Disetujui
                                    </span>
                                </div>
                            ) : null
                        )}

                        {permissions.is_pm && !project.is_read_only && (
                            project.overall_progress < 100 ? (
                                <div className="border border-rose-200 rounded-[10px] p-5 bg-rose-50/70 text-xs text-rose-900 space-y-1.5">
                                    <div className="flex items-center gap-2">
                                        <span className="text-base">🔒</span>
                                        <h4 className="font-display font-bold text-sm text-rose-950">Form Pengajuan BAST Terkunci</h4>
                                    </div>
                                    <p className="text-[11px] text-rose-800 leading-relaxed">
                                        Pengajuan Berita Acara Serah Terima (BAST) dan penyelesaian proyek hanya dapat dilakukan setelah seluruh
                                        progres pengerjaan proyek mencapai <strong>100% tuntas</strong> (seluruh milestone dan task selesai
                                        dikerjakan).
                                    </p>
                                    <p className="text-[11px] font-semibold text-rose-900 mt-1">
                                        Capaian progres saat ini:{' '}
                                        <span className="text-error font-mono font-bold">{project.overall_progress}%</span>
                                    </p>
                                </div>
                            ) : (
                                <div
                                    className={`border rounded-[10px] p-5 ${
                                        bastRevisionNeeded ? 'border-rose-200 bg-surface' : 'border-border bg-surface'
                                    }`}
                                >
                                    <h4 className="font-display font-bold text-sm text-text-main mb-1">
                                        {bastRevisionNeeded
                                            ? `Unggah Revisi Dokumen BAST (Versi ${(project.latest_bast_document?.version ?? 1) + 1})`
                                            : 'Unggah Dokumen BAST (Berita Acara Serah Terima)'}
                                    </h4>
                                    <p className="text-xs text-text-muted mb-3">
                                        {bastRevisionNeeded
                                            ? 'Unggah berkas BAST yang sudah diperbaiki sesuai catatan PO di atas untuk diajukan kembali.'
                                            : 'Unggah dokumen resmi BAST bertandatangan. Status proyek akan beralih ke Handover menunggu pengesahan PO.'}
                                    </p>

                                    <form onSubmit={submitBastUpload} className="space-y-3">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label className="block text-xs font-medium text-text-main mb-1">
                                                    File BAST (PDF / DOCX) <span className="text-error">*</span>
                                                </label>
                                                <input
                                                    type="file"
                                                    required
                                                    accept=".pdf,.doc,.docx"
                                                    onChange={(e) => bastUploadForm.setData('file', e.target.files?.[0] || null)}
                                                    className="w-full text-xs text-text-muted file:mr-3 file:py-2 file:px-4 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-emerald-600 file:text-white"
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-xs font-medium text-text-main mb-1">
                                                    Catatan Serah Terima (Opsional)
                                                </label>
                                                <input
                                                    type="text"
                                                    value={bastUploadForm.data.notes}
                                                    onChange={(e) => bastUploadForm.setData('notes', e.target.value)}
                                                    placeholder={
                                                        bastRevisionNeeded
                                                            ? 'Jelaskan perbaikan BAST yang telah dilakukan...'
                                                            : 'Catatan kelengkapan penyerahan...'
                                                    }
                                                    className="w-full px-3 py-2 rounded-[6px] border border-border bg-surface text-xs outline-none"
                                                />
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={bastUploadForm.processing}
                                            className={`px-4 py-2 rounded-[6px] text-white font-medium text-xs transition cursor-pointer ${
                                                bastRevisionNeeded ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-700 hover:bg-emerald-800'
                                            }`}
                                        >
                                            {bastUploadForm.processing
                                                ? 'Mengunggah...'
                                                : bastRevisionNeeded
                                                ? 'Kirim Revisi Dokumen BAST →'
                                                : 'Ajukan Dokumen BAST →'}
                                        </button>
                                    </form>
                                </div>
                            )
                        )}

                        {permissions.is_privileged && project.latest_bast_document && !project.is_read_only && (
                            <div className="border border-emerald-200 bg-emerald-50/40 rounded-[10px] p-5">
                                <div className="flex items-center gap-2 mb-1">
                                    <span className="text-lg">🎓</span>
                                    <h4 className="font-display font-bold text-sm text-emerald-950">
                                        Persetujuan BAST &amp; Penguncian Proyek Selesai (Product Owner)
                                    </h4>
                                </div>
                                <p className="text-xs text-emerald-800 mb-4">
                                    Jika Anda menyetujui BAST ini, proyek resmi dinyatakan SELESAI dan seluruh data akan dikunci permanen sebagai
                                    arsip portofolio TEFA.
                                </p>

                                <form onSubmit={submitBastReview} className="space-y-3">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">
                                                Keputusan BAST <span className="text-error">*</span>
                                            </label>
                                            <select
                                                required
                                                value={bastReviewForm.data.status}
                                                onChange={(e) => {
                                                    const nextStatus = e.target.value;
                                                    bastReviewForm.setData((prev) => ({
                                                        ...prev,
                                                        status: nextStatus,
                                                        signed_file: nextStatus === 'approved' ? prev.signed_file : null,
                                                    }));
                                                    setBastReviewClientError('');
                                                }}
                                                className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                            >
                                                <option value="approved">Setujui BAST &amp; Tutup Proyek Sebagai SELESAI (Arsip)</option>
                                                <option value="revision">Minta Revisi Dokumen BAST</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">Catatan Serah Terima</label>
                                            <input
                                                type="text"
                                                value={bastReviewForm.data.notes}
                                                onChange={(e) => bastReviewForm.setData('notes', e.target.value)}
                                                placeholder="Catatan penilaian serah terima..."
                                                className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                            />
                                        </div>
                                    </div>

                                    {bastReviewForm.data.status === 'approved' && (
                                        <div className="p-3.5 rounded-[10px] border border-emerald-200 bg-surface space-y-1.5">
                                            <label className="block text-xs font-semibold text-emerald-950">
                                                Unggah Dokumen BAST yang Sudah Ditandatangani PO (PDF / DOCX){' '}
                                                <span className="text-error">*</span>
                                            </label>
                                            <p className="text-[11px] text-text-muted">
                                                Wajib melampirkan dokumen BAST resmi yang telah ditandatangani oleh Product Owner sebelum mengesahkan
                                                penyelesaian proyek.
                                            </p>
                                            <input
                                                type="file"
                                                required
                                                accept=".pdf,.doc,.docx"
                                                onChange={(e) => {
                                                    bastReviewForm.setData('signed_file', e.target.files?.[0] || null);
                                                    setBastReviewClientError('');
                                                }}
                                                className="w-full text-xs text-text-muted file:mr-3 file:py-1.5 file:px-3 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-emerald-700 file:text-white cursor-pointer border border-border rounded-[6px] p-1 bg-surface"
                                            />
                                            {(bastReviewClientError || bastReviewForm.errors.signed_file) && (
                                                <p className="text-[11px] font-medium text-error">
                                                    {bastReviewClientError || bastReviewForm.errors.signed_file}
                                                </p>
                                            )}
                                        </div>
                                    )}

                                    <button
                                        type="submit"
                                        disabled={bastReviewForm.processing}
                                        className="px-5 py-2.5 rounded-[6px] bg-emerald-700 hover:bg-emerald-800 disabled:bg-slate-400 text-white font-medium text-xs transition cursor-pointer"
                                    >
                                        {bastReviewForm.processing ? 'Memproses...' : 'Konfirmasi & Sahkan BAST →'}
                                    </button>
                                </form>
                            </div>
                        )}

                        <div>
                            <h4 className="font-display font-bold text-xs text-text-muted uppercase tracking-wider mb-2">Riwayat Berkas BAST:</h4>
                            <div className="divide-y divide-border border border-border rounded-[10px] overflow-hidden">
                                {(project.bast_documents || []).length === 0 ? (
                                    <div className="p-6 text-center text-neutral text-xs bg-page">Belum ada dokumen BAST yang diunggah.</div>
                                ) : (
                                    project.bast_documents.map((bDoc) => (
                                        <div key={bDoc.id} className="p-3.5 flex items-center justify-between text-xs hover:bg-page transition">
                                            <div>
                                                <span className="font-semibold text-text-main">Versi {bDoc.version}</span>
                                                <span className="text-text-muted"> &mdash; {bDoc.original_name}</span>
                                                <span className="text-neutral text-[11px]"> ({bDoc.created_at_label})</span>
                                            </div>
                                            <a href={`/documents/${bDoc.id}/download`} className="text-primary hover:underline font-medium">
                                                Unduh File &darr;
                                            </a>
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
