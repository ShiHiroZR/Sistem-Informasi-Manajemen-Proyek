import React, { useMemo, useState } from 'react';
import { router, useForm, usePage } from '@inertiajs/react';
import { PROPOSAL_STATUS_BADGE, formatRupiah } from '../DashboardUI';

export function PoTenderBoard({ project, proposals = [], allProposalTemplates = [] }) {
    const [showTplSetting, setShowTplSetting] = useState(false);
    const tplForm = useForm({
        proposal_template_file: null,
        template_id: project.template?.id ? String(project.template.id) : '',
    });

    const handleTplSubmit = (e) => {
        e.preventDefault();
        tplForm.post(`/projects/${project.id}/update-template`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                tplForm.setData('proposal_template_file', null);
                setShowTplSetting(false);
            },
        });
    };

    const handleCloseBidding = () => {
        if (!window.confirm('Tutup bidding sekarang?')) return;
        router.post(`/projects/${project.id}/close-bidding`, {}, { preserveScroll: true });
    };

    const handleAward = (prop) => {
        const msCount = prop.milestones_data?.length || 0;
        const msg =
            `Tetapkan ${prop.pm_name} sebagai Project Manager pemenang tender?\n\n` +
            `Anggaran ${formatRupiah(prop.offered_budget)}, durasi ${prop.offered_duration} hari, ` +
            `Project Charter terlampir, serta ${msCount} milestone (Baseline V1) akan otomatis diadopsi dan disetujui (Approved).`;
        if (!window.confirm(msg)) return;
        router.post(`/projects/${project.id}/award`, { proposal_id: prop.id }, { preserveScroll: true });
    };

    return (
        <div id="po-tender-board" className="bg-surface rounded-xl border border-blue-200 p-6 shadow-xs space-y-6">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div className="flex items-center gap-3">
                    <div className="w-10 h-10 rounded-lg bg-accent/10 text-accent flex items-center justify-center shrink-0 font-black">
                        📥
                    </div>
                    <div>
                        <div className="flex items-center gap-2">
                            <span className="text-[10px] font-bold text-accent uppercase tracking-wider">Tender Evaluation Board</span>
                            <span className="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-100 text-logo-blue">
                                {proposals.length} Proposal Masuk
                            </span>
                        </div>
                        <h3 className="font-extrabold text-base text-logo-blue">
                            Evaluasi &amp; Penilaian Proposal Calon Project Manager
                        </h3>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => setShowTplSetting((v) => !v)}
                        className="px-3 py-1.5 rounded-md border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition cursor-pointer"
                    >
                        Atur Template Proposal
                    </button>
                    {project.status === 'open_bidding' && (
                        <button
                            type="button"
                            onClick={handleCloseBidding}
                            className="px-3 py-1.5 rounded-md bg-brand-orange hover:bg-brand-orange-hover text-white font-bold text-xs shadow-xs transition cursor-pointer"
                        >
                            Tutup Bidding
                        </button>
                    )}
                </div>
            </div>

            {showTplSetting && (
                <div className="bg-blue-50/70 border border-blue-200 p-4 rounded-lg space-y-3">
                    <div className="flex items-center justify-between">
                        <div>
                            <h4 className="font-bold text-xs text-logo-blue">Pengaturan File Template Proposal Resmi</h4>
                            <p className="text-[11px] text-slate-600">
                                File template ini akan diunduh oleh calon PM sebagai acuan penulisan proposal.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setShowTplSetting(false)}
                            className="text-xs text-slate-400 hover:text-slate-600 cursor-pointer"
                        >
                            ✕ Tutup
                        </button>
                    </div>
                    <form onSubmit={handleTplSubmit} className="space-y-3">
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label className="block text-[11px] font-semibold text-text-main mb-1">Unggah Template Baru (DOCX/PDF)</label>
                                <input
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    onChange={(e) => tplForm.setData('proposal_template_file', e.target.files?.[0] || null)}
                                    className="w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white"
                                />
                            </div>
                            <div>
                                <label className="block text-[11px] font-semibold text-text-main mb-1">Atau Pilih dari Repositori</label>
                                <select
                                    value={tplForm.data.template_id}
                                    onChange={(e) => tplForm.setData('template_id', e.target.value)}
                                    className="w-full px-2.5 py-1.5 rounded-md border border-slate-300 text-xs bg-white outline-none"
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
                                className="px-3.5 py-1.5 bg-accent hover:bg-accent-hover text-white font-bold text-xs rounded-md shadow-xs transition cursor-pointer"
                            >
                                Simpan Perubahan Template
                            </button>
                        </div>
                    </form>
                </div>
            )}

            <div className="space-y-4">
                {proposals.length === 0 ? (
                    <div className="p-8 text-center bg-page rounded-xl border border-dashed border-slate-300 text-slate-400 space-y-2">
                        <div className="text-3xl">📭</div>
                        <h4 className="font-bold text-sm text-text-main">Belum Ada Proposal yang Masuk</h4>
                        <p className="text-xs text-slate-500 max-w-md mx-auto">
                            Belum ada calon Project Manager yang mengajukan proposal untuk proyek ini. User dapat melihat proyek ini di daftar tender
                            proyek terbuka.
                        </p>
                    </div>
                ) : (
                    proposals.map((prop) => {
                        const isWinner = prop.status === 'accepted' || project.pm?.id === prop.pm_id;
                        return (
                            <div
                                key={prop.id}
                                className={`bg-white border rounded-xl p-5 shadow-xs transition ${
                                    prop.status === 'accepted' ? 'border-emerald-300 ring-2 ring-emerald-100' : 'border-slate-200'
                                }`}
                            >
                                <div className="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                                    <div className="space-y-3 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <div className="w-8 h-8 rounded-full bg-accent/10 text-accent font-bold flex items-center justify-center text-xs uppercase">
                                                {prop.pm_name.slice(0, 2)}
                                            </div>
                                            <div>
                                                <h4 className="font-bold text-sm text-text-main leading-tight">{prop.pm_name}</h4>
                                                <p className="text-[11px] text-slate-500">
                                                    {prop.pm_email} &bull; Diajukan {prop.created_at_label}
                                                </p>
                                            </div>
                                            <div className="ml-auto sm:ml-2 flex items-center gap-2">
                                                <span
                                                    className={`px-2.5 py-0.5 text-xs font-bold rounded-md border capitalize ${
                                                        PROPOSAL_STATUS_BADGE[prop.status] || PROPOSAL_STATUS_BADGE.submitted
                                                    }`}
                                                >
                                                    Status: {prop.status}
                                                </span>
                                                {prop.score !== null && prop.score !== undefined && (
                                                    <span className="px-2.5 py-0.5 text-xs font-black rounded-md bg-logo-blue text-white">
                                                        Skor: {prop.score}/100
                                                    </span>
                                                )}
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                                            <div className="bg-emerald-50/60 p-3 rounded-lg border border-emerald-200">
                                                <span className="text-[10px] text-emerald-800 font-bold block uppercase tracking-wide">
                                                    Tawaran Anggaran
                                                </span>
                                                <span className="text-sm font-extrabold text-emerald-800">
                                                    {formatRupiah(prop.offered_budget)}
                                                </span>
                                            </div>
                                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                                <span className="text-[10px] text-slate-500 font-bold block uppercase tracking-wide">
                                                    Estimasi Durasi
                                                </span>
                                                <span className="text-sm font-extrabold text-text-main">{prop.offered_duration} Hari</span>
                                            </div>
                                            <div className="bg-slate-50 p-3 rounded-lg border border-slate-200">
                                                <span className="text-[10px] text-slate-500 font-bold block uppercase tracking-wide">
                                                    Anggota Tim Dibawa
                                                </span>
                                                <span className="text-sm font-extrabold text-text-main">{prop.team_size} Orang</span>
                                            </div>
                                        </div>

                                        {prop.notes && (
                                            <div className="p-3 bg-page rounded-lg border border-slate-200/80 text-xs text-text-main">
                                                <strong className="text-slate-500 block text-[10px] uppercase font-semibold mb-0.5">
                                                    Catatan Penawaran:
                                                </strong>
                                                <p className="leading-relaxed">{prop.notes}</p>
                                            </div>
                                        )}

                                        <div className="space-y-1.5 pt-1">
                                            <span className="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">
                                                Berkas Dokumen Terlampir:
                                            </span>
                                            <div className="flex flex-wrap gap-2 text-xs">
                                                {(prop.documents || []).map((doc) => (
                                                    <a
                                                        key={doc.id}
                                                        href={`/documents/${doc.id}/download`}
                                                        className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-page border border-slate-200 hover:bg-slate-100 font-semibold text-slate-700 transition"
                                                    >
                                                        <span className="capitalize">
                                                            📄 {doc.document_type} v{doc.version}
                                                        </span>
                                                        <span className="text-[10px] text-slate-400">({doc.original_name})</span>
                                                        <span className="text-accent font-bold">&darr;</span>
                                                    </a>
                                                ))}
                                            </div>
                                        </div>

                                        {prop.milestones_data?.length > 0 && (
                                            <div className="space-y-1.5 pt-1">
                                                <span className="text-[10px] text-slate-400 font-bold uppercase tracking-wider block">
                                                    Rencana Tahapan Milestone Usulan Calon PM:
                                                </span>
                                                <div className="divide-y divide-slate-100 border border-slate-200 rounded-lg overflow-hidden text-xs bg-page/50">
                                                    {prop.milestones_data.map((ms, i) => (
                                                        <div key={i} className="p-2.5 flex items-center justify-between">
                                                            <div>
                                                                <span className="font-bold text-text-main">{ms.title}</span>
                                                                {ms.description && (
                                                                    <p className="text-[11px] text-slate-500">{ms.description}</p>
                                                                )}
                                                            </div>
                                                            <span className="text-[11px] text-slate-600 font-mono shrink-0 ml-3">
                                                                {ms.date_range_label}
                                                            </span>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}
                                    </div>

                                    <div className="w-full lg:w-72 bg-page p-4 rounded-xl border border-slate-200 flex flex-col justify-between gap-4 shrink-0">
                                        <div className="space-y-1">
                                            <h5 className="text-xs font-bold text-logo-blue uppercase tracking-wider">Keputusan Tender</h5>
                                            <p className="text-[11px] text-slate-500 leading-relaxed">
                                                {isWinner
                                                    ? 'Kandidat ini telah ditetapkan sebagai Project Manager pemenang tender untuk proyek ini.'
                                                    : prop.status === 'rejected'
                                                      ? 'Proposal kandidat ini tidak terpilih karena Product Owner telah menetapkan Project Manager lain.'
                                                      : ['open_bidding', 'closed'].includes(project.status)
                                                        ? 'Tinjau rincian penawaran calon PM di samping. Jika disetujui, tetapkan kandidat ini sebagai Project Manager untuk proyek ini.'
                                                        : 'Proses tender untuk proyek ini telah selesai.'}
                                            </p>
                                        </div>

                                        <div>
                                            {isWinner ? (
                                                <div className="w-full py-2.5 px-3 rounded-lg bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs">
                                                    <span>✓ PM Pemenang Terpilih</span>
                                                </div>
                                            ) : prop.status === 'rejected' ? (
                                                <div className="w-full py-2 px-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs flex items-center justify-center gap-1.5">
                                                    <span>✕ Proposal Tidak Terpilih</span>
                                                </div>
                                            ) : ['open_bidding', 'closed'].includes(project.status) ? (
                                                <button
                                                    type="button"
                                                    onClick={() => handleAward(prop)}
                                                    className="w-full py-2.5 rounded-lg bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5 cursor-pointer"
                                                >
                                                    <span>🏆 Tetapkan Sebagai PM</span>
                                                </button>
                                            ) : (
                                                <div className="w-full py-2 px-3 rounded-lg bg-slate-100 border border-slate-200 text-slate-500 font-medium text-xs text-center">
                                                    Tender Telah Selesai
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        );
                    })
                )}
            </div>
        </div>
    );
}

export function ProposalRevisionInlineForm({ proposal }) {
    const { data, setData, post, processing, reset } = useForm({
        file: null,
        notes: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(`/proposals/${proposal.id}/revisi`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <form onSubmit={submit} className="space-y-3">
            <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                    Unggah Berkas Revisi Baru (PDF/DOCX) <span className="text-rose-500">*</span>
                </label>
                <input
                    type="file"
                    required
                    accept=".pdf,.doc,.docx"
                    onChange={(e) => setData('file', e.target.files?.[0] || null)}
                    className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-brand-orange file:text-white"
                />
            </div>
            <div>
                <label className="block text-[11px] font-semibold text-slate-700 mb-1">Catatan Perubahan</label>
                <textarea
                    rows="2"
                    value={data.notes}
                    onChange={(e) => setData('notes', e.target.value)}
                    placeholder="Jelaskan penyesuaian yang telah dilakukan..."
                    className="w-full p-2 text-xs border rounded-md bg-white outline-none"
                />
            </div>
            <button
                type="submit"
                disabled={processing}
                className="px-4 py-2 rounded-md bg-brand-orange hover:bg-brand-orange-hover text-white font-bold text-xs transition cursor-pointer"
            >
                {processing ? 'Mengunggah...' : 'Unggah Revisi Proposal →'}
            </button>
        </form>
    );
}

export function CandidateBiddingSection({
    project,
    myProposal = null,
    charterTemplate = null,
    permissions = {},
    showFormInitially = false,
}) {
    const { auth } = usePage().props;
    const currentUser = auth?.user;
    const [formOpen, setFormOpen] = useState(showFormInitially);

    const { data, setData, post, processing, errors } = useForm({
        offered_budget: '',
        offered_duration: '',
        team_size: '',
        file: null,
        charter_file: null,
        milestones: [{ title: '', start_date: '', end_date: '' }],
        notes: '',
    });

    const targetEnd = project.target_end_date || '';
    const maxDays = project.max_days_until_target;

    const milestoneSummary = useMemo(() => {
        let minStart = null;
        let maxEnd = null;
        let invalidTarget = false;
        let invalidOrder = false;

        for (const ms of data.milestones) {
            if (ms.start_date) {
                if (!minStart || ms.start_date < minStart) minStart = ms.start_date;
                if (targetEnd && ms.start_date > targetEnd) invalidTarget = true;
            }
            if (ms.end_date) {
                if (!maxEnd || ms.end_date > maxEnd) maxEnd = ms.end_date;
                if (targetEnd && ms.end_date > targetEnd) invalidTarget = true;
            }
            if (ms.start_date && ms.end_date && ms.end_date < ms.start_date) {
                invalidOrder = true;
            }
        }

        if (!minStart || !maxEnd) return null;
        const spanDays = Math.round((Date.parse(maxEnd) - Date.parse(minStart)) / 86400000);
        const offeredDays = data.offered_duration ? Number(data.offered_duration) : 0;
        const exceedsDuration = offeredDays > 0 && spanDays > offeredDays;

        return {
            spanDays,
            offeredDays,
            exceedsDuration,
            invalidTarget,
            invalidOrder,
            isInvalid: exceedsDuration || invalidTarget || invalidOrder,
        };
    }, [data.milestones, data.offered_duration, targetEnd]);

    const addMilestoneRow = () => {
        setData('milestones', [...data.milestones, { title: '', start_date: '', end_date: '' }]);
    };

    const updateMilestoneRow = (idx, field, val) => {
        const next = data.milestones.map((m, i) => (i === idx ? { ...m, [field]: val } : m));
        setData('milestones', next);
    };

    const removeMilestoneRow = (idx) => {
        setData(
            'milestones',
            data.milestones.filter((_, i) => i !== idx)
        );
    };

    const submitProposal = (e) => {
        e.preventDefault();
        if (milestoneSummary?.isInvalid) return;
        post(`/projects/${project.id}/proposals`, {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <div id="bidding-section" className="bg-surface rounded-xl border border-blue-200 p-6 shadow-xs space-y-5">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <span className="text-[10px] font-bold text-accent uppercase tracking-wider block">Fase 1: Bidding Calon PM</span>
                    <h3 className="font-extrabold text-base text-logo-blue">Pengajuan Proposal &amp; Penawaran Proyek</h3>
                </div>
                {myProposal && (
                    <span
                        className={`px-3 py-1 rounded-md text-xs font-bold border self-start sm:self-auto capitalize ${
                            PROPOSAL_STATUS_BADGE[myProposal.status] || PROPOSAL_STATUS_BADGE.submitted
                        }`}
                    >
                        Status: {myProposal.status}
                    </span>
                )}
            </div>

            {myProposal ? (
                <div className="p-5 bg-blue-50/60 rounded-xl border border-blue-200 space-y-4">
                    <div className="flex items-start gap-3">
                        <span className="text-2xl">📋</span>
                        <div className="space-y-1">
                            <h4 className="font-bold text-sm text-logo-blue">Proposal Bidding Anda Telah Dikirimkan</h4>
                            <p className="text-xs text-slate-600">
                                Pengajuan Anda sedang ditinjau oleh Product Owner (PO). Jika PO memilih proposal Anda sebagai pemenang tender, peran
                                akun Anda otomatis naik menjadi <strong>Project Manager</strong> untuk proyek ini.
                            </p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                        <div className="bg-white p-3 rounded-lg border border-slate-200">
                            <span className="text-[10px] text-slate-400 font-bold block uppercase">Tawaran Anggaran</span>
                            <span className="text-sm font-extrabold text-emerald-700">{formatRupiah(myProposal.offered_budget)}</span>
                        </div>
                        <div className="bg-white p-3 rounded-lg border border-slate-200">
                            <span className="text-[10px] text-slate-400 font-bold block uppercase">Waktu Pengerjaan</span>
                            <span className="text-sm font-extrabold text-text-main">{myProposal.offered_duration} Hari</span>
                        </div>
                        <div className="bg-white p-3 rounded-lg border border-slate-200">
                            <span className="text-[10px] text-slate-400 font-bold block uppercase">Anggota Tim Dibawa</span>
                            <span className="text-sm font-extrabold text-text-main">{myProposal.team_size} Orang</span>
                        </div>
                    </div>

                    {myProposal.notes && (
                        <div className="text-xs text-slate-700 bg-white p-3 rounded-lg border border-slate-200">
                            <strong>Catatan Penawaran:</strong> {myProposal.notes}
                        </div>
                    )}

                    <div className="pt-2 flex flex-wrap gap-2 text-xs">
                        {(myProposal.documents || []).map((doc) => (
                            <a
                                key={doc.id}
                                href={`/documents/${doc.id}/download`}
                                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-white border border-slate-200 font-semibold text-slate-700 hover:bg-slate-50 transition shadow-2xs"
                            >
                                <span className="capitalize">
                                    📄 Berkas {doc.document_type} (v{doc.version})
                                </span>
                                <span className="text-accent font-bold">&darr;</span>
                            </a>
                        ))}
                    </div>

                    {myProposal.milestones_data?.length > 0 && (
                        <div className="pt-2">
                            <span className="text-xs font-bold text-logo-blue block mb-2">Rencana Milestone yang Diajukan:</span>
                            <div className="divide-y divide-slate-200 border border-slate-200 rounded-lg overflow-hidden bg-white text-xs">
                                {myProposal.milestones_data.map((ms, i) => (
                                    <div key={i} className="p-3 flex items-center justify-between">
                                        <div>
                                            <p className="font-bold text-text-main">{ms.title}</p>
                                            {ms.description && <p className="text-[11px] text-slate-500">{ms.description}</p>}
                                        </div>
                                        <span className="text-[11px] text-slate-600 font-medium">{ms.date_range_label}</span>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {myProposal.status === 'revision' && !project.is_read_only && permissions.can_submit_bidding && (
                        <div className="p-4 bg-amber-50 border border-amber-300 rounded-lg space-y-3">
                            <div className="flex items-center gap-2">
                                <span className="text-base">⚠️</span>
                                <h5 className="text-xs font-bold text-amber-950">Product Owner Meminta Revisi Proposal</h5>
                            </div>
                            {myProposal.po_notes && (
                                <p className="text-xs text-amber-900">Catatan PO: &ldquo;{myProposal.po_notes}&rdquo;</p>
                            )}
                            <ProposalRevisionInlineForm proposal={myProposal} />
                        </div>
                    )}
                </div>
            ) : !permissions.can_submit_bidding ? (
                <div className="p-5 bg-amber-50/70 rounded-xl border border-amber-200 flex items-start gap-3.5">
                    <div className="w-9 h-9 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 font-bold">
                        ⚠️
                    </div>
                    <div className="space-y-1">
                        <h4 className="font-bold text-sm text-amber-950">Pengajuan Bidding Tidak Tersedia</h4>
                        <p className="text-xs text-amber-900 leading-relaxed">
                            Anda saat ini sedang tergabung dalam proyek aktif sebagai <strong>{currentUser?.role_label}</strong>. Anda dapat
                            melihat detail dan kebutuhan proyek open bidding ini, namun tidak dapat mengajukan proposal bidding hingga proyek aktif
                            Anda selesai.
                        </p>
                    </div>
                </div>
            ) : (
                <div className="space-y-4">
                    <div className="p-5 bg-page rounded-xl border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div className="space-y-1">
                            <h4 className="font-bold text-sm text-logo-blue">Tertarik Memimpin Proyek Ini Sebagai Project Manager?</h4>
                            <p className="text-xs text-slate-500 leading-relaxed">
                                Pelajari kebutuhan proyek di atas. Lanjutkan untuk mengajukan penawaran anggaran, durasi, anggota tim, berkas
                                proposal, berkas project charter, dan rencana milestone.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() => setFormOpen((v) => !v)}
                            className="px-5 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-2 cursor-pointer"
                        >
                            <span>🚀 Lanjut ke Pengajuan Bidding &rarr;</span>
                        </button>
                    </div>

                    {(formOpen || Object.keys(errors).length > 0) && (
                        <div id="bidding-form-wrapper" className="border border-blue-200 rounded-xl p-6 bg-blue-50/40 space-y-6">
                            <div className="border-b border-blue-200 pb-3">
                                <h4 className="font-extrabold text-sm text-logo-blue">Formulir Pengajuan Bidding Calon Project Manager</h4>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    Lengkapi seluruh rincian penawaran Anda di bawah ini untuk ditinjau oleh Product Owner.
                                </p>
                            </div>

                            {Object.keys(errors).length > 0 && (
                                <div className="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                                    {Object.values(errors).map((err, i) => (
                                        <p key={i}>• {err}</p>
                                    ))}
                                </div>
                            )}

                            <form onSubmit={submitProposal} className="space-y-6">
                                <div className="space-y-3">
                                    <h5 className="text-xs font-bold text-logo-blue uppercase tracking-wider flex items-center gap-1.5">
                                        <span className="w-5 h-5 rounded-full bg-accent text-white flex items-center justify-center text-[10px]">
                                            1
                                        </span>
                                        <span>Usulan Anggaran, Waktu &amp; Tim</span>
                                    </h5>
                                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">
                                                Tawaran Anggaran (Rp) <span className="text-rose-500">*</span>
                                            </label>
                                            <input
                                                type="number"
                                                required
                                                min="100000"
                                                step="1"
                                                value={data.offered_budget}
                                                onChange={(e) => setData('offered_budget', e.target.value)}
                                                placeholder="Contoh: 15000000"
                                                className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">
                                                Estimasi Durasi (Hari) <span className="text-rose-500">*</span>
                                            </label>
                                            <input
                                                type="number"
                                                required
                                                min="1"
                                                max={maxDays || undefined}
                                                value={data.offered_duration}
                                                onChange={(e) => setData('offered_duration', e.target.value)}
                                                placeholder="Contoh: 45"
                                                className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent"
                                            />
                                            <p className="text-[10px] text-slate-400 mt-1">
                                                {maxDays
                                                    ? `Maksimal ${maxDays} hari (Target PO: ${project.target_end_date_label}).`
                                                    : 'Durasi pengerjaan sampai selesai.'}
                                            </p>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-text-main mb-1">
                                                Jumlah Anggota Tim yang Dibawa <span className="text-rose-500">*</span>
                                            </label>
                                            <input
                                                type="number"
                                                required
                                                min="1"
                                                value={data.team_size}
                                                onChange={(e) => setData('team_size', e.target.value)}
                                                placeholder="Contoh: 4"
                                                className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent"
                                            />
                                            <p className="text-[10px] text-slate-500 mt-1">
                                                Jumlah anggota tim yang akan Anda rekrut (tidak termasuk Anda sebagai PM).
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div className="space-y-3 pt-3 border-t border-slate-200">
                                    <h5 className="text-xs font-bold text-logo-blue uppercase tracking-wider flex items-center gap-1.5">
                                        <span className="w-5 h-5 rounded-full bg-accent text-white flex items-center justify-center text-[10px]">
                                            2
                                        </span>
                                        <span>Dokumen Proposal &amp; Project Charter</span>
                                    </h5>

                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div className="bg-white p-3.5 rounded-lg border border-slate-200 space-y-2">
                                            <div className="flex items-center justify-between">
                                                <label className="block text-xs font-bold text-text-main">
                                                    Berkas Dokumen Proposal <span className="text-rose-500">*</span>
                                                </label>
                                                {project.template && (
                                                    <a
                                                        href={`/templates/${project.template.id}/download`}
                                                        className="text-[11px] text-accent hover:underline font-bold"
                                                    >
                                                        ⬇ Unduh Template
                                                    </a>
                                                )}
                                            </div>
                                            <input
                                                type="file"
                                                required
                                                accept=".pdf,.doc,.docx"
                                                onChange={(e) => setData('file', e.target.files?.[0] || null)}
                                                className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white"
                                            />
                                            <p className="text-[10px] text-slate-400">Format PDF / DOCX (Maksimal 20MB).</p>
                                        </div>

                                        <div className="bg-white p-3.5 rounded-lg border border-slate-200 space-y-2">
                                            <div className="flex items-center justify-between">
                                                <label className="block text-xs font-bold text-text-main">
                                                    Berkas Project Charter <span className="text-rose-500">*</span>
                                                </label>
                                                {charterTemplate && (
                                                    <a
                                                        href={`/templates/${charterTemplate.id}/download`}
                                                        className="text-[11px] text-accent hover:underline font-bold"
                                                    >
                                                        ⬇ Unduh Template
                                                    </a>
                                                )}
                                            </div>
                                            <input
                                                type="file"
                                                required
                                                accept=".pdf,.doc,.docx"
                                                onChange={(e) => setData('charter_file', e.target.files?.[0] || null)}
                                                className="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-logo-blue file:text-white"
                                            />
                                            <p className="text-[10px] text-slate-400">
                                                Wajib dilampirkan saat pengajuan bidding. Format PDF / DOCX (Maksimal 20MB).
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div className="space-y-3 pt-3 border-t border-slate-200">
                                    <div className="flex items-center justify-between">
                                        <h5 className="text-xs font-bold text-logo-blue uppercase tracking-wider flex items-center gap-1.5">
                                            <span className="w-5 h-5 rounded-full bg-accent text-white flex items-center justify-center text-[10px]">
                                                3
                                            </span>
                                            <span>Rencana Tahapan Milestone Proyek</span>
                                        </h5>
                                        <button
                                            type="button"
                                            onClick={addMilestoneRow}
                                            className="px-2.5 py-1 rounded bg-accent/10 hover:bg-accent/20 text-accent font-bold text-xs transition cursor-pointer"
                                        >
                                            + Tambah Baris Milestone
                                        </button>
                                    </div>
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <p className="text-[11px] text-slate-500">
                                            Rancang tahapan capaian (milestone) sesuai estimasi durasi
                                            {project.target_end_date_label && (
                                                <>
                                                    {' '}
                                                    dan paling lambat{' '}
                                                    <strong className="text-logo-blue">{project.target_end_date_label}</strong>
                                                </>
                                            )}
                                            .
                                        </p>
                                        {milestoneSummary && (
                                            <span
                                                className={`px-2.5 py-0.5 rounded-md text-[10px] font-extrabold border ${
                                                    milestoneSummary.isInvalid
                                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                        : 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                }`}
                                            >
                                                {milestoneSummary.invalidTarget
                                                    ? `Melebihi target proyek (${targetEnd})`
                                                    : milestoneSummary.invalidOrder
                                                    ? 'Tanggal selesai milestone tidak valid'
                                                    : milestoneSummary.exceedsDuration
                                                    ? `Rentang ${milestoneSummary.spanDays} hari > batas ${milestoneSummary.offeredDays} hari!`
                                                    : milestoneSummary.offeredDays > 0
                                                    ? `Rentang milestone: ${milestoneSummary.spanDays} / ${milestoneSummary.offeredDays} hari`
                                                    : `Rentang milestone: ${milestoneSummary.spanDays} hari`}
                                            </span>
                                        )}
                                    </div>

                                    <div className="space-y-3">
                                        {data.milestones.map((ms, idx) => (
                                            <div
                                                key={idx}
                                                className="bg-white p-3.5 rounded-lg border border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end"
                                            >
                                                <div className="sm:col-span-5">
                                                    <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                                                        Judul Milestone <span className="text-rose-500">*</span>
                                                    </label>
                                                    <input
                                                        type="text"
                                                        required
                                                        value={ms.title}
                                                        onChange={(e) => updateMilestoneRow(idx, 'title', e.target.value)}
                                                        placeholder={`Contoh: Milestone ${idx + 1}: Desain UI/UX & Arsitektur`}
                                                        className="w-full px-2.5 py-1.5 text-xs border rounded-md outline-none"
                                                    />
                                                </div>
                                                <div className="sm:col-span-3">
                                                    <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                                                        Mulai <span className="text-rose-500">*</span>
                                                    </label>
                                                    <input
                                                        type="date"
                                                        required
                                                        max={targetEnd || undefined}
                                                        value={ms.start_date}
                                                        onChange={(e) => updateMilestoneRow(idx, 'start_date', e.target.value)}
                                                        className="w-full px-2 py-1.5 text-xs border rounded-md outline-none"
                                                    />
                                                </div>
                                                <div className="sm:col-span-3">
                                                    <label className="block text-[11px] font-semibold text-slate-700 mb-1">
                                                        Selesai <span className="text-rose-500">*</span>
                                                    </label>
                                                    <input
                                                        type="date"
                                                        required
                                                        min={ms.start_date || undefined}
                                                        max={targetEnd || undefined}
                                                        value={ms.end_date}
                                                        onChange={(e) => updateMilestoneRow(idx, 'end_date', e.target.value)}
                                                        className="w-full px-2 py-1.5 text-xs border rounded-md outline-none"
                                                    />
                                                </div>
                                                <div className="sm:col-span-1 text-right">
                                                    {data.milestones.length > 1 && (
                                                        <button
                                                            type="button"
                                                            onClick={() => removeMilestoneRow(idx)}
                                                            className="p-1.5 text-rose-500 hover:text-rose-700 text-xs font-bold cursor-pointer"
                                                            title="Hapus Baris"
                                                        >
                                                            ✕
                                                        </button>
                                                    )}
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                </div>

                                <div className="space-y-2 pt-3 border-t border-slate-200">
                                    <label className="block text-xs font-semibold text-text-main">Catatan / Keterangan Tambahan untuk PO</label>
                                    <textarea
                                        rows="2"
                                        value={data.notes}
                                        onChange={(e) => setData('notes', e.target.value)}
                                        placeholder="Tuliskan catatan singkat pertimbangan penawaran proposal Anda..."
                                        className="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white outline-none focus:border-accent"
                                    />
                                </div>

                                <div className="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                                    <button
                                        type="button"
                                        onClick={() => setFormOpen(false)}
                                        className="px-4 py-2 rounded-md border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-100 transition cursor-pointer"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing || milestoneSummary?.isInvalid}
                                        className="px-5 py-2 rounded-md bg-accent hover:bg-accent-hover disabled:bg-slate-300 text-white font-bold text-xs shadow-xs transition cursor-pointer"
                                    >
                                        {processing ? 'Mengirim...' : 'Kirimkan Berkas Proposal & Pengajuan Bidding →'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}

export function MyProposalStatusCard({ myProposal }) {
    if (!myProposal) return null;

    return (
        <div id="my-proposal-status" className="bg-surface rounded-xl border border-blue-200 p-6 shadow-xs space-y-4">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <span className="text-[10px] font-bold text-accent uppercase tracking-wider block">Riwayat Pengajuan Anda</span>
                    <h3 className="font-extrabold text-base text-logo-blue">Status Proposal Bidding Anda</h3>
                </div>
                <span
                    className={`px-3 py-1 rounded-md text-xs font-bold border self-start sm:self-auto capitalize ${
                        PROPOSAL_STATUS_BADGE[myProposal.status] || PROPOSAL_STATUS_BADGE.submitted
                    }`}
                >
                    Status: {myProposal.status}
                </span>
            </div>

            {myProposal.status === 'rejected' && (
                <div className="p-3.5 rounded-lg bg-rose-50/70 border border-rose-200 text-xs text-rose-900">
                    <p className="font-bold">Proposal Tidak Terpilih</p>
                    <p className="text-[11px] text-rose-800 mt-0.5">
                        Product Owner telah menetapkan kandidat lain sebagai Project Manager untuk proyek ini. Detail pelaksanaan internal proyek
                        tidak ditampilkan.
                    </p>
                </div>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="bg-page p-3 rounded-lg border border-slate-200">
                    <span className="text-[10px] text-slate-400 font-bold block uppercase">Tawaran Anggaran</span>
                    <span className="text-sm font-extrabold text-emerald-700">{formatRupiah(myProposal.offered_budget)}</span>
                </div>
                <div className="bg-page p-3 rounded-lg border border-slate-200">
                    <span className="text-[10px] text-slate-400 font-bold block uppercase">Waktu Pengerjaan</span>
                    <span className="text-sm font-extrabold text-text-main">{myProposal.offered_duration} Hari</span>
                </div>
                <div className="bg-page p-3 rounded-lg border border-slate-200">
                    <span className="text-[10px] text-slate-400 font-bold block uppercase">Anggota Tim Dibawa</span>
                    <span className="text-sm font-extrabold text-text-main">{myProposal.team_size} Orang</span>
                </div>
            </div>

            {(myProposal.score !== null || myProposal.notes || myProposal.po_notes) && (
                <div className="p-3.5 bg-page rounded-lg border border-slate-200 space-y-1.5 text-xs">
                    {myProposal.score !== null && myProposal.score !== undefined && (
                        <p className="font-bold text-logo-blue">
                            Skor Evaluasi PO: <span className="text-primary">{myProposal.score} / 100</span>
                        </p>
                    )}
                    {myProposal.notes && (
                        <p className="text-slate-700">
                            <strong>Catatan Pengajuan Anda:</strong> {myProposal.notes}
                        </p>
                    )}
                    {myProposal.po_notes && (
                        <p className="text-amber-900 bg-amber-50 p-2 rounded border border-amber-200/80">
                            <strong>Catatan PO:</strong> {myProposal.po_notes}
                        </p>
                    )}
                </div>
            )}

            {myProposal.documents?.length > 0 && (
                <div className="pt-1 flex flex-wrap gap-2 text-xs">
                    {myProposal.documents.map((doc) => (
                        <a
                            key={doc.id}
                            href={`/documents/${doc.id}/download`}
                            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-page border border-slate-200 font-semibold text-slate-700 hover:bg-slate-100 transition shadow-2xs"
                        >
                            <span className="capitalize">
                                📄 Berkas {doc.document_type} (v{doc.version})
                            </span>
                            <span className="text-accent font-bold">&darr;</span>
                        </a>
                    ))}
                </div>
            )}
        </div>
    );
}
