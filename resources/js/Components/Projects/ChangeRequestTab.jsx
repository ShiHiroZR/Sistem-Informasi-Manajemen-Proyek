import React, { useMemo, useState } from 'react';
import { router, useForm } from '@inertiajs/react';
import { EmptyState, formatRupiah } from '../DashboardUI';

function CrReviewForm({ cr }) {
    const [reviewNotes, setReviewNotes] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const submitDecision = (status) => {
        setSubmitting(true);
        router.post(
            `/change-requests/${cr.id}/review`,
            { status, review_notes: reviewNotes },
            { preserveScroll: true, onFinish: () => setSubmitting(false) }
        );
    };

    return (
        <div className="pt-3 border-t border-border flex flex-wrap items-center gap-3">
            <input
                type="text"
                value={reviewNotes}
                onChange={(e) => setReviewNotes(e.target.value)}
                placeholder="Catatan persetujuan / penolakan..."
                className="flex-1 px-3 py-1.5 text-xs border border-border rounded-[6px] bg-surface outline-none"
            />
            <button
                type="button"
                disabled={submitting}
                onClick={() => submitDecision('approved')}
                className="px-4 py-1.5 rounded-[6px] bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-xs transition cursor-pointer"
            >
                ✓ Setujui Perubahan
            </button>
            <button
                type="button"
                disabled={submitting}
                onClick={() => submitDecision('rejected')}
                className="px-4 py-1.5 rounded-[6px] bg-surface border border-error/40 text-error hover:bg-error hover:text-white font-medium text-xs transition cursor-pointer"
            >
                ✕ Tolak
            </button>
        </div>
    );
}

export default function ChangeRequestTab({
    project,
    changeRequests = [],
    scheduleVersionsCount = 0,
    activeBaselineLabel = null,
    permissions = {},
    onOpenBaselineHistory,
}) {
    const canCreateCr = (permissions.is_member_or_pm || permissions.is_superadmin) && !project.is_read_only;
    const isCrPmOrAdmin = permissions.is_pm || permissions.is_superadmin;

    const initialMilestoneChanges = useMemo(() => {
        const map = {};
        (project.milestones || []).forEach((ms) => {
            map[ms.id] = { start_date: ms.start_date || '', end_date: ms.end_date || '' };
        });
        return map;
    }, [project.milestones]);

    const { data, setData, post, processing, errors, reset } = useForm({
        type: 'schedule',
        change_kind: 'tambah',
        amount: '',
        milestone_changes: initialMilestoneChanges,
        proposed_duration: project.estimated_duration > 0 ? String(project.estimated_duration) : '',
        proposed_target_end_date: project.target_end_date || '',
        reason: '',
        attachment: null,
    });

    const formatShortDate = (isoDate) => {
        if (!isoDate) return '-';
        const d = new Date(`${isoDate}T00:00:00`);
        if (Number.isNaN(d.getTime())) return isoDate;
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    const handleMilestoneDateChange = (msId, field, value) => {
        const nextMs = {
            ...data.milestone_changes,
            [msId]: {
                ...(data.milestone_changes[msId] || {}),
                [field]: value,
            },
        };

        let minStart = null;
        let maxEnd = null;
        let anyChanged = false;

        (project.milestones || []).forEach((ms) => {
            const cur = nextMs[ms.id] || {};
            if (cur.start_date && (!minStart || cur.start_date < minStart)) minStart = cur.start_date;
            if (cur.end_date && (!maxEnd || cur.end_date > maxEnd)) maxEnd = cur.end_date;
            if ((cur.start_date || '') !== (ms.start_date || '') || (cur.end_date || '') !== (ms.end_date || '')) {
                anyChanged = true;
            }
        });

        let nextDuration = data.proposed_duration;
        let nextTarget = data.proposed_target_end_date;

        if (anyChanged && minStart && maxEnd) {
            let refStartMs = Date.parse(minStart);
            if (project.estimated_duration > 0 && project.target_end_date) {
                const baselineStartMs = Date.parse(project.target_end_date) - project.estimated_duration * 86400000;
                if (baselineStartMs < refStartMs) {
                    refStartMs = baselineStartMs;
                }
            }
            const computedDays = Math.max(1, Math.round((Date.parse(maxEnd) - refStartMs) / 86400000));
            nextDuration = String(computedDays);
            nextTarget = maxEnd;
        } else if (!anyChanged) {
            if (project.estimated_duration > 0) nextDuration = String(project.estimated_duration);
            if (project.target_end_date) {
                nextTarget = project.target_end_date;
            }
        }

        setData((prev) => ({
            ...prev,
            milestone_changes: nextMs,
            proposed_duration: nextDuration,
            proposed_target_end_date: nextTarget,
        }));
    };

    const durationDiff =
        project.estimated_duration > 0 && Number(data.proposed_duration || 0) > 0
            ? Number(data.proposed_duration) - project.estimated_duration
            : 0;

    const submitCr = (e) => {
        e.preventDefault();
        post(`/projects/${project.id}/change-requests`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('reason', 'amount', 'attachment');
            },
        });
    };

    const errorList = Object.values(errors);

    return (
        <div className="space-y-6">
            <div className="genesis-card p-6 space-y-6">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-border">
                    <div>
                        <h3 className="font-display font-bold text-base text-text-main tracking-tight">
                            Permohonan Perubahan Proyek (Change Requests)
                        </h3>
                        <p className="text-xs text-text-muted mt-0.5">
                            PM mengajukan permohonan perpanjangan durasi/target selesai proyek atau penyesuaian anggaran dana ke Product Owner.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 shrink-0 self-start sm:self-center">
                        {activeBaselineLabel && (
                            <span className="px-3 py-1 rounded-full bg-slate-100 text-text-main border border-border text-[11px] font-mono font-medium">
                                📌 {activeBaselineLabel}
                            </span>
                        )}
                        <button
                            type="button"
                            onClick={onOpenBaselineHistory}
                            className="px-3 py-1.5 rounded-[6px] bg-surface hover:bg-page text-text-main border border-border text-xs font-medium transition cursor-pointer"
                        >
                            📜 Riwayat Baseline ({scheduleVersionsCount})
                        </button>
                    </div>
                </div>

                {canCreateCr && (
                    <div className="bg-page p-5 rounded-[12px] border border-border space-y-4">
                        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <h4 className="font-display font-bold text-sm text-text-main">Ajukan Permohonan Perubahan Baru (CR)</h4>
                            {(project.estimated_duration > 0 || project.target_end_date_label) && (
                                <span className="text-[11px] text-text-muted">
                                    Jadwal saat ini:{' '}
                                    {project.estimated_duration > 0 && (
                                        <strong className="text-text-main font-medium">{project.estimated_duration} Hari</strong>
                                    )}
                                    {project.target_end_date_label && (
                                        <>
                                            {' '}
                                            &bull; Target Selesai: <strong className="text-text-main font-medium">{project.target_end_date_label}</strong>
                                        </>
                                    )}
                                </span>
                            )}
                        </div>

                        {errorList.length > 0 && (
                            <div className="p-3.5 rounded-[10px] bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                                <p className="font-semibold">Periksa kembali isian permohonan perubahan:</p>
                                <ul className="list-disc list-inside text-[11px]">
                                    {errorList.map((err, i) => (
                                        <li key={i}>{err}</li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        <form onSubmit={submitCr} className="space-y-4">
                            <div>
                                <label className="block text-xs font-medium text-text-main mb-1">
                                    Jenis Perubahan <span className="text-error">*</span>
                                </label>
                                <select
                                    required
                                    value={data.type}
                                    onChange={(e) => setData('type', e.target.value)}
                                    className="w-full md:w-1/2 px-3 py-2 rounded-[6px] border border-border text-xs font-medium bg-surface outline-none"
                                >
                                    <option value="schedule">Perubahan Jadwal &amp; Durasi Pengerjaan</option>
                                    {isCrPmOrAdmin && <option value="budget">Perubahan Anggaran Dana (Budget)</option>}
                                </select>
                            </div>

                            {data.type === 'budget' ? (
                                <div className="p-4 bg-emerald-50/40 rounded-[10px] border border-emerald-200">
                                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">
                                                Penyesuaian Dana <span className="text-error">*</span>
                                            </label>
                                            <select
                                                value={data.change_kind}
                                                onChange={(e) => setData('change_kind', e.target.value)}
                                                className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                            >
                                                <option value="tambah">Penambahan Dana (+)</option>
                                                <option value="kurang">Pengurangan Dana (-)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-medium text-text-main mb-1">
                                                Nominal Penyesuaian (Rp) <span className="text-error">*</span>
                                            </label>
                                            <input
                                                type="number"
                                                required
                                                min="1"
                                                step="1"
                                                value={data.amount}
                                                onChange={(e) => setData('amount', e.target.value)}
                                                placeholder="Contoh: 1000000"
                                                className="w-full px-3 py-2 rounded-[6px] border border-border text-xs bg-surface outline-none"
                                            />
                                        </div>
                                    </div>
                                </div>
                            ) : (
                                isCrPmOrAdmin && (
                                    <div className="space-y-4 p-4 bg-surface rounded-[10px] border border-border">
                                        {(project.milestones || []).length > 0 && (
                                            <div className="space-y-2">
                                                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                                    <label className="block text-xs font-display font-bold text-text-main">
                                                        Penyesuaian Jadwal Milestone (Opsional)
                                                    </label>
                                                    <span className="text-[11px] text-text-muted">
                                                        Ubah tanggal milestone langsung di sini &mdash; durasi &amp; target proyek ikut terhitung otomatis.
                                                    </span>
                                                </div>

                                                <div className="divide-y divide-border border border-border rounded-[10px] bg-page overflow-hidden">
                                                    {project.milestones.map((ms) => {
                                                        const cur = data.milestone_changes[ms.id] || {};
                                                        const changed =
                                                            (cur.start_date || '') !== (ms.start_date || '') ||
                                                            (cur.end_date || '') !== (ms.end_date || '');
                                                        return (
                                                            <div
                                                                key={ms.id}
                                                                className={`p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3 transition ${
                                                                    changed ? 'bg-primary/5' : ''
                                                                }`}
                                                            >
                                                                <div className="min-w-0 flex-1">
                                                                    <div className="flex items-center gap-2">
                                                                        <span className="font-semibold text-xs text-text-main truncate">{ms.title}</span>
                                                                        {changed && (
                                                                            <span className="px-2 py-0.5 rounded-full text-[10px] font-medium bg-primary/10 text-primary border border-primary/20 shrink-0">
                                                                                Diubah
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                    <p className="text-[11px] text-text-muted mt-0.5">
                                                                        Jadwal awal: {ms.start_date_label} s/d {ms.end_date_label}
                                                                    </p>
                                                                </div>
                                                                <div className="grid grid-cols-2 gap-2.5 md:w-80 shrink-0">
                                                                    <div>
                                                                        <label className="block text-[11px] font-medium text-text-muted mb-0.5">
                                                                            Usulan Mulai
                                                                        </label>
                                                                        <input
                                                                            type="date"
                                                                            value={cur.start_date || ''}
                                                                            onChange={(e) =>
                                                                                handleMilestoneDateChange(ms.id, 'start_date', e.target.value)
                                                                            }
                                                                            className="w-full px-2.5 py-1.5 text-xs border border-border rounded-[6px] bg-surface outline-none"
                                                                        />
                                                                    </div>
                                                                    <div>
                                                                        <label className="block text-[11px] font-medium text-text-muted mb-0.5">
                                                                            Usulan Selesai
                                                                        </label>
                                                                        <input
                                                                            type="date"
                                                                            min={cur.start_date || undefined}
                                                                            value={cur.end_date || ''}
                                                                            onChange={(e) =>
                                                                                handleMilestoneDateChange(ms.id, 'end_date', e.target.value)
                                                                            }
                                                                            className="w-full px-2.5 py-1.5 text-xs border border-border rounded-[6px] bg-surface outline-none"
                                                                        />
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            </div>
                                        )}

                                        {(project.milestones || []).length > 0 ? (
                                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                                                <div className="p-3 rounded-[8px] border border-border bg-page space-y-1">
                                                    <div className="flex items-center justify-between gap-2">
                                                        <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider">
                                                            Usulan Durasi Pengerjaan (Otomatis)
                                                        </span>
                                                        {durationDiff !== 0 && (
                                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-mono font-medium bg-primary/10 text-primary border border-primary/20">
                                                                {durationDiff > 0 ? `+${durationDiff}` : durationDiff} Hari
                                                            </span>
                                                        )}
                                                    </div>
                                                    <p className="font-mono text-sm font-bold text-text-main">
                                                        {data.proposed_duration ? `${data.proposed_duration} Hari` : '-'}
                                                        {project.estimated_duration > 0 && (
                                                            <span className="text-[11px] font-sans font-normal text-text-muted ml-2">
                                                                (Saat ini: {project.estimated_duration} Hari)
                                                            </span>
                                                        )}
                                                    </p>
                                                    <p className="text-[11px] text-text-muted">
                                                        Otomatis terhitung dari tanggal selesai milestone paling akhir.
                                                    </p>
                                                </div>

                                                <div className="p-3 rounded-[8px] border border-border bg-page space-y-1">
                                                    <span className="block text-[11px] font-medium text-text-muted uppercase tracking-wider">
                                                        Usulan Target Selesai Proyek (Otomatis)
                                                    </span>
                                                    <p className="font-mono text-sm font-bold text-text-main">
                                                        {data.proposed_target_end_date
                                                            ? formatShortDate(data.proposed_target_end_date)
                                                            : project.target_end_date_label || '-'}
                                                    </p>
                                                    {project.target_end_date_label && (
                                                        <p className="text-[11px] text-text-muted">
                                                            Target saat ini: {project.target_end_date_label}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        ) : (
                                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                                                <div className="p-3 rounded-[8px] border border-border bg-page space-y-1">
                                                    <div className="flex items-center justify-between gap-2">
                                                        <span className="text-[11px] font-medium text-text-muted uppercase tracking-wider">
                                                            Usulan Durasi Pengerjaan (Otomatis)
                                                        </span>
                                                        {durationDiff !== 0 && (
                                                            <span className="px-2 py-0.5 rounded-full text-[11px] font-mono font-medium bg-primary/10 text-primary border border-primary/20">
                                                                {durationDiff > 0 ? `+${durationDiff}` : durationDiff} Hari
                                                            </span>
                                                        )}
                                                    </div>
                                                    <p className="font-mono text-sm font-bold text-text-main">
                                                        {data.proposed_duration ? `${data.proposed_duration} Hari` : '-'}
                                                    </p>
                                                </div>
                                                <div>
                                                    <label className="block text-xs font-medium text-text-main mb-1">
                                                        Usulan Target Selesai Proyek{' '}
                                                        {project.target_end_date_label && (
                                                            <span className="text-[11px] font-normal text-text-muted">
                                                                (Saat ini: {project.target_end_date_label})
                                                            </span>
                                                        )}
                                                    </label>
                                                    <input
                                                        type="date"
                                                        value={data.proposed_target_end_date}
                                                        onChange={(e) => {
                                                            const nextTarget = e.target.value;
                                                            let nextDuration = data.proposed_duration;
                                                            if (project.target_end_date && project.estimated_duration > 0 && nextTarget) {
                                                                const delta = Math.round(
                                                                    (Date.parse(nextTarget) - Date.parse(project.target_end_date)) / 86400000
                                                                );
                                                                nextDuration = String(Math.max(1, project.estimated_duration + delta));
                                                            }
                                                            setData((prev) => ({
                                                                ...prev,
                                                                proposed_target_end_date: nextTarget,
                                                                proposed_duration: nextDuration,
                                                            }));
                                                        }}
                                                        className="w-full px-3 py-2 text-xs border border-border rounded-[6px] bg-surface outline-none"
                                                    />
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                )
                            )}

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div className="bg-surface p-3.5 rounded-[10px] border border-border space-y-1.5">
                                    <label className="block text-xs font-semibold text-text-main">
                                        Alasan &amp; Rincian Perubahan <span className="text-error">*</span>
                                    </label>
                                    <textarea
                                        rows="3"
                                        required
                                        value={data.reason}
                                        onChange={(e) => setData('reason', e.target.value)}
                                        placeholder="Jelaskan dasar pertimbangan serta rincian perubahan jadwal/anggaran lama vs baru..."
                                        className="w-full p-2.5 text-xs border border-border rounded-[6px] bg-page outline-none"
                                    />
                                </div>

                                <div className="bg-surface p-3.5 rounded-[10px] border border-border space-y-2 flex flex-col justify-between">
                                    <div>
                                        <label className="block text-xs font-semibold text-text-main mb-1">
                                            Lampiran Dokumen Pendukung <span className="text-error">*</span>
                                        </label>
                                        <p className="text-[11px] text-text-muted leading-relaxed">
                                            Wajib melampirkan dokumen justifikasi/pendukung perubahan jadwal maupun nota/bukti perubahan anggaran.
                                        </p>
                                    </div>
                                    <div className="space-y-1.5 pt-1">
                                        <input
                                            type="file"
                                            required
                                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                            onChange={(e) => setData('attachment', e.target.files?.[0] || null)}
                                            className="w-full text-xs text-text-muted file:mr-3 file:py-2 file:px-3.5 file:rounded-[6px] file:border-0 file:text-xs file:font-medium file:bg-primary hover:file:bg-primary-hover file:text-white cursor-pointer border border-border rounded-[6px] bg-page p-1"
                                        />
                                        <p className="text-[11px] text-neutral">Format: PDF, DOC/DOCX, JPG, PNG (Maksimal 10MB).</p>
                                    </div>
                                </div>
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="genesis-btn-primary px-4 py-2 text-xs inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <span>{processing ? 'Mengirim...' : 'Kirim Permohonan Perubahan ke PO →'}</span>
                            </button>
                        </form>
                    </div>
                )}

                <div className="space-y-4">
                    {changeRequests.length === 0 ? (
                        <div className="bg-page rounded-[12px] border border-dashed border-border">
                            <EmptyState
                                icon="task"
                                title="Belum ada permohonan perubahan"
                                description="Permohonan perubahan jadwal atau anggaran dari tim akan tampil di sini."
                            />
                        </div>
                    ) : (
                        changeRequests.map((cr) => (
                            <div key={cr.id} className="p-5 rounded-[12px] border border-border bg-surface space-y-3">
                                <div className="flex items-start justify-between gap-4">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <span
                                                className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border uppercase ${
                                                    cr.type === 'budget'
                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                        : 'bg-primary/10 text-primary border-primary/20'
                                                }`}
                                            >
                                                Perubahan {cr.type}
                                            </span>
                                            <span
                                                className={`px-2.5 py-0.5 text-[11px] font-medium rounded-full border capitalize ${
                                                    cr.status === 'approved'
                                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                                        : cr.status === 'rejected'
                                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                        : 'bg-amber-50 text-amber-800 border-amber-200'
                                                }`}
                                            >
                                                {cr.status}
                                            </span>
                                        </div>
                                        <h4 className="text-sm font-display font-bold text-text-main mt-1.5">&ldquo;{cr.reason}&rdquo;</h4>
                                        <p className="text-xs text-text-muted">
                                            Diajukan oleh: {cr.requester_name} &bull; {cr.created_at_label}
                                        </p>
                                    </div>

                                    {cr.attachment_url && (
                                        <a
                                            href={cr.attachment_url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="px-3 py-1.5 text-xs font-medium rounded-[6px] bg-page border border-border hover:bg-slate-100 text-text-main transition shrink-0 flex items-center gap-1"
                                        >
                                            <span>Unduh Lampiran 📎</span>
                                        </a>
                                    )}
                                </div>

                                {cr.type === 'budget' ? (
                                    <div className="p-3.5 bg-emerald-50/40 rounded-[10px] border border-emerald-200 text-xs grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <span className="text-text-muted block text-[10px] uppercase font-semibold">Penyesuaian:</span>
                                            <strong className={cr.change_kind === 'tambah' ? 'text-emerald-700' : 'text-error'}>
                                                {cr.change_kind === 'tambah' ? '+' : '-'} {formatRupiah(cr.amount)}
                                            </strong>
                                        </div>
                                        <div>
                                            <span className="text-text-muted block text-[10px] uppercase font-semibold">Anggaran Awal:</span>
                                            <strong className="text-text-main">{formatRupiah(cr.old_budget)}</strong>
                                        </div>
                                        <div>
                                            <span className="text-text-muted block text-[10px] uppercase font-semibold">Usulan Anggaran Baru:</span>
                                            <strong className="text-emerald-800">{formatRupiah(cr.new_budget)}</strong>
                                        </div>
                                    </div>
                                ) : cr.target_type ? (
                                    <div className="p-3.5 bg-page rounded-[10px] border border-border text-xs space-y-2">
                                        <div className="flex items-center justify-between">
                                            <span className="font-display font-bold text-text-main capitalize">
                                                Target: {cr.target_type} &mdash; &ldquo;{cr.target_title}&rdquo;
                                            </span>
                                            <span
                                                className={`px-2.5 py-0.5 rounded-full text-[11px] font-medium border ${
                                                    cr.target_action === 'delete'
                                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                                        : 'bg-primary/10 text-primary border-primary/20'
                                                }`}
                                            >
                                                {cr.target_action === 'delete'
                                                    ? '⚠️ Permohonan Penghapusan'
                                                    : '🔄 Permohonan Revisi Rincian'}
                                            </span>
                                        </div>
                                        {cr.target_action !== 'delete' ? (
                                            <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 pt-2 border-t border-border text-xs text-text-main">
                                                <div>
                                                    <span className="text-text-muted block text-[10px] uppercase font-semibold">Judul Usulan:</span>
                                                    <strong>{cr.target_new_title}</strong>
                                                </div>
                                                <div>
                                                    <span className="text-text-muted block text-[10px] uppercase font-semibold">Tenggat Usulan:</span>
                                                    <strong className="font-mono">{cr.target_range}</strong>
                                                </div>
                                                {cr.target_assignee_name && (
                                                    <div>
                                                        <span className="text-text-muted block text-[10px] uppercase font-semibold">PJ Usulan:</span>
                                                        <strong>{cr.target_assignee_name}</strong>
                                                    </div>
                                                )}
                                            </div>
                                        ) : (
                                            <p className="text-error text-[11px] italic">
                                                * Jika disetujui PO, {cr.target_type} ini akan dihapus dari jadwal proyek dan snapshot versi jadwal
                                                baru akan otomatis disimpan.
                                            </p>
                                        )}
                                    </div>
                                ) : (
                                    <div className="p-3.5 bg-page rounded-[10px] border border-border text-xs space-y-2.5">
                                        {cr.milestone_changes?.length > 0 && (
                                            <div className="space-y-1.5">
                                                <span className="text-text-muted block text-[10px] uppercase font-semibold">
                                                    Penyesuaian Jadwal Milestone ({cr.milestone_changes.length} Item):
                                                </span>
                                                <div className="divide-y divide-border rounded-[8px] border border-border bg-surface overflow-hidden">
                                                    {cr.milestone_changes.map((mc, i) => (
                                                        <div
                                                            key={i}
                                                            className="px-3 py-2 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px]"
                                                        >
                                                            <strong className="text-text-main">{mc.title}</strong>
                                                            <div className="text-text-muted font-mono shrink-0">
                                                                <span>{mc.old_range}</span>
                                                                <span className="mx-1 text-neutral">&rarr;</span>
                                                                <strong className="text-primary">{mc.new_range}</strong>
                                                            </div>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        )}

                                        {(cr.new_duration > 0 || cr.new_target_end_label !== '-') && (
                                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs text-text-main">
                                                <div>
                                                    <span className="text-text-muted block text-[10px] uppercase font-semibold">
                                                        Durasi Pengerjaan Total:
                                                    </span>
                                                    <strong>{cr.old_duration} Hari</strong>
                                                    <span className="mx-1 text-neutral">&rarr;</span>
                                                    <strong className="text-primary">{cr.new_duration} Hari</strong>
                                                </div>
                                                <div>
                                                    <span className="text-text-muted block text-[10px] uppercase font-semibold">
                                                        Target Selesai Proyek:
                                                    </span>
                                                    <strong>{cr.old_target_end_label}</strong>
                                                    <span className="mx-1 text-neutral">&rarr;</span>
                                                    <strong className="text-primary">{cr.new_target_end_label}</strong>
                                                </div>
                                            </div>
                                        )}

                                        {cr.description_note && (
                                            <div className="pt-1 border-t border-border text-xs text-text-main">
                                                <span className="text-text-muted block text-[10px] uppercase font-semibold">Rincian Perubahan:</span>
                                                <span>{cr.description_note}</span>
                                            </div>
                                        )}
                                        {cr.impact_note && (
                                            <div className="text-xs text-text-muted">
                                                <span className="text-text-muted block text-[10px] uppercase font-semibold">Analisis Dampak:</span>
                                                <span>{cr.impact_note}</span>
                                            </div>
                                        )}
                                    </div>
                                )}

                                {cr.review_notes && (
                                    <div className="text-xs text-text-main bg-page p-2.5 rounded-[8px] border border-border">
                                        <strong>Catatan Review PO:</strong> {cr.review_notes}
                                    </div>
                                )}

                                {permissions.is_privileged && cr.status === 'pending' && <CrReviewForm cr={cr} />}
                            </div>
                        ))
                    )}
                </div>
            </div>
        </div>
    );
}
