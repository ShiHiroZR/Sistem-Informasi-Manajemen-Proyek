import React, { useState } from 'react';
import { X, History, ChevronDown } from 'lucide-react';

export default function BaselineHistoryModal({ open, onClose, projectTitle, versions = [] }) {
    const [expandedIds, setExpandedIds] = useState(() => (versions.length > 0 ? { [versions[0].id]: true } : {}));

    if (!open) return null;

    const toggleVersion = (id) => {
        setExpandedIds((prev) => ({ ...prev, [id]: !prev[id] }));
    };

    return (
        <div
            className="fixed inset-0 z-50 overflow-y-auto bg-black/45 backdrop-blur-xs flex items-center justify-center p-4"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose();
            }}
        >
            <div className="bg-surface rounded-[12px] max-w-3xl w-full border border-border shadow-lg overflow-hidden my-8">
                <div className="bg-surface border-b border-border p-5 flex items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <div className="w-9 h-9 rounded-[8px] bg-page border border-border flex items-center justify-center shrink-0">
                            <History className="w-4 h-4 text-primary" />
                        </div>
                        <div>
                            <span className="text-[11px] font-medium uppercase tracking-wider text-text-muted">
                                Jejak Versi Jadwal Proyek
                            </span>
                            <h3 className="font-display text-base font-bold text-text-main mt-0.5">
                                Riwayat Baseline &amp; Snapshot Jadwal
                            </h3>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="w-8 h-8 rounded-[6px] border border-border bg-surface hover:bg-page text-text-muted hover:text-text-main flex items-center justify-center transition cursor-pointer"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                <div className="p-6 max-h-[75vh] overflow-y-auto space-y-4 text-[13px]">
                    <p className="text-text-muted leading-relaxed">
                        Setiap kali permohonan perubahan jadwal (CR) diajukan ke PO, sistem menyimpan snapshot jadwal sebelum pengajuan secara otomatis.
                        Saat perubahan disetujui PO, snapshot terbaru ditetapkan sebagai <strong className="text-text-main">Baseline Aktif</strong> sementara baseline lama tetap tersimpan di riwayat ini.
                    </p>

                    {versions.length === 0 ? (
                        <div className="p-8 text-center rounded-[8px] border border-dashed border-border bg-page text-text-muted">
                            Belum ada riwayat snapshot atau baseline jadwal pada proyek <strong className="text-text-main">{projectTitle}</strong>.
                        </div>
                    ) : (
                        versions.map((ver) => {
                            const isOpen = !!expandedIds[ver.id];
                            const snapshot = Array.isArray(ver.snapshot) ? ver.snapshot : [];
                            return (
                                <div
                                    key={ver.id}
                                    className={`rounded-[8px] border overflow-hidden ${
                                        ver.is_baseline
                                            ? 'border-primary/40 bg-[#0554F2]/[0.03]'
                                            : 'border-border bg-surface'
                                    }`}
                                >
                                    <div className="p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div className="space-y-1.5 min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="px-2 py-0.5 rounded-[4px] bg-text-main text-white font-mono text-[11px] font-medium">
                                                    v{ver.version}
                                                </span>
                                                <span className={`px-2.5 py-0.5 rounded-full border text-[11px] font-medium ${ver.status_badge?.class || ''}`}>
                                                    {ver.status_badge?.text}
                                                </span>
                                                <h4 className="font-display font-bold text-sm text-text-main truncate">{ver.label}</h4>
                                            </div>
                                            <p className="text-[12px] text-text-muted">
                                                Disimpan oleh <strong className="text-text-main">{ver.creator_name || 'Sistem'}</strong> &bull;{' '}
                                                <span className="text-neutral">{ver.created_at_label}</span> &bull;{' '}
                                                <span className="font-medium text-text-main">
                                                    {ver.milestones_count} Milestone, {ver.tasks_count} Task
                                                </span>
                                            </p>
                                            {ver.notes && (
                                                <p className="text-[12px] text-text-muted bg-page px-3 py-2 rounded-[6px] border border-border">
                                                    {ver.notes}
                                                </p>
                                            )}
                                        </div>

                                        <button
                                            type="button"
                                            onClick={() => toggleVersion(ver.id)}
                                            className="px-3 py-1.5 rounded-[6px] border border-border bg-surface hover:bg-page text-[12px] font-medium text-text-main shrink-0 self-start transition flex items-center gap-1 cursor-pointer"
                                        >
                                            <span>{isOpen ? 'Tutup Rincian' : 'Lihat Rincian'}</span>
                                            <ChevronDown className={`w-3.5 h-3.5 transition-transform ${isOpen ? 'rotate-180' : ''}`} />
                                        </button>
                                    </div>

                                    {isOpen && (
                                        <div className="px-4 pb-4 pt-2 border-t border-border space-y-2.5 bg-page/50">
                                            {snapshot.length === 0 ? (
                                                <p className="text-[12px] text-text-muted italic py-2">Snapshot ini tidak memiliki data milestone.</p>
                                            ) : (
                                                snapshot.map((bm, idx) => (
                                                    <div key={bm.id ?? idx} className="rounded-[8px] border border-border bg-surface overflow-hidden">
                                                        <div className="px-3 py-2 bg-page flex flex-wrap items-center justify-between gap-2">
                                                            <span className="font-medium text-xs text-text-main">{bm.title || 'Milestone'}</span>
                                                            <span className="text-[11px] font-mono text-text-muted">
                                                                {bm.start_date || '-'} s/d {bm.end_date || '-'}
                                                            </span>
                                                        </div>
                                                        {Array.isArray(bm.tasks) && bm.tasks.length > 0 && (
                                                            <div className="divide-y divide-border">
                                                                {bm.tasks.map((bt, tIdx) => (
                                                                    <div key={bt.id ?? tIdx} className="px-3 py-1.5 flex flex-wrap items-center justify-between gap-2 text-[12px] text-text-muted">
                                                                        <span>&bull; {bt.title || 'Task'}</span>
                                                                        <span className="font-mono text-[11px] text-neutral">
                                                                            {bt.start_date || '-'} s/d {bt.end_date || '-'}
                                                                        </span>
                                                                    </div>
                                                                ))}
                                                            </div>
                                                        )}
                                                    </div>
                                                ))
                                            )}
                                        </div>
                                    )}
                                </div>
                            );
                        })
                    )}
                </div>

                <div className="px-6 py-3 bg-page border-t border-border flex justify-end">
                    <button
                        type="button"
                        onClick={onClose}
                        className="px-4 py-1.5 rounded-[6px] border border-border bg-surface text-xs font-medium text-text-main hover:bg-page transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    );
}
