import React, { useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { ChevronDown, Download } from 'lucide-react';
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

    const tplForm = useForm({
        proposal_template_file: null,
        template_id: project.template?.id ? String(project.template.id) : '',
    });

    const charterUploadForm = useForm({ file: null, notes: '' });
    const charterReviewForm = useForm({ status: 'approved', notes: '' });
    const teamInviteForm = useForm({ user_id: '', role_in_project: '', contract_file: null });
    const bastUploadForm = useForm({ file: null, notes: '' });
    const bastReviewForm = useForm({ status: 'approved', notes: '' });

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
        teamInviteForm.post(`/projects/${project.id}/team/invite`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => teamInviteForm.reset(),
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
        bastReviewForm.post(`/projects/${project.id}/bast/review`, { preserveScroll: true });
    };

    return (
        <div className="space-y-4">
            {/* HEADER HUB */}
            <div className="p-4 sm:p-5 rounded-xl bg-surface border border-slate-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shadow-xs">
                <div>
                    <h3 className="text-sm font-extrabold text-logo-blue uppercase tracking-wider">
                        Pusat Bidding &amp; Berkas Dokumen Proyek
                    </h3>
                    <p className="text-xs text-slate-500 mt-0.5">
                        Tahap dokumen yang sedang aktif terbuka otomatis. Klik judul kartu lain untuk membuka atau menutup rinciannya.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-1.5 text-xs shrink-0">
                    {DOC_PILLS.map((pill) => (
                        <button
                            key={pill.key}
                            type="button"
                            onClick={() => onSelectDocPill(pill.key)}
                            className={`px-3 py-1.5 rounded-md border font-bold transition cursor-pointer ${
                                openDoc[pill.key]
                                    ? 'bg-accent text-white border-accent'
                                    : 'bg-page hover:bg-accent hover:text-white border-slate-200 text-slate-700'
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
                className={`bg-surface rounded-xl border shadow-xs overflow-hidden ${
                    activeDocSection === 'proposal' ? 'border-accent/40 ring-1 ring-accent/15' : 'border-slate-200/80'
                }`}
            >
                <div
                    onClick={() => onToggleDoc('proposal')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-slate-50/70 transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-lg bg-accent/10 text-accent font-black flex items-center justify-center text-sm shrink-0">
                            1
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-extrabold text-sm sm:text-base text-logo-blue">Tender &amp; Proposal Bidding (Fase 1)</h3>
                                <span
                                    className={`px-2 py-0.5 text-[10px] font-bold rounded-md border ${
                                        project.pm
                                            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                            : 'bg-blue-50 text-accent border-blue-200'
                                    }`}
                                >
                                    {project.pm ? 'PM Terpilih' : `${proposals.length} Proposal`}
                                </span>
                                {activeDocSection === 'proposal' && (
                                    <span className="px-2 py-0.5 text-[10px] font-extrabold rounded-md bg-accent text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-[11px] text-slate-500 truncate">
                                PM mengunggah proposal &amp; charter, PO mengevaluasi dan menetapkan pemenang tender.
                            </p>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {project.template && (
                            <a
                                href={`/templates/${project.template.id}/download`}
                                className="px-3 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-[11px] transition flex items-center gap-1.5 border border-blue-200"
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
                                className="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-900 text-white font-bold text-[11px] transition cursor-pointer"
                            >
                                Atur Template
                            </button>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('proposal')}
                            className="p-1.5 rounded-md text-slate-400 hover:text-logo-blue hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.proposal ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.proposal && (
                    <div className="px-6 pb-6 pt-4 border-t border-slate-100 space-y-5">
                        {showPoTplSetting && permissions.is_privileged && !project.is_read_only && (
                            <div className="bg-blue-50/70 border border-blue-200 p-5 rounded-lg space-y-3">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <h4 className="font-bold text-sm text-logo-blue">Pengaturan File Template Proposal (Product Owner)</h4>
                                        <p className="text-xs text-slate-600">
                                            Unggah file template proposal baru atau pilih dari repositori template yang ada.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => setShowPoTplSetting(false)}
                                        className="text-xs text-slate-500 hover:text-slate-800 font-bold cursor-pointer"
                                    >
                                        ✕ Tutup
                                    </button>
                                </div>

                                <form onSubmit={submitTpl} className="space-y-3">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">
                                                Unggah File Template Baru (DOCX/PDF)
                                            </label>
                                            <input
                                                type="file"
                                                accept=".pdf,.doc,.docx"
                                                onChange={(e) => tplForm.setData('proposal_template_file', e.target.files?.[0] || null)}
                                                className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">Atau Pilih dari Repositori</label>
                                            <select
                                                value={tplForm.data.template_id}
                                                onChange={(e) => tplForm.setData('template_id', e.target.value)}
                                                className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none"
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
                                            className="px-4 py-2 bg-accent hover:bg-accent-hover text-white font-bold text-xs rounded-md transition shadow-xs cursor-pointer"
                                        >
                                            Simpan Perubahan Template &rarr;
                                        </button>
                                    </div>
                                </form>
                            </div>
                        )}

                        {!permissions.is_po && project.status === 'open_bidding' && (
                            <div className="bg-blue-50/50 p-4 rounded-lg border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h4 className="font-bold text-xs text-logo-blue">
                                        Tertarik Mengajukan Diri Sebagai Project Manager?
                                    </h4>
                                    <p className="text-[11px] text-slate-600">
                                        Formulir lengkap pengajuan proposal, tawaran anggaran, durasi, anggota tim, draf charter, dan milestone tersedia
                                        di tab Detail Proyek.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={onJumpToBiddingForm}
                                    className="px-3.5 py-1.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 cursor-pointer"
                                >
                                    Buka Formulir Bidding &rarr;
                                </button>
                            </div>
                        )}

                        <div className="space-y-4">
                            <h4 className="font-bold text-xs text-logo-blue uppercase tracking-wider">
                                {permissions.is_privileged
                                    ? `Daftar Proposal Peserta Tender (${proposals.length})`
                                    : 'Status Pengajuan Proposal Anda'}
                            </h4>

                            {proposals.length === 0 ? (
                                <div className="p-8 text-center bg-page rounded-lg text-slate-400 text-xs">
                                    Belum ada proposal yang masuk untuk proyek ini.
                                </div>
                            ) : (
                                proposals.map((prop) => (
                                    <div
                                        key={prop.id}
                                        className={`bg-surface border rounded-lg p-5 shadow-xs transition ${
                                            prop.status === 'accepted' ? 'border-emerald-300 bg-emerald-50/20' : 'border-slate-200/80'
                                        }`}
                                    >
                                        <div className="flex flex-col md:flex-row md:items-start justify-between gap-4">
                                            <div className="space-y-2 flex-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="font-bold text-sm text-text-main">{prop.pm_name}</span>
                                                    <span
                                                        className={`px-2.5 py-0.5 text-xs font-bold rounded-md border capitalize ${
                                                            PROPOSAL_STATUS_BADGE[prop.status] || PROPOSAL_STATUS_BADGE.submitted
                                                        }`}
                                                    >
                                                        {prop.status}
                                                    </span>
                                                    {prop.score !== null && prop.score !== undefined && (
                                                        <span className="px-2.5 py-0.5 text-xs font-black rounded-md bg-primary/10 text-primary">
                                                            Skor: {prop.score}/100
                                                        </span>
                                                    )}
                                                </div>

                                                <p className="text-[11px] text-slate-500">Diajukan: {prop.created_at_label}</p>

                                                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2 py-1 text-xs">
                                                    <div className="bg-slate-50 p-2 rounded border border-slate-200">
                                                        <span className="text-[10px] text-slate-400 block uppercase font-bold">Tawaran Budget</span>
                                                        <span className="font-bold text-emerald-700">{formatRupiah(prop.offered_budget)}</span>
                                                    </div>
                                                    <div className="bg-slate-50 p-2 rounded border border-slate-200">
                                                        <span className="text-[10px] text-slate-400 block uppercase font-bold">
                                                            Waktu Pengerjaan
                                                        </span>
                                                        <span className="font-bold text-text-main">{prop.offered_duration} Hari</span>
                                                    </div>
                                                    <div className="bg-slate-50 p-2 rounded border border-slate-200">
                                                        <span className="text-[10px] text-slate-400 block uppercase font-bold">Tim</span>
                                                        <span className="font-bold text-text-main">{prop.team_size} Orang</span>
                                                    </div>
                                                </div>

                                                {prop.milestones_data?.length > 0 && (
                                                    <div className="pt-1">
                                                        <p className="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                                            Rencana Milestone yang Diajukan Calon PM:
                                                        </p>
                                                        <div className="divide-y divide-slate-100 border border-slate-200 rounded text-[11px] bg-slate-50/50">
                                                            {prop.milestones_data.map((ms, i) => (
                                                                <div key={i} className="p-2 flex items-center justify-between">
                                                                    <span className="font-medium text-text-main">{ms.title}</span>
                                                                    <span className="text-slate-500">{ms.date_range_label}</span>
                                                                </div>
                                                            ))}
                                                        </div>
                                                    </div>
                                                )}

                                                {prop.notes && (
                                                    <div className="text-xs text-text-main bg-page p-2.5 rounded-md border border-slate-200/60">
                                                        <strong>Catatan Calon PM:</strong> {prop.notes}
                                                    </div>
                                                )}
                                                {prop.po_notes && (
                                                    <div className="text-xs text-amber-900 bg-amber-50 p-2.5 rounded-md border border-amber-200/80">
                                                        <strong>Catatan Review PO:</strong> {prop.po_notes}
                                                    </div>
                                                )}

                                                <div className="pt-2">
                                                    <p className="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                                                        Berkas Terlampir (Proposal &amp; Charter):
                                                    </p>
                                                    <div className="flex flex-wrap gap-2">
                                                        {(prop.documents || []).map((doc) => (
                                                            <a
                                                                key={doc.id}
                                                                href={`/documents/${doc.id}/download`}
                                                                className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                                            >
                                                                <span className="capitalize">
                                                                    {doc.document_type} v{doc.version}
                                                                </span>
                                                                <span className="text-slate-400 text-[10px]">({doc.original_name})</span>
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
                                                    <div className="w-full md:w-72 bg-page p-4 rounded-xl border border-slate-200/80 flex flex-col justify-between gap-3 shrink-0">
                                                        <div>
                                                            <h5 className="text-xs font-bold text-logo-blue uppercase tracking-wider mb-1">
                                                                Keputusan Tender
                                                            </h5>
                                                            <p className="text-[11px] text-slate-500 leading-relaxed">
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
                                                            <div className="w-full py-2 px-3 rounded-lg bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                                                                <span>✓ PM Pemenang Terpilih</span>
                                                            </div>
                                                        ) : isRejected ? (
                                                            <div className="w-full py-2 px-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs flex items-center justify-center gap-1.5">
                                                                <span>✕ Proposal Tidak Terpilih</span>
                                                            </div>
                                                        ) : canAward ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => handleAward(prop)}
                                                                className="w-full py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs transition shadow-xs flex items-center justify-center gap-1.5 cursor-pointer"
                                                            >
                                                                <span>🏆 Tetapkan Sebagai PM</span>
                                                            </button>
                                                        ) : (
                                                            <div className="w-full py-2 px-3 rounded-lg bg-slate-100 border border-slate-200 text-slate-500 font-medium text-xs text-center">
                                                                Tender Telah Selesai
                                                            </div>
                                                        )}
                                                    </div>
                                                );
                                            })()}

                                            {!permissions.is_privileged && prop.status === 'revision' && !project.is_read_only && (
                                                <div className="w-full md:w-72 bg-amber-50 p-4 rounded-lg border border-amber-300 space-y-2 shrink-0">
                                                    <h5 className="text-xs font-bold text-amber-900">PO Meminta Revisi Proposal</h5>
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
                className={`bg-surface rounded-xl border shadow-xs overflow-hidden ${
                    activeDocSection === 'charter' ? 'border-accent/40 ring-1 ring-accent/15' : 'border-slate-200/80'
                }`}
            >
                <div
                    onClick={() => onToggleDoc('charter')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-slate-50/70 transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-lg bg-primary/10 text-primary font-black flex items-center justify-center text-sm shrink-0">
                            2
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-extrabold text-sm sm:text-base text-logo-blue">Project Charter / Piagam Proyek (Fase 2)</h3>
                                {project.charter_approval ? (
                                    <span
                                        className={`px-2 py-0.5 text-[10px] font-bold rounded-md border ${project.charter_approval.status_badge?.class}`}
                                    >
                                        {project.charter_approval.status_badge?.text}
                                    </span>
                                ) : (
                                    <span className="px-2 py-0.5 text-[10px] font-medium rounded-md bg-slate-100 text-slate-600">
                                        Belum Ditetapkan
                                    </span>
                                )}
                                {activeDocSection === 'charter' && (
                                    <span className="px-2 py-0.5 text-[10px] font-extrabold rounded-md bg-accent text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-[11px] text-slate-500 truncate">
                                Piagam proyek berisi tujuan, ruang lingkup, risiko, dan pengesahan antara PO dan PM.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {charterTemplate && (
                            <a
                                href={`/templates/${charterTemplate.id}/download`}
                                className="px-3 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-[11px] transition flex items-center gap-1.5 border border-blue-200 shrink-0"
                            >
                                <Download className="w-3.5 h-3.5" />
                                <span>Template Charter</span>
                            </a>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('charter')}
                            className="p-1.5 rounded-md text-slate-400 hover:text-logo-blue hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.charter ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.charter && (
                    <div className="px-6 pb-6 pt-4 border-t border-slate-100 space-y-5">
                        <div className="bg-page p-5 rounded-lg border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div>
                                <div className="flex items-center gap-2 mb-1">
                                    <span className="text-xs font-semibold text-slate-500">Status Persetujuan Charter:</span>
                                    {project.charter_approval ? (
                                        <span
                                            className={`px-2.5 py-0.5 text-xs font-bold rounded-md border ${project.charter_approval.status_badge?.class}`}
                                        >
                                            {project.charter_approval.status_badge?.text}
                                        </span>
                                    ) : (
                                        <span className="px-2.5 py-0.5 text-xs font-medium rounded-md bg-slate-200 text-slate-600">
                                            Belum Ditetapkan
                                        </span>
                                    )}
                                </div>
                                {project.latest_charter_document && (
                                    <>
                                        <p className="text-xs text-slate-700">
                                            Berkas Terkini: <strong>{project.latest_charter_document.original_name}</strong> (Versi{' '}
                                            {project.latest_charter_document.version})
                                        </p>
                                        {project.charter_approval?.notes && (
                                            <p className="text-xs text-slate-500 mt-1 italic">
                                                Catatan PO: &ldquo;{project.charter_approval.notes}&rdquo;
                                            </p>
                                        )}
                                    </>
                                )}
                            </div>

                            {project.latest_charter_document && (
                                <a
                                    href={`/documents/${project.latest_charter_document.id}/download`}
                                    className="px-4 py-2 rounded-md bg-primary hover:bg-primary-hover text-white font-bold text-xs transition shrink-0 flex items-center gap-1.5"
                                >
                                    <Download className="w-4 h-4" />
                                    <span>Unduh Berkas Charter (v{project.latest_charter_document.version})</span>
                                </a>
                            )}
                        </div>

                        {permissions.is_pm && !project.is_read_only && (
                            <div className="border border-slate-200/80 rounded-lg p-5 bg-surface">
                                <h4 className="font-bold text-sm text-logo-blue mb-1">Unggah / Perbarui Berkas Project Charter</h4>
                                <p className="text-xs text-slate-500 mb-3">
                                    Versi dokumen akan otomatis meningkat setiap kali Anda mengunggah berkas revisi baru.
                                </p>

                                <form onSubmit={submitCharter} className="space-y-3">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">
                                                File Charter (PDF / DOCX) <span className="text-rose-500">*</span>
                                            </label>
                                            <input
                                                type="file"
                                                required
                                                accept=".pdf,.doc,.docx"
                                                onChange={(e) => charterUploadForm.setData('file', e.target.files?.[0] || null)}
                                                className="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">
                                                Catatan Pengajuan (Opsional)
                                            </label>
                                            <input
                                                type="text"
                                                value={charterUploadForm.data.notes}
                                                onChange={(e) => charterUploadForm.setData('notes', e.target.value)}
                                                placeholder="Catatan untuk evaluasi PO..."
                                                className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:border-accent outline-none"
                                            />
                                        </div>
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={charterUploadForm.processing}
                                        className="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs transition cursor-pointer"
                                    >
                                        {charterUploadForm.processing ? 'Mengunggah...' : 'Unggah Dokumen Charter →'}
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions.is_privileged && project.latest_charter_document && !project.is_read_only && (
                            project.charter_approval?.status === 'approved' ? (
                                <div className="border border-emerald-200 bg-emerald-50/70 rounded-lg p-4 flex items-center justify-between gap-3 text-xs">
                                    <div>
                                        <h4 className="font-bold text-emerald-900">✓ Project Charter Telah Disetujui (Approved)</h4>
                                        <p className="text-emerald-800 mt-0.5">
                                            Project Charter resmi disahkan oleh {project.charter_approval.reviewer_name || 'Product Owner'}
                                            {project.charter_approval.reviewed_at_label && (
                                                <> pada {project.charter_approval.reviewed_at_label}</>
                                            )}
                                            .
                                        </p>
                                    </div>
                                    <span className="px-2.5 py-1 rounded-md bg-emerald-600 text-white font-bold text-[11px] shrink-0">
                                        Approved
                                    </span>
                                </div>
                            ) : (
                                <div className="border border-blue-200 bg-blue-50/50 rounded-lg p-5">
                                    <h4 className="font-bold text-sm text-logo-blue mb-1">Persetujuan Project Charter (Product Owner)</h4>
                                    <p className="text-xs text-slate-600 mb-3">
                                        Tinjau piagam proyek. Jika disetujui, proyek resmi beralih ke tahap pelaksanaan (On Going).
                                    </p>

                                    <form onSubmit={submitCharterReview} className="space-y-3">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label className="block text-xs font-semibold text-text-main mb-1">
                                                    Keputusan Approval <span className="text-rose-500">*</span>
                                                </label>
                                                <select
                                                    required
                                                    value={charterReviewForm.data.status}
                                                    onChange={(e) => charterReviewForm.setData('status', e.target.value)}
                                                    className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white focus:border-accent outline-none"
                                                >
                                                    <option value="approved">Setujui Project Charter (Lanjut On Going)</option>
                                                    <option value="revision">Minta Revisi Dokumen</option>
                                                    <option value="rejected">Tolak Project Charter</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label className="block text-xs font-semibold text-text-main mb-1">Catatan Evaluasi PO</label>
                                                <input
                                                    type="text"
                                                    value={charterReviewForm.data.notes}
                                                    onChange={(e) => charterReviewForm.setData('notes', e.target.value)}
                                                    placeholder="Catatan atau masukan untuk PM..."
                                                    className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs focus:border-accent outline-none"
                                                />
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={charterReviewForm.processing}
                                            className="px-4 py-2 rounded-md bg-logo-blue hover:bg-logo-blue-hover text-white font-bold text-xs transition cursor-pointer"
                                        >
                                            Simpan Keputusan Review Charter &rarr;
                                        </button>
                                    </form>
                                </div>
                            )
                        )}

                        <div>
                            <h4 className="font-bold text-xs text-slate-400 uppercase tracking-wider mb-2">
                                Riwayat Versi Berkas Project Charter:
                            </h4>
                            <div className="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                                {(project.charter_documents || []).length === 0 ? (
                                    <div className="p-6 text-center text-slate-400 text-xs bg-page">
                                        Belum ada file Project Charter yang diunggah.
                                    </div>
                                ) : (
                                    project.charter_documents.map((cDoc) => (
                                        <div key={cDoc.id} className="p-3.5 flex items-center justify-between text-xs hover:bg-slate-50 transition">
                                            <div className="flex items-center gap-2">
                                                <span className="font-bold text-text-main">Versi {cDoc.version}</span>
                                                <span className="text-slate-500">&mdash; {cDoc.original_name}</span>
                                                <span className="text-slate-400 text-[11px]">({cDoc.created_at_label})</span>
                                            </div>
                                            <a href={`/documents/${cDoc.id}/download`} className="text-accent hover:underline font-bold">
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
                className={`bg-surface rounded-xl border shadow-xs overflow-hidden ${
                    activeDocSection === 'kontrak' ? 'border-accent/40 ring-1 ring-accent/15' : 'border-slate-200/80'
                }`}
            >
                <div
                    onClick={() => onToggleDoc('kontrak')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-slate-50/70 transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-lg bg-brand-orange/10 text-brand-orange font-black flex items-center justify-center text-sm shrink-0">
                            3
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-extrabold text-sm sm:text-base text-logo-blue">Kontrak Kerja Anggota Tim (Fase 2)</h3>
                                {project.max_team_size !== null ? (
                                    <span
                                        className={`px-2 py-0.5 rounded-md text-[10px] font-bold border ${
                                            project.is_team_full
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-blue-50 text-logo-blue border-blue-200'
                                        }`}
                                    >
                                        Kuota Tim: {project.accepted_team_count} / {project.max_team_size} Orang
                                        {project.pending_invite_count > 0 && ` (${project.pending_invite_count} Menunggu)`}
                                    </span>
                                ) : (
                                    <span
                                        className={`px-2 py-0.5 rounded-md text-[10px] font-bold border ${
                                            project.accepted_team_count > 0
                                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                : 'bg-slate-100 text-slate-600 border-slate-200'
                                        }`}
                                    >
                                        {project.accepted_team_count} Anggota Aktif
                                    </span>
                                )}
                                {activeDocSection === 'kontrak' && (
                                    <span className="px-2 py-0.5 text-[10px] font-extrabold rounded-md bg-accent text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-[11px] text-slate-500 truncate">
                                PM mengundang user &amp; melampirkan berkas kontrak kerja; anggota tim menyetujui lewat inbox.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {kontrakTemplate && (
                            <a
                                href={`/templates/${kontrakTemplate.id}/download`}
                                className="px-3 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-[11px] transition flex items-center gap-1.5 border border-blue-200 shrink-0"
                            >
                                <Download className="w-3.5 h-3.5" />
                                <span>Template Kontrak</span>
                            </a>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('kontrak')}
                            className="p-1.5 rounded-md text-slate-400 hover:text-logo-blue hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.kontrak ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.kontrak && (
                    <div className="px-6 pb-6 pt-4 border-t border-slate-100 space-y-5">
                        {permissions.is_pm && !project.is_read_only && (
                            project.is_team_full ? (
                                <div className="p-4 rounded-lg border border-emerald-200 bg-emerald-50/70 text-xs text-emerald-900 space-y-1">
                                    <p className="font-bold">
                                        🔒 Kuota Anggota Tim Sudah Terpenuhi ({project.accepted_team_count} / {project.max_team_size} Orang)
                                    </p>
                                    <p className="text-[11px] text-emerald-800">
                                        Jumlah anggota tim aktif sudah mencapai batas maksimal yang ditetapkan saat pengajuan bidding. Anda tidak
                                        dapat mengundang anggota tambahan melebihi kuota tersebut.
                                    </p>
                                </div>
                            ) : (
                                <div className="bg-page p-5 rounded-lg border border-slate-200/80 space-y-3">
                                    <div>
                                        <h4 className="font-bold text-sm text-logo-blue mb-1">Undang Anggota Tim &amp; Lampirkan Kontrak Kerja</h4>
                                        <p className="text-xs text-slate-600">
                                            Pilih calon anggota (user), tentukan posisinya, dan sertakan berkas kontrak kerja.
                                        </p>
                                    </div>

                                    {project.max_team_size !== null &&
                                        project.pending_invite_count > 0 &&
                                        project.accepted_team_count + project.pending_invite_count >= project.max_team_size && (
                                            <div className="p-3 rounded-md bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                                                <strong>Perhatian:</strong> Tersisa{' '}
                                                <strong>{project.max_team_size - project.accepted_team_count}</strong> slot anggota tim dan saat ini
                                                sudah ada <strong>{project.pending_invite_count}</strong> undangan menunggu konfirmasi.
                                            </div>
                                        )}

                                    <form onSubmit={submitInvite} className="space-y-4">
                                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <div>
                                                <label className="block text-xs font-semibold text-text-main mb-1">
                                                    Pilih User / Calon Anggota <span className="text-rose-500">*</span>
                                                </label>
                                                <select
                                                    required
                                                    value={teamInviteForm.data.user_id}
                                                    onChange={(e) => teamInviteForm.setData('user_id', e.target.value)}
                                                    className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none"
                                                >
                                                    <option value="">-- Pilih User (Tersedia / Idle) --</option>
                                                    {availableUsersForTeam.length === 0 ? (
                                                        <option value="" disabled>
                                                            -- Tidak ada user yang tersedia (semua aktif di proyek lain) --
                                                        </option>
                                                    ) : (
                                                        availableUsersForTeam.map((au) => (
                                                            <option key={au.id} value={au.id}>
                                                                {au.name} — [{au.role_label}] ({au.email}) • Tersedia
                                                            </option>
                                                        ))
                                                    )}
                                                </select>
                                                {availableUsersForTeam.length === 0 ? (
                                                    <p className="text-[10px] text-amber-700 bg-amber-50 p-1.5 rounded-md border border-amber-200 mt-1">
                                                        ⚠️ Seluruh user saat ini sedang aktif bertugas di dalam proyek lain.
                                                    </p>
                                                ) : (
                                                    <p className="text-[10px] text-slate-500 mt-1">
                                                        * Hanya user yang tidak sedang aktif di proyek lain yang dapat dipilih.
                                                    </p>
                                                )}
                                            </div>
                                            <div>
                                                <label className="block text-xs font-semibold text-text-main mb-1">
                                                    Peran dalam Proyek <span className="text-rose-500">*</span>
                                                </label>
                                                <input
                                                    type="text"
                                                    required
                                                    value={teamInviteForm.data.role_in_project}
                                                    onChange={(e) => teamInviteForm.setData('role_in_project', e.target.value)}
                                                    placeholder="Contoh: Frontend Developer"
                                                    className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs outline-none"
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-xs font-semibold text-text-main mb-1">
                                                    Lampirkan Kontrak Kerja (PDF/DOCX) <span className="text-rose-500">*</span>
                                                </label>
                                                <input
                                                    type="file"
                                                    required
                                                    accept=".pdf,.doc,.docx"
                                                    onChange={(e) => teamInviteForm.setData('contract_file', e.target.files?.[0] || null)}
                                                    className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white"
                                                />
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={teamInviteForm.processing}
                                            className="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs transition cursor-pointer"
                                        >
                                            {teamInviteForm.processing ? 'Mengirim...' : 'Kirim Undangan & Kontrak Kerja →'}
                                        </button>
                                    </form>
                                </div>
                            )
                        )}

                        <div className="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                            {(project.team_members || []).length === 0 ? (
                                <div className="p-8 text-center text-slate-400 text-xs bg-page">
                                    Belum ada anggota tim yang diundang ke proyek ini.
                                </div>
                            ) : (
                                project.team_members.map((tm) => (
                                    <div
                                        key={tm.id}
                                        className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50 transition"
                                    >
                                        <div className="flex items-center gap-3">
                                            <div className="w-9 h-9 rounded-md bg-primary/10 text-primary font-bold flex items-center justify-center text-xs uppercase">
                                                {tm.user_name.slice(0, 2)}
                                            </div>
                                            <div>
                                                <h4 className="text-xs font-bold text-text-main">{tm.user_name}</h4>
                                                <p className="text-[11px] text-slate-500">
                                                    {tm.role_in_project} &bull; {tm.user_email}
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-3 shrink-0">
                                            <span
                                                className={`px-2.5 py-0.5 text-xs font-semibold rounded-md border ${
                                                    tm.status === 'accepted'
                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-300'
                                                        : tm.status === 'rejected'
                                                        ? 'bg-rose-50 text-rose-700 border-rose-300'
                                                        : 'bg-orange-50 text-brand-orange border-orange-200'
                                                }`}
                                            >
                                                {tm.status === 'accepted'
                                                    ? 'Kontrak Disahkan'
                                                    : tm.status === 'rejected'
                                                    ? 'Ditolak'
                                                    : 'Menunggu Konfirmasi'}
                                            </span>
                                            {tm.contract_url && (
                                                <a
                                                    href={tm.contract_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="px-3 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition flex items-center gap-1"
                                                >
                                                    <span>Unduh Kontrak 📄</span>
                                                </a>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                )}
            </div>

            {/* 4. SERAH TERIMA & BAST */}
            <div
                id="section-bast"
                className={`bg-surface rounded-xl border shadow-xs overflow-hidden ${
                    activeDocSection === 'bast' ? 'border-accent/40 ring-1 ring-accent/15' : 'border-slate-200/80'
                }`}
            >
                <div
                    onClick={() => onToggleDoc('bast')}
                    className="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 cursor-pointer hover:bg-slate-50/70 transition select-none"
                >
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-9 h-9 rounded-lg bg-emerald-600/10 text-emerald-700 font-black flex items-center justify-center text-sm shrink-0">
                            4
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h3 className="font-extrabold text-sm sm:text-base text-logo-blue">
                                    Penyelesaian Proyek &amp; Dokumen BAST (Fase 3)
                                </h3>
                                {bastApproval ? (
                                    <span
                                        className={`px-2 py-0.5 text-[10px] font-bold rounded-md border ${bastApproval.status_badge?.class}`}
                                    >
                                        {bastApproval.status_badge?.text}
                                    </span>
                                ) : project.overall_progress < 100 && !project.is_read_only ? (
                                    <span className="px-2 py-0.5 text-[10px] font-bold rounded-md bg-rose-50 text-rose-700 border border-rose-200">
                                        Terkunci ({project.overall_progress}%)
                                    </span>
                                ) : (
                                    <span className="px-2 py-0.5 text-[10px] font-bold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Siap Serah Terima
                                    </span>
                                )}
                                {activeDocSection === 'bast' && (
                                    <span className="px-2 py-0.5 text-[10px] font-extrabold rounded-md bg-accent text-white">Fase Aktif</span>
                                )}
                            </div>
                            <p className="text-[11px] text-slate-500 truncate">
                                PM mengunggah BAST bertandatangan setelah progres mencapai 100% dan PO mengesahkan serah terima.
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-2 shrink-0" onClick={(e) => e.stopPropagation()}>
                        {bastTemplate && (
                            <a
                                href={`/templates/${bastTemplate.id}/download`}
                                className="px-3 py-1.5 rounded-md bg-blue-50 text-accent hover:bg-blue-100 font-bold text-[11px] transition flex items-center gap-1.5 border border-blue-200 shrink-0"
                            >
                                <Download className="w-3.5 h-3.5" />
                                <span>Template BAST</span>
                            </a>
                        )}
                        <button
                            type="button"
                            onClick={() => onToggleDoc('bast')}
                            className="p-1.5 rounded-md text-slate-400 hover:text-logo-blue hover:bg-slate-100 transition cursor-pointer"
                        >
                            <ChevronDown className={`w-4 h-4 transition-transform duration-200 ${openDoc.bast ? 'rotate-180' : ''}`} />
                        </button>
                    </div>
                </div>

                {openDoc.bast && (
                    <div className="px-6 pb-6 pt-4 border-t border-slate-100 space-y-5">
                        {bastApproval && (
                            bastRevisionNeeded ? (
                                <div className="p-4 sm:p-5 rounded-xl border border-rose-300 bg-rose-50/80 text-rose-950 space-y-2.5 text-xs">
                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div className="flex items-center gap-2">
                                            <span className="text-base">⚠️</span>
                                            <h4 className="font-extrabold text-sm text-rose-950">
                                                {bastApproval.status === 'rejected'
                                                    ? 'Dokumen BAST Ditolak — Silakan Perbaiki & Ajukan Ulang'
                                                    : 'Dokumen BAST Ditolak / Perlu Revisi — Silakan Perbaiki & Unggah Ulang'}
                                            </h4>
                                        </div>
                                        <span className="px-2.5 py-0.5 text-[10px] font-bold rounded-md border bg-rose-100 text-rose-800 border-rose-300 self-start sm:self-auto">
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
                                    <div className="p-3 rounded-lg bg-white border border-rose-200 text-rose-950">
                                        <span className="text-[10px] font-bold uppercase tracking-wider text-rose-700 block mb-0.5">
                                            Catatan Revisi dari Product Owner:
                                        </span>
                                        <p className="text-xs font-semibold">
                                            {bastApproval.notes ||
                                                'Tidak ada catatan spesifik. Mohon periksa kembali kelengkapan isi serta tanda tangan dokumen BAST.'}
                                        </p>
                                    </div>
                                </div>
                            ) : bastApproval.status === 'submitted' ? (
                                <div className="p-4 rounded-xl border border-blue-200 bg-blue-50/70 text-blue-950 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <p className="font-bold">
                                            ⏳ Dokumen BAST (Versi {project.latest_bast_document?.version ?? 1}) Sedang Ditinjau Product Owner
                                        </p>
                                        <p className="text-[11px] text-blue-800 mt-0.5">
                                            Menunggu persetujuan dan pengesahan akhir dari PO sebelum proyek resmi ditutup sebagai selesai.
                                        </p>
                                    </div>
                                    <span
                                        className={`px-2.5 py-0.5 text-[10px] font-bold rounded-md border shrink-0 self-start sm:self-auto ${bastApproval.status_badge?.class}`}
                                    >
                                        {bastApproval.status_badge?.text}
                                    </span>
                                </div>
                            ) : bastApproval.status === 'approved' ? (
                                <div className="p-4 rounded-xl border border-emerald-200 bg-emerald-50/70 text-emerald-950 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <p className="font-bold">✓ Dokumen BAST Telah Disetujui &amp; Proyek Resmi Selesai</p>
                                        <p className="text-[11px] text-emerald-800 mt-0.5">
                                            Disahkan oleh <strong>{bastApproval.reviewer_name || project.po.name}</strong>
                                            {bastApproval.reviewed_at_label && <> pada {bastApproval.reviewed_at_label}</>}.
                                            {bastApproval.notes && <> Catatan PO: &ldquo;{bastApproval.notes}&rdquo;</>}
                                        </p>
                                    </div>
                                    <span className="px-2.5 py-0.5 text-[10px] font-bold rounded-md bg-emerald-600 text-white shrink-0 self-start sm:self-auto">
                                        Disetujui
                                    </span>
                                </div>
                            ) : null
                        )}

                        {permissions.is_pm && !project.is_read_only && (
                            project.overall_progress < 100 ? (
                                <div className="border border-rose-300 rounded-lg p-5 bg-rose-50/70 text-xs text-rose-900 space-y-1.5">
                                    <div className="flex items-center gap-2">
                                        <span className="text-base">🔒</span>
                                        <h4 className="font-bold text-sm text-rose-950">Form Pengajuan BAST Terkunci</h4>
                                    </div>
                                    <p className="text-[11px] text-rose-800 leading-relaxed">
                                        Pengajuan Berita Acara Serah Terima (BAST) dan penyelesaian proyek hanya dapat dilakukan setelah seluruh
                                        progres pengerjaan proyek mencapai <strong>100% tuntas</strong> (seluruh milestone dan task selesai
                                        dikerjakan).
                                    </p>
                                    <p className="text-[11px] font-bold text-rose-900 mt-1">
                                        Capaian progres saat ini:{' '}
                                        <span className="text-rose-600 font-extrabold">{project.overall_progress}%</span>
                                    </p>
                                </div>
                            ) : (
                                <div
                                    className={`border rounded-lg p-5 ${
                                        bastRevisionNeeded ? 'border-rose-200 bg-white' : 'border-slate-200/80 bg-surface'
                                    }`}
                                >
                                    <h4 className="font-bold text-sm text-logo-blue mb-1">
                                        {bastRevisionNeeded
                                            ? `Unggah Revisi Dokumen BAST (Versi ${(project.latest_bast_document?.version ?? 1) + 1})`
                                            : 'Unggah Dokumen BAST (Berita Acara Serah Terima)'}
                                    </h4>
                                    <p className="text-xs text-slate-500 mb-3">
                                        {bastRevisionNeeded
                                            ? 'Unggah berkas BAST yang sudah diperbaiki sesuai catatan PO di atas untuk diajukan kembali.'
                                            : 'Unggah dokumen resmi BAST bertandatangan. Status proyek akan beralih ke Handover menunggu pengesahan PO.'}
                                    </p>

                                    <form onSubmit={submitBastUpload} className="space-y-3">
                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label className="block text-xs font-semibold text-text-main mb-1">
                                                    File BAST (PDF / DOCX) <span className="text-rose-500">*</span>
                                                </label>
                                                <input
                                                    type="file"
                                                    required
                                                    accept=".pdf,.doc,.docx"
                                                    onChange={(e) => bastUploadForm.setData('file', e.target.files?.[0] || null)}
                                                    className="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white"
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-xs font-semibold text-text-main mb-1">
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
                                                    className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs outline-none"
                                                />
                                            </div>
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={bastUploadForm.processing}
                                            className={`px-4 py-2 rounded-md text-white font-bold text-xs transition cursor-pointer ${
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
                            <div className="border border-emerald-300 bg-emerald-50/50 rounded-lg p-5">
                                <div className="flex items-center gap-2 mb-1">
                                    <span className="text-lg">🎓</span>
                                    <h4 className="font-bold text-sm text-emerald-950">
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
                                            <label className="block text-xs font-semibold text-text-main mb-1">
                                                Keputusan BAST <span className="text-rose-500">*</span>
                                            </label>
                                            <select
                                                required
                                                value={bastReviewForm.data.status}
                                                onChange={(e) => bastReviewForm.setData('status', e.target.value)}
                                                className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none"
                                            >
                                                <option value="approved">Setujui BAST &amp; Tutup Proyek Sebagai SELESAI (Arsip)</option>
                                                <option value="revision">Minta Revisi Dokumen BAST</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">Catatan Serah Terima</label>
                                            <input
                                                type="text"
                                                value={bastReviewForm.data.notes}
                                                onChange={(e) => bastReviewForm.setData('notes', e.target.value)}
                                                placeholder="Catatan penilaian serah terima..."
                                                className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs outline-none"
                                            />
                                        </div>
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={bastReviewForm.processing}
                                        className="px-5 py-2.5 rounded-md bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs shadow-xs transition cursor-pointer"
                                    >
                                        Konfirmasi &amp; Sahkan BAST &rarr;
                                    </button>
                                </form>
                            </div>
                        )}

                        <div>
                            <h4 className="font-bold text-xs text-slate-400 uppercase tracking-wider mb-2">Riwayat Berkas BAST:</h4>
                            <div className="divide-y divide-slate-100 border border-slate-200/80 rounded-lg overflow-hidden">
                                {(project.bast_documents || []).length === 0 ? (
                                    <div className="p-6 text-center text-slate-400 text-xs bg-page">Belum ada dokumen BAST yang diunggah.</div>
                                ) : (
                                    project.bast_documents.map((bDoc) => (
                                        <div key={bDoc.id} className="p-3.5 flex items-center justify-between text-xs hover:bg-slate-50 transition">
                                            <div>
                                                <span className="font-bold text-text-main">Versi {bDoc.version}</span>
                                                <span className="text-slate-600"> &mdash; {bDoc.original_name}</span>
                                                <span className="text-slate-400 text-[11px]"> ({bDoc.created_at_label})</span>
                                            </div>
                                            <a href={`/documents/${bDoc.id}/download`} className="text-accent hover:underline font-bold">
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
